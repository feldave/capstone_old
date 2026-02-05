-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Feb 02, 2025 at 04:01 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `payroll_management`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin`
--

CREATE TABLE `admin` (
  `id` varchar(255) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `employees`
--

CREATE TABLE `employees` (
  `employee_number` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `name` varchar(100) NOT NULL,
  `position` varchar(100) NOT NULL,
  `status` varchar(20) NOT NULL,
  `is_deleted` tinyint(1) DEFAULT 0,
  `dob` date DEFAULT NULL,
  `age` int(11) NOT NULL,
  `basic_pay` decimal(10,2) NOT NULL DEFAULT 0.00,
  `sss` decimal(10,2) NOT NULL DEFAULT 0.00,
  `pag_ibig` decimal(10,2) NOT NULL DEFAULT 0.00,
  `other_deduction` decimal(10,2) NOT NULL DEFAULT 0.00,
  `philhealth` decimal(10,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `employees`
--

INSERT INTO `employees` (`employee_number`, `username`, `password`, `name`, `position`, `status`, `is_deleted`, `dob`, `age`, `basic_pay`, `sss`, `pag_ibig`, `other_deduction`, `philhealth`) VALUES
(2024001, 'Dandei24', '$2y$10$gmkEvxSg8PqFHgTM8Vak8Ohg1cDbnw5.sdD0yXB7.5PqJvY/MfSHa', 'Dan Deither P. Eran', 'Registrar', 'Active', 0, '2004-01-24', 20, 600.00, 200.00, 100.00, 0.00, 200.00),
(2024002, 'Richelle14', '$2y$10$oVVK1nJb6To0zsqaYEGbpu76f/Ddf6NhIemVHcPRtN5h6K6.7iTte', 'Richelle Mae Tiwanac', 'Nurse', 'Inactive', 0, '2004-04-14', 20, 0.00, 0.00, 0.00, 0.00, 0.00),
(2024003, 'Daniel6', '$2y$10$D26V2F93zW7zO4KJIGLzDu6zNZyOKxmyh3t2VbXzv43YQoMY4o2nK', 'Daniel Y. Sollano', 'IT', 'Active', 0, '2003-02-06', 21, 435.00, 100.00, 100.00, 0.00, 100.00),
(2024004, 'Feldave8', '$2y$10$dwKw3qmzCBstt.AIh5nE3.hOUYpg73SIgS3wGqYhW0WiktZrTvsKe', 'Feldave Enolpe', 'Guard', 'Inactive', 0, '2003-03-08', 21, 0.00, 0.00, 0.00, 0.00, 0.00),
(2024005, 'Brian28', '$2y$10$JnOiBSd19Ao1WGfqPlRqxuDDCqXlXNxKvZs38b71ac2VC7hIgF/ae', 'Brian James Macol', 'Head Guard', 'Inactive', 0, '2003-10-28', 21, 0.00, 0.00, 0.00, 0.00, 0.00),
(2024006, 'narsyori123', '$2y$10$yJKu3AWm.aiWNQd9jqxSnuA92oxzrNJVxENYAqEMVGXeYXpReVld6', 'yori', 'nars', 'Active', 0, '2003-12-06', 21, 0.00, 0.00, 0.00, 0.00, 0.00);

-- --------------------------------------------------------

--
-- Table structure for table `employee_days`
--

CREATE TABLE `employee_days` (
  `id` int(11) NOT NULL,
  `employee_number` int(11) NOT NULL,
  `day` int(11) NOT NULL,
  `status` varchar(20) NOT NULL,
  `time_in` time NOT NULL,
  `time_out` time NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `employee_days`
--

INSERT INTO `employee_days` (`id`, `employee_number`, `day`, `status`, `time_in`, `time_out`) VALUES
(404, 2024001, 1, 'Holiday', '00:00:00', '00:00:00'),
(405, 2024001, 2, 'Holiday', '00:00:00', '00:00:00'),
(406, 2024001, 3, 'Weekend', '00:00:00', '00:00:00'),
(407, 2024001, 4, 'Weekday', '08:00:00', '16:00:00'),
(408, 2024001, 5, 'Weekday', '08:00:00', '16:00:00'),
(409, 2024001, 6, 'Weekday', '08:00:00', '16:00:00'),
(410, 2024001, 7, 'Weekday', '08:00:00', '16:00:00'),
(411, 2024001, 8, 'Weekday', '08:00:00', '16:00:00'),
(412, 2024001, 9, 'Weekend', '00:00:00', '00:00:00'),
(413, 2024001, 10, 'Weekend', '00:00:00', '00:00:00'),
(414, 2024001, 11, 'Weekday', '08:00:00', '17:00:00'),
(415, 2024001, 12, 'Weekday', '08:00:00', '16:00:00'),
(416, 2024001, 13, 'Not Applicable', '00:00:00', '00:00:00'),
(417, 2024001, 14, 'Not Applicable', '00:00:00', '00:00:00'),
(418, 2024001, 15, 'Not Applicable', '00:00:00', '00:00:00'),
(419, 2024001, 16, 'Not Applicable', '00:00:00', '00:00:00'),
(420, 2024001, 17, 'Not Applicable', '00:00:00', '00:00:00'),
(421, 2024001, 18, 'Not Applicable', '00:00:00', '00:00:00'),
(422, 2024001, 19, 'Not Applicable', '00:00:00', '00:00:00'),
(423, 2024001, 20, 'Not Applicable', '00:00:00', '00:00:00'),
(424, 2024001, 21, 'Not Applicable', '00:00:00', '00:00:00'),
(425, 2024001, 22, 'Not Applicable', '00:00:00', '00:00:00'),
(426, 2024001, 23, 'Not Applicable', '00:00:00', '00:00:00'),
(427, 2024001, 24, 'Not Applicable', '00:00:00', '00:00:00'),
(428, 2024001, 25, 'Not Applicable', '00:00:00', '00:00:00'),
(429, 2024001, 26, 'Not Applicable', '00:00:00', '00:00:00'),
(430, 2024001, 27, 'Not Applicable', '00:00:00', '00:00:00'),
(431, 2024001, 28, 'Not Applicable', '00:00:00', '00:00:00'),
(432, 2024001, 29, 'Not Applicable', '00:00:00', '00:00:00'),
(433, 2024001, 30, 'Not Applicable', '00:00:00', '00:00:00'),
(434, 2024001, 31, 'Not Applicable', '00:00:00', '00:00:00'),
(435, 2024003, 1, 'Working Holiday', '08:00:00', '17:30:00'),
(436, 2024003, 2, 'Weekday', '08:00:00', '18:30:00'),
(437, 2024003, 3, 'Weekday', '08:00:00', '14:20:00'),
(438, 2024003, 4, 'Weekend', '00:00:00', '00:00:00'),
(439, 2024003, 5, 'Weekend', '16:20:00', '21:20:00'),
(440, 2024003, 6, 'Not Applicable', '00:00:00', '00:00:00'),
(441, 2024003, 7, 'Not Applicable', '00:00:00', '00:00:00'),
(442, 2024003, 8, 'Not Applicable', '00:00:00', '00:00:00'),
(443, 2024003, 9, 'Not Applicable', '00:00:00', '00:00:00'),
(444, 2024003, 10, 'Not Applicable', '00:00:00', '00:00:00'),
(445, 2024003, 11, 'Not Applicable', '00:00:00', '00:00:00'),
(446, 2024003, 12, 'Not Applicable', '00:00:00', '00:00:00'),
(447, 2024003, 13, 'Not Applicable', '00:00:00', '00:00:00'),
(448, 2024003, 14, 'Not Applicable', '00:00:00', '00:00:00'),
(449, 2024003, 15, 'Not Applicable', '00:00:00', '00:00:00'),
(450, 2024003, 16, 'Not Applicable', '00:00:00', '00:00:00'),
(451, 2024003, 17, 'Not Applicable', '00:00:00', '00:00:00'),
(452, 2024003, 18, 'Not Applicable', '00:00:00', '00:00:00'),
(453, 2024003, 19, 'Not Applicable', '00:00:00', '00:00:00'),
(454, 2024003, 20, 'Not Applicable', '00:00:00', '00:00:00'),
(455, 2024003, 21, 'Not Applicable', '00:00:00', '00:00:00'),
(456, 2024003, 22, 'Not Applicable', '00:00:00', '00:00:00'),
(457, 2024003, 23, 'Not Applicable', '00:00:00', '00:00:00'),
(458, 2024003, 24, 'Not Applicable', '00:00:00', '00:00:00'),
(459, 2024003, 25, 'Not Applicable', '00:00:00', '00:00:00'),
(460, 2024003, 26, 'Not Applicable', '00:00:00', '00:00:00'),
(461, 2024003, 27, 'Not Applicable', '00:00:00', '00:00:00'),
(462, 2024003, 28, 'Not Applicable', '00:00:00', '00:00:00'),
(463, 2024003, 29, 'Not Applicable', '00:00:00', '00:00:00'),
(464, 2024003, 30, 'Not Applicable', '00:00:00', '00:00:00'),
(465, 2024003, 31, 'Not Applicable', '00:00:00', '00:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `profile_pic` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `profile_pic`) VALUES
(1, 'john', 'password123', NULL),
(2, 'jane', 'password456', NULL),
(3, 'admin', 'adminpass', NULL),
(2024001, 'Employee01', '$2y$10$Z4TVJm3pi.mpc6dN1Pe3qu.LLtVe.iQjPkR0KH5WlJa1PdillBkhO', 'uploads/profile_2024001.jpg');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin`
--
ALTER TABLE `admin`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `employees`
--
ALTER TABLE `employees`
  ADD PRIMARY KEY (`employee_number`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `employee_days`
--
ALTER TABLE `employee_days`
  ADD PRIMARY KEY (`id`),
  ADD KEY `employee_number` (`employee_number`);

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
-- AUTO_INCREMENT for table `employees`
--
ALTER TABLE `employees`
  MODIFY `employee_number` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2024008;

--
-- AUTO_INCREMENT for table `employee_days`
--
ALTER TABLE `employee_days`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=466;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2024002;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `employee_days`
--
ALTER TABLE `employee_days`
  ADD CONSTRAINT `employee_days_ibfk_1` FOREIGN KEY (`employee_number`) REFERENCES `employees` (`employee_number`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
