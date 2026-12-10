CREATE DATABASE IF NOT EXISTS kapatiran_hub CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE kapatiran_hub;

CREATE TABLE districts (
    district_id INT AUTO_INCREMENT PRIMARY KEY,
    district_name VARCHAR(120) NOT NULL UNIQUE,
    region VARCHAR(100) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE lokals (
    lokal_id INT AUTO_INCREMENT PRIMARY KEY,
    district_id INT NOT NULL,
    lokal_name VARCHAR(120) NOT NULL,
    address VARCHAR(255) NOT NULL,
    latitude DECIMAL(10, 8) NULL,
    longitude DECIMAL(11, 8) NULL,
    CONSTRAINT fk_lokal_district FOREIGN KEY (district_id)
        REFERENCES districts(district_id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    lokal_id INT NOT NULL,
    full_name VARCHAR(120) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    qr_hash CHAR(64) NOT NULL UNIQUE,
    cfo_group ENUM('Binhi', 'Kadiwa', 'Buklod') NOT NULL,
    purok VARCHAR(30) NOT NULL,
    grupo VARCHAR(30) NOT NULL,
    role ENUM('member', 'moderator', 'admin') NOT NULL DEFAULT 'member',
    account_status ENUM('pending', 'verified', 'suspended') NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_user_lokal FOREIGN KEY (lokal_id)
        REFERENCES lokals(lokal_id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

INSERT INTO districts (district_id, district_name, region) VALUES
(1, 'Nueva Ecija South', 'Central Luzon'),
(2, 'Nueva Ecija North', 'Central Luzon'),
(3, 'Metro Manila East', 'NCR');

INSERT INTO lokals (lokal_id, district_id, lokal_name, address, latitude, longitude) VALUES
(1, 1, 'Lokal ng Gapan City', 'Tinio St., Gapan City, Nueva Ecija', 15.30720000, 120.94640000),
(2, 1, 'Lokal ng San Isidro', 'Poblacion, San Isidro, Nueva Ecija', 15.30890000, 120.90810000),
(3, 2, 'Lokal ng Cabanatuan City', 'Maharlika Hwy, Cabanatuan City, Nueva Ecija', 15.48650000, 120.97340000),
(4, 3, 'Lokal ng Templo Central', 'Central Ave., Diliman, Quezon City', 14.66440000, 121.05940000);