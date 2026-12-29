CREATE DATABASE IF NOT EXISTS suhu_db;
USE suhu_db;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS devices (
    id INT AUTO_INCREMENT PRIMARY KEY,
    device_uid VARCHAR(64) NOT NULL UNIQUE,
    gateway_id VARCHAR(64) DEFAULT NULL,
    name VARCHAR(100) NOT NULL,
    location VARCHAR(100) DEFAULT NULL,
    status ENUM('online', 'offline') DEFAULT 'offline',
    last_seen DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS device_status_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    device_uid VARCHAR(64) NOT NULL,
    status ENUM('online', 'offline') NOT NULL,
    recorded_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_device_time (device_uid, recorded_at)
);

-- Default admin user (password: admin123)
INSERT IGNORE INTO users (username, password_hash)
VALUES ('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

-- Sample device matching ESP32 default ID
INSERT IGNORE INTO devices (device_uid, name, location, status)
VALUES ('esp32-thing-01', 'Sensor Ruang Server', 'Rack A1', 'offline');
