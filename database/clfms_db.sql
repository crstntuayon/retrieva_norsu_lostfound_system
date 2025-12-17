-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 16, 2025 at 04:35 AM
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
-- Database: `clfms_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `claims`
--

CREATE TABLE `claims` (
  `id` int(11) NOT NULL,
  `item_id` int(11) NOT NULL,
  `item_type` enum('Lost','Found') NOT NULL,
  `user_email` varchar(255) NOT NULL,
  `claim_status` enum('Pending','Approved','Rejected') DEFAULT 'Pending',
  `claimed_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `claim_requests`
--

CREATE TABLE `claim_requests` (
  `id` int(11) NOT NULL,
  `item_id` int(11) NOT NULL,
  `item_type` varchar(50) NOT NULL,
  `user_email` varchar(255) NOT NULL,
  `status` enum('Pending','Approved','Rejected') DEFAULT 'Pending',
  `requested_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `found_items`
--

CREATE TABLE `found_items` (
  `id` int(11) NOT NULL,
  `user_email` varchar(100) NOT NULL,
  `item_name` varchar(100) NOT NULL,
  `description` text NOT NULL,
  `location` varchar(255) NOT NULL,
  `location_found` varchar(255) NOT NULL,
  `date_reported` date NOT NULL,
  `status` enum('Pending','Approved','Rejected','Ready to Claim','Claim Requested') NOT NULL DEFAULT 'Pending',
  `image` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `found_items`
--

INSERT INTO `found_items` (`id`, `user_email`, `item_name`, `description`, `location`, `location_found`, `date_reported`, `status`, `image`, `created_at`) VALUES
(8, 'crestian@gmail.com', 'ID', 'bsit male id, michael tacay', 'cas avr', 'cas avr', '2025-11-16', 'Approved', '1763261277_id-guide-front.jpg', '2025-11-16 02:47:57');

-- --------------------------------------------------------

--
-- Table structure for table `item_claims`
--

CREATE TABLE `item_claims` (
  `id` int(11) NOT NULL,
  `item_id` int(11) NOT NULL,
  `item_type` enum('Lost','Found') NOT NULL,
  `user_email` varchar(255) NOT NULL,
  `status` enum('Pending','Approved','Rejected') DEFAULT 'Pending',
  `date_requested` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `lost_items`
--

CREATE TABLE `lost_items` (
  `id` int(11) NOT NULL,
  `user_email` varchar(100) NOT NULL,
  `item_name` varchar(100) NOT NULL,
  `description` text NOT NULL,
  `location_lost` varchar(255) NOT NULL,
  `location` varchar(255) NOT NULL,
  `date_reported` date NOT NULL,
  `status` enum('Pending','Approved','Rejected','Ready to Claim','Claim Requested') DEFAULT 'Pending',
  `image` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `lost_items`
--

INSERT INTO `lost_items` (`id`, `user_email`, `item_name`, `description`, `location_lost`, `location`, `date_reported`, `status`, `image`, `created_at`) VALUES
(7, 'crestian@gmail.com', 'Thumbler', 'violet color, lost somewhere norsu open court mc 1', 'open court', 'open court', '2025-11-16', 'Rejected', '1763262491_id-11134207-7r98v-lt3ytucaqjy52a.jpg', '2025-11-16 02:46:53');

-- --------------------------------------------------------

--
-- Table structure for table `messages`
--

CREATE TABLE `messages` (
  `id` int(11) NOT NULL,
  `item_id` int(11) NOT NULL,
  `message_text` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `is_read` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `messages`
--

INSERT INTO `messages` (`id`, `item_id`, `message_text`, `created_at`, `is_read`) VALUES
(16, 6, 'Your lost item \'cellphone\' has been approved.', '2025-11-15 12:25:04', 1),
(17, 7, 'Your found item \'Thumbler\' has been approved.', '2025-11-15 12:25:10', 1),
(18, 7, 'Your lost item \'Thumbler\' has been approved.', '2025-11-16 03:08:41', 1),
(19, 8, 'Your found item \'ID\' is ready to claim.', '2025-11-16 03:09:04', 1),
(20, 7, 'Your lost item \'Thumbler\' has been approved.', '2025-11-16 03:09:54', 1),
(21, 8, 'Your found item \'ID\' has been approved.', '2025-11-16 03:10:33', 1),
(22, 7, 'Your lost item \'Thumbler\' has been rejected.', '2025-11-16 03:30:14', 0);

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `type` varchar(50) NOT NULL,
  `user_email` varchar(255) NOT NULL,
  `status` enum('Pending','Read','Completed') DEFAULT 'Pending',
  `reference_id` int(11) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `profile_image` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `role` varchar(50) NOT NULL DEFAULT 'user',
  `date_created` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password`, `profile_image`, `created_at`, `role`, `date_created`) VALUES
(1, 'Cres Tuayon', 'cres@gmail.com', '$2y$10$50.kSyEvcIDTcKCgLnaf1.7RMZnIucuhDfObonG/mzazaIHRsdv5a', 'uploads/profile_pics/1762526503_Messenger_creation_6fd7cbae-bd14-44d4-9b9b-6bfe70dbd798.jpeg', '2025-11-07 14:26:45', 'user', '2025-11-07 14:37:14'),
(2, 'Crestian Tuayon', 'crestian@gmail.com', '$2y$10$7DtDWL59i.Vr3m3oUL2XZuZSd/KnRzXPvrc9HCLfxYX69dzDo2ZWa', 'uploads/profile_pics/1763175160_Messenger_creation_6fd7cbae-bd14-44d4-9b9b-6bfe70dbd798.jpeg', '2025-11-07 14:34:17', 'admin', '2025-11-07 14:37:14'),
(3, 'AZ Cayetano', 'ct@gmail.com', '$2y$10$Vip..0/uPHeO3WtRywQwCeKzDbSUcjsREXoA2cpu0kWQ4ahveqmoC', NULL, '2025-11-15 03:03:29', 'user', '2025-11-15 03:03:29'),
(4, 'Cresttuayon', 'cresttuayon@gmail.com', '$2y$10$WixEdJGZk1fnINsj1VoZLeA3hSeQUc1Xzr20W/Q91GXQT2Hldzfh6', NULL, '2025-11-15 06:50:52', 'user', '2025-11-15 06:50:52');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `claims`
--
ALTER TABLE `claims`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `claim_requests`
--
ALTER TABLE `claim_requests`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `found_items`
--
ALTER TABLE `found_items`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `item_claims`
--
ALTER TABLE `item_claims`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `lost_items`
--
ALTER TABLE `lost_items`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `messages`
--
ALTER TABLE `messages`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`);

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
-- AUTO_INCREMENT for table `claims`
--
ALTER TABLE `claims`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `claim_requests`
--
ALTER TABLE `claim_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `found_items`
--
ALTER TABLE `found_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `item_claims`
--
ALTER TABLE `item_claims`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `lost_items`
--
ALTER TABLE `lost_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `messages`
--
ALTER TABLE `messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
