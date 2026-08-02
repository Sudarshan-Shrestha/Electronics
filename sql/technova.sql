-- =========================================================
-- TechNova Electronics — Database Schema & Seed Data
-- Import this file in phpMyAdmin, or run:
--   mysql -u root -p < technova.sql


-- =========================================================

CREATE DATABASE IF NOT EXISTS technova_electronics
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE technova_electronics;

-- ---------------------------------------------------------
-- Users (both normal users and admins live in this table,
-- distinguished by the `role` column)
-- ---------------------------------------------------------
CREATE TABLE users (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  full_name   VARCHAR(100)  NOT NULL,
  email       VARCHAR(150)  NOT NULL UNIQUE,
  password    VARCHAR(255)  NOT NULL,
  role        ENUM('user','admin') NOT NULL DEFAULT 'user',
  status      ENUM('active','blocked') NOT NULL DEFAULT 'active',
  created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- Products (mobiles & laptops only, per the store's scope)
-- ---------------------------------------------------------
CREATE TABLE products (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(150) NOT NULL,
  category    ENUM('mobile','laptop') NOT NULL,
  brand       VARCHAR(80)  NOT NULL,
  price       DECIMAL(10,2) NOT NULL,
  stock       INT NOT NULL DEFAULT 0,
  specs       VARCHAR(255) DEFAULT NULL,
  description TEXT,
  image       VARCHAR(255) DEFAULT NULL,
  created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- Cart (one open row per user+product; quantity increments)
-- ---------------------------------------------------------
CREATE TABLE cart (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  user_id     INT NOT NULL,
  product_id  INT NOT NULL,
  quantity    INT NOT NULL DEFAULT 1,
  added_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY unique_cart_item (user_id, product_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- Orders + line items (created at checkout)
-- ---------------------------------------------------------
CREATE TABLE orders (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  user_id       INT NOT NULL,
  total_amount  DECIMAL(10,2) NOT NULL,
  status        ENUM('completed','cancelled') NOT NULL DEFAULT 'completed',
  created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE order_items (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  order_id      INT NOT NULL,
  product_id    INT NULL,
  product_name  VARCHAR(150) NOT NULL,
  price         DECIMAL(10,2) NOT NULL,
  quantity      INT NOT NULL,
  FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- Seed products — mobiles & laptops only
-- ---------------------------------------------------------
INSERT INTO products (name, category, brand, price, stock, specs, description) VALUES
('NovaBook Air 13', 'laptop', 'NovaTech', 1099.00, 25, '13.6" Retina · 16GB RAM · 512GB SSD', 'A fanless 13-inch ultraportable built for all-day battery life without sacrificing render speed.'),
('NovaBook Pro 14', 'laptop', 'NovaTech', 1899.00, 12, '14.2" mini-LED · 32GB RAM · 1TB SSD', 'Studio-grade performance in a 14-inch chassis, tuned for video editing and 3D workloads.'),
('NovaBook Flex 15', 'laptop', 'NovaTech', 1249.00, 18, '15.6" 2-in-1 Touch · 16GB RAM · 512GB SSD', 'A convertible 15-inch that folds flat into tablet mode with a pressure-sensitive stylus.'),
('NovaBook Slate 11', 'laptop', 'NovaTech', 649.00, 30, '11.6" IPS · 8GB RAM · 256GB eMMC', 'A budget-friendly companion for browsing, docs, and streaming with a full workday of battery.'),
('AeroBook X1 Carbon', 'laptop', 'AeroLine', 1499.00, 15, '14" WQXGA · 16GB RAM · 1TB SSD', 'A carbon-fiber business laptop rated for military-grade durability testing.'),
('AeroBook Gamer G7', 'laptop', 'AeroLine', 1799.00, 10, '17.3" 165Hz · RTX-class GPU · 32GB RAM', 'A high refresh-rate gaming laptop with desktop-class thermals and RGB keyboard.'),
('Nova X12 5G', 'mobile', 'NovaTech', 899.00, 40, '6.7" 120Hz OLED · 256GB · Triple camera', 'The flagship of the line: a 108MP main sensor, titanium frame, and two-day battery life.'),
('Nova X12 Mini', 'mobile', 'NovaTech', 649.00, 35, '5.8" 120Hz OLED · 128GB · Dual camera', 'All the flagship silicon in a compact frame built for one-handed use.'),
('Nova Lite 8', 'mobile', 'NovaTech', 329.00, 50, '6.5" 90Hz LCD · 128GB · 50MP camera', 'Everything a first smartphone needs — reliable, fast enough, and easy on the wallet.'),
('Nova Fold Z', 'mobile', 'NovaTech', 1599.00, 8, '7.6" Foldable OLED · 512GB', 'A book-style foldable that opens into a tablet-sized canvas for split-screen multitasking.'),
('AeroPhone S3', 'mobile', 'AeroLine', 749.00, 28, '6.4" AMOLED · 256GB · Dual camera', 'A balanced mid-flagship with a clean software experience and 3-day standby.'),
('AeroPhone Edge', 'mobile', 'AeroLine', 999.00, 20, '6.8" 144Hz AMOLED · 256GB · Triple camera', 'A curved-edge flagship tuned for mobile gaming with a vapor-chamber cooling system.');

-- Note: no admin account is seeded here on purpose — run
-- install/create_admin.php once after setup to create the
-- first administrator using PHP's own secure password hashing.
