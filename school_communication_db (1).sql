-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 27, 2026 at 08:09 PM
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
-- Database: `school_communication_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `announcements`
--

CREATE TABLE `announcements` (
  `announcement_id` int(11) NOT NULL,
  `title` varchar(120) NOT NULL,
  `body` text NOT NULL,
  `audience` enum('Parents','Students','Staff','All') NOT NULL DEFAULT 'All',
  `term_id` int(11) DEFAULT NULL,
  `publish_date` date NOT NULL,
  `expiry_date` date DEFAULT NULL,
  `priority` enum('Normal','High','Urgent') NOT NULL DEFAULT 'Normal',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `announcements`
--

INSERT INTO `announcements` (`announcement_id`, `title`, `body`, `audience`, `term_id`, `publish_date`, `expiry_date`, `priority`, `created_at`, `updated_at`) VALUES
(1, 'Term Three Opening', 'Learners are reminded to report for Term Three according to the school calendar. Parents should ensure that learners have the required learning materials.', 'All', 3, '2026-09-10', '2026-12-04', 'High', '2026-11-03 11:09:01', NULL),
(2, 'Parents and Guardians Meeting', 'The school invites all parents and guardians to attend the general meeting. Please contact the school office for the meeting programme.', 'Parents', 3, '2026-10-15', '2026-11-10', 'Normal', '2026-11-03 11:09:01', NULL),
(3, 'End of Term Examinations', 'Learners are advised to revise and observe the examination timetable displayed on the school noticeboard.', 'Students', 3, '2026-11-01', '2026-11-30', 'High', '2026-11-03 11:09:01', NULL),
(4, 'Staff Briefing', 'All teaching and non-teaching staff are requested to attend the scheduled staff briefing at the school hall.', 'Staff', 3, '2026-11-02', '2026-11-15', 'Normal', '2026-11-03 11:09:01', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `audit_log`
--

CREATE TABLE `audit_log` (
  `log_id` bigint(20) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(30) NOT NULL,
  `table_affected` varchar(60) NOT NULL,
  `record_id` varchar(40) DEFAULT NULL,
  `details` text DEFAULT NULL,
  `action_time` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `audit_log`
--

INSERT INTO `audit_log` (`log_id`, `user_id`, `action`, `table_affected`, `record_id`, `details`, `action_time`) VALUES
(1, 1, 'CREATE', 'users', '2', 'Created the head teacher account.', '2026-01-10 09:00:00'),
(2, 3, 'CREATE', 'campaigns', '2', 'Created a parents meeting SMS campaign.', '2026-10-19 15:30:00'),
(3, 4, 'UPDATE', 'sms_credits', '1', 'Reviewed the remaining SMS credit balance.', '2026-11-02 11:20:00'),
(4, 2, 'CREATE', 'announcements', '3', 'Published end of term examination reminder.', '2026-11-01 08:10:00');

-- --------------------------------------------------------

--
-- Table structure for table `campaigns`
--

CREATE TABLE `campaigns` (
  `campaign_id` int(11) NOT NULL,
  `campaign_name` varchar(100) NOT NULL,
  `template_id` int(11) DEFAULT NULL,
  `group_id` int(11) DEFAULT NULL,
  `channel` enum('SMS','Email','App') NOT NULL,
  `scheduled_time` datetime DEFAULT NULL,
  `status` enum('Draft','Scheduled','Sending','Completed','Cancelled') NOT NULL DEFAULT 'Draft',
  `total_recipients` int(11) NOT NULL DEFAULT 0,
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `campaigns`
--

INSERT INTO `campaigns` (`campaign_id`, `campaign_name`, `template_id`, `group_id`, `channel`, `scheduled_time`, `status`, `total_recipients`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 'Term Three Fees Reminder', 1, 1, 'SMS', '2026-11-04 08:00:00', 'Scheduled', 7, 3, '2026-11-03 11:09:01', NULL),
(2, 'Parents Meeting Notice', 3, 1, 'SMS', '2026-10-20 09:00:00', 'Completed', 7, 3, '2026-11-03 11:09:01', NULL),
(3, 'Staff General Notice', 6, 4, 'Email', '2026-10-25 14:00:00', 'Completed', 3, 2, '2026-11-03 11:09:01', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `classes`
--

CREATE TABLE `classes` (
  `class_id` int(11) NOT NULL,
  `class_name` varchar(30) NOT NULL,
  `stream` varchar(20) DEFAULT NULL,
  `school_level` enum('Nursery','Primary','Secondary') NOT NULL,
  `class_teacher` varchar(100) DEFAULT NULL,
  `capacity` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `classes`
--

INSERT INTO `classes` (`class_id`, `class_name`, `stream`, `school_level`, `class_teacher`, `capacity`, `created_at`, `updated_at`) VALUES
(1, 'Primary 1', 'A', 'Primary', 'Ms. Sarah Atim', 45, '2026-11-03 11:09:00', NULL),
(2, 'Primary 2', 'A', 'Primary', 'Mr. Patrick Okello', 45, '2026-11-03 11:09:00', NULL),
(3, 'Primary 3', 'A', 'Primary', 'Ms. Grace Namusoke', 45, '2026-11-03 11:09:00', NULL),
(4, 'Primary 4', 'A', 'Primary', 'Mr. Daniel Ojara', 45, '2026-11-03 11:09:00', NULL),
(5, 'Senior 1', 'East', 'Secondary', 'Ms. Joan Akello', 50, '2026-11-03 11:09:00', NULL),
(6, 'Senior 2', 'West', 'Secondary', 'Mr. Brian Mugisha', 50, '2026-11-03 11:09:00', NULL),
(7, 'Senior 3', 'East', 'Secondary', 'Ms. Lydia Nakato', 50, '2026-11-03 11:09:00', NULL),
(8, 'Senior 4', 'West', 'Secondary', 'Mr. Isaac Kato', 50, '2026-11-03 11:09:00', NULL),
(9, 'Nursery Top', 'A', 'Nursery', 'Ms. Esther Auma', 30, '2026-11-03 11:09:00', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `contacts`
--

CREATE TABLE `contacts` (
  `contact_id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `contact_type` enum('Parent','Staff','Student','Supplier','Official','Other') NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `device_token` varchar(255) DEFAULT NULL,
  `class_id` int(11) DEFAULT NULL,
  `preferred_channel` enum('SMS','Email','App','Any') NOT NULL DEFAULT 'SMS',
  `language` varchar(30) DEFAULT 'English',
  `is_subscribed` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `contacts`
--

INSERT INTO `contacts` (`contact_id`, `full_name`, `contact_type`, `phone`, `email`, `device_token`, `class_id`, `preferred_channel`, `language`, `is_subscribed`, `created_at`, `updated_at`) VALUES
(1, 'Martha Ayaa', 'Parent', '+256772100101', 'martha.ayaa@example.com', NULL, 1, 'SMS', 'English', 1, '2026-11-03 11:09:00', NULL),
(2, 'James Okello', 'Parent', '+256703100102', 'james.okello@example.com', NULL, 2, 'SMS', 'English', 1, '2026-11-03 11:09:00', NULL),
(3, 'Sarah Namutebi', 'Parent', '+256782100103', 'sarah.namutebi@example.com', NULL, 3, 'SMS', 'Luganda', 1, '2026-11-03 11:09:00', NULL),
(4, 'Peter Ojara', 'Parent', '+256752100104', 'peter.ojara@example.com', NULL, 4, 'SMS', 'English', 1, '2026-11-03 11:09:00', NULL),
(5, 'Brian Mugisha', 'Staff', '+256772100105', 'brian.mugisha@example.com', NULL, 6, 'Email', 'English', 1, '2026-11-03 11:09:00', NULL),
(6, 'Joan Akello', 'Staff', '+256703100106', 'joan.akello@example.com', NULL, 5, 'SMS', 'English', 1, '2026-11-03 11:09:00', NULL),
(7, 'Daniel Kato', 'Parent', '+256782100107', 'daniel.kato@example.com', NULL, 7, 'SMS', 'Luganda', 1, '2026-11-03 11:09:00', NULL),
(8, 'Esther Auma', 'Staff', '+256752100108', 'esther.auma@example.com', NULL, 9, 'Email', 'English', 1, '2026-11-03 11:09:00', NULL),
(9, 'Kevin Ocen', 'Student', NULL, 'kevin.ocen@example.com', NULL, 8, 'App', 'English', 1, '2026-11-03 11:09:00', NULL),
(10, 'Ruth Atim', 'Parent', '+256772100110', 'ruth.atim@example.com', NULL, 1, 'Any', 'English', 1, '2026-11-03 11:09:00', NULL),
(11, 'Grace Nakato', 'Parent', '+256703100111', 'grace.nakato@example.com', NULL, 5, 'SMS', 'Luganda', 1, '2026-11-03 11:09:00', NULL),
(12, 'Simon Laker', 'Supplier', '+256782100112', 'simon.laker@example.com', NULL, NULL, 'Email', 'English', 1, '2026-11-03 11:09:00', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `contact_groups`
--

CREATE TABLE `contact_groups` (
  `group_id` int(11) NOT NULL,
  `group_name` varchar(80) NOT NULL,
  `group_type` enum('Class','Level','Department','Committee','Custom') NOT NULL,
  `description` varchar(200) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `contact_groups`
--

INSERT INTO `contact_groups` (`group_id`, `group_name`, `group_type`, `description`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'All Parents', 'Custom', 'Parents and guardians of learners at the school', 1, '2026-11-03 11:09:00', NULL),
(2, 'Primary 1 A Parents', 'Class', 'Parents and guardians of Primary 1 stream A', 1, '2026-11-03 11:09:00', NULL),
(3, 'Secondary Teachers', 'Department', 'Teachers serving the secondary section', 1, '2026-11-03 11:09:00', NULL),
(4, 'All Staff', 'Custom', 'Teaching and non-teaching staff', 1, '2026-11-03 11:09:00', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `delivery_reports`
--

CREATE TABLE `delivery_reports` (
  `report_id` bigint(20) NOT NULL,
  `message_id` bigint(20) NOT NULL,
  `provider_reference` varchar(80) DEFAULT NULL,
  `delivery_status` varchar(40) NOT NULL,
  `failure_reason` varchar(200) DEFAULT NULL,
  `reported_at` datetime NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `delivery_reports`
--

INSERT INTO `delivery_reports` (`report_id`, `message_id`, `provider_reference`, `delivery_status`, `failure_reason`, `reported_at`, `created_at`, `updated_at`) VALUES
(1, 1, 'UG-SMS-2026-000001', 'Delivered', NULL, '2026-10-20 09:00:12', '2026-11-03 11:09:01', NULL),
(2, 2, 'UG-SMS-2026-000002', 'Delivered', NULL, '2026-10-20 09:00:15', '2026-11-03 11:09:01', NULL),
(3, 3, 'UG-SMS-2026-000003', 'Failed', 'Recipient number temporarily unreachable', '2026-10-20 09:01:02', '2026-11-03 11:09:01', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `emergency_alerts`
--

CREATE TABLE `emergency_alerts` (
  `alert_id` int(11) NOT NULL,
  `alert_type` enum('Weather','Security','Health','Fire','Closure','Other') NOT NULL,
  `message` varchar(320) NOT NULL,
  `issued_at` datetime NOT NULL,
  `issued_by` int(11) DEFAULT NULL,
  `recipients_count` int(11) DEFAULT NULL,
  `is_resolved` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `emergency_alerts`
--

INSERT INTO `emergency_alerts` (`alert_id`, `alert_type`, `message`, `issued_at`, `issued_by`, `recipients_count`, `is_resolved`, `created_at`, `updated_at`) VALUES
(1, 'Weather', 'Heavy rainfall has been reported in the area. Parents should ensure learners travel safely and follow any further school updates.', '2026-10-28 06:30:00', 2, 120, 1, '2026-11-03 11:09:01', NULL),
(2, 'Closure', 'The school administration will communicate any changes to the school timetable through the official school communication channels.', '2026-11-01 07:00:00', 2, 120, 0, '2026-11-03 11:09:01', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `group_members`
--

CREATE TABLE `group_members` (
  `member_id` int(11) NOT NULL,
  `group_id` int(11) NOT NULL,
  `contact_id` int(11) NOT NULL,
  `date_added` date NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `group_members`
--

INSERT INTO `group_members` (`member_id`, `group_id`, `contact_id`, `date_added`, `created_at`, `updated_at`) VALUES
(1, 1, 1, '2026-01-15', '2026-11-03 11:09:01', NULL),
(2, 1, 2, '2026-01-15', '2026-11-03 11:09:01', NULL),
(3, 1, 3, '2026-01-15', '2026-11-03 11:09:01', NULL),
(4, 1, 4, '2026-01-15', '2026-11-03 11:09:01', NULL),
(5, 1, 7, '2026-01-15', '2026-11-03 11:09:01', NULL),
(6, 1, 10, '2026-01-15', '2026-11-03 11:09:01', NULL),
(7, 1, 11, '2026-01-15', '2026-11-03 11:09:01', NULL),
(8, 2, 1, '2026-01-15', '2026-11-03 11:09:01', NULL),
(9, 2, 10, '2026-01-15', '2026-11-03 11:09:01', NULL),
(10, 3, 5, '2026-01-15', '2026-11-03 11:09:01', NULL),
(11, 3, 6, '2026-01-15', '2026-11-03 11:09:01', NULL),
(12, 4, 5, '2026-01-15', '2026-11-03 11:09:01', NULL),
(13, 4, 6, '2026-01-15', '2026-11-03 11:09:01', NULL),
(14, 4, 8, '2026-01-15', '2026-11-03 11:09:01', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `incoming_messages`
--

CREATE TABLE `incoming_messages` (
  `incoming_id` bigint(20) NOT NULL,
  `contact_id` int(11) DEFAULT NULL,
  `sender_address` varchar(120) NOT NULL,
  `channel` enum('SMS','Email','App') NOT NULL,
  `body` text NOT NULL,
  `received_at` datetime NOT NULL,
  `is_handled` tinyint(1) NOT NULL DEFAULT 0,
  `handled_by` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `incoming_messages`
--

INSERT INTO `incoming_messages` (`incoming_id`, `contact_id`, `sender_address`, `channel`, `body`, `received_at`, `is_handled`, `handled_by`, `created_at`, `updated_at`) VALUES
(1, 1, '+256772100101', 'SMS', 'Thank you. What time will the parents meeting start?', '2026-10-20 10:15:00', 1, 3, '2026-11-03 11:09:01', NULL),
(2, 2, '+256703100102', 'SMS', 'I have received the school fees reminder. Thank you.', '2026-11-03 09:20:00', 0, NULL, '2026-11-03 11:09:01', NULL),
(3, 7, '+256782100107', 'SMS', 'Please send me the payment reference for school fees.', '2026-11-03 09:45:00', 0, NULL, '2026-11-03 11:09:01', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `messages`
--

CREATE TABLE `messages` (
  `message_id` bigint(20) NOT NULL,
  `campaign_id` int(11) DEFAULT NULL,
  `contact_id` int(11) NOT NULL,
  `channel` enum('SMS','Email','App') NOT NULL,
  `recipient_address` varchar(120) NOT NULL,
  `subject` varchar(120) DEFAULT NULL,
  `body` text NOT NULL,
  `queued_at` datetime NOT NULL DEFAULT current_timestamp(),
  `sent_at` datetime DEFAULT NULL,
  `status` enum('Queued','Sent','Delivered','Failed','Rejected') NOT NULL DEFAULT 'Queued',
  `cost` decimal(8,2) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `messages`
--

INSERT INTO `messages` (`message_id`, `campaign_id`, `contact_id`, `channel`, `recipient_address`, `subject`, `body`, `queued_at`, `sent_at`, `status`, `cost`, `created_at`, `updated_at`) VALUES
(1, 2, 1, 'SMS', '+256772100101', NULL, 'Dear Parent, you are invited to the school parents meeting. Please contact the school office for details.', '2026-10-20 08:30:00', '2026-10-20 09:00:00', 'Delivered', 50.00, '2026-11-03 11:09:01', NULL),
(2, 2, 2, 'SMS', '+256703100102', NULL, 'Dear Parent, you are invited to the school parents meeting. Please contact the school office for details.', '2026-10-20 08:30:00', '2026-10-20 09:00:00', 'Delivered', 50.00, '2026-11-03 11:09:01', NULL),
(3, 2, 3, 'SMS', '+256782100103', NULL, 'Dear Parent, you are invited to the school parents meeting. Please contact the school office for details.', '2026-10-20 08:30:00', '2026-10-20 09:00:00', 'Failed', 50.00, '2026-11-03 11:09:01', NULL),
(4, 1, 4, 'SMS', '+256752100104', NULL, 'Dear Parent/Guardian, kindly clear any outstanding school fees. Contact the bursar for your account details.', '2026-11-03 08:00:00', NULL, 'Queued', 50.00, '2026-11-03 11:09:01', NULL),
(5, 1, 7, 'SMS', '+256782100107', NULL, 'Dear Parent/Guardian, kindly clear any outstanding school fees. Contact the bursar for your account details.', '2026-11-03 08:00:00', NULL, 'Queued', 50.00, '2026-11-03 11:09:01', NULL),
(6, NULL, 7, 'SMS', '+256784271888', NULL, 'school fees', '2026-11-27 20:50:18', NULL, 'Queued', 288.00, '2026-11-27 20:50:18', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `message_templates`
--

CREATE TABLE `message_templates` (
  `template_id` int(11) NOT NULL,
  `template_name` varchar(80) NOT NULL,
  `category` enum('Attendance','Fees','Results','Event','Emergency','General','Reminder') NOT NULL,
  `channel` enum('SMS','Email','App','All') NOT NULL DEFAULT 'SMS',
  `subject` varchar(120) DEFAULT NULL,
  `body` text NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `message_templates`
--

INSERT INTO `message_templates` (`template_id`, `template_name`, `category`, `channel`, `subject`, `body`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'School Fees Reminder', 'Fees', 'SMS', NULL, 'Dear Parent/Guardian, this is a reminder to clear the outstanding school fees for your child before the stated deadline. For details, contact the school bursar. Thank you.', 1, '2026-11-03 11:09:01', NULL),
(2, 'Learner Attendance', 'Attendance', 'SMS', NULL, 'Dear Parent/Guardian, your child has been recorded absent from school today. Kindly contact the class teacher if you are aware of the reason.', 1, '2026-11-03 11:09:01', NULL),
(3, 'Parents Meeting', 'Event', 'SMS', NULL, 'Dear Parent/Guardian, you are invited to a parents meeting at school on the date and time communicated by the school. Your attendance is important.', 1, '2026-11-03 11:09:01', NULL),
(4, 'Examination Results', 'Results', 'SMS', NULL, 'Dear Parent/Guardian, end-of-term results are ready. Please contact the school office or class teacher for your child report.', 1, '2026-11-03 11:09:01', NULL),
(5, 'Emergency School Notice', 'Emergency', 'All', 'Urgent school notice', 'URGENT: The school has issued an important safety notice. Please follow the instructions shared by the school administration.', 1, '2026-11-03 11:09:01', NULL),
(6, 'Term Opening Reminder', 'Reminder', 'SMS', NULL, 'Dear Parent/Guardian, please remember that the new school term begins on the date indicated on the school calendar. We look forward to welcoming our learners.', 1, '2026-11-03 11:09:01', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `sms_credits`
--

CREATE TABLE `sms_credits` (
  `credit_id` int(11) NOT NULL,
  `provider` varchar(80) NOT NULL,
  `units_purchased` int(11) NOT NULL,
  `amount_paid` decimal(12,2) NOT NULL,
  `purchase_date` date NOT NULL,
  `units_remaining` int(11) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL
) ;

--
-- Dumping data for table `sms_credits`
--

INSERT INTO `sms_credits` (`credit_id`, `provider`, `units_purchased`, `amount_paid`, `purchase_date`, `units_remaining`, `created_at`, `updated_at`) VALUES
(1, 'Demo Uganda SMS Gateway', 5000, 250000.00, '2026-09-01', 4320, '2026-11-03 11:09:02', NULL),
(2, 'Demo Uganda SMS Gateway', 2000, 100000.00, '2026-10-15', 1850, '2026-11-03 11:09:02', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `terms`
--

CREATE TABLE `terms` (
  `term_id` int(11) NOT NULL,
  `academic_year` varchar(9) NOT NULL,
  `term_name` enum('Term 1','Term 2','Term 3') NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `is_current` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL
) ;

--
-- Dumping data for table `terms`
--

INSERT INTO `terms` (`term_id`, `academic_year`, `term_name`, `start_date`, `end_date`, `is_current`, `created_at`, `updated_at`) VALUES
(1, '2026', 'Term 1', '2026-02-02', '2026-05-01', 0, '2026-11-03 11:08:59', NULL),
(2, '2026', 'Term 2', '2026-05-25', '2026-08-21', 0, '2026-11-03 11:08:59', NULL),
(3, '2026', 'Term 3', '2026-09-14', '2026-12-04', 1, '2026-11-03 11:08:59', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `role` enum('Administrator','Head Teacher','Communication Officer','Bursar','Class Teacher') NOT NULL,
  `linked_id` int(11) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `last_login` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `username`, `password_hash`, `full_name`, `role`, `linked_id`, `is_active`, `last_login`, `created_at`, `updated_at`) VALUES
(1, 'admin', '$2y$10$isR0pK8JgktIPVFzC7GN9ek9cQWilFYPlCLJn/ZgiRVe0Mwuxhwem', 'Robert Okello', 'Administrator', NULL, 1, '2026-11-27 20:44:28', '2026-11-03 11:09:00', NULL),
(2, 'headteacher', '$2y$10$U4VP3jeakwYFMlkOe0D96ub4qqJ/Jz9KJOCkJSOHofjPQ12uQOmrK', 'Agnes Atim', 'Head Teacher', NULL, 1, '2026-11-27 22:08:18', '2026-11-03 11:09:00', NULL),
(3, 'comms', '$2y$10$/9Cizb6cVbNlfoMnQlGvU.5RP1WWlfVYrWXDc37LfI93dcSIYAxUy', 'Michael Ocen', 'Communication Officer', NULL, 1, '2026-11-27 22:07:15', '2026-11-03 11:09:00', NULL),
(4, 'bursar', '$2y$10$9IwDD48zHk0xGREBEgr6k.toON1v/igwTtGkBniS9yxtV3w9in7di', 'Doreen Namusoke', 'Bursar', NULL, 1, '2026-11-27 22:08:53', '2026-11-03 11:09:00', NULL),
(5, 'teacher1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.', 'Patrick Okello', 'Class Teacher', NULL, 1, NULL, '2026-11-03 11:09:00', NULL),
(6, 'teacher', '$2y$10$JsPJY8n5Wwaq95VJksTR0e4MJqwehMc4P4cJwY4B8hZRHOIBM.tgC', 'Mary Auma', 'Class Teacher', NULL, 1, NULL, '2026-11-27 20:30:12', NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `announcements`
--
ALTER TABLE `announcements`
  ADD PRIMARY KEY (`announcement_id`),
  ADD KEY `fk_announcements_term_id` (`term_id`);

--
-- Indexes for table `audit_log`
--
ALTER TABLE `audit_log`
  ADD PRIMARY KEY (`log_id`),
  ADD KEY `fk_audit_log_user_id` (`user_id`);

--
-- Indexes for table `campaigns`
--
ALTER TABLE `campaigns`
  ADD PRIMARY KEY (`campaign_id`),
  ADD KEY `idx_campaign_status_time` (`status`,`scheduled_time`),
  ADD KEY `fk_campaigns_template_id` (`template_id`),
  ADD KEY `fk_campaigns_group_id` (`group_id`),
  ADD KEY `fk_campaigns_created_by` (`created_by`);

--
-- Indexes for table `classes`
--
ALTER TABLE `classes`
  ADD PRIMARY KEY (`class_id`),
  ADD UNIQUE KEY `uq_class_stream_level` (`class_name`,`stream`,`school_level`);

--
-- Indexes for table `contacts`
--
ALTER TABLE `contacts`
  ADD PRIMARY KEY (`contact_id`),
  ADD KEY `idx_contacts_class` (`class_id`),
  ADD KEY `idx_contacts_phone` (`phone`);

--
-- Indexes for table `contact_groups`
--
ALTER TABLE `contact_groups`
  ADD PRIMARY KEY (`group_id`),
  ADD UNIQUE KEY `group_name` (`group_name`);

--
-- Indexes for table `delivery_reports`
--
ALTER TABLE `delivery_reports`
  ADD PRIMARY KEY (`report_id`),
  ADD KEY `fk_delivery_reports_message_id` (`message_id`);

--
-- Indexes for table `emergency_alerts`
--
ALTER TABLE `emergency_alerts`
  ADD PRIMARY KEY (`alert_id`),
  ADD KEY `fk_emergency_alerts_issued_by` (`issued_by`);

--
-- Indexes for table `group_members`
--
ALTER TABLE `group_members`
  ADD PRIMARY KEY (`member_id`),
  ADD UNIQUE KEY `uq_group_contact` (`group_id`,`contact_id`),
  ADD KEY `fk_group_members_contact_id` (`contact_id`);

--
-- Indexes for table `incoming_messages`
--
ALTER TABLE `incoming_messages`
  ADD PRIMARY KEY (`incoming_id`),
  ADD KEY `fk_incoming_messages_contact_id` (`contact_id`),
  ADD KEY `fk_incoming_messages_handled_by` (`handled_by`);

--
-- Indexes for table `messages`
--
ALTER TABLE `messages`
  ADD PRIMARY KEY (`message_id`),
  ADD KEY `idx_messages_status` (`status`),
  ADD KEY `idx_messages_contact` (`contact_id`),
  ADD KEY `fk_messages_campaign_id` (`campaign_id`);

--
-- Indexes for table `message_templates`
--
ALTER TABLE `message_templates`
  ADD PRIMARY KEY (`template_id`),
  ADD UNIQUE KEY `template_name` (`template_name`);

--
-- Indexes for table `sms_credits`
--
ALTER TABLE `sms_credits`
  ADD PRIMARY KEY (`credit_id`);

--
-- Indexes for table `terms`
--
ALTER TABLE `terms`
  ADD PRIMARY KEY (`term_id`),
  ADD UNIQUE KEY `uq_term_year_name` (`academic_year`,`term_name`);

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
-- AUTO_INCREMENT for table `announcements`
--
ALTER TABLE `announcements`
  MODIFY `announcement_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `audit_log`
--
ALTER TABLE `audit_log`
  MODIFY `log_id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `campaigns`
--
ALTER TABLE `campaigns`
  MODIFY `campaign_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `classes`
--
ALTER TABLE `classes`
  MODIFY `class_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `contacts`
--
ALTER TABLE `contacts`
  MODIFY `contact_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `contact_groups`
--
ALTER TABLE `contact_groups`
  MODIFY `group_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `delivery_reports`
--
ALTER TABLE `delivery_reports`
  MODIFY `report_id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `emergency_alerts`
--
ALTER TABLE `emergency_alerts`
  MODIFY `alert_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `group_members`
--
ALTER TABLE `group_members`
  MODIFY `member_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `incoming_messages`
--
ALTER TABLE `incoming_messages`
  MODIFY `incoming_id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `messages`
--
ALTER TABLE `messages`
  MODIFY `message_id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `message_templates`
--
ALTER TABLE `message_templates`
  MODIFY `template_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `sms_credits`
--
ALTER TABLE `sms_credits`
  MODIFY `credit_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `terms`
--
ALTER TABLE `terms`
  MODIFY `term_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `announcements`
--
ALTER TABLE `announcements`
  ADD CONSTRAINT `fk_announcements_term_id` FOREIGN KEY (`term_id`) REFERENCES `terms` (`term_id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `audit_log`
--
ALTER TABLE `audit_log`
  ADD CONSTRAINT `fk_audit_log_user_id` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `campaigns`
--
ALTER TABLE `campaigns`
  ADD CONSTRAINT `fk_campaigns_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_campaigns_group_id` FOREIGN KEY (`group_id`) REFERENCES `contact_groups` (`group_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_campaigns_template_id` FOREIGN KEY (`template_id`) REFERENCES `message_templates` (`template_id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `contacts`
--
ALTER TABLE `contacts`
  ADD CONSTRAINT `fk_contacts_class_id` FOREIGN KEY (`class_id`) REFERENCES `classes` (`class_id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `delivery_reports`
--
ALTER TABLE `delivery_reports`
  ADD CONSTRAINT `fk_delivery_reports_message_id` FOREIGN KEY (`message_id`) REFERENCES `messages` (`message_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `emergency_alerts`
--
ALTER TABLE `emergency_alerts`
  ADD CONSTRAINT `fk_emergency_alerts_issued_by` FOREIGN KEY (`issued_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `group_members`
--
ALTER TABLE `group_members`
  ADD CONSTRAINT `fk_group_members_contact_id` FOREIGN KEY (`contact_id`) REFERENCES `contacts` (`contact_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_group_members_group_id` FOREIGN KEY (`group_id`) REFERENCES `contact_groups` (`group_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `incoming_messages`
--
ALTER TABLE `incoming_messages`
  ADD CONSTRAINT `fk_incoming_messages_contact_id` FOREIGN KEY (`contact_id`) REFERENCES `contacts` (`contact_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_incoming_messages_handled_by` FOREIGN KEY (`handled_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `messages`
--
ALTER TABLE `messages`
  ADD CONSTRAINT `fk_messages_campaign_id` FOREIGN KEY (`campaign_id`) REFERENCES `campaigns` (`campaign_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_messages_contact_id` FOREIGN KEY (`contact_id`) REFERENCES `contacts` (`contact_id`) ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
