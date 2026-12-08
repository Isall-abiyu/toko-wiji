# Toko Kelontong Mba Wiji - PHP + MySQL

Struktur: `index.html` + `style.css` + `app.js` (tampilan), `api/index.php` (server), `config.php` (pengaturan),
`setup_admin.php` (buat admin sekali), `images/` (foto produk, opsional).
Butuh PHP 7.4+ (disarankan 8.1+) dan MySQL/MariaDB. Tanpa Composer, tanpa Node.

## A. Coba dulu di komputer (Laragon)
1. Salin folder ini ke `C:\laragon\www\toko-mba-wiji`, nyalakan Laragon (Start All).
2. Buat database kosong (mis. `toko_mba_wiji`) lewat HeidiSQL, lalu Import berkas `.sql` milikmu.
3. Di `config.php`: `db_host` = `localhost`, `db_user` = `root`, `db_pass` = kosong, `db_name` sesuai, isi `setup_key`.
4. Buka `http://localhost/toko-mba-wiji/setup_admin.php`, buat akun admin.
5. Buka `http://localhost/toko-mba-wiji/` lalu coba pesan, lacak, dan masuk admin (`#admin`).

## B. Pasang di InfinityFree
1. Client Area > buat akun hosting, lalu **MySQL Databases** > buat database. Catat: hostname (mis. `sqlXXX.infinityfree.com`,
   BUKAN localhost), nama database (`if0_..._nama`), username, dan kata sandi.
2. Buka **phpMyAdmin**, KLIK nama database di panel kiri, tab **Import**, pilih berkas `.sql` milikmu, Go.
3. Edit `config.php` di komputer: isi db_host / db_name / db_user / db_pass dari langkah 1, ganti `setup_key`
   dengan kode acak (min. 12 karakter), biarkan `debug` = false.
4. Unggah isi folder ini ke folder `htdocs` hosting (File Manager atau FTP): `index.html`, `style.css`, `app.js`, `config.php`,
   `setup_admin.php`, `.htaccess`, folder `api` dan `images`. JANGAN unggah berkas `.sql` dan `PETUNJUK.md`.
5. Buka `https://NAMA-DOMAIN-ANDA/setup_admin.php`, isi kode setup, nama, username, kata sandi (min. 8 karakter).
   Setelah berhasil, berkas itu menghapus dirinya. Bila masih ada di File Manager, hapus manual.
6. Buka `https://NAMA-DOMAIN-ANDA/`, lalu uji alur lengkap (lihat daftar uji di bawah).

## C. Hal khusus hosting gratis
- Hosting gratis memasang pemeriksaan keamanan berbasis JavaScript (URL kadang berakhiran `?i=1`). Pemanggilan API dari halaman
  yang sama berfungsi, tetapi `curl`/Postman dari luar browser tidak bisa mengaksesnya.
- Bila halaman dibiarkan terbuka sangat lama, cookie pemeriksaan bisa berganti dan permintaan gagal. Aplikasi akan memuat ulang
  halaman otomatis satu kali; bila muncul pesan "Muat ulang halaman", tekan Ctrl+F5.
- Aktifkan SSL/HTTPS di panel hosting bila tersedia (cookie sesi admin otomatis memakai mode aman saat HTTPS).
- Email tidak dikirim dari server. Tombol "Kirim ke Gmail" membuka jendela tulis Gmail di browser pengguna.

## D. Foto produk (opsional)
Unggah foto ke folder `images/`, lalu di phpMyAdmin isi kolom `image_path` tabel `products` dengan `images/namafile.jpg`
(hanya huruf, angka, titik, minus, garis bawah). Tanpa foto, dipakai emoji.

## E. Daftar uji sebelum dipakai
- Beranda memuat 12 produk; pencarian dan filter kategori berfungsi.
- Pesan barang: stok berkurang, kode pesanan muncul, "Lacak" menampilkan status.
- Pesan melebihi stok: ditolak dengan pesan jelas.
- Masuk admin: ubah status Diproses > Siap > Selesai; Batalkan mengembalikan stok.
- Laporan hanya menghitung pesanan Selesai; ekspor CSV terunduh.
- Keluar admin, lalu coba buka `#admin`: harus diminta login lagi.
- Buka `/config.php` dan `/api/` di browser: config.php tidak boleh menampilkan isi (kosong / 403).
