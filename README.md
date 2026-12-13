# CityCare Hospital - Hospital Care Management System

Hospital Care Management System built with HTML, CSS, JavaScript, PHP and MySQL.

## Run locally with XAMPP

1. Install XAMPP and open its Control Panel.
2. Start **Apache** and **MySQL**.
3. Copy the project folder into `C:\xampp\htdocs\hospital-care-management-system`.
4. Open `http://localhost/phpmyadmin`.
5. Choose **Import**, select this project's `hospital.sql`, and click **Import**.
6. Open `http://localhost/hospital-care-management-system/`.

Use the localhost URL above. Do not double-click `index.html`; PHP only runs through Apache.

**If you imported the previous draft database already:** delete the old `citycare_hospital` database in phpMyAdmin, then import this updated SQL file into a fresh database. Back up any data you need before deleting it.

## Demo login

- Email: `patient@citycare.com`
- Password: `patient123`

The demo user's password is stored as a PHP-compatible password hash in MySQL.

## Database-backed features

- PHP session-based patient login and logout
- Patient-specific appointment list
- Appointment booking and cancellation
- MySQL prevents duplicate doctor/time bookings
- Contact messages stored in MySQL
- Feedback stored in MySQL
- Prepared SQL statements and server-side validation

## Project structure

```
api/api.php       PHP API endpoints
api/config.php    PDO MySQL connection
css/style.css
js/script.js      Front-end and API integration
hospital.sql      MySQL schema and sample data
index.html        Login page
home.html
about.html
doctors.html
departments.html
appointment.html
contact.html
```

## Database settings

Default XAMPP credentials are configured in `api/config.php` (MySQL user `root`, blank password). If your MySQL root account has a password, update the password argument in that file.

## Hosting note

GitHub Pages cannot run PHP or connect directly to MySQL. The public GitHub Pages site remains static; use XAMPP locally for the database version, or deploy the PHP project to PHP-compatible hosting with a MySQL database.

This is a college demonstration project, not a production hospital system. Do not enter real patient health information without appropriate security, privacy controls, backups and compliance review.
