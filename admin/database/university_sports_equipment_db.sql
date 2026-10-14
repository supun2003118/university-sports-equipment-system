-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Sep 14, 2026 at 10:32 AM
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
-- Database: `university_sports_equipment_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `borrowings`
--

CREATE TABLE `borrowings` (
  `borrowing_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `issued_by` int(11) NOT NULL,
  `borrow_date` datetime NOT NULL DEFAULT current_timestamp(),
  `due_date` date NOT NULL,
  `return_date` datetime DEFAULT NULL,
  `status` enum('Active','Partially_Returned','Returned') NOT NULL DEFAULT 'Active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `borrowings`
--

INSERT INTO `borrowings` (`borrowing_id`, `student_id`, `issued_by`, `borrow_date`, `due_date`, `return_date`, `status`) VALUES
(4, 7, 2, '2026-08-18 20:38:59', '2026-08-13', '2026-08-20 20:12:28', 'Returned'),
(5, 9, 1, '2026-08-19 00:16:05', '2026-08-19', '2026-08-21 12:49:33', 'Returned'),
(6, 8, 2, '2026-08-19 00:55:58', '2026-08-19', '2026-08-20 20:10:16', 'Returned'),
(9, 8, 2, '2026-08-21 16:21:20', '2026-08-21', '2026-08-21 12:51:46', 'Returned');

-- --------------------------------------------------------

--
-- Table structure for table `borrowing_details`
--

CREATE TABLE `borrowing_details` (
  `borrowing_detail_id` int(11) NOT NULL,
  `borrowing_id` int(11) NOT NULL,
  `equipment_id` int(11) NOT NULL,
  `quantity_borrowed` int(11) NOT NULL,
  `quantity_returned` int(11) NOT NULL DEFAULT 0,
  `item_status` enum('Borrowed','Returned','Lost','Damaged') NOT NULL DEFAULT 'Borrowed',
  `condition_borrowed` varchar(50) NOT NULL,
  `condition_returned` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `borrowing_details`
--

INSERT INTO `borrowing_details` (`borrowing_detail_id`, `borrowing_id`, `equipment_id`, `quantity_borrowed`, `quantity_returned`, `item_status`, `condition_borrowed`, `condition_returned`) VALUES
(4, 4, 2, 1, 1, 'Returned', 'Good', 'Good'),
(5, 5, 2, 10, 10, 'Returned', 'Good', 'Good'),
(6, 6, 3, 5, 5, 'Returned', 'Good', 'Good'),
(9, 9, 4, 5, 5, 'Returned', 'Good', 'Good');

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `category_id` int(11) NOT NULL,
  `category_name` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`category_id`, `category_name`) VALUES
(6, 'Cricket'),
(7, 'Foodball'),
(5, 'Hockey'),
(9, 'Table Tennis'),
(8, 'Volleyball');

-- --------------------------------------------------------

--
-- Table structure for table `equipment`
--

CREATE TABLE `equipment` (
  `equipment_id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `equipment_name` varchar(100) NOT NULL,
  `total_quantity` int(11) NOT NULL,
  `available_quantity` int(11) NOT NULL,
  `condition_status` varchar(50) NOT NULL DEFAULT 'Good',
  `status` enum('Available','Unavailable') NOT NULL DEFAULT 'Available'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `equipment`
--

INSERT INTO `equipment` (`equipment_id`, `category_id`, `equipment_name`, `total_quantity`, `available_quantity`, `condition_status`, `status`) VALUES
(2, 5, 'Hockey stick', 30, 30, 'Good', 'Available'),
(3, 6, 'cricket bat', 30, 22, 'Good', 'Available'),
(4, 5, 'Hockey ball', 20, 20, 'Good', 'Available'),
(5, 6, 'Lether ball', 10, 10, 'Good', 'Available');

-- --------------------------------------------------------

--
-- Table structure for table `loss_records`
--

CREATE TABLE `loss_records` (
  `loss_id` int(11) NOT NULL,
  `borrowing_detail_id` int(11) NOT NULL,
  `lost_quantity` int(11) NOT NULL,
  `reported_date` datetime NOT NULL DEFAULT current_timestamp(),
  `description` text DEFAULT NULL,
  `status` enum('Pending','Resolved') NOT NULL DEFAULT 'Pending'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `students`
--

CREATE TABLE `students` (
  `student_id` int(11) NOT NULL,
  `registration_no` varchar(30) NOT NULL,
  `student_name` varchar(100) NOT NULL,
  `faculty` varchar(100) NOT NULL,
  `contact_no` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `students`
--

INSERT INTO `students` (`student_id`, `registration_no`, `student_name`, `faculty`, `contact_no`) VALUES
(7, 'ENT/2023/027', 'Dulara Kawshal', 'Technology', '0768907217'),
(8, 'ENT/2023/021', 'Nirash Dilanka', 'Technology', '0779116075'),
(9, 'BST/2023/068', 'Chamath Thilakarathne', 'Technology', '0754591894'),
(10, 'ITT/2023/048', 'Sasanka', 'Technology', '0726860530');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password_hash` varchar(100) NOT NULL,
  `role` enum('admin','counter_staff') NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `username`, `password_hash`, `role`, `full_name`, `status`) VALUES
(1, 'admin', 'admin123', 'admin', 'System Administrator', 'active'),
(2, 'staff', 'staff123', 'counter_staff', 'Sports Counter Staff', 'active');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `borrowings`
--
ALTER TABLE `borrowings`
  ADD PRIMARY KEY (`borrowing_id`),
  ADD KEY `fk_borrowing_user` (`issued_by`),
  ADD KEY `fk_borrowing_student` (`student_id`);

--
-- Indexes for table `borrowing_details`
--
ALTER TABLE `borrowing_details`
  ADD PRIMARY KEY (`borrowing_detail_id`),
  ADD KEY `fk_detail_equipment` (`equipment_id`),
  ADD KEY `fk_detail_borrowing` (`borrowing_id`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`category_id`),
  ADD UNIQUE KEY `category_name` (`category_name`);

--
-- Indexes for table `equipment`
--
ALTER TABLE `equipment`
  ADD PRIMARY KEY (`equipment_id`),
  ADD KEY `category_id` (`category_id`);

--
-- Indexes for table `loss_records`
--
ALTER TABLE `loss_records`
  ADD PRIMARY KEY (`loss_id`),
  ADD KEY `fk_loss_borrowing_detail` (`borrowing_detail_id`);

--
-- Indexes for table `students`
--
ALTER TABLE `students`
  ADD PRIMARY KEY (`student_id`),
  ADD UNIQUE KEY `registration_no` (`registration_no`);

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
-- AUTO_INCREMENT for table `borrowings`
--
ALTER TABLE `borrowings`
  MODIFY `borrowing_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `borrowing_details`
--
ALTER TABLE `borrowing_details`
  MODIFY `borrowing_detail_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `category_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `equipment`
--
ALTER TABLE `equipment`
  MODIFY `equipment_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `loss_records`
--
ALTER TABLE `loss_records`
  MODIFY `loss_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `students`
--
ALTER TABLE `students`
  MODIFY `student_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `borrowings`
--
ALTER TABLE `borrowings`
  ADD CONSTRAINT `fk_borrowing_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`student_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_borrowing_user` FOREIGN KEY (`issued_by`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `borrowing_details`
--
ALTER TABLE `borrowing_details`
  ADD CONSTRAINT `fk_detail_borrowing` FOREIGN KEY (`borrowing_id`) REFERENCES `borrowings` (`borrowing_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_detail_equipment` FOREIGN KEY (`equipment_id`) REFERENCES `equipment` (`equipment_id`);

--
-- Constraints for table `equipment`
--
ALTER TABLE `equipment`
  ADD CONSTRAINT `equipment_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`category_id`);

--
-- Constraints for table `loss_records`
--
ALTER TABLE `loss_records`
  ADD CONSTRAINT `fk_loss_borrowing_detail` FOREIGN KEY (`borrowing_detail_id`) REFERENCES `borrowing_details` (`borrowing_detail_id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

/*Add dummy data to the students table*/

INSERT INTO students (registration_no, student_name, faculty, contact_no) VALUES
('STU2021001', 'Amal Gunawardena',    'Faculty of Engineering',        '0711234567'),
('STU2021002', 'Sachini Weerasinghe', 'Faculty of Science',            '0722345678'),
('STU2021003', 'Kasun Rajapaksha',    'Faculty of Engineering',        '0733456789'),
('STU2022004', 'Nethmi Herath',       'Faculty of Medicine',           '0744567890'),
('STU2022005', 'Tharindu Perera',     'Faculty of Science',            '0755678901'),
('STU2022006', 'Ishara Dissanayake',  'Faculty of Arts',               '0766789012'),
('STU2023007', 'Piumi Karunarathne',  'Faculty of Management',         '0777890123'),
('STU2023008', 'Dilan Madushanka',    'Faculty of Engineering',        '0788901234'),
('STU2023009', 'Rashmi Silva',        'Faculty of Medicine',           '0799012345'),
('STU2024010', 'Chathura Wijesinghe', 'Faculty of Applied Sciences',   '0700123456'),
('STU2024011', 'Hasini Abeysekara',   'Faculty of Arts',               '0711239876'),
('STU2024012', 'Nuwan Thushara',      'Faculty of Management',         '0722348765');

- 3. CATEGORIES
-- ============================================
INSERT INTO categories (category_name) VALUES
('Cricket'),
('Badminton'),
('Basketball'),
('Volleyball'),
('Table Tennis'),
('Athletics'),
('Football'),
('Tennis');

-- ============================================
-- 4. EQUIPMENT
-- ============================================
INSERT INTO equipment (category_id, equipment_name, total_quantity, available_quantity, condition_status, status) VALUES
-- Cricket (category_id = 1)
(1, 'Cricket Bat (English Willow)', 15, 12, 'Good',      'Available'),
(1, 'Cricket Ball (Leather)',       40, 35, 'Good',      'Available'),
(1, 'Wicket Keeping Gloves',         6,  5, 'Good',      'Available'),
(1, 'Batting Pads',                 12, 10, 'Good',      'Available'),
(1, 'Cricket Helmet',                8,  7, 'Fair',      'Available'),

-- Badminton (category_id = 2)
(2, 'Badminton Racket (Yonex)',     20, 16, 'Good',      'Available'),
(2, 'Shuttlecock (Plastic)',        60, 45, 'Good',      'Available'),
(2, 'Badminton Net',                 5,  4, 'Good',      'Available'),

-- Basketball (category_id = 3)
(3, 'Basketball (Size 7)',          10,  8, 'Good',      'Available'),
(3, 'Basketball (Size 6)',           8,  6, 'Good',      'Available'),
(3, 'Basketball Pump',               3,  2, 'Good',      'Available'),

-- Volleyball (category_id = 4)
(4, 'Volleyball (Leather)',         12, 10, 'Good',      'Available'),
(4, 'Volleyball Net',                4,  3, 'Fair',      'Available'),

-- Table Tennis (category_id = 5)
(5, 'Table Tennis Racket',          16, 14, 'Good',      'Available'),
(5, 'Table Tennis Ball (Pack of 6)',20, 18, 'Good',      'Available'),
(5, 'Table Tennis Net Set',          5,  4, 'Good',      'Available'),

-- Athletics (category_id = 6)
(6, 'Starting Block',                6,  5, 'Good',      'Available'),
(6, 'Shot Put (5kg)',                4,  4, 'Good',      'Available'),
(6, 'Discus Throw',                  3,  2, 'Fair',      'Available'),
(6, 'Javelin (800g)',                4,  3, 'Good',      'Available'),

-- Football (category_id = 7)
(7, 'Football (Size 5)',            15, 12, 'Good',      'Available'),
(7, 'Goalkeeper Gloves',             6,  5, 'Good',      'Available'),
(7, 'Football Net',                  4,  3, 'Good',      'Available'),

-- Tennis (category_id = 8)
(8, 'Tennis Racket',                10,  8, 'Good',      'Available'),
(8, 'Tennis Ball (Pack of 3)',      25, 20, 'Good',      'Available'),
(8, 'Tennis Net',                    3,  2, 'Fair',      'Unavailable');  -- under repair

-- ============================================
-- 5. BORROWINGS
-- ============================================
-- issued_by references users(user_id): 3=counter1, 4=counter2, 5=counter3
INSERT INTO borrowings (student_id, issued_by, borrow_date, due_date, return_date, status) VALUES
-- 1: Fully returned
(1,  3, '2025-01-10 09:15:00', '2025-01-17', '2025-01-16 14:30:00', 'Returned'),
-- 2: Fully returned
(2,  3, '2025-01-12 10:00:00', '2025-01-19', '2025-01-18 11:45:00', 'Returned'),
-- 3: Active (overdue)
(3,  4, '2025-02-01 11:30:00', '2025-02-08', NULL,                  'Active'),
-- 4: Partially returned
(4,  3, '2025-02-05 14:00:00', '2025-02-12', NULL,                  'Partially_Returned'),
-- 5: Fully returned
(5,  4, '2025-02-10 08:45:00', '2025-02-17', '2025-02-15 16:20:00', 'Returned'),
-- 6: Active
(6,  3, '2025-03-01 09:00:00', '2025-03-08', NULL,                  'Active'),
-- 7: Partially returned
(7,  5, '2025-03-03 13:20:00', '2025-03-10', NULL,                  'Partially_Returned'),
-- 8: Active
(8,  3, '2025-03-05 10:10:00', '2025-03-12', NULL,                  'Active'),
-- 9: Fully returned
(9,  4, '2025-03-07 15:00:00', '2025-03-14', '2025-03-13 09:30:00', 'Returned'),
-- 10: Active
(10, 3, '2025-03-10 11:00:00', '2025-03-17', NULL,                  'Active'),
-- 11: Partially returned
(11, 5, '2025-03-12 09:40:00', '2025-03-19', NULL,                  'Partially_Returned'),
-- 12: Active
(12, 4, '2025-03-15 14:15:00', '2025-03-22', NULL,                  'Active');

-- ============================================
-- 6. BORROWING DETAILS
-- ============================================
INSERT INTO borrowing_details 
(borrowing_id, equipment_id, quantity_borrowed, quantity_returned, item_status, condition_borrowed, condition_returned) VALUES
-- Borrowing 1 (Returned)
(1, 1,  1, 1, 'Returned', 'Good', 'Good'),
(1, 2,  2, 2, 'Returned', 'Good', 'Good'),

-- Borrowing 2 (Returned)
(2, 6,  2, 2, 'Returned', 'Good', 'Good'),
(2, 7,  6, 6, 'Returned', 'Good', 'Good'),

-- Borrowing 3 (Active - overdue)
(3, 9,  1, 0, 'Borrowed', 'Good', NULL),
(3, 10, 1, 0, 'Borrowed', 'Good', NULL),

-- Borrowing 4 (Partially returned)
(4, 1,  2, 1, 'Borrowed', 'Good', 'Good'),
(4, 2,  4, 0, 'Borrowed', 'Good', NULL),
(4, 4,  2, 2, 'Returned', 'Good', 'Good'),

-- Borrowing 5 (Returned)
(5, 11, 1, 1, 'Returned', 'Good', 'Good'),
(5, 12, 1, 1, 'Returned', 'Good', 'Good'),

-- Borrowing 6 (Active)
(6, 13, 2, 0, 'Borrowed', 'Good', NULL),
(6, 14, 1, 0, 'Borrowed', 'Good', NULL),

-- Borrowing 7 (Partially returned)
(7, 6,  3, 2, 'Borrowed', 'Good', 'Good'),
(7, 7,  6, 3, 'Borrowed', 'Good', 'Good'),
(7, 8,  1, 1, 'Returned', 'Good', 'Good'),

-- Borrowing 8 (Active)
(8, 18, 1, 0, 'Borrowed', 'Good', NULL),
(8, 19, 1, 0, 'Borrowed', 'Fair', NULL),

-- Borrowing 9 (Returned)
(9, 21, 2, 2, 'Returned', 'Good', 'Good'),
(9, 22, 1, 1, 'Returned', 'Good', 'Good'),

-- Borrowing 10 (Active)
(10, 15, 2, 0, 'Borrowed', 'Good', NULL),
(10, 16, 6, 0, 'Borrowed', 'Good', NULL),

-- Borrowing 11 (Partially returned)
(11, 24, 1, 0, 'Borrowed', 'Good', NULL),
(11, 25, 3, 0, 'Borrowed', 'Good', NULL),

-- Borrowing 12 (Active)
(12, 22, 2, 0, 'Borrowed', 'Good', NULL),
(12, 23, 1, 0, 'Borrowed', 'Good', NULL);

-- ============================================
-- 7. LOSS RECORDS
-- ============================================
-- borrowing_detail_id references borrowing_details
INSERT INTO loss_records (borrowing_detail_id, lost_quantity, reported_date, description, status) VALUES
-- Badminton shuttlecocks lost (detail 15 from borrowing 7)
(15, 2, '2025-03-16 10:30:00', 'Two shuttlecocks lost during practice match at indoor stadium.', 'Pending'),
-- Cricket ball lost (detail 8 from borrowing 4)
(8,  1, '2025-02-20 16:45:00', 'Cricket ball lost over the boundary fence during practice.',   'Resolved'),
-- Tennis ball lost (detail 24 from borrowing 11)
(24, 1, '2025-03-20 11:15:00', 'Tennis ball lost during evening practice session.',           'Pending');