-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Waktu pembuatan: 04 Jun 2026 pada 06.05
-- Versi server: 8.0.30
-- Versi PHP: 8.1.10

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `spp_ns`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `biaya`
--

CREATE TABLE `biaya` (
  `id_biaya` int NOT NULL,
  `jumlah_spp` int DEFAULT NULL,
  `tahun_ajaran` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data untuk tabel `biaya`
--

INSERT INTO `biaya` (`id_biaya`, `jumlah_spp`, `tahun_ajaran`) VALUES
(1, 150000, '2024/2025'),
(2, 150000, '2025/2026'),
(3, 200000, '2024/2025'),
(4, 200000, '2025/2026'),
(5, 175000, '2024/2025'),
(6, 175000, '2025/2026'),
(7, 125000, '2024/2025'),
(8, 125000, '2025/2026'),
(9, 100000, '2024/2025'),
(10, 100000, '2025/2026');

-- --------------------------------------------------------

--
-- Struktur dari tabel `guru`
--

CREATE TABLE `guru` (
  `id_guru` int NOT NULL,
  `nama_guru` varchar(50) DEFAULT NULL,
  `status` enum('kepsek','bendahara') DEFAULT NULL,
  `username` varchar(200) DEFAULT NULL,
  `password` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data untuk tabel `guru`
--

INSERT INTO `guru` (`id_guru`, `nama_guru`, `status`, `username`, `password`) VALUES
(1, 'Hasna Waja Ngeru', 'bendahara', 'bendahara1', '6055f5e3a07e8afbe2c365a4a89a4cc2'),
(2, 'Kepala Sekolah SMK', 'kepsek', 'kepsek1', '09d1999c9d753417f55d818048c335a6');

-- --------------------------------------------------------

--
-- Struktur dari tabel `orang_tua`
--

CREATE TABLE `orang_tua` (
  `id_ortu` int NOT NULL,
  `nama_ortu` varchar(50) DEFAULT NULL,
  `pekerjaan` varchar(50) DEFAULT NULL,
  `nik` varchar(50) DEFAULT NULL,
  `password` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data untuk tabel `orang_tua`
--

INSERT INTO `orang_tua` (`id_ortu`, `nama_ortu`, `pekerjaan`, `nik`, `password`) VALUES
(1, 'Bapak Andi', 'Petani', '5301120101700001', 'andi123'),
(2, 'Ibu Sulastri', 'Guru', '5301120202700002', 'sulastri123'),
(3, 'Bapak Joko', 'Wiraswasta', '5301120303700003', 'joko123'),
(4, 'Ibu Maria', 'Perawat', '5301120404700004', 'maria123'),
(5, 'Bapak Daniel', 'Sopir', '5301120505700005', 'daniel123'),
(6, 'Ibu Nurhayati', 'Pedagang', '5301120606700006', 'nur123'),
(7, 'Bapak Kevin', 'Programmer', '5301120707700007', 'kevin123'),
(8, 'Ibu Yohana', 'Desainer', '5301120808700008', 'yohana123'),
(9, 'Bapak Fajar', 'Teknisi', '5301120909700009', 'fajar123'),
(10, 'Ibu Clara', 'Dokter', '5301121010700010', 'clara123');

-- --------------------------------------------------------

--
-- Struktur dari tabel `pembayaran`
--

CREATE TABLE `pembayaran` (
  `id_pembayaran` int NOT NULL,
  `tanggal_pembayaran` date DEFAULT NULL,
  `jumlah` int DEFAULT NULL,
  `id_siswa` int DEFAULT NULL,
  `id_guru` int DEFAULT NULL,
  `id_tagihan` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data untuk tabel `pembayaran`
--

INSERT INTO `pembayaran` (`id_pembayaran`, `tanggal_pembayaran`, `jumlah`, `id_siswa`, `id_guru`, `id_tagihan`) VALUES
(1, '2026-06-02', 150000, 13, 1, 1),
(2, '2026-06-04', 150000, 18, 1, 2),
(3, '2026-06-04', 100000, 8, 1, 4),
(4, '2026-06-04', 50000, 8, 1, 4);

-- --------------------------------------------------------

--
-- Struktur dari tabel `siswa`
--

CREATE TABLE `siswa` (
  `id_siswa` int NOT NULL,
  `nama_siswa` varchar(50) DEFAULT NULL,
  `kelas` varchar(50) DEFAULT NULL,
  `nik` varchar(50) DEFAULT NULL,
  `password` varchar(50) DEFAULT NULL,
  `id_ortu` int DEFAULT NULL,
  `id_biaya` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data untuk tabel `siswa`
--

INSERT INTO `siswa` (`id_siswa`, `nama_siswa`, `kelas`, `nik`, `password`, `id_ortu`, `id_biaya`) VALUES
(8, 'Ahmad Rizki', 'X DKV 1', '5301121201080001', '8de13959395270bf9d6819f818ab1a00', 1, 1),
(9, 'Siti Aulia', 'X DKV 2', '5301122503080002', '5c2e4a2563f9f4427955422fe1402762', 2, 2),
(10, 'Budi Santoso', 'X PPLG 1', '5301120707070003', '9c5fa085ce256c7c598f6710584ab25d', 3, 3),
(11, 'Maria Yosephine', 'XI DKV 1', '5301121909070004', 'f8461b554d59b3014e8ff5165dc62fac', 4, 4),
(12, 'Daniel Manu', 'XI PPLG 1', '5301123011060005', 'b5ea8985533defbf1d08d5ed2ac8fe9b', 5, 5),
(13, 'Nur Azizah', 'XII DKV 1', '5301121402060006', 'ed1e56ef963bb91c45a14a50c2f3cd95', 6, 6),
(14, 'Kevin Andreas', 'XII PPLG 1', '5301120808050007', 'd2e7a2105d0fb461fe6f2858cc33942f', 7, 7),
(15, 'Yohana Bunga', 'X DKV 3', '5301120305080008', '3a6010ce4056d4020e0c7906aadcc301', 8, 8),
(16, 'Fajar Pratama', 'XI PPLG 2', '5301122210070009', '7bedc9fd30769590c992b8f7f23738f7', 9, 9),
(17, 'Clara Melati', 'XII DKV 2', '5301120112050010', 'aabc8a500e43c8cd96774aa15f17ca4d', 10, 10),
(18, 'Muhammad Abdurahim', 'XII DKV 2', '53016574934001', '0454320b79c18d69ecba9040203d9d2b', 1, 1);

-- --------------------------------------------------------

--
-- Struktur dari tabel `tagihan`
--

CREATE TABLE `tagihan` (
  `id_tagihan` int NOT NULL,
  `jumlah_tagihan` int DEFAULT NULL,
  `sisa` int DEFAULT '0',
  `total_dibayar` int DEFAULT '0',
  `tanggal_tagihan` date DEFAULT NULL,
  `bulan` varchar(50) DEFAULT NULL,
  `status` enum('Lunas','Belum') DEFAULT NULL,
  `id_siswa` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data untuk tabel `tagihan`
--

INSERT INTO `tagihan` (`id_tagihan`, `jumlah_tagihan`, `sisa`, `total_dibayar`, `tanggal_tagihan`, `bulan`, `status`, `id_siswa`) VALUES
(1, 150000, 0, 0, '2026-06-02', 'Maret', 'Lunas', 13),
(2, 150000, 0, 0, '2026-06-04', 'Juni', 'Lunas', 18),
(3, 150000, 0, 0, '2026-06-04', 'Februari', 'Belum', 11),
(4, 150000, 0, 0, '2026-06-04', 'Juni', 'Lunas', 8),
(5, 150000, 0, 0, '2026-06-04', 'Mei', 'Belum', 16);

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `biaya`
--
ALTER TABLE `biaya`
  ADD PRIMARY KEY (`id_biaya`);

--
-- Indeks untuk tabel `guru`
--
ALTER TABLE `guru`
  ADD PRIMARY KEY (`id_guru`);

--
-- Indeks untuk tabel `orang_tua`
--
ALTER TABLE `orang_tua`
  ADD PRIMARY KEY (`id_ortu`);

--
-- Indeks untuk tabel `pembayaran`
--
ALTER TABLE `pembayaran`
  ADD PRIMARY KEY (`id_pembayaran`),
  ADD KEY `id_siswa` (`id_siswa`),
  ADD KEY `id_guru` (`id_guru`),
  ADD KEY `id_tagihan` (`id_tagihan`);

--
-- Indeks untuk tabel `siswa`
--
ALTER TABLE `siswa`
  ADD PRIMARY KEY (`id_siswa`),
  ADD KEY `id_ortu` (`id_ortu`),
  ADD KEY `id_biaya` (`id_biaya`);

--
-- Indeks untuk tabel `tagihan`
--
ALTER TABLE `tagihan`
  ADD PRIMARY KEY (`id_tagihan`),
  ADD KEY `id_siswa` (`id_siswa`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `biaya`
--
ALTER TABLE `biaya`
  MODIFY `id_biaya` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT untuk tabel `guru`
--
ALTER TABLE `guru`
  MODIFY `id_guru` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT untuk tabel `orang_tua`
--
ALTER TABLE `orang_tua`
  MODIFY `id_ortu` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT untuk tabel `pembayaran`
--
ALTER TABLE `pembayaran`
  MODIFY `id_pembayaran` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT untuk tabel `siswa`
--
ALTER TABLE `siswa`
  MODIFY `id_siswa` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT untuk tabel `tagihan`
--
ALTER TABLE `tagihan`
  MODIFY `id_tagihan` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `pembayaran`
--
ALTER TABLE `pembayaran`
  ADD CONSTRAINT `pembayaran_ibfk_1` FOREIGN KEY (`id_siswa`) REFERENCES `siswa` (`id_siswa`) ON DELETE CASCADE,
  ADD CONSTRAINT `pembayaran_ibfk_2` FOREIGN KEY (`id_guru`) REFERENCES `guru` (`id_guru`) ON DELETE CASCADE,
  ADD CONSTRAINT `pembayaran_ibfk_3` FOREIGN KEY (`id_tagihan`) REFERENCES `tagihan` (`id_tagihan`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `siswa`
--
ALTER TABLE `siswa`
  ADD CONSTRAINT `siswa_ibfk_1` FOREIGN KEY (`id_ortu`) REFERENCES `orang_tua` (`id_ortu`) ON DELETE CASCADE,
  ADD CONSTRAINT `siswa_ibfk_2` FOREIGN KEY (`id_biaya`) REFERENCES `biaya` (`id_biaya`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `tagihan`
--
ALTER TABLE `tagihan`
  ADD CONSTRAINT `tagihan_ibfk_1` FOREIGN KEY (`id_siswa`) REFERENCES `siswa` (`id_siswa`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
