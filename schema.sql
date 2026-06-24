-- Creative School Database Schema & Seed Data
-- Generated: 2026-06-22 19:26:25

CREATE DATABASE IF NOT EXISTS `creative_school_db`;
USE `creative_school_db`;

SET FOREIGN_KEY_CHECKS = 0;

-- --------------------------------------------------------
-- Table structure for table `admins`
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `admins` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `temp_password` varchar(255) DEFAULT NULL,
  `first_login_changed` tinyint(1) DEFAULT 0,
  `failed_attempts` int(11) DEFAULT 0,
  `lockout_until` datetime DEFAULT NULL,
  `email` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB  DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table `admins`

INSERT INTO `admins` (`id`, `username`, `password`, `temp_password`, `first_login_changed`, `failed_attempts`, `lockout_until`, `email`, `created_at`) VALUES (1, 'admin', '$2y$10$aNL3RzmAekF0uBcO.b98LeVctrG2bfzEdpZvRWKdPZMb0Y4jVORyW', 'admin123', 0, 0, NULL, 'admin@creativebanta.edu', '2026-06-14 09:14:36') ON DUPLICATE KEY UPDATE id=id;
INSERT INTO `admins` (`id`, `username`, `password`, `temp_password`, `first_login_changed`, `failed_attempts`, `lockout_until`, `email`, `created_at`) VALUES (2, 'superadmin', '$2y$10$tIBVtIUDVlkYi/bCn7KIRuWDDvHNuMEkstSSAu9QMUYfPiQwHQsM.', 'admin123', 0, 0, NULL, 'superadmin@creativebanta.edu', '2026-06-22 22:56:18') ON DUPLICATE KEY UPDATE id=id;

-- --------------------------------------------------------
-- Table structure for table `classes`
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `classes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(50) NOT NULL,
  `display_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `classes` (`name`, `display_order`, `is_active`) VALUES
('Play Group', 1, 1),
('Pre-Nursery', 2, 1),
('Nursery', 3, 1),
('LKG', 4, 1),
('UKG', 5, 1),
('Class 1', 6, 1),
('Class 2', 7, 1),
('Class 3', 8, 1),
('Class 4', 9, 1),
('Class 5', 10, 1)
ON DUPLICATE KEY UPDATE display_order=VALUES(display_order);

-- --------------------------------------------------------
-- Table structure for table `notifications`
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `notifications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `type` varchar(30) NOT NULL DEFAULT 'general',
  `message` text NOT NULL,
  `link` varchar(255) DEFAULT NULL,
  `target_role` varchar(20) NOT NULL DEFAULT 'all',
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_role_read` (`target_role`, `is_read`),
  KEY `idx_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Table structure for table `admissions`
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `admissions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `application_no` varchar(50) NOT NULL,
  `name` varchar(100) NOT NULL,
  `class` varchar(50) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `father_name` varchar(100) DEFAULT NULL,
  `mother_name` varchar(100) DEFAULT NULL,
  `whatsapp_no` varchar(20) DEFAULT NULL,
  `aadhar_no` varchar(20) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `status` enum('pending','approved','rejected','waiting list') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `admission_no` varchar(50) DEFAULT NULL,
  `admission_date` date DEFAULT NULL,
  `session` varchar(20) DEFAULT NULL,
  `gender` varchar(15) DEFAULT NULL,
  `dob` date DEFAULT NULL,
  `age` int(11) DEFAULT NULL,
  `category` varchar(30) DEFAULT NULL,
  `religion` varchar(50) DEFAULT NULL,
  `father_education` varchar(150) DEFAULT NULL,
  `father_occupation` varchar(150) DEFAULT NULL,
  `father_phone` varchar(20) DEFAULT NULL,
  `mother_education` varchar(150) DEFAULT NULL,
  `mother_phone` varchar(20) DEFAULT NULL,
  `village_area` varchar(150) DEFAULT NULL,
  `post_office` varchar(100) DEFAULT NULL,
  `police_station` varchar(100) DEFAULT NULL,
  `district` varchar(100) DEFAULT NULL,
  `state` varchar(100) DEFAULT NULL,
  `pin_code` varchar(15) DEFAULT NULL,
  `prev_school_name` varchar(150) DEFAULT NULL,
  `prev_class` varchar(50) DEFAULT NULL,
  `prev_tc_no` varchar(50) DEFAULT NULL,
  `doc_photo` varchar(255) DEFAULT NULL,
  `doc_aadhaar` varchar(255) DEFAULT NULL,
  `doc_birth_cert` varchar(255) DEFAULT NULL,
  `doc_tc` varchar(255) DEFAULT NULL,
  `doc_caste` varchar(255) DEFAULT NULL,
  `blood_group` varchar(10) DEFAULT NULL,
  `roll_no` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `application_no` (`application_no`)
) ENGINE=InnoDB  DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table `admissions`


-- --------------------------------------------------------
-- Table structure for table `admit_cards`
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `admit_cards` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `exam_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `generated_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_admit` (`exam_id`,`student_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Table structure for table `attendance_records`
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `attendance_records` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `student_id` int(11) NOT NULL,
  `class` varchar(50) NOT NULL,
  `date` date NOT NULL,
  `status` enum('present','absent','late') DEFAULT 'present',
  `marked_by_teacher_id` int(11) DEFAULT NULL,
  `marked_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_attendance` (`student_id`,`date`)
) ENGINE=InnoDB  DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table `attendance_records`


-- --------------------------------------------------------
-- Table structure for table `bus_routes`
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `bus_routes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `bus_id` int(11) NOT NULL,
  `route_name` varchar(120) NOT NULL,
  `start_stop` varchar(120) DEFAULT NULL,
  `end_stop` varchar(120) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB  DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table `bus_routes`


-- --------------------------------------------------------
-- Table structure for table `bus_vehicles`
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `bus_vehicles` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `bus_label` varchar(50) DEFAULT NULL,
  `plate_no` varchar(30) DEFAULT NULL,
  `driver_name` varchar(100) DEFAULT 'Michael Schumacher',
  `driver_phone` varchar(20) DEFAULT '555-9988',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB  DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table `bus_vehicles`


-- --------------------------------------------------------
-- Table structure for table `enquiries`
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `enquiries` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `subject` varchar(150) NOT NULL,
  `message` text NOT NULL,
  `status` enum('unread','read','replied') DEFAULT 'unread',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB  DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table `enquiries`


-- --------------------------------------------------------
-- Table structure for table `exam_results`
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `exam_results` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `exam_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `marks` decimal(6,2) DEFAULT NULL,
  `grade` varchar(10) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_exam_result` (`exam_id`,`student_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Table structure for table `exams`
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `exams` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `class` varchar(50) NOT NULL,
  `exam_name` varchar(120) NOT NULL,
  `exam_date` date DEFAULT NULL,
  `created_by_teacher_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_exam` (`class`,`exam_name`,`exam_date`)
) ENGINE=InnoDB  DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table `exams`


-- --------------------------------------------------------
-- Table structure for table `fee_assignments`
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `fee_assignments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `student_id` int(11) NOT NULL,
  `fee_head_id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `due_date` date DEFAULT NULL,
  `status` enum('due','partial','paid','cancelled') DEFAULT 'due',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB  DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table `fee_assignments`


-- --------------------------------------------------------
-- Table structure for table `fee_heads`
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `fee_heads` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(120) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_fee_head_name` (`name`)
) ENGINE=InnoDB  DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table `fee_heads`

INSERT INTO `fee_heads` (`id`, `name`, `description`, `created_at`) VALUES (1, 'Admission Fee', 'One-time admission charge for the academic session', '2026-06-21 23:22:51') ON DUPLICATE KEY UPDATE id=id;
INSERT INTO `fee_heads` (`id`, `name`, `description`, `created_at`) VALUES (2, 'Tuition Fee (Q1)', 'First Quarter Tuition Fee (April - June)', '2026-06-21 23:22:51') ON DUPLICATE KEY UPDATE id=id;
INSERT INTO `fee_heads` (`id`, `name`, `description`, `created_at`) VALUES (3, 'Tuition Fee (Q2)', 'Second Quarter Tuition Fee (July - September)', '2026-06-21 23:22:51') ON DUPLICATE KEY UPDATE id=id;
INSERT INTO `fee_heads` (`id`, `name`, `description`, `created_at`) VALUES (4, 'Activity & Sports Fee', 'Charges for school activities, sports day, and crafts', '2026-06-21 23:22:51') ON DUPLICATE KEY UPDATE id=id;
INSERT INTO `fee_heads` (`id`, `name`, `description`, `created_at`) VALUES (5, 'Transport Fee', 'Monthly bus commute charges', '2026-06-21 23:22:51') ON DUPLICATE KEY UPDATE id=id;

-- --------------------------------------------------------
-- Table structure for table `fee_payments`
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `fee_payments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `fee_assignment_id` int(11) NOT NULL,
  `paid_amount` decimal(10,2) NOT NULL,
  `payment_method` varchar(40) DEFAULT 'online',
  `transaction_ref` varchar(120) DEFAULT NULL,
  `receipt_file_path` varchar(255) DEFAULT NULL,
  `paid_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB  DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table `fee_payments`


-- --------------------------------------------------------
-- Table structure for table `gallery`
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `gallery` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(150) NOT NULL,
  `image_path` varchar(255) NOT NULL,
  `category` varchar(50) DEFAULT 'General',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB  DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table `gallery`


-- --------------------------------------------------------
-- Table structure for table `gps_tracks`
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `gps_tracks` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `bus_id` int(11) NOT NULL,
  `latitude` decimal(10,7) NOT NULL,
  `longitude` decimal(10,7) NOT NULL,
  `tracked_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Table structure for table `homework`
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `homework` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `class` varchar(50) NOT NULL,
  `subject` varchar(100) NOT NULL,
  `title` varchar(200) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `assigned_by_teacher_id` int(11) DEFAULT NULL,
  `due_date` date DEFAULT NULL,
  `attachment_path` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB  DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table `homework`


-- --------------------------------------------------------
-- Table structure for table `homework_submissions`
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `homework_submissions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `homework_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `submitted_file_path` varchar(255) DEFAULT NULL,
  `submitted_text` text DEFAULT NULL,
  `submitted_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB  DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table `homework_submissions`


-- --------------------------------------------------------
-- Table structure for table `library_items`
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `library_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(200) NOT NULL,
  `item_type` enum('ebook','pdf','link') DEFAULT 'pdf',
  `class` varchar(50) DEFAULT NULL,
  `subject` varchar(100) DEFAULT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `external_url` varchar(255) DEFAULT NULL,
  `uploaded_by_teacher_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB  DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table `library_items`


-- --------------------------------------------------------
-- Table structure for table `message_threads`
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `message_threads` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `parent_id` int(11) NOT NULL,
  `teacher_id` int(11) NOT NULL,
  `student_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_thread` (`parent_id`,`teacher_id`,`student_id`)
) ENGINE=InnoDB  DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table `message_threads`


-- --------------------------------------------------------
-- Table structure for table `messages`
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `messages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `thread_id` int(11) NOT NULL,
  `sender_role` enum('parent','teacher','admin') NOT NULL,
  `sender_id` int(11) DEFAULT NULL,
  `content` text NOT NULL,
  `sent_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `read_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB  DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table `messages`


-- --------------------------------------------------------
-- Table structure for table `notices`
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `notices` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `content` text NOT NULL,
  `image_path` varchar(255) DEFAULT NULL,
  `is_pinned` tinyint(4) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB  DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table `notices`


-- --------------------------------------------------------
-- Table structure for table `parent_accounts`
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `parent_accounts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `parent_name` varchar(120) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `temp_password` varchar(255) DEFAULT NULL,
  `first_login_changed` tinyint(1) DEFAULT 0,
  `failed_attempts` int(11) DEFAULT 0,
  `lockout_until` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB  DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table `parent_accounts`


-- --------------------------------------------------------
-- Table structure for table `parent_students`
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `parent_students` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `parent_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `relation` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_parent_student` (`parent_id`,`student_id`)
) ENGINE=InnoDB  DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table `parent_students`


-- --------------------------------------------------------
-- Table structure for table `ptm_bookings`
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `ptm_bookings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `parent_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `teacher_id` int(11) NOT NULL,
  `booking_date` date NOT NULL,
  `booking_time` varchar(20) NOT NULL,
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `remarks` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `parent_id` (`parent_id`),
  KEY `student_id` (`student_id`),
  KEY `teacher_id` (`teacher_id`),
  CONSTRAINT `ptm_bookings_ibfk_1` FOREIGN KEY (`parent_id`) REFERENCES `parent_accounts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `ptm_bookings_ibfk_2` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
  CONSTRAINT `ptm_bookings_ibfk_3` FOREIGN KEY (`teacher_id`) REFERENCES `teacher_accounts` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB  DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table `ptm_bookings`


-- --------------------------------------------------------
-- Table structure for table `results`
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `results` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `student_id` int(11) NOT NULL,
  `term` varchar(50) NOT NULL,
  `marks_json` text NOT NULL,
  `total_marks` int(11) NOT NULL,
  `percentage` decimal(5,2) NOT NULL,
  `grade` varchar(10) NOT NULL,
  `status` enum('pass','fail') NOT NULL DEFAULT 'pass',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `student_id` (`student_id`),
  CONSTRAINT `results_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB  DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table `results`


-- --------------------------------------------------------
-- Table structure for table `settings`
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `settings` (
  `id` int(11) NOT NULL,
  `school_name` varchar(150) NOT NULL,
  `school_email` varchar(100) NOT NULL,
  `school_phone` varchar(20) NOT NULL,
  `school_address` text NOT NULL,
  `about_summary` text NOT NULL,
  `facebook_url` varchar(255) DEFAULT NULL,
  `twitter_url` varchar(255) DEFAULT NULL,
  `youtube_url` varchar(255) DEFAULT NULL,
  `logo_path` varchar(255) DEFAULT NULL,
  `stamp_path` varchar(255) DEFAULT NULL,
  `signature_path` varchar(255) DEFAULT NULL,
  `footer_quote` varchar(255) DEFAULT '"Learn well today, live well tomorrow"',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table `settings`

INSERT INTO `settings` (`id`, `school_name`, `school_email`, `school_phone`, `school_address`, `about_summary`, `facebook_url`, `twitter_url`, `youtube_url`, `logo_path`, `stamp_path`, `signature_path`, `footer_quote`) VALUES (1, 'CREATIVE NURSERY', 'info@mpce.org.in', 7488217032, 'Main Road Banta, Silli, Ranchi', 'Run & managed by DISHA trust of education. Creative Nursery provides a supportive, stimulating environment that fosters intellectual curiosity and personal growth.', 'https://facebook.com', 'https://twitter.com', 'https://youtube.com', '', NULL, NULL, '\"Learn well today, live well tomorrow\"') ON DUPLICATE KEY UPDATE id=id;

-- --------------------------------------------------------
-- Table structure for table `staff`
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `staff` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `designation` varchar(100) NOT NULL,
  `qualification` varchar(150) NOT NULL,
  `image_path` varchar(255) NOT NULL,
  `display_order` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB  DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table `staff`


-- --------------------------------------------------------
-- Table structure for table `student_accounts`
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `student_accounts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `student_id` int(11) NOT NULL,
  `username` varchar(50) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `temp_password` varchar(255) DEFAULT NULL,
  `first_login_changed` tinyint(1) DEFAULT 0,
  `failed_attempts` int(11) DEFAULT 0,
  `lockout_until` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_student_login` (`student_id`)
) ENGINE=InnoDB  DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table `student_accounts`


-- --------------------------------------------------------
-- Table structure for table `student_bus_map`
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `student_bus_map` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `student_id` int(11) NOT NULL,
  `bus_id` int(11) NOT NULL,
  `stop_name` varchar(120) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_student_bus` (`student_id`,`bus_id`)
) ENGINE=InnoDB  DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table `student_bus_map`


-- --------------------------------------------------------
-- Table structure for table `students`
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `students` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `roll_no` varchar(50) NOT NULL,
  `student_id` varchar(50) UNIQUE DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `class` varchar(50) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `father_name` varchar(100) DEFAULT NULL,
  `mother_name` varchar(100) DEFAULT NULL,
  `whatsapp_no` varchar(20) DEFAULT NULL,
  `aadhar_no` varchar(20) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `photo_path` varchar(255) DEFAULT NULL,
  `session` varchar(50) DEFAULT '2026-2027',
  `blood_group` varchar(10) DEFAULT 'O+',
  `admission_no` varchar(50) DEFAULT NULL,
  `admission_date` date DEFAULT NULL,
  `gender` varchar(15) DEFAULT NULL,
  `dob` date DEFAULT NULL,
  `age` int(11) DEFAULT NULL,
  `category` varchar(30) DEFAULT NULL,
  `religion` varchar(50) DEFAULT NULL,
  `father_education` varchar(150) DEFAULT NULL,
  `father_occupation` varchar(150) DEFAULT NULL,
  `father_phone` varchar(20) DEFAULT NULL,
  `mother_education` varchar(150) DEFAULT NULL,
  `mother_phone` varchar(20) DEFAULT NULL,
  `village_area` varchar(150) DEFAULT NULL,
  `post_office` varchar(100) DEFAULT NULL,
  `police_station` varchar(100) DEFAULT NULL,
  `district` varchar(100) DEFAULT NULL,
  `state` varchar(100) DEFAULT NULL,
  `pin_code` varchar(15) DEFAULT NULL,
  `prev_school_name` varchar(150) DEFAULT NULL,
  `prev_class` varchar(50) DEFAULT NULL,
  `prev_tc_no` varchar(50) DEFAULT NULL,
  `doc_photo` varchar(255) DEFAULT NULL,
  `doc_aadhaar` varchar(255) DEFAULT NULL,
  `doc_birth_cert` varchar(255) DEFAULT NULL,
  `doc_tc` varchar(255) DEFAULT NULL,
  `doc_caste` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `roll_no` (`roll_no`)
) ENGINE=InnoDB  DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table `students`


-- --------------------------------------------------------
-- Table structure for table `teacher_accounts`
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `teacher_accounts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `teacher_name` varchar(120) NOT NULL,
  `employee_id` varchar(50) UNIQUE DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `temp_password` varchar(255) DEFAULT NULL,
  `first_login_changed` tinyint(1) DEFAULT 0,
  `failed_attempts` int(11) DEFAULT 0,
  `lockout_until` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB  DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table `teacher_accounts`


-- --------------------------------------------------------
-- Table structure for table `teacher_classes`
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `teacher_classes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `teacher_id` int(11) NOT NULL,
  `class` varchar(50) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_teacher_class` (`teacher_id`,`class`)
) ENGINE=InnoDB  DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table `teacher_classes`


-- --------------------------------------------------------
-- Table structure for table `timetable_slots`
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `timetable_slots` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `timetable_id` int(11) NOT NULL,
  `day_of_week` varchar(20) NOT NULL,
  `period_no` int(11) NOT NULL,
  `subject` varchar(100) NOT NULL,
  `teacher_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_slot` (`timetable_id`,`day_of_week`,`period_no`)
) ENGINE=InnoDB  DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table `timetable_slots`


-- --------------------------------------------------------
-- Table structure for table `timetables`
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `timetables` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `class` varchar(50) NOT NULL,
  `academic_year` varchar(20) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_tt_class_year` (`class`,`academic_year`)
) ENGINE=InnoDB  DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table `timetables`


-- --------------------------------------------------------
-- Table structure for table `remember_tokens`
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `remember_tokens` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_type` enum('admin','teacher','parent','student') NOT NULL,
  `user_id` int(11) NOT NULL,
  `selector` varchar(255) NOT NULL,
  `token_hash` varchar(255) NOT NULL,
  `expires_at` datetime NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_selector` (`selector`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Table structure for table `login_audit_logs`
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `login_audit_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(100) NOT NULL,
  `role` varchar(50) NOT NULL,
  `status` varchar(20) NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `user_agent` text DEFAULT NULL,
  `attempted_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

SET FOREIGN_KEY_CHECKS = 1;
