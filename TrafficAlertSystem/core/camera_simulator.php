<?php
/**
 * Camera Simulator - Generate realistic traffic events for testing
 * 
 * This script simulates multiple traffic cameras detecting vehicles,
 * speed violations, and congestion conditions.
 */

require_once '../db.php';
require_once 'EventEnvelope.php';
require_once 'Events.php';
require_once 'IEventSubscriber.php';
require_once 'Services.php';
require_once 'EventBus.php';

class CameraSimulator
{
    private EventBus $bus;
    private AlertService $alertService;
    private LoggingService $loggingService;
    private DashboardService $dashboardService;
    private ReportingService $reportingService;
    private mysqli $db;
    
    private array $locations = [
        'Main Street',
        'Park Avenue',
        'Downtown Junction',
        'Highway Exit 5',
        'Airport Road',
        'Mall District',
        'Residential Zone A',
        'Industrial Area'
    ];
    
    private array $cameras = [
        'CAM-001', 'CAM-002', 'CAM-003', 'CAM-004',
        'CAM-005', 'CAM-006', 'CAM-007', 'CAM-008'
    ];
    
    public function __construct()
    {
        global $conn;
        $this->db = $conn;
        
        // Initialize event bus
        $this->bus = new EventBus($this->db, 10000);
        
        // Initialize all services
        $this->alertService = new AlertService($this->db);
        $this->loggingService = new LoggingService($this->db);
        $this->dashboardService = new DashboardService($this->db);
        $this->reportingService = new ReportingService($this->db);
        
        // Subscribe services to events
        $this->bus->subscribe('SpeedViolationEvent', $this->alertService);
        $this->bus->subscribe('VehicleDetectedEvent', $this->loggingService);
        $this->bus->subscribe('SpeedViolationEvent', $this->loggingService);
        $this->bus->subscribe('CongestionAlertEvent', $this->loggingService);
        $this->bus->subscribe('TrafficClearedEvent', $this->loggingService);
        
        $this->bus->subscribe('VehicleDetectedEvent', $this->dashboardService);
        $this->bus->subscribe('CongestionAlertEvent', $this->dashboardService);
        $this->bus->subscribe('TrafficClearedEvent', $this->dashboardService);
        
        $this->bus->subscribe('VehicleDetectedEvent', $this->reportingService);
    }
    
    /**
     * Generate a random vehicle
     */
    private function generateVehicle(): array
    {
        $types = ['car', 'truck', 'motorcycle', 'bus', 'van'];
        $letters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $numbers = '0123456789';
        
        $plateNumber = '';
        for ($i = 0; $i < 3; $i++) {
            $plateNumber .= $letters[rand(0, 25)];
        }
        $plateNumber .= '-';
        for ($i = 0; $i < 4; $i++) {
            $plateNumber .= $numbers[rand(0, 9)];
        }
        
        return [
            'id' => 'VEH_' . uniqid(),
            'type' => $types[array_rand($types)],
            'number' => $plateNumber
        ];
    }
    
    /**
     * Simulate vehicle detection event
     */
    public function simulateVehicleDetection(): array
    {
        $vehicle = $this->generateVehicle();
        $location = $this->locations[array_rand($this->locations)];
        $camera = $this->cameras[array_rand($this->cameras)];
        
        $event = new VehicleDetectedEvent(
            $vehicle['id'],
            $location,
            $vehicle['type'],
            rand(1, 4)
        );
        
        $envelope = $this->bus->publish($event, $camera);
        
        return [
            'type' => 'VehicleDetected',
            'vehicle_number' => $vehicle['number'],
            'location' => $location,
            'vehicle_type' => $vehicle['type'],
            'camera' => $camera,
            'envelope' => $envelope
        ];
    }
    
    /**
     * Simulate speed violation event
     */
    public function simulateSpeedViolation(): array
    {
        $vehicle = $this->generateVehicle();
        $location = $this->locations[array_rand($this->locations)];
        $camera = $this->cameras[array_rand($this->cameras)];
        
        $speedLimit = rand(40, 80);
        $recordedSpeed = $speedLimit + rand(10, 50);  // Always exceeding
        
        $event = new SpeedViolationEvent(
            'VEH_' . uniqid(),
            $location,
            $recordedSpeed,
            $speedLimit,
            $vehicle['number']
        );
        
        $envelope = $this->bus->publish($event, $camera);
        
        return [
            'type' => 'SpeedViolation',
            'vehicle_number' => $vehicle['number'],
            'location' => $location,
            'speed' => $recordedSpeed,
            'limit' => $speedLimit,
            'violation' => $recordedSpeed - $speedLimit,
            'camera' => $camera,
            'envelope' => $envelope
        ];
    }
    
    /**
     * Simulate congestion alert event
     */
    public function simulateCongestion(): array
    {
        $location = $this->locations[array_rand($this->locations)];
        $camera = $this->cameras[array_rand($this->cameras)];
        
        $vehicleCount = rand(20, 150);
        $congestionLevel = min(10, ceil($vehicleCount / 15));
        
        $event = new CongestionAlertEvent(
            'INT_' . uniqid(),
            $location,
            $vehicleCount,
            $congestionLevel,
            'BUILDING'
        );
        
        $envelope = $this->bus->publish($event, $camera);
        
        return [
            'type' => 'CongestionAlert',
            'location' => $location,
            'vehicle_count' => $vehicleCount,
            'congestion_level' => $congestionLevel,
            'camera' => $camera,
            'envelope' => $envelope
        ];
    }
    
    /**
     * Simulate traffic clearing event
     */
    public function simulateTrafficCleared(): array
    {
        $location = $this->locations[array_rand($this->locations)];
        $camera = $this->cameras[array_rand($this->cameras)];
        
        $event = new TrafficClearedEvent(
            'INT_' . uniqid(),
            $location,
            rand(5, 20),
            rand(300, 1800)
        );
        
        $envelope = $this->bus->publish($event, $camera);
        
        return [
            'type' => 'TrafficCleared',
            'location' => $location,
            'camera' => $camera,
            'envelope' => $envelope
        ];
    }
    
    /**
     * Get event bus metrics
     */
    public function getMetrics(): array
    {
        return $this->bus->getMetrics();
    }
}

// Handle different actions
$action = $_GET['action'] ?? '';
$simulator = new CameraSimulator();

if ($action === 'generate') {
    $count = (int)($_GET['count'] ?? 1);
    $type = $_GET['type'] ?? 'mixed';
    
    $results = [];
    
    for ($i = 0; $i < $count; $i++) {
        if ($type === 'vehicle') {
            $results[] = $simulator->simulateVehicleDetection();
        } elseif ($type === 'speed') {
            $results[] = $simulator->simulateSpeedViolation();
        } elseif ($type === 'congestion') {
            $results[] = $simulator->simulateCongestion();
        } elseif ($type === 'cleared') {
            $results[] = $simulator->simulateTrafficCleared();
        } else {
            // Random mix
            $rand = rand(1, 4);
            if ($rand === 1) {
                $results[] = $simulator->simulateVehicleDetection();
            } elseif ($rand === 2) {
                $results[] = $simulator->simulateSpeedViolation();
            } elseif ($rand === 3) {
                $results[] = $simulator->simulateCongestion();
            } else {
                $results[] = $simulator->simulateTrafficCleared();
            }
        }
    }
    
    header('Content-Type: application/json');
    echo json_encode($results, JSON_PRETTY_PRINT);
    exit;
}

if ($action === 'metrics') {
    header('Content-Type: application/json');
    echo json_encode($simulator->getMetrics(), JSON_PRETTY_PRINT);
    exit;
}

// Display the simulator interface
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Camera Simulator - Traffic Alert System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 20px; }
        .simulator-container { background: white; border-radius: 12px; padding: 30px; box-shadow: 0 10px 40px rgba(0,0,0,0.3); }
        .event-badge { display: inline-block; padding: 8px 12px; border-radius: 6px; margin: 5px; }
        .vehicle { background: #e7f3ff; color: #0056b3; }
        .speed { background: #ffebee; color: #b71c1c; }
        .congestion { background: #fff3e0; color: #e65100; }
        .cleared { background: #e8f5e9; color: #2e7d32; }
        .metrics-card { background: #f8f9fa; padding: 15px; border-radius: 8px; margin-top: 10px; }
    </style>
</head>
<body>
<div class="container-fluid">
    <div class="simulator-container">
        <h1 class="mb-4">🚦 Camera Simulator</h1>
        <p class="text-muted">Generate realistic traffic events for testing the event-driven system</p>
        
        <div class="row">
            <div class="col-md-6">
                <h5>Generate Events</h5>
                <div class="mb-3">
                    <label class="form-label">Event Type</label>
                    <select id="eventType" class="form-select">
                        <option value="mixed">Mixed (Random)</option>
                        <option value="vehicle">Vehicle Detection</option>
                        <option value="speed">Speed Violation</option>
                        <option value="congestion">Congestion Alert</option>
                        <option value="cleared">Traffic Cleared</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Number of Events</label>
                    <input type="number" id="eventCount" class="form-control" value="5" min="1" max="100">
                </div>
                <button class="btn btn-primary" onclick="generateEvents()">Generate Events</button>
            </div>
            
            <div class="col-md-6">
                <h5>Quick Actions</h5>
                <button class="btn btn-danger btn-sm mb-2" onclick="generateEvents(1, 'speed')">Simulate Speed Violation</button>
                <button class="btn btn-warning btn-sm mb-2" onclick="generateEvents(3, 'congestion')">Simulate Congestion</button>
                <button class="btn btn-info btn-sm mb-2" onclick="loadMetrics()">Refresh Metrics</button>
            </div>
        </div>
        
        <div id="results" class="mt-4"></div>
        
        <div id="metrics" class="mt-4">
            <h5>Bus Metrics</h5>
            <div class="metrics-card" id="metricsContent">Loading...</div>
        </div>
    </div>
</div>

<script>
function generateEvents(count = null, type = null) {
    count = count || parseInt(document.getElementById('eventCount').value);
    type = type || document.getElementById('eventType').value;
    
    const resultsDiv = document.getElementById('results');
    resultsDiv.innerHTML = '<div class="spinner-border" role="status"><span class="visually-hidden">Loading...</span></div>';
    
    fetch(`camera_simulator.php?action=generate&count=${count}&type=${type}`)
        .then(r => r.json())
        .then(data => {
            let html = `<h5>Generated ${data.length} Event(s)</h5>`;
            data.forEach(event => {
                const badgeClass = {
                    'VehicleDetected': 'vehicle',
                    'SpeedViolation': 'speed',
                    'CongestionAlert': 'congestion',
                    'TrafficCleared': 'cleared'
                }[event.type] || '';
                
                html += `
                    <div class="alert alert-info">
                        <span class="event-badge ${badgeClass}">${event.type}</span>
                        <strong>${event.location}</strong>
                        ${event.vehicle_number ? `- Vehicle: ${event.vehicle_number}` : ''}
                        ${event.speed ? `- Speed: ${event.speed}/${event.limit} km/h` : ''}
                        ${event.congestion_level ? `- Level: ${event.congestion_level}/10` : ''}
                        <br><small class="text-muted">Camera: ${event.camera}, Event ID: ${event.envelope.event_id.substring(0, 8)}...</small>
                    </div>
                `;
            });
            resultsDiv.innerHTML = html;
            loadMetrics();
        });
}

function loadMetrics() {
    fetch('camera_simulator.php?action=metrics')
        .then(r => r.json())
        .then(data => {
            let html = '<table class="table table-sm"><tr><th>Metric</th><th>Value</th></tr>';
            for (const [key, value] of Object.entries(data)) {
                html += `<tr><td>${key.replace(/_/g, ' ')}</td><td><strong>${value}</strong></td></tr>`;
            }
            html += '</table>';
            document.getElementById('metricsContent').innerHTML = html;
        });
}

// Load metrics on page load
document.addEventListener('DOMContentLoaded', loadMetrics);
</script>
</body>
</html>
