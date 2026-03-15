DROP DATABASE IF EXISTS cafe_tracker;
CREATE DATABASE cafe_tracker CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE cafe_tracker;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  locality VARCHAR(120) NOT NULL,
  role ENUM('customer','owner','admin') NOT NULL DEFAULT 'customer',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE cafes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(160) NOT NULL,
  locality VARCHAR(120) NOT NULL,
  address VARCHAR(255) NOT NULL DEFAULT '',
  tags VARCHAR(255) DEFAULT '',

  description TEXT NULL,
  opening_hours VARCHAR(120) NULL,
  contact_phone VARCHAR(50) NULL,
  contact_email VARCHAR(190) NULL,
  website VARCHAR(255) NULL,
  latitude DECIMAL(10,7) NULL,
  longitude DECIMAL(10,7) NULL,

  status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  verified TINYINT(1) NOT NULL DEFAULT 0,

  owner_user_id INT NULL,
  added_by_user_id INT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

  UNIQUE KEY uniq_cafe (name, locality, address),
  FOREIGN KEY (owner_user_id) REFERENCES users(id) ON DELETE SET NULL,
  FOREIGN KEY (added_by_user_id) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE menu_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  cafe_id INT NOT NULL,
  item_name VARCHAR(160) NOT NULL,
  price INT NOT NULL,
  category VARCHAR(120) DEFAULT 'Other',
  FOREIGN KEY (cafe_id) REFERENCES cafes(id) ON DELETE CASCADE
);

CREATE TABLE cafe_photos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  cafe_id INT NOT NULL,
  photo_url TEXT NOT NULL,
  caption VARCHAR(160) DEFAULT '',
  status ENUM('pending','approved') NOT NULL DEFAULT 'pending',
  uploaded_by_user_id INT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (cafe_id) REFERENCES cafes(id) ON DELETE CASCADE,
  FOREIGN KEY (uploaded_by_user_id) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE reviews (
  id INT AUTO_INCREMENT PRIMARY KEY,
  cafe_id INT NOT NULL,
  user_id INT NOT NULL,
  rating INT NOT NULL,
  comment TEXT NOT NULL,
  coffee_quality INT DEFAULT 0,
  ambiance INT DEFAULT 0,
  service INT DEFAULT 0,
  value INT DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_user_review (cafe_id, user_id),
  FOREIGN KEY (cafe_id) REFERENCES cafes(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
