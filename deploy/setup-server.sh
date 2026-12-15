#!/usr/bin/env bash
# Jalankan SATU KALI di server sebagai root (aman diulang bila izin folder berubah):
#   bash setup-server.sh https://baru.mamu.sch.id
set -euo pipefail

APP_URL=${1:-}
APP_DIR=${APP_DIR:-/www/wwwroot/mamu-web}
PHP_BIN=${PHP_BIN:-/www/server/php/83/bin/php}
USER_DEPLOY=deploymamu
USER_WEB=www
DI_SINI=$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)
KUNCI=/root/mamu-github-key

gagal() { echo "BERHENTI: $*" >&2; exit 1; }

[ "$(id -u)" = 0 ] || gagal "jalankan sebagai root"
[[ $APP_URL =~ ^https?://[A-Za-z0-9.:-]+$ ]] || gagal "contoh pemakaian: bash setup-server.sh https://baru.mamu.sch.id"
[ -f "$DI_SINI/server-deploy.sh" ] || gagal "server-deploy.sh harus satu folder dengan skrip ini"
id "$USER_WEB" >/dev/null 2>&1 || gagal "user $USER_WEB tidak ada (bukan server aaPanel?)"
[ -x "$PHP_BIN" ] || gagal "$PHP_BIN tidak ada. Pasang PHP 8.3 di App Store aaPanel, atau isi PHP_BIN=..."

"$PHP_BIN" -r 'exit(PHP_VERSION_ID >= 80300 ? 0 : 1);' || gagal "butuh PHP 8.3 ke atas"
kurang=$("$PHP_BIN" -r 'foreach (["ctype","curl","dom","fileinfo","filter","gd","mbstring","openssl","pdo_sqlite","session","tokenizer","xml"] as $e) if (!extension_loaded($e)) echo $e," ";')
[ -z "$kurang" ] || gagal "ekstensi PHP belum aktif: $kurang (App Store > PHP 8.3 > Setting > Install extensions)"

paket=()
command -v rsync >/dev/null || paket+=(rsync)
command -v setfacl >/dev/null || paket+=(acl)
command -v curl >/dev/null || paket+=(curl)
if [ ${#paket[@]} -gt 0 ]; then
  if command -v apt-get >/dev/null; then apt-get update -q && apt-get install -y -q "${paket[@]}"
  else yum install -y "${paket[@]}"; fi
fi

# User khusus deploy: tanpa sudo, tanpa password, hanya bisa masuk lewat kunci
if ! id "$USER_DEPLOY" >/dev/null 2>&1; then
  useradd -m -s /bin/bash "$USER_DEPLOY"
  usermod -p '*' "$USER_DEPLOY"
fi
HOME_DEPLOY=$(getent passwd "$USER_DEPLOY" | cut -d: -f6)

install -o root -g root -m 755 "$DI_SINI/server-deploy.sh" /usr/local/bin/mamu-deploy
sed -i 's/\r$//' /usr/local/bin/mamu-deploy
printf 'APP_DIR=%q\nPHP_BIN=%q\n' "$APP_DIR" "$PHP_BIN" > /etc/mamu-deploy.conf
chmod 644 /etc/mamu-deploy.conf

mkdir -p "$APP_DIR"/{public,database,bootstrap/cache} \
         "$APP_DIR"/storage/{logs,app/public,app/private,framework/cache/data,framework/sessions,framework/views}

if [ ! -f "$APP_DIR/.env" ]; then
  cat > "$APP_DIR/.env" <<ENV
APP_NAME="MAS Mambaul Ulum"
APP_ENV=production
APP_KEY=base64:$(openssl rand -base64 32)
APP_DEBUG=false
APP_URL=$APP_URL
APP_TIMEZONE=Asia/Jakarta
APP_LOCALE=id
APP_FALLBACK_LOCALE=en

LOG_CHANNEL=daily
LOG_LEVEL=warning

DB_CONNECTION=sqlite

SESSION_DRIVER=database
SESSION_SECURE_COOKIE=$([[ $APP_URL == https://* ]] && echo true || echo false)
CACHE_STORE=database
QUEUE_CONNECTION=sync
FILESYSTEM_DISK=local
MAIL_MAILER=log
ENV
fi

# Kode milik user deploy; web server (www) hanya bisa MEMBACA kode.
# www hanya bisa menulis ke storage, database, dan bootstrap/cache.
# .user.ini buatan aaPanel dikunci (immutable), jadi dilewati.
find "$APP_DIR" ! -name .user.ini -exec chown -h "$USER_DEPLOY:$USER_DEPLOY" {} +
chown "$USER_DEPLOY:$USER_WEB" "$APP_DIR/.env"
chmod 640 "$APP_DIR/.env"
chmod 755 "$APP_DIR" "$APP_DIR/public"
for d in storage database bootstrap/cache; do
  setfacl -R  -m "u:$USER_WEB:rwX,u:$USER_DEPLOY:rwX,o::-" "$APP_DIR/$d"
  find "$APP_DIR/$d" -type d -exec setfacl -d -m "u:$USER_WEB:rwX,u:$USER_DEPLOY:rwX,o::-" {} +
done

# Kunci SSH untuk GitHub: hanya bisa menjalankan mamu-deploy, tidak bisa membuka shell
install -d -o "$USER_DEPLOY" -g "$USER_DEPLOY" -m 700 "$HOME_DEPLOY/.ssh"
if [ ! -s "$HOME_DEPLOY/.ssh/authorized_keys" ]; then
  rm -f "$KUNCI" "$KUNCI.pub"
  ssh-keygen -q -t ed25519 -N '' -C github-actions-mamu -f "$KUNCI"
  printf 'restrict,command="/usr/local/bin/mamu-deploy" %s\n' "$(cat "$KUNCI.pub")" > "$HOME_DEPLOY/.ssh/authorized_keys"
  rm -f "$KUNCI.pub"
  chown "$USER_DEPLOY:$USER_DEPLOY" "$HOME_DEPLOY/.ssh/authorized_keys"
  chmod 600 "$HOME_DEPLOY/.ssh/authorized_keys"
fi

SSHD=$(command -v sshd || echo /usr/sbin/sshd)
mkdir -p /run/sshd
KONF=$("$SSHD" -T 2>/dev/null || true)
PORT=$(awk '$1=="port"{print $2; exit}' <<<"$KONF"); PORT=${PORT:-22}
IP=$(hostname -I | awk '{print $1}')
HOSTKEY=$(cut -d' ' -f1,2 /etc/ssh/ssh_host_ed25519_key.pub)
[ "$PORT" = 22 ] && HOSTNYA=$IP || HOSTNYA="[$IP]:$PORT"
if grep -qE '^(allowusers|allowgroups) ' <<<"$KONF"; then
  echo "PERHATIAN: sshd membatasi user yang boleh masuk. Tambahkan $USER_DEPLOY ke AllowUsers/AllowGroups."
fi

cat <<INFO

Server siap. Isi 4 secret ini di GitHub (Settings > Secrets and variables > Actions):

  SSH_HOST         $IP
  SSH_PORT         $PORT
  SSH_KNOWN_HOSTS  $HOSTNYA $HOSTKEY
INFO
if [ -f "$KUNCI" ]; then
  echo "  SSH_PRIVATE_KEY  isi lengkap dari perintah:  cat $KUNCI"
  echo
  echo "Setelah tersimpan di GitHub, hapus kuncinya dari server:  rm $KUNCI"
else
  echo "  SSH_PRIVATE_KEY  sudah pernah dibuat (tidak diganti)"
fi
