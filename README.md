# CineKu - Sistem Pemesanan Tiket Bioskop
PHP native + MySQL (PDO), HTML/CSS/JS. Role: `admin` dan `penonton`. Autentikasi memakai Session.

## Menjalankan di Laragon
1. Ekstrak folder ini ke `C:\\laragon\\www\\bioskop`.
2. Start All, buka phpMyAdmin (http://localhost/phpmyadmin), lalu import `database/db_bioskop.sql`
   (otomatis membuat database `bioskop`; import ulang akan MENGHAPUS data lama).
3. Pengaturan koneksi ada di `config/db.php` (default Laragon: root, tanpa password).
4. Buka http://localhost/bioskop atau http://bioskop.test

## Akun contoh (ganti sebelum deploy)
- Admin: admin@bioskop.test / password
- Penonton: penonton@bioskop.test / password

## Struktur
- `config/db.php` : koneksi database
- `includes/` : auth (session, helper, role), header, footer
- `auth/` : login, register, logout
- `index.php`, `film.php` : halaman publik (daftar film, detail + jadwal)
- `penonton/` : pesan kursi, bayar, riwayat, tiket (khusus penonton)
- `admin/` : dashboard, CRUD film, studio, jadwal, user, transaksi (khusus admin)
- `assets/` : css dan js
- `database/db_bioskop.sql` : skema + data awal
