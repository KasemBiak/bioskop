-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Nov 29, 2026 at 06:37 AM
-- Server version: 8.0.30
-- PHP Version: 8.1.10

SET FOREIGN_KEY_CHECKS=0;
SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `bioskop`
--

-- --------------------------------------------------------

--
-- Table structure for table `detail_tiket`
--

DROP TABLE IF EXISTS `detail_tiket`;
CREATE TABLE `detail_tiket` (
  `id_detail` int NOT NULL,
  `id_transaksi` int NOT NULL,
  `id_jadwal` int NOT NULL,
  `id_studio` int NOT NULL,
  `id_kursi` int NOT NULL,
  `harga_satuan` decimal(10,2) NOT NULL,
  `status_tiket` enum('belum_dipakai','sudah_dipakai') COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'belum_dipakai'
) ;

-- --------------------------------------------------------

--
-- Table structure for table `films`
--

DROP TABLE IF EXISTS `films`;
CREATE TABLE `films` (
  `id_film` int NOT NULL,
  `judul` varchar(150) COLLATE utf8mb4_general_ci NOT NULL,
  `genre` varchar(50) COLLATE utf8mb4_general_ci NOT NULL,
  `durasi_menit` int NOT NULL,
  `rating_usia` varchar(10) COLLATE utf8mb4_general_ci NOT NULL,
  `sinopsis` text COLLATE utf8mb4_general_ci,
  `poster_url` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `status_tayang` enum('segera_tayang','sedang_tayang','selesai') COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'sedang_tayang',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ;

--
-- Dumping data for table `films`
--

INSERT INTO `films` (`id_film`, `judul`, `genre`, `durasi_menit`, `rating_usia`, `sinopsis`, `poster_url`, `status_tayang`, `created_at`) VALUES
(1, 'Spider-Man: Homecoming', 'Aksi', 133, '13+', 'Peter Parker mencoba membuktikan dirinya sebagai pahlawan sambil menghadapi ancaman Vulture.', 'assets/img/spiderman-homecoming.jpg', 'sedang_tayang', '2026-11-29 03:18:09'),
(2, 'Detik-Detik Proklamasi', 'Drama', 105, 'SU', 'Film karya siswa XII MIPA 2 yang mengangkat peristiwa menjelang proklamasi kemerdekaan Indonesia.', 'assets/img/detik-detik-proklamasi.jpg', 'sedang_tayang', '2026-11-29 03:18:09'),
(3, 'Misteri Topeng Siluman', 'Horor', 95, '17+', 'Misteri di balik sebuah topeng siluman yang membawa teror bagi siapa pun yang menyentuhnya.', 'assets/img/dewi-siluman-ular.jpg', 'segera_tayang', '2026-11-29 03:18:09'),
(4, 'The Dark Knight', 'Aksi', 152, '13+', 'Batman menghadapi ancaman anarkis Joker yang berusaha menguji batas moralitas kota Gotham.', 'assets/img/the-dark-knight.jpg', 'sedang_tayang', '2026-11-29 05:47:12'),
(5, 'Laskar Pelangi', 'Drama', 125, 'SU', 'Kisah inspiratif anak-anak Belitung dan guru mereka dalam memperjuangkan pendidikan di tengah keterbatasan.', 'assets/img/laskar-pelangi.jpg', 'sedang_tayang', '2026-11-29 05:47:12'),
(6, 'Pengabdi Setan', 'Horor', 107, '17+', 'Sebuah keluarga menghadapi kejadian gaib dan rahasia kelam setelah sang ibu meninggal dunia.', 'assets/img/pengabdi-setan.jpg', 'segera_tayang', '2026-11-29 05:47:12'),
(7, 'Keluarga Cemara', 'Family', 110, 'SU', 'Abah dan keluarga beradaptasi dengan kehidupan sederhana di desa setelah mengalami kebangkrutan.', 'assets/img/keluarga-cemara.jpg', 'sedang_tayang', '2026-11-29 05:47:12'),
(8, 'Inside Out 2', 'Family', 96, 'SU', 'Emosi-emosi di kepala Riley menghadapi tamu baru yang rumit saat ia memasuki masa remaja.', 'assets/img/inside-out-2.jpg', 'segera_tayang', '2026-11-29 05:47:12'),
(9, 'Interstellar', 'Adventure', 169, '13+', 'Sekelompok penjelajah antariksa melakukan perjalanan menembus lubang cacing demi mencari planet baru bagi umat manusia.', 'assets/img/interstellar.jpg', 'sedang_tayang', '2026-11-29 05:47:12'),
(10, 'Dune: Part Two', 'Adventure', 166, '13+', 'Paul Atreides bersatu dengan suku Fremen untuk membalas dendam atas kehancuran keluarganya sekaligus menentukan masa depan Arrakis.', 'assets/img/dune-part-two.jpg', 'segera_tayang', '2026-11-29 05:47:12');

-- --------------------------------------------------------

--
-- Table structure for table `jadwal_tayang`
--

DROP TABLE IF EXISTS `jadwal_tayang`;
CREATE TABLE `jadwal_tayang` (
  `id_jadwal` int NOT NULL,
  `id_film` int NOT NULL,
  `id_studio` int NOT NULL,
  `tanggal_tayang` date NOT NULL,
  `jam_mulai` time NOT NULL,
  `jam_selesai` time NOT NULL,
  `harga_tiket` decimal(10,2) NOT NULL
) ;

--
-- Dumping data for table `jadwal_tayang`
--

INSERT INTO `jadwal_tayang` (`id_jadwal`, `id_film`, `id_studio`, `tanggal_tayang`, `jam_mulai`, `jam_selesai`, `harga_tiket`) VALUES
(1, 1, 1, '2026-11-30', '13:00:00', '15:00:00', '40000.00'),
(2, 1, 1, '2026-11-30', '16:00:00', '18:00:00', '45000.00'),
(3, 2, 2, '2026-11-30', '14:00:00', '15:45:00', '40000.00'),
(4, 2, 3, '2026-11-30', '19:00:00', '20:45:00', '75000.00');

-- --------------------------------------------------------

--
-- Table structure for table `kursi`
--

DROP TABLE IF EXISTS `kursi`;
CREATE TABLE `kursi` (
  `id_kursi` int NOT NULL,
  `id_studio` int NOT NULL,
  `kode_kursi` varchar(5) COLLATE utf8mb4_general_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `kursi`
--

INSERT INTO `kursi` (`id_kursi`, `id_studio`, `kode_kursi`) VALUES
(13, 1, 'A1'),
(148, 1, 'A10'),
(28, 1, 'A2'),
(43, 1, 'A3'),
(58, 1, 'A4'),
(73, 1, 'A5'),
(88, 1, 'A6'),
(103, 1, 'A7'),
(118, 1, 'A8'),
(133, 1, 'A9'),
(10, 1, 'B1'),
(145, 1, 'B10'),
(25, 1, 'B2'),
(40, 1, 'B3'),
(55, 1, 'B4'),
(70, 1, 'B5'),
(85, 1, 'B6'),
(100, 1, 'B7'),
(115, 1, 'B8'),
(130, 1, 'B9'),
(7, 1, 'C1'),
(142, 1, 'C10'),
(22, 1, 'C2'),
(37, 1, 'C3'),
(52, 1, 'C4'),
(67, 1, 'C5'),
(82, 1, 'C6'),
(97, 1, 'C7'),
(112, 1, 'C8'),
(127, 1, 'C9'),
(4, 1, 'D1'),
(139, 1, 'D10'),
(19, 1, 'D2'),
(34, 1, 'D3'),
(49, 1, 'D4'),
(64, 1, 'D5'),
(79, 1, 'D6'),
(94, 1, 'D7'),
(109, 1, 'D8'),
(124, 1, 'D9'),
(1, 1, 'E1'),
(136, 1, 'E10'),
(16, 1, 'E2'),
(31, 1, 'E3'),
(46, 1, 'E4'),
(61, 1, 'E5'),
(76, 1, 'E6'),
(91, 1, 'E7'),
(106, 1, 'E8'),
(121, 1, 'E9'),
(14, 2, 'A1'),
(149, 2, 'A10'),
(29, 2, 'A2'),
(44, 2, 'A3'),
(59, 2, 'A4'),
(74, 2, 'A5'),
(89, 2, 'A6'),
(104, 2, 'A7'),
(119, 2, 'A8'),
(134, 2, 'A9'),
(11, 2, 'B1'),
(146, 2, 'B10'),
(26, 2, 'B2'),
(41, 2, 'B3'),
(56, 2, 'B4'),
(71, 2, 'B5'),
(86, 2, 'B6'),
(101, 2, 'B7'),
(116, 2, 'B8'),
(131, 2, 'B9'),
(8, 2, 'C1'),
(143, 2, 'C10'),
(23, 2, 'C2'),
(38, 2, 'C3'),
(53, 2, 'C4'),
(68, 2, 'C5'),
(83, 2, 'C6'),
(98, 2, 'C7'),
(113, 2, 'C8'),
(128, 2, 'C9'),
(5, 2, 'D1'),
(140, 2, 'D10'),
(20, 2, 'D2'),
(35, 2, 'D3'),
(50, 2, 'D4'),
(65, 2, 'D5'),
(80, 2, 'D6'),
(95, 2, 'D7'),
(110, 2, 'D8'),
(125, 2, 'D9'),
(2, 2, 'E1'),
(137, 2, 'E10'),
(17, 2, 'E2'),
(32, 2, 'E3'),
(47, 2, 'E4'),
(62, 2, 'E5'),
(77, 2, 'E6'),
(92, 2, 'E7'),
(107, 2, 'E8'),
(122, 2, 'E9'),
(15, 3, 'A1'),
(150, 3, 'A10'),
(30, 3, 'A2'),
(45, 3, 'A3'),
(60, 3, 'A4'),
(75, 3, 'A5'),
(90, 3, 'A6'),
(105, 3, 'A7'),
(120, 3, 'A8'),
(135, 3, 'A9'),
(12, 3, 'B1'),
(147, 3, 'B10'),
(27, 3, 'B2'),
(42, 3, 'B3'),
(57, 3, 'B4'),
(72, 3, 'B5'),
(87, 3, 'B6'),
(102, 3, 'B7'),
(117, 3, 'B8'),
(132, 3, 'B9'),
(9, 3, 'C1'),
(144, 3, 'C10'),
(24, 3, 'C2'),
(39, 3, 'C3'),
(54, 3, 'C4'),
(69, 3, 'C5'),
(84, 3, 'C6'),
(99, 3, 'C7'),
(114, 3, 'C8'),
(129, 3, 'C9'),
(6, 3, 'D1'),
(141, 3, 'D10'),
(21, 3, 'D2'),
(36, 3, 'D3'),
(51, 3, 'D4'),
(66, 3, 'D5'),
(81, 3, 'D6'),
(96, 3, 'D7'),
(111, 3, 'D8'),
(126, 3, 'D9'),
(3, 3, 'E1'),
(138, 3, 'E10'),
(18, 3, 'E2'),
(33, 3, 'E3'),
(48, 3, 'E4'),
(63, 3, 'E5'),
(78, 3, 'E6'),
(93, 3, 'E7'),
(108, 3, 'E8'),
(123, 3, 'E9');

-- --------------------------------------------------------

--
-- Table structure for table `studios`
--

DROP TABLE IF EXISTS `studios`;
CREATE TABLE `studios` (
  `id_studio` int NOT NULL,
  `nama_studio` varchar(50) COLLATE utf8mb4_general_ci NOT NULL,
  `tipe_studio` enum('reguler','vip','imax') COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'reguler',
  `kapasitas` int NOT NULL
) ;

--
-- Dumping data for table `studios`
--

INSERT INTO `studios` (`id_studio`, `nama_studio`, `tipe_studio`, `kapasitas`) VALUES
(1, 'Studio 1', 'reguler', 50),
(2, 'Studio 2', 'reguler', 50),
(3, 'Studio 3 VIP', 'vip', 50);

-- --------------------------------------------------------

--
-- Table structure for table `transaksi`
--

DROP TABLE IF EXISTS `transaksi`;
CREATE TABLE `transaksi` (
  `id_transaksi` int NOT NULL,
  `kode_booking` varchar(20) COLLATE utf8mb4_general_ci NOT NULL,
  `id_user` int NOT NULL,
  `id_jadwal` int NOT NULL,
  `total_bayar` decimal(10,2) NOT NULL,
  `diskon_member` decimal(10,2) NOT NULL DEFAULT '0.00',
  `metode_pembayaran` enum('qris','transfer_bank','ewallet','kartu_kredit') COLLATE utf8mb4_general_ci NOT NULL,
  `bukti_bayar` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `status_pembayaran` enum('pending','lunas','batal','kadaluarsa') COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'pending',
  `waktu_transaksi` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `batas_bayar` datetime NOT NULL
) ;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id_user` int NOT NULL,
  `nama_lengkap` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `email` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `no_hp` varchar(20) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `role` enum('admin','penonton') COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'penonton',
  `tipe_member` enum('reguler','vip') COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'reguler',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id_user`, `nama_lengkap`, `email`, `password`, `no_hp`, `role`, `tipe_member`, `created_at`) VALUES
(1, 'Administrator', 'admin@bioskop.test', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '081234567890', 'admin', 'reguler', '2026-11-29 03:18:09'),
(4, 'Penonton Contoh', 'penonton@bioskop.test', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '081298765432', 'penonton', 'reguler', '2026-11-29 06:18:27');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `detail_tiket`
--
ALTER TABLE `detail_tiket`
  ADD PRIMARY KEY (`id_detail`),
  ADD UNIQUE KEY `uq_tiket_jadwal_kursi` (`id_jadwal`,`id_kursi`),
  ADD KEY `idx_detail_transaksi` (`id_transaksi`,`id_jadwal`),
  ADD KEY `idx_detail_kursi` (`id_kursi`,`id_studio`),
  ADD KEY `fk_detail_jadwal` (`id_jadwal`,`id_studio`);

--
-- Indexes for table `films`
--
ALTER TABLE `films`
  ADD PRIMARY KEY (`id_film`),
  ADD KEY `idx_films_status` (`status_tayang`);

--
-- Indexes for table `jadwal_tayang`
--
ALTER TABLE `jadwal_tayang`
  ADD PRIMARY KEY (`id_jadwal`),
  ADD UNIQUE KEY `uq_jadwal_id_studio` (`id_jadwal`,`id_studio`),
  ADD UNIQUE KEY `uq_jadwal_slot` (`id_studio`,`tanggal_tayang`,`jam_mulai`),
  ADD KEY `idx_jadwal_film` (`id_film`),
  ADD KEY `idx_jadwal_tanggal` (`tanggal_tayang`);

--
-- Indexes for table `kursi`
--
ALTER TABLE `kursi`
  ADD PRIMARY KEY (`id_kursi`),
  ADD UNIQUE KEY `uq_kursi_studio_kode` (`id_studio`,`kode_kursi`),
  ADD UNIQUE KEY `uq_kursi_id_studio` (`id_kursi`,`id_studio`);

--
-- Indexes for table `studios`
--
ALTER TABLE `studios`
  ADD PRIMARY KEY (`id_studio`),
  ADD UNIQUE KEY `uq_studios_nama` (`nama_studio`);

--
-- Indexes for table `transaksi`
--
ALTER TABLE `transaksi`
  ADD PRIMARY KEY (`id_transaksi`),
  ADD UNIQUE KEY `uq_transaksi_kode` (`kode_booking`),
  ADD UNIQUE KEY `uq_transaksi_id_jadwal` (`id_transaksi`,`id_jadwal`),
  ADD KEY `idx_transaksi_user` (`id_user`),
  ADD KEY `idx_transaksi_jadwal` (`id_jadwal`),
  ADD KEY `idx_transaksi_status` (`status_pembayaran`,`batas_bayar`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id_user`),
  ADD UNIQUE KEY `uq_users_email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `detail_tiket`
--
ALTER TABLE `detail_tiket`
  MODIFY `id_detail` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `films`
--
ALTER TABLE `films`
  MODIFY `id_film` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `jadwal_tayang`
--
ALTER TABLE `jadwal_tayang`
  MODIFY `id_jadwal` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `kursi`
--
ALTER TABLE `kursi`
  MODIFY `id_kursi` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=151;

--
-- AUTO_INCREMENT for table `studios`
--
ALTER TABLE `studios`
  MODIFY `id_studio` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `transaksi`
--
ALTER TABLE `transaksi`
  MODIFY `id_transaksi` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id_user` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `detail_tiket`
--
ALTER TABLE `detail_tiket`
  ADD CONSTRAINT `fk_detail_jadwal` FOREIGN KEY (`id_jadwal`,`id_studio`) REFERENCES `jadwal_tayang` (`id_jadwal`, `id_studio`),
  ADD CONSTRAINT `fk_detail_kursi` FOREIGN KEY (`id_kursi`,`id_studio`) REFERENCES `kursi` (`id_kursi`, `id_studio`),
  ADD CONSTRAINT `fk_detail_transaksi` FOREIGN KEY (`id_transaksi`,`id_jadwal`) REFERENCES `transaksi` (`id_transaksi`, `id_jadwal`) ON DELETE CASCADE;

--
-- Constraints for table `jadwal_tayang`
--
ALTER TABLE `jadwal_tayang`
  ADD CONSTRAINT `fk_jadwal_film` FOREIGN KEY (`id_film`) REFERENCES `films` (`id_film`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_jadwal_studio` FOREIGN KEY (`id_studio`) REFERENCES `studios` (`id_studio`) ON DELETE CASCADE;

--
-- Constraints for table `kursi`
--
ALTER TABLE `kursi`
  ADD CONSTRAINT `fk_kursi_studio` FOREIGN KEY (`id_studio`) REFERENCES `studios` (`id_studio`) ON DELETE CASCADE;

--
-- Constraints for table `transaksi`
--
ALTER TABLE `transaksi`
  ADD CONSTRAINT `fk_transaksi_jadwal` FOREIGN KEY (`id_jadwal`) REFERENCES `jadwal_tayang` (`id_jadwal`),
  ADD CONSTRAINT `fk_transaksi_user` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`);
SET FOREIGN_KEY_CHECKS=1;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
