# PANDUAN DEPLOY NOXARA DI HOSTING cPanel (Apache)

Untuk shared hosting yang pakai cPanel + Apache.

## 1. Upload File

1. Download ZIP dari GitHub branch `noxara-v1`
2. Login ke **cPanel**
3. Buka **File Manager** → masuk ke `public_html`
4. Upload ZIP → klik kanan → **Extract**
5. Pastikan `index.php` langsung ada di `public_html/index.php`

Jika ZIP terextract jadi folder lagi (`public_html/noxara/`), pindahkan semua isi folder ke `public_html` agar `index.php` ada di root.

## 2. Buat Database MySQL

1. cPanel → **MySQL Databases**
2. Buat database baru: misal `cpanel_noxara`
3. Buat user database baru dengan password yang kuat
4. **Add User to Database** → set **ALL PRIVILEGES**

Catat:
- DB Name: `cpaneluser_noxara`
- DB User: `cpaneluser_dbuser`
- DB Pass: `password_anda`

(cPanel akan auto prefix dengan username cPanel Anda)

## 3. Import SQL

1. cPanel → **phpMyAdmin**
2. Pilih database yang baru dibuat
3. Tab **Import**
4. Pilih file `database/dashboard.sql` dari komputer Anda
5. Klik **Go**

## 4. Edit Konfigurasi

cPanel → **File Manager** → `public_html/config/config.php` → klik kanan → **Edit**

```php
define('DB_HOST', 'localhost');
define('DB_PORT', 3306);
define('DB_NAME', 'cpaneluser_noxara');
define('DB_USER', 'cpaneluser_dbuser');
define('DB_PASS', 'password_anda');

define('BASE_URL_MANUAL', ''); // atau isi 'https://domainanda.com'
define('SETUP_TOKEN', 'GANTI_TOKEN_RANDOM');
```

## 5. Set Permission Folder

cPanel File Manager → klik kanan folder → **Permissions**:
- `uploads/` dan subfoldernya → **755**
- `logs/` → **755**
- `backups/` → **755**

## 6. Set PHP Version

1. cPanel → **MultiPHP Manager** atau **PHP Selector**
2. Pilih domain → set **PHP 8.2**
3. Save

## 7. Verifikasi Server

Buka di browser:
```
https://domainanda.com/setup_check.php?token=TOKEN_ANDA
```

Semua harus PASS.

## 8. Test Asset

```
https://domainanda.com/assets/css/style.css
https://domainanda.com/assets/js/main.js
```

Jika 404, cek file `.htaccess` ada di root dan `mod_rewrite` aktif.

## 9. Login Admin

```
URL    : https://domainanda.com/admin/login.php
Username: superadmin
Password: Admin@123456
```

**Ganti password admin segera!**

## 10. Setup Cronjob

cPanel → **Cron Jobs**:

```
*/30 * * * * /usr/bin/php /home/USERCPANEL/public_html/cron/check_packages.php
5 0 * * *    /usr/bin/php /home/USERCPANEL/public_html/cron/reset_missions.php
0 0 * * *    /usr/bin/php /home/USERCPANEL/public_html/cron/daily_profit.php
```

(Ganti `USERCPANEL` dengan username cPanel Anda).

## 11. Backup Database

cPanel → **Backup Wizard** atau **JetBackup** untuk schedule auto-backup.

Atau manual via phpMyAdmin → Export → SQL.

## 12. SSL

cPanel → **SSL/TLS** → Install Let's Encrypt (biasanya sudah otomatis aktif).

## 13. Pengamanan Setelah Selesai

1. **Hapus** `setup_check.php`
2. Ganti password admin
3. Set `APP_ENV` = `production` di `config.php`

## Troubleshooting

### "Internal Server Error 500"
- Hapus baris yang membuat error di `.htaccess`, biasanya konflik dengan config server
- Aktifkan `display_errors` sementara di `config.php`

### CSS/JS tidak terload
- Pastikan `.htaccess` ada di root
- Pastikan `mod_rewrite` enabled di hosting (kontak support hosting)

### Database connection failed
- Pastikan DB credentials sesuai dengan yang dibuat (dengan prefix cPanel username)
- Cek `localhost` works, kalau hosting beda host gunakan `mysql.domainanda.com` atau IP server

## Selesai 🎉
