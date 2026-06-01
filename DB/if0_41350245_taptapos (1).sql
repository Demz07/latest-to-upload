-- phpMyAdmin SQL Dump
-- version 4.9.0.1
-- https://www.phpmyadmin.net/
--
-- Host: sql306.infinityfree.com
-- Generation Time: May 31, 2026 at 08:04 PM
-- Server version: 11.4.12-MariaDB
-- PHP Version: 7.2.22

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `if0_41350245_taptapos`
--

-- --------------------------------------------------------

--
-- Table structure for table `accounts`
--

CREATE TABLE `accounts` (
  `id` int(10) UNSIGNED NOT NULL,
  `email` varchar(255) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `full_name` varchar(255) DEFAULT NULL,
  `role` enum('owner','staff') NOT NULL DEFAULT 'owner',
  `last_login_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `accounts`
--

INSERT INTO `accounts` (`id`, `email`, `password_hash`, `full_name`, `role`, `last_login_at`, `created_at`) VALUES
(1, 'admin@taptapos.ph', '$2y$10$BoYBaFvkE.YERmuBWbEEb.vM3hHUIH8ZBadzlJqxof1fIbc788SH6', 'Store Owner', 'owner', NULL, '2026-05-28 23:57:09'),
(2, 'petallanodave@gmail.com', '$2y$10$bOxm8Dfvbq/c1N/uUXan5ujlpg7V7w5Sc8yBbdSW6w.Or3jAet0Y6', 'Dave Petallano', 'owner', NULL, '2026-05-29 01:21:40'),
(3, 'newuser2@test.com', '$2y$10$XImM6OxXvywvmdPQErKGT.puMP7HU./uxby9XxN6WyBJobt.yOfmy', 'Test User 2', 'owner', NULL, '2026-05-29 09:09:14'),
(4, 'testuser@test.com', '$2y$10$aLK6sKwnthES9JdwSm43.eCfHXYCNV9tbj2ekgmMkZz6IlW01/gl6', 'Test User', 'owner', NULL, '2026-05-29 10:08:38'),
(5, 'bryan@gmial.com', '$2y$10$QR.RuzU2O6GI.EenYi2TXuqwE7vpTswn.QePcfJt87Fcq1VTBlf72', 'Bryan Ace Nuite', 'owner', NULL, '2026-05-31 07:21:41');

-- --------------------------------------------------------

--
-- Table structure for table `account_stores`
--

CREATE TABLE `account_stores` (
  `id` int(10) UNSIGNED NOT NULL,
  `account_id` int(10) UNSIGNED NOT NULL,
  `store_id` int(10) UNSIGNED NOT NULL,
  `role` enum('owner','staff') NOT NULL DEFAULT 'owner'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `account_stores`
--

INSERT INTO `account_stores` (`id`, `account_id`, `store_id`, `role`) VALUES
(1, 1, 1, 'owner'),
(4, 1, 4, 'owner'),
(7, 3, 7, 'owner'),
(8, 4, 8, 'owner'),
(10, 5, 10, 'owner');

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(10) UNSIGNED NOT NULL,
  `store_id` int(10) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `emoji` varchar(16) DEFAULT NULL,
  `icon_key` varchar(60) DEFAULT NULL,
  `image_url` varchar(500) DEFAULT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `store_id`, `name`, `emoji`, `icon_key`, `image_url`, `sort_order`, `is_active`, `created_at`) VALUES
(1, 1, 'Coffee', 'Ôÿò', 'coffee', '', 0, 1, '2026-05-28 23:57:09'),
(2, 1, 'Milk Tea', '­ƒºï', NULL, NULL, 2, 1, '2026-05-28 23:57:09'),
(3, 1, 'Snacks', '­ƒìƒ', NULL, NULL, 3, 1, '2026-05-28 23:57:09'),
(4, 1, 'Rice Meals', '­ƒìÜ', NULL, NULL, 4, 1, '2026-05-28 23:57:09'),
(5, 1, 'Cold Drinks', '­ƒÑñ', NULL, NULL, 5, 1, '2026-05-28 23:57:09'),
(14, 4, 'Milk Tea', '🥤', 'juice', '', 0, 1, '2026-05-29 02:31:14'),
(22, 7, 'Meals', '🍽️', NULL, NULL, 1, 1, '2026-05-29 09:09:14'),
(23, 7, 'Drinks', '🥤', NULL, NULL, 2, 1, '2026-05-29 09:09:14'),
(24, 7, 'Snacks', '🍟', NULL, NULL, 3, 1, '2026-05-29 09:09:14'),
(25, 8, 'Meals', '🍽️', NULL, NULL, 1, 1, '2026-05-29 10:08:39'),
(26, 8, 'Drinks', '🥤', NULL, NULL, 2, 1, '2026-05-29 10:08:39'),
(27, 8, 'Snacks', '🍟', NULL, NULL, 3, 1, '2026-05-29 10:08:39'),
(31, 4, 'Snacks', '', 'pizza', '', 0, 1, '2026-05-30 12:58:59'),
(32, 10, 'Meals', '🍽️', NULL, NULL, 1, 1, '2026-05-31 07:21:41'),
(33, 10, 'Drinks', '🥤', NULL, NULL, 2, 1, '2026-05-31 07:21:41'),
(34, 10, 'Snacks', '🍟', NULL, NULL, 3, 1, '2026-05-31 07:21:41');

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` int(10) UNSIGNED NOT NULL,
  `store_id` int(10) UNSIGNED NOT NULL,
  `order_no` varchar(20) NOT NULL,
  `channel` enum('kiosk','byod') NOT NULL DEFAULT 'kiosk',
  `device_key` varchar(80) DEFAULT NULL,
  `customer_name` varchar(120) DEFAULT NULL,
  `customer_phone` varchar(40) DEFAULT NULL,
  `dine_option` enum('dine_in','take_out') NOT NULL DEFAULT 'take_out',
  `notes` varchar(500) DEFAULT NULL,
  `subtotal` decimal(10,2) NOT NULL DEFAULT 0.00,
  `vat` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total` decimal(10,2) NOT NULL DEFAULT 0.00,
  `payment_kind` varchar(40) DEFAULT NULL,
  `payment_label` varchar(100) NOT NULL DEFAULT '',
  `payment_ref` varchar(120) DEFAULT NULL,
  `status` enum('pending','paid','preparing','ready','completed','cancelled') NOT NULL DEFAULT 'pending',
  `paid_at` timestamp NULL DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `store_id`, `order_no`, `channel`, `device_key`, `customer_name`, `customer_phone`, `dine_option`, `notes`, `subtotal`, `vat`, `total`, `payment_kind`, `payment_label`, `payment_ref`, `status`, `paid_at`, `completed_at`, `created_at`, `updated_at`) VALUES
(10, 1, '260529-0002', 'kiosk', NULL, 'Guest', '', 'take_out', '', '55.00', '6.60', '61.60', 'custom', '', '', 'pending', '2026-05-29 04:26:17', NULL, '2026-05-29 10:26:17', '2026-05-29 10:26:17');

-- --------------------------------------------------------

--
-- Table structure for table `order_counter`
--

CREATE TABLE `order_counter` (
  `store_id` int(10) UNSIGNED NOT NULL,
  `business_day` date NOT NULL,
  `last_no` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `order_counter`
--

INSERT INTO `order_counter` (`store_id`, `business_day`, `last_no`) VALUES
(1, '2026-05-29', 2),
(4, '2026-05-29', 12),
(4, '2026-05-30', 32),
(4, '2026-05-31', 1);

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `id` int(10) UNSIGNED NOT NULL,
  `order_id` int(10) UNSIGNED NOT NULL,
  `product_id` int(10) UNSIGNED DEFAULT NULL,
  `name_snapshot` varchar(200) NOT NULL,
  `variants_text` varchar(500) DEFAULT NULL,
  `unit_price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `line_total` decimal(10,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `order_items`
--

INSERT INTO `order_items` (`id`, `order_id`, `product_id`, `name_snapshot`, `variants_text`, `unit_price`, `quantity`, `line_total`) VALUES
(9, 10, 1, 'Brewed Coffee', '', '55.00', 1, '55.00');

-- --------------------------------------------------------

--
-- Table structure for table `otp_codes`
--

CREATE TABLE `otp_codes` (
  `id` int(11) NOT NULL,
  `email` varchar(255) NOT NULL,
  `code_hash` varchar(64) NOT NULL,
  `attempts` tinyint(4) NOT NULL DEFAULT 0,
  `expires_at` datetime NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `used_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `otp_codes`
--

INSERT INTO `otp_codes` (`id`, `email`, `code_hash`, `attempts`, `expires_at`, `created_at`, `used_at`) VALUES
(7, 'newuser@test.com', 'e10665d9d7ed00184d085fff27edb3aa2ec8e8e514303aed6bfc76c9b4d37c1b', 0, '2026-05-29 17:14:01', '2026-05-29 17:09:01', NULL),
(8, 'newuser@test.com', '7d3dcf00d0666ed51da36c5eb1e2e0c76944e532abd3d4c11db5bc9abf00eeef', 1, '2026-05-29 17:14:06', '2026-05-29 17:09:06', NULL),
(9, 'newuser2@test.com', 'f4fd4a0fd3dfb15662ca76ea4b307fd10005b623ffdb86661c6527c2a6c444a3', 0, '2026-05-29 17:14:13', '2026-05-29 17:09:13', '2026-05-29 17:09:14'),
(13, 'fannyun12390@gmail.com', '16615c01b86a84fb7a6de3af73829d37fa294ecd42f685d812eed86467100232', 0, '2026-05-29 17:21:50', '2026-05-29 17:16:50', NULL),
(18, 'admin@taptapos.ph', '65b7df8e0627fb29d112cd265a45422dd3fc32b595bc4cae45b7f0c575e67f98', 0, '2026-05-29 17:52:11', '2026-05-29 17:47:11', NULL),
(19, 'admin@taptapos.ph', 'c4cf0c535297e74d32722975cfbf6f8ab80a25c5c679781e8a1be77cf99644e2', 0, '2026-05-29 17:53:03', '2026-05-29 17:48:03', NULL),
(20, 'rbennett009@alin.eu.cc', '501fdd9d4ec7f9bf6e12e14d5cd2bacd323299299ae835bf1990ff26a39d3589', 0, '2026-05-29 18:07:49', '2026-05-29 18:02:49', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `password_reset_tokens`
--

CREATE TABLE `password_reset_tokens` (
  `id` int(11) NOT NULL,
  `email` varchar(255) NOT NULL,
  `token` varchar(64) NOT NULL,
  `expires_at` datetime NOT NULL,
  `used` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `payment_methods`
--

CREATE TABLE `payment_methods` (
  `id` int(10) UNSIGNED NOT NULL,
  `store_id` int(10) UNSIGNED NOT NULL,
  `kind` varchar(40) NOT NULL DEFAULT 'custom',
  `display_name` varchar(100) NOT NULL,
  `account_name` varchar(255) DEFAULT NULL,
  `account_no` varchar(100) DEFAULT NULL,
  `qr_url` varchar(500) DEFAULT NULL,
  `instructions` varchar(500) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `payment_methods`
--

INSERT INTO `payment_methods` (`id`, `store_id`, `kind`, `display_name`, `account_name`, `account_no`, `qr_url`, `instructions`, `is_active`, `sort_order`, `created_at`, `updated_at`) VALUES
(1, 1, 'cash', 'Cash', NULL, NULL, NULL, NULL, 1, 1, '2026-05-28 23:57:09', '2026-05-28 23:57:09'),
(2, 1, 'gcash', 'GCash', 'Juana D.', '+63 917 555 0123', NULL, NULL, 1, 2, '2026-05-28 23:57:09', '2026-05-28 23:57:09'),
(3, 1, 'maya', 'Maya', 'Juana D.', '+63 917 555 0123', NULL, NULL, 1, 3, '2026-05-28 23:57:09', '2026-05-28 23:57:09'),
(9, 4, 'custom', 'Cash / Pay at Counter', '', '', '', '', 1, 0, '2026-05-29 02:31:14', '2026-05-29 10:40:02'),
(10, 4, 'custom', 'Gcash Payment', '', '', '', '', 1, 0, '2026-05-29 02:31:14', '2026-05-31 22:25:44'),
(15, 7, 'custom', 'Cash / Pay at Counter', NULL, NULL, NULL, NULL, 1, 1, '2026-05-29 09:09:14', '2026-05-29 09:09:14'),
(16, 7, 'custom', 'QR Payment', NULL, NULL, NULL, NULL, 1, 2, '2026-05-29 09:09:14', '2026-05-29 09:09:14'),
(17, 8, 'custom', 'Cash / Pay at Counter', NULL, NULL, NULL, NULL, 1, 1, '2026-05-29 10:08:39', '2026-05-29 10:08:39'),
(18, 8, 'custom', 'QR Payment', NULL, NULL, NULL, NULL, 1, 2, '2026-05-29 10:08:39', '2026-05-29 10:08:39'),
(21, 10, 'custom', 'Cash / Pay at Counter', NULL, NULL, NULL, NULL, 1, 1, '2026-05-31 07:21:41', '2026-05-31 07:21:41'),
(22, 10, 'custom', 'QR Payment', NULL, NULL, NULL, NULL, 1, 2, '2026-05-31 07:21:41', '2026-05-31 07:21:41');

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int(10) UNSIGNED NOT NULL,
  `store_id` int(10) UNSIGNED NOT NULL,
  `category_id` int(10) UNSIGNED DEFAULT NULL,
  `name` varchar(200) NOT NULL,
  `description` varchar(500) DEFAULT NULL,
  `price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `image_url` varchar(500) DEFAULT NULL,
  `stock` int(11) NOT NULL DEFAULT 0,
  `stock_alert` int(11) NOT NULL DEFAULT 5,
  `track_stock` tinyint(1) NOT NULL DEFAULT 1,
  `is_available` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `store_id`, `category_id`, `name`, `description`, `price`, `image_url`, `stock`, `stock_alert`, `track_stock`, `is_available`, `sort_order`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 'Brewed Coffee', 'Hot, freshly brewed Barako blend', '55.00', NULL, 98, 10, 1, 1, 1, '2026-05-28 23:57:09', '2026-05-29 10:26:17'),
(2, 1, 1, 'Cafe Latte', 'Espresso with steamed milk', '0.00', NULL, 50, 10, 1, 1, 2, '2026-05-28 23:57:09', '2026-05-28 23:57:09'),
(3, 1, 1, 'Cappuccino', 'Espresso, milk, foamed milk', '95.00', NULL, 50, 10, 1, 1, 3, '2026-05-28 23:57:09', '2026-05-28 23:57:09'),
(4, 1, 1, 'Iced Caramel Macchiato', 'Espresso, vanilla syrup, milk, caramel', '120.00', NULL, 40, 10, 1, 1, 4, '2026-05-28 23:57:09', '2026-05-28 23:57:09'),
(5, 1, 2, 'Wintermelon Milk Tea', 'Classic wintermelon with pearls', '0.00', NULL, 60, 15, 1, 1, 1, '2026-05-28 23:57:09', '2026-05-28 23:57:09'),
(6, 1, 2, 'Okinawa Milk Tea', 'Roasted brown sugar milk tea', '115.00', NULL, 60, 15, 1, 1, 2, '2026-05-28 23:57:09', '2026-05-28 23:57:09'),
(7, 1, 2, 'Taro Milk Tea', 'Creamy taro with pearls', '120.00', NULL, 50, 15, 1, 1, 3, '2026-05-28 23:57:09', '2026-05-28 23:57:09'),
(8, 1, 3, 'French Fries', 'Crispy potato fries with ketchup', '65.00', NULL, 200, 20, 1, 1, 1, '2026-05-28 23:57:09', '2026-05-28 23:57:09'),
(9, 1, 3, 'Cheese Sticks (5pcs)', 'Crispy cheese sticks with dip', '75.00', NULL, 80, 15, 1, 1, 2, '2026-05-28 23:57:09', '2026-05-28 23:57:09'),
(10, 1, 4, 'Chicken Adobo Rice', 'Filipino classic chicken adobo on rice', '135.00', NULL, 30, 5, 1, 1, 1, '2026-05-28 23:57:09', '2026-05-28 23:57:09'),
(11, 1, 4, 'Pork Sisig Rice', 'Sizzling pork sisig on rice with egg', '150.00', NULL, 25, 5, 1, 1, 2, '2026-05-28 23:57:09', '2026-05-28 23:57:09'),
(12, 1, 4, 'Tapsilog', 'Beef tapa, sinangag, itlog', '145.00', NULL, 25, 5, 1, 1, 3, '2026-05-28 23:57:09', '2026-05-28 23:57:09'),
(13, 1, 5, 'Sago\'t Gulaman', 'Brown sugar drink with sago and gulaman', '45.00', NULL, 100, 20, 1, 1, 1, '2026-05-28 23:57:09', '2026-05-28 23:57:09'),
(14, 1, 5, 'Iced Tea (Regular)', 'Sweetened iced tea', '45.00', NULL, 150, 20, 1, 1, 2, '2026-05-28 23:57:09', '2026-05-28 23:57:09'),
(15, 1, 5, 'Bottled Water', '500ml mineral water', '25.00', NULL, 200, 30, 1, 1, 3, '2026-05-28 23:57:09', '2026-05-28 23:57:09'),
(16, 1, 1, 'data', '', '150.00', '/taptapos/uploads/products/2c74758ee8f7f602.jpg', 100, 5, 1, 1, 0, '2026-05-29 01:53:28', '2026-05-29 01:53:28'),
(21, 4, 14, 'Dark Choco', 'Bold and indulgent, this rich dark chocolate blend meets smooth milk tea for a decadent sip in every cup.', '0.00', '/uploads/products/fa2b0c0d5b89fb05.jpg', 82, 5, 1, 1, 0, '2026-05-30 04:42:16', '2026-05-31 22:28:45');

-- --------------------------------------------------------

--
-- Table structure for table `product_addons`
--

CREATE TABLE `product_addons` (
  `id` int(10) UNSIGNED NOT NULL,
  `product_id` int(10) UNSIGNED NOT NULL,
  `name` varchar(120) NOT NULL,
  `price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `product_addons`
--

INSERT INTO `product_addons` (`id`, `product_id`, `name`, `price`, `is_active`, `sort_order`) VALUES
(1, 2, 'Extra shot', '15.00', 1, 1),
(2, 2, 'Whipped cream', '20.00', 1, 2),
(3, 2, 'Soy milk', '25.00', 1, 3),
(20, 21, 'Pearls', '9.00', 1, 0),
(21, 21, 'Crystals', '9.00', 1, 1),
(22, 21, 'Cream Cheese', '10.00', 1, 2),
(23, 21, 'Praffe', '10.00', 1, 3);

-- --------------------------------------------------------

--
-- Table structure for table `product_variants`
--

CREATE TABLE `product_variants` (
  `id` int(10) UNSIGNED NOT NULL,
  `product_id` int(10) UNSIGNED NOT NULL,
  `group_label` varchar(60) NOT NULL,
  `option_label` varchar(60) NOT NULL,
  `price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `is_default` tinyint(1) NOT NULL DEFAULT 0,
  `sort_order` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `product_variants`
--

INSERT INTO `product_variants` (`id`, `product_id`, `group_label`, `option_label`, `price`, `is_default`, `sort_order`) VALUES
(1, 2, 'Size', 'Small', '95.00', 0, 1),
(2, 2, 'Size', 'Medium', '105.00', 1, 2),
(3, 2, 'Size', 'Large', '115.00', 0, 3),
(4, 2, 'Temp', 'Hot', '0.00', 1, 1),
(5, 2, 'Temp', 'Iced', '10.00', 0, 2),
(6, 5, 'Size', 'Regular', '110.00', 1, 1),
(7, 5, 'Size', 'Large', '130.00', 0, 2),
(8, 5, 'Sweetness', '100%', '0.00', 1, 1),
(9, 5, 'Sweetness', '75%', '0.00', 0, 2),
(10, 5, 'Sweetness', '50%', '0.00', 0, 3),
(11, 5, 'Sweetness', '25%', '0.00', 0, 4),
(12, 5, 'Sweetness', '0%', '0.00', 0, 5),
(39, 21, 'Size', 'Medyo', '29.00', 1, 0),
(40, 21, 'Size', 'Grande', '39.00', 0, 1),
(41, 21, 'Sugar Level', '100%', '0.00', 1, 0),
(42, 21, 'Sugar Level', '75%', '0.00', 0, 1),
(43, 21, 'Sugar Level', '50%', '0.00', 0, 2),
(44, 21, 'Sugar Level', '20%', '0.00', 0, 3),
(45, 21, 'Sugar Level', '0%', '0.00', 0, 4);

-- --------------------------------------------------------

--
-- Table structure for table `push_subscriptions`
--

CREATE TABLE `push_subscriptions` (
  `id` int(11) NOT NULL,
  `store_id` int(11) NOT NULL,
  `account_id` int(11) NOT NULL,
  `endpoint` text NOT NULL,
  `auth_key` varchar(255) NOT NULL,
  `p256dh_key` varchar(255) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `push_subscriptions`
--

INSERT INTO `push_subscriptions` (`id`, `store_id`, `account_id`, `endpoint`, `auth_key`, `p256dh_key`, `created_at`) VALUES
(26, 4, 1, 'https://fcm.googleapis.com/fcm/send/exBZaTRcQ2E:APA91bFwpS8QtI0zJzpN9kwDx3WRmhNjFkGxYI9N6HfJTBOXLeQHomyvI90-L3OfVQUSOJjQJ0Gex6WgDT1Xhl8VU52Ft5GG2dkZ4CuX29U5Ji0OL_XWK2RZSQbfEE7WPyqgsPsSMzAI', 'Cx-xr7OG0kTS5CIchH19og', 'BKuyOk6tfYOHTziqWqrNv1pbainki6kobgwtrzUTpysPBIdGFBAaZZygBzULMtFhNZxvN0AyDonQd3pdMtmDrcw', '2026-05-31 00:37:24');

-- --------------------------------------------------------

--
-- Table structure for table `stores`
--

CREATE TABLE `stores` (
  `id` int(10) UNSIGNED NOT NULL,
  `store_slug` varchar(100) NOT NULL,
  `store_name` varchar(255) NOT NULL,
  `store_address` varchar(500) DEFAULT NULL,
  `store_phone` varchar(40) DEFAULT NULL,
  `tagline` varchar(255) DEFAULT NULL,
  `platform_name` varchar(80) NOT NULL DEFAULT 'TapTapos',
  `platform_logo_url` varchar(255) DEFAULT NULL,
  `platform_tagline` varchar(160) DEFAULT NULL,
  `logo_url` varchar(500) DEFAULT NULL,
  `theme_primary` varchar(9) DEFAULT '#C53030',
  `theme_accent` varchar(9) DEFAULT '#F59E0B',
  `theme_bg` varchar(9) DEFAULT '#FAFAF7',
  `theme_style` varchar(30) NOT NULL DEFAULT 'clean',
  `font_family` varchar(80) NOT NULL DEFAULT 'Inter',
  `font_size_base` tinyint(3) UNSIGNED NOT NULL DEFAULT 14,
  `login_button_color` varchar(9) DEFAULT NULL,
  `login_button_hover_color` varchar(9) DEFAULT NULL,
  `login_hero_bg_color` varchar(9) DEFAULT NULL,
  `login_hero_image_url` varchar(255) DEFAULT NULL,
  `login_hero_image_blur` int(11) NOT NULL DEFAULT 0,
  `login_hero_image_scale` decimal(4,2) NOT NULL DEFAULT 1.00,
  `login_hero_headline` varchar(180) DEFAULT NULL,
  `login_hero_accent` varchar(80) DEFAULT NULL,
  `login_hero_subtitle` varchar(400) DEFAULT NULL,
  `login_hero_feature_1` varchar(255) DEFAULT NULL,
  `login_hero_feature_2` varchar(255) DEFAULT NULL,
  `login_hero_feature_3` varchar(255) DEFAULT NULL,
  `login_hero_feature_4` varchar(255) DEFAULT NULL,
  `btn_hover_color` varchar(9) DEFAULT '#9B2222',
  `btn_glow` tinyint(1) NOT NULL DEFAULT 1,
  `btn_glow_color` varchar(9) NOT NULL DEFAULT '#C53030',
  `loading_text` varchar(120) DEFAULT 'Preparing your kiosk',
  `loading_subtext` varchar(180) DEFAULT 'Please wait a moment.',
  `loading_logo_url` varchar(255) DEFAULT NULL,
  `loading_bg_color` varchar(9) DEFAULT '#FAFAF7',
  `loading_accent_color` varchar(9) DEFAULT '#C53030',
  `vat_enabled` tinyint(1) NOT NULL DEFAULT 1,
  `vat_rate` decimal(5,4) NOT NULL DEFAULT 0.1200,
  `currency` varchar(8) NOT NULL DEFAULT 'PHP',
  `kiosk_url` varchar(500) DEFAULT NULL,
  `receipt_footer` varchar(255) DEFAULT 'Salamat po! Come again.',
  `is_open` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `stores`
--

INSERT INTO `stores` (`id`, `store_slug`, `store_name`, `store_address`, `store_phone`, `tagline`, `platform_name`, `platform_logo_url`, `platform_tagline`, `logo_url`, `theme_primary`, `theme_accent`, `theme_bg`, `theme_style`, `font_family`, `font_size_base`, `login_button_color`, `login_button_hover_color`, `login_hero_bg_color`, `login_hero_image_url`, `login_hero_image_blur`, `login_hero_image_scale`, `login_hero_headline`, `login_hero_accent`, `login_hero_subtitle`, `login_hero_feature_1`, `login_hero_feature_2`, `login_hero_feature_3`, `login_hero_feature_4`, `btn_hover_color`, `btn_glow`, `btn_glow_color`, `loading_text`, `loading_subtext`, `loading_logo_url`, `loading_bg_color`, `loading_accent_color`, `vat_enabled`, `vat_rate`, `currency`, `kiosk_url`, `receipt_footer`, `is_open`, `created_at`, `updated_at`) VALUES
(1, 'demo-store', 'Mang Juna\'s Cafe', '123 Rizal Ave., Brgy. San Antonio, Quezon City', '+63 917 555 0123', 'Fresh brews, hot meals', 'Mang Juan', '/taptapos/uploads/logos/9562cb00dfb8a80d.jpg', 'Self-service kiosk for Filipino food businesses', '/taptapos/uploads/logos/f7d51172dea241d3.jpg', '#c53030', '#f59e0b', '#fafaf7', 'clean', 'Inter', 14, '#c53030', '#9b2222', '#c53030', '', 0, '1.00', 'Pre-order, pay, and pick up —', 'tapos.', 'Self-service ordering for Filipino food and beverage businesses.', '', 'Flexible QR payments', 'VAT-ready receipts', 'Live order queue', '#9b2222', 1, '#c53030', 'Preparing your kiosk', 'Please wait a moment.', '', '#fafaf7', '#c53030', 1, '0.1200', 'PHP', '', 'Salamat po! Come again. ­ƒÖÅ', 1, '2026-05-28 23:57:08', '2026-05-29 02:31:00'),
(4, 'big-brew', 'Big Brew', 'Brgy, 28 San Francisco, Rizal (Poblacion), Lopez, 4316 Quezon', '', 'Chill while you Sip', 'Big Brew', '/uploads/logos/a504c836b3495f45.jpg', 'Self-service kiosk system', '/uploads/logos/b0873d24f5fd5980.jpg', '#ba6f1b', '#281711', '#fafaf7', 'clean', 'Georgia', 14, NULL, NULL, NULL, NULL, 0, '1.00', 'Pre-order, pay, and pick up —', 'tapos.', 'Self-service ordering for local food and beverage businesses.', '', '', '', '', '#925816', 1, '#ed9c40', 'Hinahanda ko na kiosk mo', 'Chill ka lang Bro...', '/uploads/logos/155e56842f2a7033.jpg', '#d9b082', '#281711', 0, '0.1200', 'PHP', '', 'Salamat po Bro! Come again.', 1, '2026-05-29 02:31:14', '2026-05-31 22:27:39'),
(7, 'test-store-2', 'Test Store 2', NULL, NULL, 'Fresh orders, faster service', 'TapTapos', NULL, 'Self-service kiosk system', NULL, '#C53030', '#F59E0B', '#FAFAF7', 'clean', 'Inter', 14, NULL, NULL, NULL, NULL, 0, '1.00', 'Pre-order, pay, and pick up —', 'tapos.', 'Self-service ordering for local food and beverage businesses.', '', '', '', '', '#9B2222', 1, '#C53030', 'Preparing your kiosk', 'Please wait a moment.', NULL, '#FAFAF7', '#C53030', 1, '0.1200', 'PHP', NULL, 'Salamat po! Come again.', 1, '2026-05-29 09:09:14', '2026-05-29 09:09:14'),
(8, 'test-store', 'Test Store', NULL, NULL, 'Fresh orders, faster service', 'TapTapos', NULL, 'Self-service kiosk system', NULL, '#C53030', '#F59E0B', '#FAFAF7', 'clean', 'Inter', 14, NULL, NULL, NULL, NULL, 0, '1.00', 'Pre-order, pay, and pick up —', 'tapos.', 'Self-service ordering for local food and beverage businesses.', '', '', '', '', '#9B2222', 1, '#C53030', 'Preparing your kiosk', 'Please wait a moment.', NULL, '#FAFAF7', '#C53030', 1, '0.1200', 'PHP', NULL, 'Salamat po! Come again.', 1, '2026-05-29 10:08:39', '2026-05-29 10:08:39'),
(10, 'mango-royale', 'Mango Royale', NULL, NULL, 'Fresh orders, faster service', 'TapTapos', NULL, 'Self-service kiosk system', NULL, '#C53030', '#F59E0B', '#FAFAF7', 'clean', 'Inter', 14, NULL, NULL, NULL, NULL, 0, '1.00', 'Pre-order, pay, and pick up —', 'tapos.', 'Self-service ordering for local food and beverage businesses.', '', '', '', '', '#9B2222', 1, '#C53030', 'Preparing your kiosk', 'Please wait a moment.', NULL, '#FAFAF7', '#C53030', 1, '0.1200', 'PHP', NULL, 'Salamat po! Come again.', 1, '2026-05-31 07:21:41', '2026-05-31 07:21:41');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `accounts`
--
ALTER TABLE `accounts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_users_email` (`email`);

--
-- Indexes for table `account_stores`
--
ALTER TABLE `account_stores`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ix_as_account` (`account_id`),
  ADD KEY `ix_as_store` (`store_id`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ix_cat_store` (`store_id`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_order_no_store` (`store_id`,`order_no`),
  ADD KEY `ix_orders_status` (`store_id`,`status`),
  ADD KEY `ix_orders_created` (`store_id`,`created_at`);

--
-- Indexes for table `order_counter`
--
ALTER TABLE `order_counter`
  ADD PRIMARY KEY (`store_id`,`business_day`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ix_oi_order` (`order_id`),
  ADD KEY `ix_oi_product` (`product_id`);

--
-- Indexes for table `otp_codes`
--
ALTER TABLE `otp_codes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_email_expires` (`email`,`expires_at`);

--
-- Indexes for table `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_token` (`token`),
  ADD KEY `idx_email` (`email`);

--
-- Indexes for table `payment_methods`
--
ALTER TABLE `payment_methods`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ix_pm_store` (`store_id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ix_prod_store` (`store_id`),
  ADD KEY `ix_prod_cat` (`category_id`);

--
-- Indexes for table `product_addons`
--
ALTER TABLE `product_addons`
  ADD PRIMARY KEY (`id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `product_variants`
--
ALTER TABLE `product_variants`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ix_pv_product` (`product_id`);

--
-- Indexes for table `push_subscriptions`
--
ALTER TABLE `push_subscriptions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_push` (`store_id`,`account_id`,`endpoint`(255));

--
-- Indexes for table `stores`
--
ALTER TABLE `stores`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_store_slug` (`store_slug`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `accounts`
--
ALTER TABLE `accounts`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `account_stores`
--
ALTER TABLE `account_stores`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=35;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=49;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=48;

--
-- AUTO_INCREMENT for table `otp_codes`
--
ALTER TABLE `otp_codes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `payment_methods`
--
ALTER TABLE `payment_methods`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT for table `product_addons`
--
ALTER TABLE `product_addons`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT for table `product_variants`
--
ALTER TABLE `product_variants`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=46;

--
-- AUTO_INCREMENT for table `push_subscriptions`
--
ALTER TABLE `push_subscriptions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=34;

--
-- AUTO_INCREMENT for table `stores`
--
ALTER TABLE `stores`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `account_stores`
--
ALTER TABLE `account_stores`
  ADD CONSTRAINT `fk_as_account` FOREIGN KEY (`account_id`) REFERENCES `accounts` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_as_store` FOREIGN KEY (`store_id`) REFERENCES `stores` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `categories`
--
ALTER TABLE `categories`
  ADD CONSTRAINT `fk_cat_store` FOREIGN KEY (`store_id`) REFERENCES `stores` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `fk_orders_store` FOREIGN KEY (`store_id`) REFERENCES `stores` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `order_counter`
--
ALTER TABLE `order_counter`
  ADD CONSTRAINT `fk_oc_store` FOREIGN KEY (`store_id`) REFERENCES `stores` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `fk_oi_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_oi_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `payment_methods`
--
ALTER TABLE `payment_methods`
  ADD CONSTRAINT `fk_pm_store` FOREIGN KEY (`store_id`) REFERENCES `stores` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `fk_prod_cat` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_prod_store` FOREIGN KEY (`store_id`) REFERENCES `stores` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `product_variants`
--
ALTER TABLE `product_variants`
  ADD CONSTRAINT `fk_pv_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
