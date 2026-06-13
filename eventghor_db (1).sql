-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jun 13, 2026 at 11:42 PM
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
-- Database: `eventghor_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `events`
--

CREATE TABLE `events` (
  `id` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `venue` varchar(200) NOT NULL,
  `event_date` date NOT NULL,
  `event_time` time NOT NULL,
  `description` text DEFAULT NULL,
  `image_url` varchar(255) DEFAULT NULL,
  `status` enum('upcoming','ongoing','completed','cancelled') DEFAULT 'upcoming',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `events`
--

INSERT INTO `events` (`id`, `title`, `venue`, `event_date`, `event_time`, `description`, `image_url`, `status`, `created_at`) VALUES
(1, 'Rockarolla Concert', 'Dhanmondi', '2026-05-22', '18:00:00', '“ROCKA ROLLA – REFORGED” is a high-energy, premium open-air concert that reignites the raw power of classic rock with a bold, modern twist. Set against an electrifying atmosphere at KIB Field, this unforgettable night unfolds on 15 May 2026, bringing together a powerhouse lineup of performers including Warfaze, Nemesis, Avoid Rafa, Mechanix, EZ, Blue Jeans, AK Rahul, and Prisoners.\r\n\r\nFrom gritty guitar riffs to explosive live performances, the event celebrates timeless rock anthems reimagined for a new generation. Rocka Rolla - Reforged is where nostalgia meets innovation, uniting passionate fans under the open sky for an immersive experience filled with music, energy, and pure rock spirit.', 'assets/uploads/1778869120_WhatsAppImage20260512at15.38.101.jpeg', 'upcoming', '2026-05-15 17:56:04'),
(2, 'A Shared Condition', 'Alliance Francaise, Dhanmondi', '2026-05-08', '12:22:00', 'A Shared Condition, 1st solo exhibition & collective by Mubtasim Alvee, explores the space between the personal and the collective, questioning the ‘notion’ that psychological and emotional states are solely individual experiences. Rooted in the concept of Pareidolia, Alvee’s process allows forms and figures to emerge organically from abstraction, reflecting the layered nature of memory, emotion and identity.\r\n\r\nThe exhibition approaches the psyche as socially constructed, shaped by historical, political, and cultural forces. Within a post-colonial context, the works examine how inherited structures and collective histories continue to influence internal landscapes. Figures within the paintings appear fragmented, fluid, and unresolved, mirroring identities in constant flux.\r\n\r\nThough grounded in painting, the exhibition expands into a dynamic, participatory space where collaboration becomes central. The “solo” format dissolves into a shared platform of experiences, relationships, and dialogues. The exhibition thus becomes not merely a display, but a lived structure, where art is understood as a continuous process of interaction, conditioning, and collective becoming.\r\n\r\nThe exhibition presents around 100 works spanning acrylic, spray, pastel, prints, and digital media, created between 2024 and 2026. Alongside the artworks, the programme includes a series of collaborative events such as Panel discussions, Workshops, Interactive audio-visuals, Film screenings, Musical events and Theatre performances.\r\n\r\nThe exhibition, along with its collaborative programmes, is organised by Alliance Française de Dhaka and ARTCON and supported by Bhabachakra, Syllabaad Collective, Charukola Animation Society, Dhaka Comics, Cartoon People, Tickify, Elaka Studios Ltd., Footprint Film Production, and Siliconinja. It runs from 8–16 May 2026, open daily from 2:00 pm to 8:00 pm at Alliance Française de Dhaka, Dhanmondi.', 'assets/uploads/1778869422_EventCoverDesign1.jpg', 'upcoming', '2026-05-15 18:23:42'),
(3, 'CLEAR FAN FEST 2026', 'Chittagong', '2026-06-20', '17:22:00', 'The Clear Fan Fest 2026 is taking over Kamal Atatürk Park for 3 days of pure football fever. And if you’re not there? The FOMO will be unreal. 👀⚽\r\n\r\nHere’s what you’re missing:\r\n\r\n🔥 Massive FIFA World Cup 2026™️ live screenings\r\n🌍 Country-themed fan zones\r\n🎤 Live music, comedy & entertainment by your favorite bands, Breakfast Club Dhaka, & Jaataa Experience\r\n🎮 Football challenges, games & giveaways\r\n📸 Influencer meetups & fan moments\r\n\r\nWhether you’re here for football, the vibes, or content for the feed, this is where the FIFA World Cup 2026™️ is actually happening.\r\n\r\n🎟️ Exclusive entry gifts\r\n🎁 Exciting prizes & giveaways\r\n\r\n📅 20–22 June 2026\r\n📍 Kamal Atatürk Park\r\n\r\nGrab your crew, wear your colours, and be part of the football celebration everyone’s going to be talking about. ⚽🔥', 'assets/uploads/1781385770_1600x600pixels1.jpg', 'upcoming', '2026-06-13 21:22:50');

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `order_number` varchar(50) NOT NULL,
  `user_id` int(11) NOT NULL,
  `subtotal` decimal(10,2) NOT NULL,
  `fees` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total_amount` decimal(10,2) NOT NULL,
  `payment_method` enum('bKash','Nagad','Card') NOT NULL,
  `payment_status` enum('pending','completed','failed','refunded') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `order_number`, `user_id`, `subtotal`, `fees`, `total_amount`, `payment_method`, `payment_status`, `created_at`) VALUES
(6, 'ORD-064384', 1, 1000.00, 250.00, 1250.00, 'bKash', 'completed', '2026-06-13 20:40:00'),
(7, 'ORD-EC79B5', 1, 1100.00, 250.00, 1350.00, 'bKash', 'completed', '2026-06-13 20:49:18'),
(8, 'ORD-A832D2', 1, 1100.00, 250.00, 1350.00, 'Card', 'completed', '2026-06-13 21:02:18'),
(9, 'ORD-A54B79', 1, 700.00, 250.00, 950.00, 'Nagad', 'completed', '2026-06-13 21:25:14'),
(10, 'ORD-165F5F', 1, 950.00, 250.00, 1200.00, 'Nagad', 'completed', '2026-06-13 21:34:25');

--
-- Triggers `orders`
--
DELIMITER $$
CREATE TRIGGER `deduct_stock_on_order_completion` AFTER UPDATE ON `orders` FOR EACH ROW BEGIN
    IF NEW.payment_status = 'completed' AND OLD.payment_status = 'pending' THEN
        UPDATE ticket_categories tc
        INNER JOIN order_items oi ON tc.id = oi.ticket_category_id
        SET tc.available_stock = tc.available_stock - oi.quantity
        WHERE oi.order_id = NEW.id;
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `ticket_category_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `unit_price` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `order_items`
--

INSERT INTO `order_items` (`id`, `order_id`, `ticket_category_id`, `quantity`, `unit_price`) VALUES
(3, 7, 3, 1, 550.00),
(5, 9, 5, 2, 100.00),
(6, 9, 6, 1, 250.00),
(7, 10, 5, 2, 100.00),
(8, 10, 6, 3, 250.00);

-- --------------------------------------------------------

--
-- Table structure for table `refund_requests`
--

CREATE TABLE `refund_requests` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `order_item_id` int(11) NOT NULL,
  `refund_quantity` int(11) NOT NULL,
  `status` enum('pending','approved','declined') NOT NULL DEFAULT 'pending',
  `request_date` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `refund_requests`
--

INSERT INTO `refund_requests` (`id`, `user_id`, `order_id`, `order_item_id`, `refund_quantity`, `status`, `request_date`) VALUES
(1, 1, 7, 3, 1, 'approved', '2026-06-14 03:18:21'),
(2, 1, 8, 4, 2, 'approved', '2026-06-14 03:19:50'),
(3, 1, 9, 6, 1, 'pending', '2026-06-14 03:25:59'),
(4, 1, 9, 6, 1, 'approved', '2026-06-14 03:26:01'),
(5, 1, 6, 2, 2, 'approved', '2026-06-14 03:34:45');

-- --------------------------------------------------------

--
-- Table structure for table `temporary_holds`
--

CREATE TABLE `temporary_holds` (
  `id` int(11) NOT NULL,
  `session_id` varchar(100) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `ticket_category_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `hold_expires_at` datetime NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ticket_categories`
--

CREATE TABLE `ticket_categories` (
  `id` int(11) NOT NULL,
  `event_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `total_capacity` int(11) NOT NULL,
  `available_stock` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `ticket_categories`
--

INSERT INTO `ticket_categories` (`id`, `event_id`, `name`, `price`, `total_capacity`, `available_stock`) VALUES
(1, 1, 'General', 500.00, 100, 102),
(2, 2, 'General', 350.00, 200, 200),
(3, 2, 'VIP', 550.00, 100, 103),
(5, 3, 'General', 100.00, 100, 100),
(6, 3, 'VIP', 250.00, 50, 51);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `phone_number` varchar(20) NOT NULL,
  `email` varchar(150) DEFAULT NULL,
  `password_hash` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `role` enum('customer','admin') DEFAULT 'customer'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `full_name`, `phone_number`, `email`, `password_hash`, `created_at`, `updated_at`, `role`) VALUES
(1, 'Sahib', '1984302239', NULL, NULL, '2026-05-15 13:56:37', '2026-05-15 13:56:37', 'customer'),
(2, 'Kuddus', '1985230350', NULL, NULL, '2026-05-15 17:28:53', '2026-05-15 17:34:48', 'admin'),
(3, 'Admin', '1231231231', NULL, NULL, '2026-05-15 17:38:29', '2026-05-15 17:38:50', 'admin');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `events`
--
ALTER TABLE `events`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `order_number` (`order_number`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `ticket_category_id` (`ticket_category_id`);

--
-- Indexes for table `refund_requests`
--
ALTER TABLE `refund_requests`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `temporary_holds`
--
ALTER TABLE `temporary_holds`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `ticket_category_id` (`ticket_category_id`),
  ADD KEY `session_id` (`session_id`),
  ADD KEY `hold_expires_at` (`hold_expires_at`);

--
-- Indexes for table `ticket_categories`
--
ALTER TABLE `ticket_categories`
  ADD PRIMARY KEY (`id`),
  ADD KEY `event_id` (`event_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `phone_number` (`phone_number`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `events`
--
ALTER TABLE `events`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `refund_requests`
--
ALTER TABLE `refund_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `temporary_holds`
--
ALTER TABLE `temporary_holds`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=39;

--
-- AUTO_INCREMENT for table `ticket_categories`
--
ALTER TABLE `ticket_categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_items_ibfk_2` FOREIGN KEY (`ticket_category_id`) REFERENCES `ticket_categories` (`id`);

--
-- Constraints for table `temporary_holds`
--
ALTER TABLE `temporary_holds`
  ADD CONSTRAINT `temporary_holds_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `temporary_holds_ibfk_2` FOREIGN KEY (`ticket_category_id`) REFERENCES `ticket_categories` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `ticket_categories`
--
ALTER TABLE `ticket_categories`
  ADD CONSTRAINT `ticket_categories_ibfk_1` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
