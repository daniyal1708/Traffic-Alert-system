<?php
/**
 * Event Classes - Represents different types of traffic alerts
 * 
 * Each event type is a simple data class containing only the information
 * relevant to that event. The EventEnvelope adds metadata around it.
 */

// ========== VehicleDetectedEvent ==========
class VehicleDetectedEvent
{
    public string $vehicle_id;
    public string $location;
    public string $vehicle_type;      // car, truck, motorcycle, etc.
    public int $lane_number;          // Which lane (for v2 schema evolution scenario)
    public string $detected_at;
    
    public function __construct(
        string $vehicle_id,
        string $location,
        string $vehicle_type = 'car',
        int $lane_number = 0
    ) {
        $this->vehicle_id = $vehicle_id;
        $this->location = $location;
        $this->vehicle_type = $vehicle_type;
        $this->lane_number = $lane_number;
        $this->detected_at = date('c');
    }
}

// ========== SpeedViolationEvent ==========
class SpeedViolationEvent
{
    public string $vehicle_id;
    public string $location;
    public int $recorded_speed;
    public int $speed_limit;
    public int $violation_amount;     // How much over the limit
    public string $detected_at;
    public string $vehicle_number;    // License plate
    
    public function __construct(
        string $vehicle_id,
        string $location,
        int $recorded_speed,
        int $speed_limit,
        string $vehicle_number
    ) {
        $this->vehicle_id = $vehicle_id;
        $this->location = $location;
        $this->recorded_speed = $recorded_speed;
        $this->speed_limit = $speed_limit;
        $this->violation_amount = $recorded_speed - $speed_limit;
        $this->vehicle_number = $vehicle_number;
        $this->detected_at = date('c');
    }
}

// ========== CongestionAlertEvent ==========
class CongestionAlertEvent
{
    public string $intersection_id;
    public string $location;
    public int $vehicle_count;
    public int $congestion_level;     // 1-10 severity level
    public string $alert_type;        // 'BUILDING', 'SEVERE', 'CLEARING'
    public string $detected_at;
    
    public function __construct(
        string $intersection_id,
        string $location,
        int $vehicle_count,
        int $congestion_level,
        string $alert_type = 'BUILDING'
    ) {
        $this->intersection_id = $intersection_id;
        $this->location = $location;
        $this->vehicle_count = $vehicle_count;
        $this->congestion_level = $congestion_level;
        $this->alert_type = $alert_type;
        $this->detected_at = date('c');
    }
}

// ========== TrafficClearedEvent ==========
class TrafficClearedEvent
{
    public string $intersection_id;
    public string $location;
    public int $final_vehicle_count;
    public string $cleared_at;
    public int $duration_seconds;     // How long congestion lasted
    
    public function __construct(
        string $intersection_id,
        string $location,
        int $final_vehicle_count = 0,
        int $duration_seconds = 0
    ) {
        $this->intersection_id = $intersection_id;
        $this->location = $location;
        $this->final_vehicle_count = $final_vehicle_count;
        $this->duration_seconds = $duration_seconds;
        $this->cleared_at = date('c');
    }
}
