# Deploy Wangi Report ke cPanel

Aplikasi ini tidak butuh queue worker, cron, atau Node.js di server. Semua aset dibangun di komputer lokal, lalu diunggah.

## 1. Yang dibutuhkan di hosting

- PHP **8.3 atau lebih baru** (cPanel > MultiPHP Manager atau Select PHP Version).
- Ekstensi PHP: `pdo_mysql`, `mbstring`, `intl`, `gd`, `zip`, `xml`, `dom`, `fileinfo`, `bcmath`.
- MySQL 8 atau MariaDB 10.4+.
- SSL aktif (cPanel > SSL/TLS Status > Run AutoSSL). Tanpa HTTPS, aplikasi tidak bisa dipasang ke layar HP.

## 2. Siapkan paket di komputer lokal

Kerjakan di **salinan** folder project, supaya paket development di folder kerja tidak ikut terhapus.

```powershell
npm ci
npm run build
composer install --no-dev --optimize-autoloader
php artisan optimize:clear
```

Lalu buat file zip dari seluruh isi folder, **kecuali**:

- `node_modules/`, `tests/`, `.git/`
- `.env` (dibuat langsung di server)
- isi `storage/logs/` dan `storage/framework/` (foldernya tetap harus ada)
- `public/hot` kalau ada. File ini membuat halaman tampil tanpa gaya.

## 3. Unggah

Letakkan aplikasi **di luar** `public_html`, supaya `.env` tidak bisa dibuka dari internet:

```
/home/NAMAUSER/wangi-report/        seluruh aplikasi
/home/NAMAUSER/wangi-report/public  satu-satunya folder yang dibuka ke internet
```

### Cara A: subdomain (disarankan)

cPanel > Domains > Create a New Domain, misalnya `report.domainkamu.com`, lalu isi Document Root dengan `wangi-report/public`.

### Cara B: domain utama yang Document Root-nya tidak bisa diubah

1. Salin isi `wangi-report/public` (termasuk `.htaccess`) ke `public_html`.
2. Ubah tiga baris di `public_html/index.php`:

```php
if (file_exists($maintenance = __DIR__.'/../wangi-report/storage/framework/maintenance.php')) {
require __DIR__.'/../wangi-report/vendor/autoload.php';
$app = require_once __DIR__.'/../wangi-report/bootstrap/app.php';
```

3. Tepat di bawah baris `$app = ...`, tambahkan:

```php
$app->usePublicPath(__DIR__);
```

Setiap kali tampilan diperbarui, salin ulang `public/build` ke `public_html/build`.

## 4. Database

cPanel > MySQL Databases: buat database, buat user, lalu beri user itu **ALL PRIVILEGES** ke database tersebut.

## 5. Isi .env di server

Salin `.env.example` menjadi `.env` di `/home/NAMAUSER/wangi-report/`, lalu ubah:

```ini
APP_NAME="Wangi Report"
APP_ENV=production
APP_KEY=
APP_DEBUG=false
APP_URL=https://report.domainkamu.com

LOG_LEVEL=warning

DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=namauser_wangi
DB_USERNAME=namauser_wangi
DB_PASSWORD="password-database"

SESSION_DRIVER=file
SESSION_LIFETIME=720
SESSION_SECURE_COOKIE=true
CACHE_STORE=file
QUEUE_CONNECTION=sync
```

`APP_DEBUG` harus `false`. Kalau `true`, pesan error bisa menampilkan password database ke siapa saja.

## 6. Jalankan perintah awal

### Kalau ada Terminal atau SSH

```bash
cd ~/wangi-report
php artisan key:generate --force
php artisan migrate --force
php artisan db:seed --class=OwnerSeeder --force
php artisan storage:link
php artisan optimize
```

Pastikan `php -v` menunjukkan 8.3 atau lebih. Kalau tidak, pakai path lengkapnya, misalnya `/opt/cpanel/ea-php83/root/usr/bin/php artisan ...`.

`storage:link` hanya diperlukan kalau nanti ada fitur unggah foto. Versi sekarang belum memakainya.

> Jangan jalankan `php artisan db:seed` tanpa `--class=OwnerSeeder` di server asli. Perintah itu mengisi penjualan rekaan.

### Kalau tidak ada Terminal

1. Di komputer lokal, buat database kosong `wangi_produksi`, lalu isi:

   ```powershell
   $env:DB_DATABASE = 'wangi_produksi'
   php artisan migrate --force
   php artisan db:seed --class=OwnerSeeder --force
   Remove-Item Env:DB_DATABASE
   ```

2. Export `wangi_produksi` lewat phpMyAdmin lokal, lalu Import di phpMyAdmin cPanel.
3. Buat kunci dengan `php artisan key:generate --show`, lalu tempel hasilnya ke `APP_KEY` di `.env` server.

## 7. Izin folder

`storage` dan `bootstrap/cache` harus bisa ditulis: folder `755`, file `644`. Jangan pakai `777`.

## 8. Setelah online

1. Buka `https://report.domainkamu.com`, masuk dengan username `owner` dan password `password`.
2. **Segera ganti password** di menu Profil.
3. Isi parfum, tambahkan karyawan, lalu atur target.
4. Coba satu penjualan dari HP dan pastikan muncul di dashboard.
5. Aktifkan cPanel > Domains > Force HTTPS Redirect.
6. Pasang ke layar HP:
   - Android (Chrome): menu titik tiga > Tambahkan ke layar utama.
   - iPhone (Safari): tombol Bagikan > Tambah ke Layar Utama.
7. Jadwalkan backup database (cPanel > Backup), minimal seminggu sekali.

## Memperbarui aplikasi

1. Backup database.
2. Ulangi langkah 2, lalu unggah dan timpa file lama. Jangan menimpa `.env` dan `storage/`.
3. Jalankan `php artisan migrate --force` lalu `php artisan optimize`.

## Kalau ada masalah

| Gejala | Yang dicek |
|---|---|
| Error 500 | `storage/logs/laravel.log`, izin folder `storage`, versi PHP |
| Halaman tampil tanpa gaya | `public/build` belum terunggah, atau ada file `public/hot` |
| Perubahan `.env` tidak terasa | Jalankan `php artisan optimize`, atau hapus `bootstrap/cache/config.php` |
| "Sesi sudah berakhir" terus-menerus | `SESSION_SECURE_COOKIE=true` tetapi situs dibuka lewat `http://` |
| PDF gagal untuk periode panjang | Naikkan `memory_limit` ke 256M di MultiPHP INI Editor, atau pakai Excel |
| Tidak bisa dipasang ke layar HP | Situs harus HTTPS, dan `/manifest.json` serta `/sw.js` harus bisa dibuka |
