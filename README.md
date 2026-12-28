# Sistem Manajemen Inventaris Barang

Aplikasi web berbasis **PHP Native (PDO)**, **MySQL**, **HTML5 Semantik**, dan **CSS3 Native** (tanpa framework) untuk mengelola data barang, kategori, foto produk, serta pencatatan mutasi stok masuk dan keluar.

## Fitur Utama

- **Autentikasi & Keamanan:** Register, Login, dan Logout berbasis `$_SESSION`, enkripsi kata sandi (`password_hash` / `password_verify`), proteksi halaman, _PDO Prepared Statements_, _CSRF token_, dan `htmlspecialchars()`.
- **Dashboard Ringkasan:** Menampilkan total jenis barang, total unit stok, dan jumlah kategori secara _real-time_.
- **CRUD Barang & Upload Foto:** Tambah, lihat, edit, dan hapus data barang beserta unggah foto (validasi format JPG/PNG dan ukuran maksimal 2 MB) serta pratinjau foto.
- **Pencarian & Filter:** Pencarian berdasarkan nama atau kode barang serta filter berdasarkan kategori.
- **Manajemen Kategori:** Tambah, ubah, dan hapus kategori yang berelasi dengan tabel barang.
- **Mutasi Stok:** Pencatatan stok masuk/keluar dengan validasi agar stok tidak minus, dilengkapi riwayat 15 transaksi terakhir.
- **Impor Massal:** Impor data barang dari file CSV atau paket ZIP (data + foto) lengkap dengan halaman pratinjau.

## Catatan File Utama
- **`index.php`**: Halaman masuk (*entry point*) yang otomatis mengarahkan pengguna ke `dashboard.php` (atau `login.php` jika belum masuk).
- **`indeks.php`**: Halaman **Daftar Barang** untuk menampilkan, mencari, memfilter, dan mengelola seluruh data inventaris.


## Cara Instalasi di Localhost (XAMPP / Laragon)

1. Salin folder proyek ini ke dalam direktori server lokal:
   - **XAMPP:** `C:\xampp\htdocs\proyek-inventaris`
   - **Laragon:** `C:\laragon\www\proyek-inventaris`
2. Jalankan layanan **Apache** dan **MySQL**.
3. Buka **phpMyAdmin** (`http://localhost/phpmyadmin`), lalu buat database baru bernama **`db_inventaris`**.
4. Pilih database `db_inventaris`, masuk ke tab **Import**, pilih file **`database.sql`** dari folder proyek, lalu klik **Import / Go**.
5. Sesuaikan konfigurasi koneksi di `config/koneksi.php` jika _username_ atau _password_ MySQL berbeda (default: `host = 127.0.0.1`, `user = root`, `password = ''`).
6. Buka aplikasi di browser melalui:
   `http://localhost/proyek-inventaris`

## Akun Demo

- **Username:** andika28
- **Password:** andika12345
