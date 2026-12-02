-- Database Backup before Pakistani School System Upgrade
-- Generated at: 2026-11-30 10:21:00

CREATE DATABASE IF NOT EXISTS `school_management_system` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `school_management_system`;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `announcements`;
CREATE TABLE `announcements` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(200) NOT NULL,
  `content` text NOT NULL,
  `target_role` enum('all','teacher','student','parent') NOT NULL DEFAULT 'all',
  `start_date` date NOT NULL,
  `expiry_date` date NOT NULL,
  `created_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `announcements_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `announcements` (`id`, `title`, `content`, `target_role`, `start_date`, `expiry_date`, `created_by`, `created_at`) VALUES
('2', 'Parent-Teacher Meeting (PTM) Notification', 'The First Term Parent-Teacher meeting will take place this Saturday from 9:00 AM to 1:00 PM. All parents are requested to attend.', 'parent', '2026-11-11', '2026-11-18', '1', '2026-11-11 11:16:18'),
('3', 'Faculty Curriculum Review Meeting', 'All department heads and teaching staff are requested to assemble in the Conference Room at 3:00 PM for the quarterly curriculum assessment.', 'teacher', '2026-11-11', '2026-11-14', '1', '2026-11-11 11:16:18');

DROP TABLE IF EXISTS `attendance`;
CREATE TABLE `attendance` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `student_id` int(11) NOT NULL,
  `class_id` int(11) NOT NULL,
  `section_id` int(11) NOT NULL,
  `attendance_date` date NOT NULL,
  `status` enum('Present','Absent','Late','Leave') NOT NULL DEFAULT 'Present',
  `remarks` varchar(255) DEFAULT NULL,
  `recorded_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_student_attendance_date` (`student_id`,`attendance_date`),
  KEY `section_id` (`section_id`),
  KEY `idx_attendance_query` (`class_id`,`section_id`,`attendance_date`),
  CONSTRAINT `attendance_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
  CONSTRAINT `attendance_ibfk_2` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `attendance_ibfk_3` FOREIGN KEY (`section_id`) REFERENCES `sections` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `attendance` (`id`, `student_id`, `class_id`, `section_id`, `attendance_date`, `status`, `remarks`, `recorded_by`, `created_at`) VALUES
('1', '1', '9', '1', '2026-11-11', 'Present', 'On time', '10', '2026-11-11 11:16:18'),
('2', '2', '9', '1', '2026-11-11', 'Present', 'On time', '10', '2026-11-11 11:16:18'),
('3', '3', '9', '1', '2026-11-11', 'Present', 'Late by 15 mins', '10', '2026-11-11 11:16:18'),
('4', '1', '9', '1', '2026-11-10', 'Present', 'On time', '2', '2026-11-11 11:16:18'),
('5', '2', '9', '1', '2026-11-10', 'Present', 'On time', '2', '2026-11-11 11:16:18'),
('6', '3', '9', '1', '2026-11-10', 'Absent', 'Sick leave approved', '2', '2026-11-11 11:16:18');

DROP TABLE IF EXISTS `classes`;
CREATE TABLE `classes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `class_name` varchar(50) NOT NULL,
  `numeric_level` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `classes` (`id`, `class_name`, `numeric_level`, `created_at`) VALUES
('1', 'Grade 1', '1', '2026-11-11 11:16:18'),
('2', 'Grade 2', '2', '2026-11-11 11:16:18'),
('3', 'Grade 3', '3', '2026-11-11 11:16:18'),
('4', 'Grade 4', '4', '2026-11-11 11:16:18'),
('5', 'Grade 5', '5', '2026-11-11 11:16:18'),
('6', 'Grade 6', '6', '2026-11-11 11:16:18'),
('7', 'Grade 7', '7', '2026-11-11 11:16:18'),
('8', 'Grade 8', '8', '2026-11-11 11:16:18'),
('9', 'Grade 9', '9', '2026-11-11 11:16:18'),
('10', 'Grade 10', '10', '2026-11-11 11:16:18'),
('11', 'Prep', '0', '2026-11-30 00:13:15'),
('12', 'Playgroup', '-1', '2026-11-30 00:13:15'),
('13', 'Nursery', '0', '2026-11-30 00:13:15'),
('14', 'Prep', '0', '2026-11-30 00:13:39'),
('15', 'Playgroup', '-1', '2026-11-30 00:13:39'),
('16', 'Nursery', '0', '2026-11-30 00:13:39');

DROP TABLE IF EXISTS `exam_subjects`;
CREATE TABLE `exam_subjects` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `exam_id` int(11) NOT NULL,
  `class_id` int(11) NOT NULL,
  `subject_id` int(11) NOT NULL,
  `exam_date` date NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `max_marks` decimal(5,2) NOT NULL DEFAULT 100.00,
  `pass_marks` decimal(5,2) NOT NULL DEFAULT 33.00,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_exam_class_subject` (`exam_id`,`class_id`,`subject_id`),
  KEY `class_id` (`class_id`),
  KEY `subject_id` (`subject_id`),
  CONSTRAINT `exam_subjects_ibfk_1` FOREIGN KEY (`exam_id`) REFERENCES `examinations` (`id`) ON DELETE CASCADE,
  CONSTRAINT `exam_subjects_ibfk_2` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `exam_subjects_ibfk_3` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `exam_subjects` (`id`, `exam_id`, `class_id`, `subject_id`, `exam_date`, `start_time`, `end_time`, `max_marks`, `pass_marks`) VALUES
('1', '1', '9', '1', '2026-10-12', '09:00:00', '12:00:00', '100.00', '33.00'),
('2', '1', '9', '2', '2026-10-14', '09:00:00', '12:00:00', '100.00', '33.00'),
('3', '1', '9', '5', '2026-10-16', '09:00:00', '12:00:00', '100.00', '33.00');

DROP TABLE IF EXISTS `examinations`;
CREATE TABLE `examinations` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `exam_name` varchar(100) NOT NULL,
  `exam_type` varchar(50) NOT NULL,
  `session_year` varchar(20) NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `is_published` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `examinations` (`id`, `exam_name`, `exam_type`, `session_year`, `start_date`, `end_date`, `is_published`, `created_at`) VALUES
('1', 'Mid-Term Examinations 2026', 'Term Exam', '2026-2027', '2026-10-10', '2026-10-25', '1', '2026-11-11 11:16:18'),
('2', 'Final Annual Examinations 2026', 'Annual', '2026-2027', '2026-12-05', '2026-12-20', '0', '2026-11-11 11:16:18'),
('3', 'Mid-Term', 'Term Exam', '2026-2027', '2026-10-10', '2026-10-25', '1', '2026-11-30 00:13:16'),
('4', 'Mid-Term', 'Term Exam', '2026-2027', '2026-10-10', '2026-10-25', '1', '2026-11-30 00:13:39');

DROP TABLE IF EXISTS `fee_structures`;
CREATE TABLE `fee_structures` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `class_id` int(11) NOT NULL,
  `fee_title` varchar(100) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `class_id` (`class_id`),
  CONSTRAINT `fee_structures_ibfk_1` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `fee_structures` (`id`, `class_id`, `fee_title`, `amount`, `created_at`) VALUES
('1', '9', 'Monthly Tuition Fee', '12500.00', '2026-11-11 11:16:18'),
('2', '10', 'Monthly Tuition Fee', '14000.00', '2026-11-11 11:16:18'),
('3', '8', 'Monthly Tuition Fee', '11000.00', '2026-11-11 11:16:18');

DROP TABLE IF EXISTS `fees`;
CREATE TABLE `fees` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `student_id` int(11) NOT NULL,
  `fee_structure_id` int(11) DEFAULT NULL,
  `fee_title` varchar(100) NOT NULL,
  `month` varchar(20) NOT NULL,
  `year` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `discount` decimal(10,2) DEFAULT 0.00,
  `fine` decimal(10,2) DEFAULT 0.00,
  `paid_amount` decimal(10,2) DEFAULT 0.00,
  `status` enum('Paid','Unpaid','Partial') NOT NULL DEFAULT 'Unpaid',
  `due_date` date NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fee_structure_id` (`fee_structure_id`),
  KEY `idx_fee_student_status` (`student_id`,`status`),
  CONSTRAINT `fees_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fees_ibfk_2` FOREIGN KEY (`fee_structure_id`) REFERENCES `fee_structures` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `fees` (`id`, `student_id`, `fee_structure_id`, `fee_title`, `month`, `year`, `amount`, `discount`, `fine`, `paid_amount`, `status`, `due_date`, `created_at`) VALUES
('1', '1', '1', 'Monthly Tuition Fee - November', 'November', '2026', '12500.00', '0.00', '0.00', '12500.00', 'Paid', '2026-11-10', '2026-11-11 11:16:18'),
('2', '2', '1', 'Monthly Tuition Fee - November', 'November', '2026', '12500.00', '1000.00', '0.00', '11500.00', 'Paid', '2026-11-10', '2026-11-11 11:16:18'),
('3', '3', '1', 'Monthly Tuition Fee - November', 'November', '2026', '12500.00', '0.00', '500.00', '13001.00', 'Paid', '2026-11-10', '2026-11-11 11:16:18'),
('4', '4', '2', 'Monthly Tuition Fee - November', 'November', '2026', '14000.00', '0.00', '0.00', '14001.00', 'Paid', '2026-11-10', '2026-11-11 11:16:18'),
('5', '1', '1', 'Monthly Tuition Fee - October', 'October', '2026', '12500.00', '0.00', '0.00', '12500.00', 'Paid', '2026-10-10', '2026-11-11 11:16:18');

DROP TABLE IF EXISTS `homework`;
CREATE TABLE `homework` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `teacher_id` int(11) NOT NULL,
  `class_id` int(11) NOT NULL,
  `section_id` int(11) NOT NULL,
  `subject_id` int(11) NOT NULL,
  `title` varchar(150) NOT NULL,
  `description` text NOT NULL,
  `assigned_date` date NOT NULL,
  `due_date` date NOT NULL,
  `attachment` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `teacher_id` (`teacher_id`),
  KEY `class_id` (`class_id`),
  KEY `section_id` (`section_id`),
  KEY `subject_id` (`subject_id`),
  CONSTRAINT `homework_ibfk_1` FOREIGN KEY (`teacher_id`) REFERENCES `teachers` (`id`) ON DELETE CASCADE,
  CONSTRAINT `homework_ibfk_2` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `homework_ibfk_3` FOREIGN KEY (`section_id`) REFERENCES `sections` (`id`) ON DELETE CASCADE,
  CONSTRAINT `homework_ibfk_4` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `homework` (`id`, `teacher_id`, `class_id`, `section_id`, `subject_id`, `title`, `description`, `assigned_date`, `due_date`, `attachment`, `created_at`) VALUES
('1', '1', '9', '1', '1', 'Quadratic Equations Exercise 4.2', 'Complete problems 1 through 15 on Chapter 4 review sheet. Show step-by-step factorization.', '2026-11-11', '2026-11-14', NULL, '2026-11-11 11:16:18'),
('2', '2', '9', '1', '2', 'Newton Laws Lab Report Summary', 'Write a 2-page concise laboratory report on the friction and acceleration experiment conducted this Thursday.', '2026-11-11', '2026-11-16', NULL, '2026-11-11 11:16:18');

DROP TABLE IF EXISTS `homework_submissions`;
CREATE TABLE `homework_submissions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `homework_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `submission_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `submission_text` text DEFAULT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `status` enum('Submitted','Reviewed','Late') DEFAULT 'Submitted',
  `grade` varchar(10) DEFAULT NULL,
  `feedback` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_student_homework` (`homework_id`,`student_id`),
  KEY `student_id` (`student_id`),
  CONSTRAINT `homework_submissions_ibfk_1` FOREIGN KEY (`homework_id`) REFERENCES `homework` (`id`) ON DELETE CASCADE,
  CONSTRAINT `homework_submissions_ibfk_2` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `homework_submissions` (`id`, `homework_id`, `student_id`, `submission_date`, `submission_text`, `file_path`, `status`, `grade`, `feedback`) VALUES
('1', '1', '1', '2026-11-11 11:16:18', 'Attached step-by-step solutions for Exercise 4.2 questions 1-15.', NULL, 'Reviewed', 'A+', 'Clean handwriting and accurate algebraic simplification.'),
('2', '2', '1', '2026-11-11 11:58:36', '', 'uploads/homework/sub_1_1794380316.pdf', 'Submitted', NULL, NULL);

DROP TABLE IF EXISTS `marks`;
CREATE TABLE `marks` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `exam_subject_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `marks_obtained` decimal(5,2) NOT NULL DEFAULT 0.00,
  `is_absent` tinyint(1) DEFAULT 0,
  `remarks` varchar(255) DEFAULT NULL,
  `entered_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_exam_student_marks` (`exam_subject_id`,`student_id`),
  KEY `student_id` (`student_id`),
  CONSTRAINT `marks_ibfk_1` FOREIGN KEY (`exam_subject_id`) REFERENCES `exam_subjects` (`id`) ON DELETE CASCADE,
  CONSTRAINT `marks_ibfk_2` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `marks` (`id`, `exam_subject_id`, `student_id`, `marks_obtained`, `is_absent`, `remarks`, `entered_by`, `created_at`) VALUES
('1', '1', '1', '92.50', '0', 'Outstanding mathematical aptitude', '2', '2026-11-11 11:16:18'),
('2', '2', '1', '88.00', '0', 'Excellent experimental understanding', '3', '2026-11-11 11:16:18'),
('3', '3', '1', '0.00', '0', 'Brilliant algorithm design', '10', '2026-11-11 11:16:18'),
('4', '1', '2', '85.00', '0', 'Very good performance', '2', '2026-11-11 11:16:18'),
('5', '2', '2', '79.50', '0', 'Good conceptual clarity', '3', '2026-11-11 11:16:18'),
('6', '3', '2', '91.00', '0', 'Impressive programming skills', '2', '2026-11-11 11:16:18'),
('8', '3', '3', '0.00', '0', '', '10', '2026-11-12 00:52:11');

DROP TABLE IF EXISTS `parents`;
CREATE TABLE `parents` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `father_name` varchar(100) NOT NULL,
  `mother_name` varchar(100) DEFAULT NULL,
  `phone` varchar(25) NOT NULL,
  `email` varchar(100) NOT NULL,
  `occupation` varchar(100) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_id` (`user_id`),
  CONSTRAINT `parents_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `parents` (`id`, `user_id`, `father_name`, `mother_name`, `phone`, `email`, `occupation`, `address`, `created_at`) VALUES
('1', '4', 'Tariq Mehmood', 'Samina Tariq', '+92 333 5556677', 'tariq.mehmood@gmail.com', 'Senior Engineer', 'Plot 18, Block B, Bahria Town, Islamabad', '2026-11-11 11:16:18');

DROP TABLE IF EXISTS `payments`;
CREATE TABLE `payments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `fee_id` int(11) NOT NULL,
  `payment_no` varchar(50) NOT NULL,
  `amount_paid` decimal(10,2) NOT NULL,
  `payment_date` date NOT NULL,
  `payment_method` enum('Cash','Bank Transfer','Cheque','Online') NOT NULL DEFAULT 'Cash',
  `transaction_id` varchar(100) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `received_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `payment_no` (`payment_no`),
  KEY `fee_id` (`fee_id`),
  CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`fee_id`) REFERENCES `fees` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `payments` (`id`, `fee_id`, `payment_no`, `amount_paid`, `payment_date`, `payment_method`, `transaction_id`, `notes`, `received_by`, `created_at`) VALUES
('1', '1', 'REC-2026-0001', '12500.00', '2026-11-05', 'Online', 'TXN-99882211', 'Paid via mobile banking', '1', '2026-11-11 11:16:18'),
('2', '2', 'REC-2026-0002', '11500.00', '2026-11-06', 'Bank Transfer', 'IBFT-55443322', 'Sibling discount applied', '1', '2026-11-11 11:16:18'),
('3', '4', 'REC-2026-0003', '7000.00', '2026-11-08', 'Cash', 'CASH-REC-104', 'First installment paid', '1', '2026-11-11 11:16:18'),
('4', '4', 'PAY-2026-BEFC54', '7001.00', '2026-11-11', 'Cash', '', '', '1', '2026-11-11 12:02:35'),
('5', '3', 'PAY-2026-A0DF41', '13001.00', '2026-11-11', 'Cash', '', '', '1', '2026-11-11 12:03:06');

DROP TABLE IF EXISTS `sections`;
CREATE TABLE `sections` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `class_id` int(11) NOT NULL,
  `section_name` varchar(10) NOT NULL,
  `room_no` varchar(20) DEFAULT NULL,
  `capacity` int(11) DEFAULT 40,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_class_section` (`class_id`,`section_name`),
  CONSTRAINT `sections_ibfk_1` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=24 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `sections` (`id`, `class_id`, `section_name`, `room_no`, `capacity`) VALUES
('1', '9', 'A', 'Room 201', '35'),
('2', '9', 'B', 'Room 202', '35'),
('3', '10', 'A', 'Room 301', '35'),
('4', '10', 'B', 'Room 302', '35'),
('5', '8', 'A', 'Room 101', '35'),
('6', '1', 'A', 'Room A', '35'),
('7', '2', 'A', 'Room A', '35'),
('8', '3', 'A', 'Room A', '35'),
('9', '4', 'A', 'Room A', '35'),
('10', '5', 'A', 'Room A', '35'),
('11', '6', 'A', 'Room A', '35'),
('12', '7', 'A', 'Room A', '35'),
('13', '11', 'A', 'Room A', '35'),
('14', '13', 'A', 'Room A', '35'),
('21', '14', 'A', 'Room A', '35'),
('22', '16', 'A', 'Room A', '35');

DROP TABLE IF EXISTS `students`;
CREATE TABLE `students` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `admission_no` varchar(30) NOT NULL,
  `roll_no` varchar(30) NOT NULL,
  `class_id` int(11) NOT NULL,
  `section_id` int(11) NOT NULL,
  `parent_id` int(11) DEFAULT NULL,
  `first_name` varchar(50) NOT NULL,
  `last_name` varchar(50) NOT NULL,
  `gender` enum('Male','Female','Other') NOT NULL,
  `dob` date NOT NULL,
  `admission_date` date NOT NULL,
  `phone` varchar(25) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `photo` varchar(255) DEFAULT 'default_avatar.png',
  `status` enum('active','inactive','graduated') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_id` (`user_id`),
  UNIQUE KEY `admission_no` (`admission_no`),
  KEY `section_id` (`section_id`),
  KEY `parent_id` (`parent_id`),
  KEY `idx_class_section` (`class_id`,`section_id`),
  CONSTRAINT `students_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `students_ibfk_2` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`),
  CONSTRAINT `students_ibfk_3` FOREIGN KEY (`section_id`) REFERENCES `sections` (`id`),
  CONSTRAINT `students_ibfk_4` FOREIGN KEY (`parent_id`) REFERENCES `parents` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `students` (`id`, `user_id`, `admission_no`, `roll_no`, `class_id`, `section_id`, `parent_id`, `first_name`, `last_name`, `gender`, `dob`, `admission_date`, `phone`, `address`, `photo`, `status`, `created_at`) VALUES
('1', '5', 'ADM-2024-001', '101', '9', '1', '1', 'Zain', 'Tariq', 'Male', '2009-04-12', '2023-08-10', '+92 333 5556677', 'Plot 18, Block B, Bahria Town, Islamabad', 'default_avatar.png', 'active', '2026-11-11 11:16:18'),
('2', '6', 'ADM-2024-002', '102', '9', '1', '1', 'Ayesha', 'Noor', 'Female', '2009-07-25', '2023-08-10', '+92 333 9998877', 'House 55, Street 12, G-11/3, Islamabad', 'default_avatar.png', 'active', '2026-11-11 11:16:18'),
('3', '7', 'ADM-2024-003', '103', '9', '1', NULL, 'Hamza', 'Ali', 'Male', '2009-02-18', '2023-08-12', '+92 301 4443322', 'Sector I-8/4, Islamabad', 'default_avatar.png', 'active', '2026-11-11 11:16:18'),
('4', '8', 'ADM-2024-004', '104', '10', '3', NULL, 'Fatima', 'Zahra', 'Female', '2008-11-05', '2022-08-15', '+92 345 6667788', 'Street 4, Sector F-7/1, Islamabad', 'default_avatar.png', 'active', '2026-11-11 11:16:18');

DROP TABLE IF EXISTS `subjects`;
CREATE TABLE `subjects` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `subject_name` varchar(100) NOT NULL,
  `subject_code` varchar(30) NOT NULL,
  `class_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `subject_code` (`subject_code`),
  KEY `class_id` (`class_id`),
  CONSTRAINT `subjects_ibfk_1` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `subjects` (`id`, `subject_name`, `subject_code`, `class_id`, `created_at`) VALUES
('1', 'Mathematics', 'MATH-09', '9', '2026-11-11 11:16:18'),
('2', 'Physics', 'PHY-09', '9', '2026-11-11 11:16:18'),
('3', 'Chemistry', 'CHEM-09', '9', '2026-11-11 11:16:18'),
('4', 'English Literature', 'ENG-09', '9', '2026-11-11 11:16:18'),
('5', 'Computer Science', 'CS-09', '9', '2026-11-11 11:16:18'),
('6', 'Mathematics', 'MATH-10', '10', '2026-11-11 11:16:18'),
('7', 'Physics', 'PHY-10', '10', '2026-11-11 11:16:18');

DROP TABLE IF EXISTS `teacher_assignments`;
CREATE TABLE `teacher_assignments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `teacher_id` int(11) NOT NULL,
  `class_id` int(11) NOT NULL,
  `section_id` int(11) NOT NULL,
  `subject_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_assignment` (`teacher_id`,`class_id`,`section_id`,`subject_id`),
  KEY `class_id` (`class_id`),
  KEY `section_id` (`section_id`),
  KEY `subject_id` (`subject_id`),
  CONSTRAINT `teacher_assignments_ibfk_1` FOREIGN KEY (`teacher_id`) REFERENCES `teachers` (`id`) ON DELETE CASCADE,
  CONSTRAINT `teacher_assignments_ibfk_2` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `teacher_assignments_ibfk_3` FOREIGN KEY (`section_id`) REFERENCES `sections` (`id`) ON DELETE CASCADE,
  CONSTRAINT `teacher_assignments_ibfk_4` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `teacher_assignments` (`id`, `teacher_id`, `class_id`, `section_id`, `subject_id`, `created_at`) VALUES
('1', '1', '9', '1', '1', '2026-11-11 11:16:18'),
('2', '2', '9', '1', '2', '2026-11-11 11:16:18'),
('3', '1', '10', '3', '6', '2026-11-11 11:16:18'),
('4', '4', '9', '1', '5', '2026-11-12 00:47:36');

DROP TABLE IF EXISTS `teachers`;
CREATE TABLE `teachers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `employee_id` varchar(30) NOT NULL,
  `first_name` varchar(50) NOT NULL,
  `last_name` varchar(50) NOT NULL,
  `gender` enum('Male','Female','Other') NOT NULL,
  `phone` varchar(25) NOT NULL,
  `email` varchar(100) NOT NULL,
  `qualification` varchar(100) DEFAULT NULL,
  `joining_date` date NOT NULL,
  `salary` decimal(10,2) DEFAULT 0.00,
  `address` text DEFAULT NULL,
  `photo` varchar(255) DEFAULT 'default_avatar.png',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_id` (`user_id`),
  UNIQUE KEY `employee_id` (`employee_id`),
  CONSTRAINT `teachers_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `teachers` (`id`, `user_id`, `employee_id`, `first_name`, `last_name`, `gender`, `phone`, `email`, `qualification`, `joining_date`, `salary`, `address`, `photo`, `created_at`) VALUES
('1', '2', 'EMP-101', 'Sarah', 'Khan', 'Female', '+92 300 1234567', 'sarah.khan@roots.edu', 'M.Sc. Mathematics', '2021-08-15', '85000.00', 'House 42, Street 7, Islamabad', 'default_avatar.png', '2026-11-11 11:16:18'),
('2', '3', 'EMP-102', 'Ahmed', 'Bilal', 'Male', '+92 321 7654321', 'ahmed.bilal@roots.edu', 'M.Phil Physics', '2020-03-01', '92000.00', 'Sector F-10/2, Islamabad', 'default_avatar.png', '2026-11-11 11:16:18'),
('4', '10', 'EMP-2026-01', 'Ali', 'khan', 'Male', '+923344556678', 'alikhan@roots.edu', 'BS Computer Science', '2026-11-12', '50000.00', 'street 10 house 48 wakeel colony', 'default_avatar.png', '2026-11-12 00:43:18');

DROP TABLE IF EXISTS `timetables`;
CREATE TABLE `timetables` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `class_id` int(11) NOT NULL,
  `section_id` int(11) NOT NULL,
  `subject_id` int(11) NOT NULL,
  `teacher_id` int(11) NOT NULL,
  `day_of_week` enum('Monday','Tuesday','Wednesday','Thursday','Friday','Saturday') NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `room_no` varchar(20) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `class_id` (`class_id`),
  KEY `section_id` (`section_id`),
  KEY `subject_id` (`subject_id`),
  KEY `teacher_id` (`teacher_id`),
  CONSTRAINT `timetables_ibfk_1` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `timetables_ibfk_2` FOREIGN KEY (`section_id`) REFERENCES `sections` (`id`) ON DELETE CASCADE,
  CONSTRAINT `timetables_ibfk_3` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE,
  CONSTRAINT `timetables_ibfk_4` FOREIGN KEY (`teacher_id`) REFERENCES `teachers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `timetables` (`id`, `class_id`, `section_id`, `subject_id`, `teacher_id`, `day_of_week`, `start_time`, `end_time`, `room_no`) VALUES
('1', '9', '1', '1', '1', 'Monday', '08:30:00', '09:15:00', 'Room 201'),
('2', '9', '1', '2', '2', 'Monday', '09:15:00', '10:00:00', 'Physics Lab'),
('3', '9', '1', '5', '2', 'Monday', '10:15:00', '11:00:00', 'Computer Lab 1'),
('4', '9', '1', '1', '1', 'Tuesday', '08:30:00', '09:15:00', 'Room 201'),
('5', '9', '1', '2', '2', 'Tuesday', '09:15:00', '10:00:00', 'Room 201'),
('6', '9', '1', '4', '1', 'Wednesday', '08:30:00', '09:15:00', 'Room 201'),
('7', '8', '1', '3', '1', 'Monday', '08:30:00', '09:15:00', ''),
('8', '8', '1', '4', '4', 'Tuesday', '09:15:00', '10:00:00', '');

DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(60) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','teacher','student','parent') NOT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `email` (`email`),
  KEY `idx_role_status` (`role`,`status`)
) ENGINE=InnoDB AUTO_INCREMENT=24 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `users` (`id`, `username`, `email`, `password`, `role`, `status`, `created_at`) VALUES
('1', 'admin', 'admin@roots.edu', '$2y$10$F/v3wEPDEqfgy/J5jl5K5ug06pJyfsdfZSoD7tjHE4D.pLlc3ctBG', 'admin', 'active', '2026-11-11 11:16:18'),
('2', 'teacher1', 'sarah.khan@roots.edu', '$2y$10$NGbcKBgUa4ePFtiaoH1z4.jm7eopgXFI9Ef2cX9tTFkhTqzBDrWEO', 'teacher', 'active', '2026-11-11 11:16:18'),
('3', 'teacher2', 'ahmed.bilal@roots.edu', '$2y$10$NGbcKBgUa4ePFtiaoH1z4.jm7eopgXFI9Ef2cX9tTFkhTqzBDrWEO', 'teacher', 'active', '2026-11-11 11:16:18'),
('4', 'parent1', 'tariq.mehmood@gmail.com', '$2y$10$aj2OZuTzN5oR/0EwraN4W.67qAqEjlknlMWgcU0jE8dP792LeYoRC', 'parent', 'active', '2026-11-11 11:16:18'),
('5', 'student1', 'zain.tariq@roots.edu', '$2y$10$Emqfu04munuPBTYFIqicI.Vv8lJgwkH5gNEX7DL0KIiZ1zw6t3lye', 'student', 'active', '2026-11-11 11:16:18'),
('6', 'student2', 'ayesha.noor@roots.edu', '$2y$10$Emqfu04munuPBTYFIqicI.Vv8lJgwkH5gNEX7DL0KIiZ1zw6t3lye', 'student', 'active', '2026-11-11 11:16:18'),
('7', 'student3', 'hamza.ali@roots.edu', '$2y$10$Emqfu04munuPBTYFIqicI.Vv8lJgwkH5gNEX7DL0KIiZ1zw6t3lye', 'student', 'active', '2026-11-11 11:16:18'),
('8', 'student4', 'fatima.zahra@roots.edu', '$2y$10$Emqfu04munuPBTYFIqicI.Vv8lJgwkH5gNEX7DL0KIiZ1zw6t3lye', 'student', 'active', '2026-11-11 11:16:18'),
('10', 'EMP-2026-01', 'alikhan@roots.edu', '$2y$10$K8P2vMe8TbLglwb0/ACZb.mQ5xuYsgB4cdNuWWqfsguxG9qOE839i', 'teacher', 'inactive', '2026-11-12 00:43:18');

SET FOREIGN_KEY_CHECKS = 1;
