-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 24, 2026 at 01:41 PM
-- Server version: 10.4.25-MariaDB
-- PHP Version: 8.1.10

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `fcnfls_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `facilities`
--

CREATE TABLE `facilities` (
  `facility_id` int(10) UNSIGNED NOT NULL,
  `floor_id` int(10) UNSIGNED NOT NULL,
  `block_code` char(1) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `map_room_number` int(10) UNSIGNED DEFAULT NULL,
  `facility_name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `facility_name_ms` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `facility_type` enum('lecture','lab','research_lab','studio','meeting','common_area','recreation','other') COLLATE utf8mb4_unicode_ci NOT NULL,
  `capacity` int(10) UNSIGNED DEFAULT NULL,
  `location_description` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `location_description_ms` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `map_shape` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`map_shape`)),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `facilities`
--

INSERT INTO `facilities` (`facility_id`, `floor_id`, `block_code`, `map_room_number`, `facility_name`, `facility_name_ms`, `facility_type`, `capacity`, `location_description`, `location_description_ms`, `map_shape`, `created_at`, `updated_at`) VALUES
(5, 1, 'A', 1, 'C-ACT', 'C-ACT', 'other', NULL, 'Block A, Level 1', 'Blok A, Aras 1', NULL, '2026-11-16 17:09:49', '2026-11-16 17:26:26'),
(6, 1, 'A', 2, 'Lobby', 'Lobi', 'common_area', NULL, 'Block A, Level 1', 'Blok A, Aras 1', NULL, '2026-11-16 17:09:49', '2026-11-16 17:26:26'),
(7, 1, 'B', 1, 'Lecture Room 6', 'Bilik Kuliah 6', 'lecture', NULL, 'Block B, Level 1', 'Blok B, Aras 1', NULL, '2026-11-16 17:09:49', '2026-11-16 17:26:26'),
(8, 1, 'B', 2, 'Lecture Room 7', 'Bilik Kuliah 7', 'lecture', NULL, 'Block B, Level 1', 'Blok B, Aras 1', NULL, '2026-11-16 17:09:49', '2026-11-16 17:26:26'),
(9, 1, 'B', 3, 'VIVA Room', 'Bilik VIVA', 'meeting', NULL, 'Block B, Level 1', 'Blok B, Aras 1', NULL, '2026-11-16 17:09:49', '2026-11-16 17:26:26'),
(10, 1, 'B', 4, 'Programming Lab 1', 'Makmal Pengaturcaraan 1', 'lab', NULL, 'Block B, Level 1', 'Blok B, Aras 1', NULL, '2026-11-16 17:09:49', '2026-11-16 17:26:26'),
(11, 1, 'B', 5, 'Programming Lab 2', 'Makmal Pengaturcaraan 2', 'lab', NULL, 'Block B, Level 1', 'Blok B, Aras 1', NULL, '2026-11-16 17:09:49', '2026-11-16 17:26:26'),
(12, 1, 'B', 6, 'BIOCORE Research Lab', 'Makmal Penyelidikan BIOCORE', 'research_lab', NULL, 'Block B, Level 1', 'Blok B, Aras 1', NULL, '2026-11-16 17:09:49', '2026-11-16 17:26:26'),
(13, 1, 'B', 7, 'OPTIMASS Research Lab', 'Makmal Penyelidikan OPTIMASS', 'research_lab', NULL, 'Block B, Level 1', 'Blok B, Aras 1', NULL, '2026-11-16 17:09:49', '2026-11-16 17:26:26'),
(14, 1, 'C', 1, 'Software Engineering Lab 1', 'Makmal Kejuruteraan Perisian 1', 'lab', NULL, 'Block C, Level 1', 'Blok C, Aras 1', NULL, '2026-11-16 17:09:49', '2026-11-16 17:26:26'),
(15, 1, 'C', 2, 'Software Engineering Lab 2', 'Makmal Kejuruteraan Perisian 2', 'lab', NULL, 'Block C, Level 1', 'Blok C, Aras 1', NULL, '2026-11-16 17:09:49', '2026-11-16 17:26:26'),
(16, 1, 'C', 3, 'Software Engineering Lab 3', 'Makmal Kejuruteraan Perisian 3', 'lab', NULL, 'Block C, Level 1', 'Blok C, Aras 1', NULL, '2026-11-16 17:09:49', '2026-11-16 17:26:26'),
(17, 1, 'C', 4, 'Lecture Room 5', 'Bilik Kuliah 5', 'lecture', NULL, 'Block C, Level 1', 'Blok C, Aras 1', NULL, '2026-11-16 17:09:49', '2026-11-16 17:26:26'),
(18, 1, 'C', 5, 'Lecture Room 4', 'Bilik Kuliah 4', 'lecture', NULL, 'Block C, Level 1', 'Blok C, Aras 1', NULL, '2026-11-16 17:09:49', '2026-11-16 17:26:26'),
(19, 1, 'C', 6, 'Lecture Room 3', 'Bilik Kuliah 3', 'lecture', NULL, 'Block C, Level 1', 'Blok C, Aras 1', NULL, '2026-11-16 17:09:49', '2026-11-16 17:26:26'),
(20, 1, 'C', 7, 'Lecture Room 2', 'Bilik Kuliah 2', 'lecture', NULL, 'Block C, Level 1', 'Blok C, Aras 1', NULL, '2026-11-16 17:09:49', '2026-11-16 17:26:26'),
(21, 1, 'C', 8, 'Lecture Room 1', 'Bilik Kuliah 1', 'lecture', NULL, 'Block C, Level 1', 'Blok C, Aras 1', NULL, '2026-11-16 17:09:49', '2026-11-16 17:26:26'),
(22, 1, 'D', 1, 'Metaverse Studio', 'Studio Metasemesta', 'studio', NULL, 'Block D, Level 1', 'Blok D, Aras 1', NULL, '2026-11-16 17:09:49', '2026-11-16 17:26:26'),
(23, 1, 'D', 2, 'Lecture Room 14', 'Bilik Kuliah 14', 'lecture', NULL, 'Block D, Level 1', 'Blok D, Aras 1', NULL, '2026-11-16 17:09:49', '2026-11-16 17:26:26'),
(24, 1, 'D', 3, 'Students Common Room', 'Bilik Umum Pelajar', 'common_area', NULL, 'Block D, Level 1', 'Blok D, Aras 1', NULL, '2026-11-16 17:09:49', '2026-11-16 17:26:26'),
(25, 1, 'E', 1, 'Game Arena', 'Arena Permainan', 'recreation', NULL, 'Block E, Level 1', 'Blok E, Aras 1', NULL, '2026-11-16 17:09:49', '2026-11-16 17:26:26'),
(26, 1, 'E', 2, 'Lecture Room 13', 'Bilik Kuliah 13', 'lecture', NULL, 'Block E, Level 1', 'Blok E, Aras 1', NULL, '2026-11-16 17:09:49', '2026-11-16 17:26:26'),
(27, 1, 'E', 3, 'MTDS Lab (FAIX)', 'Makmal MTDS (FAIX)', 'lab', NULL, 'Block E, Level 1', 'Blok E, Aras 1', NULL, '2026-11-16 17:09:49', '2026-11-16 17:26:26'),
(28, 2, 'A', 1, 'Discussion Room', 'Bilik Bincang', 'meeting', NULL, 'Block A, Level 2', 'Blok A, Aras 2', NULL, '2026-11-16 17:12:09', '2026-11-16 17:26:26'),
(29, 2, 'B', 1, 'Artificial Intelligence Lab 3 (FAIX)', 'Makmal Kepintaran Buatan 3 (FAIX)', 'lab', NULL, 'Block B, Level 2', 'Blok B, Aras 2', NULL, '2026-11-16 17:12:09', '2026-11-16 17:26:26'),
(30, 2, 'B', 2, 'Artificial Intelligence Lab 1 (FAIX)', 'Makmal Kepintaran Buatan 1 (FAIX)', 'lab', NULL, 'Block B, Level 2', 'Blok B, Aras 2', NULL, '2026-11-16 17:12:09', '2026-11-16 17:26:26'),
(31, 2, 'B', 3, 'Artificial Intelligence Lab 2 (FAIX)', 'Makmal Kepintaran Buatan 2 (FAIX)', 'lab', NULL, 'Block B, Level 2', 'Blok B, Aras 2', NULL, '2026-11-16 17:12:09', '2026-11-16 17:26:26'),
(32, 2, 'B', 4, 'ReCap Room', 'Bilik ReCap', 'meeting', NULL, 'Block B, Level 2', 'Blok B, Aras 2', NULL, '2026-11-16 17:12:09', '2026-11-16 17:26:26'),
(33, 2, 'B', 5, 'Artificial Intelligence Lab 4 (FAIX)', 'Makmal Kepintaran Buatan 4 (FAIX)', 'lab', NULL, 'Block B, Level 2', 'Blok B, Aras 2', NULL, '2026-11-16 17:12:09', '2026-11-16 17:26:26'),
(34, 2, 'C', 1, 'Database Lab 3', 'Makmal Pangkalan Data 3', 'lab', NULL, 'Block C, Level 2', 'Blok C, Aras 2', NULL, '2026-11-16 17:12:09', '2026-11-16 17:26:26'),
(35, 2, 'C', 2, 'Database Lab 2', 'Makmal Pangkalan Data 2', 'lab', NULL, 'Block C, Level 2', 'Blok C, Aras 2', NULL, '2026-11-16 17:12:09', '2026-11-16 17:26:26'),
(36, 2, 'C', 3, 'Database Lab 1', 'Makmal Pangkalan Data 1', 'lab', NULL, 'Block C, Level 2', 'Blok C, Aras 2', NULL, '2026-11-16 17:12:09', '2026-11-16 17:26:26'),
(37, 2, 'C', 4, 'Network Lab 2', 'Makmal Rangkaian 2', 'lab', NULL, 'Block C, Level 2', 'Blok C, Aras 2', NULL, '2026-11-16 17:12:09', '2026-11-16 17:26:26'),
(38, 2, 'C', 5, 'C-Act Room', 'Bilik C-Act', 'meeting', NULL, 'Block C, Level 2', 'Blok C, Aras 2', NULL, '2026-11-16 17:12:09', '2026-11-16 17:26:26'),
(39, 2, 'D', 1, 'FTMK CLeaR Room', 'Bilik CLeaR FTMK', 'meeting', NULL, 'Block D, Level 2', 'Blok D, Aras 2', NULL, '2026-11-16 17:12:09', '2026-11-16 17:26:26'),
(40, 2, 'D', 2, 'Computer Games Lab', 'Makmal Permainan Komputer', 'lab', NULL, 'Block D, Level 2', 'Blok D, Aras 2', NULL, '2026-11-16 17:12:09', '2026-11-16 17:26:26'),
(41, 2, 'D', 3, 'Multimedia Lab 2', 'Makmal Multimedia 2', 'lab', NULL, 'Block D, Level 2', 'Blok D, Aras 2', NULL, '2026-11-16 17:12:09', '2026-11-16 17:26:26'),
(42, 2, 'D', 4, 'Multimedia Lab 1', 'Makmal Multimedia 1', 'lab', NULL, 'Block D, Level 2', 'Blok D, Aras 2', NULL, '2026-11-16 17:12:09', '2026-11-16 17:26:26'),
(43, 2, 'E', 1, 'Cybersecurity Competence Center (FAIX)', 'Cybersecurity Competence Center (FAIX)', 'other', NULL, 'Block E, Level 2', 'Blok E, Aras 2', NULL, '2026-11-16 17:12:09', '2026-11-16 17:26:26'),
(44, 2, 'E', 2, 'CCNA & CCNP Lab', 'Makmal CCNA & CCNP', 'lab', NULL, 'Block E, Level 2', 'Blok E, Aras 2', NULL, '2026-11-16 17:12:09', '2026-11-16 17:26:26'),
(45, 2, 'E', 3, 'Fiber Optic Lab', 'Makmal Fiber Optic', 'lab', NULL, 'Block E, Level 2', 'Blok E, Aras 2', NULL, '2026-11-16 17:12:09', '2026-11-16 17:26:26'),
(46, 3, 'A', 1, 'Administrative Discussion Room', 'Bilik Bincang Pentadbiran', 'meeting', NULL, 'Block A, Level 3', 'Blok A, Aras 3', NULL, '2026-11-16 17:12:46', '2026-11-16 17:26:26'),
(47, 3, 'B', 1, 'SKK Workshop', 'Bengkel SKK', 'lab', NULL, 'Block B, Level 3', 'Blok B, Aras 3', NULL, '2026-11-16 17:12:46', '2026-11-16 17:26:26'),
(48, 3, 'B', 2, 'Robotics Lab (FAIX)', 'Makmal Robotik (FAIX)', 'lab', NULL, 'Block B, Level 3', 'Blok B, Aras 3', NULL, '2026-11-16 17:12:46', '2026-11-16 17:26:26'),
(49, 3, 'B', 3, 'BITI Workshop (FAIX)', 'Bengkel BITI (FAIX)', 'lab', NULL, 'Block B, Level 3', 'Blok B, Aras 3', NULL, '2026-11-16 17:12:46', '2026-11-16 17:26:26'),
(50, 3, 'B', 4, 'CMERP Lab (FAIX)', 'Makmal CMERP (FAIX)', 'lab', NULL, 'Block B, Level 3', 'Blok B, Aras 3', NULL, '2026-11-16 17:12:46', '2026-11-16 17:26:26'),
(51, 3, 'B', 5, 'Lecture Room 15', 'Bilik Kuliah 15', 'lecture', NULL, 'Block B, Level 3', 'Blok B, Aras 3', NULL, '2026-11-16 17:12:46', '2026-11-16 17:26:26'),
(52, 3, 'B', 6, 'IS3 Research Lab', 'Makmal Penyelidikan IS3', 'research_lab', NULL, 'Block B, Level 3', 'Blok B, Aras 3', NULL, '2026-11-16 17:12:46', '2026-11-16 17:26:26'),
(53, 3, 'C', 1, 'Systems and Hardware Lab', 'Makmal Sistem dan Perkakasan', 'lab', NULL, 'Block C, Level 3', 'Blok C, Aras 3', NULL, '2026-11-16 17:12:46', '2026-11-16 17:26:26'),
(54, 3, 'C', 2, 'Systems Lab', 'Makmal Sistem', 'lab', NULL, 'Block C, Level 3', 'Blok C, Aras 3', NULL, '2026-11-16 17:12:46', '2026-11-16 17:26:26'),
(55, 3, 'C', 3, 'Network Lab 1', 'Makmal Rangkaian 1', 'lab', NULL, 'Block C, Level 3', 'Blok C, Aras 3', NULL, '2026-11-16 17:12:46', '2026-11-16 17:26:26'),
(56, 3, 'C', 4, 'Executive Lab', 'Makmal Eksekutif', 'lab', NULL, 'Block C, Level 3', 'Blok C, Aras 3', NULL, '2026-11-16 17:12:46', '2026-11-16 17:26:26'),
(57, 3, 'C', 5, 'Students Workshop', 'Bengkel Pelajar', 'lab', NULL, 'Block C, Level 3', 'Blok C, Aras 3', NULL, '2026-11-16 17:12:46', '2026-11-16 17:26:26'),
(58, 3, 'D', 1, 'Multimedia Lab 4', 'Makmal Multimedia 4', 'lab', NULL, 'Block D, Level 3', 'Blok D, Aras 3', NULL, '2026-11-16 17:12:46', '2026-11-16 17:26:26'),
(59, 3, 'D', 2, 'Virtual Reality Lab', 'Makmal Realiti Maya', 'lab', NULL, 'Block D, Level 3', 'Blok D, Aras 3', NULL, '2026-11-16 17:12:46', '2026-11-16 17:26:26'),
(60, 3, 'D', 3, 'Multimedia Lab 3', 'Makmal Multimedia 3', 'lab', NULL, 'Block D, Level 3', 'Blok D, Aras 3', NULL, '2026-11-16 17:12:46', '2026-11-16 17:26:26'),
(61, 3, 'D', 4, 'Mini Theatre', 'Teater Mini', 'other', NULL, 'Block D, Level 3', 'Blok D, Aras 3', NULL, '2026-11-16 17:12:46', '2026-11-16 17:26:26'),
(62, 3, 'D', 5, 'Audio Recording Room 1', 'Bilik Rakaman Audio 1', 'studio', NULL, 'Block D, Level 3', 'Blok D, Aras 3', NULL, '2026-11-16 17:12:46', '2026-11-16 17:26:26'),
(63, 3, 'D', 6, 'Audio Recording Room 2', 'Bilik Rakaman Audio 2', 'studio', NULL, 'Block D, Level 3', 'Blok D, Aras 3', NULL, '2026-11-16 17:12:46', '2026-11-16 17:26:26'),
(64, 3, 'D', 7, 'Shooting Studio', 'Studio Pengambaran', 'studio', NULL, 'Block D, Level 3', 'Blok D, Aras 3', NULL, '2026-11-16 17:12:46', '2026-11-16 17:26:26'),
(65, 3, 'E', 1, 'Wireless Lab', 'Makmal Tanpa Wayar', 'lab', NULL, 'Block E, Level 3', 'Blok E, Aras 3', NULL, '2026-11-16 17:12:46', '2026-11-16 17:26:26'),
(66, 3, 'E', 2, 'Security Lab 2 (FAIX)', 'Makmal Keselamatan 2 (FAIX)', 'lab', NULL, 'Block E, Level 3', 'Blok E, Aras 3', NULL, '2026-11-16 17:12:46', '2026-11-16 17:26:26'),
(67, 3, 'E', 3, 'Cloud Computing Lab', 'Makmal Pengkomputeran Awan', 'lab', NULL, 'Block E, Level 3', 'Blok E, Aras 3', NULL, '2026-11-16 17:12:46', '2026-11-16 17:26:26'),
(68, 4, 'A', 1, 'Seminar Hall', 'Dewan Seminar', 'other', NULL, 'Block A, Level 4', 'Blok A, Aras 4', NULL, '2026-11-16 17:13:36', '2026-11-16 17:26:26'),
(69, 4, 'A', 2, 'Main Meeting Room', 'Bilik Mesyuarat Utama', 'meeting', NULL, 'Block A, Level 4', 'Blok A, Aras 4', NULL, '2026-11-16 17:13:36', '2026-11-16 17:26:26'),
(70, 4, 'B', 1, 'Lecture Room 16', 'Bilik Kuliah 16', 'lecture', NULL, 'Block B, Level 4', 'Blok B, Aras 4', NULL, '2026-11-16 17:13:36', '2026-11-16 17:26:26'),
(71, 4, 'B', 2, 'INFORSNET Research Lab (FAIX)', 'Makmal Penyelidikan INFORSNET (FAIX)', 'research_lab', NULL, 'Block B, Level 4', 'Blok B, Aras 4', NULL, '2026-11-16 17:13:36', '2026-11-16 17:26:26'),
(72, 4, 'C', 1, 'Programming Lab 3', 'Makmal Pengaturcaraan 3', 'lab', NULL, 'Block C, Level 4', 'Blok C, Aras 4', NULL, '2026-11-16 17:13:36', '2026-11-16 17:26:26'),
(73, 4, 'C', 2, 'Programming Lab 4', 'Makmal Pengaturcaraan 4', 'lab', NULL, 'Block C, Level 4', 'Blok C, Aras 4', NULL, '2026-11-16 17:13:36', '2026-11-16 17:26:26'),
(74, 4, 'C', 3, 'BITD Workshop', 'Bengkel BITD', 'lab', NULL, 'Block C, Level 4', 'Blok C, Aras 4', NULL, '2026-11-16 17:13:36', '2026-11-16 17:26:26');

-- --------------------------------------------------------

--
-- Table structure for table `floors`
--

CREATE TABLE `floors` (
  `floor_id` int(10) UNSIGNED NOT NULL,
  `floor_no` int(11) NOT NULL,
  `map_image_url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description` text COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `floors`
--

INSERT INTO `floors` (`floor_id`, `floor_no`, `map_image_url`, `description`) VALUES
(1, 1, NULL, 'Aras 2'),
(2, 2, NULL, 'Aras 3'),
(3, 3, NULL, 'Aras 4'),
(4, 4, NULL, 'Aras 5');

-- --------------------------------------------------------

--
-- Table structure for table `search_logs`
--

CREATE TABLE `search_logs` (
  `search_id` int(10) UNSIGNED NOT NULL,
  `student_id` int(10) UNSIGNED NOT NULL,
  `facility_id` int(10) UNSIGNED DEFAULT NULL,
  `search_keyword` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `search_type` enum('keyword','filter') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'keyword',
  `searched_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `students`
--

CREATE TABLE `students` (
  `student_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `fullname` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `matrix_no` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `course` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(10) UNSIGNED NOT NULL,
  `username` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` enum('student','admin') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'student'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `facilities`
--
ALTER TABLE `facilities`
  ADD PRIMARY KEY (`facility_id`),
  ADD KEY `idx_facility_floor` (`floor_id`),
  ADD KEY `idx_facility_type` (`facility_type`),
  ADD KEY `idx_facility_name` (`facility_name`),
  ADD KEY `idx_facility_map_location` (`floor_id`,`block_code`,`map_room_number`);

--
-- Indexes for table `floors`
--
ALTER TABLE `floors`
  ADD PRIMARY KEY (`floor_id`);

--
-- Indexes for table `search_logs`
--
ALTER TABLE `search_logs`
  ADD PRIMARY KEY (`search_id`),
  ADD KEY `idx_search_student` (`student_id`),
  ADD KEY `idx_search_facility` (`facility_id`),
  ADD KEY `idx_searched_at` (`searched_at`);

--
-- Indexes for table `students`
--
ALTER TABLE `students`
  ADD PRIMARY KEY (`student_id`),
  ADD UNIQUE KEY `user_id` (`user_id`),
  ADD UNIQUE KEY `matrix_no` (`matrix_no`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `facilities`
--
ALTER TABLE `facilities`
  MODIFY `facility_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=75;

--
-- AUTO_INCREMENT for table `floors`
--
ALTER TABLE `floors`
  MODIFY `floor_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `search_logs`
--
ALTER TABLE `search_logs`
  MODIFY `search_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `students`
--
ALTER TABLE `students`
  MODIFY `student_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `facilities`
--
ALTER TABLE `facilities`
  ADD CONSTRAINT `fk_facility_floor` FOREIGN KEY (`floor_id`) REFERENCES `floors` (`floor_id`) ON UPDATE CASCADE;

--
-- Constraints for table `search_logs`
--
ALTER TABLE `search_logs`
  ADD CONSTRAINT `fk_search_facility` FOREIGN KEY (`facility_id`) REFERENCES `facilities` (`facility_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_search_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`student_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `students`
--
ALTER TABLE `students`
  ADD CONSTRAINT `fk_student_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
