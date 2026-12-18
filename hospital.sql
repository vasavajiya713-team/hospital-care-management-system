-- CityCare Hospital database. Import in phpMyAdmin after selecting your database.
CREATE TABLE users (user_id INT AUTO_INCREMENT PRIMARY KEY, email VARCHAR(150) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL, name VARCHAR(120), role ENUM('patient','doctor','admin') NOT NULL DEFAULT 'patient');
CREATE TABLE doctors (doctor_id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NULL, doctor_name VARCHAR(120) NOT NULL UNIQUE,
  department VARCHAR(100) NOT NULL, qualification VARCHAR(150), experience_years INT DEFAULT 0,
  days VARCHAR(20) NOT NULL, start_time TIME NOT NULL, end_time TIME NOT NULL,
  FOREIGN KEY (user_id) REFERENCES users(user_id));
CREATE TABLE appointments (appointment_id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, doctor_id INT NOT NULL,
  patient_name VARCHAR(120) NOT NULL, age INT, gender VARCHAR(20), phone VARCHAR(20),
  appointment_date DATE NOT NULL, appointment_time VARCHAR(10) NOT NULL, reason TEXT,
  status VARCHAR(20) NOT NULL DEFAULT 'Confirmed',
  active TINYINT AS (IF(status='Cancelled', NULL, 1)) STORED,
  UNIQUE (doctor_id, appointment_date, appointment_time, active),
  FOREIGN KEY (user_id) REFERENCES users(user_id), FOREIGN KEY (doctor_id) REFERENCES doctors(doctor_id));
CREATE TABLE messages (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(120), email VARCHAR(150), subject VARCHAR(200), message TEXT, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP);
CREATE TABLE feedback (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(120), rating INT, review TEXT, suggestion TEXT, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP);
INSERT INTO doctors (doctor_name,department,qualification,experience_years,days,start_time,end_time) VALUES
('Dr. Aarav Mehta','Cardiology','MBBS, MD',12,'1,2,3,4,5','10:00','14:00'),
('Dr. Meera Kapoor','Neurology','MBBS, DM',10,'1,2,3,4,5,6','11:00','15:00'),
('Dr. Rohan Shah','Orthopedics','MBBS, MS',14,'2,3,4,5,6','09:00','13:00'),
('Dr. Ishita Rao','Pediatrics','MBBS, DCH',9,'1,2,3,4,5','16:00','19:00'),
('Dr. Nisha Patel','Dermatology','MBBS, MD',8,'1,2,3,4,5,6','10:00','13:00'),
('Dr. Kabir Joshi','General Medicine','MBBS, MD',11,'1,2,3,4,5,6','08:30','12:30');
