-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Mar 05, 2026 at 06:44 PM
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
-- Database: `barangay_hris`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin_tasks`
--

CREATE TABLE `admin_tasks` (
  `id` int(11) NOT NULL,
  `task_title` varchar(200) NOT NULL,
  `priority` enum('high','medium','low') DEFAULT 'medium',
  `status` enum('pending','completed') DEFAULT 'pending',
  `created_by` int(11) DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL,
  `completed_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `allowance`
--

CREATE TABLE `allowance` (
  `id` int(11) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `period_start` date NOT NULL,
  `period_end` date NOT NULL,
  `days_present` int(11) DEFAULT 0,
  `days_absent` int(11) DEFAULT 0,
  `gross_amount` decimal(10,2) DEFAULT 0.00,
  `net_amount` decimal(10,2) DEFAULT 0.00,
  `status` enum('draft','final','paid') DEFAULT 'draft',
  `computed_by` int(11) DEFAULT NULL,
  `computed_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `allowance`
--

INSERT INTO `allowance` (`id`, `employee_id`, `period_start`, `period_end`, `days_present`, `days_absent`, `gross_amount`, `net_amount`, `status`, `computed_by`, `computed_at`) VALUES
(41, 2, '2026-03-01', '2026-03-15', 9, 1, 6500.00, 5850.00, 'final', 1, '2026-03-05 17:37:22'),
(42, 3, '2026-03-01', '2026-03-15', 10, 0, 7000.00, 7000.00, 'final', 1, '2026-03-05 17:37:22'),
(43, 4, '2026-03-01', '2026-03-15', 10, 0, 7000.00, 7000.00, 'final', 1, '2026-03-05 17:37:22'),
(44, 5, '2026-03-01', '2026-03-15', 10, 0, 6000.00, 6000.00, 'final', 1, '2026-03-05 17:37:22'),
(45, 6, '2026-03-01', '2026-03-15', 10, 0, 6000.00, 6000.00, 'final', 1, '2026-03-05 17:37:22'),
(46, 7, '2026-03-01', '2026-03-15', 10, 0, 6000.00, 6000.00, 'final', 1, '2026-03-05 17:37:22'),
(47, 9, '2026-03-01', '2026-03-15', 10, 0, 9000.00, 9000.00, 'final', 1, '2026-03-05 17:37:22'),
(48, 2, '2026-03-16', '2026-03-31', 12, 0, 7800.00, 7800.00, 'final', 1, '2026-03-05 17:37:33'),
(49, 3, '2026-03-16', '2026-03-31', 11, 1, 8400.00, 7700.00, 'final', 1, '2026-03-05 17:37:33'),
(50, 4, '2026-03-16', '2026-03-31', 12, 0, 8400.00, 8400.00, 'final', 1, '2026-03-05 17:37:33'),
(51, 5, '2026-03-16', '2026-03-31', 12, 0, 7200.00, 7200.00, 'final', 1, '2026-03-05 17:37:33'),
(52, 6, '2026-03-16', '2026-03-31', 12, 0, 7200.00, 7200.00, 'final', 1, '2026-03-05 17:37:33'),
(53, 7, '2026-03-16', '2026-03-31', 12, 0, 7200.00, 7200.00, 'final', 1, '2026-03-05 17:37:33'),
(54, 9, '2026-03-16', '2026-03-31', 11, 1, 10800.00, 9900.00, 'final', 1, '2026-03-05 17:37:33');

-- --------------------------------------------------------

--
-- Table structure for table `attendance`
--

CREATE TABLE `attendance` (
  `id` int(11) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `attendance_date` date NOT NULL,
  `time_in` time DEFAULT NULL,
  `time_out` time DEFAULT NULL,
  `status` enum('present','late','absent','holiday') DEFAULT 'present',
  `late_minutes` int(11) DEFAULT 0,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `attendance`
--

INSERT INTO `attendance` (`id`, `employee_id`, `attendance_date`, `time_in`, `time_out`, `status`, `late_minutes`, `notes`, `created_at`) VALUES
(196, 9, '2026-03-02', '08:00:00', '17:30:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(197, 9, '2026-03-03', '07:55:00', '17:45:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(198, 9, '2026-03-04', '08:00:00', '17:30:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(199, 9, '2026-03-05', '08:00:00', '17:15:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(200, 9, '2026-03-06', '08:00:00', '17:30:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(201, 9, '2026-03-09', '08:00:00', '17:30:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(202, 9, '2026-03-10', '08:00:00', '17:45:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(203, 9, '2026-03-11', '08:00:00', '17:30:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(204, 9, '2026-03-12', '08:00:00', '17:15:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(205, 9, '2026-03-13', '08:00:00', '17:30:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(206, 9, '2026-03-16', '08:00:00', '17:30:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(207, 9, '2026-03-17', '08:00:00', '17:45:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(208, 9, '2026-03-18', '08:00:00', '17:30:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(209, 9, '2026-03-19', '08:00:00', '17:15:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(210, 9, '2026-03-20', '08:00:00', '17:30:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(211, 9, '2026-03-23', '08:00:00', '17:30:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(212, 9, '2026-03-24', '08:00:00', '17:45:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(213, 9, '2026-03-25', '08:00:00', '17:30:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(214, 9, '2026-03-26', '08:00:00', '17:15:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(215, 9, '2026-03-27', '08:00:00', '17:30:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(216, 9, '2026-03-30', NULL, NULL, 'absent', 0, NULL, '2026-03-05 17:37:11'),
(217, 9, '2026-03-31', '08:00:00', '17:30:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(218, 2, '2026-03-02', '08:00:00', '17:30:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(219, 2, '2026-03-03', '08:00:00', '17:30:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(220, 2, '2026-03-04', '08:00:00', '17:45:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(221, 2, '2026-03-05', '08:00:00', '17:30:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(222, 2, '2026-03-06', '08:00:00', '17:15:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(223, 2, '2026-03-09', '08:00:00', '17:30:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(224, 2, '2026-03-10', '08:00:00', '17:30:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(225, 2, '2026-03-11', NULL, NULL, 'absent', 0, NULL, '2026-03-05 17:37:11'),
(226, 2, '2026-03-12', '08:00:00', '17:30:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(227, 2, '2026-03-13', '08:00:00', '17:15:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(228, 2, '2026-03-16', '08:00:00', '17:30:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(229, 2, '2026-03-17', '08:00:00', '17:30:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(230, 2, '2026-03-18', '08:00:00', '17:45:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(231, 2, '2026-03-19', '08:00:00', '17:30:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(232, 2, '2026-03-20', '08:00:00', '17:15:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(233, 2, '2026-03-23', '08:00:00', '17:30:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(234, 2, '2026-03-24', '08:00:00', '17:30:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(235, 2, '2026-03-25', '08:00:00', '17:45:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(236, 2, '2026-03-26', '08:00:00', '17:30:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(237, 2, '2026-03-27', '08:00:00', '17:15:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(238, 2, '2026-03-30', '08:00:00', '17:30:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(239, 2, '2026-03-31', '08:00:00', '17:45:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(240, 3, '2026-03-02', '08:00:00', '17:15:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(241, 3, '2026-03-03', '08:00:00', '17:30:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(242, 3, '2026-03-04', '08:00:00', '17:30:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(243, 3, '2026-03-05', '08:00:00', '17:45:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(244, 3, '2026-03-06', '08:00:00', '17:30:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(245, 3, '2026-03-09', '08:00:00', '17:15:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(246, 3, '2026-03-10', '08:00:00', '17:30:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(247, 3, '2026-03-11', '08:00:00', '17:30:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(248, 3, '2026-03-12', '08:00:00', '17:45:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(249, 3, '2026-03-13', '08:00:00', '17:30:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(250, 3, '2026-03-16', '08:00:00', '17:30:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(251, 3, '2026-03-17', '08:00:00', '17:30:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(252, 3, '2026-03-18', NULL, NULL, 'absent', 0, NULL, '2026-03-05 17:37:11'),
(253, 3, '2026-03-19', '08:00:00', '17:45:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(254, 3, '2026-03-20', '08:00:00', '17:30:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(255, 3, '2026-03-23', '08:00:00', '17:15:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(256, 3, '2026-03-24', '08:00:00', '17:30:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(257, 3, '2026-03-25', '08:00:00', '17:30:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(258, 3, '2026-03-26', '08:00:00', '17:45:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(259, 3, '2026-03-27', '08:00:00', '17:30:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(260, 3, '2026-03-30', '08:00:00', '17:30:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(261, 3, '2026-03-31', '08:00:00', '17:30:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(262, 4, '2026-03-02', '08:00:00', '17:30:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(263, 4, '2026-03-03', '08:00:00', '17:15:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(264, 4, '2026-03-04', '08:00:00', '17:30:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(265, 4, '2026-03-05', '08:00:00', '17:30:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(266, 4, '2026-03-06', '08:00:00', '17:45:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(267, 4, '2026-03-09', '08:00:00', '17:30:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(268, 4, '2026-03-10', '08:00:00', '17:15:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(269, 4, '2026-03-11', '08:00:00', '17:30:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(270, 4, '2026-03-12', '08:00:00', '17:30:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(271, 4, '2026-03-13', '08:00:00', '17:45:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(272, 4, '2026-03-16', '08:00:00', '17:30:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(273, 4, '2026-03-17', '08:00:00', '17:30:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(274, 4, '2026-03-18', '08:00:00', '17:15:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(275, 4, '2026-03-19', '08:00:00', '17:30:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(276, 4, '2026-03-20', '08:00:00', '17:30:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(277, 4, '2026-03-23', '08:00:00', '17:10:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(278, 4, '2026-03-24', '08:00:00', '17:30:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(279, 4, '2026-03-25', '08:00:00', '17:15:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(280, 4, '2026-03-26', '08:00:00', '17:30:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(281, 4, '2026-03-27', '08:00:00', '17:30:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(282, 4, '2026-03-30', '08:00:00', '17:45:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(283, 4, '2026-03-31', '08:00:00', '17:30:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(284, 5, '2026-03-02', '22:00:00', '06:00:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(285, 5, '2026-03-03', '22:00:00', '06:15:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(286, 5, '2026-03-04', '22:00:00', '06:00:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(287, 5, '2026-03-05', '22:00:00', '06:00:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(288, 5, '2026-03-06', '22:00:00', '06:30:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(289, 5, '2026-03-09', '22:00:00', '06:00:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(290, 5, '2026-03-10', '22:00:00', '06:15:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(291, 5, '2026-03-11', '22:00:00', '06:00:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(292, 5, '2026-03-12', '22:00:00', '06:00:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(293, 5, '2026-03-13', '22:00:00', '06:30:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(294, 5, '2026-03-16', '22:00:00', '06:00:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(295, 5, '2026-03-17', '22:00:00', '06:00:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(296, 5, '2026-03-18', '22:00:00', '06:15:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(297, 5, '2026-03-19', '22:00:00', '06:00:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(298, 5, '2026-03-20', '22:00:00', '06:00:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(299, 5, '2026-03-23', '22:00:00', '06:30:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(300, 5, '2026-03-24', '22:00:00', '06:00:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(301, 5, '2026-03-25', '22:00:00', '06:15:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(302, 5, '2026-03-26', '22:00:00', '06:00:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(303, 5, '2026-03-27', '22:00:00', '06:00:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(304, 5, '2026-03-30', '22:00:00', '06:30:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(305, 5, '2026-03-31', '22:00:00', '06:00:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(306, 6, '2026-03-02', '22:00:00', '06:00:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(307, 6, '2026-03-03', '22:00:00', '06:00:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(308, 6, '2026-03-04', '22:00:00', '06:15:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(309, 6, '2026-03-05', '22:00:00', '06:00:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(310, 6, '2026-03-06', '22:00:00', '06:00:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(311, 6, '2026-03-09', '22:00:00', '06:00:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(312, 6, '2026-03-10', '22:00:00', '06:00:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(313, 6, '2026-03-11', '22:00:00', '06:15:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(314, 6, '2026-03-12', '22:00:00', '06:00:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(315, 6, '2026-03-13', '22:00:00', '06:00:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(316, 6, '2026-03-16', '22:00:00', '06:15:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(317, 6, '2026-03-17', '22:00:00', '06:00:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(318, 6, '2026-03-18', '22:00:00', '06:00:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(319, 6, '2026-03-19', '22:00:00', '06:15:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(320, 6, '2026-03-20', '22:00:00', '06:00:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(321, 6, '2026-03-23', '22:00:00', '06:00:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(322, 6, '2026-03-24', '22:00:00', '06:00:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(323, 6, '2026-03-25', '22:00:00', '06:00:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(324, 6, '2026-03-26', '22:00:00', '06:15:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(325, 6, '2026-03-27', '22:00:00', '06:00:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(326, 6, '2026-03-30', '22:00:00', '06:15:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(327, 6, '2026-03-31', '22:00:00', '06:15:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(328, 7, '2026-03-02', '08:00:00', '17:30:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(329, 7, '2026-03-03', '08:00:00', '17:45:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(330, 7, '2026-03-04', '08:00:00', '17:30:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(331, 7, '2026-03-05', '08:00:00', '17:15:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(332, 7, '2026-03-06', '08:00:00', '17:30:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(333, 7, '2026-03-09', '08:00:00', '17:30:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(334, 7, '2026-03-10', '08:00:00', '17:45:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(335, 7, '2026-03-11', '08:00:00', '17:30:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(336, 7, '2026-03-12', '08:00:00', '17:15:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(337, 7, '2026-03-13', '08:00:00', '17:30:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(338, 7, '2026-03-16', '08:00:00', '17:30:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(339, 7, '2026-03-17', '08:00:00', '17:30:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(340, 7, '2026-03-18', '08:00:00', '17:45:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(341, 7, '2026-03-19', '08:00:00', '17:30:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(342, 7, '2026-03-20', '08:00:00', '17:15:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(343, 7, '2026-03-23', '08:00:00', '17:30:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(344, 7, '2026-03-24', '08:00:00', '17:30:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(345, 7, '2026-03-25', '08:00:00', '17:45:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(346, 7, '2026-03-26', '08:00:00', '17:30:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(347, 7, '2026-03-27', '08:00:00', '17:15:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(348, 7, '2026-03-30', '08:00:00', '17:45:00', 'present', 0, NULL, '2026-03-05 17:37:11'),
(349, 7, '2026-03-31', '08:00:00', '17:30:00', 'present', 0, NULL, '2026-03-05 17:37:11');

-- --------------------------------------------------------

--
-- Table structure for table `audit_log`
--

CREATE TABLE `audit_log` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(50) DEFAULT NULL,
  `details` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `audit_log`
--

INSERT INTO `audit_log` (`id`, `user_id`, `action`, `details`, `ip_address`, `created_at`) VALUES
(1, 1, 'Login', 'User logged in successfully', '::1', '2026-03-02 14:44:14'),
(2, 1, 'Create', 'Added new task: asd', '::1', '2026-03-02 14:44:30'),
(3, 1, 'Logout', 'User logged out', '::1', '2026-03-02 14:45:44'),
(4, 1, 'Login', 'User logged in successfully', '::1', '2026-03-02 14:53:56'),
(5, 1, 'Logout', 'User logged out', '::1', '2026-03-02 14:54:22'),
(6, 1, 'Login', 'User logged in successfully', '::1', '2026-03-02 15:09:26'),
(7, 1, 'Compute', 'Computed allowance for period 2026-03-01 to 2026-03-15', '::1', '2026-03-02 15:10:27'),
(8, 1, 'Delete', 'Deactivated employee ID: 1', '::1', '2026-03-02 15:10:58'),
(9, 1, 'Login', 'User logged in successfully', '::1', '2026-03-03 07:10:22'),
(10, 1, 'Compute', 'Computed allowance for period 2026-03-01 to 2026-03-15', '::1', '2026-03-03 07:27:47'),
(11, 1, 'Assign', 'Assigned task to employee ID: 5', '::1', '2026-03-03 07:31:24'),
(12, 1, 'Complete', 'Completed task ID: 1', '::1', '2026-03-03 07:31:27'),
(13, 1, 'Delete', 'Deleted task ID: 1', '::1', '2026-03-03 07:59:03'),
(14, 1, 'Create', 'Added new task: gaga', '::1', '2026-03-03 07:59:20'),
(15, 1, 'Delete', 'Deleted task ID: 2', '::1', '2026-03-03 07:59:58'),
(16, 1, 'Create', 'Added new task: kumain nang tama', '::1', '2026-03-03 08:13:20'),
(17, 1, 'Delete', 'Deleted task ID: 3', '::1', '2026-03-03 08:15:28'),
(18, 1, 'Create', 'Added new task: hghg', '::1', '2026-03-03 08:15:34'),
(19, 1, 'Create', 'Added new task: hjavshg', '::1', '2026-03-03 08:29:13'),
(20, 1, 'Update', 'Updated task ID: 1 to completed', '::1', '2026-03-03 08:29:15'),
(21, 1, 'Delete', 'Deleted task ID: 1', '::1', '2026-03-03 08:29:18'),
(22, 1, 'Create', 'Added new task: hahahha', '::1', '2026-03-03 08:29:23'),
(23, 1, 'Update', 'Updated task ID: 3 to completed', '::1', '2026-03-03 08:29:25'),
(24, 1, 'Update', 'Updated task ID: 2 to completed', '::1', '2026-03-03 08:29:26'),
(25, 1, 'Delete', 'Deleted task ID: 3', '::1', '2026-03-03 08:29:29'),
(26, 1, 'Delete', 'Deleted task ID: 2', '::1', '2026-03-03 08:29:31'),
(27, 1, 'Assign', 'Assigned task to employee ID: 2', '::1', '2026-03-03 08:31:31'),
(28, 1, 'Login', 'User logged in successfully', '::1', '2026-03-03 13:00:36'),
(29, 1, 'Assign', 'Assigned task to employee ID: 4', '::1', '2026-03-03 13:01:12'),
(30, 1, 'Complete', 'Completed task ID: 3', '::1', '2026-03-03 13:01:19'),
(31, 1, 'Complete', 'Completed task ID: 2', '::1', '2026-03-03 13:01:23'),
(32, 1, 'Compute', 'Computed allowance for period 2026-03-01 to 2026-03-15', '::1', '2026-03-03 13:14:45'),
(33, 1, 'Create', 'Added new employee: Jennifer Gomez', '::1', '2026-03-03 13:16:00'),
(34, 1, 'Compute', 'Computed allowance for period 2026-03-01 to 2026-03-15', '::1', '2026-03-03 13:16:46'),
(35, 1, 'Update', 'Changed password', '::1', '2026-03-03 13:17:49'),
(36, 1, 'Update', 'Updated employee: Jennifer Gomez', '::1', '2026-03-03 13:30:52'),
(37, 1, 'Import', 'Imported attendance from Excel: 0 successful, 0 failed', '::1', '2026-03-03 14:01:12'),
(38, 1, 'Import', 'Imported attendance from Excel: 0 successful, 0 failed', '::1', '2026-03-03 14:01:28'),
(39, 1, 'Update', 'Updated employee: Neil Laspague', '::1', '2026-03-03 14:03:23'),
(40, 1, 'Logout', 'User logged out', '::1', '2026-03-03 14:08:17'),
(41, 1, 'Login', 'User logged in successfully', '::1', '2026-03-03 14:08:25'),
(42, 1, 'Logout', 'User logged out', '::1', '2026-03-03 14:08:28'),
(43, 1, 'Login', 'User logged in successfully', '::1', '2026-03-03 14:08:38'),
(44, 1, 'Logout', 'User logged out', '::1', '2026-03-03 14:18:15'),
(45, 1, 'Login', 'User logged in successfully', '::1', '2026-03-03 14:20:01'),
(46, 1, 'Update', 'Changed password', '::1', '2026-03-03 14:20:12'),
(47, 1, 'Logout', 'User logged out', '::1', '2026-03-03 14:20:17'),
(48, 1, 'Login', 'User logged in successfully', '::1', '2026-03-03 14:20:22'),
(49, 1, 'Logout', 'User logged out', '::1', '2026-03-03 14:20:39'),
(50, 1, 'Login', 'User logged in successfully', '::1', '2026-03-03 14:21:14'),
(51, 1, 'Login', 'User logged in successfully', '::1', '2026-03-04 12:53:06'),
(52, 1, 'Create', 'Added new task: Mahalin ako', '::1', '2026-03-04 13:33:58'),
(53, 1, 'Update', 'Updated task ID: 4 to completed', '::1', '2026-03-04 13:34:00'),
(54, 1, 'Delete', 'Deleted task ID: 4', '::1', '2026-03-04 13:34:03'),
(55, 1, 'Update', 'Changed password', '::1', '2026-03-04 13:48:22'),
(56, 1, 'Logout', 'User logged out', '::1', '2026-03-04 13:48:30'),
(57, 1, 'Login', 'User logged in successfully', '::1', '2026-03-04 13:48:37'),
(58, 1, 'Assign', 'Assigned task to employee ID: 7', '::1', '2026-03-04 13:49:18'),
(59, 1, 'Complete', 'Completed task ID: 4', '::1', '2026-03-04 13:49:26'),
(60, 1, 'Assign', 'Assigned task to employee ID: 5', '::1', '2026-03-04 13:49:54'),
(61, 1, 'Complete', 'Completed task ID: 5', '::1', '2026-03-04 13:50:12'),
(62, 1, 'Import', 'Imported attendance from Excel: 0 successful, 0 failed', '::1', '2026-03-04 13:53:59'),
(63, 1, 'Logout', 'User logged out', '::1', '2026-03-04 14:01:23'),
(64, 1, 'Login', 'User logged in successfully', '::1', '2026-03-04 14:01:30'),
(65, 1, 'Logout', 'User logged out', '::1', '2026-03-04 14:02:34'),
(66, 1, 'Login', 'User logged in successfully', '::1', '2026-03-04 14:03:06'),
(67, 1, 'Login', 'User logged in successfully', '::1', '2026-03-04 15:33:36'),
(68, 1, 'Compute', 'Computed allowance for period 2026-03-16 to 2026-03-31', '::1', '2026-03-04 15:46:03'),
(69, 1, 'Import', 'Imported attendance from Excel: 0 successful, 0 failed', '::1', '2026-03-04 16:23:34'),
(70, 1, 'Import', 'Imported attendance from Excel: 0 successful, 0 failed', '::1', '2026-03-04 16:27:30'),
(71, 1, 'Import', 'Imported attendance from Excel: 0 successful, 0 failed', '::1', '2026-03-04 16:30:05'),
(72, 1, 'Import', 'Imported attendance from Excel: 0 successful, 0 failed', '::1', '2026-03-04 16:39:01'),
(73, 1, 'Import', 'Imported attendance from Excel: 0 successful, 0 failed', '::1', '2026-03-04 16:44:01'),
(74, 1, 'Import', 'Imported attendance from Excel: 0 successful, 0 failed', '::1', '2026-03-04 16:44:18'),
(75, 1, 'Import', 'Imported attendance from Excel: 0 successful, 0 failed', '::1', '2026-03-04 16:50:41'),
(76, 1, 'Login', 'User logged in successfully', '::1', '2026-03-05 07:04:54'),
(77, 1, 'Logout', 'User logged out', '::1', '2026-03-05 07:04:58'),
(78, 1, 'Login', 'User logged in successfully', '::1', '2026-03-05 07:05:06'),
(79, 1, 'Import', 'Imported attendance from Excel: 0 successful, 0 failed', '::1', '2026-03-05 07:47:31'),
(80, 1, 'Import', 'Imported attendance from Excel: 0 successful, 0 failed', '::1', '2026-03-05 07:56:55'),
(81, 1, 'Login', 'User logged in successfully', '::1', '2026-03-05 15:13:22'),
(82, 1, 'Import', 'Imported attendance from Excel: 0 successful, 0 failed', '::1', '2026-03-05 15:21:44'),
(83, 1, 'Import', 'Imported attendance from Excel: 0 successful, 0 failed', '::1', '2026-03-05 15:34:41'),
(84, 1, 'Import', 'Imported attendance from Excel: 0 successful, 0 failed', '::1', '2026-03-05 15:42:04'),
(85, 1, 'Import', 'Imported attendance from Excel: 0 successful, 0 failed', '::1', '2026-03-05 15:48:33'),
(86, 1, 'Import', 'Imported attendance from Excel: 0 successful, 0 failed', '::1', '2026-03-05 15:48:43'),
(87, 1, 'Import', 'Imported attendance from Excel: 0 successful, 0 failed', '::1', '2026-03-05 15:55:52'),
(88, 1, 'Import', 'Imported attendance from Excel: 0 successful, 0 failed', '::1', '2026-03-05 15:56:29'),
(89, 1, 'Import', 'Imported attendance from Excel: 0 successful, 0 failed', '::1', '2026-03-05 15:56:33'),
(90, 1, 'Import', 'Imported attendance from Excel: 0 successful, 0 failed', '::1', '2026-03-05 15:56:42'),
(91, 1, 'Import', 'Imported attendance from Excel: 0 successful, 0 failed', '::1', '2026-03-05 15:58:26'),
(92, 1, 'Import', 'Imported attendance from Excel: 0 successful, 0 failed', '::1', '2026-03-05 16:03:00'),
(93, 1, 'Import', 'Imported attendance from Excel: 0 successful, 0 failed', '::1', '2026-03-05 16:03:07'),
(94, 1, 'Import', 'Imported attendance from Excel: 0 successful, 0 failed', '::1', '2026-03-05 16:15:07'),
(95, 1, 'Import', 'Imported attendance from Excel: 0 successful, 0 failed', '::1', '2026-03-05 16:16:41'),
(96, 1, 'Import', 'Imported attendance from Excel: 41 successful, 0 failed', '::1', '2026-03-05 16:19:40'),
(97, 1, 'Compute', 'Computed allowance for period 2026-03-01 to 2026-03-15', '::1', '2026-03-05 16:20:10'),
(98, 1, 'Login', 'User logged in successfully', '::1', '2026-03-05 17:29:27'),
(99, 1, 'Import', 'Imported attendance from Excel: 0 successful, 0 failed', '::1', '2026-03-05 17:29:35'),
(100, 1, 'Import', 'Imported attendance from Excel: 0 successful, 0 failed', '::1', '2026-03-05 17:30:55'),
(101, 1, 'Import', 'Imported attendance from Excel: 154 successful, 0 failed', '::1', '2026-03-05 17:34:02'),
(102, 1, 'Import', 'Imported attendance from Excel: 154 successful, 0 failed', '::1', '2026-03-05 17:37:11'),
(103, 1, 'Compute', 'Computed allowance for period 2026-03-01 to 2026-03-15', '::1', '2026-03-05 17:37:22'),
(104, 1, 'Compute', 'Computed allowance for period 2026-03-16 to 2026-03-31', '::1', '2026-03-05 17:37:33');

-- --------------------------------------------------------

--
-- Table structure for table `employees`
--

CREATE TABLE `employees` (
  `id` int(11) NOT NULL,
  `employee_id` varchar(20) NOT NULL,
  `full_name` varchar(100) DEFAULT NULL,
  `biometric_id` varchar(50) DEFAULT NULL,
  `first_name` varchar(50) NOT NULL,
  `last_name` varchar(50) NOT NULL,
  `position` varchar(100) NOT NULL,
  `department` enum('office-staff','health-workers','tanods') NOT NULL,
  `shift` enum('day','night','none') DEFAULT 'none',
  `contact_number` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `hire_date` date DEFAULT NULL,
  `daily_rate` decimal(10,2) NOT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `employees`
--

INSERT INTO `employees` (`id`, `employee_id`, `full_name`, `biometric_id`, `first_name`, `last_name`, `position`, `department`, `shift`, `contact_number`, `email`, `address`, `hire_date`, `daily_rate`, `status`, `created_at`) VALUES
(1, 'EMP-001', 'Juan Dela Cruz', 'BIO001', 'Juan', 'Dela Cruz', 'Secretary', 'office-staff', 'none', '0917-123-4567', 'juan.delacruz@email.com', 'Bagong Nayon, Baliwag City, Bulacan', '2024-01-15', 800.00, 'inactive', '2026-03-02 14:39:36'),
(2, 'EMP-002', 'Maria Santos', 'BIO002', 'Maria', 'Santos', 'Clerk', 'office-staff', 'none', '0918-234-5678', 'maria.santos@email.com', 'Bagong Nayon, Baliwag City, Bulacan', '2024-02-20', 650.00, 'active', '2026-03-02 14:39:36'),
(3, 'HW-001', 'Pedro Reyes', 'BIO003', 'Pedro', 'Reyes', 'Health Worker', 'health-workers', 'none', '0919-345-6789', 'pedro.reyes@email.com', 'Bagong Nayon, Baliwag City, Bulacan', '2024-03-10', 700.00, 'active', '2026-03-02 14:39:36'),
(4, 'HW-002', 'Neil Laspague', 'BIO004', 'Neil', 'Laspague', 'Healthcare Worker', 'health-workers', 'day', '0920-456-7890', 'neil.laspague@email.com', 'Bagong Nayon, Baliwag City, Bulacan', '2024-04-05', 700.00, 'active', '2026-03-02 14:39:36'),
(5, 'BIO-T001', 'Rosa Garcia', 'BIO005', 'Rosa', 'Garcia', 'Tanod', 'tanods', 'night', '0921-567-8901', 'rosa.garcia@email.com', 'Bagong Nayon, Baliwag City, Bulacan', '2024-05-12', 600.00, 'active', '2026-03-02 14:39:36'),
(6, 'BIO-T002', 'Maria Swift', 'BIO006', 'Maria', 'Swift', 'Tanod', 'tanods', 'night', '0922-678-9012', 'maria.swift@email.com', 'Bagong Nayon, Baliwag City, Bulacan', '2024-06-18', 600.00, 'active', '2026-03-02 14:39:36'),
(7, 'BIO-T003', 'Carlos Mendoza', 'BIO007', 'Carlos', 'Mendoza', 'Tanod', 'tanods', 'day', '0923-789-0123', 'carlos.mendoza@email.com', 'Bagong Nayon, Baliwag City, Bulacan', '2024-07-22', 600.00, 'active', '2026-03-02 14:39:36'),
(9, 'EMP-003', 'Jennifer Gomez', '', 'Jennifer', 'Gomez', 'Admin', 'office-staff', 'day', '09887776666', 'jenniegomez@gmail.com', 'Pinagbarilan, Baliwag City, Bulacan', '2026-03-02', 900.00, 'active', '2026-03-03 13:16:00');

-- --------------------------------------------------------

--
-- Table structure for table `employees_backup`
--

CREATE TABLE `employees_backup` (
  `id` int(11) NOT NULL DEFAULT 0,
  `employee_id` varchar(20) NOT NULL,
  `biometric_id` varchar(50) DEFAULT NULL,
  `first_name` varchar(50) NOT NULL,
  `last_name` varchar(50) NOT NULL,
  `position` varchar(100) NOT NULL,
  `department` enum('office-staff','health-workers','tanods') NOT NULL,
  `shift` enum('day','night','none') DEFAULT 'none',
  `contact_number` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `hire_date` date DEFAULT NULL,
  `daily_rate` decimal(10,2) NOT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `employees_backup`
--

INSERT INTO `employees_backup` (`id`, `employee_id`, `biometric_id`, `first_name`, `last_name`, `position`, `department`, `shift`, `contact_number`, `email`, `address`, `hire_date`, `daily_rate`, `status`, `created_at`) VALUES
(1, 'EMP-001', 'BIO001', 'Juan', 'Dela Cruz', 'Secretary', 'office-staff', 'none', '0917-123-4567', 'juan.delacruz@email.com', 'Bagong Nayon, Baliwag City, Bulacan', '2024-01-15', 800.00, 'inactive', '2026-03-02 14:39:36'),
(2, 'EMP-002', 'BIO002', 'Maria', 'Santos', 'Clerk', 'office-staff', 'none', '0918-234-5678', 'maria.santos@email.com', 'Bagong Nayon, Baliwag City, Bulacan', '2024-02-20', 650.00, 'active', '2026-03-02 14:39:36'),
(3, 'HW-001', 'BIO003', 'Pedro', 'Reyes', 'Health Worker', 'health-workers', 'none', '0919-345-6789', 'pedro.reyes@email.com', 'Bagong Nayon, Baliwag City, Bulacan', '2024-03-10', 700.00, 'active', '2026-03-02 14:39:36'),
(4, 'HW-002', 'BIO004', 'Neil', 'Laspague', 'Healthcare Worker', 'health-workers', 'day', '0920-456-7890', 'neil.laspague@email.com', 'Bagong Nayon, Baliwag City, Bulacan', '2024-04-05', 700.00, 'active', '2026-03-02 14:39:36'),
(5, 'BIO-T001', 'BIO005', 'Rosa', 'Garcia', 'Tanod', 'tanods', 'night', '0921-567-8901', 'rosa.garcia@email.com', 'Bagong Nayon, Baliwag City, Bulacan', '2024-05-12', 600.00, 'active', '2026-03-02 14:39:36'),
(6, 'BIO-T002', 'BIO006', 'Maria', 'Swift', 'Tanod', 'tanods', 'night', '0922-678-9012', 'maria.swift@email.com', 'Bagong Nayon, Baliwag City, Bulacan', '2024-06-18', 600.00, 'active', '2026-03-02 14:39:36'),
(7, 'BIO-T003', 'BIO007', 'Carlos', 'Mendoza', 'Tanod', 'tanods', 'day', '0923-789-0123', 'carlos.mendoza@email.com', 'Bagong Nayon, Baliwag City, Bulacan', '2024-07-22', 600.00, 'active', '2026-03-02 14:39:36'),
(9, 'EMP-003', '', 'Jennifer', 'Gomez', 'Admin', 'office-staff', 'day', '09887776666', 'jenniegomez@gmail.com', 'Pinagbarilan, Baliwag City, Bulacan', '2026-03-02', 900.00, 'active', '2026-03-03 13:16:00');

-- --------------------------------------------------------

--
-- Table structure for table `tasks`
--

CREATE TABLE `tasks` (
  `id` int(11) NOT NULL,
  `task_title` varchar(200) NOT NULL,
  `task_description` text DEFAULT NULL,
  `assigned_to` int(11) DEFAULT NULL,
  `assigned_by` int(11) DEFAULT NULL,
  `priority` enum('high','medium','low') DEFAULT 'medium',
  `due_date` date DEFAULT NULL,
  `status` enum('pending','in_progress','completed') DEFAULT 'pending',
  `completed_at` datetime DEFAULT NULL,
  `completed_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tasks`
--

INSERT INTO `tasks` (`id`, `task_title`, `task_description`, `assigned_to`, `assigned_by`, `priority`, `due_date`, `status`, `completed_at`, `completed_by`, `created_at`) VALUES
(1, 'Buhat Basura', 'Pakitapon ang basura sa may ilog', 5, 1, 'high', '2026-03-04', 'completed', '2026-03-03 15:31:27', 1, '2026-03-03 07:31:24'),
(2, 'Love Me', 'please do', 2, 1, 'medium', '2026-03-05', 'completed', '2026-03-03 21:01:23', 1, '2026-03-03 08:31:31'),
(3, 'Magpagamot', 'Gamutin ang mga bata', 4, 1, 'high', '2026-03-03', 'completed', '2026-03-03 21:01:19', 1, '2026-03-03 13:01:12'),
(4, 'Mahalin ako', 'Mahalin ako hanggang sa malagutan ng hininga', 7, 1, 'high', '2026-03-05', 'completed', '2026-03-04 21:49:26', 1, '2026-03-04 13:49:18'),
(5, 'Stalk si crush', 'Alamin ang buong info ni crush', 5, 1, 'high', '2026-03-04', 'completed', '2026-03-04 21:50:12', 1, '2026-03-04 13:49:54');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(100) DEFAULT NULL,
  `role` enum('admin','super_admin') DEFAULT 'admin',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `full_name`, `role`, `created_at`) VALUES
(1, 'admin', 'admin789', 'System Administrator', 'super_admin', '2026-03-02 14:39:35');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin_tasks`
--
ALTER TABLE `admin_tasks`
  ADD PRIMARY KEY (`id`),
  ADD KEY `created_by` (`created_by`),
  ADD KEY `completed_by` (`completed_by`);

--
-- Indexes for table `allowance`
--
ALTER TABLE `allowance`
  ADD PRIMARY KEY (`id`),
  ADD KEY `employee_id` (`employee_id`),
  ADD KEY `computed_by` (`computed_by`);

--
-- Indexes for table `attendance`
--
ALTER TABLE `attendance`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_attendance` (`employee_id`,`attendance_date`);

--
-- Indexes for table `audit_log`
--
ALTER TABLE `audit_log`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `employees`
--
ALTER TABLE `employees`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `employee_id` (`employee_id`),
  ADD UNIQUE KEY `biometric_id` (`biometric_id`);

--
-- Indexes for table `tasks`
--
ALTER TABLE `tasks`
  ADD PRIMARY KEY (`id`),
  ADD KEY `assigned_to` (`assigned_to`),
  ADD KEY `assigned_by` (`assigned_by`);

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
-- AUTO_INCREMENT for table `admin_tasks`
--
ALTER TABLE `admin_tasks`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `allowance`
--
ALTER TABLE `allowance`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=55;

--
-- AUTO_INCREMENT for table `attendance`
--
ALTER TABLE `attendance`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=350;

--
-- AUTO_INCREMENT for table `audit_log`
--
ALTER TABLE `audit_log`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=105;

--
-- AUTO_INCREMENT for table `employees`
--
ALTER TABLE `employees`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `tasks`
--
ALTER TABLE `tasks`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `admin_tasks`
--
ALTER TABLE `admin_tasks`
  ADD CONSTRAINT `admin_tasks_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `admin_tasks_ibfk_2` FOREIGN KEY (`completed_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `allowance`
--
ALTER TABLE `allowance`
  ADD CONSTRAINT `allowance_ibfk_1` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `allowance_ibfk_2` FOREIGN KEY (`computed_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `attendance`
--
ALTER TABLE `attendance`
  ADD CONSTRAINT `attendance_ibfk_1` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `audit_log`
--
ALTER TABLE `audit_log`
  ADD CONSTRAINT `audit_log_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `tasks`
--
ALTER TABLE `tasks`
  ADD CONSTRAINT `tasks_ibfk_1` FOREIGN KEY (`assigned_to`) REFERENCES `employees` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `tasks_ibfk_2` FOREIGN KEY (`assigned_by`) REFERENCES `users` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
