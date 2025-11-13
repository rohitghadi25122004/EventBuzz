-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Mar 06, 2025 at 10:54 AM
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
-- Database: `event_management`
--

-- --------------------------------------------------------

--
-- Table structure for table `bookings`
--

CREATE TABLE `bookings` (
  `booking_id` int(11) NOT NULL,
  `event_name` varchar(255) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `booking_date` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `bookings`
--

INSERT INTO `bookings` (`booking_id`, `event_name`, `user_id`, `booking_date`) VALUES
(25, 'Freefire Max Battle', 5, '2025-03-05 17:31:34');

-- --------------------------------------------------------

--
-- Table structure for table `events`
--

CREATE TABLE `events` (
  `event_id` int(11) NOT NULL,
  `name` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `location` varchar(255) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `time` time DEFAULT NULL,
  `is_payable` enum('payable','not_payable') DEFAULT NULL,
  `qr_code` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `events`
--

INSERT INTO `events` (`event_id`, `name`, `description`, `location`, `image`, `created_by`, `start_date`, `end_date`, `time`, `is_payable`, `qr_code`) VALUES
(28, 'BGMI Tournament', 'Join the ultimate BGMI squad battle! Entry fee is ₹250 per squad. Compete to win exciting prizes.', 'Kankavali College, HPCL Hall', 'uploads/bgmi1.jpeg', 4, '2025-01-30', '2025-01-31', '10:00:00', 'payable', 'uploads/qr-6865526_1280.png'),
(29, 'Freefire Max Battle', 'Join the ultimate FreeFire  Max event squad battle! No Entry fee, Participate Now. Compete to win exciting prizes.', 'Kudal', 'uploads/Cool profile picture _ wdrfree post.jpg', 4, '2025-01-02', '2025-01-04', '11:00:00', 'not_payable', NULL),
(30, 'Tech Conference 2025', 'A premier conference for tech enthusiasts and professionals, featuring keynote speakers from top tech firms, panel discussions on AI, cybersecurity, and cloud computing, and networking sessions with industry leaders.', 'Grand Hall, City Center', 'uploads/tech_conf.jpg', 8, '2025-04-15', '2025-04-17', '09:00:00', 'payable', 'uploads/qr_tech_conf.png'),
(31, 'Music Festival', 'Experience a weekend filled with live performances from top artists, food stalls, and cultural activities. Enjoy rock, pop, and EDM performances under the stars in a vibrant festival atmosphere.', 'Downtown Park', 'uploads/music_fest.jpg', 8, '2025-06-10', '2025-06-12', '18:30:00', 'payable', 'uploads/qr_music_fest.png'),
(32, 'Community Cleanup Drive', 'Join our community effort to make the neighborhood cleaner and greener! Volunteers will be provided with gloves, garbage bags, and refreshments. Let’s work together for a healthier environment.', 'Greenwood Park', 'uploads/cleanup_drive.jpg', 8, '2025-03-20', '2025-03-20', '07:00:00', 'not_payable', ''),
(33, 'Art Exhibition', 'An exhibition showcasing a mix of modern and classical artworks from renowned and emerging artists. Explore a variety of paintings, sculptures, and digital art pieces.', 'Art Museum', 'uploads/art_exhibit.jpg', 8, '2025-05-05', '2025-05-10', '10:00:00', 'payable', 'uploads/qr_art_exhibit.png'),
(34, 'Startup Pitch Event', 'A platform for entrepreneurs to present their startup ideas to investors and mentors. Attendees will gain insights into startup funding, business development, and innovation strategies.', 'Innovation Hub', 'uploads/startup_pitch.jpg', 8, '2025-07-01', '2025-07-01', '14:00:00', 'payable', 'uploads/qr_startup_pitch.png'),
(35, 'Marathon 2025', 'A city-wide marathon for runners of all levels, featuring a 5K, 10K, and half-marathon course. Participants will receive race kits, medals, and refreshments at the finish line.', 'City Stadium', 'uploads/marathon.jpg', 8, '2025-09-15', '2025-09-15', '05:30:00', 'not_payable', 'uploads/qr_marathon.png');

-- --------------------------------------------------------

--
-- Table structure for table `event_feedback`
--

CREATE TABLE `event_feedback` (
  `id` int(11) NOT NULL,
  `event_id` int(11) DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `rating` int(11) DEFAULT NULL CHECK (`rating` between 1 and 5),
  `comments` text DEFAULT NULL,
  `submitted_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `event_feedback`
--

INSERT INTO `event_feedback` (`id`, `event_id`, `name`, `email`, `rating`, `comments`, `submitted_at`) VALUES
(1, 28, 'admin', 'admin@gmail.com', 5, 'excellent', '2025-03-05 12:35:27'),
(2, 28, 'admin', 'admin@gmail.com', 5, 'excellent', '2025-03-05 12:37:48'),
(3, 28, 'admin', 'admin@gmail.com', 5, 'excellent', '2025-03-05 12:39:14');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `user_type` enum('admin','user','','') NOT NULL DEFAULT 'user',
  `full_name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `phone` varchar(15) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `user_type`, `full_name`, `email`, `phone`, `password`, `created_at`) VALUES
(4, 'user', 'user8', 'user8@gmail.com', '9456220541', '$2y$10$kFlvmjuji7HirfC1h.khYOe2LoznoCRNA7PaW9QH2O9shaT.yeXJa', '2025-01-14 10:04:09'),
(5, 'admin', 'Admin', 'admin@gmail.com', '9456220545', '$2y$10$h5qBZFBksgSUNQhr9Az7UeSbxWgzZb7NTQHrLTlwxMe73a2/aiYHe', '2025-03-04 15:32:06'),
(6, 'admin', 'admin2', 'admin2@gmail.com', '9456220545', '$2y$10$bSyyC9pIur5w2q8MCSpL5uzJ9X6gMlKBqOux2.XdkyDnPJIatmPrC', '2025-03-04 15:35:15'),
(7, 'user', 'User1', 'user1@gmail.com', '9456220541', '$2y$10$hKykeRorJicvsyO.LpgxMuapoWfE1T1r71g3ykuqxv3PaiO8.5jDS', '2025-03-04 15:38:17'),
(8, 'admin', 'Mob', 'mobpyscho483@gmail.com', '8459965522', '$2y$10$2tHAVgxXR2pmPEyOdDOGeecBO84Rd6kg2IUhsmHuU55lZa8w3WJxy', '2025-03-05 18:04:20'),
(10, 'admin', 'Admin', 'Admin3@gmail.com', '8459625841', '$2y$10$pUjh44wbWFl0crkZjiI8neWbGLczYVZHlkV.Tw8I4h/bUP1OsMdxK', '2025-03-06 09:52:11');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `bookings`
--
ALTER TABLE `bookings`
  ADD PRIMARY KEY (`booking_id`),
  ADD KEY `event_name` (`event_name`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `events`
--
ALTER TABLE `events`
  ADD PRIMARY KEY (`event_id`),
  ADD KEY `created_by` (`created_by`),
  ADD KEY `name` (`name`);

--
-- Indexes for table `event_feedback`
--
ALTER TABLE `event_feedback`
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
-- AUTO_INCREMENT for table `bookings`
--
ALTER TABLE `bookings`
  MODIFY `booking_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=31;

--
-- AUTO_INCREMENT for table `events`
--
ALTER TABLE `events`
  MODIFY `event_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=41;

--
-- AUTO_INCREMENT for table `event_feedback`
--
ALTER TABLE `event_feedback`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `bookings`
--
ALTER TABLE `bookings`
  ADD CONSTRAINT `bookings_ibfk_1` FOREIGN KEY (`event_name`) REFERENCES `events` (`name`) ON DELETE CASCADE,
  ADD CONSTRAINT `bookings_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `events`
--
ALTER TABLE `events`
  ADD CONSTRAINT `events_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
