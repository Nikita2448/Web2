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