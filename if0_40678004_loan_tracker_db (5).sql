-- phpMyAdmin SQL Dump
-- version 4.9.0.1
-- https://www.phpmyadmin.net/
--
-- Host: sql200.infinityfree.com
-- Generation Time: Dec 15, 2025 at 10:34 AM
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
-- Table structure for table `audit_log`
--

CREATE TABLE `audit_log` (
  `id` int(11) UNSIGNED NOT NULL,
  `user_id` int(11) UNSIGNED DEFAULT NULL,
  `action` varchar(100) NOT NULL COMMENT 'Action performed',
  `entity_type` varchar(50) DEFAULT NULL COMMENT 'loan, payment, user, etc.',
  `entity_id` int(11) UNSIGNED DEFAULT NULL,
  `old_values` text DEFAULT NULL COMMENT 'JSON of old values',
  `new_values` text DEFAULT NULL COMMENT 'JSON of new values',
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Audit trail for security and compliance';

-- --------------------------------------------------------

--
-- Table structure for table `email_verifications`
--

CREATE TABLE `email_verifications` (
  `id` int(11) NOT NULL,
  `email` varchar(255) NOT NULL,
  `verification_code` varchar(6) NOT NULL,
  `is_verified` tinyint(1) DEFAULT 0,
  `expires_at` datetime NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `loans`
--

CREATE TABLE `loans` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `loan_type_id` int(11) NOT NULL,
  `loan_amount` decimal(15,2) NOT NULL
) ;

--
-- Dumping data for table `loans`
--

INSERT INTO `loans` (`id`, `user_id`, `loan_type_id`, `loan_amount`, `tenor`, `due_date`, `status`, `applied_at`) VALUES
(1, 2, 1, '1500.00', 12, '2026-02-14', 'Approved', '2025-12-14 13:25:29'),
(2, 3, 1, '1000.00', 12, '2026-01-14', 'Declined', '2025-12-14 13:52:16'),
(3, 2, 2, '1700.00', 12, '2026-02-15', 'Approved', '2025-12-15 15:12:11');

-- --------------------------------------------------------

--
-- Table structure for table `loan_types`
--

CREATE TABLE `loan_types` (
  `id` int(11) NOT NULL,
  `type_name` varchar(100) NOT NULL,
  `interest_rate` decimal(5,2) NOT NULL
) ;

--
-- Dumping data for table `loan_types`
--

INSERT INTO `loan_types` (`id`, `type_name`, `interest_rate`, `penalty_rate`, `min_amount`, `max_amount`, `min_tenor`, `max_tenor`, `description`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Auto Loan', '6.00', '0.05', '1000.00', '1000000.00', 1, 360, 'Loan for purchasing new or used vehicles with competitive rates', 1, '2025-12-14 13:19:33', '2025-12-15 12:45:02'),
(2, 'Mortgage', '8.00', '0.05', '1000.00', '1000000.00', 1, 360, 'Home mortgage loan for property purchase or refinancing', 1, '2025-12-14 13:19:33', '2025-12-15 12:45:02'),
(3, 'Personal Loan', '10.00', '0.05', '1000.00', '1000000.00', 1, 360, 'General purpose personal loan with flexible terms', 1, '2025-12-14 13:19:33', '2025-12-15 12:45:02');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `message` text NOT NULL,
  `type` varchar(50) NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `message`, `type`, `is_read`, `created_at`) VALUES
(1, 2, 'Your loan application #1 for ₱1,500.00 (Auto Loan) has been submitted successfully and is pending approval.', 'approval', 1, '2025-12-14 13:25:29'),
(2, 2, 'Great news! Your loan application #1 for ₱1,500.00 (Auto Loan) has been APPROVED! You can now start making payments.', 'approval', 1, '2025-12-14 13:27:27'),
(3, 3, 'Your loan application #2 for ₱1,000.00 (Auto Loan) has been submitted successfully and is pending approval.', 'approval', 1, '2025-12-14 13:52:16'),
(4, 3, 'Your loan application #2 for ₱1,000.00 (Auto Loan) has been declined. Please contact support for more information.', 'approval', 1, '2025-12-14 13:52:59'),
(5, 2, 'Your loan application #3 for ₱1,700.00 (Mortgage) has been submitted successfully and is pending approval.', 'approval', 1, '2025-12-15 15:12:11'),
(6, 2, 'Great news! Your loan application #3 for ₱1,700.00 (Mortgage) has been APPROVED! You can now start making payments.', 'approval', 1, '2025-12-15 15:17:17');

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `id` int(11) NOT NULL,
  `loan_id` int(11) NOT NULL,
  `amount` decimal(15,2) NOT NULL
) ;

--
-- Dumping data for table `payments`
--

INSERT INTO `payments` (`id`, `loan_id`, `amount`, `payment_mode`, `payment_month`, `paid_at`) VALUES
(1, 1, '590.00', 'GCash', 'January 2026', '2025-12-14 13:39:32'),
(2, 3, '1836.00', 'GCash', 'January 2026', '2025-12-15 15:17:47');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `firstname` varchar(100) NOT NULL,
  `lastname` varchar(100) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('borrower','admin') NOT NULL DEFAULT 'borrower',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `email_verified` tinyint(1) NOT NULL DEFAULT 0,
  `phone` varchar(20) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `last_login` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `firstname`, `lastname`, `email`, `password`, `role`, `is_active`, `email_verified`, `phone`, `address`, `created_at`, `updated_at`, `last_login`) VALUES
(1, 'Admin', 'User', 'admin@loanshark.com', 'admin123', 'admin', 1, 0, NULL, NULL, '2025-12-14 13:19:33', '2025-12-15 14:52:21', NULL),
(2, 'Qais', 'Hamid', 'qaiserth2005@gmail.com', '12345678', 'borrower', 1, 0, NULL, NULL, '2025-12-14 13:24:45', '2025-12-15 14:52:21', NULL),
(3, 'mark lester', 'cordovilla', 'leaorafael772@gmail.com', 'cordovilla316', 'borrower', 1, 0, NULL, NULL, '2025-12-14 13:50:52', '2025-12-15 12:45:02', NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `audit_log`
--
ALTER TABLE `audit_log`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_action` (`action`),
  ADD KEY `idx_entity` (`entity_type`,`entity_id`),
  ADD KEY `idx_created_at` (`created_at`);

--
-- Indexes for table `email_verifications`
--
ALTER TABLE `email_verifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_email` (`email`),
  ADD KEY `idx_verification_code` (`verification_code`),
  ADD KEY `idx_expires_at` (`expires_at`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_is_read` (`is_read`),
  ADD KEY `idx_created_at` (`created_at`);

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
-- AUTO_INCREMENT for table `audit_log`
--
ALTER TABLE `audit_log`
  MODIFY `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `email_verifications`
--
ALTER TABLE `email_verifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `loans`
--
ALTER TABLE `loans`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `loan_types`
--
ALTER TABLE `loan_types`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
