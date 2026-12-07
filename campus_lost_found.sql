-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 07, 2026 at 03:21 AM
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
-- Database: `campus_lost_found`
--

-- --------------------------------------------------------

--
-- Table structure for table `activity_logs`
--

CREATE TABLE `activity_logs` (
  `log_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `action` varchar(100) NOT NULL,
  `entity_type` varchar(50) DEFAULT NULL,
  `entity_id` int(11) DEFAULT NULL,
  `details` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `activity_logs`
--

INSERT INTO `activity_logs` (`log_id`, `user_id`, `action`, `entity_type`, `entity_id`, `details`, `created_at`) VALUES
(1, 3, 'Submitted feedback', 'feedback', 1, 'Rated item #6 (Blue Water Bottle) 4/5.', '2026-11-26 17:28:25');

-- --------------------------------------------------------

--
-- Table structure for table `ai_matching_cache`
--

CREATE TABLE `ai_matching_cache` (
  `cache_id` int(11) NOT NULL,
  `source_item_id` int(11) NOT NULL,
  `candidate_item_id` int(11) NOT NULL,
  `source_item_hash` char(64) NOT NULL,
  `candidate_item_hash` char(64) NOT NULL,
  `match_score` tinyint(3) UNSIGNED NOT NULL,
  `match_reason` text DEFAULT NULL,
  `match_source` varchar(30) DEFAULT 'Groq AI',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `ai_matching_cache`
--

INSERT INTO `ai_matching_cache` (`cache_id`, `source_item_id`, `candidate_item_id`, `source_item_hash`, `candidate_item_hash`, `match_score`, `match_reason`, `match_source`, `created_at`, `updated_at`) VALUES
(1, 5, 8, 'd42220e1f7c1c79fb4a7bb70fa6664b5c0dcc14c6bd9ef15bef0dcd08db9539b', 'a2710987483b04d211bc7a9ec29f1850c5ba9bc21bb6d2564a999408361989c6', 90, 'Same name, category, color, and location (classroom).', 'Groq AI', '2026-11-24 17:27:33', '2026-11-24 17:27:33'),
(2, 5, 7, 'd42220e1f7c1c79fb4a7bb70fa6664b5c0dcc14c6bd9ef15bef0dcd08db9539b', 'bad146e8ed3484693cc1e0f3dbc249a9786c159fdfd425be0733d796c5712c40', 0, 'Different category and name.', 'Groq AI', '2026-11-24 17:27:33', '2026-11-24 17:27:33'),
(3, 5, 2, 'd42220e1f7c1c79fb4a7bb70fa6664b5c0dcc14c6bd9ef15bef0dcd08db9539b', '68571d40cc4df8441fc2c0215966fddf2ca0bda6852d83873b1882505f431b90', 0, 'Different category and name.', 'Groq AI', '2026-11-24 17:27:33', '2026-11-24 17:27:33'),
(4, 7, 4, 'bad146e8ed3484693cc1e0f3dbc249a9786c159fdfd425be0733d796c5712c40', 'e5455078d4da61d9a10bcbaa77718eebfa7ab9efb510b46ef83ceb1e46c1d547', 10, 'Both are in the Electronics category, but the reported item is a USB pen drive while the possible item is a watch, which are different types.', 'Groq AI', '2026-11-26 17:54:43', '2026-11-26 17:54:43'),
(5, 7, 5, 'bad146e8ed3484693cc1e0f3dbc249a9786c159fdfd425be0733d796c5712c40', 'd42220e1f7c1c79fb4a7bb70fa6664b5c0dcc14c6bd9ef15bef0dcd08db9539b', 5, 'The reported item is an Electronics item, whereas the possible item is a Calculator; the categories differ and the descriptions do not match.', 'Groq AI', '2026-11-26 17:54:43', '2026-11-26 17:54:43'),
(6, 7, 3, 'bad146e8ed3484693cc1e0f3dbc249a9786c159fdfd425be0733d796c5712c40', '9d6a77c49214630bd7e3c078feddd9b789f273bce99ad01653f828c1b34eb5c5', 0, 'The reported item is an Electronics item found in a computer lab, while the possible item is a water bottle found in the library; no common attributes.', 'Groq AI', '2026-11-26 17:54:43', '2026-11-26 17:54:43'),
(7, 8, 5, 'a2710987483b04d211bc7a9ec29f1850c5ba9bc21bb6d2564a999408361989c6', 'd42220e1f7c1c79fb4a7bb70fa6664b5c0dcc14c6bd9ef15bef0dcd08db9539b', 90, 'Same name, category, location, and color.', 'Groq AI', '2026-11-26 17:55:19', '2026-11-26 17:55:19'),
(8, 8, 4, 'a2710987483b04d211bc7a9ec29f1850c5ba9bc21bb6d2564a999408361989c6', 'e5455078d4da61d9a10bcbaa77718eebfa7ab9efb510b46ef83ceb1e46c1d547', 20, 'Same location but different name and category.', 'Groq AI', '2026-11-26 17:55:19', '2026-11-26 17:55:19'),
(9, 8, 3, 'a2710987483b04d211bc7a9ec29f1850c5ba9bc21bb6d2564a999408361989c6', '9d6a77c49214630bd7e3c078feddd9b789f273bce99ad01653f828c1b34eb5c5', 5, 'No matching name, category, or location.', 'Groq AI', '2026-11-26 17:55:19', '2026-11-26 17:55:19'),
(10, 2, 5, '68571d40cc4df8441fc2c0215966fddf2ca0bda6852d83873b1882505f431b90', 'd42220e1f7c1c79fb4a7bb70fa6664b5c0dcc14c6bd9ef15bef0dcd08db9539b', 10, 'Both items are found/lost in a classroom setting, but the names, categories, and descriptions differ significantly.', 'Groq AI', '2026-11-26 18:04:02', '2026-11-26 18:04:02'),
(11, 2, 4, '68571d40cc4df8441fc2c0215966fddf2ca0bda6852d83873b1882505f431b90', 'e5455078d4da61d9a10bcbaa77718eebfa7ab9efb510b46ef83ceb1e46c1d547', 20, 'Both items are reported in a classroom location, but the item types and categories are unrelated.', 'Groq AI', '2026-11-26 18:04:02', '2026-11-26 18:04:02'),
(12, 2, 3, '68571d40cc4df8441fc2c0215966fddf2ca0bda6852d83873b1882505f431b90', '9d6a77c49214630bd7e3c078feddd9b789f273bce99ad01653f828c1b34eb5c5', 5, 'Only the general location type (classroom vs library) is somewhat similar; all other attributes differ.', 'Groq AI', '2026-11-26 18:04:02', '2026-11-26 18:04:02'),
(13, 5, 9, 'd42220e1f7c1c79fb4a7bb70fa6664b5c0dcc14c6bd9ef15bef0dcd08db9539b', 'daebe8112d585288de85c62ce5d20e8f55b0fe0348174bcc1177e6458e6cc119', 0, 'Different category, name, location, and description.', 'Groq AI', '2026-11-30 04:38:10', '2026-11-30 04:38:10'),
(14, 14, 13, 'e413d94c5d24bfbc46d31906ffdba7bc765cfa1bc5b64fd8afab0269bd447218', '58d65bf5d84de5a108b4f2508b710aae6e137183d6e93b2b82a83997240c5153', 85, 'Same category (ID Card), similar name and description (blue header, photo), and both located in the Engineering building area.', 'Groq AI', '2026-12-06 19:00:34', '2026-12-06 19:30:12');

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
(1, 'Mobile'),
(2, 'ID Card'),
(3, 'Book'),
(4, 'Wallet'),
(5, 'Calculator'),
(6, 'Electronics'),
(7, 'Other');

-- --------------------------------------------------------

--
-- Table structure for table `claims`
--

CREATE TABLE `claims` (
  `claim_id` int(11) NOT NULL,
  `item_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `claim_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `claim_status` varchar(20) DEFAULT 'Pending',
  `claim_message` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `claims`
--

INSERT INTO `claims` (`claim_id`, `item_id`, `user_id`, `claim_date`, `claim_status`, `claim_message`) VALUES
(1, 6, 3, '2026-11-11 20:51:57', 'Approved', 'This blue water bottle belongs to me. I lost it on campus recently. It has some personal marks that can help identify it. I can provide more details if needed. Please let me know how I can collect it.'),
(2, 7, 3, '2026-11-16 18:39:47', 'Pending', 'I lost my pen drive on campus. It is a black USB flash drive containing my personal academic files and important documents. I believe someone may have found it and submitted it to the Lost & Found system. Please verify my claim and help me recover my pen drive. I can provide additional details to confirm ownership.');

--
-- Triggers `claims`
--
DELIMITER $$
CREATE TRIGGER `trg_after_claim_insert` AFTER INSERT ON `claims` FOR EACH ROW INSERT INTO activity_logs (user_id, action, entity_type, entity_id, details)
VALUES (NEW.user_id, 'claim_submitted', 'claim', NEW.claim_id, CONCAT('Submitted claim for item #', NEW.item_id))
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `claim_verifications`
--

CREATE TABLE `claim_verifications` (
  `verification_id` int(11) NOT NULL,
  `claim_id` int(11) NOT NULL,
  `verified_by` int(11) NOT NULL,
  `verification_status` enum('Pending','Approved','Rejected') DEFAULT 'Pending',
  `verification_note` text DEFAULT NULL,
  `verified_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `claim_verifications`
--

INSERT INTO `claim_verifications` (`verification_id`, `claim_id`, `verified_by`, `verification_status`, `verification_note`, `verified_at`) VALUES
(1, 1, 4, 'Approved', 'Demo approval for testing. Student\'s claim has been reviewed and approved.', '2026-11-12 14:34:44'),
(2, 2, 4, 'Pending', 'Please provide the USB brand, storage capacity, and any unique identifying features so we can verify your ownership before approving the claim.\r\n\r\nThank you,\r\nCampusFind Admin Team', '2026-11-22 21:07:40');

-- --------------------------------------------------------

--
-- Table structure for table `feedback`
--

CREATE TABLE `feedback` (
  `feedback_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `item_id` int(11) DEFAULT NULL,
  `rating` tinyint(4) NOT NULL,
  `comment` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ;

--
-- Dumping data for table `feedback`
--

INSERT INTO `feedback` (`feedback_id`, `user_id`, `item_id`, `rating`, `comment`, `created_at`) VALUES
(1, 3, 6, 4, NULL, '2026-11-26 17:28:25');

-- --------------------------------------------------------

--
-- Table structure for table `items`
--

CREATE TABLE `items` (
  `item_id` int(11) NOT NULL,
  `description` text NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `category_id` int(11) DEFAULT NULL,
  `item_name` varchar(100) DEFAULT NULL,
  `location` varchar(150) DEFAULT NULL,
  `color` varchar(100) DEFAULT NULL,
  `brand` varchar(100) DEFAULT NULL,
  `item_date` date DEFAULT NULL,
  `post_type` enum('Lost','Found') DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'Active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `items`
--

INSERT INTO `items` (`item_id`, `description`, `user_id`, `category_id`, `item_name`, `location`, `color`, `brand`, `item_date`, `post_type`, `status`, `created_at`) VALUES
(1, 'Black mobile phone lost on campus', 1, 1, 'Samsung Mobile', 'Library', NULL, NULL, '2026-10-15', 'Lost', 'Returned', '2026-10-15 07:08:03'),
(2, 'Student ID card found near classroom', 1, 2, 'Student ID Card', 'Building A', NULL, NULL, '2026-10-15', 'Found', 'Active', '2026-10-15 07:11:10'),
(3, 'Blue bottle lost near library', NULL, 7, 'Blue Water Bottle', 'Central Library', NULL, NULL, '2026-10-16', 'Lost', 'Active', '2026-10-16 15:13:30'),
(4, '4th floor classroom', NULL, 6, 'Watch', 'Classroom', NULL, NULL, '2026-11-04', 'Lost', 'Active', '2026-11-05 18:58:14'),
(5, 'I lost my scientific calculator on campus. It is black in color and has a grey cover.', 2, 5, 'Scientific Calculator', 'Classroom (215)', NULL, NULL, '2026-11-10', 'Lost', 'Active', '2026-11-11 15:52:43'),
(6, 'A blue water bottle was found on the campus. It is in good condition. The owner can identify it by providing the correct details.', 2, 7, 'Blue Water Bottle', 'Library', NULL, NULL, '2026-11-12', 'Found', 'Returned', '2026-11-11 17:07:01'),
(7, 'A black USB pen drive was found near a computer in the university computer lab. The owner can claim it after providing proper identification and proof of ownership.', 2, 6, 'USB Pen Drive', 'Computer Lab(410)', NULL, NULL, '2026-11-14', 'Found', 'Active', '2026-11-15 22:01:50'),
(8, 'A scientific calculator was found on the university campus. It is black in color and appears to be in good condition. The owner can contact me with proper identification to claim it.', 3, 5, 'Scientific Calculator', 'Classroom', NULL, NULL, '2026-11-10', 'Found', 'Active', '2026-11-23 15:26:00'),
(9, 'A boxed book set titled \'Computer Networking\' by Russell Scott, featuring a white main cover with network diagrams, alongside a blue spine for \'Networking for Beginners\' and a red spine for \'Computer Networking Beginner\'s Guide\'.', 2, 3, 'Computer Networking Book Set', 'Library', NULL, NULL, '2026-11-25', 'Found', 'Active', '2026-11-26 18:36:36'),
(10, 'A pair of black wireless earbuds with stems, accompanied by their matching charging case featuring the Noise brand logo on top. The earbuds have silicone tips and a sleek, modern finish.', 2, 6, 'Wireless Earbuds', 'Central Library', NULL, NULL, '2026-11-29', 'Lost', 'Active', '2026-11-30 05:24:50'),
(11, 'I misplaced my black Samsung phone around the library. It has a clear protective case and a small scratch near the lower-left corner. The screen was working when I last used it. [CF-DEMO-1-LOST]', 9, 1, 'Samsung Galaxy Phone', 'Central Library, 2nd Floor', 'Black', 'Samsung', '2026-12-06', 'Lost', 'Active', '2026-12-06 18:37:23'),
(12, 'An Android mobile was found on a chair near the cafeteria entrance. It looks dark grey or black and has a transparent case. There seems to be a tiny mark near one corner. The brand is not clearly visible. [CF-DEMO-1-FOUND]', 14, 1, 'Android Smartphone', 'Cafeteria Entrance', 'Dark Grey', 'Not sure', '2026-12-06', 'Found', 'Active', '2026-12-06 18:37:23'),
(13, 'I lost my university identity card after class. It was attached to a red neck strap. The card has a blue header and my photo on the left side. Please let me know if you find it. [CF-DEMO-2-LOST]', 10, 2, 'University Student ID', 'Engineering Building, Room 204', 'Blue and White', 'University', '2026-12-06', 'Lost', 'Active', '2026-12-06 18:37:23'),
(14, 'A campus ID card was picked up from the staircase. It has a blue design at the top and a photograph. No lanyard was attached when it was found. [CF-DEMO-2-FOUND]', 15, 2, 'Student Identity Card', 'Engineering Block Staircase', 'White with Blue', 'University', '2026-12-06', 'Found', 'Active', '2026-12-06 18:37:23'),
(15, 'I left a light-blue metal water flask somewhere near the computer labs. There is a small tree sticker on its side and a few dents around the bottom. It has a screw lid. [CF-DEMO-3-LOST]', 11, 7, 'Light Blue Water Flask', 'CSE Lab Corridor', 'Light Blue', 'Milton', '2026-12-06', 'Lost', 'Active', '2026-12-06 18:37:23'),
(16, 'Found a turquoise reusable bottle outside the lab rooms. It is made of metal, has a lid that twists closed, and a small nature-themed sticker. The bottom is slightly dented. [CF-DEMO-3-FOUND]', 16, 7, 'Reusable Water Bottle', 'Computer Lab Building, Ground Floor', 'Turquoise', 'Unknown', '2026-12-06', 'Found', 'Active', '2026-12-06 18:37:23'),
(17, 'My black Casio scientific calculator went missing after the mathematics lecture. It is an older model and I usually keep it inside a soft grey pouch. The back cover has a faded label. [CF-DEMO-4-LOST]', 12, 5, 'Casio Scientific Calculator', 'Lecture Room 305', 'Black', 'Casio', '2026-12-06', 'Lost', 'Active', '2026-12-06 18:37:23'),
(18, 'A black Casio calculator was left on a desk in the lecture hall. It has several scientific function keys and the protective slide cover is missing. No name could be seen on it. [CF-DEMO-4-FOUND]', 17, 5, 'Black Scientific Calculator', 'Main Lecture Hall', 'Black', 'Casio', '2026-12-06', 'Found', 'Active', '2026-12-06 18:37:23'),
(19, 'I cannot find my small brown leather wallet. It contains a few cards and some cash. There is a stitched line around the edges and the leather is worn at one corner. [CF-DEMO-5-LOST]', 13, 4, 'Leather Money Wallet', 'Main Gate Bus Queue', 'Tan Brown', 'Unknown', '2026-12-06', 'Lost', 'Active', '2026-12-06 18:37:23'),
(20, 'A compact dark-brown wallet was handed in after being seen near the campus bus stop. It has stitched edges and several card slots. The outside looks a little worn. [CF-DEMO-5-FOUND]', 18, 4, 'Brown Card Holder', 'Bus Stop Near Main Gate', 'Dark Brown', 'No visible brand', '2026-12-06', 'Found', 'Active', '2026-12-06 18:37:23'),
(21, 'I lost a small black USB memory stick, probably 32 GB. A short strip of white tape is wrapped around its body. It may have been left beside one of the desktop computers. [CF-DEMO-6-LOST]', 14, 6, 'SanDisk 32GB Flash Drive', 'Computer Lab 2', 'Black', 'SanDisk', '2026-12-06', 'Lost', 'Active', '2026-12-06 18:37:23'),
(22, 'A small black flash drive was found outside the computer laboratory. It has a little white marking or tape on the casing. The storage capacity and manufacturer are not known. [CF-DEMO-6-FOUND]', 9, 6, 'Black USB Memory Stick', 'Computer Lab Corridor', 'Black', 'Unclear', '2026-12-06', 'Found', 'Active', '2026-12-06 18:37:23'),
(23, 'I misplaced a silver metal wristwatch during an event at the auditorium. It has a round black face, thin silver hands and a linked metal strap. The clasp is a bit loose. [CF-DEMO-7-LOST]', 15, 7, 'Silver Analog Wristwatch', 'University Auditorium', 'Silver with Black Dial', 'Unknown', '2026-12-06', 'Lost', 'Active', '2026-12-06 18:37:23'),
(24, 'A round-faced watch with a steel-coloured bracelet was found in the lobby. Its dial is very dark and the strap is made of connected metal links. The clasp does not close tightly. [CF-DEMO-7-FOUND]', 10, 7, 'Metal Strap Watch', 'Seminar Hall Lobby', 'Steel Grey', 'Not visible', '2026-12-06', 'Found', 'Active', '2026-12-06 18:37:23'),
(25, 'I lost my white wireless earbuds and their small charging case. The case has a tiny grey mark on the front. I last remember using them while sitting in the cafeteria. [CF-DEMO-8-LOST]', 16, 6, 'White Bluetooth Earphones', 'Student Cafeteria', 'White', 'Unknown', '2026-12-06', 'Lost', 'Active', '2026-12-06 18:37:23'),
(26, 'A white charging case with two small wireless ear pieces inside was found on a sofa. There is a faint mark on the front of the case. No logo is visible. [CF-DEMO-8-FOUND]', 11, 6, 'Wireless Earbud Case', 'Common Room Sofa', 'Off White', 'Unknown', '2026-12-06', 'Found', 'Active', '2026-12-06 18:37:23'),
(27, 'I left a blue spiral-bound notebook in the reading area. It contains handwritten calculus and programming notes. A few pages near the back have folded corners. [CF-DEMO-9-LOST]', 17, 3, 'Blue Class Notes Notebook', 'Central Library Reading Area', 'Royal Blue', 'Unknown', '2026-12-06', 'Lost', 'Active', '2026-12-06 18:37:23'),
(28, 'Found a dark-blue notebook with metal spiral binding in a classroom. Most pages contain handwritten mathematics, formulas and some programming-related notes. Several pages are folded. [CF-DEMO-9-FOUND]', 12, 3, 'Spiral Study Notebook', 'CSE Classroom 401', 'Navy Blue', 'Unknown', '2026-12-06', 'Found', 'Active', '2026-12-06 18:37:23'),
(29, 'My dark navy backpack is missing. It has two main compartments and a small metal keychain attached to the front zipper. There may be a notebook and charger inside. [CF-DEMO-10-LOST]', 18, 7, 'Navy College Backpack', 'Campus Bus Stop', 'Navy Blue', 'Unknown', '2026-12-06', 'Lost', 'Active', '2026-12-06 18:37:23'),
(30, 'A dark-blue backpack was brought to the security desk. It has multiple zipped sections and a small key ring hanging from the front zip. The owner should describe the contents to claim it. [CF-DEMO-10-FOUND]', 13, 7, 'Dark Blue School Bag', 'Main Campus Gate Security Desk', 'Deep Blue', 'Unknown', '2026-12-06', 'Found', 'Active', '2026-12-06 18:37:23');

-- --------------------------------------------------------

--
-- Table structure for table `item_images`
--

CREATE TABLE `item_images` (
  `image_id` int(11) NOT NULL,
  `item_id` int(11) NOT NULL,
  `image_path` varchar(255) NOT NULL,
  `uploaded_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `item_images`
--

INSERT INTO `item_images` (`image_id`, `item_id`, `image_path`, `uploaded_at`) VALUES
(1, 5, 'uploads/items/0161c82644d4f94dad8b756a7eab7173.png', '2026-11-11 15:52:43'),
(2, 6, 'uploads/items/81c511a148b844d051754c8c5daafbcd.png', '2026-11-11 17:07:01'),
(3, 7, 'uploads/items/2f98d4dc86cc1acb280aaca6ddf2817c.png', '2026-11-15 22:01:50'),
(4, 8, 'uploads/items/4b68b3dbf1a12bba7e001ffc48b26fe0.png', '2026-11-23 15:26:00'),
(5, 9, 'uploads/items/4d2da457f5898f4d2f70dae1db39fec1.png', '2026-11-26 18:36:36'),
(6, 10, 'uploads/items/2a44a6ad21c23d1740f00857bf72425d.png', '2026-11-30 05:24:50'),
(7, 11, 'uploads/items/cf_demo_smartphone.jpg', '2026-12-06 19:30:01'),
(8, 12, 'uploads/items/cf_demo_smartphone.jpg', '2026-12-06 19:30:01'),
(9, 13, 'uploads/items/cf_demo_student_id_card.jpg', '2026-12-06 19:30:01'),
(10, 14, 'uploads/items/cf_demo_student_id_card.jpg', '2026-12-06 19:30:01'),
(11, 15, 'uploads/items/cf_demo_blue_water_bottle.jpg', '2026-12-06 19:30:01'),
(12, 16, 'uploads/items/cf_demo_blue_water_bottle.jpg', '2026-12-06 19:30:01'),
(13, 17, 'uploads/items/cf_demo_scientific_calculator.jpg', '2026-12-06 19:30:01'),
(14, 18, 'uploads/items/cf_demo_scientific_calculator.jpg', '2026-12-06 19:30:01'),
(15, 19, 'uploads/items/cf_demo_brown_wallet.jpg', '2026-12-06 19:30:01'),
(16, 20, 'uploads/items/cf_demo_brown_wallet.jpg', '2026-12-06 19:30:01'),
(17, 21, 'uploads/items/cf_demo_usb_drive.jpg', '2026-12-06 19:30:01'),
(18, 22, 'uploads/items/cf_demo_usb_drive.jpg', '2026-12-06 19:30:01'),
(19, 23, 'uploads/items/cf_demo_wrist_watch.jpg', '2026-12-06 19:30:01'),
(20, 24, 'uploads/items/cf_demo_wrist_watch.jpg', '2026-12-06 19:30:01'),
(21, 25, 'uploads/items/cf_demo_wireless_earbuds.jpg', '2026-12-06 19:30:01'),
(22, 26, 'uploads/items/cf_demo_wireless_earbuds.jpg', '2026-12-06 19:30:01'),
(23, 27, 'uploads/items/cf_demo_blue_notebook.jpg', '2026-12-06 19:30:01'),
(24, 28, 'uploads/items/cf_demo_blue_notebook.jpg', '2026-12-06 19:30:01'),
(25, 29, 'uploads/items/cf_demo_navy_backpack.jpg', '2026-12-06 19:30:01'),
(26, 30, 'uploads/items/cf_demo_navy_backpack.jpg', '2026-12-06 19:30:01');

-- --------------------------------------------------------

--
-- Table structure for table `item_matches`
--

CREATE TABLE `item_matches` (
  `match_id` int(11) NOT NULL,
  `lost_item_id` int(11) NOT NULL,
  `found_item_id` int(11) NOT NULL,
  `match_score` decimal(5,2) DEFAULT 0.00,
  `match_status` varchar(20) DEFAULT 'Pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `notification_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `title` varchar(100) NOT NULL,
  `message` text NOT NULL,
  `type` varchar(30) NOT NULL DEFAULT 'info',
  `related_id` int(11) DEFAULT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`notification_id`, `user_id`, `title`, `message`, `type`, `related_id`, `is_read`, `created_at`) VALUES
(1, 3, 'Test Notification', 'This is a test notification.', 'info', 2, 1, '2026-11-22 21:28:17');

-- --------------------------------------------------------

--
-- Table structure for table `return_records`
--

CREATE TABLE `return_records` (
  `return_id` int(11) NOT NULL,
  `claim_id` int(11) NOT NULL,
  `item_id` int(11) NOT NULL,
  `returned_to_user_id` int(11) NOT NULL,
  `returned_by_user_id` int(11) NOT NULL,
  `handover_note` text DEFAULT NULL,
  `returned_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `return_records`
--

INSERT INTO `return_records` (`return_id`, `claim_id`, `item_id`, `returned_to_user_id`, `returned_by_user_id`, `handover_note`, `returned_at`) VALUES
(1, 1, 6, 3, 4, 'Demo approval for testing. Student\'s claim has been reviewed and approved.', '2026-11-12 14:34:44');

--
-- Triggers `return_records`
--
DELIMITER $$
CREATE TRIGGER `trg_after_return_insert` AFTER INSERT ON `return_records` FOR EACH ROW INSERT INTO activity_logs (user_id, action, entity_type, entity_id, details)
VALUES (NEW.returned_by_user_id, 'item_returned', 'item', NEW.item_id, CONCAT('Item returned to user #', NEW.returned_to_user_id))
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `saved_items`
--

CREATE TABLE `saved_items` (
  `saved_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `item_id` int(11) NOT NULL,
  `saved_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `saved_items`
--

INSERT INTO `saved_items` (`saved_id`, `user_id`, `item_id`, `saved_at`) VALUES
(2, 3, 4, '2026-11-15 19:36:42'),
(3, 3, 2, '2026-11-15 19:36:44'),
(4, 2, 7, '2026-11-16 05:42:50'),
(5, 8, 7, '2026-11-17 16:45:17');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `student_id` varchar(30) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('student','admin') NOT NULL DEFAULT 'student'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `name`, `student_id`, `email`, `phone`, `password`, `role`) VALUES
(1, 'Dipa', '2264', 'sabihadipa61@gmail.com', '01761614461', 'dipa_123', 'student'),
(2, 'Sabiha Dipa', '41240202264', 'sabihadipa231@gmail.com', '01761614461', '$2y$10$loIrp7ovz46VnAcCy0gjhOa3IV30ykRlWM1TWTUWZTlw4Mzdhu1GW', 'student'),
(3, 'Tazim', '002264', 'tazim123@gmail.com', '017xxxxxxxx', '$2y$10$HDTbidU81omMGCUA8hH6cONVPovw8dMjC3PiqudKYZghHmsgy3GEG', 'student'),
(4, 'CampusFind Admin', 'ADMIN001', 'admin@campusfind.com', '01700000000', '$2y$10$A6xvUHs2H4OhPgdQVApJTeTog.hRDT.dZifB7.yuV.AgqKpmxCcjy', 'admin'),
(8, 'Nusrat Jahan', '2254', 'nusratjahannusratjahan98@gmail.com', '01700000000', '$2y$10$XjjVAHFxFnNPEidwWNeiRuWWldZDCSz4ISUIfOUE83dq/zY9TBzG2', 'student'),
(9, 'CampusFind Demo Student 01', 'CFDEMO202601', 'demo.student01@campusfind.test', '01990000001', '$2y$10$n8MBmkjScA.oQQN/mOOw8OfaJ5xRroVDtuZ/ss1Ne0AlnqWFuzlbm', 'student'),
(10, 'CampusFind Demo Student 02', 'CFDEMO202602', 'demo.student02@campusfind.test', '01990000002', '$2y$10$n8MBmkjScA.oQQN/mOOw8OfaJ5xRroVDtuZ/ss1Ne0AlnqWFuzlbm', 'student'),
(11, 'CampusFind Demo Student 03', 'CFDEMO202603', 'demo.student03@campusfind.test', '01990000003', '$2y$10$n8MBmkjScA.oQQN/mOOw8OfaJ5xRroVDtuZ/ss1Ne0AlnqWFuzlbm', 'student'),
(12, 'CampusFind Demo Student 04', 'CFDEMO202604', 'demo.student04@campusfind.test', '01990000004', '$2y$10$n8MBmkjScA.oQQN/mOOw8OfaJ5xRroVDtuZ/ss1Ne0AlnqWFuzlbm', 'student'),
(13, 'CampusFind Demo Student 05', 'CFDEMO202605', 'demo.student05@campusfind.test', '01990000005', '$2y$10$n8MBmkjScA.oQQN/mOOw8OfaJ5xRroVDtuZ/ss1Ne0AlnqWFuzlbm', 'student'),
(14, 'CampusFind Demo Student 06', 'CFDEMO202606', 'demo.student06@campusfind.test', '01990000006', '$2y$10$n8MBmkjScA.oQQN/mOOw8OfaJ5xRroVDtuZ/ss1Ne0AlnqWFuzlbm', 'student'),
(15, 'CampusFind Demo Student 07', 'CFDEMO202607', 'demo.student07@campusfind.test', '01990000007', '$2y$10$n8MBmkjScA.oQQN/mOOw8OfaJ5xRroVDtuZ/ss1Ne0AlnqWFuzlbm', 'student'),
(16, 'CampusFind Demo Student 08', 'CFDEMO202608', 'demo.student08@campusfind.test', '01990000008', '$2y$10$n8MBmkjScA.oQQN/mOOw8OfaJ5xRroVDtuZ/ss1Ne0AlnqWFuzlbm', 'student'),
(17, 'CampusFind Demo Student 09', 'CFDEMO202609', 'demo.student09@campusfind.test', '01990000009', '$2y$10$n8MBmkjScA.oQQN/mOOw8OfaJ5xRroVDtuZ/ss1Ne0AlnqWFuzlbm', 'student'),
(18, 'CampusFind Demo Student 10', 'CFDEMO202610', 'demo.student10@campusfind.test', '01990000010', '$2y$10$n8MBmkjScA.oQQN/mOOw8OfaJ5xRroVDtuZ/ss1Ne0AlnqWFuzlbm', 'student');

-- --------------------------------------------------------

--
-- Stand-in structure for view `vw_unclaimed_found_items`
-- (See below for the actual view)
--
CREATE TABLE `vw_unclaimed_found_items` (
`item_id` int(11)
,`item_name` varchar(100)
,`location` varchar(150)
,`item_date` date
,`category_name` varchar(50)
,`reported_by` varchar(100)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `vw_user_activity_summary`
-- (See below for the actual view)
--
CREATE TABLE `vw_user_activity_summary` (
`user_id` int(11)
,`name` varchar(100)
,`student_id` varchar(30)
,`total_posts` bigint(21)
,`total_claims` bigint(21)
,`items_recovered` bigint(21)
,`avg_rating` decimal(5,1)
);

-- --------------------------------------------------------

--
-- Structure for view `vw_unclaimed_found_items`
--
DROP TABLE IF EXISTS `vw_unclaimed_found_items`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vw_unclaimed_found_items`  AS SELECT `i`.`item_id` AS `item_id`, `i`.`item_name` AS `item_name`, `i`.`location` AS `location`, `i`.`item_date` AS `item_date`, (select `c`.`category_name` from `categories` `c` where `c`.`category_id` = `i`.`category_id`) AS `category_name`, (select `u`.`name` from `users` `u` where `u`.`user_id` = `i`.`user_id`) AS `reported_by` FROM `items` AS `i` WHERE `i`.`post_type` = 'Found' AND `i`.`status` = 'Active' AND !exists(select 1 from `claims` `cl` where `cl`.`item_id` = `i`.`item_id` limit 1) ;

-- --------------------------------------------------------

--
-- Structure for view `vw_user_activity_summary`
--
DROP TABLE IF EXISTS `vw_user_activity_summary`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vw_user_activity_summary`  AS SELECT `u`.`user_id` AS `user_id`, `u`.`name` AS `name`, `u`.`student_id` AS `student_id`, (select count(0) from `items` `i` where `i`.`user_id` = `u`.`user_id`) AS `total_posts`, (select count(0) from `claims` `c` where `c`.`user_id` = `u`.`user_id`) AS `total_claims`, (select count(0) from `return_records` `r` where `r`.`returned_to_user_id` = `u`.`user_id`) AS `items_recovered`, (select round(avg(`f`.`rating`),1) from `feedback` `f` where `f`.`user_id` = `u`.`user_id`) AS `avg_rating` FROM `users` AS `u` WHERE `u`.`role` = 'student' ;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD PRIMARY KEY (`log_id`),
  ADD KEY `fk_activity_user` (`user_id`);

--
-- Indexes for table `ai_matching_cache`
--
ALTER TABLE `ai_matching_cache`
  ADD PRIMARY KEY (`cache_id`),
  ADD UNIQUE KEY `unique_item_pair` (`source_item_id`,`candidate_item_id`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`category_id`);

--
-- Indexes for table `claims`
--
ALTER TABLE `claims`
  ADD PRIMARY KEY (`claim_id`),
  ADD KEY `item_id` (`item_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `claim_verifications`
--
ALTER TABLE `claim_verifications`
  ADD PRIMARY KEY (`verification_id`),
  ADD KEY `fk_verification_claim` (`claim_id`),
  ADD KEY `fk_verification_admin` (`verified_by`);

--
-- Indexes for table `feedback`
--
ALTER TABLE `feedback`
  ADD PRIMARY KEY (`feedback_id`),
  ADD UNIQUE KEY `unique_feedback_user_item` (`user_id`,`item_id`),
  ADD KEY `fk_feedback_item` (`item_id`);

--
-- Indexes for table `items`
--
ALTER TABLE `items`
  ADD PRIMARY KEY (`item_id`),
  ADD KEY `fk_items_user` (`user_id`),
  ADD KEY `fk_items_category` (`category_id`);

--
-- Indexes for table `item_images`
--
ALTER TABLE `item_images`
  ADD PRIMARY KEY (`image_id`),
  ADD KEY `fk_item_images_item` (`item_id`);

--
-- Indexes for table `item_matches`
--
ALTER TABLE `item_matches`
  ADD PRIMARY KEY (`match_id`),
  ADD UNIQUE KEY `unique_item_match` (`lost_item_id`,`found_item_id`),
  ADD KEY `fk_match_found_item` (`found_item_id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`notification_id`),
  ADD KEY `idx_notifications_user_read` (`user_id`,`is_read`);

--
-- Indexes for table `return_records`
--
ALTER TABLE `return_records`
  ADD PRIMARY KEY (`return_id`),
  ADD KEY `fk_return_claim` (`claim_id`),
  ADD KEY `fk_return_item` (`item_id`),
  ADD KEY `fk_return_receiver` (`returned_to_user_id`),
  ADD KEY `fk_return_giver` (`returned_by_user_id`);

--
-- Indexes for table `saved_items`
--
ALTER TABLE `saved_items`
  ADD PRIMARY KEY (`saved_id`),
  ADD UNIQUE KEY `unique_saved_item` (`user_id`,`item_id`),
  ADD KEY `fk_saved_item` (`item_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `unique_student_id` (`student_id`),
  ADD UNIQUE KEY `unique_email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `activity_logs`
--
ALTER TABLE `activity_logs`
  MODIFY `log_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `ai_matching_cache`
--
ALTER TABLE `ai_matching_cache`
  MODIFY `cache_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `category_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `claims`
--
ALTER TABLE `claims`
  MODIFY `claim_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `claim_verifications`
--
ALTER TABLE `claim_verifications`
  MODIFY `verification_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `feedback`
--
ALTER TABLE `feedback`
  MODIFY `feedback_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `items`
--
ALTER TABLE `items`
  MODIFY `item_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=31;

--
-- AUTO_INCREMENT for table `item_images`
--
ALTER TABLE `item_images`
  MODIFY `image_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- AUTO_INCREMENT for table `item_matches`
--
ALTER TABLE `item_matches`
  MODIFY `match_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `notification_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `return_records`
--
ALTER TABLE `return_records`
  MODIFY `return_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `saved_items`
--
ALTER TABLE `saved_items`
  MODIFY `saved_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD CONSTRAINT `fk_activity_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `claims`
--
ALTER TABLE `claims`
  ADD CONSTRAINT `claims_ibfk_1` FOREIGN KEY (`item_id`) REFERENCES `items` (`item_id`),
  ADD CONSTRAINT `claims_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `claim_verifications`
--
ALTER TABLE `claim_verifications`
  ADD CONSTRAINT `fk_verification_admin` FOREIGN KEY (`verified_by`) REFERENCES `users` (`user_id`),
  ADD CONSTRAINT `fk_verification_claim` FOREIGN KEY (`claim_id`) REFERENCES `claims` (`claim_id`) ON DELETE CASCADE;

--
-- Constraints for table `feedback`
--
ALTER TABLE `feedback`
  ADD CONSTRAINT `fk_feedback_item` FOREIGN KEY (`item_id`) REFERENCES `items` (`item_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_feedback_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `items`
--
ALTER TABLE `items`
  ADD CONSTRAINT `fk_items_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`category_id`),
  ADD CONSTRAINT `fk_items_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `item_images`
--
ALTER TABLE `item_images`
  ADD CONSTRAINT `fk_item_images_item` FOREIGN KEY (`item_id`) REFERENCES `items` (`item_id`) ON DELETE CASCADE;

--
-- Constraints for table `item_matches`
--
ALTER TABLE `item_matches`
  ADD CONSTRAINT `fk_match_found_item` FOREIGN KEY (`found_item_id`) REFERENCES `items` (`item_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_match_lost_item` FOREIGN KEY (`lost_item_id`) REFERENCES `items` (`item_id`) ON DELETE CASCADE;

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `fk_notifications_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `return_records`
--
ALTER TABLE `return_records`
  ADD CONSTRAINT `fk_return_claim` FOREIGN KEY (`claim_id`) REFERENCES `claims` (`claim_id`),
  ADD CONSTRAINT `fk_return_giver` FOREIGN KEY (`returned_by_user_id`) REFERENCES `users` (`user_id`),
  ADD CONSTRAINT `fk_return_item` FOREIGN KEY (`item_id`) REFERENCES `items` (`item_id`),
  ADD CONSTRAINT `fk_return_receiver` FOREIGN KEY (`returned_to_user_id`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `saved_items`
--
ALTER TABLE `saved_items`
  ADD CONSTRAINT `fk_saved_item` FOREIGN KEY (`item_id`) REFERENCES `items` (`item_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_saved_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
