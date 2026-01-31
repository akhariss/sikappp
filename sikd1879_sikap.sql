-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Nov 14, 2025 at 02:02 PM
-- Server version: 10.11.14-MariaDB-cll-lve
-- PHP Version: 8.4.14

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `sikd1879_sikap`
--

-- --------------------------------------------------------

--
-- Table structure for table `absen`
--

CREATE TABLE `absen` (
  `id` int(11) NOT NULL,
  `nim` varchar(15) NOT NULL,
  `tanggal` date NOT NULL,
  `id_mitra` varchar(50) NOT NULL,
  `pj` varchar(100) DEFAULT NULL,
  `status` enum('hadir','izin','sakit','alpha') DEFAULT 'hadir'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `admin`
--

CREATE TABLE `admin` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `nip` varchar(50) NOT NULL,
  `jurusan` varchar(100) DEFAULT NULL,
  `fakultas` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin`
--

INSERT INTO `admin` (`id`, `user_id`, `nama`, `nip`, `jurusan`, `fakultas`) VALUES
(1, 1, 'Super Admin', '1987654321', 'Informatika', 'FITK');

-- --------------------------------------------------------

--
-- Table structure for table `dosen`
--

CREATE TABLE `dosen` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `nama_dosen` varchar(100) NOT NULL,
  `nip` varchar(50) NOT NULL,
  `kontak_dosen` varchar(50) DEFAULT NULL,
  `jurusan` varchar(100) DEFAULT NULL,
  `fakultas` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `dosen`
--

INSERT INTO `dosen` (`id`, `user_id`, `nama_dosen`, `nip`, `kontak_dosen`, `jurusan`, `fakultas`) VALUES
(14, 87, 'namadosen1', 'nipdosen1', 'kontakdosen1', 'Informatika', 'FITK'),
(15, 88, 'namadosen2', 'nipdosen2', 'kontakdosen2', 'Informatika', 'FITK'),
(16, 89, 'namadosen3', 'nipdosen3', 'kontakdosen3', 'Informatika', 'FITK'),
(17, 90, 'namadosen4', 'nipdosen4', 'kontakdosen4', 'Informatika', 'FITK');

-- --------------------------------------------------------

--
-- Table structure for table `kehadiran`
--

CREATE TABLE `kehadiran` (
  `id` int(11) NOT NULL,
  `tanggal` date NOT NULL,
  `keterangan` text DEFAULT NULL,
  `id_mitra` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `kehadiran`
--

INSERT INTO `kehadiran` (`id`, `tanggal`, `keterangan`, `id_mitra`, `created_at`) VALUES
(50, '2025-10-10', 'kehadiran1', 23, '2025-10-21 13:40:46'),
(51, '2025-10-22', 'kehadiran2', 23, '2025-10-21 13:41:02'),
(52, '2025-10-23', 'kehadiran3', 23, '2025-10-21 13:41:21'),
(53, '2025-10-24', 'kehadiran4', 23, '2025-10-21 13:41:38'),
(54, '2025-10-25', 'kehadiran5', 23, '2025-10-21 13:41:56');

-- --------------------------------------------------------

--
-- Table structure for table `kehadiran_detail`
--

CREATE TABLE `kehadiran_detail` (
  `id` int(11) NOT NULL,
  `id_kehadiran` int(11) NOT NULL,
  `nim` varchar(15) NOT NULL,
  `status` enum('hadir','izin','sakit','alpha') DEFAULT 'hadir'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `kehadiran_detail`
--

INSERT INTO `kehadiran_detail` (`id`, `id_kehadiran`, `nim`, `status`) VALUES
(55, 50, 'mnimmhs1', 'hadir'),
(56, 50, 'mnimmhs3', 'izin'),
(57, 50, 'mnimmhs4', 'hadir'),
(58, 51, 'mnimmhs1', 'hadir'),
(59, 51, 'mnimmhs3', 'hadir'),
(60, 51, 'mnimmhs4', 'alpha'),
(61, 52, 'mnimmhs1', 'hadir'),
(62, 52, 'mnimmhs3', 'hadir'),
(63, 52, 'mnimmhs4', 'hadir'),
(64, 53, 'mnimmhs1', 'izin'),
(65, 53, 'mnimmhs3', 'hadir'),
(66, 53, 'mnimmhs4', 'hadir'),
(67, 54, 'mnimmhs1', 'hadir'),
(68, 54, 'mnimmhs3', 'sakit'),
(69, 54, 'mnimmhs4', 'hadir');

-- --------------------------------------------------------

--
-- Table structure for table `kp`
--

CREATE TABLE `kp` (
  `id` int(11) NOT NULL,
  `nim` varchar(15) NOT NULL,
  `judul_kp` varchar(255) NOT NULL,
  `id_mitra` int(11) DEFAULT NULL,
  `file_persetujuan` varchar(255) DEFAULT NULL,
  `alamat` varchar(255) DEFAULT NULL,
  `bidang` varchar(100) DEFAULT NULL,
  `pj` varchar(100) DEFAULT NULL,
  `kontak_pj` varchar(50) DEFAULT NULL,
  `nip` varchar(50) NOT NULL,
  `status_kp` enum('pengajuan','berjalan','selesai','ditolak','diterima') DEFAULT 'pengajuan',
  `keterangan` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `kp`
--

INSERT INTO `kp` (`id`, `nim`, `judul_kp`, `id_mitra`, `file_persetujuan`, `alamat`, `bidang`, `pj`, `kontak_pj`, `nip`, `status_kp`, `keterangan`) VALUES
(16, 'mnimmhs1', 'judulkp1mhs1dosen1berjalan', 23, 'mnimmhs1_persetujuan_16.pdf', 'cirebon', 'infomatika', 'pj mitra1', 'kontak pj mitra1', 'nipdosen1', 'berjalan', NULL),
(17, 'mnimmhs2', 'judulkp2mhs2dosen2diterima', 24, 'mnimmhs2_persetujuan_17.pdf', 'cirebon', 'tambang', 'pj mitra2', 'kontak pj mitra2', 'nipdosen2', 'diterima', NULL),
(18, 'mnimmhs3', 'judulkp3mhs3dosen1selesai', 23, 'mnimmhs3_persetujuan_18.pdf', 'cirebon', 'infomatika', 'pj mitra1', 'kontak pj mitra1', 'nipdosen1', 'selesai', ''),
(19, 'mnimmhs4', 'judulkp4mhs4dosen1ditolak', 23, 'mnimmhs4_persetujuan_19.pdf', 'cirebon', 'infomatika', 'pj mitra1', 'kontak pj mitra1', 'nipdosen1', 'ditolak', NULL),
(20, 'mnimmhs4', 'judulkp5mhs4dosen1berjalan', 23, 'mnimmhs4_persetujuan_20.pdf', 'cirebon', 'infomatika', 'pj mitra1', 'kontak pj mitra1', 'nipdosen1', 'berjalan', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `mahasiswa`
--

CREATE TABLE `mahasiswa` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `nim` varchar(15) NOT NULL,
  `nama_mhs` varchar(100) NOT NULL,
  `kontak_mhs` varchar(50) DEFAULT NULL,
  `jurusan` varchar(100) DEFAULT NULL,
  `fakultas` varchar(100) DEFAULT NULL,
  `ipk` decimal(3,2) DEFAULT NULL,
  `file_khs` varchar(255) DEFAULT NULL,
  `file_krs` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `mahasiswa`
--

INSERT INTO `mahasiswa` (`id`, `user_id`, `nim`, `nama_mhs`, `kontak_mhs`, `jurusan`, `fakultas`, `ipk`, `file_khs`, `file_krs`) VALUES
(16, 92, 'mnimmhs1', 'mhs1', 'kontakmhs1', 'Informatika', 'FITK', 4.00, 'mnimmhs1_KHS.pdf', 'mnimmhs1_KRS.pdf'),
(17, 93, 'mnimmhs2', 'mhs2', 'kontakmhs2', 'Informatika', 'FITK', 2.00, '', 'mnimmhs2_KRS.pdf'),
(18, 94, 'mnimmhs3', 'mhs3', 'kontakmhs2', 'Informatika', 'FITK', 2.00, 'mnimmhs3_KHS.pdf', ''),
(19, 95, 'mnimmhs4', 'mhs4', 'kontakmhs4', 'Informatika', 'FITK', 3.00, '', '');

-- --------------------------------------------------------

--
-- Table structure for table `menilai_dosen`
--

CREATE TABLE `menilai_dosen` (
  `id` int(11) NOT NULL,
  `nim` varchar(15) NOT NULL,
  `nip` varchar(50) NOT NULL,
  `nilai_dosen1` decimal(5,2) DEFAULT 0.00,
  `nilai_dosen2` decimal(5,2) DEFAULT 0.00,
  `nilai_dosen3` decimal(5,2) DEFAULT 0.00,
  `catatan_dosen` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `menilai_dosen`
--

INSERT INTO `menilai_dosen` (`id`, `nim`, `nip`, `nilai_dosen1`, `nilai_dosen2`, `nilai_dosen3`, `catatan_dosen`) VALUES
(13, 'mnimmhs1', 'nipdosen1', 11.95, 0.00, 0.00, 'bagus'),
(14, 'mnimmhs3', 'nipdosen1', 0.00, 90.00, 90.00, 'bagus'),
(15, 'mnimmhs4', 'nipdosen1', 10.00, 10.00, 0.00, 'tingkatkan');

-- --------------------------------------------------------

--
-- Table structure for table `menilai_mitra`
--

CREATE TABLE `menilai_mitra` (
  `id` int(11) NOT NULL,
  `nim` varchar(15) NOT NULL,
  `nip` varchar(50) NOT NULL,
  `id_mitra` varchar(50) NOT NULL,
  `nilai_mitra1` decimal(5,2) DEFAULT 0.00,
  `nilai_mitra2` decimal(5,2) DEFAULT 0.00,
  `nilai_mitra3` decimal(5,2) DEFAULT 0.00,
  `catatan_mitra` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `menilai_mitra`
--

INSERT INTO `menilai_mitra` (`id`, `nim`, `nip`, `id_mitra`, `nilai_mitra1`, `nilai_mitra2`, `nilai_mitra3`, `catatan_mitra`) VALUES
(7, 'mnimmhs3', 'nipdosen1', 'idmitra1', 20.00, 0.00, 10.00, 'jangan males'),
(8, 'mnimmhs1', 'nipdosen1', 'idmitra1', 100.00, 100.00, 0.00, 'bagus banget'),
(9, 'mnimmhs4', 'nipdosen1', 'idmitra1', 90.00, 80.00, 29.00, 'semangat');

-- --------------------------------------------------------

--
-- Table structure for table `mitra`
--

CREATE TABLE `mitra` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `id_mitra` varchar(50) NOT NULL,
  `nama_mitra` varchar(100) NOT NULL,
  `bidang` varchar(100) DEFAULT NULL,
  `alamat` varchar(255) DEFAULT NULL,
  `pemilik` varchar(100) DEFAULT NULL,
  `pj` varchar(100) DEFAULT NULL,
  `kontak_pj` varchar(50) DEFAULT NULL,
  `file_persetujuan` varchar(255) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `mitra`
--

INSERT INTO `mitra` (`id`, `user_id`, `id_mitra`, `nama_mitra`, `bidang`, `alamat`, `pemilik`, `pj`, `kontak_pj`, `file_persetujuan`, `email`) VALUES
(23, 96, 'idmitra1', 'namamitra1', 'infomatika', 'cirebon', 'pemilik mitra1', 'pj mitra1', 'kontak pj mitra1', NULL, 'emailmitra1@gmail.com'),
(24, 97, 'idmitra2', 'namamitra2', 'tambang', 'cirebon', 'pemilik mitra2', 'pj mitra2', 'kontak pj mitra2', NULL, 'emailmitra2@gmail.com'),
(25, 98, 'idmitra3', 'namamitra3', 'finance', 'jakarta', 'pemilik mitra3', 'pj mitra3', 'kontak pj mitra3', NULL, 'emailmitra3@gmail.com');

-- --------------------------------------------------------

--
-- Table structure for table `monitoring`
--

CREATE TABLE `monitoring` (
  `id` int(11) NOT NULL,
  `nim` varchar(15) NOT NULL,
  `nip` varchar(50) NOT NULL,
  `judul` varchar(255) DEFAULT NULL,
  `tanggal_mulai` date DEFAULT NULL,
  `status_akhir` enum('proses','selesai') DEFAULT 'proses'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `monitoring`
--

INSERT INTO `monitoring` (`id`, `nim`, `nip`, `judul`, `tanggal_mulai`, `status_akhir`) VALUES
(23, 'mnimmhs1', 'nipdosen1', 'monitoring1mhs1 ke 1', '2025-10-21', 'proses'),
(24, 'mnimmhs3', 'nipdosen1', 'monitoring1mhs3', '2025-10-30', 'proses'),
(25, 'mnimmhs4', 'nipdosen1', 'monitoring1mhs4', '2025-10-30', 'selesai'),
(27, 'mnimmhs1', 'nipdosen1', 'monitoring1mhs1 ke 2', '2025-10-22', 'proses');

-- --------------------------------------------------------

--
-- Table structure for table `monitoring_detail`
--

CREATE TABLE `monitoring_detail` (
  `id` int(11) NOT NULL,
  `id_monitoring` int(11) NOT NULL,
  `pertemuan_ke` int(11) NOT NULL,
  `tanggal` date NOT NULL,
  `catatan` text DEFAULT NULL,
  `status` enum('pengajuan','revisi','disetujui') NOT NULL,
  `file_monitoring` varchar(255) DEFAULT NULL,
  `agenda` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `monitoring_detail`
--

INSERT INTO `monitoring_detail` (`id`, `id_monitoring`, `pertemuan_ke`, `tanggal`, `catatan`, `status`, `file_monitoring`, `agenda`) VALUES
(29, 23, 1, '2025-10-18', 'bimbingan1', 'disetujui', 'mnimmhs1_monitoring_20251021.pdf', 'agenda1mhs1'),
(30, 23, 2, '2025-10-21', 'revisi', 'revisi', 'mnimmhs1_monitoring_20251021.pdf', 'agenda2mhs1'),
(31, 27, 1, '2025-10-21', '', 'pengajuan', 'mnimmhs1_monitoring_20251021.pdf', 'agenda1mhs1ke2');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('admin','mahasiswa','dosen','mitra') NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password_hash`, `role`, `created_at`) VALUES
(1, 'admin', '$2y$10$Ch0jwY1xs/91EWz6Sid.geTzwk2nPE0io7Mz5xBPlh/isA.GlIQaq', 'admin', '2025-09-11 06:47:39'),
(87, 'dosen1', '$2y$10$xZT3ZtaHk6kyU0z2qXCA8OwX.3UXXAuUkr08zo.DQ0uHi0.zbohG.', 'dosen', '2025-10-21 12:41:13'),
(88, 'dosen2', '$2y$10$twuMwIrN6UJDYQTJJoZRouLvYA8zk7Y67LsiZmpQGq44LgSdl0ycu', 'dosen', '2025-10-21 12:41:36'),
(89, 'dosen3', '$2y$10$QwtEF3bcNwOjYQqGZsyyoO.6dwebqP8rpGKHFCpEbTEJINM.Y0dP2', 'dosen', '2025-10-21 12:41:57'),
(90, 'dosen4', '$2y$10$QuBgowul0uEYOiaFc0OEtuESjFgJhmCu7.mFR0.vKdS.wuWy631F2', 'dosen', '2025-10-21 12:42:27'),
(92, 'mhs1', '$2y$10$izUoXk0pQ9FOdTYdvcsS7.OKFPUY//eQ5E9fKZ0XKAlIiQUeFnkzq', 'mahasiswa', '2025-10-21 12:44:21'),
(93, 'mhs2', '$2y$10$VwPuGH5Y3cIPgp36hM9tWuCWvWDFRI8/iiJuczvHpFlOSO/ePJ7aK', 'mahasiswa', '2025-10-21 12:44:53'),
(94, 'mhs3', '$2y$10$EVuQBIU5teM8rMaJXr1HruSGcvi1r47xZTRh4iz/oTOKJ5EprITEu', 'mahasiswa', '2025-10-21 12:45:21'),
(95, 'mhs4', '$2y$10$38nRIg1YZMkRA26QTqGONOwrrU/PpTqFl/1L8MmohhD5ymUZG2DDm', 'mahasiswa', '2025-10-21 12:45:57'),
(96, 'mitra1', '$2y$10$7Xt2P/jbCL3884iMgvQVJOsOxKJQnxv6nF2bUFlELtG6ZezNJnMo.', 'mitra', '2025-10-21 13:04:59'),
(97, 'mitra2', '$2y$10$7KJ79.2lL0pPbYODj0RG8Ou829thI/5ElXjAXa4uuW3uklYDoB5.K', 'mitra', '2025-10-21 13:09:28'),
(98, 'mitra3', '$2y$10$mEagGl210qEVqDK1jvew4..b45aHw7NCC0gsgSbsVToAYoHzvIjfu', 'mitra', '2025-10-21 13:10:28');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `absen`
--
ALTER TABLE `absen`
  ADD PRIMARY KEY (`id`),
  ADD KEY `nim` (`nim`),
  ADD KEY `id_mitra` (`id_mitra`);

--
-- Indexes for table `admin`
--
ALTER TABLE `admin`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nip` (`nip`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `dosen`
--
ALTER TABLE `dosen`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nip` (`nip`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `kehadiran`
--
ALTER TABLE `kehadiran`
  ADD PRIMARY KEY (`id`),
  ADD KEY `id_mitra` (`id_mitra`);

--
-- Indexes for table `kehadiran_detail`
--
ALTER TABLE `kehadiran_detail`
  ADD PRIMARY KEY (`id`),
  ADD KEY `id_kehadiran` (`id_kehadiran`),
  ADD KEY `nim` (`nim`);

--
-- Indexes for table `kp`
--
ALTER TABLE `kp`
  ADD PRIMARY KEY (`id`),
  ADD KEY `nim` (`nim`),
  ADD KEY `nip` (`nip`),
  ADD KEY `id_mitra` (`id_mitra`);

--
-- Indexes for table `mahasiswa`
--
ALTER TABLE `mahasiswa`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nim` (`nim`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `menilai_dosen`
--
ALTER TABLE `menilai_dosen`
  ADD PRIMARY KEY (`id`),
  ADD KEY `nim` (`nim`),
  ADD KEY `nip` (`nip`);

--
-- Indexes for table `menilai_mitra`
--
ALTER TABLE `menilai_mitra`
  ADD PRIMARY KEY (`id`),
  ADD KEY `nim` (`nim`),
  ADD KEY `nip` (`nip`),
  ADD KEY `id_mitra` (`id_mitra`);

--
-- Indexes for table `mitra`
--
ALTER TABLE `mitra`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `id_mitra` (`id_mitra`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `monitoring`
--
ALTER TABLE `monitoring`
  ADD PRIMARY KEY (`id`),
  ADD KEY `nim` (`nim`),
  ADD KEY `nip` (`nip`);

--
-- Indexes for table `monitoring_detail`
--
ALTER TABLE `monitoring_detail`
  ADD PRIMARY KEY (`id`),
  ADD KEY `id_monitoring` (`id_monitoring`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `absen`
--
ALTER TABLE `absen`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `admin`
--
ALTER TABLE `admin`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `dosen`
--
ALTER TABLE `dosen`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `kehadiran`
--
ALTER TABLE `kehadiran`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=55;

--
-- AUTO_INCREMENT for table `kehadiran_detail`
--
ALTER TABLE `kehadiran_detail`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=70;

--
-- AUTO_INCREMENT for table `kp`
--
ALTER TABLE `kp`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `mahasiswa`
--
ALTER TABLE `mahasiswa`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `menilai_dosen`
--
ALTER TABLE `menilai_dosen`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `menilai_mitra`
--
ALTER TABLE `menilai_mitra`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `mitra`
--
ALTER TABLE `mitra`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=26;

--
-- AUTO_INCREMENT for table `monitoring`
--
ALTER TABLE `monitoring`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=28;

--
-- AUTO_INCREMENT for table `monitoring_detail`
--
ALTER TABLE `monitoring_detail`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=32;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=99;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `absen`
--
ALTER TABLE `absen`
  ADD CONSTRAINT `absen_ibfk_1` FOREIGN KEY (`nim`) REFERENCES `mahasiswa` (`nim`) ON DELETE CASCADE,
  ADD CONSTRAINT `absen_ibfk_2` FOREIGN KEY (`id_mitra`) REFERENCES `mitra` (`id_mitra`) ON DELETE CASCADE;

--
-- Constraints for table `admin`
--
ALTER TABLE `admin`
  ADD CONSTRAINT `admin_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `dosen`
--
ALTER TABLE `dosen`
  ADD CONSTRAINT `dosen_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `kehadiran`
--
ALTER TABLE `kehadiran`
  ADD CONSTRAINT `kehadiran_ibfk_1` FOREIGN KEY (`id_mitra`) REFERENCES `mitra` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `kehadiran_detail`
--
ALTER TABLE `kehadiran_detail`
  ADD CONSTRAINT `kehadiran_detail_ibfk_1` FOREIGN KEY (`id_kehadiran`) REFERENCES `kehadiran` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `kehadiran_detail_ibfk_2` FOREIGN KEY (`nim`) REFERENCES `mahasiswa` (`nim`) ON DELETE CASCADE;

--
-- Constraints for table `kp`
--
ALTER TABLE `kp`
  ADD CONSTRAINT `kp_ibfk_1` FOREIGN KEY (`nim`) REFERENCES `mahasiswa` (`nim`) ON DELETE CASCADE,
  ADD CONSTRAINT `kp_ibfk_2` FOREIGN KEY (`nip`) REFERENCES `dosen` (`nip`) ON DELETE CASCADE,
  ADD CONSTRAINT `kp_ibfk_3` FOREIGN KEY (`id_mitra`) REFERENCES `mitra` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `mahasiswa`
--
ALTER TABLE `mahasiswa`
  ADD CONSTRAINT `mahasiswa_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `menilai_dosen`
--
ALTER TABLE `menilai_dosen`
  ADD CONSTRAINT `menilai_dosen_ibfk_1` FOREIGN KEY (`nim`) REFERENCES `mahasiswa` (`nim`) ON DELETE CASCADE,
  ADD CONSTRAINT `menilai_dosen_ibfk_2` FOREIGN KEY (`nip`) REFERENCES `dosen` (`nip`) ON DELETE CASCADE;

--
-- Constraints for table `menilai_mitra`
--
ALTER TABLE `menilai_mitra`
  ADD CONSTRAINT `menilai_mitra_ibfk_1` FOREIGN KEY (`nim`) REFERENCES `mahasiswa` (`nim`) ON DELETE CASCADE,
  ADD CONSTRAINT `menilai_mitra_ibfk_2` FOREIGN KEY (`nip`) REFERENCES `dosen` (`nip`) ON DELETE CASCADE,
  ADD CONSTRAINT `menilai_mitra_ibfk_3` FOREIGN KEY (`id_mitra`) REFERENCES `mitra` (`id_mitra`) ON DELETE CASCADE;

--
-- Constraints for table `mitra`
--
ALTER TABLE `mitra`
  ADD CONSTRAINT `mitra_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `monitoring`
--
ALTER TABLE `monitoring`
  ADD CONSTRAINT `monitoring_ibfk_1` FOREIGN KEY (`nim`) REFERENCES `mahasiswa` (`nim`) ON DELETE CASCADE,
  ADD CONSTRAINT `monitoring_ibfk_2` FOREIGN KEY (`nip`) REFERENCES `dosen` (`nip`) ON DELETE CASCADE;

--
-- Constraints for table `monitoring_detail`
--
ALTER TABLE `monitoring_detail`
  ADD CONSTRAINT `monitoring_detail_ibfk_1` FOREIGN KEY (`id_monitoring`) REFERENCES `monitoring` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
