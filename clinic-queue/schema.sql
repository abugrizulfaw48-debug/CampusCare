CREATE TABLE IF NOT EXISTS patients (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_id VARCHAR(30) NOT NULL UNIQUE,
  name VARCHAR(100) NOT NULL,
  phone VARCHAR(20) NOT NULL,
  no_show_count INT NOT NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS staff (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS slots (
  id INT AUTO_INCREMENT PRIMARY KEY,
  slot_date DATE NOT NULL,
  start_time TIME NOT NULL,
  capacity INT NOT NULL DEFAULT 4,
  UNIQUE (slot_date, start_time)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS appointments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  ref VARCHAR(16) NOT NULL UNIQUE,
  patient_id INT NOT NULL,
  slot_id INT NULL,
  reason VARCHAR(20) NOT NULL,
  status ENUM('booked','waiting','in_progress','done','cancelled','no_show') NOT NULL DEFAULT 'booked',
  is_priority TINYINT NOT NULL DEFAULT 0,
  checked_in_at DATETIME(6) NULL,
  created_at DATETIME NOT NULL,
  FOREIGN KEY (patient_id) REFERENCES patients(id),
  FOREIGN KEY (slot_id) REFERENCES slots(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS notifications (
  id INT AUTO_INCREMENT PRIMARY KEY,
  appointment_id INT NOT NULL,
  type VARCHAR(20) NOT NULL,
  sent_at DATETIME NOT NULL,
  delivery_status VARCHAR(20) NOT NULL,
  FOREIGN KEY (appointment_id) REFERENCES appointments(id)
) ENGINE=InnoDB;
