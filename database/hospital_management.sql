-- Import with phpMyAdmin. Existing tables are never dropped.
CREATE DATABASE IF NOT EXISTS hospital_management CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE hospital_management;
CREATE TABLE users (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(100) NOT NULL, email VARCHAR(190) NOT NULL UNIQUE,
 password VARCHAR(255) NOT NULL, role ENUM('admin','doctor','patient') NOT NULL,
 active TINYINT(1) NOT NULL DEFAULT 1, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE patients (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id INT UNSIGNED NOT NULL UNIQUE,
 phone VARCHAR(30) NOT NULL, gender ENUM('Female','Male','Other') NOT NULL,
 date_of_birth DATE NOT NULL, address VARCHAR(500) NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;
CREATE TABLE departments (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL UNIQUE,
 description TEXT NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE doctors (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id INT UNSIGNED NOT NULL UNIQUE,
 department_id INT UNSIGNED NOT NULL, specialization VARCHAR(150) NOT NULL,
 qualification VARCHAR(150) NOT NULL, biography TEXT NOT NULL,
 consultation_fee DECIMAL(10,2) NOT NULL DEFAULT 0 CHECK (consultation_fee >= 0),
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (user_id) REFERENCES users(id), FOREIGN KEY (department_id) REFERENCES departments(id)
) ENGINE=InnoDB;
CREATE TABLE doctor_schedules (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, doctor_id INT UNSIGNED NOT NULL,
 weekday TINYINT UNSIGNED NOT NULL CHECK (weekday BETWEEN 1 AND 7),
 start_time TIME NOT NULL, end_time TIME NOT NULL,
 slot_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 30 CHECK (slot_minutes BETWEEN 10 AND 120),
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY doctor_day (doctor_id,weekday),
 FOREIGN KEY (doctor_id) REFERENCES doctors(id), CHECK (end_time > start_time)
) ENGINE=InnoDB;
CREATE TABLE appointments (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 patient_id INT UNSIGNED NOT NULL, doctor_id INT UNSIGNED NOT NULL,
 appointment_date DATE NOT NULL, appointment_time TIME NOT NULL,
 reason VARCHAR(1000) NOT NULL,
 status ENUM('Pending','Approved','Rejected','Completed','Cancelled') NOT NULL DEFAULT 'Pending',
 diagnosis TEXT NULL, treatment TEXT NULL,
 -- Cancelled/rejected slots can be rebooked. NULL values do not conflict in a unique index.
 occupied TINYINT GENERATED ALWAYS AS (CASE WHEN status IN ('Pending','Approved','Completed') THEN 1 ELSE NULL END) STORED,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY doctor_slot (doctor_id,appointment_date,appointment_time,occupied),
 UNIQUE KEY patient_slot (patient_id,appointment_date,appointment_time,occupied),
 FOREIGN KEY (patient_id) REFERENCES patients(id), FOREIGN KEY (doctor_id) REFERENCES doctors(id)
) ENGINE=InnoDB;
CREATE TABLE medical_reports (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, appointment_id INT UNSIGNED NOT NULL,
 title VARCHAR(150) NOT NULL, filename VARCHAR(100) NOT NULL UNIQUE,
 original_name VARCHAR(255) NOT NULL, file_size INT UNSIGNED NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (appointment_id) REFERENCES appointments(id)
) ENGINE=InnoDB;
CREATE TABLE contact_messages (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL,
 email VARCHAR(190) NOT NULL, message TEXT NOT NULL,
 is_read TINYINT(1) NOT NULL DEFAULT 0, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE settings (
 id TINYINT PRIMARY KEY DEFAULT 1, hospital_name VARCHAR(100) NOT NULL,
 email VARCHAR(190) NOT NULL, phone VARCHAR(30) NOT NULL,
 address VARCHAR(500) NOT NULL, introduction TEXT NOT NULL,
 facebook_url VARCHAR(255) NOT NULL DEFAULT '', instagram_url VARCHAR(255) NOT NULL DEFAULT ''
) ENGINE=InnoDB;
INSERT INTO departments (name,description) VALUES
 ('Cardiology','Personalized heart care, from preventive consultations to ongoing cardiac support.'),
 ('Neurology','Specialist consultations for conditions of the brain, spine and nervous system.'),
 ('Orthopedics','Support for stronger movement, healthy joints and recovery from injury.'),
 ('Pediatrics','Thoughtful care for children, from early checkups through adolescence.'),
 ('General Medicine','Your first point of care for everyday health and long-term wellbeing.'),
 ('Dermatology','Individualized consultations for skin, hair and nail health.');
INSERT INTO settings (id,hospital_name,email,phone,address,introduction) VALUES
 (1,'Crescent Hospital','care@crescent.example','+92 21 5550 1200','University Road, Karachi, Pakistan','Care begins with listening. Our teaching hospital brings specialist consultations, clear communication and coordinated care together in one place.');
-- No default passwords. Run scripts/create_admin.php and optional scripts/seed_demo.php.
