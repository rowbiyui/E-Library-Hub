-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Sep 28, 2025 at 07:41 PM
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
-- Database: `elibrary`
--

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text NOT NULL,
  `icon` varchar(50) NOT NULL DEFAULT 'book',
  `color` varchar(10) NOT NULL DEFAULT 'primary',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `name`, `description`, `icon`, `color`, `created_at`, `updated_at`) VALUES
(1, 'Fiction', 'Novels, short stories, and other fictional works', 'book', 'primary', '2025-09-06 15:41:40', '2025-09-06 15:41:40'),
(2, 'Science', 'Books about various scientific disciplines', 'flask', 'success', '2025-09-06 15:41:40', '2025-09-06 15:41:40'),
(3, 'Mathematics', 'Books on mathematics and related topics', 'calculator', 'danger', '2025-09-06 15:41:40', '2025-09-06 15:41:40'),
(4, 'History', 'Historical accounts and analysis', 'landmark', 'warning', '2025-09-06 15:41:40', '2025-09-06 15:41:40'),
(5, 'Technology', 'Books about technology and computing', 'laptop-code', 'info', '2025-09-06 15:41:40', '2025-09-06 15:41:40'),
(6, 'Art & Design', 'Books about art, design, and creativity', 'palette', 'secondary', '2025-09-06 15:41:40', '2025-09-06 15:41:40'),
(7, 'Biography', 'Biographical accounts of notable people', 'user', 'dark', '2025-09-06 15:41:40', '2025-09-06 15:41:40'),
(8, 'Business', 'Business, management, and entrepreneurship', 'chart-line', 'primary', '2025-09-06 15:41:40', '2025-09-06 15:41:40'),
(9, 'Philosophy', 'Philosophical works and theories', 'brain', 'success', '2025-09-06 15:41:40', '2025-09-06 15:41:40'),
(10, 'Psychology', 'Books about human behavior and mind', 'brain', 'success', '2025-09-06 15:41:40', '2025-09-06 15:41:40'),
(11, 'Health', 'Health, wellness, and medical topics', 'heart', 'warning', '2025-09-06 15:41:40', '2025-09-06 15:41:40'),
(12, 'Travel', 'Travel guides and accounts', 'passport', 'info', '2025-09-06 15:41:40', '2025-09-06 15:41:40'),
(13, 'Computer science', '', 'book', 'primary', '2025-09-13 11:56:55', '2025-09-13 11:56:55'),
(14, 'politics', 'politics', 'book', 'primary', '2025-09-15 14:35:55', '2025-09-15 14:35:55');

-- --------------------------------------------------------

--
-- Table structure for table `resources`
--

CREATE TABLE `resources` (
  `id` int(11) NOT NULL,
  `title` varchar(150) NOT NULL,
  `cover_image` varchar(500) DEFAULT NULL,
  `description` text NOT NULL,
  `category` varchar(100) NOT NULL,
  `view_count` int(11) NOT NULL DEFAULT 0,
  `file_type` varchar(10) NOT NULL DEFAULT '''pdf''',
  `file_url` varchar(255) NOT NULL,
  `file_name` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `uploaded_by` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `resources`
--

INSERT INTO `resources` (`id`, `title`, `cover_image`, `description`, `category`, `view_count`, `file_type`, `file_url`, `file_name`, `created_at`, `uploaded_by`) VALUES
(8, 'mein kampf', 'https://th.bing.com/th/id/OIF.Mlr08JJqRhMslyq5ZR8WQw?w=115&h=180&c=7&r=0&o=7&dpr=1.3&pid=1.7&rm=3', 'good book', 'politics', 2, 'pdf', 'uploads/68d96fb98d1c7_Adaptive_layouts.pdf', 'Adaptive layouts.pdf', '2025-09-28 17:26:17', NULL),
(9, 'Vlan And InterVlan', 'https://th.bing.com/th/id/OIP.eHaAWZS4r5-bYfQe-US3mgHaEY?w=299&h=180&c=7&r=0&o=5&dpr=1.3&pid=1.7', 'virtual local area network', 'Computer science', 1, 'pdf', 'uploads/68d9707b07ad4_Lessons_4_-_VLAN_and_Inter-VLAN_Communication.pdf', 'Lessons 4 - VLAN and Inter-VLAN Communication.pdf', '2025-09-28 17:29:31', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `resources_views`
--

CREATE TABLE `resources_views` (
  `id` int(11) NOT NULL,
  `resource_id` int(11) NOT NULL,
  `viewed_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `resources_views`
--

INSERT INTO `resources_views` (`id`, `resource_id`, `viewed_at`) VALUES
(1, 7, '2025-09-13 18:09:29'),
(2, 7, '2025-09-15 14:55:47'),
(3, 7, '2025-09-15 15:17:04'),
(4, 7, '2025-09-22 14:32:24'),
(5, 7, '2025-09-22 14:32:54'),
(6, 7, '2025-09-22 14:33:42'),
(7, 7, '2025-09-24 02:26:32'),
(8, 8, '2025-09-28 17:30:02'),
(9, 9, '2025-09-28 17:30:34'),
(10, 8, '2025-09-28 17:38:18');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `first_name` varchar(100) NOT NULL,
  `last_name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `account_type` enum('student','admin') NOT NULL DEFAULT 'student',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `first_name`, `last_name`, `email`, `password`, `account_type`, `created_at`) VALUES
(1, 'john', 'macasiray', 'zedmacasiray@gmail.com', '$2y$10$XC4vGr8NO0oGMXTsteXm0OUzLDxMbbSGaMUbOvdeTFu53S.DuQh3W', 'student', '2025-09-05 05:18:45'),
(2, 'JOHN', 'GALLEBO', 'zed@gmail.com', '$2y$10$qiM3QEVfnciBC7KusdAY6OfyziihhM3BOfRzQrNvUtfKZFnHCSLDS', 'admin', '2025-09-08 00:23:00');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `resources`
--
ALTER TABLE `resources`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `resources_views`
--
ALTER TABLE `resources_views`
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
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `resources`
--
ALTER TABLE `resources`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `resources_views`
--
ALTER TABLE `resources_views`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
