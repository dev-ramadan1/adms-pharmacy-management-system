-- ADMS Pharmacy Database Schema
-- Compatible with Shared Hosting (No TRIGGER privilege required)
-- Version 1.0.1 - January 27, 2026

-- Create Database
CREATE DATABASE IF NOT EXISTS adms_pharmacynew;
USE adms_pharmacynew;

-- Users table (admin and sales persons)
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100),
    role ENUM('admin', 'sales') DEFAULT 'sales',
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_login TIMESTAMP NULL
);

-- Medicines/Products table
CREATE TABLE medicines (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(150) NOT NULL,
    description TEXT,
    cost_price DECIMAL(10,2) NOT NULL,
    selling_price DECIMAL(10,2) NOT NULL,
    quantity INT NOT NULL DEFAULT 0,
    expiry_date DATE,
    barcode VARCHAR(50) UNIQUE,
    category VARCHAR(50),
    supplier VARCHAR(100),
    reorder_level INT DEFAULT 10,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Sales table
CREATE TABLE sales (
    id INT PRIMARY KEY AUTO_INCREMENT,
    receipt_no VARCHAR(50) UNIQUE NOT NULL,
    customer_name VARCHAR(100) DEFAULT 'Walk-in Customer',
    total_amount DECIMAL(10,2) NOT NULL,
    payment_method ENUM('cash', 'momo', 'pos') DEFAULT 'cash',
    payment_status ENUM('paid', 'pending') DEFAULT 'paid',
    served_by INT,
    served_by_name VARCHAR(100),
    sale_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (served_by) REFERENCES users(id) ON DELETE SET NULL
);

-- Sale items table
CREATE TABLE sale_items (
    id INT PRIMARY KEY AUTO_INCREMENT,
    sale_id INT,
    medicine_id INT,
    medicine_name VARCHAR(150),
    quantity INT NOT NULL,
    unit_price DECIMAL(10,2) NOT NULL,
    total_price DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (sale_id) REFERENCES sales(id) ON DELETE CASCADE,
    FOREIGN KEY (medicine_id) REFERENCES medicines(id) ON DELETE SET NULL
);

-- Activity log table
CREATE TABLE activity_log (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    user_name VARCHAR(100),
    action VARCHAR(255),
    details TEXT,
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Insert admin user with placeholder password
-- Update this password via /updateadmin.php after login
INSERT INTO users (username, password, full_name, email, role) 
VALUES ('admin', '$2y$10$YourHashedPasswordHere', 'System Administrator', 'admin@adms.pharmacy', 'admin');

-- NOTE: Receipt number generation is handled by PHP code (api/process_sale.php)
-- This approach ensures compatibility with shared hosting that restricts TRIGGER privileges
-- The system automatically generates unique receipt numbers like: RCPT20260127-1234
