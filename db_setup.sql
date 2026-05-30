-- Healthcare Appointment & Health Record Management System Database Setup Schema
-- Academic Final Year Level Project SQL Schema

CREATE DATABASE IF NOT EXISTS `healthcare_db` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `healthcare_db`;

-- 1. Table: users
CREATE TABLE IF NOT EXISTS `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `full_name` VARCHAR(255) NOT NULL,
    `email` VARCHAR(255) UNIQUE NOT NULL,
    `password_hash` VARCHAR(255) NOT NULL,
    `role` ENUM('patient', 'doctor', 'admin') NOT NULL,
    `phone` VARCHAR(20) DEFAULT NULL,
    `profile_photo` VARCHAR(255) DEFAULT NULL,
    `is_active` TINYINT(1) DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2. Table: doctor_profiles
CREATE TABLE IF NOT EXISTS `doctor_profiles` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNIQUE NOT NULL,
    `specialization` VARCHAR(255) NOT NULL,
    `license_number` VARCHAR(100) NOT NULL,
    `bio` TEXT DEFAULT NULL,
    `years_experience` INT DEFAULT 0,
    `consultation_fee` DECIMAL(10, 2) DEFAULT 0.00,
    `available_days` VARCHAR(255) DEFAULT NULL,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 3. Table: appointments
CREATE TABLE IF NOT EXISTS `appointments` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `patient_id` INT NOT NULL,
    `doctor_id` INT NOT NULL,
    `appointment_date` DATE NOT NULL,
    `appointment_time` TIME NOT NULL,
    `status` ENUM('pending', 'confirmed', 'rejected', 'cancelled', 'completed') DEFAULT 'pending',
    `reason` TEXT DEFAULT NULL,
    `notes` TEXT DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`patient_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`doctor_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 4. Table: medical_records
CREATE TABLE IF NOT EXISTS `medical_records` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `patient_id` INT NOT NULL,
    `doctor_id` INT DEFAULT NULL,
    `appointment_id` INT DEFAULT NULL,
    `diagnosis` TEXT NOT NULL,
    `prescription` TEXT NOT NULL,
    `notes` TEXT DEFAULT NULL,
    `file_path` VARCHAR(255) DEFAULT NULL,
    `file_type` VARCHAR(50) DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`patient_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`doctor_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`appointment_id`) REFERENCES `appointments`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 5. Table: notifications
CREATE TABLE IF NOT EXISTS `notifications` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `message` TEXT NOT NULL,
    `is_read` TINYINT(1) DEFAULT 0,
    `type` VARCHAR(50) NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 6. Table: availability
CREATE TABLE IF NOT EXISTS `availability` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `doctor_id` INT NOT NULL,
    `day_of_week` ENUM('Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday') NOT NULL,
    `start_time` TIME NOT NULL,
    `end_time` TIME NOT NULL,
    `is_available` TINYINT(1) DEFAULT 1,
    FOREIGN KEY (`doctor_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    UNIQUE KEY `doctor_day` (`doctor_id`, `day_of_week`)
) ENGINE=InnoDB;


-- ==========================================
-- SEED DATA
-- ==========================================

-- Seed Users (Passwords hashed using PHP password_hash)
-- Passwords:
-- patient1: patient1@health.com -> patient123
-- patient2: patient2@health.com -> patient123
-- doctor1: doctor1@health.com -> doctor123
-- doctor2: doctor2@health.com -> doctor123
-- doctor3: doctor3@health.com -> doctor123
-- admin: admin@health.com -> admin123

INSERT INTO `users` (`id`, `full_name`, `email`, `password_hash`, `role`, `phone`, `profile_photo`, `created_at`) VALUES
(1, 'John Doe', 'patient1@health.com', '$2y$10$CJQUdGEaBRMGj51L/peI3.W/p8m.BY8mAjOHEFNaL6wmbSPtfUakS', 'patient', '+1234567890', NULL, NOW()),
(2, 'Jane Smith', 'patient2@health.com', '$2y$10$CJQUdGEaBRMGj51L/peI3.W/p8m.BY8mAjOHEFNaL6wmbSPtfUakS', 'patient', '+1987654321', NULL, NOW()),
(3, 'Dr. Alice Gregory', 'doctor1@health.com', '$2y$10$.evB7LLfXOtrTNvQ/k7ylOSTCB/6ERWdMaN2daqmVg/CffTV9yKKq', 'doctor', '+1555010022', NULL, NOW()),
(4, 'Dr. Bob Williams', 'doctor2@health.com', '$2y$10$.evB7LLfXOtrTNvQ/k7ylOSTCB/6ERWdMaN2daqmVg/CffTV9yKKq', 'doctor', '+1555010033', NULL, NOW()),
(5, 'Dr. Charlie Brown', 'doctor3@health.com', '$2y$10$.evB7LLfXOtrTNvQ/k7ylOSTCB/6ERWdMaN2daqmVg/CffTV9yKKq', 'doctor', '+1555010044', NULL, NOW()),
(6, 'System Administrator', 'admin@health.com', '$2y$10$ZoPd470pg3O5nCahohKQvePSCChOFeFUQqPrJKbwd.jWBUEo7S2Hi', 'admin', '+1555999999', NULL, NOW());

-- Seed Doctor Profiles
INSERT INTO `doctor_profiles` (`id`, `user_id`, `specialization`, `license_number`, `bio`, `years_experience`, `consultation_fee`, `available_days`) VALUES
(1, 3, 'Cardiology', 'LIC-CARD-78932', 'Experienced cardiologist specializing in heart failure, cardiovascular wellness, and imaging.', 12, 150.00, 'Monday,Wednesday,Friday'),
(2, 4, 'Pediatrics', 'LIC-PEDI-10492', 'Dedicated pediatrician focused on children health, immunization programs, and developmental growth.', 8, 100.00, 'Tuesday,Thursday'),
(3, 5, 'General Medicine', 'LIC-GENM-88301', 'Family medicine practitioner providing comprehensive diagnosis, primary health care, and preventative medicine.', 15, 80.00, 'Monday,Tuesday,Wednesday,Thursday,Friday');

-- Seed Availability for Doctors
INSERT INTO `availability` (`doctor_id`, `day_of_week`, `start_time`, `end_time`, `is_available`) VALUES
-- Dr. Alice Gregory (user_id = 3)
(3, 'Monday', '09:00:00', '17:00:00', 1),
(3, 'Wednesday', '09:00:00', '17:00:00', 1),
(3, 'Friday', '09:00:00', '16:00:00', 1),
-- Dr. Bob Williams (user_id = 4)
(4, 'Tuesday', '10:00:00', '16:00:00', 1),
(4, 'Thursday', '10:00:00', '16:00:00', 1),
-- Dr. Charlie Brown (user_id = 5)
(5, 'Monday', '08:00:00', '12:00:00', 1),
(5, 'Tuesday', '08:00:00', '12:00:00', 1),
(5, 'Wednesday', '08:00:00', '12:00:00', 1),
(5, 'Thursday', '08:00:00', '12:00:00', 1),
(5, 'Friday', '08:00:00', '12:00:00', 1);

-- Seed Appointments (5 appointments, various statuses)
-- Statuses: 'pending','confirmed','rejected','cancelled','completed'
INSERT INTO `appointments` (`id`, `patient_id`, `doctor_id`, `appointment_date`, `appointment_time`, `status`, `reason`, `notes`, `created_at`) VALUES
-- Appointment 1: Confirmed (Future Date: June 1, 2026)
(1, 1, 3, '2026-06-01', '10:00:00', 'confirmed', 'Routine cardiac checkup and post-medication follow up.', 'Patient to bring latest blood test results.', DATE_SUB(NOW(), INTERVAL 2 DAY)),
-- Appointment 2: Pending (Future Date: June 2, 2026)
(2, 1, 4, '2026-06-02', '11:30:00', 'pending', 'Annual pediatric physical examination for child.', NULL, DATE_SUB(NOW(), INTERVAL 1 DAY)),
-- Appointment 3: Completed (Past Date: May 20, 2026)
(3, 2, 3, '2026-05-20', '09:00:00', 'completed', 'Chest discomfort during light exercise.', 'Prescribed mild beta-blocker and advised stress test.', DATE_SUB(NOW(), INTERVAL 6 DAY)),
-- Appointment 4: Rejected (Past Date: May 18, 2026)
(4, 2, 5, '2026-05-18', '14:00:00', 'rejected', 'Flu symptoms and persistent headache.', 'Schedule conflict; doctor unavailable at this slot.', DATE_SUB(NOW(), INTERVAL 8 DAY)),
-- Appointment 5: Cancelled (Future Date: June 3, 2026)
(5, 1, 5, '2026-06-03', '09:30:00', 'cancelled', 'General body weakness and fatigue.', 'Cancelled by patient due to work schedule.', DATE_SUB(NOW(), INTERVAL 12 HOUR));

-- Seed Medical Records
-- For completed Appointment 3: Patient 2 (Jane Smith) and Doctor 1 (Dr. Alice Gregory)
INSERT INTO `medical_records` (`id`, `patient_id`, `doctor_id`, `appointment_id`, `diagnosis`, `prescription`, `notes`, `file_path`, `file_type`, `created_at`) VALUES
(1, 2, 3, 3, 'Mild Angina / Hypertension', 'Amlodipine 5mg - Once daily for 30 days.\nMetoprolol 25mg - Once daily for 30 days.', 'Patient advised to reduce sodium intake, limit caffeine, and schedule an exercise stress test within 2 weeks.', NULL, NULL, '2026-05-20 10:00:00');

-- Seed Notifications
INSERT INTO `notifications` (`id`, `user_id`, `message`, `is_read`, `type`, `created_at`) VALUES
-- Notification for Dr. Alice Gregory (user_id = 3) - Patient booked appointment (unread)
(1, 3, 'New appointment booking request received from John Doe for 2026-06-01 at 10:00 AM.', 0, 'appointment_booking', DATE_SUB(NOW(), INTERVAL 2 DAY)),
-- Notification for Dr. Bob Williams (user_id = 4) - Patient booked appointment (unread)
(2, 4, 'New appointment booking request received from John Doe for 2026-06-02 at 11:30 AM.', 0, 'appointment_booking', DATE_SUB(NOW(), INTERVAL 1 DAY)),
-- Notification for Patient John Doe (user_id = 1) - Appointment 1 Confirmed (unread)
(3, 1, 'Your appointment with Dr. Alice Gregory for 2026-06-01 at 10:00 AM has been confirmed.', 0, 'appointment_status', DATE_SUB(NOW(), INTERVAL 1 DAY)),
-- Notification for Patient Jane Smith (user_id = 2) - Appointment 4 Rejected (read)
(4, 2, 'Your appointment booking with Dr. Charlie Brown for 2026-05-18 has been declined.', 1, 'appointment_status', DATE_SUB(NOW(), INTERVAL 7 DAY));
