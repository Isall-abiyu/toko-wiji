# Toko Kelontong Mba Wiji (Laravel Full-Stack)

Aplikasi e-commerce kelontong berbasis **Laravel 12**, **Blade**, **CSS3**, **Vanilla JavaScript**, dan **MySQL** hasil migrasi dari proyek PHP Native sebelumnya (berkas asli proyek lama disimpan aman di folder `_legacy/`).

## Fitur Utama
- **Storefront Pelanggan**: Beranda dengan foto hero & kartu kategori bergambar, katalog 18 produk kelontong lengkap dengan foto masing-masing (`public/images/`), pencarian, filter kategori, pengurutan harga, detail produk, keranjang belanja (drawer & `/keranjang`), animasi **bubble masuk keranjang**, maskot kucing toko, dan **loading screen** animasi.
- **Checkout Bertahap (6 Langkah)**:
  1. Ringkasan keranjang
  2. Data pelanggan
  3. Lokasi & alamat pengiriman
  4. Metode pengiriman & perhitungan jarak
  5. Rincian pembayaran
  6. Konfirmasi pesanan
- **Pajak Transaksi 0,5% (`TaxService`)**: Dihitung di backend dari total subtotal barang setelah diskon (`dasar_pajak × 0,005`), tidak termasuk ongkir.
- **Ongkos Kirim Berbasis Jarak (`ShippingService`)**:
  - Menggunakan rumus **Haversine** (jarak garis lurus) antara koordinat toko dan lokasi pelanggan.
  - Jarak valid: **100 meter hingga 7 kilometer** (dibulatkan ke atas ke kelipatan Rp500 terdekat; tarif awal Rp2.000/km).
  - Jarak di bawah 100 meter atau di atas 7 kilometer otomatis ditolak.
  - Metode **Ambil di Toko (Pickup)** selalu tersedia dengan ongkir **Rp0**.
  - Jika koordinat toko belum diatur, pengiriman jarak dinonaktifkan otomatis dan Pickup tetap berjalan.
- **Riwayat, Pelacakan, & Struk**: Status pesanan (`Menunggu`, `Diproses`, `Disiapkan`, `Dalam pengiriman`, `Selesai`, `Dibatalkan`), timeline pelacakan, dan struk siap cetak (`window.print()`).
- **Panel Admin Terpisah (`/admin`)**: Dashboard ringkasan, manajemen kategori, produk (termasuk unggah gambar ke `public/images/`), manajemen stok & log mutasi (`stock_movements`), manajemen pesanan, laporan penjualan (khusus status `Selesai`), ekspor CSV, serta pengaturan toko & akun admin.

---

## Persyaratan Sistem
- **PHP**: 8.2 atau lebih baru (dengan ekstensi `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `tokenizer`, `xml`, `ctype`, `json`, `zip`)
- **Composer**: 2.x
- **MySQL / MariaDB**: 5.7+ / 8.0+ / MariaDB 10.4+

---

## Instalasi & Menjalankan Secara Lokal

1. **Instal dependensi PHP (jika vendor belum tersedia)**
   ```bash
   composer install
   ```

2. **Siapkan file `.env`**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

3. **Buat database MySQL**
   Buat database kosong bernama `toko_mba_wiji` di MySQL/phpMyAdmin:
   ```sql
   CREATE DATABASE toko_mba_wiji CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
   Sesuaikan koneksi di `.env`:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=toko_mba_wiji
   DB_USERNAME=root
   DB_PASSWORD=
   ```

4. **Jalankan migrasi dan seeder awal**
   ```bash
   php artisan migrate
   php artisan db:seed
   ```
   > **Catatan data lama**: Proyek sumber tidak menyertakan berkas `.sql` atau database `toko_mba_wiji` sebelumnya, sehingga `db:seed` hanya mengisi kategori, produk awal, dan pengaturan dasar tanpa mengarang data transaksi lama. Jika Anda memiliki database sumber lama, lakukan backup terlebih dahulu sebelum mengimpor atau memindahkan datanya.

5. **Konfigurasi koordinat toko & tarif ongkir**
   Isi koordinat asli toko (latitude & longitude dari Google Maps) di `.env` atau langsung dari menu **Admin > Pengaturan**:
   ```env
   STORE_LOCATION_LAT=-7.xxxxxx
   STORE_LOCATION_LNG=110.xxxxxx
   ONGKIR_PER_KM=2000
   ```
   > Jangan mengisi koordinat acak. Selama koordinat kosong, pengiriman berbasis lokasi otomatis dinonaktifkan dan pelanggan tetap dapat memilih **Ambil di Toko (Rp0)**.

6. **Buat akun admin awal (tidak ada password hardcode di kode)**
   Pilih salah satu cara aman berikut:
   - **Lewat Artisan CLI** (disarankan):
     ```bash
     php artisan app:create-admin
     ```
   - **Lewat `.env` + `db:seed`**:
     Isi `ADMIN_INITIAL_USERNAME` dan `ADMIN_INITIAL_PASSWORD` (minimal 8 karakter, opsional `ADMIN_INITIAL_NAME` & `ADMIN_INITIAL_EMAIL`) di `.env`, lalu jalankan `php artisan db:seed`. Pada konfigurasi `.env` lokal saat ini, akun awal yang disiapkan adalah username `rahma` dengan kata sandi `rahma123` (dapat diubah kapan saja melalui menu **Admin > Pengaturan**).
   - **Atau lewat halaman setup web** (`/admin/setup`):
     Isi `ADMIN_SETUP_KEY` (minimal 12 karakter) di `.env`, lalu buka `http://127.0.0.1:8000/admin/setup`. Halaman setup otomatis tertutup permanen setelah 1 akun admin dibuat.

7. **Jalankan server Laravel**
   ```bash
   php artisan serve
   ```
   Buka di browser:
   - Toko pelanggan: `http://127.0.0.1:8000`
   - Panel admin: `http://127.0.0.1:8000/admin/login`

### Jika Menggunakan XAMPP / Apache
Arahkan **DocumentRoot** VirtualHost Apache ke folder `public` milik Laravel (misalnya `D:/Downloads/PDIK/toko-mba-wiji/public`), bukan ke folder root proyek, agar file `.env` dan source code terlindungi.

---

## Cara Menguji Checkout & Pengujian Otomatis
1. **Pengujian otomatis (PHPUnit)**:
   ```bash
   php artisan test
   ```
2. **Pengujian manual alur transaksi**:
   - Tambahkan produk ke keranjang dari halaman utama atau `/katalog`.
   - Buka `/checkout`, jalankan langkah 1–6:
     - Uji **Ambil di Toko (Pickup)**: pastikan ongkir `Rp0`, pajak `0,5%` dari subtotal, stok berkurang, dan angka di struk (`/pesanan/{kode}/struk`) sama persis dengan database.
     - Setelah mengisi koordinat toko asli di **Admin > Pengaturan**, uji metode **Diantar** dengan koordinat `< 100 m` (ditolak), `> 7 km` (ditolak), dan di antara `100 m – 7 km` (ongkir dihitung & dibulatkan ke atas kelipatan `Rp500`).
   - Uji **Admin (`/admin`)**: ubah status pesanan (`Menunggu` → `Diproses` → `Disiapkan` → `Dalam pengiriman` → `Selesai`), uji pembatalan pesanan (memastikan stok kembali), serta cek laporan penjualan dan tombol **Ekspor CSV**.
