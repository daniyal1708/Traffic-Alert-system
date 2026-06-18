<?php
/**
 * BaseEventSubscriber - Abstract base class for all subscribers
 * 
 * Implements common functionality including:
 * - Idempotent Receiver Pattern (tracking processed event IDs)
 * - Common initialization and configuration
 */
abstract class BaseEventSubscriber implements IEventSubscriber
{
    protected string $subscriber_id;
    protected array $processedEvents = [];          // Track processed event IDs
    protected const MAX_PROCESSED_CACHE = 10000;   // Max IDs to keep in memory
    protected mysqli $db;
    
    public function __construct(mysqli $db)
    {
        $this->db = $db;
        $this->subscriber_id = $this->generateSubscriberId();
        $this->loadProcessedEvents();
    }
    
    protected function generateSubscriberId(): string
    {
        return get_class($this) . '_' . uniqid();
    }
    
    public function getSubscriberId(): string
    {
        return $this->subscriber_id;
    }
    
    public function hasProcessed(string $event_id): bool
    {
        return isset($this->processedEvents[$event_id]);
    }
    
    public function markAsProcessed(string $event_id): void
    {
        $this->processedEvents[$event_id] = true;
        
        // Prevent unbounded memory growth
        if (count($this->processedEvents) > self::MAX_PROCESSED_CACHE) {
            array_shift($this->processedEvents);
        }
    }
    
    /**
     * Load recently processed events from database for deduplication
     */
    protected function loadProcessedEvents(): void
    {
        $class = get_class($this);
        $result = $this->db->query(
            "SELECT event_id FROM processed_events WHERE subscriber_type = '$class' " .
            "ORDER BY created_at DESC LIMIT " . self::MAX_PROCESSED_CACHE
        );
        
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $this->processedEvents[$row['event_id']] = true;
            }
            $result->free();
        }
    }
    
    /**
     * Log that an event was processed by this subscriber
     */
    protected function logProcessedEvent(EventEnvelope $envelope): void
    {
        $stmt = $this->db->prepare(
            "INSERT INTO processed_events (event_id, subscriber_type, created_at) " .
            "VALUES (?, ?, NOW())"
        );
        
        if ($stmt) {
            $class = get_class($this);
            $stmt->bind_param("ss", $envelope->event_id, $class);
            $stmt->execute();
            $stmt->close();
        }
    }
}

// ========== AlertService ==========
class AlertService extends BaseEventSubscriber
{
    public function getEventType(): string
    {
        return 'SpeedViolationEvent';
    }
    
    public function handleEvent(EventEnvelope $envelope): bool
    {
        $payload = $envelope->payload;
        
        // Extract speed violation details
        $vehicle_id = $payload['vehicle_id'];
        $vehicle_number = $payload['vehicle_number'];
        $location = $payload['location'];
        $violation_amount = $payload['violation_amount'];
        $recorded_speed = $payload['recorded_speed'];
        $speed_limit = $payload['speed_limit'];
        
        // Calculate fine based on violation amount
        $fine_amount = $this->calculateFine($violation_amount, $recorded_speed);
        
        // Create penalty record
        $stmt = $this->db->prepare(
            "INSERT INTO penalties (event_id, vehicle_id, vehicle_number, location, " .
            "violation_speed, speed_limit, fine_amount, status, created_at) " .
            "VALUES (?, ?, ?, ?, ?, ?, ?, 'ISSUED', NOW())"
        );
        
        if (!$stmt) {
            error_log("[AlertService] Prepare failed: " . $this->db->error);
            return false;
        }
        
        $status = 'ISSUED';
        $stmt->bind_param(
            "ssssiid",
            $envelope->event_id,
            $vehicle_id,
            $vehicle_number,
            $location,
            $recorded_speed,
            $speed_limit,
            $fine_amount
        );
        
        if (!$stmt->execute()) {
            error_log("[AlertService] Execute failed: " . $stmt->error);
            $stmt->close();
            return false;
        }
        
        $stmt->close();
        $this->logProcessedEvent($envelope);
        
        error_log(
            "[AlertService] Penalty issued for vehicle $vehicle_number: " .
            "$violation_amount km/h over limit. Fine: Rs. $fine_amount"
        );
        
        return true;
    }
    
    private function calculateFine(int $violation_amount, int $recorded_speed): float
    {
        // Base fine structure
        if ($violation_amount <= 10) {
            return 500 + ($violation_amount * 50);
        } elseif ($violation_amount <= 20) {
            return 1000 + ($violation_amount * 75);
        } elseif ($violation_amount <= 40) {
            return 2000 + ($violation_amount * 100);
        } else {
            return 5000 + ($violation_amount * 150);
        }
    }
}

// ========== LoggingService ==========
class LoggingService extends BaseEventSubscriber
{
    public function getEventType(): string
    {
        // LoggingService subscribes to ALL events, so we override differently
        return '*';
    }
    
    public function handleEvent(EventEnvelope $envelope): bool
    {
        // LoggingService handles any event type
        $stmt = $this->db->prepare(
            "INSERT INTO audit_log (event_id, event_type, correlation_id, source_id, payload, created_at) " .
            "VALUES (?, ?, ?, ?, ?, NOW())"
        );
        
        if (!$stmt) {
            error_log("[LoggingService] Prepare failed: " . $this->db->error);
            return false;
        }
        
        $payload = $envelope->toJSON();
        $stmt->bind_param(
            "sssss",
            $envelope->event_id,
            $envelope->event_type,
            $envelope->correlation_id,
            $envelope->source_id,
            $payload
        );
        
        if (!$stmt->execute()) {
            error_log("[LoggingService] Execute failed: " . $stmt->error);
            $stmt->close();
            return false;
        }
        
        $stmt->close();
        $this->logProcessedEvent($envelope);
        
        error_log(
            "[LoggingService] Event logged: {$envelope->event_type} " .
            "(ID: {$envelope->event_id})"
        );
        
        return true;
    }
}

// ========== DashboardService ==========
class DashboardService extends BaseEventSubscriber
{
    public function getEventType(): string
    {
        // DashboardService subscribes to vehicle and congestion events
        return 'VehicleDetectedEvent';  // Will also handle CongestionAlertEvent
    }
    
    public function handleEvent(EventEnvelope $envelope): bool
    {
        $payload = $envelope->payload;
        $eventType = $envelope->event_type;
        
        // Update dashboard data based on event type
        if ($eventType === 'VehicleDetectedEvent') {
            return $this->handleVehicleDetected($envelope, $payload);
        } elseif ($eventType === 'CongestionAlertEvent') {
            return $this->handleCongestionAlert($envelope, $payload);
        } elseif ($eventType === 'TrafficClearedEvent') {
            return $this->handleTrafficCleared($envelope, $payload);
        }
        
        return false;
    }
    
    private function handleVehicleDetected(EventEnvelope $envelope, array $payload): bool
    {
        $stmt = $this->db->prepare(
            "INSERT INTO dashboard_vehicles (event_id, vehicle_id, location, vehicle_type, detected_at) " .
            "VALUES (?, ?, ?, ?, NOW())"
        );
        
        if (!$stmt) return false;
        
        $vehicle_id = $payload['vehicle_id'];
        $location = $payload['location'];
        $vehicle_type = $payload['vehicle_type'];
        
        $stmt->bind_param("ssss", $envelope->event_id, $vehicle_id, $location, $vehicle_type);
        $success = $stmt->execute();
        $stmt->close();
        
        if ($success) {
            $this->logProcessedEvent($envelope);
            error_log("[DashboardService] Vehicle detected at $location");
        }
        
        return $success;
    }
    
    private function handleCongestionAlert(EventEnvelope $envelope, array $payload): bool
    {
        $stmt = $this->db->prepare(
            "INSERT INTO dashboard_congestion (event_id, intersection_id, location, vehicle_count, " .
            "congestion_level, alert_type, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())"
        );
        
        if (!$stmt) return false;
        
        $intersection_id = $payload['intersection_id'];
        $location = $payload['location'];
        $vehicle_count = $payload['vehicle_count'];
        $congestion_level = $payload['congestion_level'];
        $alert_type = $payload['alert_type'];
        
        $stmt->bind_param(
            "sssiiis",
            $envelope->event_id,
            $intersection_id,
            $location,
            $vehicle_count,
            $congestion_level,
            $alert_type
        );
        
        $success = $stmt->execute();
        $stmt->close();
        
        if ($success) {
            $this->logProcessedEvent($envelope);
            error_log("[DashboardService] Congestion alert updated: $location (Level: $congestion_level/10)");
        }
        
        return $success;
    }
    
    private function handleTrafficCleared(EventEnvelope $envelope, array $payload): bool
    {
        $intersection_id = $payload['intersection_id'];
        
        // Mark congestion as cleared
        $stmt = $this->db->prepare(
            "UPDATE dashboard_congestion SET status = 'CLEARED', cleared_at = NOW() " .
            "WHERE intersection_id = ? AND status != 'CLEARED' LIMIT 1"
        );
        
        if (!$stmt) return false;
        
        $stmt->bind_param("s", $intersection_id);
        $success = $stmt->execute();
        $stmt->close();
        
        if ($success) {
            $this->logProcessedEvent($envelope);
            error_log("[DashboardService] Traffic cleared: $intersection_id");
        }
        
        return $success;
    }
}

// ========== ReportingService ==========
class ReportingService extends BaseEventSubscriber
{
    public function getEventType(): string
    {
        return 'VehicleDetectedEvent';  // Also subscribes to other event types
    }
    
    public function handleEvent(EventEnvelope $envelope): bool
    {
        $payload = $envelope->payload;
        $eventType = $envelope->event_type;
        
        // Aggregate data for reporting
        $stmt = $this->db->prepare(
            "INSERT INTO traffic_statistics (event_id, event_type, location, count, created_at) " .
            "VALUES (?, ?, ?, 1, NOW()) " .
            "ON DUPLICATE KEY UPDATE count = count + 1"
        );
        
        if (!$stmt) return false;
        
        $location = $payload['location'] ?? 'Unknown';
        $stmt->bind_param("sss", $envelope->event_id, $eventType, $location);
        $success = $stmt->execute();
        $stmt->close();
        
        if ($success) {
            $this->logProcessedEvent($envelope);
            error_log("[ReportingService] Statistics updated for event type: $eventType at $location");
        }
        
        return $success;
    }
}
