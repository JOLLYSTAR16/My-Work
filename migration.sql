USE cafe_tracker;

ALTER TABLE users
  ADD COLUMN role ENUM('customer','owner') NOT NULL DEFAULT 'customer';

ALTER TABLE cafes
  ADD COLUMN description TEXT NULL,
  ADD COLUMN opening_hours VARCHAR(120) NULL,
  ADD COLUMN contact_phone VARCHAR(50) NULL,
  ADD COLUMN contact_email VARCHAR(190) NULL,
  ADD COLUMN website VARCHAR(255) NULL,
  ADD COLUMN latitude DECIMAL(10,7) NULL,
  ADD COLUMN longitude DECIMAL(10,7) NULL,
  ADD COLUMN wifi_available TINYINT(1) NOT NULL DEFAULT 0,
  ADD COLUMN sockets_available TINYINT(1) NOT NULL DEFAULT 0,
  ADD COLUMN verified TINYINT(1) NOT NULL DEFAULT 0,
  ADD COLUMN best_time_note VARCHAR(120) NULL,
  ADD COLUMN owner_user_id INT NULL,
  ADD COLUMN added_by_user_id INT NULL;

CREATE TABLE IF NOT EXISTS reviews (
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
