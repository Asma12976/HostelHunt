-- =========================================================
-- DATABASE SETUP
-- =========================================================

-- Create database if it does not exist
CREATE DATABASE IF NOT EXISTS hostel_hunt_db;

-- Select the database
USE hostel_hunt_db;


-- =========================================================
-- USER MANAGEMENT TABLES
-- =========================================================

-- Main Users Table (Students & Owners)
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100),
    email VARCHAR(100) UNIQUE,
    phone VARCHAR(15),
    password VARCHAR(255),
    role ENUM('student', 'owner')
);

-- Student Details Table (Linked to Users)
CREATE TABLE student_details (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    university_name VARCHAR(150),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Owner Details Table (Linked to Users)
CREATE TABLE owner_details (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    cnic VARCHAR(20),
    hostel_name VARCHAR(150),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);


-- =========================================================
-- CONTACT & SUBSCRIPTION
-- =========================================================

-- Contact Messages Table
CREATE TABLE IF NOT EXISTS contact_messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    email VARCHAR(100) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    subject VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Email Subscribers Table
CREATE TABLE IF NOT EXISTS subscribers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(100) NOT NULL UNIQUE,
    subscribed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);


-- =========================================================
-- CLEANUP OLD TABLES (FOR RESET)
-- =========================================================

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS hostel_contacts;
DROP TABLE IF EXISTS staff;
DROP TABLE IF EXISTS rooms;
DROP TABLE IF EXISTS hostel_facilities;
DROP TABLE IF EXISTS hostel_images;
DROP TABLE IF EXISTS hostels;

SET FOREIGN_KEY_CHECKS = 1;


-- =========================================================
-- HOSTEL CORE TABLES
-- =========================================================

-- Hostels Table
CREATE TABLE hostels (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    area VARCHAR(100) NOT NULL,
    area_slug VARCHAR(50) NOT NULL, -- Used for filtering
    rating DECIMAL(2,1) DEFAULT 0.0,
    reviews_count INT DEFAULT 0,
    min_price INT NOT NULL,
    is_verified BOOLEAN DEFAULT 0
);

-- Hostel Images Table
CREATE TABLE hostel_images (
    id INT AUTO_INCREMENT PRIMARY KEY,
    hostel_id INT,
    image_url TEXT NOT NULL,
    is_main BOOLEAN DEFAULT 0,
    FOREIGN KEY (hostel_id) REFERENCES hostels(id) ON DELETE CASCADE
);

-- Hostel Facilities Table
CREATE TABLE hostel_facilities (
    id INT AUTO_INCREMENT PRIMARY KEY,
    hostel_id INT,
    facility_name VARCHAR(100),
    facility_icon VARCHAR(50), -- Used for frontend icons
    detail_text VARCHAR(255),
    FOREIGN KEY (hostel_id) REFERENCES hostels(id) ON DELETE CASCADE
);

-- Rooms Table
CREATE TABLE rooms (
    id INT AUTO_INCREMENT PRIMARY KEY,
    hostel_id INT,
    room_name VARCHAR(100),
    room_type ENUM('single','double','multiple'),
    category ENUM('normal','vip') DEFAULT 'normal',
    price_night INT NOT NULL,
    image_url TEXT,
    FOREIGN KEY (hostel_id) REFERENCES hostels(id) ON DELETE CASCADE
);

-- Staff Table
CREATE TABLE staff (
    id INT AUTO_INCREMENT PRIMARY KEY,
    hostel_id INT,
    staff_name VARCHAR(100),
    role VARCHAR(100),
    image_url TEXT,
    is_available BOOLEAN DEFAULT 1,
    FOREIGN KEY (hostel_id) REFERENCES hostels(id) ON DELETE CASCADE
);

-- Hostel Contacts Table
CREATE TABLE hostel_contacts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    hostel_id INT,
    phone VARCHAR(20),
    whatsapp VARCHAR(20),
    email VARCHAR(100),
    checkin_time VARCHAR(20),
    checkout_time VARCHAR(20),
    address TEXT,
    maps_link TEXT,
    FOREIGN KEY (hostel_id) REFERENCES hostels(id) ON DELETE CASCADE
);


-- =========================================================
-- DASHBOARD FEATURES TABLES
-- =========================================================

-- Wishlist Table
CREATE TABLE IF NOT EXISTS wishlist (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    hostel_id INT NOT NULL,
    saved_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_wish (student_id, hostel_id),
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (hostel_id) REFERENCES hostels(id) ON DELETE CASCADE
);

-- Roommate Profiles Table
CREATE TABLE IF NOT EXISTS roommate_profiles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT UNIQUE,
    budget_range VARCHAR(50),
    lifestyle ENUM('quiet', 'social', 'non-smoker', 'studious'),
    gender_preference ENUM('male', 'female', 'any'),
    bio TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Roommate Requests Table
CREATE TABLE IF NOT EXISTS roommate_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sender_id INT,
    receiver_id INT,
    message TEXT,
    status ENUM('pending','accepted','rejected') DEFAULT 'pending',
    sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Bookings Table
CREATE TABLE IF NOT EXISTS bookings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT,
    hostel_id INT,
    room_id INT NULL,
    visit_date DATE NULL,
    visit_time TIME NULL,
    status ENUM('pending','confirmed','cancelled','completed') DEFAULT 'pending',
    booking_type ENUM('visit','room') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (hostel_id) REFERENCES hostels(id) ON DELETE CASCADE,
    FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE SET NULL
);

-- Payments Table
CREATE TABLE IF NOT EXISTS payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT,
    booking_id INT,
    amount DECIMAL(10,2),
    payment_method ENUM('jazzcash','easypaisa','card','bank_transfer'),
    transaction_id VARCHAR(100) UNIQUE,
    status ENUM('success','failed','pending') DEFAULT 'pending',
    paid_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE SET NULL
);

-- Complaints Table
CREATE TABLE IF NOT EXISTS complaints (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT,
    hostel_id INT,
    subject VARCHAR(255),
    description TEXT,
    status ENUM('open','in-progress','resolved') DEFAULT 'open',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (hostel_id) REFERENCES hostels(id) ON DELETE CASCADE
);

-- Area Safety Table
CREATE TABLE IF NOT EXISTS area_safety (
    id INT AUTO_INCREMENT PRIMARY KEY,
    area_name VARCHAR(100) UNIQUE,
    safety_score DECIMAL(3,1),
    crime_rate_level ENUM('low','medium','high'),
    lighting_score INT,
    female_friendly_score INT
);

-- Reviews Table
CREATE TABLE IF NOT EXISTS reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT,
    hostel_id INT,
    rating INT CHECK (rating BETWEEN 1 AND 5),
    comment TEXT,
    is_anonymous BOOLEAN DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (hostel_id) REFERENCES hostels(id) ON DELETE CASCADE
);


-- =========================================================
-- ADMIN TABLE
-- =========================================================

-- Drop old admin table
DROP TABLE IF EXISTS admins;

-- Create admin table
CREATE TABLE admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL
);

-- Insert default admin (password is hashed)
INSERT INTO admins (full_name, email, password) 
VALUES ('Main Admin', 'admin@hostelhunt.com', '$2y$10$8S.90nB8DkP3Z9S6A1B8OeXyZ1p.F1.f1X1v1S1e1r1i1f1i1e1r');


-- =========================================================
-- ADDITIONAL ALTERATIONS
-- =========================================================

-- Add reply system to complaints
ALTER TABLE complaints ADD COLUMN IF NOT EXISTS reply TEXT;
ALTER TABLE complaints ADD COLUMN IF NOT EXISTS reply_at TIMESTAMP NULL;

-- Student notifications
CREATE TABLE IF NOT EXISTS student_notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    message TEXT NOT NULL,
    is_read TINYINT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Owner verification fields
ALTER TABLE owner_details 
ADD COLUMN IF NOT EXISTS cnic_image VARCHAR(255),
ADD COLUMN IF NOT EXISTS hostel_proof_image VARCHAR(255),
ADD COLUMN IF NOT EXISTS business_license VARCHAR(255),
ADD COLUMN IF NOT EXISTS verification_status ENUM('pending','approved','rejected') DEFAULT 'pending',
ADD COLUMN IF NOT EXISTS verification_message TEXT,
ADD COLUMN IF NOT EXISTS verified_at TIMESTAMP NULL;

-- User verification tracking
ALTER TABLE users 
ADD COLUMN IF NOT EXISTS is_verified_owner TINYINT DEFAULT 0,
ADD COLUMN IF NOT EXISTS verification_requested_at TIMESTAMP NULL,
ADD COLUMN created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP;

-- Add timestamps to other tables
ALTER TABLE hostels ADD COLUMN created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP;
ALTER TABLE roommate_requests ADD COLUMN created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP;


-- =========================================================
-- OWNER VERIFICATION REQUESTS
-- =========================================================

CREATE TABLE IF NOT EXISTS owner_verification_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    owner_id INT NOT NULL,
    cnic_image VARCHAR(255),
    hostel_proof_image VARCHAR(255),
    business_license VARCHAR(255),
    status ENUM('pending','approved','rejected') DEFAULT 'pending',
    admin_comment TEXT,
    requested_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    reviewed_at TIMESTAMP NULL,
    reviewed_by INT NULL,
    FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE CASCADE
);