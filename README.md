# BEBAS Studio - Sistem Pemesanan Tiket Bioskop

Aplikasi web pemesanan tiket bioskop. Mendukung dua peran pengguna (`admin` dan `penonton`)

## Fitur Utama

* **Halaman Publik (`index.php`, `film.php`):**
  * *Hero banner slider* otomatis dilengkapi tombol navigasi panah kiri-kanan dan indikator *dot*.
  * Katalog film **Sedang Tayang** dan **Segera Tayang** yang terurut konsisten berdasarkan `id_film`.
  * Halaman detail film beserta jadwal tayang dan ketersediaan studio.
* **Penonton (`penonton/`):** Registrasi dan login akun, pemilihan kursi interaktif, pembayaran tiket, riwayat transaksi, dan cetak tiket.
* **Admin (`admin/`):** Dashboard ringkasan data serta manajemen (CRUD) film, studio, jadwal tayang, pengguna, dan transaksi.

## Menjalankan di Laragon

1. Clone atau ekstrak folder proyek ini ke `C:\laragon\www\bioskop`.
2. Jalankan **Start All** di Laragon, lalu buka phpMyAdmin (`http://localhost/phpmyadmin`).
3. Buat database baru bernama `bioskop`, pilih database tersebut, lalu **Import** file `database/db_bioskop.sql` (file sudah dilengkapi pernyataan `DROP TABLE` sehingga aman jika di-import ulang pada database yang sudah berisi tabel lama, namun akan menimpa data lama).
4. Cek pengaturan koneksi database di `config/db.php` (default Laragon: user `root`, tanpa password).
5. Buka aplikasi melalui browser di `http://localhost/bioskop` atau `http://bioskop.test`.

## Akun Contoh

- **Admin:** `admin@bioskop.test` / `password`
- **Penonton:** `penonton@bioskop.test` / `password`

## Struktur Proyek

* `config/db.php` : koneksi database MySQL menggunakan PDO
* `includes/` : autentikasi (`session`, `helper`, `role`), `header`, dan `footer`
* `auth/` : halaman `login`, `register`, dan `logout`
* `index.php`, `film.php` : halaman utama (hero slider & katalog film) dan detail jadwal film
* `penonton/` : pemilihan kursi, pembayaran, riwayat pesanan, dan tiket (khusus penonton)
* `admin/` : dashboard, CRUD film, studio, jadwal, user, dan transaksi (khusus admin)
* `assets/` : stylesheet (`css/`), skrip (`js/`), dan aset poster film (`img/`)
* `database/db_bioskop.sql` : skema tabel beserta data awal (10 film, 3 studio, 150 kursi, jadwal tayang, dan akun contoh)