-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 30, 2026 at 07:43 AM
-- Server version: 10.11.16-MariaDB
-- PHP Version: 8.5.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `we_good_coffee`
--

-- --------------------------------------------------------

--
-- Table structure for table `inventory`
--

CREATE TABLE `inventory` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `category` enum('Meat','Pasta','Sauce') NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `inventory`
--

INSERT INTO `inventory` (`id`, `name`, `category`, `quantity`) VALUES
(1, 'Tonkatsu', 'Meat', 0),
(2, 'Bacon', 'Meat', 0),
(3, 'Hungarian', 'Meat', 0),
(4, 'Lasagna', 'Pasta', 0),
(5, 'Linguine', 'Pasta', 0),
(6, 'Penne', 'Pasta', 0),
(7, 'Ketchup', 'Sauce', 0),
(8, 'Soy Sauce', 'Sauce', 0),
(9, 'Vinegar', 'Sauce', 0),
(10, 'Oil', 'Sauce', 0),
(11, 'Seasoning', 'Sauce', 0);

-- --------------------------------------------------------

--
-- Table structure for table `inv_items`
--

CREATE TABLE `inv_items` (
  `inventory_id` int(11) NOT NULL,
  `menu_item_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `inv_items`
--

INSERT INTO `inv_items` (`inventory_id`, `menu_item_id`) VALUES
(1, 6),
(2, 14),
(3, 2),
(3, 18),
(4, 15),
(5, 14),
(6, 13),
(7, 2),
(7, 10),
(7, 18),
(7, 24),
(8, 1),
(8, 4),
(8, 7),
(8, 8),
(9, 1),
(9, 7),
(10, 1),
(10, 3),
(10, 4),
(10, 5),
(10, 6),
(10, 7),
(10, 8),
(10, 9),
(10, 10),
(10, 13),
(10, 20),
(10, 21),
(10, 23),
(10, 24),
(10, 25),
(10, 26),
(10, 27),
(11, 1),
(11, 3),
(11, 4),
(11, 5),
(11, 6),
(11, 7),
(11, 13),
(11, 14),
(11, 15),
(11, 23),
(11, 24),
(11, 25),
(11, 26),
(11, 27);

-- --------------------------------------------------------

--
-- Table structure for table `menu_items`
--

CREATE TABLE `menu_items` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `price` int(11) NOT NULL,
  `category` enum('Drinks','Food') NOT NULL,
  `sub_category` enum('Coffee','Milk-Based Beverages','Matcha Series','Ice-Blended / Frappe','Hot Drinks','Fruit Sodas','Refreshers','Add Ons','Rice Bowl','Pasta','Sandwiches','Dessert','Snacks') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `menu_items`
--

INSERT INTO `menu_items` (`id`, `name`, `price`, `category`, `sub_category`) VALUES
(1, 'Adobo', 140, 'Food', 'Rice Bowl'),
(2, 'Hungarian Sausage', 140, 'Food', 'Rice Bowl'),
(3, 'Chicken Bites - Garlic Parmesan', 135, 'Food', 'Rice Bowl'),
(4, 'Chicken Bites - Spicy Korean', 135, 'Food', 'Rice Bowl'),
(5, 'Chicken Bites - Thyme & Lemon', 135, 'Food', 'Rice Bowl'),
(6, 'Pork Tonkatsu', 135, 'Food', 'Rice Bowl'),
(7, 'Tapa', 140, 'Food', 'Rice Bowl'),
(8, 'Korean Spam', 135, 'Food', 'Rice Bowl'),
(9, 'Longganisa Rice Bowl', 130, 'Food', 'Rice Bowl'),
(10, 'Fishy Nuggies', 100, 'Food', 'Rice Bowl'),
(11, 'Egg', 15, 'Food', 'Add Ons'),
(12, 'Large Rice', 10, 'Food', 'Add Ons'),
(13, 'Tuna Pesto', 150, 'Food', 'Pasta'),
(14, 'Creamy Carbonara', 140, 'Food', 'Pasta'),
(15, 'Lasagna', 160, 'Food', 'Pasta'),
(16, 'Grilled Ham & Cheese', 155, 'Food', 'Sandwiches'),
(17, 'Spam Sandwich', 155, 'Food', 'Sandwiches'),
(18, 'Hungarian Sausage', 155, 'Food', 'Sandwiches'),
(19, 'Tuna Melt', 140, 'Food', 'Sandwiches'),
(20, 'Churro Bites - Caramel', 80, 'Food', 'Dessert'),
(21, 'Churro Bites - Chocolate', 80, 'Food', 'Dessert'),
(22, 'We Good Oreos', 100, 'Food', 'Dessert'),
(23, 'Fries - Cheese', 75, 'Food', 'Snacks'),
(24, 'Fries - Barbecue', 75, 'Food', 'Snacks'),
(25, 'Fries - Sour Cream', 75, 'Food', 'Snacks'),
(26, 'Fries - Truffle', 75, 'Food', 'Snacks'),
(27, 'Mojos', 100, 'Food', 'Snacks'),
(28, 'Americano (Medium)', 80, 'Drinks', 'Coffee'),
(29, 'Americano (Large)', 95, 'Drinks', 'Coffee'),
(30, 'Latte (Medium)', 100, 'Drinks', 'Coffee'),
(31, 'Latte (Large)', 120, 'Drinks', 'Coffee'),
(32, 'Spanish Latte (Medium)', 120, 'Drinks', 'Coffee'),
(33, 'Spanish Latte (Large)', 140, 'Drinks', 'Coffee'),
(34, 'Mocha (Medium)', 125, 'Drinks', 'Coffee'),
(35, 'Mocha (Large)', 145, 'Drinks', 'Coffee'),
(36, 'White Mocha (Medium)', 125, 'Drinks', 'Coffee'),
(37, 'White Mocha (Large)', 145, 'Drinks', 'Coffee'),
(38, 'Caramel Macchiato (Medium)', 135, 'Drinks', 'Coffee'),
(39, 'Caramel Macchiato (Large)', 150, 'Drinks', 'Coffee'),
(40, 'Espresso Matcha (Medium)', 140, 'Drinks', 'Coffee'),
(41, 'Espresso Matcha (Large)', 155, 'Drinks', 'Coffee'),
(42, 'We Good Coffee (Medium)', 135, 'Drinks', 'Coffee'),
(43, 'Pink Drink (Medium)', 125, 'Drinks', 'Milk-Based Beverages'),
(44, 'Pink Drink (Large)', 145, 'Drinks', 'Milk-Based Beverages'),
(45, 'Blueberry Milk (Medium)', 120, 'Drinks', 'Milk-Based Beverages'),
(46, 'Blueberry Milk (Large)', 140, 'Drinks', 'Milk-Based Beverages'),
(47, 'Chocolate Milk (Medium)', 130, 'Drinks', 'Milk-Based Beverages'),
(48, 'Chocolate Milk (Large)', 150, 'Drinks', 'Milk-Based Beverages'),
(49, 'Choco Berry Milk (Medium)', 135, 'Drinks', 'Milk-Based Beverages'),
(50, 'Choco Berry Milk (Large)', 155, 'Drinks', 'Milk-Based Beverages'),
(51, 'Matcha Latte (Medium)', 135, 'Drinks', 'Matcha Series'),
(52, 'Matcha Latte (Large)', 155, 'Drinks', 'Matcha Series'),
(53, 'Strawberry Matcha (Medium)', 140, 'Drinks', 'Matcha Series'),
(54, 'Strawberry Matcha (Large)', 160, 'Drinks', 'Matcha Series'),
(55, 'Brown Sugar Matcha (Medium)', 130, 'Drinks', 'Matcha Series'),
(56, 'Brown Sugar Matcha (Large)', 150, 'Drinks', 'Matcha Series'),
(57, 'Caramel Matcha (Medium)', 140, 'Drinks', 'Matcha Series'),
(58, 'Caramel Matcha (Large)', 160, 'Drinks', 'Matcha Series'),
(59, 'Espresso Matcha (Medium)', 145, 'Drinks', 'Matcha Series'),
(60, 'Espresso Matcha (Large)', 165, 'Drinks', 'Matcha Series'),
(61, 'Strawberry Cream', 135, 'Drinks', 'Ice-Blended / Frappe'),
(62, 'Blueberry Cream', 135, 'Drinks', 'Ice-Blended / Frappe'),
(63, 'Matcha Cream', 150, 'Drinks', 'Ice-Blended / Frappe'),
(64, 'Chocolate Chip Cream', 150, 'Drinks', 'Ice-Blended / Frappe'),
(65, 'Caramel Affogato', 155, 'Drinks', 'Ice-Blended / Frappe'),
(66, 'Hany Caramel', 145, 'Drinks', 'Ice-Blended / Frappe'),
(67, 'Americano', 80, 'Drinks', 'Hot Drinks'),
(68, 'Latte', 115, 'Drinks', 'Hot Drinks'),
(69, 'Spanish Latte', 140, 'Drinks', 'Hot Drinks'),
(70, 'Mocha', 145, 'Drinks', 'Hot Drinks'),
(71, 'White Mocha', 145, 'Drinks', 'Hot Drinks'),
(72, 'Caramel Macchiato', 150, 'Drinks', 'Hot Drinks'),
(73, 'Espresso Matcha', 155, 'Drinks', 'Hot Drinks'),
(74, 'Lemon Soda (Medium)', 75, 'Drinks', 'Fruit Sodas'),
(75, 'Lemon Soda (Large)', 90, 'Drinks', 'Fruit Sodas'),
(76, 'Strawberry Soda (Medium)', 75, 'Drinks', 'Fruit Sodas'),
(77, 'Strawberry Soda (Large)', 90, 'Drinks', 'Fruit Sodas'),
(78, 'Blueberry Soda (Medium)', 75, 'Drinks', 'Fruit Sodas'),
(79, 'Blueberry Soda (Large)', 90, 'Drinks', 'Fruit Sodas'),
(80, 'Green Apple Soda (Medium)', 75, 'Drinks', 'Fruit Sodas'),
(81, 'Green Apple Soda (Large)', 90, 'Drinks', 'Fruit Sodas'),
(82, 'Calamansi Refresher (Medium)', 65, 'Drinks', 'Refreshers'),
(83, 'Blue Sparkle (Medium)', 55, 'Drinks', 'Refreshers'),
(84, 'Blue Sparkle (Large)', 65, 'Drinks', 'Refreshers'),
(85, 'Extra Shot', 30, 'Drinks', 'Add Ons'),
(86, 'Extra Syrup', 20, 'Drinks', 'Add Ons'),
(87, 'Extra Sauce', 20, 'Drinks', 'Add Ons'),
(88, 'Whipped Cream', 30, 'Drinks', 'Add Ons');

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `order_date` datetime NOT NULL DEFAULT current_timestamp(),
  `total_price` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `order_id` int(11) NOT NULL,
  `menu_item_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `unit_price` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `sessions`
--

CREATE TABLE `sessions` (
  `id` int(11) NOT NULL,
  `username` varchar(100) NOT NULL,
  `role` enum('admin','cashier','manager','inventory_staff') NOT NULL,
  `time_in` datetime NOT NULL DEFAULT current_timestamp(),
  `time_out` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `sessions`
--

INSERT INTO `sessions` (`id`, `username`, `role`, `time_in`, `time_out`) VALUES
(2, 'admin', 'admin', '2026-11-08 22:18:14', '2026-11-08 22:18:16'),
(3, 'admin', 'admin', '2026-11-08 22:18:21', '2026-11-08 22:18:26'),
(4, 'cashier', 'cashier', '2026-11-08 22:21:14', '2026-11-08 22:21:54'),
(5, 'admin', 'admin', '2026-11-08 22:24:29', '2026-11-08 22:30:31'),
(6, 'admin', 'admin', '2026-11-08 22:32:08', '2026-11-08 22:37:46'),
(7, 'admin', 'admin', '2026-11-10 21:37:44', '2026-11-10 21:37:56'),
(8, 'cashier', 'cashier', '2026-11-10 21:42:07', '2026-11-10 21:42:12'),
(9, 'cashier', 'cashier', '2026-11-10 21:46:49', '2026-11-10 21:46:52'),
(10, 'admin', 'admin', '2026-11-11 13:18:19', '2026-11-11 13:18:31'),
(11, 'cashier', 'cashier', '2026-11-11 13:18:55', '2026-11-11 13:18:58'),
(12, 'inventory', 'inventory_staff', '2026-11-11 13:19:04', '2026-11-11 13:19:07'),
(13, 'admin', 'admin', '2026-11-11 13:19:15', '2026-11-11 13:19:18'),
(14, 'admin', 'admin', '2026-11-11 13:28:03', '2026-11-11 13:28:08'),
(15, 'manager', 'manager', '2026-11-11 13:28:13', '2026-11-11 13:28:15'),
(16, 'inventory', 'inventory_staff', '2026-11-11 13:28:40', '2026-11-11 13:29:37'),
(17, 'admin', 'admin', '2026-11-11 13:31:02', '2026-11-11 13:31:05'),
(18, 'manager', 'manager', '2026-11-11 13:31:10', '2026-11-11 13:31:19'),
(19, 'inventory', 'inventory_staff', '2026-11-11 13:31:26', '2026-11-11 13:31:29'),
(20, 'cashier', 'cashier', '2026-11-11 13:31:33', '2026-11-11 13:31:55'),
(21, 'cashier', 'cashier', '2026-11-11 13:34:29', '2026-11-11 13:34:32'),
(22, 'admin', 'admin', '2026-11-11 13:34:37', '2026-11-11 13:34:48'),
(23, 'admin', 'admin', '2026-11-11 17:03:41', '2026-11-11 17:03:46'),
(24, 'cashier', 'cashier', '2026-11-11 17:04:21', '2026-11-11 17:04:26'),
(25, 'admin', 'admin', '2026-11-11 17:06:03', '2026-11-11 17:06:05'),
(26, 'cashier', 'cashier', '2026-11-11 17:06:09', '2026-11-11 17:06:15'),
(27, 'manager', 'manager', '2026-11-11 17:06:23', '2026-11-11 17:06:26'),
(28, 'inventory', 'inventory_staff', '2026-11-11 17:06:35', '2026-11-11 17:06:40'),
(29, 'cashier', 'cashier', '2026-11-11 17:07:08', '2026-11-11 17:07:10'),
(30, 'admin', 'admin', '2026-11-11 17:07:13', '2026-11-11 17:07:15'),
(31, 'manager', 'manager', '2026-11-11 17:07:18', '2026-11-11 17:07:20'),
(32, 'inventory', 'inventory_staff', '2026-11-11 17:07:35', '2026-11-11 17:07:37'),
(33, 'admin', 'admin', '2026-11-12 07:49:49', '2026-11-12 07:49:52'),
(34, 'admin', 'admin', '2026-11-12 07:49:49', NULL),
(35, 'admin', 'admin', '2026-11-12 07:53:53', '2026-11-12 07:53:57'),
(36, 'admin', 'admin', '2026-11-21 15:39:09', '2026-11-21 15:39:11'),
(37, 'admin', 'admin', '2026-11-21 15:52:04', '2026-11-21 15:52:06'),
(38, 'cashier', 'cashier', '2026-11-21 15:52:19', '2026-11-21 15:52:22'),
(39, 'manager', 'manager', '2026-11-21 15:52:44', '2026-11-21 15:52:48'),
(40, 'admin', 'admin', '2026-11-21 15:52:53', '2026-11-21 15:52:58'),
(41, 'admin', 'admin', '2026-11-21 16:19:08', '2026-11-21 16:20:53'),
(42, 'admin', 'admin', '2026-11-21 16:23:19', '2026-11-21 16:23:26'),
(43, 'cashier', 'cashier', '2026-11-21 16:25:24', '2026-11-21 16:25:29'),
(44, 'cashier', 'cashier', '2026-11-21 16:27:42', '2026-11-21 16:28:01'),
(45, 'manager', 'manager', '2026-11-21 16:29:33', '2026-11-21 16:29:35'),
(46, 'inventory', 'inventory_staff', '2026-11-21 17:45:23', '2026-11-21 17:45:32'),
(47, 'admin', 'admin', '2026-11-21 19:23:30', '2026-11-21 19:23:48'),
(48, 'admin', 'admin', '2026-11-21 19:23:56', '2026-11-21 19:24:02'),
(49, 'cashier', 'cashier', '2026-11-21 19:24:11', '2026-11-21 19:24:13'),
(50, 'inventory', 'inventory_staff', '2026-11-21 19:24:18', '2026-11-21 19:24:20'),
(51, 'manager', 'manager', '2026-11-21 19:24:24', '2026-11-21 19:24:30'),
(52, 'admin', 'admin', '2026-11-21 19:30:53', '2026-11-21 19:31:27'),
(53, 'manager', 'manager', '2026-11-21 19:31:32', '2026-11-21 19:31:34'),
(54, 'cashier', 'cashier', '2026-11-21 19:31:38', '2026-11-21 19:31:45'),
(55, 'inventory', 'inventory_staff', '2026-11-21 19:31:53', '2026-11-21 19:32:06'),
(56, 'admin', 'admin', '2026-11-21 19:33:31', '2026-11-21 19:34:43'),
(57, 'admin', 'admin', '2026-11-21 19:34:48', '2026-11-21 19:35:49'),
(58, 'admin', 'admin', '2026-11-21 19:35:54', '2026-11-21 19:35:58'),
(59, 'manager', 'manager', '2026-11-21 19:36:02', '2026-11-21 19:36:04'),
(60, 'cashier', 'cashier', '2026-11-21 19:36:08', '2026-11-21 19:36:10'),
(61, 'inventory', 'inventory_staff', '2026-11-21 19:36:17', '2026-11-21 19:36:20'),
(62, 'admin', 'admin', '2026-11-26 23:28:08', '2026-11-26 23:28:17'),
(63, 'manager', 'manager', '2026-11-26 23:28:27', '2026-11-26 23:28:33'),
(64, 'manager', 'manager', '2026-11-26 23:46:21', '2026-11-26 23:46:30'),
(65, 'inventory', 'inventory_staff', '2026-11-27 16:04:54', '2026-11-27 16:07:49'),
(66, 'admin', 'admin', '2026-11-27 16:07:56', '2026-11-27 16:07:59'),
(67, 'cashier', 'cashier', '2026-11-27 16:08:03', '2026-11-27 16:08:05'),
(68, 'manager', 'manager', '2026-11-27 16:08:10', '2026-11-27 16:08:18'),
(69, 'admin', 'admin', '2026-11-27 16:13:10', '2026-11-27 16:13:11'),
(70, 'inventory', 'inventory_staff', '2026-11-27 16:13:58', '2026-11-27 16:14:32'),
(71, 'inventory', 'inventory_staff', '2026-11-27 16:18:03', '2026-11-27 16:18:25'),
(72, 'inventory', 'inventory_staff', '2026-11-27 16:23:11', '2026-11-27 16:24:13'),
(73, 'inventory', 'inventory_staff', '2026-11-27 16:24:31', '2026-11-27 16:24:36'),
(74, 'manager', 'manager', '2026-11-27 17:29:54', '2026-11-27 17:30:08'),
(75, 'manager', 'manager', '2026-11-29 12:56:23', '2026-11-29 13:03:24'),
(76, 'manager', 'manager', '2026-11-29 13:52:25', '2026-11-29 13:52:32'),
(77, 'manager', 'manager', '2026-11-29 13:52:42', '2026-11-29 13:54:18'),
(78, 'cashier', 'cashier', '2026-11-29 14:03:26', '2026-11-29 14:03:31'),
(79, 'admin', 'admin', '2026-11-29 14:03:36', '2026-11-29 14:03:43'),
(80, 'inventory', 'inventory_staff', '2026-11-29 14:03:51', '2026-11-29 14:03:54'),
(81, 'manager', 'manager', '2026-11-29 14:04:12', '2026-11-29 14:04:24'),
(82, 'admin', 'admin', '2026-11-30 10:47:03', '2026-11-30 10:47:08'),
(83, 'manager', 'manager', '2026-11-30 10:47:13', '2026-11-30 10:48:10'),
(84, 'admin', 'admin', '2026-11-30 10:52:44', NULL),
(85, 'admin', 'admin', '2026-11-30 13:34:05', '2026-11-30 13:34:30'),
(86, 'admin', 'admin', '2026-11-30 13:34:43', '2026-11-30 13:35:00');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','cashier','manager','inventory_staff') NOT NULL DEFAULT 'cashier',
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `role`, `created_at`) VALUES
(2, 'admin', '$2y$10$sjhAvzLBX9lFRDPp3xo7NeUeP2Izq1kHxpIaqy.hml1IUXBzm8R7C', 'admin', '2026-11-01 15:13:58'),
(3, 'manager', '$2y$10$Pak2NdpEB/Yr1lk85lBxteyTrhCewNBTpqUnFdLeEQUGf3Kkjk8LK', 'manager', '2026-11-01 15:14:10'),
(4, 'inventory', '$2y$10$QbqaxAZux05c2MImUxkAL.4YREph9um9Cxwn.TqECJ74/ARfKSsxS', 'inventory_staff', '2026-11-01 15:14:22'),
(5, 'cashier', '$2y$10$pciX5foTbWpVHqujwlYzA.317wAiHGfXV31QuLt5KP0qU.hMzw/Te', 'cashier', '2026-11-01 15:19:35');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `inventory`
--
ALTER TABLE `inventory`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `inv_items`
--
ALTER TABLE `inv_items`
  ADD PRIMARY KEY (`inventory_id`,`menu_item_id`),
  ADD KEY `fk_inv_items_menu_item` (`menu_item_id`);

--
-- Indexes for table `menu_items`
--
ALTER TABLE `menu_items`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`order_id`,`menu_item_id`),
  ADD KEY `fk_order_items_menu_item` (`menu_item_id`);

--
-- Indexes for table `sessions`
--
ALTER TABLE `sessions`
  ADD PRIMARY KEY (`id`);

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
-- AUTO_INCREMENT for table `inventory`
--
ALTER TABLE `inventory`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `menu_items`
--
ALTER TABLE `menu_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=89;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `sessions`
--
ALTER TABLE `sessions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=87;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `inv_items`
--
ALTER TABLE `inv_items`
  ADD CONSTRAINT `fk_inv_items_inventory` FOREIGN KEY (`inventory_id`) REFERENCES `inventory` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_inv_items_menu_item` FOREIGN KEY (`menu_item_id`) REFERENCES `menu_items` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `fk_order_items_menu_item` FOREIGN KEY (`menu_item_id`) REFERENCES `menu_items` (`id`),
  ADD CONSTRAINT `fk_order_items_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
