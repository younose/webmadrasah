#!/usr/bin/env bash
# Dipasang setup-server.sh ke /usr/local/bin/mamu-deploy (milik root).
# Dijalankan sebagai user deploymamu setiap GitHub Actions mengirim rilis (tar.gz) lewat SSH.
# Urutan: terima rilis -> mode perawatan -> cadangkan -> ganti kode -> migrasi -> cek web.
# Kalau ada yang gagal, kode lama dikembalikan otomatis.
set -Eeuo pipefail
umask 002

APP_DIR=/www/wwwroot/mamu-web
PHP_BIN=/www/server/php/83/bin/php
[ -r /etc/mamu-deploy.conf ] && . /etc/mamu-deploy.conf

BACKUP_DIR="$HOME/backups"
DB="$APP_DIR/database/database.sqlite"
SIMPAN=5
STAMP=$(date +%Y%m%d-%H%M%S)
KODE_LAMA="$BACKUP_DIR/kode-$STAMP.tar.gz"
DB_LAMA="$BACKUP_DIR/db-$STAMP.sqlite"
TAHAP=awal

# Milik server: tidak pernah ditimpa atau dihapus oleh deploy
JAGA=(/.env /storage /database/database.sqlite* /bootstrap/cache /public/storage
      /public/.user.ini /public/.well-known /.user.ini /.well-known)

log() { printf '==> %s\n' "$*"; }
artisan() { (trap - ERR; cd "$APP_DIR" && "$PHP_BIN" artisan "$@" --no-interaction); }

pasang() { # $1 = folder sumber
  local ex=() p
  for p in "${JAGA[@]}"; do ex+=(--exclude="$p"); done
  # Tanpa -p: izin folder di server tidak boleh tertimpa, karena www harus tetap bisa menulis ke database
  rsync -rlt --delete "${ex[@]}" "$1/" "$APP_DIR/"
  setfacl -m m::rwx "$APP_DIR/database" "$APP_DIR/storage" "$APP_DIR/bootstrap/cache"
  ln -sfn ../storage/app/public "$APP_DIR/public/storage"
  # Cache lama bisa merujuk paket yang sudah tidak ada
  rm -f "$APP_DIR"/bootstrap/cache/*.php
}

siapkan_cache() {
  artisan optimize:clear --except=cache
  artisan optimize
}

pulihkan() {
  local kode=$?
  trap - ERR
  set +e
  log "GAGAL pada tahap: $TAHAP"
  if [ -f "$KODE_LAMA" ] && [ "$TAHAP" != unggah ]; then
    log "Mengembalikan versi sebelumnya"
    rm -rf "$STAGE" && mkdir "$STAGE" && tar -xzf "$KODE_LAMA" -C "$STAGE" && pasang "$STAGE"
    # Basis data hanya dikembalikan bila web belum sempat dibuka lagi untuk umum
    if [ -f "$DB_LAMA" ] && [ "$TAHAP" != cek ]; then cat "$DB_LAMA" > "$DB"; fi
    siapkan_cache
    artisan up
    log "Versi sebelumnya sudah aktif kembali"
  fi
  exit $(( kode ? kode : 1 ))
}

cek_web() {
  local url host port path kode token jar="$STAGE/cookie"
  url=$(sed -n 's/^APP_URL=//p' "$APP_DIR/.env" | tail -1 | tr -d '"'"'"'\r')
  url=${url%/}
  host=${url#*://}; host=${host%%/*}; port=443
  [[ $url == http://* ]] && port=80
  [[ $host == *:* ]] && { port=${host##*:}; host=${host%%:*}; }
  for path in /up /; do
    # Langsung ke server ini, tidak lewat DNS/Cloudflare
    kode=$(curl -ks --noproxy '*' -o /dev/null -m 20 -w '%{http_code}' --resolve "$host:$port:127.0.0.1" "$url$path" || true)
    log "Cek $url$path -> $kode"
    [ "$kode" = 200 ] || return 1
  done
  # Kirim form login kosong: 302 = sesi dan basis data bisa ditulis, 419/500 = tidak
  token=$(curl -ks --noproxy '*' -m 20 -c "$jar" --resolve "$host:$port:127.0.0.1" "$url/login" \
    | sed -n 's/.*name="_token" value="\([^"]*\)".*/\1/p' | head -1)
  kode=$(curl -ks --noproxy '*' -o /dev/null -m 20 -w '%{http_code}' -b "$jar" --resolve "$host:$port:127.0.0.1" \
    --data-urlencode "_token=$token" "$url/login" || true)
  log "Cek form login -> $kode"
  [ "$kode" = 302 ] || return 1
}

exec 9>"$HOME/.deploy.lock"
flock -w 600 9 || { echo "Masih ada deploy lain yang berjalan"; exit 1; }

mkdir -p "$BACKUP_DIR"
chmod 700 "$BACKUP_DIR"
STAGE=$(mktemp -d "$HOME/rilis.XXXXXX")
trap 'rm -rf "$STAGE"' EXIT
trap pulihkan ERR

TAHAP=unggah
log "Menerima rilis"
tar -xzf - -C "$STAGE" --no-same-owner --no-same-permissions
for f in artisan vendor/autoload.php public/index.php; do
  [ -f "$STAGE/$f" ] || { echo "Rilis tidak lengkap: $f tidak ada"; exit 1; }
done
[ -f "$APP_DIR/.env" ] || { echo "$APP_DIR/.env belum ada. Jalankan setup-server.sh dulu."; exit 1; }

if [ -f "$APP_DIR/artisan" ]; then
  log "Mencadangkan versi sekarang"
  ex=(); for p in "${JAGA[@]}"; do ex+=(--exclude=".$p"); done
  tar -czf "$KODE_LAMA" -C "$APP_DIR" "${ex[@]}" .
  TAHAP=perawatan
  artisan down --retry=15 || true
fi

if [ -s "$DB" ]; then
  TAHAP=cadangan-db
  "$PHP_BIN" -r '$d = new PDO("sqlite:".$argv[1]); $d->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION); $d->exec("VACUUM INTO ".$d->quote($argv[2]));' "$DB" "$DB_LAMA"
else
  [ -e "$DB" ] || : > "$DB"
fi

TAHAP=pasang
log "Memasang kode baru"
pasang "$STAGE"

TAHAP=migrasi
log "Migrasi basis data dan cache"
artisan migrate --force
siapkan_cache
artisan up

TAHAP=cek
cek_web

trap - ERR # mulai dari sini web sudah sehat, jangan rollback lagi
for pola in kode db; do
  find "$BACKUP_DIR" -name "$pola-*" | sort -r | tail -n +$((SIMPAN + 1)) | xargs -r rm -f
done
log "Deploy berhasil: $STAMP"
