-- phpMyAdmin SQL Dump
-- version 4.9.0.1
-- https://www.phpmyadmin.net/
--
-- Host: sql200.infinityfree.com
-- Generation Time: Dec 15, 2025 at 11:01 AM
-- Server version: 11.4.7-MariaDB
-- PHP Version: 7.2.22

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `if0_40678004_loan_tracker_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `email_verifications`
--

CREATE TABLE `email_verifications` (
  `id` int(11) NOT NULL,
  `email` varchar(150) NOT NULL,
  `verification_code` varchar(6) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `expires_at` datetime NOT NULL,
  `is_verified` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `email_verifications`
--

INSERT INTO `email_verifications` (`id`, `email`, `verification_code`, `created_at`, `expires_at`, `is_verified`) VALUES
(5, 'ortegakurt5969@gmail.com', '322593', '2025-12-14 05:04:12', '2025-12-14 06:19:12', 0),
(6, 'fastestflash1995@gmail.com', '322129', '2025-12-14 05:05:01', '2025-12-14 06:20:01', 0);

-- --------------------------------------------------------

--
-- Table structure for table `loans`
--

CREATE TABLE `loans` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `loan_type_id` int(11) NOT NULL,
  `loan_amount` decimal(15,2) NOT NULL,
  `tenor` int(11) NOT NULL COMMENT 'Loan term in months',
  `due_date` date NOT NULL COMMENT 'Next payment due date',
  `status` enum('Pending','Approved','Declined') DEFAULT 'Pending',
  `applied_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `loans_backup`
--

CREATE TABLE `loans_backup` (
  `id` int(11) NOT NULL DEFAULT 0,
  `user_id` int(11) NOT NULL,
  `loan_type` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `loan_amount` decimal(15,2) NOT NULL,
  `interest_rate` decimal(5,2) NOT NULL,
  `tenor` int(11) NOT NULL COMMENT 'Loan term in months',
  `total_payable` decimal(15,2) NOT NULL,
  `monthly_payment` decimal(15,2) NOT NULL,
  `remaining_balance` decimal(15,2) NOT NULL,
  `penalty_rate` decimal(5,4) DEFAULT 0.0200 COMMENT 'Late payment penalty rate (2%)',
  `due_date` date NOT NULL COMMENT 'Next payment due date',
  `status` enum('Pending','Approved','Declined') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'Pending',
  `applied_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `loans_backup`
--

INSERT INTO `loans_backup` (`id`, `user_id`, `loan_type`, `loan_amount`, `interest_rate`, `tenor`, `total_payable`, `monthly_payment`, `remaining_balance`, `penalty_rate`, `due_date`, `status`, `applied_at`) VALUES
(1, 2, 'Personal', '50000.00', '10.00', 12, '55000.00', '4583.33', '55000.00', '0.0200', '2025-12-23', 'Approved', '2025-11-23 07:01:21'),
(2, 2, 'Auto', '200000.00', '8.00', 24, '232000.00', '9666.67', '232000.00', '0.0200', '2025-12-23', 'Approved', '2025-11-23 07:01:21'),
(3, 3, 'Personal', '30000.00', '10.00', 6, '31500.00', '5250.00', '26250.00', '0.0200', '2025-11-28', 'Approved', '2025-11-23 07:01:21'),
(4, 3, 'Mortgage', '500000.00', '6.00', 60, '650000.00', '10833.33', '650000.00', '0.0200', '2025-12-23', 'Approved', '2025-11-23 07:01:21'),
(5, 4, 'Auto', '150000.00', '8.00', 18, '168000.00', '9333.33', '168000.00', '0.0200', '2025-11-21', 'Approved', '2025-11-23 07:01:21'),
(6, 4, 'Personal', '25000.00', '10.00', 12, '27500.00', '2291.67', '27500.00', '0.0200', '2025-12-23', 'Declined', '2025-11-23 07:01:21');

-- --------------------------------------------------------

--
-- Table structure for table `loans_new`
--

CREATE TABLE `loans_new` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `loan_type_id` int(11) NOT NULL,
  `loan_amount` decimal(15,2) NOT NULL,
  `tenor` int(11) NOT NULL,
  `due_date` date NOT NULL,
  `status` enum('Pending','Approved','Declined') DEFAULT 'Pending',
  `applied_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `loan_types`
--

CREATE TABLE `loan_types` (
  `id` int(11) NOT NULL,
  `type_name` varchar(50) NOT NULL,
  `interest_rate` decimal(5,2) NOT NULL,
  `penalty_rate` decimal(5,2) DEFAULT 0.05,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `loan_types`
--

INSERT INTO `loan_types` (`id`, `type_name`, `interest_rate`, `penalty_rate`, `description`, `created_at`) VALUES
(1, 'Personal', '10.00', '0.05', 'Personal loans for general purposes with flexible terms', '2025-12-13 08:20:19'),
(2, 'Auto', '8.00', '0.05', 'Vehicle financing with competitive rates', '2025-12-13 08:20:19'),
(3, 'Mortgage', '6.00', '0.03', 'Home loans with lower interest rates and longer terms', '2025-12-13 08:20:19');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `message` text NOT NULL,
  `type` enum('approval','payment','reminder','default') DEFAULT 'default',
  `is_read` tinyint(1) DEFAULT 0 COMMENT '0 = unread, 1 = read',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `id` int(11) NOT NULL,
  `loan_id` int(11) NOT NULL,
  `amount` decimal(15,2) NOT NULL,
  `payment_mode` varchar(50) NOT NULL COMMENT 'GCash, Bank, PayMaya, Cash, etc.',
  `payment_month` varchar(50) DEFAULT NULL COMMENT 'Month this payment is for',
  `proof_of_payment` varchar(255) DEFAULT NULL COMMENT 'Filename of uploaded receipt',
  `paid_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `firstname` varchar(100) NOT NULL,
  `lastname` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `email_verified` tinyint(1) DEFAULT 0,
  `verification_code` varchar(10) DEFAULT NULL,
  `code_expires_at` datetime DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','borrower') DEFAULT 'borrower',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `firstname`, `lastname`, `email`, `email_verified`, `verification_code`, `code_expires_at`, `password`, `role`, `created_at`) VALUES
(1, 'Admin', 'User', 'admin@loanshark.com', 0, NULL, NULL, 'admin123', 'admin', '2025-11-23 07:01:21'),
(10, 'Qais', 'Hamid', 'qaiserth2005@gmail.com', 0, NULL, NULL, '1234', 'borrower', '2025-12-15 15:55:44'),
(11, 'Qai', 'Ser', 'qaisr919@gmail.com', 0, NULL, NULL, 'qwerty', 'borrower', '2025-12-15 15:57:53');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `email_verifications`
--
ALTER TABLE `email_verifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_email` (`email`),
  ADD KEY `idx_code` (`verification_code`);

--
-- Indexes for table `loans`
--
ALTER TABLE `loans`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_due_date` (`due_date`),
  ADD KEY `fk_loan_type` (`loan_type_id`);

--
-- Indexes for table `loans_new`
--
ALTER TABLE `loans_new`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_loan_type_id` (`loan_type_id`),
  ADD KEY `idx_status` (`status`);

--
-- Indexes for table `loan_types`
--
ALTER TABLE `loan_types`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `type_name` (`type_name`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_read` (`user_id`,`is_read`),
  ADD KEY `idx_created` (`created_at`),
  ADD KEY `idx_type` (`type`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_loan_id` (`loan_id`),
  ADD KEY `idx_paid_at` (`paid_at`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_email` (`email`),
  ADD KEY `idx_role` (`role`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `email_verifications`
--
ALTER TABLE `email_verifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `loans`
--
ALTER TABLE `loans`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `loans_new`
--
ALTER TABLE `loans_new`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `loan_types`
--
ALTER TABLE `loan_types`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `loans`
--
ALTER TABLE `loans`
  ADD CONSTRAINT `fk_loan_type` FOREIGN KEY (`loan_type_id`) REFERENCES `loan_types` (`id`),
  ADD CONSTRAINT `loans_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `loans_new`
--
ALTER TABLE `loans_new`
  ADD CONSTRAINT `loans_new_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `loans_new_ibfk_2` FOREIGN KEY (`loan_type_id`) REFERENCES `loan_types` (`id`);

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`loan_id`) REFERENCES `loans` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
