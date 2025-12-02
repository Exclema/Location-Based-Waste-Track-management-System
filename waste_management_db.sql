SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

DROP DATABASE IF EXISTS `waste_management_db`;
CREATE DATABASE IF NOT EXISTS `waste_management_db` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `waste_management_db`;

DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `user_type` enum('admin','consumer') NOT NULL,
  `full_name` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `users` (`id`, `email`, `password`, `user_type`, `full_name`, `created_at`) VALUES
(1, 'admin@waste.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'System Administrator', '2024-11-22 08:00:00'),
(2, 'john.doe@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'consumer', 'John Doe', '2024-11-22 08:05:00'),
(3, 'jane.smith@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'consumer', 'Jane Smith', '2024-11-22 08:10:00'),
(4, 'mike.wilson@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'consumer', 'Mike Wilson', '2024-11-22 08:15:00');

DROP TABLE IF EXISTS `trash_bins`;
CREATE TABLE `trash_bins` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `bin_name` varchar(100) NOT NULL,
  `location_lat` decimal(10,8) NOT NULL,
  `location_lng` decimal(11,8) NOT NULL,
  `fill_level` int(11) DEFAULT 0,
  `capacity` int(11) DEFAULT 100,
  `last_updated` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `trash_bins` (`id`, `bin_name`, `location_lat`, `location_lng`, `fill_level`, `capacity`, `last_updated`) VALUES
(1, 'Downtown Bin 1', 40.71280000, -74.00600000, 75, 100, '2024-11-22 08:00:00'),
(2, 'Park Bin 2', 40.75800000, -73.98550000, 45, 100, '2024-11-22 08:00:00'),
(3, 'School Bin 3', 40.74890000, -73.96800000, 90, 100, '2024-11-22 08:00:00'),
(4, 'Market Bin 4', 40.73000000, -73.99500000, 30, 100, '2024-11-22 08:00:00'),
(5, 'Library Bin 5', 40.76000000, -73.97000000, 65, 100, '2024-11-22 08:00:00'),
(6, 'Station Bin 6', 40.75270000, -73.97730000, 80, 100, '2024-11-22 08:00:00'),
(7, 'Hospital Bin 7', 40.74000000, -73.98200000, 55, 100, '2024-11-22 08:00:00'),
(8, 'Mall Bin 8', 40.76200000, -73.95600000, 40, 100, '2024-11-22 08:00:00'),
(9, 'Restaurant Bin 9', 40.72500000, -74.00100000, 85, 100, '2024-11-22 08:00:00'),
(10, 'Office Bin 10', 40.75500000, -73.98000000, 20, 100, '2024-11-22 08:00:00');

DROP TABLE IF EXISTS `waste_trucks`;
CREATE TABLE `waste_trucks` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `truck_name` varchar(100) NOT NULL,
  `current_lat` decimal(10,8) NOT NULL,
  `current_lng` decimal(11,8) NOT NULL,
  `destination_lat` decimal(10,8) DEFAULT NULL,
  `destination_lng` decimal(11,8) DEFAULT NULL,
  `status` enum('idle','en_route','collecting') DEFAULT 'idle',
  `last_updated` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `waste_trucks` (`id`, `truck_name`, `current_lat`, `current_lng`, `destination_lat`, `destination_lng`, `status`, `last_updated`) VALUES
(1, 'Truck Alpha', 40.71280000, -74.00600000, 40.75800000, -73.98550000, 'en_route', '2024-11-22 08:00:00'),
(2, 'Truck Beta', 40.73000000, -73.99500000, 40.74890000, -73.96800000, 'en_route', '2024-11-22 08:00:00'),
(3, 'Truck Gamma', 40.76500000, -73.96000000, NULL, NULL, 'idle', '2024-11-22 08:00:00'),
(4, 'Truck Delta', 40.72000000, -74.01000000, 40.75270000, -73.97730000, 'en_route', '2024-11-22 08:00:00');

ALTER TABLE `users` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;
ALTER TABLE `trash_bins` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;
ALTER TABLE `waste_trucks` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;