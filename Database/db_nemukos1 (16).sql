-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Nov 27, 2026 at 09:51 AM
-- Server version: 8.4.3
-- PHP Version: 8.3.33

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_nemukos1`
--

-- --------------------------------------------------------

--
-- Table structure for table `bookings`
--

CREATE TABLE `bookings` (
  `id` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` int DEFAULT NULL,
  `user_email` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `kos_id` int DEFAULT NULL,
  `kos_name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `start_date` date NOT NULL,
  `duration` int NOT NULL,
  `total_price` int NOT NULL,
  `status` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT 'Active',
  `escrow_status` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT 'Pending',
  `confirmed_at` date DEFAULT NULL,
  `cancel_reason` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `bookings`
--

INSERT INTO `bookings` (`id`, `user_id`, `user_email`, `kos_id`, `kos_name`, `start_date`, `duration`, `total_price`, `status`, `escrow_status`, `confirmed_at`, `cancel_reason`, `created_at`) VALUES
('INV-1794019597253', 2, 'faziferna@gmail.com', 21, 'Kos Kampus Residence 88', '2026-11-07', 1, 853000, 'Cancelled', 'Refunded', NULL, 'Berubah pikiran / Mencari lokasi lain', '2026-11-07 02:46:39'),
('INV-1794020130787', 2, 'faziferna@gmail.com', 18, 'Kos Hijau Pagarawan', '2026-11-07', 3, 1803000, 'Cancelled', 'Refunded', NULL, 'Berubah pikiran / Mencari lokasi lain (aa)', '2026-11-07 02:55:34'),
('INV-1794021079516', 2, 'faziferna@gmail.com', 19, 'Kos Student Pavilion UBB', '2026-11-07', 3, 3303000, 'Cancelled', 'Refunded', NULL, 'Berubah pikiran / Mencari lokasi lain', '2026-11-07 03:11:22'),
('INV-1794033287345', NULL, 'faziferna@gmail.com', 17, 'Wisma Santoso Pagarawan', '2026-11-07', 1, 903000, 'Terminated_Early', 'Released', NULL, 'Berhenti Dini/Pindah: [Tidak betah dengan lingkungan / tetangga kos] aa', '2026-11-07 06:34:49'),
('INV-1794051625002', NULL, 'faziferna@gmail.com', 23, 'Wisma Maharani Putri', '2026-11-07', 1, 753000, 'Cancelled', 'Refunded', NULL, 'Berubah pikiran / Mencari lokasi lain', '2026-11-07 11:40:27'),
('INV-1794235708767', NULL, 'faziferna@gmail.com', 26, 'kos hasanudian', '2026-11-18', 1, 803000, 'Cancelled', 'Refunded', NULL, 'Ditolak dan ditutup oleh pengguna', '2026-11-09 14:48:33'),
('INV-1794236627518', NULL, 'faziferna@gmail.com', 18, 'Kos Hijau Pagarawan', '2026-11-09', 1, 603000, 'Cancelled', 'Refunded', NULL, 'Berubah pikiran / Mencari lokasi lain', '2026-11-09 15:03:50'),
('INV-1794236799713', NULL, 'faziferna@gmail.com', 21, 'Kos Kampus Residence 88', '2026-11-09', 1, 853000, 'Terminated_Early', 'Released', NULL, 'Berhenti Dini/Pindah: [Tidak betah dengan lingkungan / tetangga kos] aaaa', '2026-11-09 15:06:42'),
('INV-1794236828301', NULL, 'faziferna@gmail.com', 19, 'Kos Student Pavilion UBB', '2026-11-09', 1, 1103000, 'Cancelled', 'Refunded', NULL, 'Berubah pikiran / Mencari lokasi lain', '2026-11-09 15:07:09'),
('INV-1794311601710', NULL, 'faziferna@gmail.com', 26, 'kos hasanudian', '2026-11-10', 1, 803000, 'Terminated_Early', 'Released', NULL, 'Berhenti Dini/Pindah: [Tidak betah dengan lingkungan / tetangga kos] aa', '2026-11-10 11:53:24'),
('INV-1794311814623', NULL, 'faziferna@gmail.com', 21, 'Kos Kampus Residence 88', '2026-11-20', 1, 853000, 'Cancelled', 'Refunded', NULL, 'Ditolak dan ditutup oleh pengguna', '2026-11-10 11:56:56'),
('INV-1794313664626', NULL, 'faziferna@gmail.com', 13, 'Kos Griya Mahasiswi UBB', '2026-11-10', 1, 653000, 'Cancelled', 'Refunded', NULL, 'Ditolak dan ditutup oleh pengguna', '2026-11-10 12:27:46'),
('INV-1794316352236', NULL, 'faziferna@gmail.com', 13, 'Kos Griya Mahasiswi UBB', '2026-11-10', 1, 653000, 'Cancelled', 'Refunded', NULL, 'Ditolak dan ditutup oleh pengguna', '2026-11-10 13:12:34'),
('INV-1794316675794', NULL, 'faziferna@gmail.com', 17, 'Wisma Santoso Pagarawan', '2026-11-10', 1, 903000, 'Terminated_Early', 'Released', NULL, 'Berhenti Dini/Pindah: [Tidak betah dengan lingkungan / tetangga kos] aa', '2026-11-10 13:17:57'),
('INV-1794552360081', NULL, 'faziferna@gmail.com', 19, 'Kos Student Pavilion UBB', '2026-11-13', 1, 1103000, 'Cancelled', 'Refunded', NULL, 'Berubah pikiran / Mencari lokasi lain', '2026-11-13 06:46:13'),
('INV-1794927295662', NULL, 'faziferna@gmail.com', 26, 'kos hasanudian', '2026-11-17', 1, 803000, 'Cancelled', 'Refunded', NULL, 'Ditolak dan ditutup oleh pengguna', '2026-11-17 14:54:57'),
('INV-1794927362261', NULL, 'faziferna@gmail.com', 26, 'kos hasanudian', '2026-11-17', 3, 2403000, 'Terminated_Early', 'Released', '2026-11-17', 'Berhenti Dini/Pindah: [Tidak betah dengan lingkungan / tetangga kos] aa', '2026-11-17 14:56:03'),
('INV-1794929470105', NULL, 'faziferna@gmail.com', 23, 'Wisma Maharani Putri', '2026-11-17', 1, 753000, 'Cancelled', 'Refunded', NULL, 'Berubah pikiran / Mencari lokasi lain', '2026-11-17 15:31:11'),
('INV-1795078106232', NULL, 'faziferna@gmail.com', 21, 'Kos Kampus Residence 88', '2026-11-19', 1, 853000, 'Cancelled', 'Refunded', NULL, 'Berubah pikiran / Mencari lokasi lain', '2026-11-19 08:48:29'),
('INV-1795079617331', NULL, 'faziferna@gmail.com', 19, 'Kos Student Pavilion UBB', '2026-11-19', 1, 1103000, 'Cancelled', 'Refunded', NULL, 'Berubah pikiran / Mencari lokasi lain', '2026-11-19 09:13:51'),
('INV-1795079677618', NULL, 'faziferna@gmail.com', 21, 'Kos Kampus Residence 88', '2026-11-19', 1, 853000, 'Cancelled', 'Refunded', NULL, 'Berubah pikiran / Mencari lokasi lain', '2026-11-19 09:14:45'),
('INV-1795179429448', NULL, 'faziferna@gmail.com', 15, 'Kontrakan & Kos Al-Barokah', '2026-11-20', 1, 553000, 'Cancelled', 'Refunded', NULL, 'Berubah pikiran / Mencari lokasi lain', '2026-11-20 12:57:12'),
('INV-1795229964758', NULL, 'faziferna@gmail.com', 21, 'Kos Kampus Residence 88', '2026-11-21', 1, 853000, 'Terminated_Early', 'Released', '2026-11-21', 'Berhenti Dini/Pindah: [Tidak betah dengan lingkungan / tetangga kos] aa', '2026-11-21 02:59:27'),
('INV-1795230060706', NULL, 'faziferna@gmail.com', 21, 'Kos Kampus Residence 88', '2026-11-21', 1, 853000, 'Cancelled', 'Refunded', NULL, 'Ditolak dan ditutup oleh pengguna', '2026-11-21 03:01:01'),
('INV-1795245331377', NULL, 'faziferna@gmail.com', 21, 'Kos Kampus Residence 88', '2026-11-21', 1, 853000, 'Cancelled', 'Refunded', NULL, 'Berubah pikiran / Mencari lokasi lain', '2026-11-21 07:15:32'),
('INV-1795245352962', NULL, 'faziferna@gmail.com', 14, 'Wisma Pemuda Cendekia', '2026-11-21', 1, 803000, 'Cancelled', 'Refunded', NULL, 'Berubah pikiran / Mencari lokasi lain', '2026-11-21 07:15:54'),
('INV-1795261589792', NULL, 'yantoaja@gmail.com', 21, 'Kos Kampus Residence 88', '2026-11-21', 1, 853000, 'Cancelled', 'Refunded', NULL, 'Berubah pikiran / Mencari lokasi lain (ga jadi\n)', '2026-11-21 11:46:42'),
('INV-1795261727707', NULL, 'yantoaja@gmail.com', 21, 'Kos Kampus Residence 88', '2026-11-21', 1, 853000, 'Cancelled', 'Refunded', NULL, 'Berubah pikiran / Mencari lokasi lain', '2026-11-21 11:48:52'),
('INV-1795264900325', NULL, 'sibadrun1@gmail.com', 14, 'Wisma Pemuda Cendekia', '2026-11-21', 1, 803000, 'Cancelled', 'Refunded', NULL, 'Berubah pikiran / Mencari lokasi lain', '2026-11-21 12:41:50'),
('INV-1795264978106', NULL, 'sibadrun1@gmail.com', 21, 'Kos Kampus Residence 88', '2026-11-21', 3, 2553000, 'Active', 'Released', NULL, '', '2026-11-21 12:43:01'),
('INV-1795265474816', NULL, 'faziferna@gmail.com', 21, 'Kos Kampus Residence 88', '2026-11-21', 1, 853000, 'Cancelled', 'Refunded', '2026-11-21', 'Berubah pikiran / Mencari lokasi lain', '2026-11-21 12:51:18'),
('INV-1795687811248', NULL, 'faziferna@gmail.com', 14, 'Wisma Pemuda Cendekia', '2026-11-06', 3, 2403000, 'Cancelled', 'Refunded', NULL, 'Berubah pikiran / Mencari lokasi lain', '2026-11-26 10:10:13'),
('INV-1795687841991', NULL, 'faziferna@gmail.com', 21, 'Kos Kampus Residence 88', '2026-11-26', 1, 853000, 'Cancelled', 'Refunded', NULL, 'Berubah pikiran / Mencari lokasi lain', '2026-11-26 10:10:43'),
('INV-1795749881653', NULL, 'faziferna@gmail.com', 21, 'Kos Kampus Residence 88', '2026-11-26', 1, 853000, 'Terminated_Early', 'Released', '2026-11-27', 'Berhenti Dini/Pindah: [Tidak betah dengan lingkungan / tetangga kos] aaa', '2026-11-27 03:24:44'),
('INV-1795767953256', NULL, 'faziferna@gmail.com', 21, 'Kos Kampus Residence 88', '2026-11-27', 1, 853000, 'Cancelled', 'Refunded', '2026-11-27', 'Berubah pikiran / Mencari lokasi lain', '2026-11-27 08:25:55'),
('INV-1795772092198', NULL, 'faziferna@gmail.com', 21, 'Kos Kampus Residence 88', '2026-11-27', 1, 853000, 'Terminated_Early', 'Released', '2026-11-27', 'Berhenti Dini/Pindah: [Tidak betah dengan lingkungan / tetangga kos] a', '2026-11-27 09:34:53'),
('INV-1795772782143', NULL, 'faziferna@gmail.com', 21, 'Kos Kampus Residence 88', '2026-11-27', 1, 853000, 'Cancelled', 'Refunded', NULL, 'Berubah pikiran / Mencari lokasi lain', '2026-11-27 09:46:23');

-- --------------------------------------------------------

--
-- Table structure for table `campus_info`
--

CREATE TABLE `campus_info` (
  `id` int NOT NULL,
  `campus_name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `koordinat` point DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `campus_info`
--

INSERT INTO `campus_info` (`id`, `campus_name`, `created_at`, `koordinat`) VALUES
(1, 'Universitas Bangka Belitung (UBB)', '2026-10-31 06:09:52', 0x000000000101000000f75f847c12855a403359162bee9000c0);

-- --------------------------------------------------------

--
-- Table structure for table `kos`
--

CREATE TABLE `kos` (
  `id` int NOT NULL,
  `seller_id` int DEFAULT NULL,
  `name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `price` int NOT NULL,
  `address` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `area_lokasi` enum('Balun Ijuk','Pagarawan') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `type` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `total_rooms` int NOT NULL DEFAULT '0',
  `available_rooms` int NOT NULL DEFAULT '0',
  `approval_status` enum('Pending','Approved','Rejected') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Pending',
  `reject_reason` text COLLATE utf8mb4_unicode_ci,
  `description` text COLLATE utf8mb4_unicode_ci,
  `facilities` text COLLATE utf8mb4_unicode_ci,
  `rules` text COLLATE utf8mb4_unicode_ci,
  `main_img` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sub_img1` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sub_img2` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `owner` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `koordinat` point DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `kos`
--

INSERT INTO `kos` (`id`, `seller_id`, `name`, `price`, `address`, `area_lokasi`, `type`, `total_rooms`, `available_rooms`, `approval_status`, `reject_reason`, `description`, `facilities`, `rules`, `main_img`, `sub_img1`, `sub_img2`, `owner`, `created_at`, `koordinat`) VALUES
(13, 4, 'Kos Griya Mahasiswi UBB', 650000, 'Jl. Kampus UBB, Balun Ijuk, Merawang, Bangka', 'Balun Ijuk', 'Putri', 5, 5, 'Approved', NULL, 'Kos khusus putri yang sangat nyaman, bersih, dan dekat sekali dengan kampus UBB.', 'Wi-Fi, Kasur, Lemari, KM Dalam, Parkir Motor, Dapur Bersama', 'Pintu gerbang dikunci jam 22.00 WIB. Dilarang membawa lawan jenis ke dalam kamar.', 'https://i.pinimg.com/736x/21/8d/da/218dda2fd3d7acbe7804df01273199b3.jpg', 'https://down-id.img.susercontent.com/file/id-11134207-7r98v-lmhn4itr62ld95@resize_w900_nl.webp', 'https://images.unsplash.com/photo-1584622650111-993a426fbf0a?auto=format&fit=crop&w=600&q=80', 'Ibu Hj. Sumarni', '2026-10-31 06:33:40', 0x000000000101000000da1b7c6132855a407f6abc74939800c0),
(14, 5, 'Wisma Pemuda Cendekia', 800000, 'Jl. Balun Ijuk No. 45 (Dekat Gerbang Utama UBB)', 'Balun Ijuk', 'Putra', 4, 4, 'Approved', NULL, 'Hunian modern khusus putra dengan fasilitas lengkap dan meja belajar eksklusif.', 'AC, Wi-Fi, Kasur Springbed, Lemari, KM Dalam, Parkir Mobil, CCTV 24 Jam', 'Bebas jam malam untuk penghuni. Tamu wajib lapor pengelola.', 'https://i.pinimg.com/1200x/e4/50/78/e45078df79aa318b841865f68fdad41f.jpg', 'https://i.pinimg.com/736x/69/20/fb/6920fbfe275f38daafab9b6da8ec7dbe.jpg', 'https://i.pinimg.com/1200x/f7/ae/6c/f7ae6c270e63b05f8692efbd7797095a.jpg', 'Pak Ridwan Kurniawan', '2026-10-31 06:33:40', 0x00000000010100000037894160e5845a4096b20c71ac8b00c0),
(15, 6, 'Kontrakan & Kos Al-Barokah', 550000, 'jl.Pagarawan gang air mengalir, Rt 05', 'Pagarawan', 'Campur', 7, 7, 'Approved', NULL, 'Kos ekonomis cocok untuk mahasiswa yang mencari ketenangan dan suasana asri.', 'Kasur, Lemari, KM Luar, Parkir Motor, Air PDAM 24 Jam', 'Tamu lawan jenis hanya boleh di ruang tamu. Mematikan listrik saat bepergian.', 'https://i.pinimg.com/736x/55/be/1a/55be1a3397a7d12300d590fc0400b14b.jpg', 'https://i.pinimg.com/736x/2a/c8/47/2ac847c018e099bc90cd2a3d5253affe.jpg', 'https://i.pinimg.com/736x/2f/04/9e/2f049edcd897811ca2373353b5f2f37c.jpg', 'Bapak Mahdi', '2026-10-31 06:33:40', 0x00000000010100000004560e2db2855a40b0726891ed7c00c0),
(16, 7, 'Kos Pagarawan Asri', 750000, 'Jl. Pagarawan Raya No. 12, Pagarawan, Merawang', 'Pagarawan', 'Putri', 3, 3, 'Approved', NULL, 'Kos eksklusif mahasiswi dengan kamar mandi dalam dan dapur pribadi kecil.', 'Wi-Fi, AC, Kasur, Lemari, KM Dalam, Dapur Mini', 'Gerbang pakai sistem akses kartu/pin. Jam malam tamu 21.30 WIB.', 'https://i.pinimg.com/1200x/be/fb/85/befb853f37210a125c146ddca1948727.jpg', 'https://i.pinimg.com/736x/fb/08/94/fb089440185393d16804ef131fd46b52.jpg', 'https://i.pinimg.com/736x/39/cd/80/39cd8084802e19db74e5d9e15377d04d.jpg', 'Ibu Nuraini', '2026-10-31 06:33:40', 0x000000000101000000c2dd59bbed855a40669fc728cf7c00c0),
(17, 8, 'Wisma Santoso Nugraha', 900000, 'Jl. Lintas Balun Ijuk - Pagarawan, Bangka', 'Balun Ijuk', 'Putra', 6, 6, 'Approved', NULL, 'Kos bangunan baru 2 lantai dengan ruang santai bersama di lantai atas.', 'AC, Wi-Fi, TV, KM Dalam, Kasur Busa Super, Parkir Mobil/Motor', 'Menjaga ketenangan di atas jam 22.00 WIB.', 'https://i.pinimg.com/1200x/7c/85/d5/7c85d52eb4dde331f8340b10ab3707b9.jpg', 'https://i.pinimg.com/1200x/d8/1b/d7/d81bd7bf56009a9c781f39613641a886.jpg', 'https://i.pinimg.com/1200x/36/09/4f/36094f602e6c94734e2e2b387f9451b7.jpg', 'Pak Santoso', '2026-10-31 06:33:40', 0x000000000101000000068195438b845a4085eb51b81e8500c0),
(18, 9, 'Kos Hijau Pagarawan', 600000, 'Gang Kebun Hijau, Pagarawan, Merawang', 'Pagarawan', 'Campur', 4, 4, 'Approved', NULL, 'Kos hemat berkonsep ramah lingkungan dengan banyak pepohonan.', 'Wi-Fi, Kasur, Lemari, KM Dalam, Kompor Bersama, Gazebo Santai', 'Menjaga kebersihan dan ketenangan area kos.', 'https://i.pinimg.com/736x/8c/d0/83/8cd083bf14d7709986ab690c88666e65.jpg', 'https://i.pinimg.com/736x/02/a3/2e/02a32e125af09d9192d8c70cf9f318df.jpg', 'https://i.pinimg.com/736x/d6/6a/98/d66a980b871d987fb2a9ace664933cf9.jpg', 'Ibu Dewi Sartika', '2026-10-31 06:33:40', 0x0000000001010000001283c0caa1855a40fa7e6abc749300c0),
(19, 10, 'Kos Student Pavilion UBB', 1100000, 'Gang bukit 1 balun ijuk, dekat masjid al fath', 'Balun Ijuk', 'Campur', 5, 5, 'Approved', NULL, 'Kos eksklusif tipe studio mirip apartemen mini dengan water heater dan AC inverter.', 'AC, Wi-Fi Kencang, KM Dalam, Water Heater, Smart TV, Kulkas Mini', 'Pembayaran sudah termasuk air. Listrik token masing-masing.', 'https://i.pinimg.com/736x/16/c7/2f/16c72fecf5c6bb96b8ea4894b5065e70.jpg', 'https://i.pinimg.com/736x/88/c9/08/88c908fab3f472d47d4c893113c8a4ef.jpg', 'https://i.pinimg.com/736x/60/df/a5/60dfa541827e7f660c904e877e7a5273.jpg', 'Dr. Aris Setiawan', '2026-10-31 06:33:40', 0x00000000010100000072a3c85a43845a40cb9e0436e78000c0),
(20, 11, 'Wisma Melati Balun Ijuk', 500000, 'Jl. Melati Gang 3, Balun Ijuk, Merawang', 'Balun Ijuk', 'Putri', 6, 6, 'Approved', NULL, 'Kos sederhana khusus mahasiswi berbudget hemat dekat warung makan.', 'Kasur, Lemari Wood, KM Luar, Parkir Motor, Dapur Bersama', 'Pintu pagar terkunci jam 21.00 WIB demi keamanan.', 'https://i.pinimg.com/736x/2c/62/d3/2c62d3e692afae51ce10595cffbc3a15.jpg', 'https://i.pinimg.com/1200x/d8/4d/e9/d84de9d9902a0f3551fe88ebe2076190.jpg', 'https://i.pinimg.com/736x/6a/51/51/6a5151cf4f255049b0a593cb37e5cca0.jpg', 'Ibu Ratna', '2026-10-31 06:33:40', 0x000000000101000000e9263108ac845a40cff753e3a59b00c0),
(21, 12, 'Kos Kampus Residence 88', 850000, 'Jl. Simpang Empat, Balun Ijuk', 'Balun Ijuk', 'Putra', 4, 3, 'Approved', NULL, 'Kos khusus pria fasilitas lengkap untuk mahasiswa Teknik & Bisnis Digital.', 'AC, Wi-Fi High-Speed, KM Dalam, Kasur Springbed, Meja Belajar', 'Bebas jam malam. Dilarang membuat kebisingan musik berlebihan.', 'https://i.pinimg.com/1200x/c4/d7/ed/c4d7ed3e8f717660d407330f5749db8a.jpg', 'https://i.pinimg.com/736x/e9/ef/e1/e9efe15a919af9f5c362b875ad711c8a.jpg', 'https://i.pinimg.com/736x/a3/1b/39/a31b396cf597bde01bdfdd92632d1df3.jpg', 'Ko Hendra', '2026-10-31 06:33:40', 0x000000000101000000e17a14ae47855a4075931804568e00c0),
(22, 13, 'Kos Anugerah Pagarawan', 700000, 'Jl.Simpang Lima, RT No. 8, Merawang', 'Pagarawan', 'Campur', 5, 5, 'Approved', NULL, 'Kos sirkulasi udara baik, dilengkapi fasilitas mesin cuci bersama.', 'Wi-Fi, Kasur, Lemari, KM Dalam, Dispenser, Mesin Cuci Bersama', 'Pintu utama dikunci jam 22.30 WIB.', 'https://i.pinimg.com/1200x/41/94/57/4194571665796be7efb862e83a712d78.jpg', 'https://i.pinimg.com/736x/4e/da/c7/4edac75382eaa63297fc691724db807d.jpg', 'https://i.pinimg.com/1200x/0f/22/e0/0f22e0e3d9637148a255fe5a761f46da.jpg', 'Bapak Gunawan', '2026-10-31 06:33:40', 0x0000000001010000007bbb253960865a40279f1edb326000c0),
(23, 14, 'Wisma Maharani Putri', 750000, 'Jl. Raya Balun Ijuk No. 101, Merawang', 'Balun Ijuk', 'Putri', 3, 3, 'Approved', NULL, 'Kos mahasiswi bertema homey dan estetik manis, dekat laundry.', 'Wi-Fi, Kasur Springbed, Lemari Kaca, KM Dalam, Dapur Bersama', 'Tamu pria hanya di ruang tamu. Jam malam 21.00 WIB.', 'https://i.pinimg.com/736x/16/80/47/168047385f9c9ca09504083101904237.jpg', 'https://down-id.img.susercontent.com/file/id-11134207-8224q-mg4l5fbxtk3z57_tn', 'https://i.pinimg.com/1200x/b3/13/84/b31384dd262d0ff7883d135b57b001b8.jpg', 'Hj. Liza Maharani', '2026-10-31 06:33:40', 0x000000000101000000aef545425b845a40bff4f6e7a28100c0),
(24, 15, 'Kos Kartini Ceria UBB', 620000, 'Gang Kartini, Balun Ijuk, Merawang', 'Pagarawan', 'Campur', 8, 8, 'Approved', NULL, 'Kos minimalis modern dengan teras terpisah untuk setiap kamar.', 'Wi-Fi, Kasur, Lemari, KM Dalam, Teras Pribadi, Parkir Motor', 'Dilarang merusak cat tembok/memaku sembarangan.', 'https://i.pinimg.com/736x/20/6e/e8/206ee8503c87ee66394c1eae81d56885.jpg', 'https://i.pinimg.com/1200x/bf/b7/31/bfb7318f3565a728d39c0de1ce170769.jpg', 'https://i.pinimg.com/1200x/62/23/52/62235268158a57027e5acc10d62864e3.jpg', 'Bapak Suhendra', '2026-10-31 06:33:40', 0x0000000001010000004c37894160855a40d578e926318800c0),
(26, 12, 'kos hasanudian', 800000, 'Jl.pagarawan dekat nori cosmetic', 'Balun Ijuk', 'Putra', 7, 7, 'Approved', NULL, 'Kos nyaman, tenang, dan sangat aman berjarak dekat dengan kampus Universitas Bangka Belitung. Cocok untuk mahasiswa yang menginginkan suasana belajar yang kondusif.', 'AC, Wi-Fi, KM Dalam, Parkir Motor/Mobil, Kasur & Bantal, Lemari Pakaian', 'Jam bertamu maksimal pukul 22.00 WIB. Dilarang membawa hewan peliharaan. Menjaga ketenangan dan kebersihan kos.', 'uploads/1794370615_257_Contoh_gambar_Rumah_Kost-an_murah.jpg', 'uploads/1794231354_880_Kamar_Kos_1jt_Jadi_Aesthetic_Modal_Lampu_34rb_50cm.jpg', 'uploads/1794232466_514_download__38_.jpg', 'Ko Hendra', '2026-11-09 13:35:54', 0x0000000001010000000d0055dc38865a400b24287e8c7900c0),
(36, 12, 'kos fajar keterangan banget', 860000, 'jl dusun 1 pagarawan rt2', 'Pagarawan', 'Putra', 6, 6, 'Approved', NULL, 'Kos nyaman, tenang, dan sangat aman berjarak dekat dengan kampus Universitas Bangka Belitung. Cocok untuk mahasiswa yang menginginkan suasana belajar yang kondusif.', 'AC, Wi-Fi, KM Dalam, Parkir Motor/Mobil', 'Jam bertamu maksimal pukul 22.00 WIB. Dilarang membawa hewan peliharaan. Menjaga ketenangan dan kebersihan kos.', 'uploads/1795265385_482_photo-1484154218962-a197022b5858.avif', 'uploads/1795265385_697_photo-1507089947368-19c1da9775ae.avif', 'uploads/1795265385_379_photo-1618221195710-dd6b41faaea6.avif', 'Ko Hendri', '2026-11-21 12:49:45', 0x000000000101000000cb80b3942c845a40946c7539258000c0),
(37, 12, 'kos hasanudian', 500000, 'jl air hitam, Area Balun Ijuk', 'Balun Ijuk', 'Campur', 3, 3, 'Approved', NULL, 'Kos nyaman, tenang, dan sangat aman berjarak dekat dengan kampus Universitas Bangka Belitung. Cocok untuk mahasiswa yang menginginkan suasana belajar yang kondusif.', 'AC, Wi-Fi, KM Dalam, Parkir Motor/Mobil, Kasur & Bantal, Lemari Pakaian, Air PDAM/Sumur Lancar', 'Jam bertamu maksimal pukul 22.00 WIB. Dilarang membawa hewan peliharaan. Menjaga ketenangan dan kebersihan kos.', 'uploads/1795768066_588_strike_wak.png', 'https://images.unsplash.com/photo-1522708323590-d24dbb6b0267?auto=format&fit=crop&w=800&q=80', 'https://images.unsplash.com/photo-1502672260266-1c1ef2d93688?auto=format&fit=crop&w=800&q=80', 'Ko Hendri', '2026-11-27 08:27:46', 0x000000000101000000f10170a24c865a4084013a820a7d00c0);

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `id` int NOT NULL,
  `booking_id` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `payment_method` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `amount` int NOT NULL,
  `payment_status` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'Pending',
  `receipt_code` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `payment_date` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `payments`
--

INSERT INTO `payments` (`id`, `booking_id`, `payment_method`, `amount`, `payment_status`, `receipt_code`, `payment_date`, `created_at`) VALUES
(2, 'INV-1794019597253', 'GoPay', 853000, 'Paid', 'NMK-REC-4EB8592C', '2026-11-07 02:46:46', '2026-11-07 02:46:39'),
(3, 'INV-1794020130787', 'DANA', 1803000, 'Paid', 'NMK-REC-E664AEF8', '2026-11-07 02:55:51', '2026-11-07 02:55:34'),
(4, 'INV-1794021079516', 'QRIS', 3303000, 'Pending', NULL, NULL, '2026-11-07 03:11:22'),
(5, 'INV-1794033287345', 'Transfer Bank / VA', 903000, 'Paid', 'NMK-REC-AF143886', '2026-11-07 06:34:55', '2026-11-07 06:34:49'),
(6, 'INV-1794051625002', 'ShopeePay', 753000, 'Paid', 'NMK-REC-26E26D1F', '2026-11-07 11:40:30', '2026-11-07 11:40:27'),
(7, 'INV-1794235708767', 'QRIS', 803000, 'Paid', 'NMK-REC-340A0CEC', '2026-11-09 14:48:35', '2026-11-09 14:48:33'),
(8, 'INV-1794236627518', 'GoPay', 603000, 'Paid', 'NMK-REC-B5C0807F', '2026-11-09 15:03:51', '2026-11-09 15:03:50'),
(9, 'INV-1794236799713', 'QRIS', 853000, 'Paid', 'NMK-REC-74DADE28', '2026-11-09 15:07:24', '2026-11-09 15:06:42'),
(10, 'INV-1794236828301', 'QRIS', 1103000, 'Paid', 'NMK-REC-632FB76D', '2026-11-09 15:07:11', '2026-11-09 15:07:09'),
(11, 'INV-1794311601710', 'GoPay', 803000, 'Paid', 'NMK-REC-CEDB72F4', '2026-11-10 11:53:25', '2026-11-10 11:53:24'),
(12, 'INV-1794311814623', 'QRIS', 853000, 'Paid', 'NMK-REC-29E272D5', '2026-11-10 11:56:57', '2026-11-10 11:56:56'),
(13, 'INV-1794313664626', 'GoPay', 653000, 'Paid', 'NMK-REC-4F4E5C6D', '2026-11-10 12:27:48', '2026-11-10 12:27:46'),
(14, 'INV-1794316352236', 'GoPay', 653000, 'Paid', 'NMK-REC-DD461C8B', '2026-11-10 13:12:36', '2026-11-10 13:12:34'),
(15, 'INV-1794316675794', 'QRIS', 903000, 'Paid', 'NMK-REC-92060A49', '2026-11-10 13:17:58', '2026-11-10 13:17:57'),
(16, 'INV-1794552360081', 'GoPay', 1103000, 'Paid', 'NMK-REC-398CD551', '2026-11-13 06:46:20', '2026-11-13 06:46:13'),
(17, 'INV-1794927295662', 'QRIS', 803000, 'Paid', 'NMK-REC-EF315681', '2026-11-17 14:54:59', '2026-11-17 14:54:57'),
(18, 'INV-1794927362261', 'GoPay', 2403000, 'Paid', 'NMK-REC-7D6BF6A8', '2026-11-17 14:56:05', '2026-11-17 14:56:03'),
(19, 'INV-1794929470105', 'QRIS', 753000, 'Paid', 'NMK-REC-3BC6BDE4', '2026-11-17 15:31:12', '2026-11-17 15:31:11'),
(20, 'INV-1795078106232', 'QRIS', 853000, 'Paid', 'NMK-REC-F950EE1A', '2026-11-19 08:48:34', '2026-11-19 08:48:29'),
(21, 'INV-1795079617331', 'GoPay', 1103000, 'Paid', 'NMK-REC-84896A92', '2026-11-19 09:13:57', '2026-11-19 09:13:51'),
(22, 'INV-1795079677618', 'QRIS', 853000, 'Paid', 'NMK-REC-F183AD0C', '2026-11-19 09:14:56', '2026-11-19 09:14:45'),
(23, 'INV-1795179429448', 'GoPay', 553000, 'Pending', NULL, NULL, '2026-11-20 12:57:12'),
(24, 'INV-1795229964758', 'GoPay', 853000, 'Paid', 'NMK-REC-F43A82DB', '2026-11-21 02:59:28', '2026-11-21 02:59:27'),
(25, 'INV-1795230060706', 'QRIS', 853000, 'Paid', 'NMK-REC-B2DCD7CA', '2026-11-21 03:01:02', '2026-11-21 03:01:01'),
(26, 'INV-1795245331377', 'QRIS', 853000, 'Paid', 'NMK-REC-0AD3264D', '2026-11-21 07:15:34', '2026-11-21 07:15:32'),
(27, 'INV-1795245352962', 'GoPay', 803000, 'Paid', 'NMK-REC-B97A7B3D', '2026-11-21 07:15:55', '2026-11-21 07:15:54'),
(28, 'INV-1795261589792', 'QRIS', 853000, 'Paid', 'NMK-REC-ABFC4F5C', '2026-11-21 11:46:48', '2026-11-21 11:46:42'),
(29, 'INV-1795261727707', 'GoPay', 853000, 'Paid', 'NMK-REC-7766FAC7', '2026-11-21 11:48:53', '2026-11-21 11:48:52'),
(30, 'INV-1795264900325', 'QRIS', 803000, 'Paid', 'NMK-REC-68BACDF3', '2026-11-21 12:41:55', '2026-11-21 12:41:50'),
(31, 'INV-1795264978106', 'GoPay', 2553000, 'Paid', 'NMK-REC-30E0C624', '2026-11-21 12:43:06', '2026-11-21 12:43:01'),
(32, 'INV-1795265474816', 'GoPay', 853000, 'Paid', 'NMK-REC-D153E5BC', '2026-11-21 12:51:19', '2026-11-21 12:51:18'),
(33, 'INV-1795687811248', 'QRIS', 2403000, 'Paid', 'NMK-REC-605E90D1', '2026-11-26 10:10:17', '2026-11-26 10:10:13'),
(34, 'INV-1795687841991', 'QRIS', 853000, 'Paid', 'NMK-REC-E79C34F5', '2026-11-26 10:10:44', '2026-11-26 10:10:43'),
(35, 'INV-1795749881653', 'QRIS', 853000, 'Paid', 'NMK-REC-F6B95CAC', '2026-11-27 03:24:53', '2026-11-27 03:24:44'),
(36, 'INV-1795767953256', 'QRIS', 853000, 'Paid', 'NMK-REC-FDEA394A', '2026-11-27 08:25:59', '2026-11-27 08:25:55'),
(37, 'INV-1795772092198', 'QRIS', 853000, 'Paid', 'NMK-REC-E0A8859C', '2026-11-27 09:34:54', '2026-11-27 09:34:53'),
(38, 'INV-1795772782143', 'QRIS', 853000, 'Paid', 'NMK-REC-64213E62', '2026-11-27 09:46:24', '2026-11-27 09:46:23');

-- --------------------------------------------------------

--
-- Table structure for table `reviews`
--

CREATE TABLE `reviews` (
  `id` int NOT NULL,
  `user_id` int DEFAULT NULL,
  `kos_id` int NOT NULL,
  `user_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_role` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `rating` int NOT NULL,
  `comment` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `date_str` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` enum('student','seller','admin') COLLATE utf8mb4_unicode_ci DEFAULT 'student',
  `is_verified` tinyint(1) NOT NULL DEFAULT '0',
  `status` enum('Active','Suspended','Banned') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Active',
  `last_login` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password`, `phone`, `role`, `is_verified`, `status`, `last_login`, `created_at`) VALUES
(2, 'Zyy oFc', 'faziferna@gmail.com', '1844156d4166d94387f1a4ad031ca5fa', '0878191', 'student', 0, 'Active', NULL, '2026-11-02 03:00:26'),
(4, 'Ibu Hj. Sumarni', 'busumarni@gmail.com', 'c2246974060147a5bf4ba2f31eed7ac1', '081245671819', 'seller', 1, 'Active', NULL, '2026-11-07 05:34:21'),
(5, 'Pak Ridwan Kurniawan', 'ridwankur@gmail.com', '43534dd7f74ec71111e5feff6825d92d', '081565513981', 'seller', 1, 'Active', NULL, '2026-11-07 05:35:18'),
(6, 'Bapak Mahdi', 'mahdi@gmail.com', '14da6db81a127466b725d14019d1837d', '08455135172', 'seller', 1, 'Active', NULL, '2026-11-07 05:36:07'),
(7, 'Ibu Nuraini', 'nur@gmail.com', '8b419381c7422072eb676099ca695040', '0851426193613', 'seller', 1, 'Active', NULL, '2026-11-07 05:36:55'),
(8, 'Pak Santoso', 'santo@gmail.com', 'bac007cb87477e283389ee8b1625eea8', '0851426193613', 'seller', 1, 'Active', NULL, '2026-11-07 05:37:29'),
(9, 'Ibu Dewi Sartika', 'sartikadwi@gmail.com', 'b01da9af500e66eb16fae10d2daa716e', '0851426193613', 'seller', 1, 'Active', NULL, '2026-11-07 05:38:30'),
(10, 'Dr. Aris Setiawan', 'arisstwn@gmail.com', 'db320765e6cf273c5149ea8c3c5d3767', '0851426193613', 'seller', 1, 'Active', NULL, '2026-11-07 05:39:14'),
(11, 'Ibu Ratna', 'ratna@gmail.com', '9fc8dedfa3d4300c4368bc07a027e567', '08547291638', 'seller', 1, 'Active', NULL, '2026-11-07 05:39:50'),
(12, 'Ko Hendri', 'hendra@gmail.com', 'd0f958e56114ff18040fd85b5b730fdf', '084251836192', 'seller', 1, 'Active', NULL, '2026-11-07 05:40:31'),
(13, 'Bapak Gunawan', 'gunawan@gmail.com', '3838d838a7c009fedcb460f7c442d8ba', '081917291721', 'seller', 1, 'Active', NULL, '2026-11-07 05:41:48'),
(14, 'Hj. Liza Maharani', 'liza@gmail.com', 'c243334d9a584c18310f3480270b9d7f', '088192816286', 'seller', 1, 'Active', NULL, '2026-11-07 05:43:32'),
(15, 'Bapak Suhendra', 'suhendra@gmail.com', 'd18fa6554caf973890185fb54bd6de36', '084251792736', 'seller', 1, 'Active', NULL, '2026-11-07 05:44:10'),
(17, 'Super Admin', 'azminaja435@gmail.com', 'ffc695916259879f08f6b1deb8874e3b', '081234567890', 'admin', 1, 'Active', '2026-11-27 16:48:03', '2026-11-11 03:46:35'),
(20, 'Fajrul', 'fajrulfalah@gmail.com', 'b52ce5aad4ca392639c9821e5938510d', '089274519', 'student', 0, 'Active', NULL, '2026-11-21 11:39:11'),
(21, 'yantosaja', 'yantoaja@gmail.com', 'fff08815307b1f5c390f08319626b057', '0829173541', 'student', 0, 'Active', NULL, '2026-11-21 11:45:55'),
(22, 'sibadrun', 'sibadrun1@gmail.com', 'bc6b4ca48537077ce3c0ea754b995d63', '0872146812', 'student', 0, 'Active', NULL, '2026-11-21 12:41:10');

-- --------------------------------------------------------

--
-- Stand-in structure for view `view_kos_lengkap`
-- (See below for the actual view)
--
CREATE TABLE `view_kos_lengkap` (
`id` int
,`seller_id` int
,`name` varchar(150)
,`price` int
,`address` text
,`area_lokasi` enum('Balun Ijuk','Pagarawan')
,`koordinat` point
,`lat` double
,`lng` double
,`type` varchar(50)
,`total_rooms` int
,`available_rooms` int
,`approval_status` enum('Pending','Approved','Rejected')
,`description` text
,`facilities` text
,`rules` text
,`main_img` varchar(255)
,`sub_img1` varchar(255)
,`sub_img2` varchar(255)
,`owner` varchar(100)
,`created_at` timestamp
,`distance_km` double
,`total_reviews` bigint
,`rating` decimal(12,1)
);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `bookings`
--
ALTER TABLE `bookings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `kos_id` (`kos_id`),
  ADD KEY `fk_bookings_user` (`user_id`);

--
-- Indexes for table `campus_info`
--
ALTER TABLE `campus_info`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `kos`
--
ALTER TABLE `kos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `seller_id` (`seller_id`),
  ADD KEY `idx_price` (`price`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `booking_id` (`booking_id`);

--
-- Indexes for table `reviews`
--
ALTER TABLE `reviews`
  ADD PRIMARY KEY (`id`),
  ADD KEY `kos_id` (`kos_id`),
  ADD KEY `fk_reviews_user` (`user_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `campus_info`
--
ALTER TABLE `campus_info`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `kos`
--
ALTER TABLE `kos`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=38;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=39;

--
-- AUTO_INCREMENT for table `reviews`
--
ALTER TABLE `reviews`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

-- --------------------------------------------------------

--
-- Structure for view `view_kos_lengkap`
--
DROP TABLE IF EXISTS `view_kos_lengkap`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `view_kos_lengkap`  AS SELECT `k`.`id` AS `id`, `k`.`seller_id` AS `seller_id`, `k`.`name` AS `name`, `k`.`price` AS `price`, `k`.`address` AS `address`, `k`.`area_lokasi` AS `area_lokasi`, `k`.`koordinat` AS `koordinat`, st_y(`k`.`koordinat`) AS `lat`, st_x(`k`.`koordinat`) AS `lng`, `k`.`type` AS `type`, `k`.`total_rooms` AS `total_rooms`, `k`.`available_rooms` AS `available_rooms`, `k`.`approval_status` AS `approval_status`, `k`.`description` AS `description`, `k`.`facilities` AS `facilities`, `k`.`rules` AS `rules`, `k`.`main_img` AS `main_img`, `k`.`sub_img1` AS `sub_img1`, `k`.`sub_img2` AS `sub_img2`, `k`.`owner` AS `owner`, `k`.`created_at` AS `created_at`, coalesce(round((st_distance_sphere(`k`.`koordinat`,(select `campus_info`.`koordinat` from `campus_info` where (`campus_info`.`id` = 1) limit 1)) / 1000),2),0) AS `distance_km`, coalesce((select count(0) from `reviews` where (`reviews`.`kos_id` = `k`.`id`)),0) AS `total_reviews`, coalesce((select round(avg(`reviews`.`rating`),1) from `reviews` where (`reviews`.`kos_id` = `k`.`id`)),5.0) AS `rating` FROM `kos` AS `k` WHERE (`k`.`approval_status` = 'Approved') ;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `bookings`
--
ALTER TABLE `bookings`
  ADD CONSTRAINT `bookings_ibfk_1` FOREIGN KEY (`kos_id`) REFERENCES `kos` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_bookings_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `kos`
--
ALTER TABLE `kos`
  ADD CONSTRAINT `kos_ibfk_1` FOREIGN KEY (`seller_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `reviews`
--
ALTER TABLE `reviews`
  ADD CONSTRAINT `fk_reviews_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `reviews_ibfk_1` FOREIGN KEY (`kos_id`) REFERENCES `kos` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
