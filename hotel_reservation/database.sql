CREATE DATABASE IF NOT EXISTS hotel_reservation;
USE hotel_reservation;

CREATE TABLE IF NOT EXISTS floors (
    id INT AUTO_INCREMENT PRIMARY KEY,
    floor_number INT NOT NULL UNIQUE,
    label VARCHAR(50) NOT NULL
);

CREATE TABLE IF NOT EXISTS room_types (
    id INT AUTO_INCREMENT PRIMARY KEY,
    type_name VARCHAR(100) NOT NULL,
    capacity INT NOT NULL,
    base_price DECIMAL(10,2) NOT NULL,
    image_url VARCHAR(255) NULL
);

CREATE TABLE IF NOT EXISTS rooms (
    id INT AUTO_INCREMENT PRIMARY KEY,
    room_number VARCHAR(20) NOT NULL UNIQUE,
    floor_id INT NOT NULL,
    room_type_id INT NOT NULL,
    status ENUM('available', 'occupied', 'maintenance') NOT NULL DEFAULT 'available',
    description VARCHAR(255) NULL,
    FOREIGN KEY (floor_id) REFERENCES floors(id),
    FOREIGN KEY (room_type_id) REFERENCES room_types(id)
);

CREATE TABLE IF NOT EXISTS amenities (
    id INT AUTO_INCREMENT PRIMARY KEY,
    amenity_name VARCHAR(120) NOT NULL,
    category ENUM('hotel', 'events', 'wellness', 'business') NOT NULL,
    status ENUM('available', 'unavailable') NOT NULL DEFAULT 'available',
    description VARCHAR(255) NULL
);

CREATE TABLE IF NOT EXISTS payment_methods (
    id INT AUTO_INCREMENT PRIMARY KEY,
    method_name VARCHAR(80) NOT NULL UNIQUE,
    is_active TINYINT(1) NOT NULL DEFAULT 1
);

INSERT INTO floors (floor_number, label) VALUES
(1, 'Premier Floor'),
(2, 'Deluxe Floor'),
(3, 'Executive Floor'),
(4, 'Sky Suites Floor'),
(5, 'Royal Penthouse Floor')
ON DUPLICATE KEY UPDATE label = VALUES(label);

INSERT INTO room_types (type_name, capacity, base_price) VALUES
('Deluxe Room', 2, 4500.00),
('Executive Suite', 4, 8500.00),
('Family Suite', 6, 12000.00),
('Royal Penthouse', 8, 25000.00)
ON DUPLICATE KEY UPDATE base_price = VALUES(base_price);

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(120) NOT NULL,
    email VARCHAR(120) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin', 'staff', 'customer') NOT NULL DEFAULT 'customer',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO rooms (room_number, floor_id, room_type_id, status, description) VALUES
('101', 1, 1, 'available', 'Garden-facing deluxe room'),
('102', 1, 1, 'occupied', 'Deluxe room near elevator'),
('201', 2, 1, 'available', 'Quiet deluxe room'),
('202', 2, 2, 'maintenance', 'Executive suite under maintenance'),
('301', 3, 2, 'occupied', 'Executive suite with city view'),
('302', 3, 2, 'available', 'Executive suite with balcony'),
('401', 4, 3, 'available', 'Large family suite'),
('402', 4, 3, 'occupied', 'Family suite with lounge access'),
('501', 5, 4, 'available', 'Luxury penthouse with private pool')
ON DUPLICATE KEY UPDATE status = VALUES(status), description = VALUES(description);

INSERT INTO amenities (amenity_name, category, status, description) VALUES
('Grand Ballroom', 'events', 'available', 'Ideal for birthdays and gala nights'),
('Meeting Room A', 'business', 'available', '20-seat boardroom with projector'),
('Meeting Room B', 'business', 'available', '40-seat conference room'),
('Infinity Pool', 'hotel', 'available', 'Rooftop pool for hotel guests'),
('Nature Spa', 'wellness', 'available', 'Relaxing full-service spa'),
('Garden Pavilion', 'events', 'available', 'Open-air venue for weddings and birthdays')
ON DUPLICATE KEY UPDATE status = VALUES(status), description = VALUES(description);

INSERT INTO payment_methods (method_name, is_active) VALUES
('GCash', 1),
('Credit Card', 1),
('Debit Card', 1),
('Bank Transfer', 1),
('Pay at Hotel', 1)
ON DUPLICATE KEY UPDATE is_active = VALUES(is_active);

CREATE TABLE IF NOT EXISTS reservations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    reservation_code VARCHAR(30) NOT NULL UNIQUE,
    user_id INT NULL,
    customer_name VARCHAR(120) NOT NULL,
    customer_email VARCHAR(120) NOT NULL,
    customer_phone VARCHAR(30) NOT NULL,
    room_id INT NOT NULL,
    check_in_date DATE NOT NULL,
    check_out_date DATE NOT NULL,
    guests INT NOT NULL,
    special_request VARCHAR(255) NULL,
    cancellation_requested TINYINT(1) NOT NULL DEFAULT 0,
    admin_note VARCHAR(255) NULL,
    reservation_status ENUM('pending', 'confirmed', 'cancelled') NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (room_id) REFERENCES rooms(id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS reservation_amenities (
    id INT AUTO_INCREMENT PRIMARY KEY,
    reservation_id INT NOT NULL,
    amenity_id INT NOT NULL,
    FOREIGN KEY (reservation_id) REFERENCES reservations(id) ON DELETE CASCADE,
    FOREIGN KEY (amenity_id) REFERENCES amenities(id)
);

CREATE TABLE IF NOT EXISTS payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    reservation_id INT NOT NULL,
    payment_method_id INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    payment_reference VARCHAR(80) NULL,
    payment_status ENUM('pending', 'paid', 'failed') NOT NULL DEFAULT 'pending',
    paid_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (reservation_id) REFERENCES reservations(id) ON DELETE CASCADE,
    FOREIGN KEY (payment_method_id) REFERENCES payment_methods(id)
);

CREATE TABLE IF NOT EXISTS room_images (
    id INT AUTO_INCREMENT PRIMARY KEY,
    room_id INT NOT NULL,
    image_path VARCHAR(255) NOT NULL,
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS login_attempts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(120) NOT NULL,
    ip_address VARCHAR(45) NOT NULL,
    attempt_type ENUM('admin', 'customer') NOT NULL,
    attempted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_login_attempts_email_ip_type_time (email, ip_address, attempt_type, attempted_at)
);

CREATE TABLE IF NOT EXISTS audit_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    actor_role VARCHAR(20) NULL,
    action_name VARCHAR(120) NOT NULL,
    details VARCHAR(255) NULL,
    ip_address VARCHAR(45) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS password_resets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    reset_token_hash VARCHAR(255) NOT NULL,
    expires_at DATETIME NOT NULL,
    used_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

ALTER TABLE reservations ADD COLUMN IF NOT EXISTS user_id INT NULL AFTER reservation_code;
ALTER TABLE reservations ADD COLUMN IF NOT EXISTS cancellation_requested TINYINT(1) NOT NULL DEFAULT 0 AFTER special_request;
ALTER TABLE reservations ADD COLUMN IF NOT EXISTS admin_note VARCHAR(255) NULL AFTER cancellation_requested;

INSERT INTO users (full_name, email, password_hash, role, is_active) VALUES
('System Admin', 'admin@naturecrown.com', '$2y$10$IthDYf4Djctk/3NuLDHi9OOHAK8iN6VRTsg0D.6/.13erkHURmu4C', 'admin', 1),
('Front Desk Staff', 'staff@naturecrown.com', '$2y$10$IthDYf4Djctk/3NuLDHi9OOHAK8iN6VRTsg0D.6/.13erkHURmu4C', 'staff', 1)
ON DUPLICATE KEY UPDATE is_active = VALUES(is_active);
