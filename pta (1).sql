-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 05, 2026 at 08:55 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.1.25

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `pta`
--

-- --------------------------------------------------------

--
-- Table structure for table `alumni_info`
--

CREATE TABLE `alumni_info` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `full_name` varchar(255) NOT NULL,
  `ic` varchar(20) NOT NULL,
  `gender` varchar(10) DEFAULT NULL,
  `birth_date` date DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `graduation_year` varchar(10) DEFAULT NULL,
  `program` varchar(150) DEFAULT NULL,
  `state` varchar(50) DEFAULT NULL,
  `district` varchar(50) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `employment_status` varchar(20) DEFAULT NULL,
  `company` varchar(150) DEFAULT NULL,
  `position` varchar(150) DEFAULT NULL,
  `sector` varchar(100) DEFAULT NULL,
  `work_location` varchar(150) DEFAULT NULL,
  `work_year` varchar(10) DEFAULT NULL,
  `further_study` varchar(10) DEFAULT NULL,
  `institution` varchar(150) DEFAULT NULL,
  `study_program` varchar(150) DEFAULT NULL,
  `study_level` varchar(50) DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `ojt_location` varchar(180) DEFAULT NULL,
  `ojt_experience` text DEFAULT NULL,
  `ojt_media_path` varchar(255) DEFAULT NULL,
  `ojt_image_path` varchar(255) DEFAULT NULL,
  `ojt_video_path` varchar(255) DEFAULT NULL,
  `profile_image_path` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `alumni_info`
--

INSERT INTO `alumni_info` (`id`, `user_id`, `full_name`, `ic`, `gender`, `birth_date`, `email`, `phone`, `graduation_year`, `program`, `state`, `district`, `address`, `employment_status`, `company`, `position`, `sector`, `work_location`, `work_year`, `further_study`, `institution`, `study_program`, `study_level`, `updated_at`, `ojt_location`, `ojt_experience`, `ojt_media_path`, `ojt_image_path`, `ojt_video_path`, `profile_image_path`) VALUES
(13, 1, 'Shahzadhaqim', '070104130875', 'Lelaki', '2007-01-04', 'shahzadhaqim0401@gmail.com', '+60 11 3980 2827', '2027', 'teknologi maklumat', 'sarawak', 'sri aman', 'no.33 taman sing-sing,sri aman ,sarawak', 'not-working', '', '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-09-06 13:58:52', NULL, NULL, NULL, NULL, NULL, NULL),
(14, 9, 'aniqdenel', '050104130885', 'Lelaki', '2005-01-04', 'aniq@gmail.com', '01139802829', '2025', 'teknologi maklumat', 'sarawak', 'sri aman', 'no.33 taman singsing', 'working', 'SAINS', 'network admin', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-09-06 14:07:48', NULL, NULL, NULL, NULL, NULL, NULL),
(15, 8, 'Shahzadhaqim', '070104130875', 'Lelaki', '2007-01-04', 'shahzadhaqim0401@gmail.com', '+60 11 3980 2827', '2027', 'teknologi maklumat', 'sarawak', 'sri aman', 'no33 taman sing sing', 'working', 'SADA SDN.BHD', 'CEO MEGAH HOLDING SDN BHD', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-23 14:16:23', 'SARAWAK INFORMATION SYSTEM (SAINS)', 'Belajar benda baru,dapat mengasah kemahiran berkenaan server', NULL, 'uploads/ojt/images/b6301ffac79d0656777a0e9c97f61f4d.jpg', '', 'uploads/profile-images/c9b4fde3f16b09d262162328995b325f.jpg'),
(16, 10, 'ABANG MUHAMAD AISY ADLI BIN ABANG HAMDAN', '070430130221', 'Lelaki', '2007-04-30', 'aaisy9219@gmail.com', '0192849946', '2027', 'teknologi maklumat', 'sarawak', 'sri aman', 'n87A Kampung Tengah Sri Aman 95000 Sarawak', 'working', 'MEGAH HOLDING SDN.BHD', 'OWNER MEGAH HOLDING>SDN>BHD', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-10-28 14:58:14', 'MEGAH HOLDING', 'EASY', NULL, '', '', NULL),
(17, 12, 'aniq', '0501041308777', NULL, NULL, '', '', '2025', 'Teknologi Maklumat', NULL, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, '', NULL, NULL, NULL, '2026-09-07 08:08:15', NULL, NULL, NULL, NULL, NULL, NULL),
(18, 13, 'Nur Fatin Arisha Binti Abdullah', '100308130022', 'Perempuan', '2010-03-08', 'nurfatinarisha@gmail.com', '01116100875', '2025', 'teknologi maklumat', 'sarawak', 'sarikei', '-', 'not-working', '', '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-10-21 16:12:17', 'sains information system', 'sangat best', NULL, '', '', NULL),
(19, 14, 'ray zulkarnain girman', '070907060129', 'Lelaki', '2007-09-07', 'RAY@gmail.com', '0137997858', '2027', 'sistem penyejukan penghawa dingin', 'sarawak', 'pusa', 'pusa rumah sebelah masjid,27000,pusa,sarawak', 'working', 'KASUT AH SENG', 'PENJAGA CCTV', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-10-28 15:07:01', 'TM Bintulu', 'pergi buat wifi kat rumah orang pstu saya rembat tv dia', NULL, 'uploads/ojt/images/7033853b3856e7c2679ab93ca5843246.jpg', '', NULL),
(20, 15, 'MUHAMMAD NOOR ARSYAD HAKIMI BIN DRAHMAN', '070812130497', 'Lelaki', '2007-08-12', 'arsyadhakimi0708@gmail.com', '0173606568', '2027', 'SISTEM PENGGODAMAN BANK', 'SARAWAK', 'KABONG', 'KAMPUNG NYABOR, 94650, KABONG, SARAWAK', 'working', 'MEDAN HOLDING SDN. DIKPUN.', 'WALID CEO MEDAN HOLDING (JAWATAN KHAS)', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-10-28 15:25:28', 'TM SESANG', 'PERNAH MENCURI MAKLUMAT BANK DI TGH BADAI YANG TINGGI, SELAIN ITU SAYA PART TIME UNTUK MEMBEDIL ISRAEL DRI JERMAN KE PAHANG, AFTER THAT SAYA PERGI KE RUMAH KAWAN SAYA LALU MAIN PS5 GAME: GTA6', NULL, 'uploads/ojt/images/b9fb7c062cc27b19dba45a6e29982d28.jpg', '', NULL),
(21, 16, 'BONIFACE GOVY ANAK AARON', '070903134549', 'Lelaki', '2007-09-03', 'bonifacegovy9@gmail.com', '0136802136', '2027', 'TEKNOLOGI AUTOMOTIF', 'SARAWAK', 'sri aman', 'KAMPUNG ABOK SANJAU , PANTU , SRI AMAN , 95000', 'working', 'SYARIKAT BMW', 'SUPERVISOR', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-10-29 14:45:48', 'SYARIKAT TOYOTA SRI AMAN', 'SERVICE KERETA', NULL, 'uploads/ojt/images/02bbb9d5383db2d4c9ed73c6816380af.jpg', '', NULL),
(22, 17, 'Abel Lazarus Mabong Anak Larry Laurel Lok', '071027-13-1149', 'Lelaki', '2007-10-27', 'abellazarusmabong@gmail.com', '01119416511', '2027', 'Teknologi Maklumat', 'sarawak', 'miri', 'URANUS', 'working', 'MEGAH HOLDING SDN.BHD', 'SUPERVISOR', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-10-29 15:10:40', '', '', NULL, 'uploads/ojt/images/c16738c72a61770b8fc748cf55dc0caf.jpg', '', NULL),
(23, 18, 'nur nikma binti mohamad janis', '071031120362', 'Perempuan', '2007-10-31', 'nurnikma15@gmail.com', '0148326429', '2027', 'Teknologi Maklumat', 'sarawak', 'kabong', 'Kampung Nyabor 94650 Kabong, Sarawak', 'working', 'MEGAH HOLDING SDN.BHD', 'PENJAGA CCTV', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-10-30 00:36:47', 'Syarikat Proton Sarikei', 'saya dapat didikan dari saya punya rakan sekerja dan bimbingan dari manager saya', NULL, 'uploads/ojt/images/2d133d6d626a3141e4e98d179d346aca.jpg', '', NULL),
(24, 19, 'AQILAH BINTI HASLIM', '070928131520', 'Perempuan', '2007-09-28', 'aqilah888@gmail.com', '0145910728', '2027', 'Teknologi Maklumat', 'SARAWAK', 'BETONG', 'KAMPUNG SERABANG', 'not-working', '', '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-10-30 02:20:25', 'SYARIKAT TOYOTA SRI AMAN', 'best', NULL, '', '', NULL),
(25, 24, 'ali bin abu', '080506-13-0887', 'Lelaki', '2008-05-06', 'ali@gmail.com', '+60 11 3980 2827', '2027', 'teknologi maklumat', 'sarawak', 'sri aman', 'no 10 teman mutiara, puchong sarawak', 'not-working', '', '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-21 02:17:50', 'SYARIKAT TOYOTA SRI AMAN', 'besttt', NULL, '', '', NULL),
(26, 30, 'mohammad farid kamil bin syamsyuriadi', '070513130737', 'Lelaki', '2007-05-13', 'ariddd13@gmail.com', '0143688071', '2027', 'teknologi elektrik', 'sarawak', 'betong', 'taman berbangai indah betong 2700', 'working', 'mega electrical', 'SUPERVISOR', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-23 15:39:10', 'mega electrical', 'best', NULL, 'uploads/ojt/images/5ccbfe6ffba41fc4f4ef6e7f48f1b962.jpg', '', 'uploads/profile-images/31a973dad1517965b82ddb7fd2ffcdb7.jpg'),
(27, 29, 'ajad', '098765-13-1234', 'Lelaki', '2009-08-31', 'ajad123@gmail.com', '01139802827', '2027', 'teknologi maklumat', 'SARAWAK', 'KABONG', 'n022 jalan sri aman', 'not-working', '', '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-24 00:54:35', 'SYARIKAT TOYOTA SRI AMAN', 'bestttt', NULL, '', '', 'uploads/profile-images/86036d0eaadb873de3b13e16319ffc96.jpg');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `no_ic` varchar(20) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `no_ic`, `created_at`) VALUES
(8, 'Shahzadhaqim', 'shahzadhaqim0401@gmail.com', '070104130875', '2026-09-06 13:57:31'),
(9, 'aniq', 'aniq@gmail.com', '050104130885', '2026-09-06 13:59:29'),
(10, 'Aisy Adli', 'aaa@gmail.com', '070430130221', '2026-09-06 14:11:01'),
(11, 'lavinia clarissa ', 'lavclar77@gmail.com', '070117131148', '2026-09-07 07:53:12'),
(12, 'aniq', '', '0501041308777', '2026-09-07 08:08:15'),
(13, 'Nur Fatin Arisha Binti Abdullah', 'nurfatinarisha@gmail.com', '100308130022', '2026-10-21 16:03:16'),
(14, 'RAY', 'RAY@gmail.com', '070907060129', '2026-10-28 15:00:20'),
(15, 'MUHAMMAD NOOR ARSYAD HAKIMI BIN DRAHMAN', 'arsyadhakimi0708@gmail.com', '070812130497', '2026-10-28 15:14:22'),
(16, 'BONIFACE GOVY ANAK AARON', 'bonifacegovy9@gmail.com', '070903134549', '2026-10-29 14:36:48'),
(17, 'Abel Lazarus Mabong Anak Larry Laurel Lok', 'abellazarusmabong@gmail.com', '271027-13-1149', '2026-10-29 15:01:15'),
(18, 'nur nikma', 'nurnikma15@gmail.com', '071031120362', '2026-10-30 00:28:36'),
(19, 'Aqilah Binti Haslim', 'aqilah888@gmail.com', '070928131520', '2026-10-30 02:17:24'),
(23, 'aaaaaa', 'aaaaaa@gmail.com', '010325135711', '2026-11-05 01:08:39'),
(24, 'ali bin abu', 'ali@gmail.com', '080506-13-0887', '2026-11-21 02:12:39'),
(29, 'ajad', 'ajad@gmail.com', '098765-13-1234', '2026-11-23 15:32:44'),
(30, 'mohammad farid kamil bin syamsyuriadi', 'ariddd13@gmail.com', '070513-13-0737', '2026-11-23 15:34:49');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `alumni_info`
--
ALTER TABLE `alumni_info`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `no_ic` (`no_ic`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `alumni_info`
--
ALTER TABLE `alumni_info`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=28;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=31;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
