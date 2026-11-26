CREATE DATABASE IF NOT EXISTS room_reservation;
USE room_reservation;

-- Run this script only when setting up a new database.
-- Existing tables are not modified by CREATE TABLE IF NOT EXISTS.

CREATE TABLE IF NOT EXISTS rooms (
    room_id INT NOT NULL AUTO_INCREMENT,
    room_number VARCHAR(5) NOT NULL,
    room_type VARCHAR(40) NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    status ENUM('Available', 'Occupied') NOT NULL DEFAULT 'Available',
    PRIMARY KEY (room_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS customer (
    customer_id INT(10) NOT NULL AUTO_INCREMENT,
    customer_name VARCHAR(100) NOT NULL,
    contact_number VARCHAR(20) NOT NULL,
    email VARCHAR(100) NOT NULL,
    PRIMARY KEY (customer_id),
    KEY idx_customer_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS reservation (
    reservation_id INT NOT NULL AUTO_INCREMENT,
    customer_id INT NOT NULL,
    room_id INT NOT NULL,
    check_in_date DATE NOT NULL,
    check_out_date DATE NOT NULL,
    total_amount DECIMAL(10,2) NOT NULL,
    reservation_date DATETIME NOT NULL,
    reservation_status ENUM('Pending', 'Confirmed', 'Cancelled') NOT NULL DEFAULT 'Pending',
    PRIMARY KEY (reservation_id),
    KEY idx_reservation_customer (customer_id),
    KEY idx_reservation_room_dates (room_id, check_in_date, check_out_date),
    KEY idx_reservation_status (reservation_status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS payments (
    payment_id INT NOT NULL AUTO_INCREMENT,
    reservation_id INT NOT NULL,
    payment_amount DECIMAL(10,2) NOT NULL,
    payment_method ENUM('Cash', 'GCash', 'Card Transfer') NOT NULL,
    payment_date DATETIME NOT NULL,
    payment_status ENUM('Completed', 'Pending', 'Failed') NOT NULL DEFAULT 'Pending',
    PRIMARY KEY (payment_id),
    KEY idx_payments_reservation (reservation_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
