<?php
/**
 * System Initialization & Setup
 * Creates all database tables and initializes the event-driven system
 */

require_once '../db.php';
require_once 'EventEnvelope.php';
require_once 'Events.php';
require_once 'IEventSubscriber.php';
require_once 'Services.php';
require_once 'EventBus.php';
require_once 'schema.php';

$setup_complete = false;
$messages = [];

if ($_GET['action'] === 'init') {
    // Initialize system
    try {
        // Create tables
        createTables($conn);
        
        // Initialize EventBus
        $bus = new EventBus($conn, 10000);
        
        // Initialize services
        $alertService = new AlertService($conn);
        $loggingService = new LoggingService($conn);
        $dashboardService = new DashboardService($conn);
        $reportingService = new ReportingService($conn);
        
        // Subscribe services
        $bus->subscribe('SpeedViolationEvent', $alertService);
        $bus->subscribe('VehicleDetectedEvent', $loggingService);
        $bus->subscribe('SpeedViolationEvent', $loggingService);
        $bus->subscribe('CongestionAlertEvent', $loggingService);
        $bus->subscribe('TrafficClearedEvent', $loggingService);
        
        $bus->subscribe('VehicleDetectedEvent', $dashboardService);
        $bus->subscribe('CongestionAlertEvent', $dashboardService);
        $bus->subscribe('TrafficClearedEvent', $dashboardService);
        
        $bus->subscribe('VehicleDetectedEvent', $reportingService);
        
        $setup_complete = true;
        $messages[] = "✓ Database tables created";
        $messages[] = "✓ Event Bus initialized";
        $messages[] = "✓ Services registered";
        $messages[] = "✓ System ready for operation";
        
    } catch (Exception $e) {
        $messages[] = "✗ Error: " . $e->getMessage();
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Initialization - Traffic Alert System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .setup-container {
            background: white;
            border-radius: 15px;
            padding: 40px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            max-width: 600px;
            width: 100%;
        }
        
        .setup-header {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .setup-header h1 {
            color: #667eea;
            margin-bottom: 10px;
        }
        
        .step {
            padding: 20px;
            margin-bottom: 20px;
            border-left: 4px solid #667eea;
            background: #f8f9fa;
            border-radius: 8px;
        }
        
        .step h4 {
            color: #667eea;
            margin-bottom: 10px;
        }
        
        .button-group {
            display: flex;
            gap: 10px;
            justify-content: center;
            margin-top: 30px;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea, #764ba2);
            border: none;
            padding: 12px 30px;
            font-size: 16px;
        }
        
        .btn-primary:hover {
            background: linear-gradient(135deg, #764ba2, #667eea);
            color: white;
        }
        
        .success-message {
            display: none;
            margin-top: 20px;
        }
        
        .alert {
            margin-bottom: 10px;
        }
    </style>
</head>
<body>
    <div class="setup-container">
        <div class="setup-header">
            <h1><i class="fas fa-traffic-light"></i> Traffic Alert System</h1>
            <p class="text-muted">Event-Driven Architecture Setup</p>
        </div>

        <?php if (!$setup_complete): ?>
            <div class="step">
                <h4><i class="fas fa-database"></i> Step 1: Initialize Database</h4>
                <p>This will create all necessary tables and initialize the event-driven system.</p>
                <button class="btn btn-primary w-100" onclick="startSetup()">
                    <i class="fas fa-cog"></i> Initialize System
                </button>
            </div>

            <div class="step">
                <h4><i class="fas fa-flask"></i> Step 2: Test the System</h4>
                <p>After initialization, you can generate test events and verify the system works correctly.</p>
                <div class="button-group">
                    <a href="camera_simulator.php" class="btn btn-outline-primary">Camera Simulator</a>
                    <a href="test_idempotent.php" class="btn btn-outline-primary">Run Tests</a>
                </div>
            </div>

            <div class="step">
                <h4><i class="fas fa-chart-line"></i> Step 3: Monitor System</h4>
                <p>View live metrics and events in the professional dashboard.</p>
                <a href="../dashboard_professional.php" class="btn btn-outline-primary w-100">
                    <i class="fas fa-tachometer-alt"></i> Open Dashboard
                </a>
            </div>
        <?php else: ?>
            <div class="success-message" style="display: block;">
                <div class="alert alert-success">
                    <h5><i class="fas fa-check-circle"></i> System Initialized Successfully!</h5>
                </div>
                
                <?php foreach ($messages as $msg): ?>
                    <div class="alert alert-info">
                        <?php echo htmlspecialchars($msg); ?>
                    </div>
                <?php endforeach; ?>
                
                <div class="button-group">
                    <a href="camera_simulator.php" class="btn btn-primary">
                        <i class="fas fa-flask"></i> Generator
                    </a>
                    <a href="test_idempotent.php" class="btn btn-primary">
                        <i class="fas fa-vial"></i> Tests
                    </a>
                    <a href="../dashboard_professional.php" class="btn btn-primary">
                        <i class="fas fa-chart-line"></i> Dashboard
                    </a>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <script>
        function startSetup() {
            const btn = event.target;
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Initializing...';
            
            fetch('init_system.php?action=init')
                .then(r => r.text())
                .then(() => {
                    window.location.reload();
                });
        }
    </script>
</body>
</html>
