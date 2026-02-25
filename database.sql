-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Waktu pembuatan: 25 Feb 2026 pada 03.55
-- Versi server: 8.4.3
-- Versi PHP: 8.3.16

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `soal_upload`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `admin_download_logs`
--

CREATE TABLE `admin_download_logs` (
  `id` int NOT NULL,
  `admin_user_id` int DEFAULT NULL,
  `admin_username` varchar(100) DEFAULT NULL,
  `action` varchar(20) NOT NULL,
  `mapel_id` int DEFAULT NULL,
  `mapel_name` varchar(255) DEFAULT NULL,
  `is_complete` tinyint(1) NOT NULL DEFAULT '0',
  `files_included` int NOT NULL DEFAULT '0',
  `downloaded_at` datetime NOT NULL,
  `ip_address` varchar(64) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `mapels`
--

CREATE TABLE `mapels` (
  `id` int NOT NULL,
  `name` varchar(191) NOT NULL,
  `admin_zip_download_count` int NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data untuk tabel `mapels`
--

INSERT INTO `mapels` (`id`, `name`, `admin_zip_download_count`) VALUES
(1, 'Pendidikan Agama Islam dan Budi Pekerti', 0),
(2, 'Pendidikan Agama Kristen dan Budi Pekerti', 0),
(3, 'Pendidikan Agama Hindu  dan Budi Pekerti', 0),
(4, 'Pendidikan Pancasila', 0),
(5, 'Bahasa Indonesia', 0),
(6, 'Pendidikan Jasmani', 0),
(7, 'Sejarah', 0),
(8, 'Seni dan Budaya', 0),
(9, 'Matematika', 0),
(10, 'Bahasa Inggris', 0),
(11, 'Informatika', 0),
(12, 'Projek Ilmu Pengetahuan Alam dan Sosial', 0),
(13, 'Dasar Program Keahlian Perhotelan', 0),
(14, 'Dasar Program Keahlian Kuliner', 0),
(15, 'Dasar Program Keahlian Kecantikan', 0),
(16, 'Dasar Program Keahlian Busana', 0),
(17, 'Dasar Program Keahlian DKV', 0),
(18, 'Konsentrasi Keahlian Keahlian Perhotelan', 0),
(19, 'Konsentrasi Keahlian Keahlian Kuliner', 0),
(20, 'Konsentrasi Keahlian Keahlian Kecantikan', 0),
(21, 'Konsentrasi Keahlian Keahlian Busana', 0),
(22, 'Konsentrasi Keahlian Keahlian DKV', 0),
(23, 'Kreativitas', 0),
(24, 'Bahasa Jepang', 0),
(25, 'Bahasa Jerman', 0),
(26, 'Koding dan AI', 0),
(27, 'Mapil DKV', 0),
(28, 'Mapil Kuliner', 0),
(29, 'Mapil Kecantikan', 0),
(30, 'Mapil Matematika', 0),
(31, 'Bahasa Daerah', 0);

-- --------------------------------------------------------

--
-- Struktur dari tabel `uploads`
--

CREATE TABLE `uploads` (
  `id` int NOT NULL,
  `mapel_id` int NOT NULL,
  `slot` varchar(32) NOT NULL,
  `file_path` text NOT NULL,
  `original_name` varchar(255) NOT NULL,
  `uploaded_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `users`
--

CREATE TABLE `users` (
  `id` int NOT NULL,
  `username` varchar(64) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('admin','guru','admin_dl') NOT NULL,
  `mapel_id` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data untuk tabel `users`
--

INSERT INTO `users` (`id`, `username`, `password_hash`, `role`, `mapel_id`, `created_at`) VALUES
(1, 'admin', '$2y$12$I7iL46lJ3PmF/oJRBU8jdeEmmdAGtZ70UP8ABk3MSNEWG4yzU93cm', 'admin', NULL, '2026-02-24 16:42:16'),
(2, 'pai', '$2y$10$Dv7ma.Ce2CxhpnUE/B2Vne.LN3c2wMg2zABFiHa2/KSyMGUgG8NOC', 'guru', 1, '2026-02-24 16:49:32'),
(3, 'pak', '$2y$10$HwR0bbsi4j2znFlUtfmedOSKa0wdLG04A3pD1lGFas5s4DNRk5KSS', 'guru', 2, '2026-02-24 16:49:32'),
(4, 'pah', '$2y$10$TrkGlnQatHct4B8/jqZxf.pxWRefayKNO.bnNMv8qdcqDSc76YmAm', 'guru', 3, '2026-02-24 16:49:33'),
(5, 'pp', '$2y$10$nVj7Xp1ObSeLNbJ6pFtrjeMpnO.8TEYfG7IotFR7MmOP3wvz/ulwW', 'guru', 4, '2026-02-24 16:49:33'),
(6, 'bind', '$2y$10$YFYnzFqKUIz5muSa2YdDmOWX6eX6HOovmwVYKpMmFSWWFef9Xinty', 'guru', 5, '2026-02-24 16:49:33'),
(7, 'Olahraga', '$2y$10$99IhS88CTB7ZcwI6df4NvODRZyOzDDOeukNbrvhZqOE1MIaP2MQ4m', 'guru', 6, '2026-02-24 16:49:33'),
(8, 'sej', '$2y$10$hFDMupGoWOiKUNHs5rBPk.2XwjLwoqY8Ez.Qpaw5WGo0DYED07XLm', 'guru', 7, '2026-02-24 16:49:33'),
(9, 'seni', '$2y$10$kzRJfvMyp86i4FStnJUije729LzJ47e6VsvypIO2bG2b1QmEbBf8m', 'guru', 8, '2026-02-24 16:49:33'),
(10, 'mat', '$2y$10$Hfu8EcPo4138324coyyRDutHgjVR8XTVNn4Xon2bN7B1cICa7TXX.', 'guru', 9, '2026-02-24 16:49:33'),
(11, 'bing', '$2y$10$2/lniEFmj76qIbOZQXxRT.qMrYsNisLr0AWQtX1NBouiNkvlk5YLK', 'guru', 10, '2026-02-24 16:49:33'),
(12, 'inf', '$2y$10$tC9B9MKdq7SEfd1KjQqfD.b5s4HlDSmCiGAvvkaO0Qxs6oFhYDvcW', 'guru', 11, '2026-02-24 16:49:33'),
(13, 'pipas', '$2y$10$XgmJVuiPiTErk.0ydjqO.O6XDfKlregdHCmFYpstWO/Rj25owLTaa', 'guru', 12, '2026-02-24 16:49:33'),
(14, 'dphotel', '$2y$10$DGSP.9bEAUQrSlD3Hj1Xf.nduz2nH0OmioyaXAcKctIqiZMnOKbBi', 'guru', 13, '2026-02-24 16:49:33'),
(15, 'dpkuliner', '$2y$10$nqZDnw.mUZmtxeB.LZiONeAJPireZ0Vzvehli/3Us0T4WLoTTpH36', 'guru', 14, '2026-02-24 16:49:33'),
(16, 'dpkecantikan', '$2y$10$FcpwHs1Yj31doSJ.ZSe.Tu6Le1sNCWS6w.wxXTd60TZQMF8CsM86K', 'guru', 15, '2026-02-24 16:49:33'),
(17, 'dpbusana', '$2y$10$gPhYph4fcEW2LI2rpTco7u0MIp8rF.LeL/lgxhe8K7Nb1K0THwKGG', 'guru', 16, '2026-02-24 16:49:33'),
(18, 'dpdkv', '$2y$10$uqkAOPFzRneFPvYE1SBWZ.GZ809VZ/8pzgtpZa4Jy3uQXlkO0V/gC', 'guru', 17, '2026-02-24 16:49:34'),
(19, 'kkhotel', '$2y$10$lQ71EWooyQ9.geUbUP0.xO7cK5TTH4qq18qZo3N5QmjF961uCVew2', 'guru', 18, '2026-02-24 16:49:34'),
(20, 'kkkuliner', '$2y$10$rGFlh6AHE5YfiOLiFKC7WeVj0289Se2tiyDE8FbC1oqqd7wqXJXm.', 'guru', 19, '2026-02-24 16:49:34'),
(21, 'kkkecantikan', '$2y$10$3zekRrnC9/byYbgVmXG0AOOSL5o8ICH5gQ8GKL.mar6sBQXRGQkLK', 'guru', 20, '2026-02-24 16:49:34'),
(22, 'kkbusan', '$2y$10$1.ujwxbc1llJFZC3AUP9nO7L64ICjkMy9qUr6I.r.syqtS7iwgMWu', 'guru', 21, '2026-02-24 16:49:34'),
(23, 'kkdkv', '$2y$10$FfsHAK6J02ewPjPCBTBP1.FD4AuQRsATGnPik0VBCcCUYNNDFSSUe', 'guru', 22, '2026-02-24 16:49:34'),
(24, 'Inovasi dan Kewirausahaan', '$2y$10$RgY0KILenWN/MXQiCuO.2eTPmyeUu1tIrOBrP/MZp42p7xjV43Gmq', 'guru', 23, '2026-02-24 16:49:34'),
(25, 'jepang', '$2y$10$x0ZBgswufKOU11g3FQul/OLgxa4pgm9.36ae6MQOmN2rqRzoTXnw6', 'guru', 24, '2026-02-24 16:49:34'),
(26, 'jerman', '$2y$10$xJOl7ldNmAljgGuIYHmGJOGk6avETQgT1CL.hyF5ndjA9CzHhnJFK', 'guru', 25, '2026-02-24 16:49:34'),
(27, 'koding', '$2y$10$rEc1aMahICVd3an4XtqJ4eQGY50Wjza43u9cEosCOm7Em9koBSQgi', 'guru', 26, '2026-02-24 16:49:34'),
(28, 'dkv', '$2y$10$3AfYsIpOdRChNT0b9vXO3.iQUGypV85n.XF9td.k6boXBuW5hrdvO', 'guru', 27, '2026-02-24 16:49:34'),
(29, 'kuliner', '$2y$10$dUBJg3vUt3FvyOjRdQDDTOqnt1TeITfr.iUVryYFbdzX.kWhwCfRy', 'guru', 28, '2026-02-24 16:49:34'),
(30, 'kecantikan', '$2y$10$SjHbqK2D/KZ5wpVDftDo6entno1c52XsV72vqRHx26LtZCyMDjFf.', 'guru', 29, '2026-02-24 16:49:34'),
(31, 'matlan', '$2y$10$/hSXCYM5k0M.TskifSW.fen6pO7g4e6L5Pj0vWyKJlO0DTkMvV89O', 'guru', 30, '2026-02-24 16:49:34'),
(32, 'kurikulum', '$2y$10$XMjGGKLwyYck26GmqHdTtueMuEyGJccbPKEeXJbbs0G/cFwUoDtRm', 'admin_dl', NULL, '2026-02-25 00:27:33'),
(33, 'bader', '$2y$10$.9bO1D3.pCafdT2kQS/GVeyx9oulr5bDd6CutRUMY1X9J6M.9mfbC', 'guru', 31, '2026-02-25 03:02:26');

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `admin_download_logs`
--
ALTER TABLE `admin_download_logs`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `mapels`
--
ALTER TABLE `mapels`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indeks untuk tabel `uploads`
--
ALTER TABLE `uploads`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_mapel_slot` (`mapel_id`,`slot`),
  ADD UNIQUE KEY `uniq_mapel_slot` (`mapel_id`,`slot`);

--
-- Indeks untuk tabel `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD KEY `fk_users_mapel` (`mapel_id`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `admin_download_logs`
--
ALTER TABLE `admin_download_logs`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `mapels`
--
ALTER TABLE `mapels`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=32;

--
-- AUTO_INCREMENT untuk tabel `uploads`
--
ALTER TABLE `uploads`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `users`
--
ALTER TABLE `users`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=34;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `uploads`
--
ALTER TABLE `uploads`
  ADD CONSTRAINT `fk_upload_mapel` FOREIGN KEY (`mapel_id`) REFERENCES `mapels` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_uploads_mapel` FOREIGN KEY (`mapel_id`) REFERENCES `mapels` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `fk_users_mapel` FOREIGN KEY (`mapel_id`) REFERENCES `mapels` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
