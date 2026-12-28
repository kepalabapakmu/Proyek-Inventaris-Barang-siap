-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 28 Des 2026 pada 12.27
-- Versi server: 10.4.32-MariaDB
-- Versi PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_inventaris`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `barang`
--

CREATE TABLE `barang` (
  `id_barang` int(11) NOT NULL,
  `id_kategori` int(11) NOT NULL,
  `kode_barang` varchar(30) NOT NULL,
  `nama_barang` varchar(100) NOT NULL,
  `stok` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `foto` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `barang`
--

INSERT INTO `barang` (`id_barang`, `id_kategori`, `kode_barang`, `nama_barang`, `stok`, `foto`) VALUES
(1, 4, 'BRG001', 'KEYBOARD', 10, NULL),
(2, 1, 'BRG002', 'MONITOR', 11, NULL),
(3, 1, 'BRG003', 'CHARGERAN', 8, NULL),
(4, 4, 'BRG004', 'ROBOTICAL', 13, NULL),
(5, 1, 'BRG006', 'KABEL LAN', 10, 'd815db0b53118c05c309ef7d6797338e.png'),
(6, 5, 'BRG005', 'Headset Gaming 3,5 mm dengan Mikrofon', 7, 'c071b0e6e1124bff5c2353b997f11982.png'),
(7, 6, 'BRG007', 'Kabel HDMI 2 Meter', 13, 'bfd9b66b0b952ef35507a0c412caba9d.png'),
(8, 6, 'BRG008', 'Hub USB 3.0 4 Port', 5, '20dd6afe0d30774b7cd27f1bada57011.png'),
(9, 7, 'BRG009', 'SSD SATA 2,5 Inci 512 GB', 3, 'ca3c836996d067e93950339c0f5024cc.png'),
(10, 7, 'BRG010', 'Flashdisk USB 3.0 64 GB', 0, '710a11ced5fff585699980901c6fb1aa.png'),
(11, 8, 'BRG011', 'Webcam USB Full HD 1080p', 8, '8a2ad754fc973441b729771a639fae7b.png'),
(12, 9, 'BRG012', 'Mousepad Desk Mat 80 x 30 cm', 11, 'f6ab330498d07623ace7083fc2e9f1ba.png'),
(13, 10, 'BRG020', 'Mouse', 0, 'da2334af97e0eb48c0696a28ba18303c.jpg');

-- --------------------------------------------------------

--
-- Struktur dari tabel `kategori`
--

CREATE TABLE `kategori` (
  `id_kategori` int(11) NOT NULL,
  `nama_kategori` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `kategori`
--

INSERT INTO `kategori` (`id_kategori`, `nama_kategori`) VALUES
(1, 'ELEKTRONIK'),
(4, 'TEKNOLOGI'),
(5, 'Audio'),
(6, 'Kabel & Konektivitas'),
(7, 'Penyimpanan'),
(8, 'Periferal'),
(9, 'Aksesori Meja'),
(10, 'Komponen VC');

-- --------------------------------------------------------

--
-- Struktur dari tabel `mutasi_stok`
--

CREATE TABLE `mutasi_stok` (
  `id_mutasi` int(11) NOT NULL,
  `id_barang` int(11) NOT NULL,
  `jenis` enum('masuk','keluar') NOT NULL,
  `jumlah` int(10) UNSIGNED NOT NULL,
  `waktu` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `mutasi_stok`
--

INSERT INTO `mutasi_stok` (`id_mutasi`, `id_barang`, `jenis`, `jumlah`, `waktu`) VALUES
(1, 3, 'masuk', 2, '2026-12-19 06:54:33'),
(2, 3, 'keluar', 1, '2026-12-19 06:57:07'),
(3, 1, 'masuk', 10, '2026-12-19 15:07:58'),
(4, 5, 'masuk', 10, '2026-12-19 15:08:32'),
(5, 2, 'masuk', 11, '2026-12-19 15:08:52'),
(6, 4, 'masuk', 13, '2026-12-19 15:09:01'),
(7, 3, 'masuk', 7, '2026-12-19 15:09:23'),
(8, 6, 'masuk', 7, '2026-12-19 15:36:28'),
(9, 7, 'masuk', 16, '2026-12-19 15:36:28'),
(10, 8, 'masuk', 5, '2026-12-19 15:36:28'),
(11, 9, 'masuk', 3, '2026-12-19 15:36:28'),
(12, 11, 'masuk', 8, '2026-12-19 15:36:28'),
(13, 12, 'masuk', 11, '2026-12-19 15:36:28'),
(14, 7, 'keluar', 3, '2026-12-19 15:57:55');

-- --------------------------------------------------------

--
-- Struktur dari tabel `users`
--

CREATE TABLE `users` (
  `id_user` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password_hash` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `users`
--

INSERT INTO `users` (`id_user`, `username`, `password_hash`) VALUES
(1, 'tes_inventaris', '$2y$10$iT9/wgY9vJvV4Esd4KU5hudk44DlXKPxO/qaX/MTtIQnb6dJXQSJ2'),
(2, 'sayangku', '$2y$10$z4LV5BoPVBglMVKb54ugH.q9hxpXZ6SlGY31n7fbUkbCk0Ye9/eOG'),
(3, 'udin123456', '$2y$10$Kji44jNbt8oY3kE6w9CjG.EGSjc8viyzl3y.lQ8EElIuR5PcwPunC'),
(4, 'andika28', '$2y$10$TXesZkk62MPUErLII0By.eHwkHtavtNn2s0xhRUW/dIQ0kb0PNs6S');

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `barang`
--
ALTER TABLE `barang`
  ADD PRIMARY KEY (`id_barang`),
  ADD UNIQUE KEY `uq_barang_kode` (`kode_barang`),
  ADD KEY `fk_barang_kategori` (`id_kategori`);

--
-- Indeks untuk tabel `kategori`
--
ALTER TABLE `kategori`
  ADD PRIMARY KEY (`id_kategori`);

--
-- Indeks untuk tabel `mutasi_stok`
--
ALTER TABLE `mutasi_stok`
  ADD PRIMARY KEY (`id_mutasi`),
  ADD KEY `fk_mutasi_barang` (`id_barang`);

--
-- Indeks untuk tabel `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id_user`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `barang`
--
ALTER TABLE `barang`
  MODIFY `id_barang` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT untuk tabel `kategori`
--
ALTER TABLE `kategori`
  MODIFY `id_kategori` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT untuk tabel `mutasi_stok`
--
ALTER TABLE `mutasi_stok`
  MODIFY `id_mutasi` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT untuk tabel `users`
--
ALTER TABLE `users`
  MODIFY `id_user` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `barang`
--
ALTER TABLE `barang`
  ADD CONSTRAINT `fk_barang_kategori` FOREIGN KEY (`id_kategori`) REFERENCES `kategori` (`id_kategori`);

--
-- Ketidakleluasaan untuk tabel `mutasi_stok`
--
ALTER TABLE `mutasi_stok`
  ADD CONSTRAINT `fk_mutasi_barang` FOREIGN KEY (`id_barang`) REFERENCES `barang` (`id_barang`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
