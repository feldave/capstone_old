-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Aug 30, 2025 at 03:00 PM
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
-- Table structure for table `attendance`
--

CREATE TABLE `attendance` (
  `id` int(11) NOT NULL,
  `employee_number` varchar(50) NOT NULL,
  `date` date NOT NULL,
  `time_in` time DEFAULT NULL,
  `time_out` time DEFAULT NULL,
  `status` enum('Present','Absent') DEFAULT 'Present',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `attendance`
--

INSERT INTO `attendance` (`id`, `employee_number`, `date`, `time_in`, `time_out`, `status`, `created_at`, `updated_at`) VALUES
(1, '2024001', '2025-08-30', '06:37:34', '06:38:08', 'Present', '2025-08-30 04:37:34', '2025-08-30 04:38:08'),
(2, '2024003', '2025-08-30', '06:53:47', '07:21:19', 'Present', '2025-08-30 04:53:47', '2025-08-30 05:21:19'),
(3, '2024006', '2025-08-30', '07:23:20', '07:24:31', 'Present', '2025-08-30 05:23:20', '2025-08-30 05:24:31'),
(4, '2024009', '2025-08-30', '07:24:58', '07:27:59', 'Present', '2025-08-30 05:24:58', '2025-08-30 05:27:59'),
(5, '2024012', '2025-08-30', '07:32:51', '13:54:25', 'Present', '2025-08-30 05:32:51', '2025-08-30 05:54:25'),
(6, '2024011', '2025-08-30', '13:55:33', '13:56:04', 'Present', '2025-08-30 05:55:33', '2025-08-30 05:56:04'),
(7, '2024004', '2025-08-30', '13:58:09', '13:58:43', 'Present', '2025-08-30 05:58:10', '2025-08-30 05:58:43'),
(8, '2024013', '2025-08-30', '18:10:00', '20:00:09', 'Present', '2025-08-30 10:10:00', '2025-08-30 12:00:09');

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
(2024004, 'Feldave8', '$2y$10$dwKw3qmzCBstt.AIh5nE3.hOUYpg73SIgS3wGqYhW0WiktZrTvsKe', 'Feldave Enolpe', 'Guard', 'Active', 0, '2003-03-08', 21, 500.00, 500.00, 400.00, 90.00, 3.00),
(2024005, 'Brian28', '$2y$10$JnOiBSd19Ao1WGfqPlRqxuDDCqXlXNxKvZs38b71ac2VC7hIgF/ae', 'Brian James Macol', 'Head Guard', 'Inactive', 0, '2003-10-28', 21, 0.00, 0.00, 0.00, 0.00, 0.00),
(2024006, 'sadboi', '$2y$10$Ot7vQr0Wv.GzYjFOwu1QQOPyndmR/TrHOCrDJh7EuGRigEgEW/e3q', 'sad boy for life', 'IT PROF', 'Active', 0, '2003-03-08', 22, 0.00, 0.00, 0.00, 0.00, 0.00),
(2024007, 'ako paba', '$2y$10$Y7.RhQTKw3hutZ.jf.khNODzgWXHueUg.RO3JTQmrUVYuTYU6wFBO', 'ako paba', 'Registrar', 'Inactive', 0, '2003-03-08', 22, 0.00, 0.00, 0.00, 0.00, 0.00),
(2024008, 'MahalinMoNamanAko', '$2y$10$1egcbtXbglEU7wTebzGlf.e7DJ7hvkugtvCzxS5wfgYq9V20jf/ky', 'mahalin mo naman ako', 'Registrar', 'Active', 0, '2003-03-03', 22, 0.00, 0.00, 0.00, 0.00, 0.00),
(2024009, 'JohnDoe', '$2y$10$uWtXof1n5gILp9B9ZGaAsemn9V6381hzOKr4q8LC5cl4W30S/j86e', 'John Doe', 'IT PROF', 'Active', 1, '2003-03-03', 22, 0.00, 0.00, 0.00, 0.00, 0.00),
(2024010, 'ako akong kuan', '$2y$10$a5Y7PRzdRwwiQie6zGy/LeszzossDl307f2cVymA9yezPV7uFgDaG', 'ako akong kuan', 'Registrar', 'Active', 0, '2003-03-03', 22, 0.00, 0.00, 0.00, 0.00, 0.00),
(2024011, 'thi love by maroon 5', '$2y$10$Ht8NPUGBVH2sL4j3CAQ/1.4mSlGORNrTtc8MU0P5Xp6FRxmyJ0Xs.', 'this love by maroon 5', 'Registrar', 'Active', 0, '2003-03-03', 22, 0.00, 0.00, 0.00, 0.00, 0.00),
(2024012, '', '', 'Pedro Reyes', 'Technician', 'Active', 0, NULL, 0, 18000.00, 800.00, 0.00, 75.00, 400.00),
(2024013, 'felix', '$2y$10$otcDzsbxZ8MB6LSJ8f84guxR7I0svTpUtI7Ydrd0QJxeXio37Dp7y', 'felix enolpeee', 'IT PROF', 'Active', 0, '2003-03-08', 22, 500.00, 0.00, 0.00, 0.00, 0.00);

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
(465, 2024003, 31, 'Not Applicable', '00:00:00', '00:00:00'),
(466, 2024011, 1, 'Not Applicable', '00:00:00', '00:00:00'),
(467, 2024011, 2, 'Not Applicable', '00:00:00', '00:00:00'),
(468, 2024011, 3, 'Not Applicable', '00:00:00', '00:00:00'),
(469, 2024011, 4, 'Not Applicable', '00:00:00', '00:00:00'),
(470, 2024011, 5, 'Not Applicable', '00:00:00', '00:00:00'),
(471, 2024011, 6, 'Not Applicable', '00:00:00', '00:00:00'),
(472, 2024011, 7, 'Not Applicable', '00:00:00', '00:00:00'),
(473, 2024011, 8, 'Not Applicable', '00:00:00', '00:00:00'),
(474, 2024011, 9, 'Not Applicable', '00:00:00', '00:00:00'),
(475, 2024011, 10, 'Not Applicable', '00:00:00', '00:00:00'),
(476, 2024011, 11, 'Not Applicable', '00:00:00', '00:00:00'),
(477, 2024011, 12, 'Not Applicable', '00:00:00', '00:00:00'),
(478, 2024011, 13, 'Not Applicable', '00:00:00', '00:00:00'),
(479, 2024011, 14, 'Not Applicable', '00:00:00', '00:00:00'),
(480, 2024011, 15, 'Not Applicable', '00:00:00', '00:00:00'),
(481, 2024011, 16, 'Not Applicable', '00:00:00', '00:00:00'),
(482, 2024011, 17, 'Not Applicable', '00:00:00', '00:00:00'),
(483, 2024011, 18, 'Not Applicable', '00:00:00', '00:00:00'),
(484, 2024011, 19, 'Not Applicable', '00:00:00', '00:00:00'),
(485, 2024011, 20, 'Not Applicable', '00:00:00', '00:00:00'),
(486, 2024011, 21, 'Not Applicable', '00:00:00', '00:00:00'),
(487, 2024011, 22, 'Not Applicable', '00:00:00', '00:00:00'),
(488, 2024011, 23, 'Not Applicable', '00:00:00', '00:00:00'),
(489, 2024011, 24, 'Not Applicable', '00:00:00', '00:00:00'),
(490, 2024011, 25, 'Not Applicable', '00:00:00', '00:00:00'),
(491, 2024011, 26, 'Not Applicable', '00:00:00', '00:00:00'),
(492, 2024011, 27, 'Not Applicable', '00:00:00', '00:00:00'),
(493, 2024011, 28, 'Not Applicable', '00:00:00', '00:00:00'),
(494, 2024011, 29, 'Not Applicable', '00:00:00', '00:00:00'),
(495, 2024011, 30, 'Not Applicable', '00:00:00', '00:00:00'),
(496, 2024011, 31, 'Not Applicable', '00:00:00', '00:00:00'),
(497, 2024012, 1, 'Not Applicable', '00:00:00', '00:00:00'),
(498, 2024012, 2, 'Not Applicable', '00:00:00', '00:00:00'),
(499, 2024012, 3, 'Not Applicable', '00:00:00', '00:00:00'),
(500, 2024012, 4, 'Not Applicable', '00:00:00', '00:00:00'),
(501, 2024012, 5, 'Not Applicable', '00:00:00', '00:00:00'),
(502, 2024012, 6, 'Not Applicable', '00:00:00', '00:00:00'),
(503, 2024012, 7, 'Not Applicable', '00:00:00', '00:00:00'),
(504, 2024012, 8, 'Not Applicable', '00:00:00', '00:00:00'),
(505, 2024012, 9, 'Not Applicable', '00:00:00', '00:00:00'),
(506, 2024012, 10, 'Not Applicable', '00:00:00', '00:00:00'),
(507, 2024012, 11, 'Not Applicable', '00:00:00', '00:00:00'),
(508, 2024012, 12, 'Not Applicable', '00:00:00', '00:00:00'),
(509, 2024012, 13, 'Not Applicable', '00:00:00', '00:00:00'),
(510, 2024012, 14, 'Not Applicable', '00:00:00', '00:00:00'),
(511, 2024012, 15, 'Not Applicable', '00:00:00', '00:00:00'),
(512, 2024012, 16, 'Not Applicable', '00:00:00', '00:00:00'),
(513, 2024012, 17, 'Not Applicable', '00:00:00', '00:00:00'),
(514, 2024012, 18, 'Not Applicable', '00:00:00', '00:00:00'),
(515, 2024012, 19, 'Not Applicable', '00:00:00', '00:00:00'),
(516, 2024012, 20, 'Not Applicable', '00:00:00', '00:00:00'),
(517, 2024012, 21, 'Not Applicable', '00:00:00', '00:00:00'),
(518, 2024012, 22, 'Not Applicable', '00:00:00', '00:00:00'),
(519, 2024012, 23, 'Not Applicable', '00:00:00', '00:00:00'),
(520, 2024012, 24, 'Not Applicable', '00:00:00', '00:00:00'),
(521, 2024012, 25, 'Not Applicable', '00:00:00', '00:00:00'),
(522, 2024012, 26, 'Not Applicable', '00:00:00', '00:00:00'),
(523, 2024012, 27, 'Not Applicable', '00:00:00', '00:00:00'),
(524, 2024012, 28, 'Not Applicable', '00:00:00', '00:00:00'),
(525, 2024012, 29, 'Not Applicable', '00:00:00', '00:00:00'),
(526, 2024012, 30, 'Not Applicable', '00:00:00', '00:00:00'),
(527, 2024012, 31, 'Not Applicable', '00:00:00', '00:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `employee_time_logs`
--

CREATE TABLE `employee_time_logs` (
  `id` int(11) NOT NULL,
  `employee_number` varchar(50) NOT NULL,
  `day` date NOT NULL,
  `time_in` time DEFAULT NULL,
  `time_out` time DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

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
-- Indexes for table `attendance`
--
ALTER TABLE `attendance`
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
-- Indexes for table `employee_time_logs`
--
ALTER TABLE `employee_time_logs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_employee_day` (`employee_number`,`day`);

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
-- AUTO_INCREMENT for table `attendance`
--
ALTER TABLE `attendance`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `employees`
--
ALTER TABLE `employees`
  MODIFY `employee_number` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2024053;

--
-- AUTO_INCREMENT for table `employee_days`
--
ALTER TABLE `employee_days`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=528;

--
-- AUTO_INCREMENT for table `employee_time_logs`
--
ALTER TABLE `employee_time_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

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
