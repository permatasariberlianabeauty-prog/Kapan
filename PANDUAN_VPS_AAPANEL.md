# PANDUAN DEPLOY NOXARA DI VPS aaPanel + Nginx

Panduan ini mengasumsikan VPS Anda sudah terinstall aaPanel dengan PHP 8.2 dan MySQL/MariaDB.

## 1. Upload File ke Server

1. Download ZIP dari GitHub branch `noxara-v1` (atau clone repo)
2. Buka **aaPanel** → **Website** → buat domain `noxara.page` jika belum ada
3. Catat path web root, biasanya `/www/wwwroot/noxara.page`
4. Upload ZIP ke folder tersebut menggunakan **File Manager aaPanel**
5. Extract ZIP. Pastikan **`index.php` ada langsung di root** `/www/wwwroot/noxara.page/index.php` (BUKAN `/www/wwwroot/noxara.page/noxara/index.php`)

## 2. Buat Database

1. Buka **aaPanel** → **Database** → **Add Database**
2. Isi:
   - Name: `noxara_oke12`
   - User: `noxara_Oke12`
   - Password: bebas (catat untuk langkah berikut)
3. Klik **Submit**

## 3. Import SQL

1. Klik **phpMyAdmin** di samping database yang baru dibuat
2. Login dengan credentials yang Anda set
3. Pilih database `noxara_oke12`
4. Klik tab **Import**
5. Choose File → pilih `database/dashboard.sql` dari folder upload
6. Klik **Go**

Cara alternatif via SSH:
```bash
mysql -u noxara_Oke12 -p noxara_oke12 < /www/wwwroot/noxara.page/database/dashboard.sql
```

## 4. Edit Konfigurasi

Edit file `config/config.php`:

```php
define('DB_HOST', 'localhost');
define('DB_PORT', 3306);
define('DB_NAME', 'noxara_oke12');
define('DB_USER', 'noxara_Oke12');
define('DB_PASS', 'GANTI_PASSWORD_DATABASE'); // <-- isi password DB Anda

define('BASE_URL_MANUAL', ''); // kosong = otomatis dari domain. Atau isi: 'https://noxara.page'
define('ASSET_VERSION', '1.0.0');
define('APP_TIMEZONE', 'Asia/Jakarta');
define('APP_ENV', 'production'); // 'development' untuk debugging awal
define('SETUP_TOKEN', 'GANTI_TOKEN_RANDOM_PANJANG'); // <-- ubah ini!
```

## 5. Set Permission Folder

Folder `uploads/`, `logs/`, dan `backups/` harus writable:

Via SSH:
```bash
cd /www/wwwroot/noxara.page
chmod -R 755 uploads logs backups
chown -R www:www uploads logs backups
```

Atau via aaPanel File Manager → klik kanan folder → **Permissions** → set 755 (writable for owner+group).

## 6. Set PHP Version

1. Buka **aaPanel** → **Website** → klik domain
2. Tab **PHP version** → pilih **PHP-82**
3. Save

## 7. Pasang Konfigurasi Nginx

1. Buka **aaPanel** → **Website** → klik domain → tab **Config**
2. Buka file `nginx.conf` yang ada di folder project
3. **Copy bagian dari `location /` sampai `client_max_body_size 10M;`** (di dalam `# CONTOH FULL SERVER BLOCK` jangan disertakan)
4. Paste ke dalam `server { ... }` di config aaPanel, replace bagian `location` yang ada
5. Klik **Save**
6. Klik **Reload** (atau via aaPanel → Software Store → Nginx → Reload)

Verifikasi nginx config:
```bash
nginx -t
systemctl reload nginx
```

## 8. Verifikasi Server

Buka di browser:

```
https://noxara.page/setup_check.php?token=TOKEN_ANDA
```

(Ganti TOKEN_ANDA dengan nilai `SETUP_TOKEN` di `config.php`).

Pastikan semua check **PASS**:
- ✅ PHP Version >= 8.2
- ✅ MySQLi extension
- ✅ json, mbstring, session, fileinfo
- ✅ Folder uploads/logs/backups writable
- ✅ Database connection
- ✅ Tabel database lengkap
- ✅ BASE_URL terdeteksi

## 9. Test Asset

Buka di browser, harus muncul file (BUKAN 404):
```
https://noxara.page/assets/css/style.css
https://noxara.page/assets/js/main.js
https://noxara.page/manifest.json
```

## 10. Login Admin

```
URL    : https://noxara.page/admin/login.php
Username: superadmin
Password: Admin@123456
```

**WAJIB ganti password admin segera setelah login pertama!** Di **Admin Panel → Admin User → Reset Password**.

## 11. Setup Cronjob (Optional, untuk auto-tasks)

Di **aaPanel → Cron**, tambahkan job:

| Job | Schedule | Command |
|-----|----------|---------|
| Cek Paket Selesai | Setiap 30 menit | `php /www/wwwroot/noxara.page/cron/check_packages.php` |
| Reset Misi | Setiap hari jam 00:05 | `php /www/wwwroot/noxara.page/cron/reset_missions.php` |
| Daily Profit Log | Setiap hari jam 00:00 | `php /www/wwwroot/noxara.page/cron/daily_profit.php` |

## 12. Setup Backup Database (RECOMMENDED)

aaPanel punya fitur backup otomatis bawaan:

1. **aaPanel → Database → noxara_oke12 → Backup**
2. Aktifkan **Auto Backup** harian
3. Set retention (misal 7 hari)

Atau via cron:
```
0 2 * * * /usr/bin/mysqldump -u noxara_Oke12 -pPASSWORD noxara_oke12 > /www/backup/noxara-$(date +\%F).sql
```

## 13. SSL / HTTPS

Di **aaPanel → Website → SSL**:
- Klik **Apply** untuk Let's Encrypt
- Centang **Force HTTPS**
- Restart Nginx

## 14. Pengamanan Setelah Selesai

**WAJIB:**
1. **Hapus** atau **rename** file `setup_check.php`:
   ```bash
   rm /www/wwwroot/noxara.page/setup_check.php
   ```
2. **Ganti** `SETUP_TOKEN` di `config.php` jadi nilai random panjang.
3. **Ganti password admin default**.
4. Set `APP_ENV` = `'production'` di `config.php`.

## 15. Pengaturan Awal Admin Panel

Setelah login admin, lakukan setup awal:

1. **Pengaturan → Kontak**: isi WhatsApp customer service & link grup
2. **Pengaturan → Marquee**: edit teks running text
3. **Popup Settings → welcome**: edit pesan welcome popup + WhatsApp link
4. **Banner**: upload banner promo untuk slider home
5. **VIP Settings**: review nominal VIP (default sudah disetting sesuai spec)
6. **Komisi Referral**: review % per level (default 3% / 1.5% / 0.75%)
7. **Produk**: review 15 produk default, edit harga sesuai kebijakan

## Troubleshooting

### CSS/JS tidak terbaca (404)
- Pastikan blok `location ~* \.(css|js|...)$` ada di nginx.conf
- Reload nginx: `systemctl reload nginx`
- Cek permission file CSS/JS via SSH: `ls -la /www/wwwroot/noxara.page/assets/css/`
- Permission seharusnya 644 atau 755

### Database connection error
- Verifikasi credentials di `config/config.php`
- Test koneksi via SSH: `mysql -u noxara_Oke12 -p`
- Cek service MySQL: `systemctl status mysql`

### Halaman blank (white screen)
- Set `APP_ENV` = `'development'` sementara di `config.php`
- Refresh halaman, error akan muncul
- Lihat juga `logs/php_errors.log`

### Permission denied saat upload
- Pastikan folder `uploads/` writable: `chmod -R 755 uploads && chown -R www:www uploads`
- Cek `upload_max_filesize` di PHP config (aaPanel → PHP → Config)

### 502 Bad Gateway
- Restart PHP-FPM via aaPanel → Software Store → PHP-82 → Restart
- Cek socket di nginx config sudah benar (`/tmp/php-cgi-82.sock`)

## Selesai 🎉

Website NOXARA Anda siap digunakan!
