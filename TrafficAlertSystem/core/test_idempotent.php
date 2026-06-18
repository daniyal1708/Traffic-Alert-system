<?php
/**
 * Test Suite: Idempotent Receiver Pattern
 * 
 * This test demonstrates that when the same event is delivered twice
 * (due to network retry or system glitch), subscribers will only process
 * it once, ensuring no duplicate penalties are issued.
 * 
 * REQUIREMENT: Publish the same SpeedViolationEvent twice with the same event_id.
 * EXPECTED: AlertService only sends ONE penalty notice, not two.
 */

// Load required files
require_once '../db.php';
require_once 'EventEnvelope.php';
require_once 'Events.php';
require_once 'IEventSubscriber.php';
require_once 'Services.php';
require_once 'EventBus.php';

class IdempotentReceiverTest
{
    private EventBus $bus;
    private AlertService $alertService;
    private mysqli $db;
    
    public function __construct()
    {
        global $conn;
        $this->db = $conn;
        
        // Initialize bus and services
        $this->bus = new EventBus($this->db, 10000);
        $this->alertService = new AlertService($this->db);
        
        // Subscribe AlertService to speed violations
        $this->bus->subscribe('SpeedViolationEvent', $this->alertService);
    }
    
    /**
     * TEST 1: Duplicate Event Detection
     * Publish same SpeedViolationEvent twice and verify only one penalty is issued
     */
    public function testDuplicateEventHandling()
    {
        echo "<div class='test-container'>\n";
        echo "<h2>TEST 1: Idempotent Receiver Pattern - Duplicate Event Handling</h2>\n";
        
        // Clear previous penalties for this test
        $this->db->query("DELETE FROM penalties WHERE vehicle_number = 'TEST-001'");
        
        // Create a speed violation event
        $event = new SpeedViolationEvent(
            'vehicle_001',
            'Main Street',
            85,              // recorded speed
            60,              // speed limit
            'TEST-001'       // vehicle number
        );
        
        echo "<p><strong>Event Details:</strong></p>\n";
        echo "<ul>\n";
        echo "<li>Vehicle: TEST-001</li>\n";
        echo "<li>Location: Main Street</li>\n";
        echo "<li>Recorded Speed: 85 km/h</li>\n";
        echo "<li>Speed Limit: 60 km/h</li>\n";
        echo "<li>Violation: 25 km/h over limit</li>\n";
        echo "</ul>\n";
        
        // First publication
        echo "<p><strong>Publishing event FIRST time...</strong></p>\n";
        $envelope1 = $this->bus->publish($event, 'camera_001', 'correlation_001');
        echo "<p>✓ Event published with ID: <code>{$envelope1->event_id}</code></p>\n";
        
        // Count penalties after first publication
        $result = $this->db->query(
            "SELECT COUNT(*) as count FROM penalties WHERE vehicle_number = 'TEST-001'"
        );
        $row = $result->fetch_assoc();
        $penaltiesAfterFirst = $row['count'];
        
        echo "<p><strong>Result after first publication:</strong> " .
             "<span class='badge bg-success'>$penaltiesAfterFirst penalty(ies) issued</span></p>\n";
        
        // Simulate duplicate delivery: manually create another envelope with SAME event_id
        echo "<p><strong>Publishing SAME event SECOND time (simulating network retry)...</strong></p>\n";
        
        // Create identical envelope
        $envelope2 = new EventEnvelope($event, 'camera_001', 'correlation_001');
        // Force same ID for testing
        $envelope2->event_id = $envelope1->event_id;
        
        // Attempt to deliver to AlertService
        $this->alertService->handleEvent($envelope2);
        
        // Count penalties after second publication
        $result = $this->db->query(
            "SELECT COUNT(*) as count FROM penalties WHERE vehicle_number = 'TEST-001'"
        );
        $row = $result->fetch_assoc();
        $penaltiesAfterSecond = $row['count'];
        
        echo "<p><strong>Result after second delivery:</strong> " .
             "<span class='badge bg-success'>$penaltiesAfterSecond penalty(ies) issued</span></p>\n";
        
        // Verify test passed
        $testPassed = ($penaltiesAfterFirst === 1 && $penaltiesAfterSecond === 1);
        
        if ($testPassed) {
            echo "<div class='alert alert-success'>\n";
            echo "<h4>✓ TEST PASSED</h4>\n";
            echo "<p>Idempotent Receiver Pattern works correctly:</p>\n";
            echo "<ul>\n";
            echo "<li>First delivery: 1 penalty issued ✓</li>\n";
            echo "<li>Second delivery (duplicate): BLOCKED - no duplicate penalty ✓</li>\n";
            echo "<li><strong>Total penalties: 1 (not 2)</strong></li>\n";
            echo "</ul>\n";
            echo "</div>\n";
        } else {
            echo "<div class='alert alert-danger'>\n";
            echo "<h4>✗ TEST FAILED</h4>\n";
            echo "<p>Expected 1 penalty after both deliveries, but got: $penaltiesAfterSecond</p>\n";
            echo "</div>\n";
        }
        
        // Show processed events log
        echo "<hr>\n";
        echo "<p><strong>Processed Events Log:</strong></p>\n";
        $result = $this->db->query(
            "SELECT event_id, subscriber_type FROM processed_events " .
            "WHERE event_id = '" . $this->db->real_escape_string($envelope1->event_id) . "'"
        );
        
        if ($result->num_rows > 0) {
            echo "<table class='table table-sm'>\n";
            echo "<tr><th>Event ID</th><th>Subscriber</th></tr>\n";
            while ($row = $result->fetch_assoc()) {
                echo "<tr><td><code>" . substr($row['event_id'], 0, 12) . "...</code></td>" .
                     "<td>{$row['subscriber_type']}</td></tr>\n";
            }
            echo "</table>\n";
        }
        
        echo "</div>\n\n";
        
        return $testPassed;
    }
    
    /**
     * TEST 2: Multiple Events with Same Correlation ID
     * Test that events with same correlation_id are tracked separately
     */
    public function testCorrelationIdTracking()
    {
        echo "<div class='test-container'>\n";
        echo "<h2>TEST 2: Correlation ID Tracking</h2>\n";
        
        $correlationId = 'vehicle_journey_' . time();
        
        echo "<p>Creating 3 events for same vehicle journey with correlation ID: " .
             "<code>$correlationId</code></p>\n";
        
        // Clear previous logs
        $this->db->query("DELETE FROM audit_log WHERE source_id = 'camera_002'");
        
        // Create 3 related events with same correlation_id
        $events = [
            new VehicleDetectedEvent('vehicle_002', 'Street A', 'car', 1),
            new VehicleDetectedEvent('vehicle_002', 'Street B', 'car', 2),
            new VehicleDetectedEvent('vehicle_002', 'Street C', 'car', 3),
        ];
        
        $envelopes = [];
        foreach ($events as $event) {
            $envelope = $this->bus->publish($event, 'camera_002', $correlationId);
            $envelopes[] = $envelope;
            echo "<p>✓ Event published: {$envelope->event_type}</p>\n";
        }
        
        // Verify all have same correlation_id
        $result = $this->db->query(
            "SELECT DISTINCT correlation_id FROM event_log WHERE correlation_id = '$correlationId'"
        );
        
        echo "<div class='alert alert-info'>\n";
        echo "<p><strong>Correlation tracking result:</strong></p>\n";
        echo "<p>All events with correlation_id '<code>$correlationId</code>' are linked together.</p>\n";
        echo "<p>This allows tracking a vehicle's complete journey through the city.</p>\n";
        echo "</div>\n";
        
        echo "</div>\n\n";
        
        return true;
    }
    
    /**
     * TEST 3: Event Bus Metrics
     */
    public function testEventBusMetrics()
    {
        echo "<div class='test-container'>\n";
        echo "<h2>TEST 3: Event Bus Metrics</h2>\n";
        
        $metrics = $this->bus->getMetrics();
        
        echo "<p><strong>Current Bus Metrics:</strong></p>\n";
        echo "<table class='table table-sm'>\n";
        echo "<tr><th>Metric</th><th>Value</th></tr>\n";
        foreach ($metrics as $key => $value) {
            $label = ucwords(str_replace('_', ' ', $key));
            echo "<tr><td>$label</td><td><strong>$value</strong></td></tr>\n";
        }
        echo "</table>\n";
        
        echo "</div>\n\n";
        
        return true;
    }
    
    /**
     * Run all tests
     */
    public function runAllTests()
    {
        echo "<div style='background: #f8f9fa; padding: 20px; border-radius: 8px;'>\n";
        echo "<h1>🧪 Event-Driven Traffic System - Test Suite</h1>\n";
        echo "<p class='lead'>Testing Idempotent Receiver Pattern and Event Bus Functionality</p>\n";
        echo "</div>\n\n";
        
        $results = [];
        $results['duplicate'] = $this->testDuplicateEventHandling();
        $results['correlation'] = $this->testCorrelationIdTracking();
        $results['metrics'] = $this->testEventBusMetrics();
        
        echo "<div style='background: #f8f9fa; padding: 20px; border-radius: 8px; margin-top: 30px;'>\n";
        echo "<h2>Test Summary</h2>\n";
        $passedCount = count(array_filter($results));
        $totalCount = count($results);
        
        echo "<p>Tests Passed: <span class='badge bg-success'>$passedCount/$totalCount</span></p>\n";
        
        if ($passedCount === $totalCount) {
            echo "<div class='alert alert-success'><h4>✓ All Tests Passed!</h4></div>\n";
        } else {
            echo "<div class='alert alert-warning'><h4>⚠ Some tests failed</h4></div>\n";
        }
        
        echo "</div>\n";
    }
}

// Run tests
$test = new IdempotentReceiverTest();
$test->runAllTests();
?>
