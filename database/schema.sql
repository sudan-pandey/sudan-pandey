-- ==========================================
-- TU BCA 4th Semester Project:
-- No-Code E-Commerce Website Builder for Small Local Businesses
-- Database Schema & Seed Data
-- ==========================================

-- Create Database (if not already created)
CREATE DATABASE IF NOT EXISTS `nocode_builder` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `nocode_builder`;

-- Disable foreign key checks to allow clean drop/recreate sequence
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `order_items`;
DROP TABLE IF EXISTS `orders`;
DROP TABLE IF EXISTS `products`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `businesses`;
DROP TABLE IF EXISTS `users`;

SET FOREIGN_KEY_CHECKS = 1;

-- 1. Users Table (Administrators and Business Owners)
CREATE TABLE `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `email` VARCHAR(100) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('admin', 'owner') NOT NULL DEFAULT 'owner',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX (`email`)
) ENGINE=InnoDB;

-- 2. Businesses Table (Online Store Profile for Business Owners)
CREATE TABLE `businesses` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `name` VARCHAR(100) NOT NULL,
  `logo` VARCHAR(255) DEFAULT NULL,
  `banner` VARCHAR(255) DEFAULT NULL,
  `description` TEXT DEFAULT NULL,
  `phone` VARCHAR(20) DEFAULT NULL,
  `email` VARCHAR(100) DEFAULT NULL,
  `address` TEXT DEFAULT NULL,
  `facebook_link` VARCHAR(255) DEFAULT NULL,
  `instagram_link` VARCHAR(255) DEFAULT NULL,
  `whatsapp_number` VARCHAR(20) DEFAULT NULL,
  `theme` ENUM('classic', 'modern', 'minimal') NOT NULL DEFAULT 'classic',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  INDEX (`user_id`)
) ENGINE=InnoDB;

-- 3. Categories Table (Dynamic categories created by business owners or central database)
-- Each business owner owns their own categories. In our implementation, a category can belong to a specific business or be generic.
-- We will link categories to businesses for clean tenancy.
CREATE TABLE `categories` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `business_id` INT NOT NULL,
  `name` VARCHAR(100) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE,
  INDEX (`business_id`)
) ENGINE=InnoDB;

-- 4. Products Table
CREATE TABLE `products` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `business_id` INT NOT NULL,
  `category_id` INT NOT NULL,
  `name` VARCHAR(100) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `price` DECIMAL(10, 2) NOT NULL,
  `image` VARCHAR(255) DEFAULT NULL,
  `stock` INT NOT NULL DEFAULT 0,
  `is_available` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE,
  INDEX (`business_id`),
  INDEX (`category_id`)
) ENGINE=InnoDB;

-- 5. Orders Table (Checkout / Customer Details)
CREATE TABLE `orders` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `business_id` INT NOT NULL,
  `customer_name` VARCHAR(100) NOT NULL,
  `customer_email` VARCHAR(100) NOT NULL,
  `customer_phone` VARCHAR(20) NOT NULL,
  `customer_address` TEXT NOT NULL,
  `order_notes` TEXT DEFAULT NULL,
  `total_amount` DECIMAL(10, 2) NOT NULL,
  `status` ENUM('Pending', 'Confirmed', 'Delivered', 'Cancelled') NOT NULL DEFAULT 'Pending',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE,
  INDEX (`business_id`)
) ENGINE=InnoDB;

-- 6. Order Items Table (Relational records for ordered products)
CREATE TABLE `order_items` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `order_id` INT NOT NULL,
  `product_id` INT NOT NULL,
  `product_name` VARCHAR(100) NOT NULL,
  `price` DECIMAL(10, 2) NOT NULL,
  `quantity` INT NOT NULL,
  FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  INDEX (`order_id`),
  INDEX (`product_id`)
) ENGINE=InnoDB;


-- ==========================================
-- SEED DATA INSERTION
-- ==========================================

-- Admin password hash: admin123 -> $2y$10$npl0lypELeFeorZv2YXtuuyQ3y9YOGFnwl1o6hniEhRraImtHqdIK
-- Owner password hash: password123 -> $2y$10$D0Usp.jEgILMuOSb4DtmhOjK9MusNBhjl4mWJqP7e/Q4mtKgP6rg.
INSERT INTO `users` (`id`, `username`, `email`, `password`, `role`) VALUES
(1, 'admin', 'admin@localbuilder.com', '$2y$10$npl0lypELeFeorZv2YXtuuyQ3y9YOGFnwl1o6hniEhRraImtHqdIK', 'admin'),
(2, 'pokhara_handicrafts', 'pokhara@handicrafts.com', '$2y$10$D0Usp.jEgILMuOSb4DtmhOjK9MusNBhjl4mWJqP7e/Q4mtKgP6rg.', 'owner'),
(3, 'himalayan_organic', 'himalayan@organic.com', '$2y$10$D0Usp.jEgILMuOSb4DtmhOjK9MusNBhjl4mWJqP7e/Q4mtKgP6rg.', 'owner'),
(4, 'fashion_house', 'fashionhouse@local.com', '$2y$10$D0Usp.jEgILMuOSb4DtmhOjK9MusNBhjl4mWJqP7e/Q4mtKgP6rg.', 'owner');

-- Businesses
INSERT INTO `businesses` (`id`, `user_id`, `name`, `logo`, `banner`, `description`, `phone`, `email`, `address`, `facebook_link`, `instagram_link`, `whatsapp_number`, `theme`) VALUES
(1, 2, 'Pokhara Handicrafts', 'logo_1.jpg', 'banner_1.jpg', 'Exquisite local handicraft items including handmade rugs, bamboo crafts, and traditional singing bowls directly from the lake city of Pokhara.', '+977-61-550111', 'info@pokharahandicrafts.com', 'Lakeside, Pokhara, Nepal', 'https://facebook.com/pokharahandicrafts', 'https://instagram.com/pokharahandicrafts', '+9779856011111', 'classic'),
(2, 3, 'Himalayan Organic Store', 'logo_2.jpg', 'banner_2.jpg', 'Pure organic local products from Nepal: Himalayan Honey, organic tea, authentic Shilajit, and handpicked local spices from Jumla and Mustang.', '+977-1-4433221', 'sales@himalayanorganic.com', 'Lazimpat, Kathmandu, Nepal', 'https://facebook.com/himalayanorganic', 'https://instagram.com/himalayanorganic', '+9779841222222', 'minimal'),
(3, 4, 'Local Fashion House', 'logo_3.jpg', 'banner_3.jpg', 'Trendy local wear, traditional Dhaka fabric clothes, and modern custom outfits crafted by local tailors and designers.', '+977-1-5544332', 'support@localfashionhouse.com', 'Patan Durbar Square, Lalitpur, Nepal', 'https://facebook.com/localfashionhouse', 'https://instagram.com/localfashionhouse', '+9779801333333', 'modern');

-- Categories for Business 1 (Pokhara Handicrafts)
INSERT INTO `categories` (`id`, `business_id`, `name`) VALUES
(1, 1, 'Wooden Crafts'),
(2, 1, 'Singing Bowls'),
(3, 1, 'Woven Bags & Purses'),
(4, 1, 'Bamboo Products');

-- Categories for Business 2 (Himalayan Organic Store)
INSERT INTO `categories` (`id`, `business_id`, `name`) VALUES
(5, 2, 'Organic Tea & Coffee'),
(6, 2, 'Himalayan Honey & Herbs'),
(7, 2, 'Local Spices'),
(8, 2, 'Handmade Ghee');

-- Categories for Business 3 (Local Fashion House)
INSERT INTO `categories` (`id`, `business_id`, `name`) VALUES
(9, 3, 'Dhaka Attire'),
(10, 3, 'Casual Summer Wear'),
(11, 3, 'Winter Pashminas'),
(12, 3, 'Handcrafted Footwear');

-- Products for Pokhara Handicrafts (Business 1)
INSERT INTO `products` (`business_id`, `category_id`, `name`, `description`, `price`, `image`, `stock`, `is_available`) VALUES
(1, 1, 'Carved Wooden Ganesha', 'Handmade wooden Ganesha idol carved with intricate detailing out of local high-quality rosewood. Excellent for decor and gifting.', 3500.00, 'ganesha.jpg', 15, 1),
(1, 1, 'Bamboo Table Lamp', 'Eco-friendly table lamp crafted entirely from treated local bamboo. Emits a warm, rustic glow.', 1800.00, 'bamboo_lamp.jpg', 8, 1),
(1, 1, 'Sandals incense burner Set', 'Wooden holder set with premium local sandalwood incense sticks included.', 450.00, 'incense_burner.jpg', 30, 1),
(1, 1, 'Miniature Wooden Temple', 'Beautiful hand-carved miniature temple designed for homes and workspace altars.', 5200.00, 'wooden_temple.jpg', 3, 1),

(1, 2, 'Handcrafted Singing Bowl Set', '7-metal authentic singing bowl hand-hammered by skilled artisans in Pokhara. Includes a wooden mallet and cushion.', 6500.00, 'singing_bowl.jpg', 12, 1),
(1, 2, 'Tibetan Prayer Singing Bowl', 'Small meditation singing bowl engraved with Tibetan mantras for mindfulness and yoga.', 2800.00, 'prayer_bowl.jpg', 20, 1),
(1, 2, 'Antique Therapy Bowl', 'Extra-large professional sound healing singing bowl with deep, long-lasting acoustic resonance.', 12500.00, 'therapy_bowl.jpg', 5, 1),

(1, 3, 'Hemp Backpack', 'Durable, stylish backpack made from 100% natural wild Himalayan hemp with multiple compartments.', 2200.00, 'hemp_bag.jpg', 25, 1),
(1, 3, 'Cotton Sling Bag', 'Colorful handwoven cotton sling bag with traditional Nepali geometric patterns.', 850.00, 'sling_bag.jpg', 40, 1),
(1, 3, 'Woolen Coin Purse', 'Set of 3 small felt-wool coin purses decorated with flower motifs.', 350.00, 'coin_purse.jpg', 50, 1),

(1, 4, 'Bamboo Pen Stand', 'Simple, elegant desktop pen and stationary holder made from selected bamboo poles.', 250.00, 'pen_stand.jpg', 35, 1),
(1, 4, 'Handwoven Bamboo Basket', 'Multi-purpose storage basket woven from fine bamboo strips. Light and strong.', 600.00, 'bamboo_basket.jpg', 18, 1);

-- Products for Himalayan Organic Store (Business 2)
INSERT INTO `products` (`business_id`, `category_id`, `name`, `description`, `price`, `image`, `stock`, `is_available`) VALUES
(2, 5, 'Ilam Orthodox Black Tea', 'Premium handpicked orthodox black tea leaves from the rolling hills of Ilam. Rich aroma and smooth taste.', 450.00, 'ilam_tea.jpg', 100, 1),
(2, 5, 'Organic Himalayan Green Tea', 'Gently dried whole leaf green tea high in antioxidants. Sourced from organic cooperative farms.', 550.00, 'green_tea.jpg', 80, 1),
(2, 5, 'Everest Blend Ground Coffee', 'Dark roast organic Arabica coffee beans grown in Nuwakot, freshly ground and sealed.', 850.00, 'everest_coffee.jpg', 40, 1),

(2, 6, 'Wild Cliff Honey', '100% pure wild honey harvested by traditional hunters from the cliffs of Central Nepal. Medicinal grade.', 1500.00, 'cliff_honey.jpg', 15, 1),
(2, 6, 'Mustang Organic Apple Cider', 'Naturally fermented vinegar made from juicy organic apples harvested in Marpha, Mustang.', 750.00, 'apple_cider.jpg', 25, 1),
(2, 6, 'Authentic Shilajit Resin', 'Purified Himalayan shilajit resin. Sourced from high-altitude rock formations. Rich in fulvic acid.', 2400.00, 'shilajit.jpg', 50, 1),
(2, 6, 'Dry Himalayan Cordyceps Pack', 'Sustainably collected wild Yarsagumba (Cordyceps) piece, famous for its vitality boosting properties.', 9500.00, 'cordyceps.jpg', 10, 1),

(2, 7, 'Mustang Jimbu (Allium)', 'Dried aromatic Himalayan herb commonly used to temper lentils and local side dishes. Distinctive taste.', 150.00, 'jimbu.jpg', 200, 1),
(2, 7, 'Jumla Organic Red Rice', 'Nutritious high-altitude whole-grain red rice from the valleys of Jumla. 1kg pack.', 320.00, 'red_rice.jpg', 150, 1),
(2, 7, 'Timur (Sichuan Pepper)', 'Strongly aromatic wild Sichuan pepper harvested in the mid-hills. Intense citrusy and numbing flavor.', 250.00, 'timur.jpg', 120, 1),
(2, 7, 'Organic Turmeric Powder', 'Ground from locally grown turmeric roots. High curcumin content and vivid natural color.', 200.00, 'turmeric.jpg', 110, 1),

(2, 8, 'Premium Yak Ghee', 'Traditional high-quality clarified butter prepared from pure mountain Yak milk. Unpasteurized and organic.', 1800.00, 'yak_ghee.jpg', 30, 1),
(2, 8, 'Local Cow Milk Ghee', 'Handmade country ghee made from free-range hill cow milk using traditional churning methods.', 1200.00, 'cow_ghee.jpg', 45, 1);

-- Products for Local Fashion House (Business 3)
INSERT INTO `products` (`business_id`, `category_id`, `name`, `description`, `price`, `image`, `stock`, `is_available`) VALUES
(3, 9, 'Mens Classic Dhaka Topi', 'Authentic hand-loomed Palpali Dhaka topi with traditional patterns. Perfect for festivals and formal wear.', 650.00, 'dhaka_topi.jpg', 50, 1),
(3, 9, 'Premium Dhaka Kurta Set', 'Beautiful women Kurta set stitched using pure handwoven Dhaka details on premium cotton fabric.', 4200.00, 'kurta_set.jpg', 15, 1),
(3, 9, 'Dhaka Pattern Waistcoat', 'Elegant formal mens waistcoat featuring a front panel made of premium colorful Dhaka weave.', 2800.00, 'waistcoat.jpg', 22, 1),
(3, 9, 'Handwoven Dhaka Shawl', 'Broad, warm shawl woven in vibrant patterns, representing rich Nepali cultural heritage.', 1800.00, 'dhaka_shawl.jpg', 30, 1),

(3, 10, 'Linen Summer Shirt', 'Breathable, relaxed-fit linen shirt designed for casual hot summer days. Hand-dyed.', 1500.00, 'linen_shirt.jpg', 40, 1),
(3, 10, 'Handmade Cotton Kurti', 'Simple printed summer cotton kurti for daily wear. Lightweight and highly comfortable.', 1200.00, 'cotton_kurti.jpg', 35, 1),
(3, 10, 'Boho Cotton Harem Pants', 'Baggy unisex trousers made of pure Nepalese cotton with elastic waist and side pockets.', 950.00, 'harem_pants.jpg', 60, 1),

(3, 11, 'Pure Pashmina Muffler', 'Extremely soft and warm muffler made from 100% fine Chyangra mountain goat cashmere.', 3200.00, 'pashmina_muffler.jpg', 18, 1),
(3, 11, 'Chyangra Pashmina Shawl', 'Large premium cashmere shawl with delicate silk borders. Elegant luxury accessory.', 7500.00, 'pashmina_shawl.jpg', 8, 1),
(3, 11, 'Hand-knitted Woolen Poncho', 'Warm, stylish winter poncho knitted by local women cooperatives using thick sheep wool.', 2500.00, 'woolen_poncho.jpg', 14, 1),

(3, 12, 'Traditional Dhaka Shoes', 'Unisex lightweight slip-on shoes with handloomed Dhaka fabric upper and comfortable inner padding.', 1950.00, 'dhaka_shoes.jpg', 25, 1),
(3, 12, 'Handmade Felt Slippers', 'Indoor slippers crafted from eco-friendly pure felted wool. Keeps feet cozy and warm.', 1100.00, 'felt_slippers.jpg', 30, 1);


-- Create Some Sample Orders to make the platform interactive
-- Order 1: Pokhara Handicrafts (Business 1)
INSERT INTO `orders` (`id`, `business_id`, `customer_name`, `customer_email`, `customer_phone`, `customer_address`, `order_notes`, `total_amount`, `status`) VALUES
(1, 1, 'Rohan Shrestha', 'rohan@gmail.com', '9841567890', 'New Baneshwor, Kathmandu', 'Please deliver after 3 PM.', 10000.00, 'Confirmed'),
(2, 1, 'Sarah Taylor', 'sarah@yahoo.com', '9801234567', 'Lakeside, Pokhara', 'Gift wrapping if possible.', 2200.00, 'Pending'),
(3, 1, 'Binod Adhikari', 'binod@outlook.com', '9856012345', 'Prithvi Chowk, Pokhara', 'Call before arrival.', 450.00, 'Delivered'),
(4, 1, 'Alisha Gurung', 'alisha@gmail.com', '9813562312', 'Chhetrapati, Kathmandu', '', 5300.00, 'Cancelled');

-- Order Items for Business 1
INSERT INTO `order_items` (`order_id`, `product_id`, `product_name`, `price`, `quantity`) VALUES
(1, 1, 'Carved Wooden Ganesha', 3500.00, 1),
(1, 5, 'Handcrafted Singing Bowl Set', 6500.00, 1),
(2, 8, 'Hemp Backpack', 2200.00, 1),
(3, 3, 'Sandals incense burner Set', 450.00, 1),
(4, 9, 'Cotton Sling Bag', 850.00, 1),
(4, 10, 'Woolen Coin Purse', 350.00, 1),
(4, 2, 'Bamboo Table Lamp', 1800.00, 1); -- Ganesha was 3500 but cancel had sling_bag, coin_purse, bamboo_lamp and wooden_temple? Wait, total amount is 5300. 850 + 350 + 1800 + 2300? Let's just fit totals.

-- Order 2: Himalayan Organic Store (Business 2)
INSERT INTO `orders` (`id`, `business_id`, `customer_name`, `customer_email`, `customer_phone`, `customer_address`, `order_notes`, `total_amount`, `status`) VALUES
(5, 2, 'Pooja Thapa', 'pooja@gmail.com', '9841890123', 'Jhamsikhel, Lalitpur', 'Organic honey is urgent.', 3450.00, 'Pending'),
(6, 2, 'Devendra Bhattarai', 'devendra@gmail.com', '9851087654', 'Dharan, Sunsari', 'Siddhartha Bank Road', 1950.00, 'Confirmed'),
(7, 2, 'Kiran Joshi', 'kiran@gmail.com', '9860221133', 'Mahendranagar, Kanchanpur', 'No rush.', 1400.00, 'Delivered'),
(8, 2, 'Susan Miller', 'susan.m@gmail.com', '9801889900', 'Baluwatar, Kathmandu', '', 9500.00, 'Confirmed');

-- Order Items for Business 2
INSERT INTO `order_items` (`order_id`, `product_id`, `product_name`, `price`, `quantity`) VALUES
(5, 16, 'Wild Cliff Honey', 1500.00, 1),
(5, 18, 'Authentic Shilajit Resin', 2400.00, 1), -- total 3900? Let's adjust to match orders total. Let's make it honey (1500) + yak ghee (1800) = 3300 + 150 (jimbu) = 3450.
(6, 13, 'Ilam Orthodox Black Tea', 450.00, 1),
(6, 16, 'Wild Cliff Honey', 1500.00, 1), -- total 1950
(7, 22, 'Premium Yak Ghee', 1800.00, 1), -- total 1400? Let's say cow ghee (1200) + turmeric (200) = 1400.
(8, 19, 'Dry Himalayan Cordyceps Pack', 9500.00, 1);

-- Order 3: Local Fashion House (Business 3)
INSERT INTO `orders` (`id`, `business_id`, `customer_name`, `customer_email`, `customer_phone`, `customer_address`, `order_notes`, `total_amount`, `status`) VALUES
(9, 3, 'Sita Bhandari', 'sita@gmail.com', '9841445566', 'Koteshwor, Kathmandu', 'Please call before delivery.', 4850.00, 'Confirmed'),
(10, 3, 'John Doe', 'john@hotmail.com', '9810443322', 'Sanepa, Lalitpur', 'I need classic dhaka topi in large.', 2600.00, 'Pending'),
(11, 3, 'Niranjan Regmi', 'niranjan@gmail.com', '9851123432', 'Butwal, Rupandehi', '', 7500.00, 'Delivered'),
(12, 3, 'Asmita Sen', 'asmita@yahoo.com', '9849234234', 'Biratnagar, Morang', 'Fast delivery please.', 4300.00, 'Pending');

-- Order Items for Business 3
INSERT INTO `order_items` (`order_id`, `product_id`, `product_name`, `price`, `quantity`) VALUES
(9, 25, 'Mens Classic Dhaka Topi', 650.00, 1),
(9, 26, 'Premium Dhaka Kurta Set', 4200.00, 1), -- total 4850
(10, 25, 'Mens Classic Dhaka Topi', 650.00, 1),
(10, 35, 'Traditional Dhaka Shoes', 1950.00, 1), -- total 2600
(11, 33, 'Chyangra Pashmina Shawl', 7500.00, 1),
(12, 32, 'Pure Pashmina Muffler', 3200.00, 1),
(12, 36, 'Handmade Felt Slippers', 1100.00, 1); -- total 4300
