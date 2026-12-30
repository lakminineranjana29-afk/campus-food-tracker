CREATE DATABASE IF NOT EXISTS campus_food CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE campus_food;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL,
  email VARCHAR(120) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('student','staff','vendor','admin') NOT NULL DEFAULT 'student',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE listings (
  id INT AUTO_INCREMENT PRIMARY KEY,
  vendor_id INT NOT NULL,
  title VARCHAR(120) NOT NULL,
  description VARCHAR(300) NOT NULL DEFAULT '',
  ingredients VARCHAR(300) NOT NULL,
  allergens VARCHAR(120) NOT NULL DEFAULT '',
  safety_confirmed TINYINT(1) NOT NULL DEFAULT 0,
  location VARCHAR(120) NOT NULL,
  portions_total SMALLINT UNSIGNED NOT NULL,
  portions_left SMALLINT UNSIGNED NOT NULL,
  prepared_at DATETIME NOT NULL,
  consume_by DATETIME NOT NULL,
  pickup_start DATETIME NOT NULL,
  pickup_end DATETIME NOT NULL,
  status ENUM('active','claimed','expired') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_board (status, pickup_end),
  FOREIGN KEY (vendor_id) REFERENCES users(id)
);

CREATE TABLE reservations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  listing_id INT NOT NULL,
  user_id INT NOT NULL,
  code CHAR(6) NOT NULL,
  quantity SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  status ENUM('reserved','collected','cancelled','no_show') NOT NULL DEFAULT 'reserved',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  collected_at DATETIME NULL,
  INDEX idx_listing (listing_id, status),
  INDEX idx_user (user_id),
  INDEX idx_code (code, status),
  FOREIGN KEY (listing_id) REFERENCES listings(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Demo accounts (password for all three: Demo@1234)
INSERT INTO users (name, email, password_hash, role) VALUES
 ('Campus Admin', 'admin@campus.lk',   '$2y$10$MeZu5vENhw7Bu8/8xHOws./OGEPiiOV50Hti5KqCrkwzsH2.OR/TW', 'admin'),
 ('Main Canteen', 'canteen@campus.lk', '$2y$10$MeZu5vENhw7Bu8/8xHOws./OGEPiiOV50Hti5KqCrkwzsH2.OR/TW', 'vendor'),
 ('Demo Student', 'student@campus.lk', '$2y$10$MeZu5vENhw7Bu8/8xHOws./OGEPiiOV50Hti5KqCrkwzsH2.OR/TW', 'student');

INSERT INTO listings (vendor_id,title,description,ingredients,allergens,safety_confirmed,location,portions_total,portions_left,prepared_at,consume_by,pickup_start,pickup_end) VALUES
 (2,'Rice & Curry Packs','Chicken curry, dhal and vegetables.','Rice, chicken, dhal, coconut milk, spices','Milk',1,'Business Canteen - Back Door',12,12,NOW()-INTERVAL 1 HOUR,NOW()+INTERVAL 3 HOUR,NOW(),NOW()+INTERVAL 2 HOUR),
 (2,'Egg Sandwiches','Freshly made, individually wrapped.','Bread, egg, mayonnaise, lettuce','Eggs,Gluten',1,'Applied Canteen - Second Door',8,8,NOW()-INTERVAL 2 HOUR,NOW()+INTERVAL 90 MINUTE,NOW(),NOW()+INTERVAL 60 MINUTE),
 (2,'Vegetable Fried Rice','Leftover from the seminar lunch.','Rice, carrot, leeks, cabbage, soy sauce','Soy',1,'Business Canteen - Back Door',20,20,NOW()-INTERVAL 30 MINUTE,NOW()+INTERVAL 3 HOUR,NOW(),NOW()+INTERVAL 2 HOUR);

