<?php
/**
 * Database Schema Update Script
 * Creates all necessary tables for the Event-Driven Traffic Alert System
 */

require_once 'db.php';

function createTables($conn)
{
    $tables = [
        // Event logging tables
        'event_log' => "
            CREATE TABLE IF NOT EXISTS event_log (
                id INT AUTO_INCREMENT PRIMARY KEY,
                event_id VARCHAR(100) UNIQUE NOT NULL,
                correlation_id VARCHAR(100),
                event_type VARCHAR(100) NOT NULL,
                source_id VARCHAR(100),
                payload LONGTEXT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_event_type (event_type),
                INDEX idx_created_at (created_at),
                INDEX idx_correlation_id (correlation_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ",
        
        // Audit log for all events (for LoggingService)
        'audit_log' => "
            CREATE TABLE IF NOT EXISTS audit_log (
                id INT AUTO_INCREMENT PRIMARY KEY,
                event_id VARCHAR(100),
                event_type VARCHAR(100),
                correlation_id VARCHAR(100),
                source_id VARCHAR(100),
                payload LONGTEXT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_event_id (event_id),
                INDEX idx_event_type (event_type)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ",
        
        // Speed violation penalties
        'penalties' => "
            CREATE TABLE IF NOT EXISTS penalties (
                id INT AUTO_INCREMENT PRIMARY KEY,
                event_id VARCHAR(100) UNIQUE,
                vehicle_id VARCHAR(50),
                vehicle_number VARCHAR(50),
                location VARCHAR(255),
                violation_speed INT,
                speed_limit INT,
                fine_amount DECIMAL(10,2),
                status VARCHAR(50) DEFAULT 'ISSUED',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_vehicle_number (vehicle_number),
                INDEX idx_status (status)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ",
        
        // Dashboard vehicle tracking
        'dashboard_vehicles' => "
            CREATE TABLE IF NOT EXISTS dashboard_vehicles (
                id INT AUTO_INCREMENT PRIMARY KEY,
                event_id VARCHAR(100),
                vehicle_id VARCHAR(50),
                location VARCHAR(255),
                vehicle_type VARCHAR(50),
                detected_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_location (location)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ",
        
        // Dashboard congestion tracking
        'dashboard_congestion' => "
            CREATE TABLE IF NOT EXISTS dashboard_congestion (
                id INT AUTO_INCREMENT PRIMARY KEY,
                event_id VARCHAR(100),
                intersection_id VARCHAR(50),
                location VARCHAR(255),
                vehicle_count INT,
                congestion_level INT,
                alert_type VARCHAR(50),
                status VARCHAR(50) DEFAULT 'ACTIVE',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                cleared_at TIMESTAMP NULL,
                INDEX idx_intersection_id (intersection_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ",
        
        // Traffic statistics for reporting
        'traffic_statistics' => "
            CREATE TABLE IF NOT EXISTS traffic_statistics (
                id INT AUTO_INCREMENT PRIMARY KEY,
                event_id VARCHAR(100),
                event_type VARCHAR(100),
                location VARCHAR(255),
                count INT DEFAULT 1,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY unique_stat (event_type, location, created_at),
                INDEX idx_location (location)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ",
        
        // Track processed events for Idempotent Receiver Pattern
        'processed_events' => "
            CREATE TABLE IF NOT EXISTS processed_events (
                id INT AUTO_INCREMENT PRIMARY KEY,
                event_id VARCHAR(100),
                subscriber_type VARCHAR(100),
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY unique_processed (event_id, subscriber_type),
                INDEX idx_subscriber_type (subscriber_type)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ",
        
        // Track dropped events
        'dropped_events' => "
            CREATE TABLE IF NOT EXISTS dropped_events (
                id INT AUTO_INCREMENT PRIMARY KEY,
                event_id VARCHAR(100),
                event_type VARCHAR(100),
                reason TEXT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_event_type (event_type)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        "
    ];
    
    foreach ($tables as $tableName => $sql) {
        if ($conn->query($sql)) {
            echo "<div class='alert alert-success'>✓ Table '$tableName' created/verified</div>";
        } else {
            echo "<div class='alert alert-danger'>✗ Error creating table '$tableName': " . $conn->error . "</div>";
        }
    }
}

// Run table creation only when this file is executed directly
if (basename(__FILE__) === basename($_SERVER['SCRIPT_FILENAME'])) {
    createTables($conn);
}
?>
