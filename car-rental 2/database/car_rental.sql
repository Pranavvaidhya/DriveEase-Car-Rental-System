-- ============================================
-- DriveEase Car Rental System - Database Schema
-- Import this file in phpMyAdmin or MySQL CLI
-- ============================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+05:30";

CREATE DATABASE IF NOT EXISTS `car_rental` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `car_rental`;

-- Users Table
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL UNIQUE,
  `password` varchar(255) NOT NULL,
  `phone` varchar(15) DEFAULT NULL,
  `role` enum('user','admin') NOT NULL DEFAULT 'user',
  `status` enum('active','inactive','banned') NOT NULL DEFAULT 'active',
  `profile_image` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Categories Table
CREATE TABLE `categories` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(50) NOT NULL,
  `icon` varchar(50) NOT NULL DEFAULT 'fa-car',
  `description` text DEFAULT NULL,
  `sort_order` int(11) DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Cars Table
CREATE TABLE `cars` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `admin_id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `brand` varchar(50) NOT NULL,
  `model` varchar(50) NOT NULL,
  `year` int(4) NOT NULL,
  `color` varchar(30) DEFAULT NULL,
  `seats` int(2) NOT NULL DEFAULT 5,
  `fuel_type` enum('Petrol','Diesel','CNG','Electric','Hybrid') NOT NULL DEFAULT 'Petrol',
  `transmission` enum('Manual','Automatic') NOT NULL DEFAULT 'Manual',
  `price_per_day` decimal(10,2) NOT NULL,
  `mileage` varchar(20) DEFAULT NULL,
  `features` text DEFAULT NULL,
  `description` text DEFAULT NULL,
  `registration_number` varchar(20) DEFAULT NULL,
  `purchase_date` date DEFAULT NULL,
  `insurance_expiry` date DEFAULT NULL,
  `status` enum('available','booked','maintenance','inactive') NOT NULL DEFAULT 'available',
  `rating` decimal(3,2) NOT NULL DEFAULT 0.00,
  `total_reviews` int(11) NOT NULL DEFAULT 0,
  `whatsapp_number` varchar(15) DEFAULT NULL,
  `contact_phone` varchar(15) DEFAULT NULL,
  `pickup_city` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`admin_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Car Images Table
CREATE TABLE `car_images` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `car_id` int(11) NOT NULL,
  `image_path` varchar(255) NOT NULL,
  `is_primary` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`car_id`) REFERENCES `cars`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Bookings Table
CREATE TABLE `bookings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `booking_code` varchar(20) NOT NULL UNIQUE,
  `user_id` int(11) NOT NULL,
  `car_id` int(11) NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `total_days` int(11) NOT NULL,
  `price_per_day` decimal(10,2) NOT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `pickup_location` varchar(255) NOT NULL,
  `dropoff_location` varchar(255) DEFAULT NULL,
  `driver_name` varchar(100) NOT NULL,
  `driver_phone` varchar(15) NOT NULL,
  `driver_license` varchar(30) NOT NULL,
  `payment_method` enum('cash','upi','card','netbanking') NOT NULL DEFAULT 'cash',
  `status` enum('pending','confirmed','active','completed','cancelled') NOT NULL DEFAULT 'pending',
  `notes` text DEFAULT NULL,
  `admin_notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`),
  FOREIGN KEY (`car_id`) REFERENCES `cars`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Payments Table
CREATE TABLE `payments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `booking_id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_method` varchar(30) NOT NULL,
  `status` enum('pending','paid','failed','refunded') NOT NULL DEFAULT 'pending',
  `transaction_id` varchar(100) DEFAULT NULL,
  `gateway_response` text DEFAULT NULL,
  `paid_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`booking_id`) REFERENCES `bookings`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Reviews Table
CREATE TABLE `reviews` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `car_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `booking_id` int(11) DEFAULT NULL,
  `rating` tinyint(1) NOT NULL DEFAULT 5,
  `comment` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`car_id`) REFERENCES `cars`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Contact Messages
CREATE TABLE `contact_messages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `phone` varchar(15) DEFAULT NULL,
  `subject` varchar(200) DEFAULT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Site Settings
CREATE TABLE `site_settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(100) NOT NULL UNIQUE,
  `setting_value` text DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- SEED DATA
-- ============================================

-- Default Site Settings
INSERT INTO `site_settings` (`setting_key`, `setting_value`) VALUES
('site_name', 'DriveEase'),
('site_email', 'info@driveease.com'),
('site_phone', '+91 7972010016'),
('site_whatsapp', '9112352943'),
('site_address', '102 MG Road, Pune, Maharashtra 411001'),
('site_tagline', 'India''s Trusted Car Rental Platform'),
('currency_symbol', '₹'),
('booking_advance_days', '1'),
('max_booking_days', '30'),
('cancellation_hours', '24'),
('support_hours', 'Mon-Sun: 7AM – 10PM | Emergency: 24/7');

-- Categories
INSERT INTO `categories` (`name`, `icon`, `description`, `sort_order`) VALUES
('Hatchback', 'fa-car', 'Compact and fuel-efficient city cars', 1),
('Sedan', 'fa-car-side', 'Comfortable sedans for long drives', 2),
('SUV', 'fa-truck-monster', 'Spacious SUVs for family trips', 3),
('MUV / MPV', 'fa-van-shuttle', 'Multi-purpose vehicles for groups', 4),
('Luxury', 'fa-gem', 'Premium cars for special occasions', 5),
('Electric', 'fa-bolt', 'Eco-friendly electric vehicles', 6);

-- Admin User (password: Admin@123)
INSERT INTO `users` (`name`, `email`, `password`, `phone`, `role`, `status`) VALUES
('Super Admin', 'admin@driveease.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+91 98765 43210', 'admin', 'active');

-- Demo User (password: User@123)
INSERT INTO `users` (`name`, `email`, `password`, `phone`, `role`, `status`) VALUES
('Rahul Sharma', 'rahul@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+91 98765 11111', 'user', 'active'),
('Priya Patel', 'priya@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+91 98765 22222', 'user', 'active');

-- Sample Cars (Admin ID = 1, Indian cars with realistic prices)
INSERT INTO `cars` (`admin_id`, `category_id`, `name`, `brand`, `model`, `year`, `color`, `seats`, `fuel_type`, `transmission`, `price_per_day`, `mileage`, `features`, `description`, `registration_number`, `status`, `rating`, `total_reviews`, `whatsapp_number`, `contact_phone`, `pickup_city`) VALUES
(1, 1, 'Maruti Swift LXi', 'Maruti Suzuki', 'Swift', 2022, 'Pearl Red', 5, 'Petrol', 'Manual', 900.00, '22 km/L', 'AC, Power Steering, Music System, USB Charging, Central Locking', 'The Maruti Swift is India\'s most loved hatchback. Perfect for city drives and short road trips. Excellent fuel efficiency makes it budget-friendly.', 'MH12AB1234', 'available', 4.5, 28, '919876543210', '+91 98765 43210', 'Pune'),
(1, 1, 'Hyundai i20 Sportz', 'Hyundai', 'i20', 2023, 'Typhoon Silver', 5, 'Petrol', 'Manual', 1100.00, '20 km/L', 'AC, Sunroof, Touchscreen, Reverse Camera, Bluetooth, USB, Cruise Control', 'The Hyundai i20 Sportz offers a premium hatchback experience with modern features. Great for city commutes and highway trips alike.', 'MH12CD5678', 'available', 4.7, 35, '919876543210', '+91 98765 43210', 'Pune'),
(1, 2, 'Honda City ZX', 'Honda', 'City', 2022, 'Lunar Silver', 5, 'Petrol', 'Automatic', 1800.00, '17 km/L', 'AC, Sunroof, Lane Watch, Honda Sensing, Touchscreen, Apple CarPlay, Android Auto', 'The Honda City is the benchmark sedan in India. Known for its refined engine, spacious cabin, and premium features. Ideal for business trips and family outings.', 'MH12EF9012', 'available', 4.8, 42, '919876543210', '+91 98765 43210', 'Pune'),
(1, 2, 'Maruti Suzuki Ciaz', 'Maruti Suzuki', 'Ciaz', 2021, 'Premium Silver', 5, 'Petrol', 'Manual', 1400.00, '20 km/L', 'AC, Large Boot Space, Touchscreen, Rear AC Vents, Keyless Entry, Auto Headlamps', 'The Maruti Ciaz is a spacious and comfortable sedan perfect for family trips. Excellent fuel economy and a roomy cabin make it a practical choice.', 'MH12GH3456', 'available', 4.3, 19, '919876543210', '+91 98765 43210', 'Pune'),
(1, 3, 'Hyundai Creta SX', 'Hyundai', 'Creta', 2023, 'Abyss Black Pearl', 5, 'Diesel', 'Automatic', 2500.00, '18 km/L', 'AC, Panoramic Sunroof, Bose Sound System, Ventilated Seats, 360 Camera, ADAS', 'The Hyundai Creta is India\'s bestselling SUV. Premium features, powerful diesel engine, and a commanding road presence make it perfect for any journey.', 'MH12IJ7890', 'available', 4.9, 67, '919876543210', '+91 98765 43210', 'Pune'),
(1, 3, 'Tata Nexon XZ+', 'Tata', 'Nexon', 2023, 'Calgary White', 5, 'Petrol', 'Manual', 1900.00, '17 km/L', 'AC, Sunroof, JBL Sound System, Air Purifier, Wireless Charging, TPMS, Cruise Control', 'The Tata Nexon with its 5-star NCAP safety rating is one of the safest SUVs in India. Modern design, premium cabin and powerful performance.', 'MH12KL1234', 'available', 4.6, 38, '919876543210', '+91 98765 43210', 'Pune'),
(1, 4, 'Toyota Innova Crysta', 'Toyota', 'Innova Crysta', 2022, 'Silver Metallic', 7, 'Diesel', 'Manual', 3200.00, '14 km/L', 'AC (Dual Zone), Captain Seats, Touchscreen, Rear Entertainment, Curtain Airbags', 'The Toyota Innova Crysta is India\'s most trusted MPV for family and group travel. Spacious 7-seater cabin, powerful diesel engine and Toyota reliability.', 'MH12MN5678', 'available', 4.8, 55, '919876543210', '+91 98765 43210', 'Pune'),
(1, 4, 'Maruti Suzuki Ertiga VXI', 'Maruti Suzuki', 'Ertiga', 2022, 'Pearl Arctic White', 7, 'CNG', 'Manual', 1600.00, '26 km/Kg', 'AC, 7 Seats, Touchscreen, Rear AC Vents, Smart Key, Auto Door Mirrors', 'The Maruti Ertiga is perfect for family outings with its 7-seat layout and excellent CNG fuel efficiency. Comfortable, reliable, and very economical.', 'MH12OP9012', 'available', 4.4, 31, '919876543210', '+91 98765 43210', 'Pune'),
(1, 6, 'Tata Nexon EV Max', 'Tata', 'Nexon EV', 2023, 'Intensi-Teal', 5, 'Electric', 'Automatic', 2200.00, '312 km range', 'AC, Sunroof, JBL Sound, Wireless Charging, Connected Tech, Regen Braking, Air Purifier', 'Experience the future with Tata Nexon EV. Zero emissions, instant torque, and premium features. Charge once, drive 312 km. Perfect for eco-conscious travelers.', 'MH12QR3456', 'available', 4.7, 22, '919876543210', '+91 98765 43210', 'Pune'),
(1, 1, 'Maruti WagonR VXI', 'Maruti Suzuki', 'WagonR', 2022, 'Solid White', 5, 'CNG', 'Manual', 800.00, '35 km/Kg', 'AC, Tall Boy Design, Music System, USB, Power Windows, Central Locking', 'The Maruti WagonR is perfect for city driving with its tall-boy design and excellent CNG mileage. Spacious for a hatchback with easy ingress/egress.', 'MH12ST7890', 'available', 4.2, 24, '919876543210', '+91 98765 43210', 'Pune');

-- Car Images (Using real Indian car placeholder images via Unsplash)
INSERT INTO `car_images` (`car_id`, `image_path`, `is_primary`) VALUES
(1, 'assets\images\cars\swift.jpeg', 1),
(2, 'assets\images\cars\i20.jpeg', 1),
(3, 'assets\images\cars\city.jpeg', 1),
(4, 'assets\images\cars\ciaza.jpeg', 1),
(5, 'assets\images\cars\creta.jpeg', 1),
(6, 'assets\images\cars\nexon.jpeg', 1),
(7, 'assets\images\cars\innova.jpeg', 1),
(8, 'assets\images\cars\ertiga.jpeg', 1),
(9, 'assets\images\cars\tatanexonEV.jpeg', 1),
(10, 'assets\images\cars\wagonr.jpeg', 1);

-- Sample Reviews
INSERT INTO `reviews` (`car_id`, `user_id`, `rating`, `comment`) VALUES
(5, 2, 5, 'Hyundai Creta was absolutely fantastic! The automatic transmission and panoramic sunroof made our Goa trip amazing. Very clean car, well maintained.'),
(7, 3, 5, 'Toyota Innova Crysta is the best family car. Booked for our family trip to Mahabaleshwar. All 7 seats were very comfortable. Highly recommended!'),
(3, 2, 5, 'Honda City automatic is a dream to drive. Perfect for our corporate meeting in Mumbai. Very smooth ride and excellent AC.'),
(1, 3, 4, 'Good value Maruti Swift. Clean car, good mileage. Perfect for city rides. Would definitely book again.'),
(6, 2, 5, 'Tata Nexon is so safe and comfortable. Loved the JBL sound system. Great for long highway drives.'),
(9, 3, 5, 'First time in an electric car! Tata Nexon EV was amazing. So quiet and smooth. No fuel cost. Definitely the future!');

COMMIT;
