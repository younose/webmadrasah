# Deploy mamu.sch.id (aaPanel + GitHub Actions)

Alur: `git push` ke `main` -> GitHub menjalankan tes -> merakit `vendor` -> mengirim rilis lewat SSH ->
server mencadangkan versi lama, memasang yang baru, migrasi, lalu mengecek web. Kalau gagal, versi lama dipasang kembali.

| Hal | Nilai |
|---|---|
| Folder di server | `/www/wwwroot/mamu-web` (running directory `/public`) |
| PHP | 8.3 |
| User deploy | `deploymamu` (tanpa sudo, tanpa shell lewat kunci GitHub) |
| Basis data | `database/database.sqlite` (tidak pernah ikut GitHub) |
| Foto unggahan | `storage/app/public` (tidak pernah ikut GitHub) |
| Cadangan otomatis | `/home/deploymamu/backups` (5 terakhir) |

## URL rewrite di aaPanel

```nginx
location ^~ /storage/ {
    try_files $uri =404;
    expires 30d;
}
location / {
    try_files $uri $uri/ /index.php?$query_string;
}
```

## Perintah di server (sebagai root)

Ganti email/password admin:

```bash
runuser -u deploymamu -- /www/server/php/83/bin/php /www/wwwroot/mamu-web/artisan admin:akun
```

Lihat error terakhir:

```bash
tail -50 /www/wwwroot/mamu-web/storage/logs/laravel-$(date +%F).log
```

Muncul "Permission denied" saat deploy (biasanya setelah unggah file lewat File Manager): jalankan lagi
`bash /root/mamu-deploy/setup-server.sh https://mamu.sch.id`. Data, `.env`, dan kunci lama tidak diganti.

Setelah mengubah `.env`, jalankan ulang workflow di GitHub (Actions > Tes dan Deploy > Run workflow).

## Catatan

- Jangan jalankan `php artisan db:seed` di server. Seeder menimpa isi website; di produksi sudah diblokir.
- Jangan mengedit kode langsung di server, karena akan tertimpa deploy berikutnya.
- Perubahan pada `deploy/*.sh` tidak ikut terpasang otomatis: unggah lagi ke `/root/mamu-deploy` lalu jalankan `setup-server.sh`.
