-- Dealership Creative Automation Tool
-- Database Setup

CREATE DATABASE IF NOT EXISTS dealership_tool CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE dealership_tool;

-- Admin users table
CREATE TABLE IF NOT EXISTS admin_users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Brands / Accounts table
CREATE TABLE IF NOT EXISTS brands (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) NOT NULL UNIQUE,
    logo_path VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Dealerships table
CREATE TABLE IF NOT EXISTS dealerships (
    id INT AUTO_INCREMENT PRIMARY KEY,
    brand_id INT NOT NULL,
    name VARCHAR(150) NOT NULL,
    slug VARCHAR(150) NOT NULL,
    panel_path_square VARCHAR(255),
    panel_path_portrait VARCHAR(255),
    logo_dark_path VARCHAR(255),
    logo_light_path VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (brand_id) REFERENCES brands(id) ON DELETE CASCADE
);

-- Generation jobs table
CREATE TABLE IF NOT EXISTS generation_jobs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    job_key VARCHAR(64) NOT NULL UNIQUE,
    brand_id INT,
    dealership_ids TEXT,
    output_format VARCHAR(50),
    include_logo TINYINT(1) DEFAULT 0,
    logo_style VARCHAR(20) DEFAULT 'dark',
    background_path VARCHAR(255),
    status ENUM('pending','processing','done','failed') DEFAULT 'pending',
    output_zip VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    completed_at TIMESTAMP NULL
);

-- Generated creatives table
CREATE TABLE IF NOT EXISTS generated_creatives (
    id INT AUTO_INCREMENT PRIMARY KEY,
    job_id INT NOT NULL,
    dealership_id INT NOT NULL,
    output_path VARCHAR(255) NOT NULL,
    format VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (job_id) REFERENCES generation_jobs(id) ON DELETE CASCADE
);

-- Seed default admin
INSERT IGNORE INTO admin_users (username, password, email) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin@dealershiptool.com');
-- Default password: password

-- Seed brands
INSERT IGNORE INTO brands (name, slug) VALUES
('Tata', 'tata'),
('Volkswagen', 'vw');

-- Seed dealerships
INSERT IGNORE INTO dealerships (brand_id, name, slug, panel_path_square, panel_path_portrait, logo_dark_path, logo_light_path)
SELECT b.id, 'Bellad Tata', 'bellad-tata',
    'assets/Dealership-panels/Tata-dealers/Bellad-tata/template.png',
    'assets/Dealership-panels/Tata-dealers/Bellad-tata/template1.png',
    'assets/Dealership-panels/Tata-dealers/Bellad-tata/logo-dark.png',
    'assets/Dealership-panels/Tata-dealers/Bellad-tata/logo-light.png'
FROM brands b WHERE b.slug = 'tata';

INSERT IGNORE INTO dealerships (brand_id, name, slug, panel_path_square, panel_path_portrait, logo_dark_path, logo_light_path)
SELECT b.id, 'VW Autobhan', 'vw-autobhan',
    'assets/Dealership-panels/VW-dealers/VW-Autobhan/template.png',
    'assets/Dealership-panels/VW-dealers/VW-Autobhan/template1.png',
    'assets/Dealership-panels/VW-dealers/VW-Autobhan/logo-dark.png',
    'assets/Dealership-panels/VW-dealers/VW-Autobhan/logo-light.png'
FROM brands b WHERE b.slug = 'vw';

INSERT IGNORE INTO dealerships (brand_id, name, slug, panel_path_square, panel_path_portrait, logo_dark_path, logo_light_path)
SELECT b.id, 'VW Hubli', 'vw-hubli',
    'assets/Dealership-panels/VW-dealers/VW-Hubli/template.png',
    'assets/Dealership-panels/VW-dealers/VW-Hubli/template1.png',
    'assets/Dealership-panels/VW-dealers/VW-Hubli/logo-dark.png',
    'assets/Dealership-panels/VW-dealers/VW-Hubli/logo-light.png'
FROM brands b WHERE b.slug = 'vw';

