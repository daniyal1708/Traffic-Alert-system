CREATE DATABASE IF NOT EXISTS traffic_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE traffic_system;

CREATE TABLE IF NOT EXISTS alerts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    event_type VARCHAR(120) NOT NULL,
    camera_id VARCHAR(60) NOT NULL,
    location_name VARCHAR(120) NOT NULL,
    alert_message TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS feeds (
    id INT AUTO_INCREMENT PRIMARY KEY,
    camera_code VARCHAR(50) NOT NULL,
    location VARCHAR(120) NOT NULL,
    description TEXT,
    snapshot_url VARCHAR(255)
);

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(80) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role VARCHAR(40) NOT NULL DEFAULT 'officer',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS challans (
    id INT AUTO_INCREMENT PRIMARY KEY,
    challan_number VARCHAR(10) NOT NULL,
    vehicle_number VARCHAR(25) NOT NULL,
    brand VARCHAR(60) NOT NULL,
    color VARCHAR(30) NOT NULL,
    violation_type VARCHAR(120) NOT NULL,
    fine_amount DECIMAL(10,2) NOT NULL DEFAULT 0,
    payment_status ENUM('Pending','Paid','Draft') NOT NULL DEFAULT 'Pending',
    snapshot_url VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO feeds (camera_code, location, description, snapshot_url) VALUES
('CAM 01', 'Route 7 - Junction B', 'Intersection monitoring with speed gauge.', 'https://via.placeholder.com/280x180/0f172a/60a5fa?text=CAM+01'),
('CAM 02', 'Expressway North', 'Overspeed detection with automated alerts.', 'https://via.placeholder.com/280x180/111827/60a5fa?text=CAM+02'),
('CAM 03', 'Bridge Tunnel', 'Low-light capture with license recognition.', 'https://via.placeholder.com/280x180/1e293b/7dd3fc?text=CAM+03');

INSERT INTO users (username, password, role) VALUES
('traffic', 'secure123', 'officer');

INSERT INTO alerts (event_type, camera_id, location_name, alert_message) VALUES
('Speed Violation', 'CAM 02', 'Expressway North', 'Vehicle exceeded the 80 km/h limit.'),
('Emergency Alert', 'CAM 01', 'Route 7 - Junction B', 'Ambulance crossed through junction without stopping.'),
('Illegal Parking', 'CAM 03', 'Bridge Tunnel', 'Parked vehicle blocking the emergency lane.');

INSERT INTO challans (challan_number, vehicle_number, brand, color, violation_type, fine_amount, payment_status, snapshot_url) VALUES
('C00071', 'XYZ-5678', 'Toyota', 'Red', 'Speeding', 4500.00, 'Paid', 'https://via.placeholder.com/280x180/0f172a/fb7185?text=Challan+1'),
('C00072', 'ABF-9012', 'Honda', 'Silver', 'Red Light Violation', 6000.00, 'Pending', 'https://via.placeholder.com/280x180/0f172a/38bdf8?text=Challan+2'),
('C00073', 'MNO-3344', 'Suzuki', 'White', 'Unauthorized Turn', 3800.00, 'Draft', 'https://via.placeholder.com/280x180/0f172a/c084fc?text=Challan+3');
