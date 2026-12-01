-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 01, 2026 at 09:31 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `kawal_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `garansi`
--

CREATE TABLE `garansi` (
  `id` int(11) NOT NULL,
  `kode_garansi` varchar(30) NOT NULL,
  `nama_pelanggan` varchar(100) NOT NULL,
  `no_hp` varchar(20) NOT NULL,
  `produk_id` int(11) NOT NULL,
  `qty` int(11) NOT NULL DEFAULT 1,
  `total_harga` int(11) NOT NULL,
  `tgl_beli` date NOT NULL,
  `tgl_expired` date NOT NULL,
  `status_klaim` enum('Belum Diklaim','Sudah Diklaim') DEFAULT 'Belum Diklaim'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `garansi`
--

INSERT INTO `garansi` (`id`, `kode_garansi`, `nama_pelanggan`, `no_hp`, `produk_id`, `qty`, `total_harga`, `tgl_beli`, `tgl_expired`, `status_klaim`) VALUES
(1, 'WRT-2026001', 'Budi Santoso', '081234567890', 2, 1, 390000, '2026-12-02', '2027-12-02', 'Sudah Diklaim');

-- --------------------------------------------------------

--
-- Table structure for table `keuangan`
--

CREATE TABLE `keuangan` (
  `id` int(11) NOT NULL,
  `tanggal` date NOT NULL,
  `keterangan` varchar(150) NOT NULL,
  `kategori` enum('Modal Awal','Penjualan','Kulakan Stok','Operasional') NOT NULL,
  `jenis` enum('Masuk','Keluar') NOT NULL,
  `nominal` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `keuangan`
--

INSERT INTO `keuangan` (`id`, `tanggal`, `keterangan`, `kategori`, `jenis`, `nominal`) VALUES
(1, '2026-12-02', 'Kulakan stock batch 1', 'Kulakan Stok', 'Keluar', 2500000),
(2, '2026-12-02', 'Penjualan #INV-202601 (Budi Santoso)', 'Penjualan', 'Masuk', 390000),
(3, '2026-12-02', 'Setoran Modal Awal Pemilik Usaha', 'Modal Awal', 'Masuk', 3000000);

-- --------------------------------------------------------

--
-- Table structure for table `produk`
--

CREATE TABLE `produk` (
  `id` int(11) NOT NULL,
  `kode_barang` varchar(20) NOT NULL,
  `nama_barang` varchar(100) NOT NULL,
  `kategori` varchar(50) NOT NULL,
  `harga_modal` int(11) NOT NULL,
  `harga_jual` int(11) NOT NULL,
  `stok` int(11) NOT NULL DEFAULT 0,
  `garansi_bulan` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `produk`
--

INSERT INTO `produk` (`id`, `kode_barang`, `nama_barang`, `kategori`, `harga_modal`, `harga_jual`, `stok`, `garansi_bulan`) VALUES
(1, 'BRG-001', 'Earphone TWS Pro X', 'Aksesoris', 120000, 185000, 2, 12),
(2, 'BRG-002', 'Smartwatch FitBand 4', 'Elektronik', 250000, 390000, 12, 12),
(3, 'BRG-003', 'Blender Portable Mini', 'Rumah Tangga', 95000, 150000, 8, 6),
(4, 'BRG-004', 'Powerbank 20.000mAh', 'Aksesoris', 140000, 220000, 3, 18);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `garansi`
--
ALTER TABLE `garansi`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `kode_garansi` (`kode_garansi`),
  ADD KEY `produk_id` (`produk_id`);

--
-- Indexes for table `keuangan`
--
ALTER TABLE `keuangan`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `produk`
--
ALTER TABLE `produk`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `kode_barang` (`kode_barang`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `garansi`
--
ALTER TABLE `garansi`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `keuangan`
--
ALTER TABLE `keuangan`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `produk`
--
ALTER TABLE `produk`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `garansi`
--
ALTER TABLE `garansi`
  ADD CONSTRAINT `garansi_ibfk_1` FOREIGN KEY (`produk_id`) REFERENCES `produk` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
