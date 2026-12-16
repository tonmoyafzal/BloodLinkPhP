-- Run this script in phpMyAdmin (SQL tab or Import tab) in XAMPP.
CREATE DATABASE IF NOT EXISTS bloodlink
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE bloodlink;

-- 1. Users (Admin, Donor, Patient, Hospital)
CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(150) NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'donor', 'patient', 'hospital') NOT NULL,
    phone VARCHAR(30) NOT NULL,
    area VARCHAR(100) NOT NULL,
    address VARCHAR(255) DEFAULT NULL,
    blood_group ENUM('A+', 'A-', 'B+', 'B-', 'O+', 'O-', 'AB+', 'AB-') DEFAULT NULL,
    last_donation_date DATE DEFAULT NULL,
    available TINYINT(1) NOT NULL DEFAULT 1,
    status ENUM('pending', 'active', 'suspended') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_user_email (email),
    INDEX idx_users_role_status (role, status),
    INDEX idx_users_donor_match (role, status, available, blood_group)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Blood Requests
CREATE TABLE IF NOT EXISTS blood_requests (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    patient_id INT UNSIGNED NOT NULL,
    patient_name VARCHAR(120) NOT NULL,
    blood_group ENUM('A+', 'A-', 'B+', 'B-', 'O+', 'O-', 'AB+', 'AB-') NOT NULL,
    bags INT UNSIGNED NOT NULL DEFAULT 1,
    hospital VARCHAR(150) NOT NULL,
    area VARCHAR(100) NOT NULL,
    urgency ENUM('urgent', '3days', 'planned') NOT NULL DEFAULT 'urgent',
    contact VARCHAR(30) NOT NULL,
    notes TEXT DEFAULT NULL,
    status ENUM('Pending', 'Approved', 'Rejected', 'Cancelled', 'Fulfilled') NOT NULL DEFAULT 'Pending',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_requests_patient FOREIGN KEY (patient_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_requests_status_bg (status, blood_group),
    INDEX idx_requests_created_at (created_at)
) ENGINE=InnoDB AUTO_INCREMENT=106 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Donor Responses to Blood Requests
CREATE TABLE IF NOT EXISTS request_responses (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    request_id INT UNSIGNED NOT NULL,
    donor_id INT UNSIGNED NOT NULL,
    responded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_responses_request FOREIGN KEY (request_id) REFERENCES blood_requests(id) ON DELETE CASCADE,
    CONSTRAINT fk_responses_donor FOREIGN KEY (donor_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_request_donor (request_id, donor_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Donation Camps
CREATE TABLE IF NOT EXISTS camps (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    hospital_id INT UNSIGNED NOT NULL,
    title VARCHAR(180) NOT NULL,
    camp_date DATE NOT NULL,
    location VARCHAR(255) NOT NULL,
    details TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_camps_hospital FOREIGN KEY (hospital_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_camps_date (camp_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Hospital Blood Stock
CREATE TABLE IF NOT EXISTS blood_stock (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    hospital_id INT UNSIGNED NOT NULL,
    blood_group ENUM('A+', 'A-', 'B+', 'B-', 'O+', 'O-', 'AB+', 'AB-') NOT NULL,
    bags INT UNSIGNED NOT NULL DEFAULT 0,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_stock_hospital FOREIGN KEY (hospital_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_hospital_blood_group (hospital_id, blood_group)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Pending & Processed Donation Verifications
CREATE TABLE IF NOT EXISTS donation_verifications (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    hospital_id INT UNSIGNED NOT NULL,
    donor_id INT UNSIGNED NOT NULL,
    request_id INT UNSIGNED DEFAULT NULL,
    blood_group ENUM('A+', 'A-', 'B+', 'B-', 'O+', 'O-', 'AB+', 'AB-') NOT NULL,
    donation_date DATE NOT NULL,
    status ENUM('Pending', 'Verified', 'Rejected') NOT NULL DEFAULT 'Pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_verifications_hospital FOREIGN KEY (hospital_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_verifications_donor FOREIGN KEY (donor_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_verifications_request FOREIGN KEY (request_id) REFERENCES blood_requests(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Verified Donation History
CREATE TABLE IF NOT EXISTS donation_history (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    donor_id INT UNSIGNED NOT NULL,
    hospital_id INT UNSIGNED DEFAULT NULL,
    hospital_name VARCHAR(150) NOT NULL,
    blood_group ENUM('A+', 'A-', 'B+', 'B-', 'O+', 'O-', 'AB+', 'AB-') NOT NULL,
    donation_date DATE NOT NULL,
    status ENUM('Verified') NOT NULL DEFAULT 'Verified',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_history_donor FOREIGN KEY (donor_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_history_hospital FOREIGN KEY (hospital_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- SAMPLE SEED DATA
-- Demo Passwords:
--   Admin    -> admin
--   Donors   -> donor
--   Patients -> patient
--   Hospital -> hospital
-- ============================================================================

INSERT IGNORE INTO users (id, name, email, password, role, phone, area, address, blood_group, last_donation_date, available, status) VALUES
(1, 'MD Woasi Afzal (Admin)', 'admin@bloodlink.org', '$2y$10$GJIY7DsJgoIRQfSYxNln9.vAsxIrLZCuZ3qtaysMVi0ymZsurgbZa', 'admin', '01711000001', 'Dhaka', NULL, NULL, NULL, 1, 'active'),
(2, 'MD Sabit Rahman', 'sabit@bloodlink.org', '$2y$10$Q.lkraxZ/CHTqLp.rToT8.PfwBDTYV9vjJlxBljkNRdnhPOJe5poS', 'donor', '01811223344', 'Dhaka', NULL, 'O+', '2026-08-15', 1, 'active'),
(3, 'Riftia Bin Rafi', 'rafi@bloodlink.org', '$2y$10$Q.lkraxZ/CHTqLp.rToT8.PfwBDTYV9vjJlxBljkNRdnhPOJe5poS', 'donor', '01911223344', 'Chattogram', NULL, 'A+', '2026-07-20', 1, 'active'),
(4, 'Meherab Hossain Emon', 'meherab@bloodlink.org', '$2y$10$Q.lkraxZ/CHTqLp.rToT8.PfwBDTYV9vjJlxBljkNRdnhPOJe5poS', 'donor', '01611223344', 'Narayanganj', NULL, 'B+', '2026-09-01', 1, 'active'),
(5, 'Ayesha Siddiqua', 'ayesha@bloodlink.org', '$2y$10$Q.lkraxZ/CHTqLp.rToT8.PfwBDTYV9vjJlxBljkNRdnhPOJe5poS', 'donor', '01511223344', 'Dhaka', NULL, 'O-', '2026-05-12', 1, 'pending'),
(6, 'Rahat Khan', 'patient@bloodlink.org', '$2y$10$qHpjNCtERNwJJI1QADVyr.aYUVhsJBgrFd1mBaURJHpGaj.T5Y.8O', 'patient', '01722334455', 'Dhaka', NULL, NULL, NULL, 1, 'active'),
(7, 'Nusrat Jahan', 'nusrat@bloodlink.org', '$2y$10$qHpjNCtERNwJJI1QADVyr.aYUVhsJBgrFd1mBaURJHpGaj.T5Y.8O', 'patient', '01822334455', 'Chattogram', NULL, NULL, NULL, 1, 'active'),
(8, 'Dhaka Medical College Hospital', 'hospital@bloodlink.org', '$2y$10$to4lJlQqRft0NxBfZ0JqeuK0pwkCKo/OPaChpL/Qo87s9LW669mJC', 'hospital', '01733445566', 'Dhaka', 'Secretariat Road, Dhaka-1000', NULL, NULL, 1, 'active'),
(9, 'Chattogram Medical College Hospital', 'cmch@bloodlink.org', '$2y$10$to4lJlQqRft0NxBfZ0JqeuK0pwkCKo/OPaChpL/Qo87s9LW669mJC', 'hospital', '01833445566', 'Chattogram', '57 K.B. Fazlul Kader Road, Chattogram', NULL, NULL, 1, 'active'),
(10, 'Square Hospital Ltd', 'square@bloodlink.org', '$2y$10$to4lJlQqRft0NxBfZ0JqeuK0pwkCKo/OPaChpL/Qo87s9LW669mJC', 'hospital', '01933445566', 'Dhaka', '18/F Bir Uttam Qazi Nuruzzaman Sarak, Dhaka', NULL, NULL, 1, 'active');

INSERT IGNORE INTO blood_requests (id, patient_id, patient_name, blood_group, bags, hospital, area, urgency, contact, notes, status, created_at) VALUES
(101, 6, 'Rahat Khan', 'O-', 2, 'Dhaka Medical College Hospital', 'Dhaka', 'urgent', '01722334455', 'Emergency accident victim in ICU', 'Pending', '2026-11-20'),
(102, 6, 'Farhana Sultana', 'B+', 1, 'Narayanganj General Hospital', 'Narayanganj', 'urgent', '01722334455', 'Thalassemia regular transfusion required', 'Approved', '2026-11-21'),
(103, 7, 'Kamal Hossain', 'A+', 3, 'Chattogram Medical College Hospital', 'Chattogram', 'urgent', '01822334455', 'Heart bypass surgery scheduled tomorrow', 'Approved', '2026-11-19'),
(104, 6, 'Sadia Islam', 'O+', 2, 'Square Hospital Ltd', 'Dhaka', '3days', '01722334455', 'Elective surgery this weekend', 'Approved', '2026-11-21'),
(105, 7, 'Nazmul Haque', 'AB-', 1, 'Chattogram Medical College Hospital', 'Chattogram', 'planned', '01822334455', 'Routine orthopedic procedure', 'Fulfilled', '2026-11-10');

INSERT IGNORE INTO request_responses (id, request_id, donor_id, responded_at) VALUES
(1, 102, 4, '2026-11-21'),
(2, 103, 3, '2026-11-20');

INSERT IGNORE INTO camps (id, hospital_id, title, camp_date, location, details) VALUES
(1, 8, 'Winter Youth Voluntary Blood Drive', DATE_ADD(CURDATE(), INTERVAL 10 DAY), 'DMCH Main Auditorium, Secretariat Road, Dhaka', 'Free comprehensive blood screening, donor recognition certificate, and nutritious refreshments provided.'),
(2, 9, 'LifeSaver Blood Donation Camp', DATE_ADD(CURDATE(), INTERVAL 18 DAY), 'CMCH Ground Floor Hall, Chattogram', 'Joint blood collection drive with Bangladesh Red Crescent Society.'),
(3, 10, 'Community Voluntary Blood Donation Fair', DATE_ADD(CURDATE(), INTERVAL 26 DAY), 'Square Hospital West Wing, Panthapath, Dhaka', 'Open to all healthy volunteers aged 18 to 60. Walk-ins warmly welcomed!');

INSERT IGNORE INTO blood_stock (hospital_id, blood_group, bags) VALUES
(8, 'A+', 14),
(8, 'A-', 3),
(8, 'B+', 18),
(8, 'B-', 2),
(8, 'O+', 22),
(8, 'O-', 1),
(8, 'AB+', 6),
(8, 'AB-', 0);

INSERT IGNORE INTO donation_verifications (id, hospital_id, donor_id, request_id, blood_group, donation_date, status) VALUES
(1, 8, 2, 102, 'O+', '2026-11-18', 'Pending'),
(2, 8, 3, 103, 'A+', '2026-11-19', 'Pending');

INSERT IGNORE INTO donation_history (id, donor_id, hospital_id, hospital_name, blood_group, donation_date, status) VALUES
(1, 2, 8, 'Dhaka Medical College Hospital', 'O+', '2026-08-15', 'Verified'),
(2, 2, 10, 'Square Hospital Ltd', 'O+', '2026-04-10', 'Verified'),
(3, 3, 9, 'Chattogram Medical College Hospital', 'A+', '2026-07-20', 'Verified'),
(4, 4, NULL, 'Narayanganj General Hospital', 'B+', '2026-09-01', 'Verified');
