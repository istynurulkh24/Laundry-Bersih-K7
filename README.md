# Laundry Bersih K7

## Deskripsi Proyek
Laundry Bersih K7 merupakan aplikasi berbasis website yang digunakan untuk membantu proses pengelolaan layanan laundry. Aplikasi ini dibuat untuk mempermudah pencatatan pemesanan laundry dan melihat laporan transaksi.

## Fitur Aplikasi
Aplikasi Laundry Bersih K7 memiliki fitur utama:
1. **Pemesanan:** Digunakan untuk memasukkan dan mengelola data pemesanan laundry.
2. **Laporan Transaksi:** Digunakan untuk melihat informasi dan laporan transaksi laundry.

## Teknologi yang Digunakan
Berikut versi teknologi yang terpasang pada lingkungan pengembangan saat pemeriksaan dilakukan:

| Teknologi | Versi |
|---|---|
| XAMPP Control Panel | v3.3.0 |
| PHP | 8.3.36 |
| MariaDB | 10.11.16 |
| phpMyAdmin | 5.2.3 |
| Apache | 2.4.65 |
| OpenSSL | 3.5.1 |
| HTML | HTML5 |
| CSS | CSS3 |
| JavaScript | JavaScript sisi klien |

**Catatan:** v3.3.0 merupakan versi XAMPP Control Panel yang terlihat pada komputer pengembang, bukan nomor versi paket distribusi XAMPP secara keseluruhan. Versi PHP diperiksa melalui perintah `php -v`, versi MariaDB melalui query `SELECT VERSION();`, dan versi phpMyAdmin melalui informasi versi pada halaman phpMyAdmin.

Aplikasi menggunakan PHP dengan PDO untuk koneksi database. Nama database yang digunakan adalah `laundry7_db`.
## 4. Struktur database

File `database.sql` membuat database `laundry7_db` dan tabel `laundry_orders`.

| Kolom | Tipe data | Keterangan |
|---|---|---|
| `id` | BIGINT UNSIGNED, AUTO_INCREMENT | Primary key transaksi |
| `created_at` | TIMESTAMP | Waktu pencatatan transaksi |
| `customer_name` | VARCHAR(100) | Nama pelanggan |
| `phone` | VARCHAR(20) | Nomor telepon |
| `service` | VARCHAR(50) | Jenis layanan laundry |
| `weight` | DECIMAL(5,1) | Berat cucian dalam kg |
| `price` | DECIMAL(12,2) | Total harga |
| `notes` | VARCHAR(500) | Catatan pesanan |
| `delivery_method` | VARCHAR(20) | Metode `dropoff` atau `pickup` |
| `has_fragrance` | TINYINT(1) | Penanda penggunaan pewangi |
| `is_express` | TINYINT(1) | Penanda layanan ekspres |
| `delivery_date` | DATE, nullable | Tanggal pengantaran |
| `pickup_date` | DATE, nullable | Tanggal pengambilan |

Kolom `id` merupakan primary key. Indeks `idx_laundry_orders_created_at` dibuat pada kolom `created_at` untuk membantu pencarian/pengurutan berdasarkan waktu transaksi. Tabel menggunakan InnoDB, karakter `utf8mb4`, dan collation `utf8mb4_unicode_ci`.

## 5. Instalasi dan menjalankan aplikasi

1. Instal dan buka XAMPP.
2. Jalankan modul **Apache** dan **MySQL**. Pada paket XAMPP yang digunakan, layanan database ditampilkan sebagai MySQL, sedangkan mesin database yang terdeteksi adalah MariaDB.
3. Ekstrak folder proyek ke direktori `C:\xampp\htdocs\Laundry_Bersih_K7`.
4. Buka `http://localhost/phpmyadmin`.
5. Pilih tab **Import**, pilih file `database.sql` dari folder proyek, lalu tekan **Import** atau **Go**. File SQL akan membuat database `laundry7_db` dan tabel `laundry_orders`.
6. Pastikan konfigurasi koneksi pada `tambahData.php` dan `laporan.php` sesuai dengan akun database lokal. Konfigurasi bawaan proyek:
   - Host: `localhost`
   - Database: `laundry7_db`
   - Username: `root`
   - Password: kosong (konfigurasi standar XAMPP lokal; ubah jika akun lokal menggunakan password).
7. Buka `http://localhost/Laundry_Bersih_K7/` melalui browser. File `index.php` akan mengarahkan pengguna ke `home.php`.
8. Pilih menu **Pesanan** untuk menambahkan data dan menu **Laporan** untuk melihat transaksi.

## 6. Catatan pemeliharaan

- Jangan menghapus `laundry_helpers.php`, karena file tersebut memuat fungsi perhitungan harga dan pemeriksaan/pembaruan kolom skema.
- Simpan salinan cadangan database secara berkala melalui fitur **Export** di phpMyAdmin.
- Untuk penggunaan di server publik, ganti kredensial database bawaan, aktifkan HTTPS, dan lakukan pengujian keamanan serta pencadangan sebelum aplikasi digunakan.

## 7. Lisensi

Proyek ini menggunakan MIT License. Ketentuan lengkap terdapat pada berkas `LICENSE`.

## Persyaratan Instalasi
Sebelum menjalankan aplikasi, pastikan perangkat sudah memiliki:
1. Sistem operasi Windows.
2. XAMPP sebagai server lokal.
3. PHP yang tersedia melalui XAMPP.
4. MySQL/MariaDB sebagai database.
5. Browser seperti Google Chrome atau Mozilla Firefox.
6. Git untuk mengunduh repository (opsional).

## Panduan Instalasi

### 1. Mengunduh Repository
Unduh proyek Laundry Bersih K7 melalui GitHub:

https://github.com/istynurulkh24/Laundry-Bersih-K7

Klik tombol **Code**, kemudian pilih **Download ZIP**.

Ekstrak file ZIP yang sudah diunduh.

### 2. Memindahkan Folder Proyek
Pindahkan folder proyek ke direktori:

`C:\xampp\htdocs\`

Pastikan nama folder proyek adalah:

`Laundry Bersih K7`

### 3. Menjalankan XAMPP
1. Buka aplikasi XAMPP Control Panel.
2. Klik tombol Start pada Apache.
3. Klik tombol Start pada MySQL.
4. Pastikan keduanya berjalan dengan status aktif.

### 4. Membuat Database
1. Buka browser.
2. Masukkan alamat `http://localhost/phpmyadmin`.
3. Pilih menu **New**.
4. Masukkan nama database sesuai konfigurasi database pada file PHP proyek.
5. Klik **Create**.
6. Jika repository menyediakan file database berekstensi `.sql`, pilih database yang dibuat, buka menu **Import**, pilih file tersebut, lalu klik **Import** atau **Go**.

### 5. Mengatur Koneksi Database
Buka file konfigurasi database pada folder proyek.

Periksa pengaturan koneksi MySQL, kemudian sesuaikan dengan konfigurasi XAMPP yang digunakan.

Contoh konfigurasi lokal:

- Host: `localhost`
- Username: `root`
- Password: kosong (jika menggunakan konfigurasi bawaan XAMPP tanpa password)
- Database: sesuaikan dengan nama database yang dibuat.

Pastikan nama database pada konfigurasi PHP sama dengan nama database di phpMyAdmin.

### 6. Menjalankan Website
1. Pastikan Apache dan MySQL sudah aktif.
2. Buka browser.
3. Masukkan alamat berikut:

`http://localhost/Laundry%20Bersih%20K7/`

4. Website Laundry Bersih K7 akan ditampilkan apabila konfigurasi sudah benar.

## Panduan Penggunaan Aplikasi

### 1. Halaman Beranda
Halaman beranda merupakan halaman utama website Laundry Bersih K7. Pada halaman ini pengguna dapat melihat informasi awal aplikasi dan navigasi menuju fitur yang tersedia.

### 2. Menu Pemesanan
Menu pemesanan digunakan untuk melakukan pencatatan pesanan laundry.

Langkah penggunaan:
1. Buka menu **Pesanan**.
2. Isi data pemesanan pada formulir yang tersedia.
3. Periksa kembali data yang dimasukkan.
4. Simpan data pemesanan.
5. Pastikan data berhasil tersimpan.

### 3. Menu Laporan
Menu laporan digunakan untuk melihat laporan transaksi laundry.

Langkah penggunaan:
1. Buka menu **Laporan**.
2. Lihat informasi transaksi yang ditampilkan.
3. Periksa data laporan sesuai transaksi yang telah dicatat.

## Struktur Repository
Repository ini berisi berkas-berkas program dan dokumentasi pendukung aplikasi Laundry Bersih K7.

- `home.php` – Halaman beranda.
- `home.css` – Pengaturan tampilan halaman beranda.
- `tambahData.php` – Halaman pemesanan.
- `laporan.php` – Halaman laporan transaksi.
- `LICENSE` – Lisensi proyek.

Catatan: Struktur di atas merupakan berkas utama yang diketahui. Berkas lainnya dapat dilihat langsung pada repository.

## Lisensi
Proyek Laundry Bersih K7 menggunakan **MIT License**. Pengguna diperbolehkan menggunakan, mempelajari, memodifikasi, dan mendistribusikan proyek sesuai ketentuan lisensi MIT.

## Kontributor
Proyek ini dikembangkan sebagai proyek pembelajaran dan terbuka untuk pengembangan lebih lanjut melalui kontribusi komunitas.
