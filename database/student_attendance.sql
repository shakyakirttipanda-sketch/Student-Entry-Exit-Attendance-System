CREATE DATABASE IF NOT EXISTS student_attendance
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE student_attendance;

CREATE TABLE IF NOT EXISTS admins (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(60) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS students (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  student_id VARCHAR(40) NOT NULL UNIQUE,
  full_name VARCHAR(120) NOT NULL,
  department VARCHAR(80) NOT NULL,
  class_name VARCHAR(80) DEFAULT NULL,
  email VARCHAR(120) DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_student_name (full_name)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS attendance (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  student_id VARCHAR(40) NOT NULL,
  status ENUM('ENTRY','EXIT') NOT NULL,
  scanned_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  scanned_by INT UNSIGNED DEFAULT NULL,
  CONSTRAINT fk_attendance_student
    FOREIGN KEY (student_id) REFERENCES students(student_id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_attendance_admin
    FOREIGN KEY (scanned_by) REFERENCES admins(id)
    ON UPDATE CASCADE ON DELETE SET NULL,
  INDEX idx_attendance_time (scanned_at),
  INDEX idx_attendance_student_time (student_id, scanned_at)
) ENGINE=InnoDB;

-- Optional sample students. Remove these INSERT statements if you do not need demo data.
INSERT IGNORE INTO students (student_id, full_name, department, class_name, email) VALUES
('STU001', 'Rahul Kumar', 'CSE', 'BCA 1st Year', 'rahul@example.com'),
('STU002', 'Amit Das', 'CSE', 'BCA 1st Year', 'amit@example.com'),
('STU003', 'Neha Singh', 'IT', 'BCA 2nd Year', 'neha@example.com');
