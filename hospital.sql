-- CityCare Hospital - MySQL database
-- Import in phpMyAdmin. This creates the database and all required tables.
CREATE DATABASE IF NOT EXISTS citycare_hospital CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE citycare_hospital;

CREATE TABLE IF NOT EXISTS users (
 user_id INT AUTO_INCREMENT PRIMARY KEY,
 email VARCHAR(150) NOT NULL UNIQUE,
 password VARCHAR(255) NOT NULL,
 role ENUM('patient','admin') NOT NULL DEFAULT 'patient',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS departments (
 department_id INT AUTO_INCREMENT PRIMARY KEY,
 department_name VARCHAR(100) NOT NULL UNIQUE,
 description TEXT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS doctors (
 doctor_id INT AUTO_INCREMENT PRIMARY KEY,
 doctor_name VARCHAR(120) NOT NULL,
 department_id INT NOT NULL,
 qualification VARCHAR(150),
 experience_years INT,
 consultation_timings VARCHAR(100),
 availability_status VARCHAR(30) DEFAULT 'Available',
 FOREIGN KEY (department_id) REFERENCES departments(department_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS patients (
 patient_id INT AUTO_INCREMENT PRIMARY KEY,
 user_id INT NOT NULL,
 patient_name VARCHAR(120) NOT NULL,
 age INT,
 gender VARCHAR(20),
 phone VARCHAR(20),
 email VARCHAR(150),
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS appointments (
 appointment_id INT AUTO_INCREMENT PRIMARY KEY,
 patient_id INT NOT NULL,
 doctor_id INT NOT NULL,
 department_id INT NOT NULL,
 appointment_date DATE NOT NULL,
 appointment_time VARCHAR(30) NOT NULL,
 reason TEXT,
 booking_status VARCHAR(30) DEFAULT 'Confirmed',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY unique_doctor_slot (doctor_id, appointment_date, appointment_time),
 FOREIGN KEY (patient_id) REFERENCES patients(patient_id) ON DELETE CASCADE,
 FOREIGN KEY (doctor_id) REFERENCES doctors(doctor_id),
 FOREIGN KEY (department_id) REFERENCES departments(department_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS contact_messages (
 message_id INT AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(120) NOT NULL,
 email VARCHAR(150) NOT NULL,
 subject VARCHAR(200) NOT NULL,
 message TEXT NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS feedback (
 feedback_id INT AUTO_INCREMENT PRIMARY KEY,
 patient_name VARCHAR(120),
 rating TINYINT NOT NULL,
 review TEXT,
 suggestion TEXT,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT IGNORE INTO departments (department_name,description) VALUES
('Cardiology','Heart and circulation care'),('Neurology','Brain and nervous system care'),
('Orthopedics','Bones, joints and movement'),('Pediatrics','Healthcare for children'),
('Dermatology','Skin, hair and nail care'),('General Medicine','Primary and routine medical care');

INSERT INTO doctors (doctor_name,department_id,qualification,experience_years,consultation_timings)
SELECT 'Dr. Aarav Mehta',1,'MBBS, MD',12,'Mon-Fri 10:00 AM-2:00 PM' WHERE NOT EXISTS (SELECT 1 FROM doctors WHERE doctor_name='Dr. Aarav Mehta');
INSERT INTO doctors (doctor_name,department_id,qualification,experience_years,consultation_timings)
SELECT 'Dr. Meera Kapoor',2,'MBBS, DM',10,'Mon-Sat 11:00 AM-3:00 PM' WHERE NOT EXISTS (SELECT 1 FROM doctors WHERE doctor_name='Dr. Meera Kapoor');
INSERT INTO doctors (doctor_name,department_id,qualification,experience_years,consultation_timings)
SELECT 'Dr. Rohan Shah',3,'MBBS, MS',14,'Tue-Sat 9:00 AM-1:00 PM' WHERE NOT EXISTS (SELECT 1 FROM doctors WHERE doctor_name='Dr. Rohan Shah');
INSERT INTO doctors (doctor_name,department_id,qualification,experience_years,consultation_timings)
SELECT 'Dr. Ishita Rao',4,'MBBS, DCH',9,'Mon-Fri 4:00 PM-7:00 PM' WHERE NOT EXISTS (SELECT 1 FROM doctors WHERE doctor_name='Dr. Ishita Rao');
INSERT INTO doctors (doctor_name,department_id,qualification,experience_years,consultation_timings)
SELECT 'Dr. Nisha Patel',5,'MBBS, MD',8,'Mon-Sat 10:00 AM-1:00 PM' WHERE NOT EXISTS (SELECT 1 FROM doctors WHERE doctor_name='Dr. Nisha Patel');
INSERT INTO doctors (doctor_name,department_id,qualification,experience_years,consultation_timings)
SELECT 'Dr. Kabir Joshi',6,'MBBS, MD',11,'Mon-Sat 8:30 AM-12:30 PM' WHERE NOT EXISTS (SELECT 1 FROM doctors WHERE doctor_name='Dr. Kabir Joshi');

-- The PHP API inserts the demo user with password_hash() on first connection.

INSERT IGNORE INTO users (email,password,role) VALUES ('patient@citycare.com','$2y$12$Coz9ijfq0uf10Dbx.koL0.aigsu.IHPa5YjxKeIDBRV6527xon4VS','patient');
