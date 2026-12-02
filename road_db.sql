

CREATE DATABASE IF NOT EXISTS road_damage_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE road_damage_db;

DROP TABLE IF EXISTS status_updates;
DROP TABLE IF EXISTS reports;
DROP TABLE IF EXISTS damage_types;
DROP TABLE IF EXISTS areas;
DROP TABLE IF EXISTS users;


CREATE TABLE users (
  user_id       INT AUTO_INCREMENT PRIMARY KEY,
  full_name     VARCHAR(100) NOT NULL,
  email         VARCHAR(150) NOT NULL UNIQUE,
  phone         VARCHAR(20),
  password_hash VARCHAR(255) NOT NULL,
  role          ENUM('citizen','admin') NOT NULL DEFAULT 'citizen',
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;


CREATE TABLE areas (
  area_id   INT AUTO_INCREMENT PRIMARY KEY,
  area_name VARCHAR(100) NOT NULL UNIQUE,
  city      VARCHAR(100) NOT NULL
) ENGINE=InnoDB;


CREATE TABLE damage_types (
  type_id   INT AUTO_INCREMENT PRIMARY KEY,
  type_name VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB;


CREATE TABLE reports (
  report_id   INT AUTO_INCREMENT PRIMARY KEY,
  user_id     INT NOT NULL,
  area_id     INT NOT NULL,
  type_id     INT NOT NULL,
  road_name   VARCHAR(150) NOT NULL,
  landmark    VARCHAR(150),
  description TEXT NOT NULL,
  severity    ENUM('Low','Medium','High') NOT NULL,
  photo_path  VARCHAR(255),
  status      ENUM('Reported','Verified','In Progress','Resolved','Rejected') NOT NULL DEFAULT 'Reported',
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_reports_user FOREIGN KEY (user_id) REFERENCES users (user_id),
  CONSTRAINT fk_reports_area FOREIGN KEY (area_id) REFERENCES areas (area_id),
  CONSTRAINT fk_reports_type FOREIGN KEY (type_id) REFERENCES damage_types (type_id)
) ENGINE=InnoDB;


CREATE TABLE status_updates (
  update_id  INT AUTO_INCREMENT PRIMARY KEY,
  report_id  INT NOT NULL,
  changed_by INT NOT NULL,
  old_status ENUM('Reported','Verified','In Progress','Resolved','Rejected') NOT NULL,
  new_status ENUM('Reported','Verified','In Progress','Resolved','Rejected') NOT NULL,
  remark     VARCHAR(255),
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_updates_report FOREIGN KEY (report_id) REFERENCES reports (report_id) ON DELETE CASCADE,
  CONSTRAINT fk_updates_admin  FOREIGN KEY (changed_by) REFERENCES users (user_id)
) ENGINE=InnoDB;

INSERT INTO users (full_name, email, phone, password_hash, role) VALUES
('System Admin', 'admin@example.com', '01700000000', '$2y$10$ZQzM4rUveT10ZsgGlf8wIulDZdzyBymkrbIbfAv3gmGhWp5oh1XF2', 'admin'),
('Rahim Uddin',  'rahim@example.com', '01800000000', '$2y$10$bsu46XJki/qrHxDssOgYZ.zCzam9PB.bWLclMB.uQCjxNeYpHR8ZK', 'citizen');

INSERT INTO areas (area_name, city) VALUES
('Mirpur', 'Dhaka'),
('Dhanmondi', 'Dhaka'),
('Uttara', 'Dhaka'),
('Gulshan', 'Dhaka'),
('Mohammadpur', 'Dhaka'),
('Motijheel', 'Dhaka');

INSERT INTO damage_types (type_name) VALUES
('Pothole'),
('Road Crack'),
('Broken Road Edge'),
('Waterlogging'),
('Damaged Manhole Cover'),
('Other');

INSERT INTO reports (user_id, area_id, type_id, road_name, landmark, description, severity, status) VALUES
(2, 1, 1, 'Mirpur Road', 'Near the bus stand', 'Deep pothole in the left lane. Motorbikes swerve to avoid it.', 'High', 'In Progress'),
(2, 2, 2, 'Road 27', 'Beside the school gate', 'Long crack across the road, getting wider after rain.', 'Medium', 'Reported'),
(2, 3, 5, 'Sector 7 Road', NULL, 'Manhole cover is broken and partly open.', 'High', 'Resolved');

INSERT INTO status_updates (report_id, changed_by, old_status, new_status, remark) VALUES
(1, 1, 'Reported', 'Verified', 'Site checked by the inspection team.'),
(1, 1, 'Verified', 'In Progress', 'Repair crew assigned.'),
(3, 1, 'Reported', 'In Progress', 'Replacement cover ordered.'),
(3, 1, 'In Progress', 'Resolved', 'New manhole cover installed.');
