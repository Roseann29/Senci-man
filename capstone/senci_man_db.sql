-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Apr 07, 2026 at 06:44 AM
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
-- Database: `senci_man_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `assistance_records`
--

CREATE TABLE `assistance_records` (
  `id` int(11) NOT NULL,
  `senior_citizen_id` int(11) NOT NULL,
  `benefit_id` int(11) NOT NULL,
  `amount` decimal(10,2) DEFAULT NULL,
  `date_received` date DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `processed_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `barangays`
--

CREATE TABLE `barangays` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `code` varchar(10) DEFAULT NULL,
  `map_lat` decimal(10,8) DEFAULT NULL,
  `map_lng` decimal(11,8) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `barangays`
--

INSERT INTO `barangays` (`id`, `name`, `code`, `map_lat`, `map_lng`) VALUES
(1, 'Banga', 'BC-001', 9.81500000, 122.63000000),
(2, 'Haba', 'BC-002', 9.82580000, 122.60880000),
(3, 'Poblacion East', 'BC-003', 9.83120000, 122.64500000),
(4, 'Poblacion West', 'BC-004', 9.82850000, 122.63900000),
(5, 'Gatusloa', 'BC-005', 9.84000000, 122.62000000),
(6, 'Payuan', 'BC-006', 9.83500000, 122.65500000),
(7, 'Cabia-an', 'BC-007', 9.85050000, 122.62040000),
(8, 'Caningay', 'BC-008', 9.83970000, 122.67790000),
(9, 'Agboy', 'BC-009', 9.78760000, 122.69110000);

-- --------------------------------------------------------

--
-- Table structure for table `benefits`
--

CREATE TABLE `benefits` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `type` enum('Social Pension','Medical','Burial','Other') DEFAULT 'Other',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `benefits`
--

INSERT INTO `benefits` (`id`, `name`, `description`, `type`, `created_at`) VALUES
(1, 'Social Pension', 'Monthly pension for indigent senior citizens', 'Social Pension', '2026-03-10 04:59:51'),
(2, 'Medical Assistance', 'Financial assistance for medical needs', 'Medical', '2026-03-10 04:59:51'),
(3, 'Burial Assistance', 'Financial assistance for burial expenses', 'Burial', '2026-03-10 04:59:51'),
(4, 'ICCP Program', 'Individual Cash Credit Program for livelihood', 'Other', '2026-03-10 04:59:51'),
(5, 'PhilHealth Coverage', 'Free PhilHealth membership for senior citizens', 'Other', '2026-03-10 04:59:51'),
(6, 'Social Pension', 'Monthly pension for indigent senior citizens', 'Social Pension', '2026-03-10 05:00:20'),
(7, 'Medical Assistance', 'Financial assistance for medical needs', 'Medical', '2026-03-10 05:00:20'),
(8, 'Burial Assistance', 'Financial assistance for burial expenses', 'Burial', '2026-03-10 05:00:20'),
(9, 'ICCP Program', 'Individual Cash Credit Program for livelihood', 'Other', '2026-03-10 05:00:20'),
(10, 'PhilHealth Coverage', 'Free PhilHealth membership for senior citizens', 'Other', '2026-03-10 05:00:20');

-- --------------------------------------------------------

--
-- Table structure for table `senior_citizens`
--

CREATE TABLE `senior_citizens` (
  `id` int(11) NOT NULL,
  `osca_id` varchar(20) NOT NULL,
  `first_name` varchar(50) NOT NULL,
  `middle_name` varchar(50) DEFAULT NULL,
  `last_name` varchar(50) NOT NULL,
  `suffix` varchar(20) DEFAULT NULL,
  `date_of_birth` date NOT NULL,
  `age` int(11) NOT NULL,
  `gender` enum('Male','Female') NOT NULL,
  `civil_status` varchar(20) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `latitude` decimal(10,8) DEFAULT NULL,
  `longitude` decimal(11,8) DEFAULT NULL,
  `barangay_id` int(11) DEFAULT NULL,
  `contact_number` varchar(20) DEFAULT NULL,
  `photo` varchar(255) DEFAULT NULL,
  `status` enum('Active','Deceased','Inactive') DEFAULT 'Active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `senior_citizens`
--

INSERT INTO `senior_citizens` (`id`, `osca_id`, `first_name`, `middle_name`, `last_name`, `suffix`, `date_of_birth`, `age`, `gender`, `civil_status`, `address`, `latitude`, `longitude`, `barangay_id`, `contact_number`, `photo`, `status`, `created_at`, `updated_at`) VALUES
(1, 'OSCA-2024-0001', 'Juan', 'Dela Cruz', 'Santos', 'Sr.', '1955-03-15', 69, 'Male', 'Married', 'Purok Mangga', NULL, NULL, 1, '09123456789', NULL, 'Active', '2026-03-10 04:59:51', '2026-03-10 04:59:51'),
(2, 'OSCA-2024-0002', 'Maria', 'Garcia', 'Cruz', '', '1960-07-22', 64, 'Female', 'Widowed', 'Purok Kabataan', NULL, NULL, 2, '09123456790', NULL, 'Active', '2026-03-10 04:59:51', '2026-03-10 04:59:51'),
(3, 'OSCA-2024-0003', 'Pedro', 'Mendoza', 'Bautista', '', '1958-11-10', 66, 'Male', 'Married', 'Purok Bulaklak', NULL, NULL, 3, '09123456791', NULL, 'Active', '2026-03-10 04:59:51', '2026-03-10 04:59:51'),
(4, 'OSCA-2024-0004', 'Ana', 'Reyes', 'Torres', '', '1952-01-05', 72, 'Female', 'Single', 'Purok Star', NULL, NULL, 4, '09123456792', NULL, 'Active', '2026-03-10 04:59:51', '2026-03-10 04:59:51'),
(5, 'OSCA-2024-0005', 'Roberto', 'Aquino', 'Lim', 'Jr.', '1962-09-18', 62, 'Male', 'Married', 'Purok Bagong Lipunan', NULL, NULL, 5, '09123456793', NULL, 'Active', '2026-03-10 04:59:51', '2026-03-10 04:59:51'),
(11, 'OSCA-2026-0001', 'Aljie', 'Bon', 'Galeno', '', '1962-07-24', 63, 'Male', 'Married', 'FX7X+3V5', 9.83055944, 122.63955474, 2, '09705770517', NULL, 'Active', '2026-04-04 23:59:57', '2026-04-04 23:59:57'),
(12, 'OSCA-2026-1.84467440', 'Jieb', 'D', 'Galeno', '', '1961-07-24', 64, 'Male', 'Single', 'FX7X+3V5', 9.83120000, 122.59850000, 3, '', NULL, 'Active', '2026-04-07 04:42:51', '2026-04-07 04:42:51');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `role` enum('admin','viewer') DEFAULT 'viewer',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `last_login` timestamp NULL DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `full_name`, `email`, `role`, `created_at`, `last_login`, `status`) VALUES
(1, 'admin', '$2y$10$LpmQHjYd2sUsXxQXhSODnOpdMn9iVK5ZjMomqpZFdpoZv0VX2TLzq', 'Administrator', 'admin@gmail.com', 'admin', '2026-03-10 04:59:51', '2026-03-10 05:10:32', 'active'),
(2, 'viewer', '$2y$10$jeG1PB0zgGwn/CJQJzgaIeO49RKiSVJ/oPvioXrLzYe9EReXGxjQu', 'OSCA Staff', 'staff@candoni.gov.ph', 'viewer', '2026-03-10 04:59:51', '2026-03-10 05:01:29', 'active'),
(10, 'jieb', '$2y$10$sFu6JE5OkwIhlcQF31g2COEzCIB83PGOw.DBQeLjPHChUPFwvYanW', 'jieb galeno', 'jieb@gmail.com', 'admin', '2026-04-04 23:48:48', '2026-04-07 04:41:07', 'active');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `assistance_records`
--
ALTER TABLE `assistance_records`
  ADD PRIMARY KEY (`id`),
  ADD KEY `senior_citizen_id` (`senior_citizen_id`),
  ADD KEY `benefit_id` (`benefit_id`),
  ADD KEY `processed_by` (`processed_by`);

--
-- Indexes for table `barangays`
--
ALTER TABLE `barangays`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `code` (`code`);

--
-- Indexes for table `benefits`
--
ALTER TABLE `benefits`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `senior_citizens`
--
ALTER TABLE `senior_citizens`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `osca_id` (`osca_id`),
  ADD KEY `barangay_id` (`barangay_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `assistance_records`
--
ALTER TABLE `assistance_records`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `barangays`
--
ALTER TABLE `barangays`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=37;

--
-- AUTO_INCREMENT for table `benefits`
--
ALTER TABLE `benefits`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `senior_citizens`
--
ALTER TABLE `senior_citizens`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `assistance_records`
--
ALTER TABLE `assistance_records`
  ADD CONSTRAINT `assistance_records_ibfk_1` FOREIGN KEY (`senior_citizen_id`) REFERENCES `senior_citizens` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `assistance_records_ibfk_2` FOREIGN KEY (`benefit_id`) REFERENCES `benefits` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `assistance_records_ibfk_3` FOREIGN KEY (`processed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `senior_citizens`
--
ALTER TABLE `senior_citizens`
  ADD CONSTRAINT `senior_citizens_ibfk_1` FOREIGN KEY (`barangay_id`) REFERENCES `barangays` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
