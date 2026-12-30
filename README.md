# CASINDO

Sistem laporan titip jual parfum untuk sales lapangan dan owner. Sales mengisi kunjungan toko/agen di web; hasilnya menjadi Excel dengan worksheet dan rumus asli MASTER SO.

Laravel 12, Blade, Tailwind CSS, Alpine.js, Chart.js, MySQL. Panduan hosting: [docs/DEPLOY-CPANEL.md](docs/DEPLOY-CPANEL.md).

## Menjalankan di komputer lokal

Butuh PHP 8.3+, Composer, Node.js, dan MySQL. Buat database `wangi_report`, lalu:

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
npm run build
php artisan serve
```

Akun contoh: `owner` (owner) dan `sales` (sales lapangan). Password awal keduanya `password`. Seeder membuat tiga jenis parfum dan satu laporan contoh pada hari sebelumnya, menunggu pemeriksaan owner, sehingga laporan hari ini bisa langsung diisi.

## Laporan lapangan dan Excel MASTER SO

- Jenis parfum: Roll on 8 ML (R8), Spray 20 ML (SP20), Spray 30 ML (SP30), tanpa nama aroma.
- Menu admin **Data toko** menyimpan kode nota unik (termasuk nol di depan), nama toko kapital, alamat, kelurahan/desa, kecamatan, dan kota/kabupaten. Toko aktif dengan kode nota tersedia dalam pencarian sales. Kode **00** untuk toko baru/belum ditemukan; setelah laporan disimpan toko masuk antrean admin untuk dilengkapi dan diberi kode. Data nama/alamat pada laporan menjadi snapshot agar riwayat tidak berubah saat master toko diedit.
- Harga titip per toko: R8 Rp7.000–8.000, SP20 Rp12.000–15.000, SP30 Rp20.000–22.000. Server memvalidasi rentang harga. Omzet, setoran, transaksi persetujuan, dan dasar insentif mengikuti harga yang disimpan pada tiap kunjungan; laporan lama tanpa harga per toko memakai harga snapshot laporan.
- Perjalanan stok menampilkan refill SP20/SP30 yang diterima dan akumulasi botol kosong setelah setiap kunjungan, terpisah dari sisa botol isi. Excel dengan harga yang berbeda dari harga kantor menyertakan lembar **HARGA TITIP TOKO** untuk rincian dan perhitungan omzet.
- Sales mengisi stok awal, maksimal 30 kunjungan toko/agen, stok toko, laku, drop toko, bonus, refill, cash, dan stok balik.
- Kunjungan dibedakan menjadi toko lama (tagih / isi ulang) dan toko baru (titipan pertama). Toko baru memakai titipan sebelumnya dan laku 0; drop mengurangi bawaan sales tanpa menambah omzet.
- Stok toko berarti titipan pada nota sebelumnya. Drop toko berarti total titipan setelah kunjungan, di luar bonus. Sisa bawaan per kunjungan = bawaan sebelumnya + (titipan sebelumnya − laku) − drop − bonus. Contoh: titipan 9, laku 4, drop 9 berarti bawaan berkurang 4 botol.
- Perjalanan stok ditampilkan otomatis pada formulir, detail laporan, dan PDF. Laporan tidak bisa dikirim jika sisa bawaan negatif pada salah satu kunjungan atau setelah cash dan stok balik. Tambah stok dipakai untuk stok order berikutnya.
- Draf dapat dilanjutkan. Setelah dikirim, laporan terkunci sampai owner menyetujui atau meminta perbaikan dengan catatan.
- Penjualan masuk dashboard, rekap, dan insentif setelah owner menyetujui. Transaksi rekap dari laporan yang disetujui tidak dapat diubah atau dihapus melalui menu transaksi.
- Setoran = omzet toko + cash − tukar botol. Potongan tukar botol mengurangi setoran, bukan omzet.
- MASTER SO 2027: bonus hanya R8. SP20/SP30 tidak memiliki bonus. Refill dan botol kosong hanya SP20/SP30, dihitung otomatis. Sel hitam tidak menjadi isian dan nilai selain nol ditolak oleh server.
- Harga awal toko: R8 Rp7.000, SP20 Rp12.000, SP30 Rp20.000. Harga cash: Rp5.000, Rp10.000, Rp15.000. Tukar botol Rp2.000/pcs.
- Owner dapat mengubah harga pada menu Jenis parfum. Harga disalin ke setiap laporan agar laporan lama tetap sama.
- Unduh Excel dari detail laporan sales maupun owner. Template aktif `resources/templates/master-so-2027.xlsx` diambil dari Sheet0 MASTER SO 2027 UPGRADE milik owner: 30 blok toko, warna, dan sel hitam dipertahankan. Rumus total diperluas ke seluruh 30 kunjungan; harga value toko merujuk harga laporan dan cash mengurangi stok semua jenis. Satu file untuk satu sales per hari. Template 2026 tetap disimpan untuk laporan lama.

## Membuka melalui ngrok

Jalankan `npm run build`, lalu `php artisan serve --host=127.0.0.1 --port=8000` dan `ngrok http 8000` di terminal terpisah. CSS dan JavaScript hasil build menggunakan URL relatif sehingga mengikuti domain tunnel. HTTPS dari ngrok dikenali melalui proxy loopback; akses lokal HTTP tetap bekerja.

Jika sebelumnya menjalankan `npm run dev`, hentikan prosesnya terlebih dahulu agar aplikasi memakai hasil build. Jalankan `php artisan optimize:clear` setelah mengganti konfigurasi.

## Aturan hitung

- Subtotal = harga x jumlah botol. Total = subtotal - diskon.
- Omzet = jumlah total semua transaksi, dihitung di tanggal penjualan.
- Transaksi yang dihapus tidak dihitung.
- Harga disalin ke transaksi saat dijual, jadi perubahan harga tidak mengubah transaksi lama.

Take home pay sales dihitung per hari masuk, lalu dijumlahkan sebulan:

- Insentif = omzet hari itu x rate. Rate dan uang makan mengikuti tingkat omzet hari itu.
- Ditambah uang bensin per hari masuk dan uang produk.
- Bonus dua bulanan = persen dari omzet Jan-Feb, Mar-Apr, dan seterusnya, dibayar di bulan setelahnya.
- Semua angka diatur di menu Insentif > Atur rate, dengan tanggal berlaku. Satu hari juga bisa ditimpa manual.
- Hari masuk tercatat saat sales menekan "Masuk kerja" atau mencatat penjualan pertama hari itu.

## Letak kode

| Bagian | Folder |
|---|---|
| Logika bisnis (simpan, ubah, invoice, hari masuk) | `app/Actions` |
| Angka rekap dan dashboard | `app/Services` |
| Hak akses | `app/Policies`, `app/Http/Middleware` |
| Validasi | `app/Http/Requests` |
| Komponen tampilan | `resources/views/components` (contoh di `/komponen` saat lokal) |

## Tes

```bash
php artisan test
npm test
```
