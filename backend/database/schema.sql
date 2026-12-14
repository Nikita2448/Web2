CREATE DATABASE IF NOT EXISTS `nv_hub`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `nv_hub`;

CREATE TABLE IF NOT EXISTS `gpus` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(150) NOT NULL,
  `brand` VARCHAR(50) NOT NULL,
  `category` VARCHAR(30) NOT NULL,
  `vram` VARCHAR(50) NOT NULL,
  `architecture` VARCHAR(50) NOT NULL,
  `cuda_cores` INT UNSIGNED NOT NULL,
  `price` INT UNSIGNED NOT NULL,
  `badge` VARCHAR(50) DEFAULT NULL,
  `image` VARCHAR(255) NOT NULL,
  `description` TEXT NOT NULL,
  `tdp` VARCHAR(30) NOT NULL,
  `recommended_psu` VARCHAR(30) NOT NULL,
  `recommended_cpu` VARCHAR(120) NOT NULL,
  `power_connector` VARCHAR(60) NOT NULL,
  `dimensions` VARCHAR(60) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `orders` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `customer_name` VARCHAR(150) NOT NULL,
  `customer_phone` VARCHAR(50) NOT NULL,
  `customer_email` VARCHAR(255) NOT NULL,
  `total_price` DECIMAL(12, 2) UNSIGNED NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `order_items` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` INT UNSIGNED NOT NULL,
  `gpu_id` INT UNSIGNED NOT NULL,
  `quantity` INT UNSIGNED NOT NULL,
  `price_at_order` DECIMAL(12, 2) UNSIGNED NOT NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_order_items_order`
    FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_order_items_gpu`
    FOREIGN KEY (`gpu_id`) REFERENCES `gpus` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;