-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 04, 2026 at 05:00 AM
-- Server version: 10.11.19-MariaDB
-- PHP Version: 8.5.13

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `corelane_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `about_features`
--

CREATE TABLE `about_features` (
  `id` int(10) UNSIGNED NOT NULL,
  `title` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `icon` varchar(100) DEFAULT NULL,
  `icon_color` varchar(30) DEFAULT NULL,
  `background_color` varchar(30) DEFAULT NULL,
  `link` varchar(500) DEFAULT NULL,
  `display_order` int(11) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `about_features`
--

INSERT INTO `about_features` (`id`, `title`, `description`, `icon`, `icon_color`, `background_color`, `link`, `display_order`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Computer Sales', 'Get the right laptop or desktop for work, study or everyday use.', 'Monitor', '#7442d7', '#f1ecfa', '#products', 1, 1, '2026-12-03 08:18:13', '2026-12-03 08:18:13'),
(2, 'Service Support', 'Keep your devices running smoothly with reliable and professional service support.', 'Settings', '#df8437', '#fcf1e4', '#services', 2, 1, '2026-12-03 08:18:13', '2026-12-03 08:18:13'),
(3, 'Accessories & Peripherals', 'Enhance your setup with quality accessories and performance peripherals.', 'Mic', '#7442d7', '#f1ecfa', '#products', 3, 1, '2026-12-03 08:18:13', '2026-12-03 08:18:13');

-- --------------------------------------------------------

--
-- Table structure for table `about_section`
--

CREATE TABLE `about_section` (
  `id` int(10) UNSIGNED NOT NULL,
  `badge_text` varchar(150) DEFAULT NULL,
  `title` varchar(255) DEFAULT NULL,
  `highlighted_title` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `image` varchar(500) DEFAULT NULL,
  `first_badge_title` varchar(150) DEFAULT NULL,
  `first_badge_description` varchar(255) DEFAULT NULL,
  `first_badge_icon` varchar(100) DEFAULT NULL,
  `second_badge_title` varchar(150) DEFAULT NULL,
  `second_badge_description` varchar(255) DEFAULT NULL,
  `second_badge_icon` varchar(100) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `about_section`
--

INSERT INTO `about_section` (`id`, `badge_text`, `title`, `highlighted_title`, `description`, `image`, `first_badge_title`, `first_badge_description`, `first_badge_icon`, `second_badge_title`, `second_badge_description`, `second_badge_icon`, `is_active`, `updated_at`) VALUES
(1, 'ABOUT US', 'Your Trusted Partner', 'for Computer Solutions', 'We provide a complete range of computer solutions, including laptop and desktop sales, professional computer service, and a wide selection of accessories and peripherals – all designed to meet your personal and business needs.', '/images/about-computer.png', 'Reliable Solutions', 'For home, office and business.', 'ShieldCheck', 'Quality Products', 'Trusted brands. Better performance.', 'Monitor', 1, '2026-12-03 18:33:09');

-- --------------------------------------------------------

--
-- Table structure for table `admin_login_attempts`
--

CREATE TABLE `admin_login_attempts` (
  `attempt_key` char(64) NOT NULL,
  `attempts` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `window_started_at` datetime NOT NULL,
  `blocked_until` datetime DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `admin_users`
--

CREATE TABLE `admin_users` (
  `id` int(10) UNSIGNED NOT NULL,
  `full_name` varchar(150) NOT NULL,
  `username` varchar(100) NOT NULL,
  `email` varchar(190) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('superadmin','admin') DEFAULT 'admin',
  `is_active` tinyint(1) DEFAULT 1,
  `last_login` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `admin_users`
--

INSERT INTO `admin_users` (`id`, `full_name`, `username`, `email`, `password_hash`, `role`, `is_active`, `last_login`, `created_at`, `updated_at`) VALUES
(1, 'Corelane Administrator', 'admin', 'tangelraj@gmail.com', '$2y$12$s7zdkOv.jpSPVO5dbuTI.uShluVI8/Zo51RPStfexwtMS1CFt2wJu', 'superadmin', 1, '2026-12-04 09:07:49', '2026-12-03 09:33:06', '2026-12-04 03:37:49');

-- --------------------------------------------------------

--
-- Table structure for table `contact_enquiries`
--

CREATE TABLE `contact_enquiries` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(150) NOT NULL,
  `email` varchar(190) DEFAULT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `company` varchar(200) DEFAULT NULL,
  `subject` varchar(255) DEFAULT NULL,
  `enquiry_type` varchar(150) DEFAULT NULL,
  `message` text NOT NULL,
  `status` enum('new','read','replied','closed') DEFAULT 'new',
  `admin_notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `contact_enquiries`
--

INSERT INTO `contact_enquiries` (`id`, `name`, `email`, `phone`, `company`, `subject`, `enquiry_type`, `message`, `status`, `admin_notes`, `created_at`, `updated_at`) VALUES
(1, 'TEST - Customer One', 'customer1@example.com', NULL, 'Test Technologies', 'Laptop Purchase', 'Product Enquiry', 'I would like to know the available laptops and prices.', 'new', NULL, '2026-12-03 12:16:01', '2026-12-03 12:16:01'),
(2, 'TEST - Customer Two', 'customer2@example.com', NULL, 'Test Solutions', 'Desktop Repair', 'Service Enquiry', 'My desktop computer is running slowly. Please provide service details.', 'new', NULL, '2026-12-03 12:16:01', '2026-12-03 12:16:01'),
(3, 'TEST - Customer Three', 'customer3@example.com', NULL, NULL, 'Networking Products', 'Product Enquiry', 'I need networking accessories for my office.', 'replied', 'Test follow-up note.', '2026-12-03 12:16:01', '2026-12-03 12:16:01'),
(4, 'Test Customer', 'customer@example.com', '9876543210', NULL, NULL, 'Laptop Sales', 'Testing customer enquiry submission.', 'new', NULL, '2026-12-03 19:09:37', '2026-12-03 19:09:37'),
(5, 'Test Customer', 'customer@example.com', '9876543210', NULL, NULL, 'Laptop Sales', 'I would like to enquire about laptops for office use.', 'new', NULL, '2026-12-04 02:53:03', '2026-12-04 02:53:03'),
(6, 'dead', 'fefde@fdsfgd.fdsf', '9876543210', NULL, NULL, 'Laptop Sales', 'sefegrf', 'new', NULL, '2026-12-04 02:58:19', '2026-12-04 02:58:19'),
(7, 'Angel Raj', 'tangelraj@gmail.com', '08792694177', NULL, NULL, 'Desktop Sales', 'sdfsfasdadafa', 'new', NULL, '2026-12-04 03:03:03', '2026-12-04 03:03:03');

-- --------------------------------------------------------

--
-- Table structure for table `contact_section`
--

CREATE TABLE `contact_section` (
  `id` int(10) UNSIGNED NOT NULL,
  `badge_text` varchar(150) DEFAULT NULL,
  `title` varchar(255) DEFAULT NULL,
  `highlighted_title` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `image` varchar(500) DEFAULT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `email` varchar(190) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `working_hours` varchar(255) DEFAULT NULL,
  `whatsapp_number` varchar(50) DEFAULT NULL,
  `map_url` text DEFAULT NULL,
  `form_title` varchar(200) DEFAULT NULL,
  `form_description` text DEFAULT NULL,
  `button_text` varchar(100) DEFAULT NULL,
  `success_message` varchar(500) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `contact_section`
--

INSERT INTO `contact_section` (`id`, `badge_text`, `title`, `highlighted_title`, `description`, `image`, `phone`, `email`, `address`, `working_hours`, `whatsapp_number`, `map_url`, `form_title`, `form_description`, `button_text`, `success_message`, `is_active`, `updated_at`) VALUES
(1, 'CONTACT US', 'Reach us', 'anytime.', 'Have a question about our products or services? Get in touch with us.', '/images/contact-support.png', '+918796543210', 'hello@yourbusiness.com', 'Your street address, Banglore', 'Monday – Saturday', '', '', 'Send us an enquiry', 'Fill in your details and tell us what you need.', 'Send Enquiry', 'Thank you! Your enquiry has been submitted successfully. We will contact you soon.', 1, '2026-12-03 19:00:29');

-- --------------------------------------------------------

--
-- Table structure for table `customer_reviews`
--

CREATE TABLE `customer_reviews` (
  `id` int(10) UNSIGNED NOT NULL,
  `customer_name` varchar(150) NOT NULL,
  `city` varchar(150) DEFAULT NULL,
  `avatar_image` varchar(500) DEFAULT NULL,
  `avatar_color` varchar(30) DEFAULT '#6841d9',
  `rating` tinyint(3) UNSIGNED NOT NULL,
  `review_message` text NOT NULL,
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `display_order` int(11) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ;

--
-- Dumping data for table `customer_reviews`
--

INSERT INTO `customer_reviews` (`id`, `customer_name`, `city`, `avatar_image`, `avatar_color`, `rating`, `review_message`, `status`, `display_order`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'angel', 'saf', NULL, '#68188b', 5, 'eafsegesg', 'approved', 0, 1, '2026-12-04 02:57:57', '2026-12-04 02:59:11');

-- --------------------------------------------------------

--
-- Table structure for table `enquiry_types`
--

CREATE TABLE `enquiry_types` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(150) NOT NULL,
  `display_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `enquiry_types`
--

INSERT INTO `enquiry_types` (`id`, `name`, `display_order`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Laptop Sales', 1, 1, '2026-12-03 19:01:01', '2026-12-03 19:01:01'),
(2, 'Desktop Sales', 2, 1, '2026-12-03 19:01:01', '2026-12-03 19:01:01'),
(3, 'Computer Accessories', 3, 1, '2026-12-03 19:01:01', '2026-12-03 19:01:01'),
(4, 'Laptop Service', 4, 1, '2026-12-03 19:01:01', '2026-12-03 19:01:01'),
(5, 'Desktop Service', 5, 1, '2026-12-03 19:01:01', '2026-12-03 19:01:01'),
(6, 'Networking Solutions', 6, 1, '2026-12-03 19:01:01', '2026-12-03 19:01:01'),
(7, 'Other Enquiry', 7, 1, '2026-12-03 19:01:01', '2026-12-03 19:01:01');

-- --------------------------------------------------------

--
-- Table structure for table `featured_items`
--

CREATE TABLE `featured_items` (
  `id` int(10) UNSIGNED NOT NULL,
  `title` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `icon` varchar(100) DEFAULT NULL,
  `icon_color` varchar(30) DEFAULT NULL,
  `background_color` varchar(30) DEFAULT NULL,
  `display_order` int(11) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `featured_items`
--

INSERT INTO `featured_items` (`id`, `title`, `description`, `icon`, `icon_color`, `background_color`, `display_order`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Laptops', 'For work, study and travel', 'Laptop', '#68188b', '#f1e4f8', 1, 1, '2026-12-03 08:18:13', '2026-12-03 08:18:13'),
(2, 'Desktops', 'For home and office desks', 'MonitorCheck', '#df8437', '#fcf1e4', 2, 1, '2026-12-03 08:18:13', '2026-12-03 08:18:13');

-- --------------------------------------------------------

--
-- Table structure for table `featured_section`
--

CREATE TABLE `featured_section` (
  `id` int(10) UNSIGNED NOT NULL,
  `badge_text` varchar(150) DEFAULT NULL,
  `title` varchar(255) DEFAULT NULL,
  `highlighted_title` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `image` varchar(500) DEFAULT NULL,
  `button_text` varchar(100) DEFAULT NULL,
  `button_link` varchar(500) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `featured_section`
--

INSERT INTO `featured_section` (`id`, `badge_text`, `title`, `highlighted_title`, `description`, `image`, `button_text`, `button_link`, `is_active`, `updated_at`) VALUES
(1, 'LAPTOP & COMPUTER SALES', 'Find the computer that fits', 'how you work.', 'Whether you need a laptop to carry or a desktop to settle into, tell us what you need it for and we’ll help you explore the options available.', '/images/featured-laptop.png', 'Enquire about a computer', '#contact', 1, '2026-12-03 18:42:51');

-- --------------------------------------------------------

--
-- Table structure for table `footer_links`
--

CREATE TABLE `footer_links` (
  `id` int(10) UNSIGNED NOT NULL,
  `label` varchar(150) NOT NULL,
  `link` varchar(500) NOT NULL,
  `column_number` tinyint(3) UNSIGNED DEFAULT 1,
  `display_order` int(11) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `footer_links`
--

INSERT INTO `footer_links` (`id`, `label`, `link`, `column_number`, `display_order`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Home', '#home', 1, 1, 1, '2026-12-03 08:18:13', '2026-12-03 08:18:13'),
(2, 'Services', '#services', 1, 2, 1, '2026-12-03 08:18:13', '2026-12-03 08:18:13'),
(3, 'Contact', '#contact', 1, 3, 1, '2026-12-03 08:18:13', '2026-12-03 08:18:13'),
(4, 'Products', '#products', 2, 1, 1, '2026-12-03 08:18:13', '2026-12-03 08:18:13'),
(5, 'About', '#about', 2, 2, 1, '2026-12-03 08:18:13', '2026-12-03 08:18:13');

-- --------------------------------------------------------

--
-- Table structure for table `footer_settings`
--

CREATE TABLE `footer_settings` (
  `id` int(10) UNSIGNED NOT NULL,
  `company_name` varchar(200) DEFAULT NULL,
  `logo` varchar(500) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `phone_link` varchar(500) DEFAULT NULL,
  `email` varchar(190) DEFAULT NULL,
  `email_link` varchar(500) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `copyright_text` varchar(255) DEFAULT NULL,
  `background_color` varchar(30) DEFAULT '#18081f',
  `is_active` tinyint(1) DEFAULT 1,
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `footer_settings`
--

INSERT INTO `footer_settings` (`id`, `company_name`, `logo`, `description`, `phone`, `phone_link`, `email`, `email_link`, `address`, `copyright_text`, `background_color`, `is_active`, `updated_at`) VALUES
(1, 'Corelane', '/uploads/settings/9f9f97cfe538a36fcf9096461dc2d939.png', 'Computer sales and service – laptops, desktops, peripherals and networking accessories.', '+91 9876543210', '', 'hello@yourbusiness.com', '', 'Your street address, City', '© 2026 Corelane Computers', '#18081f', 1, '2026-12-04 02:56:33');

-- --------------------------------------------------------

--
-- Table structure for table `hero_section`
--

CREATE TABLE `hero_section` (
  `id` int(10) UNSIGNED NOT NULL,
  `badge_text` varchar(150) DEFAULT NULL,
  `title` varchar(255) DEFAULT NULL,
  `highlighted_title` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `background_image` varchar(500) DEFAULT NULL,
  `primary_button_text` varchar(100) DEFAULT NULL,
  `primary_button_link` varchar(500) DEFAULT NULL,
  `secondary_button_text` varchar(100) DEFAULT NULL,
  `secondary_button_link` varchar(500) DEFAULT NULL,
  `warranty_title` varchar(255) DEFAULT NULL,
  `warranty_description` varchar(255) DEFAULT NULL,
  `warranty_icon` varchar(100) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `hero_section`
--

INSERT INTO `hero_section` (`id`, `badge_text`, `title`, `highlighted_title`, `description`, `background_image`, `primary_button_text`, `primary_button_link`, `secondary_button_text`, `secondary_button_link`, `warranty_title`, `warranty_description`, `warranty_icon`, `is_active`, `updated_at`) VALUES
(1, 'COMPUTER SALES & SERVICE', 'One supplier for', 'every piece', 'We supply the products and accessories needed for a complete computer setup – from the screen you look at to the cable that connects you.', '/uploads/settings/4ec9cb3c7854c57a7455afe8b4022205.png', 'Explore Products', '#products', 'Request a Quote', '#contact', '1-Year Service Warranty', '(Warranty Protection Included)', 'ShieldCheck', 1, '2026-12-03 11:04:15');

-- --------------------------------------------------------

--
-- Table structure for table `navigation_links`
--

CREATE TABLE `navigation_links` (
  `id` int(10) UNSIGNED NOT NULL,
  `label` varchar(100) NOT NULL,
  `link` varchar(500) NOT NULL,
  `display_order` int(11) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `navigation_links`
--

INSERT INTO `navigation_links` (`id`, `label`, `link`, `display_order`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Home', '#home', 1, 1, '2026-12-03 08:18:13', '2026-12-03 08:18:13'),
(2, 'Services', '#services', 2, 1, '2026-12-03 08:18:13', '2026-12-03 08:18:13'),
(3, 'Products', '#products', 3, 1, '2026-12-03 08:18:13', '2026-12-03 08:18:13'),
(4, 'About', '#about', 4, 1, '2026-12-03 08:18:13', '2026-12-03 08:18:13'),
(5, 'Contact', '#contact', 5, 1, '2026-12-03 08:18:13', '2026-12-03 08:18:13');

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int(10) UNSIGNED NOT NULL,
  `category_id` int(10) UNSIGNED DEFAULT NULL,
  `name` varchar(200) NOT NULL,
  `slug` varchar(220) NOT NULL,
  `description` text DEFAULT NULL,
  `short_description` varchar(500) DEFAULT NULL,
  `image` varchar(500) DEFAULT NULL,
  `brand` varchar(150) DEFAULT NULL,
  `model_number` varchar(150) DEFAULT NULL,
  `specifications` text DEFAULT NULL,
  `price` decimal(12,2) DEFAULT NULL,
  `button_text` varchar(100) DEFAULT 'Enquire Now',
  `button_link` varchar(500) DEFAULT NULL,
  `badge_text` varchar(100) DEFAULT NULL,
  `display_order` int(11) DEFAULT 0,
  `is_featured` tinyint(1) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `category_id`, `name`, `slug`, `description`, `short_description`, `image`, `brand`, `model_number`, `specifications`, `price`, `button_text`, `button_link`, `badge_text`, `display_order`, `is_featured`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 1, 'Monitors', 'monitors', 'Clear and reliable displays for work, study and everyday use.', 'Clear and reliable displays for work, study and everyday use.', '/images/p1.png', NULL, NULL, NULL, NULL, 'Enquire Now', '#contact', NULL, 1, 0, 1, '2026-12-03 18:23:04', '2026-12-03 18:23:04'),
(2, 2, 'Desktop Computers', 'desktop-computers', 'Reliable desktop systems for home, office and business needs.', 'Reliable desktop systems for home, office and business needs.', '/images/p2.png', NULL, NULL, NULL, NULL, 'Enquire Now', '#contact', NULL, 2, 0, 1, '2026-12-03 18:23:04', '2026-12-03 18:23:04'),
(3, 3, 'Keyboard & Mouse', 'keyboard-mouse', 'Comfortable and practical accessories for everyday computing.', 'Comfortable and practical accessories for everyday computing.', '/images/p3.png', NULL, NULL, NULL, NULL, 'Enquire Now', '#contact', NULL, 3, 0, 1, '2026-12-03 18:23:04', '2026-12-03 18:23:04'),
(4, 4, 'Printers', 'printers', 'Dependable printing solutions for your home and office.', 'Dependable printing solutions for your home and office.', '/images/p4.png', NULL, NULL, NULL, NULL, 'Enquire Now', '#contact', NULL, 4, 0, 1, '2026-12-03 18:23:04', '2026-12-03 18:23:04'),
(5, 5, 'VGA Cables', 'vga-cables', 'Reliable cables for connecting your computer and display.', 'Reliable cables for connecting your computer and display.', '/images/p5.png', NULL, NULL, NULL, NULL, 'Enquire Now', '#contact', NULL, 5, 0, 1, '2026-12-03 18:23:04', '2026-12-03 18:23:04'),
(6, 5, 'LAN Cables', 'lan-cables', 'Stable and dependable wired network connectivity.', 'Stable and dependable wired network connectivity.', '/images/p6.png', NULL, NULL, NULL, NULL, 'Enquire Now', '#contact', NULL, 6, 0, 1, '2026-12-03 18:23:04', '2026-12-03 18:23:04'),
(7, 6, 'Wi-Fi Routers', 'wifi-routers', 'Reliable wireless connectivity for your home and workspace.', 'Reliable wireless connectivity for your home and workspace.', '/images/p7.png', NULL, NULL, NULL, NULL, 'Enquire Now', '#contact', NULL, 7, 0, 1, '2026-12-03 18:23:04', '2026-12-03 18:23:04');

-- --------------------------------------------------------

--
-- Table structure for table `products_section`
--

CREATE TABLE `products_section` (
  `id` int(10) UNSIGNED NOT NULL,
  `badge_text` varchar(150) DEFAULT NULL,
  `title` varchar(255) DEFAULT NULL,
  `highlighted_title` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `products_section`
--

INSERT INTO `products_section` (`id`, `badge_text`, `title`, `highlighted_title`, `description`, `is_active`, `updated_at`) VALUES
(1, 'OUR PRODUCTS', 'Everything for the desk, in', 'one place.', 'Explore our range of computer products and accessories.', 1, '2026-12-03 18:23:59');

-- --------------------------------------------------------

--
-- Table structure for table `product_categories`
--

CREATE TABLE `product_categories` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(150) NOT NULL,
  `slug` varchar(180) NOT NULL,
  `description` text DEFAULT NULL,
  `image` varchar(500) DEFAULT NULL,
  `display_order` int(11) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `product_categories`
--

INSERT INTO `product_categories` (`id`, `name`, `slug`, `description`, `image`, `display_order`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Monitors', 'monitors', 'Computer monitors and displays.', NULL, 1, 1, '2026-12-03 18:22:43', '2026-12-03 18:22:43'),
(2, 'Desktop Computers', 'desktop-computers', 'Desktop computers for home and office.', NULL, 2, 1, '2026-12-03 18:22:43', '2026-12-03 18:22:43'),
(3, 'Computer Accessories', 'computer-accessories', 'Computer accessories and peripherals.', NULL, 3, 1, '2026-12-03 18:22:43', '2026-12-03 18:22:43'),
(4, 'Printers', 'printers', 'Printing solutions for home and office.', NULL, 4, 1, '2026-12-03 18:22:43', '2026-12-03 18:22:43'),
(5, 'Cables', 'cables', 'Computer and networking cables.', NULL, 5, 1, '2026-12-03 18:22:43', '2026-12-03 18:22:43'),
(6, 'Networking Devices', 'networking-devices', 'Networking products and accessories.', NULL, 6, 1, '2026-12-03 18:22:43', '2026-12-03 18:22:43');

-- --------------------------------------------------------

--
-- Table structure for table `promotion_section`
--

CREATE TABLE `promotion_section` (
  `id` int(10) UNSIGNED NOT NULL,
  `badge_text` varchar(150) DEFAULT NULL,
  `title` varchar(255) DEFAULT NULL,
  `highlighted_title` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `background_image` varchar(500) DEFAULT NULL,
  `button_text` varchar(100) DEFAULT NULL,
  `button_link` varchar(500) DEFAULT NULL,
  `additional_text` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `promotion_section`
--

INSERT INTO `promotion_section` (`id`, `badge_text`, `title`, `highlighted_title`, `description`, `background_image`, `button_text`, `button_link`, `additional_text`, `is_active`, `updated_at`) VALUES
(1, 'HAVE A QUESTION?', 'Let\'s talk', 'computers.', 'Looking for a product, an accessory, or service for your computer? Send us an enquiry.', '/uploads/settings/8db416454303f4eef213d90e05c2c901.png', 'Get in Touch', '#contact', 'Products · Accessories · Service', 1, '2026-12-03 11:59:26');

-- --------------------------------------------------------

--
-- Table structure for table `public_rate_limits`
--

CREATE TABLE `public_rate_limits` (
  `rate_key` char(64) NOT NULL,
  `action_name` varchar(50) NOT NULL,
  `request_count` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `window_started_at` datetime NOT NULL,
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `public_submission_logs`
--

CREATE TABLE `public_submission_logs` (
  `submission_hash` char(64) NOT NULL,
  `action_name` varchar(50) NOT NULL,
  `created_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `reviews_section`
--

CREATE TABLE `reviews_section` (
  `id` int(10) UNSIGNED NOT NULL,
  `badge_text` varchar(150) DEFAULT NULL,
  `title` varchar(255) DEFAULT NULL,
  `highlighted_title` varchar(255) DEFAULT NULL,
  `second_title` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `form_title` varchar(200) DEFAULT NULL,
  `form_description` text DEFAULT NULL,
  `button_text` varchar(100) DEFAULT NULL,
  `success_message` varchar(500) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `reviews_section`
--

INSERT INTO `reviews_section` (`id`, `badge_text`, `title`, `highlighted_title`, `second_title`, `description`, `form_title`, `form_description`, `button_text`, `success_message`, `is_active`, `updated_at`) VALUES
(1, 'CUSTOMER REVIEWS', 'What our', 'customers', 'say', 'Real people. Real experiences. Trusted by many.', 'Write a Review', 'Share your experience with us. Your feedback helps us serve you better.', 'Submit Review', 'Thank you! Your review has been submitted for approval.', 1, '2026-12-03 08:18:13');

-- --------------------------------------------------------

--
-- Table structure for table `services`
--

CREATE TABLE `services` (
  `id` int(10) UNSIGNED NOT NULL,
  `title` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `icon` varchar(100) DEFAULT NULL,
  `icon_color` varchar(30) DEFAULT NULL,
  `background_color` varchar(30) DEFAULT NULL,
  `display_order` int(11) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `services`
--

INSERT INTO `services` (`id`, `title`, `description`, `icon`, `icon_color`, `background_color`, `display_order`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Laptop service', 'Help when your laptop isn\'t working as it should.', 'Wrench', '#df8437', '#fbefe3', 1, 1, '2026-12-03 08:18:13', '2026-12-03 08:18:13'),
(2, 'Desktop service', 'Support for desktop computers at home or work.', 'Monitor', '#7442d7', '#eee7fa', 2, 1, '2026-12-03 08:18:13', '2026-12-03 08:18:13'),
(3, 'Slow performance', 'Look into sluggish startup and everyday slowness.', 'Gauge', '#7442d7', '#eee7fa', 3, 1, '2026-12-03 08:18:13', '2026-12-03 08:18:13'),
(4, 'Hardware issues', 'Check components that may need attention.', 'HardDrive', '#df8437', '#fbefe3', 4, 1, '2026-12-03 08:18:13', '2026-12-03 08:18:13'),
(5, 'Laptop Services', NULL, 'Wrench', '#df8437', '#fbefe3', 0, 1, '2026-12-03 11:17:03', '2026-12-03 11:17:03');

-- --------------------------------------------------------

--
-- Table structure for table `services_section`
--

CREATE TABLE `services_section` (
  `id` int(10) UNSIGNED NOT NULL,
  `badge_text` varchar(150) DEFAULT NULL,
  `title` varchar(255) DEFAULT NULL,
  `highlighted_title` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `background_image` varchar(500) DEFAULT NULL,
  `button_text` varchar(100) DEFAULT NULL,
  `button_link` varchar(500) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `services_section`
--

INSERT INTO `services_section` (`id`, `badge_text`, `title`, `highlighted_title`, `description`, `background_image`, `button_text`, `button_link`, `is_active`, `updated_at`) VALUES
(1, 'LAPTOP & COMPUTER SERVICE', 'When something isn\'t right,', 'bring it in.', 'Describe the problem you’re facing and we’ll get back to you about service for your laptop or desktop.', NULL, 'Enquire for Service', '#contact', 1, '2026-12-03 08:18:13');

-- --------------------------------------------------------

--
-- Table structure for table `service_benefits`
--

CREATE TABLE `service_benefits` (
  `id` int(10) UNSIGNED NOT NULL,
  `title` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `icon` varchar(100) DEFAULT NULL,
  `icon_color` varchar(30) DEFAULT NULL,
  `background_color` varchar(30) DEFAULT NULL,
  `display_order` int(11) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `service_benefits`
--

INSERT INTO `service_benefits` (`id`, `title`, `description`, `icon`, `icon_color`, `background_color`, `display_order`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Laptop Services', 'Speed up, fix and upgrade your Computer.', 'Laptop', '#ffffff', '#68188b', 1, 1, '2026-12-03 08:18:13', '2026-12-03 18:17:06'),
(2, 'Network Solutions', 'Stay connected with reliable networking.', 'Wifi', '#ffffff', '#68188b', 2, 1, '2026-12-03 08:18:13', '2026-12-03 18:13:21'),
(3, 'Maintenance Plans', 'Prevent issues with regular maintenance.', 'Wrench', '#ffffff', '#df8437', 3, 1, '2026-12-03 08:18:13', '2026-12-03 18:13:21');

-- --------------------------------------------------------

--
-- Table structure for table `solutions_items`
--

CREATE TABLE `solutions_items` (
  `id` int(10) UNSIGNED NOT NULL,
  `title` varchar(200) NOT NULL,
  `icon` varchar(100) DEFAULT NULL,
  `icon_color` varchar(30) DEFAULT NULL,
  `background_color` varchar(30) DEFAULT NULL,
  `link` varchar(500) DEFAULT '#products',
  `display_order` int(11) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `solutions_items`
--

INSERT INTO `solutions_items` (`id`, `title`, `icon`, `icon_color`, `background_color`, `link`, `display_order`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Monitors', 'Monitor', NULL, NULL, '#products', 1, 1, '2026-12-03 18:49:48', '2026-12-03 18:49:48'),
(2, 'Desktops', 'Cpu', NULL, NULL, '#products', 2, 1, '2026-12-03 18:49:48', '2026-12-03 18:49:48'),
(3, 'Printers', 'Printer', NULL, NULL, '#products', 3, 1, '2026-12-03 18:49:48', '2026-12-03 18:49:48'),
(4, 'Accessories', 'Keyboard', NULL, NULL, '#products', 4, 1, '2026-12-03 18:49:48', '2026-12-03 18:49:48'),
(5, 'Networking', 'Router', NULL, NULL, '#products', 5, 1, '2026-12-03 18:49:48', '2026-12-03 18:49:48'),
(6, 'Cables', 'Cable', NULL, NULL, '#products', 6, 1, '2026-12-03 18:49:48', '2026-12-03 18:49:48');

-- --------------------------------------------------------

--
-- Table structure for table `solutions_section`
--

CREATE TABLE `solutions_section` (
  `id` int(10) UNSIGNED NOT NULL,
  `badge_text` varchar(150) DEFAULT NULL,
  `title` varchar(255) DEFAULT NULL,
  `highlighted_title` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `image` varchar(500) DEFAULT NULL,
  `background_image` varchar(500) DEFAULT NULL,
  `button_text` varchar(100) DEFAULT NULL,
  `button_link` varchar(500) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `solutions_section`
--

INSERT INTO `solutions_section` (`id`, `badge_text`, `title`, `highlighted_title`, `description`, `image`, `background_image`, `button_text`, `button_link`, `is_active`, `updated_at`) VALUES
(1, NULL, 'One supplier for every piece', NULL, 'Everything you need for a complete computer setup — from the screen you look at to the cable that connects you.', '/images/complete-computer-setup.png', NULL, NULL, NULL, 1, '2026-12-03 18:49:21');

-- --------------------------------------------------------

--
-- Table structure for table `website_settings`
--

CREATE TABLE `website_settings` (
  `id` int(10) UNSIGNED NOT NULL,
  `company_name` varchar(200) NOT NULL DEFAULT 'Corelane',
  `logo` varchar(500) DEFAULT NULL,
  `favicon` varchar(500) DEFAULT NULL,
  `tagline` varchar(255) DEFAULT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `email` varchar(190) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `whatsapp_number` varchar(50) DEFAULT NULL,
  `header_button_text` varchar(100) DEFAULT NULL,
  `header_button_link` varchar(500) DEFAULT NULL,
  `meta_title` varchar(255) DEFAULT NULL,
  `meta_description` text DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `website_settings`
--

INSERT INTO `website_settings` (`id`, `company_name`, `logo`, `favicon`, `tagline`, `phone`, `email`, `address`, `whatsapp_number`, `header_button_text`, `header_button_link`, `meta_title`, `meta_description`, `is_active`, `updated_at`) VALUES
(1, 'Corelane', '/uploads/settings/4b1f8f361860c52f4018387273a8dd3a.png', NULL, 'Computer Sales & Service', '+91 9876543210', 'hello@yourbusiness.com', 'Your street address, City', '', 'Get in Touch', '#contact', 'Corelane Computers', 'Computer sales and service – laptops, desktops, peripherals and networking accessories.', 1, '2026-12-03 18:05:55');

-- --------------------------------------------------------

--
-- Table structure for table `why_choose_items`
--

CREATE TABLE `why_choose_items` (
  `id` int(10) UNSIGNED NOT NULL,
  `title` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `icon` varchar(100) DEFAULT NULL,
  `icon_color` varchar(30) DEFAULT NULL,
  `background_color` varchar(30) DEFAULT NULL,
  `link` varchar(500) DEFAULT NULL,
  `display_order` int(11) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `why_choose_items`
--

INSERT INTO `why_choose_items` (`id`, `title`, `description`, `icon`, `icon_color`, `background_color`, `link`, `display_order`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Complete Computer Solutions', 'Products and accessories for a computer setup.', 'Laptop', '#df8437', '#fcf1e4', '#products', 1, 1, '2026-12-03 08:18:13', '2026-12-03 08:18:13'),
(2, 'Product Variety', 'Laptops, desktops, peripherals, and networking accessories.', 'ShieldCheck', '#68188b', '#f1e4f8', '#products', 2, 1, '2026-12-03 08:18:13', '2026-12-03 08:18:13'),
(3, 'Sales & Service', 'Computer purchasing and service support.', 'Headphones', '#df8437', '#fcf1e4', '#services', 3, 1, '2026-12-03 08:18:13', '2026-12-03 08:18:13'),
(4, 'Easy Enquiries', 'A straightforward way to enquire about products and services.', 'Zap', '#68188b', '#f1e4f8', '#contact', 4, 1, '2026-12-03 08:18:13', '2026-12-03 08:18:13');

-- --------------------------------------------------------

--
-- Table structure for table `why_choose_section`
--

CREATE TABLE `why_choose_section` (
  `id` int(10) UNSIGNED NOT NULL,
  `badge_text` varchar(150) DEFAULT NULL,
  `title` varchar(255) DEFAULT NULL,
  `highlighted_title` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `image` varchar(500) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `why_choose_section`
--

INSERT INTO `why_choose_section` (`id`, `badge_text`, `title`, `highlighted_title`, `description`, `image`, `is_active`, `updated_at`) VALUES
(1, 'WHY CHOOSE US', 'Built around', 'your whole setup.', NULL, '/images/complete-computer-setup.png', 1, '2026-12-03 18:55:34');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `about_features`
--
ALTER TABLE `about_features`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `about_section`
--
ALTER TABLE `about_section`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `admin_login_attempts`
--
ALTER TABLE `admin_login_attempts`
  ADD PRIMARY KEY (`attempt_key`),
  ADD KEY `idx_updated_at` (`updated_at`),
  ADD KEY `idx_blocked_until` (`blocked_until`);

--
-- Indexes for table `admin_users`
--
ALTER TABLE `admin_users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `contact_enquiries`
--
ALTER TABLE `contact_enquiries`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_enquiry_status` (`status`),
  ADD KEY `idx_enquiry_date` (`created_at`);

--
-- Indexes for table `contact_section`
--
ALTER TABLE `contact_section`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `customer_reviews`
--
ALTER TABLE `customer_reviews`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_review_status` (`status`);

--
-- Indexes for table `enquiry_types`
--
ALTER TABLE `enquiry_types`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `featured_items`
--
ALTER TABLE `featured_items`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `featured_section`
--
ALTER TABLE `featured_section`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `footer_links`
--
ALTER TABLE `footer_links`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `footer_settings`
--
ALTER TABLE `footer_settings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `hero_section`
--
ALTER TABLE `hero_section`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `navigation_links`
--
ALTER TABLE `navigation_links`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`),
  ADD KEY `fk_product_category` (`category_id`);

--
-- Indexes for table `products_section`
--
ALTER TABLE `products_section`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `product_categories`
--
ALTER TABLE `product_categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`);

--
-- Indexes for table `promotion_section`
--
ALTER TABLE `promotion_section`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `public_rate_limits`
--
ALTER TABLE `public_rate_limits`
  ADD PRIMARY KEY (`rate_key`),
  ADD KEY `idx_action_name` (`action_name`),
  ADD KEY `idx_updated_at` (`updated_at`);

--
-- Indexes for table `public_submission_logs`
--
ALTER TABLE `public_submission_logs`
  ADD PRIMARY KEY (`submission_hash`),
  ADD KEY `idx_action_name` (`action_name`),
  ADD KEY `idx_created_at` (`created_at`);

--
-- Indexes for table `reviews_section`
--
ALTER TABLE `reviews_section`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `services`
--
ALTER TABLE `services`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `services_section`
--
ALTER TABLE `services_section`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `service_benefits`
--
ALTER TABLE `service_benefits`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `solutions_items`
--
ALTER TABLE `solutions_items`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `solutions_section`
--
ALTER TABLE `solutions_section`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `website_settings`
--
ALTER TABLE `website_settings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `why_choose_items`
--
ALTER TABLE `why_choose_items`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `why_choose_section`
--
ALTER TABLE `why_choose_section`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `about_features`
--
ALTER TABLE `about_features`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `about_section`
--
ALTER TABLE `about_section`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `admin_users`
--
ALTER TABLE `admin_users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `contact_enquiries`
--
ALTER TABLE `contact_enquiries`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `contact_section`
--
ALTER TABLE `contact_section`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `customer_reviews`
--
ALTER TABLE `customer_reviews`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `enquiry_types`
--
ALTER TABLE `enquiry_types`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `featured_items`
--
ALTER TABLE `featured_items`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `featured_section`
--
ALTER TABLE `featured_section`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `footer_links`
--
ALTER TABLE `footer_links`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `footer_settings`
--
ALTER TABLE `footer_settings`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `hero_section`
--
ALTER TABLE `hero_section`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `navigation_links`
--
ALTER TABLE `navigation_links`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `products_section`
--
ALTER TABLE `products_section`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `product_categories`
--
ALTER TABLE `product_categories`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `promotion_section`
--
ALTER TABLE `promotion_section`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `reviews_section`
--
ALTER TABLE `reviews_section`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `services`
--
ALTER TABLE `services`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `services_section`
--
ALTER TABLE `services_section`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `service_benefits`
--
ALTER TABLE `service_benefits`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `solutions_items`
--
ALTER TABLE `solutions_items`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `solutions_section`
--
ALTER TABLE `solutions_section`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `website_settings`
--
ALTER TABLE `website_settings`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `why_choose_items`
--
ALTER TABLE `why_choose_items`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `why_choose_section`
--
ALTER TABLE `why_choose_section`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `fk_product_category` FOREIGN KEY (`category_id`) REFERENCES `product_categories` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
