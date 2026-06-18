<?php
/**
 * Professional Dashboard - Real-time Traffic Monitoring
 * 
 * Displays live traffic data, violations, congestion levels, and statistics
 * with professional animations and interactive features.
 */

require_once 'db.php';
require_once 'core/EventEnvelope.php';
require_once 'core/Events.php';

$events = [];
$statistics = [];
$penalties = [];

// Fetch recent events
$result = $conn->query(
    "SELECT * FROM event_log ORDER BY created_at DESC LIMIT 20"
);

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $events[] = $row;
    }
    $result->free();
}

// Fetch statistics
$result = $conn->query(
    "SELECT event_type, location, count FROM traffic_statistics ORDER BY created_at DESC LIMIT 10"
);

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $statistics[] = $row;
    }
    $result->free();
}

// Fetch recent penalties
$result = $conn->query(
    "SELECT * FROM penalties ORDER BY created_at DESC LIMIT 5"
);

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $penalties[] = $row;
    }
    $result->free();
}

// Get congestion status
$result = $conn->query(
    "SELECT intersection_id, location, congestion_level, vehicle_count FROM dashboard_congestion " .
    "WHERE status = 'ACTIVE' ORDER BY congestion_level DESC LIMIT 5"
);

$congestion = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $congestion[] = $row;
    }
    $result->free();
}

// Calculate metrics
$metricsQuery = $conn->query(
    "SELECT COUNT(*) as total_events FROM event_log"
);
$metrics = $metricsQuery->fetch_assoc();
$metricsQuery->free();

$violationsQuery = $conn->query(
    "SELECT COUNT(*) as total_violations FROM penalties"
);
$violations = $violationsQuery->fetch_assoc();
$violationsQuery->free();

$revenueQuery = $conn->query(
    "SELECT SUM(fine_amount) as total_revenue FROM penalties"
);
$revenue = $revenueQuery->fetch_assoc();
$revenueQuery->free();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Traffic Alert System - Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            background: linear-gradient(135deg, #0f0c29 0%, #302b63 50%, #24243e 100%);
            color: #fff;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
        }
        
        .dashboard-header {
            background: rgba(0, 0, 0, 0.4);
            backdrop-filter: blur(10px);
            padding: 30px 0;
            border-bottom: 2px solid rgba(255, 255, 255, 0.1);
            margin-bottom: 30px;
            animation: slideDown 0.5s ease-out;
        }
        
        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .metric-card {
            background: linear-gradient(135deg, rgba(100, 200, 255, 0.1), rgba(150, 100, 255, 0.1));
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 20px;
            transition: all 0.3s ease;
            animation: fadeInUp 0.6s ease-out;
            backdrop-filter: blur(10px);
        }
        
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .metric-card:hover {
            transform: translateY(-5px);
            border-color: rgba(255, 255, 255, 0.4);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
        }
        
        .metric-value {
            font-size: 2.5rem;
            font-weight: bold;
            background: linear-gradient(135deg, #64c8ff, #9664ff);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            animation: countUp 0.8s ease-out;
        }
        
        @keyframes countUp {
            from {
                opacity: 0;
                transform: scale(0.5);
            }
            to {
                opacity: 1;
                transform: scale(1);
            }
        }
        
        .metric-label {
            font-size: 0.95rem;
            color: rgba(255, 255, 255, 0.7);
            margin-top: 10px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .event-card {
            background: linear-gradient(135deg, rgba(50, 50, 100, 0.3), rgba(80, 60, 120, 0.3));
            border: 1px solid rgba(100, 200, 255, 0.3);
            border-radius: 12px;
            padding: 15px;
            margin-bottom: 15px;
            transition: all 0.3s ease;
            animation: slideInRight 0.5s ease-out;
        }
        
        @keyframes slideInRight {
            from {
                opacity: 0;
                transform: translateX(30px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }
        
        .event-card:hover {
            background: linear-gradient(135deg, rgba(50, 50, 100, 0.5), rgba(80, 60, 120, 0.5));
            border-color: rgba(100, 200, 255, 0.6);
            transform: translateX(5px);
        }
        
        .event-badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: bold;
            margin-right: 8px;
        }
        
        .badge-vehicle { background: rgba(100, 200, 255, 0.3); color: #64c8ff; border: 1px solid rgba(100, 200, 255, 0.5); }
        .badge-speed { background: rgba(255, 100, 100, 0.3); color: #ff6464; border: 1px solid rgba(255, 100, 100, 0.5); }
        .badge-congestion { background: rgba(255, 200, 100, 0.3); color: #ffc864; border: 1px solid rgba(255, 200, 100, 0.5); }
        .badge-cleared { background: rgba(100, 255, 100, 0.3); color: #64ff64; border: 1px solid rgba(100, 255, 100, 0.5); }
        
        .congestion-bar {
            background: linear-gradient(90deg, #4caf50, #ffc107, #ff5722);
            height: 8px;
            border-radius: 4px;
            overflow: hidden;
            margin-top: 8px;
        }
        
        .congestion-fill {
            background: linear-gradient(90deg, #4caf50, #ffc107);
            height: 100%;
            border-radius: 4px;
            transition: width 0.3s ease;
        }
        
        .section-header {
            font-size: 1.5rem;
            font-weight: bold;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid rgba(100, 200, 255, 0.3);
            animation: slideInLeft 0.5s ease-out;
        }
        
        @keyframes slideInLeft {
            from {
                opacity: 0;
                transform: translateX(-30px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }
        
        .pulse {
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.7; }
        }
        
        .live-indicator {
            display: inline-block;
            width: 12px;
            height: 12px;
            background: #4caf50;
            border-radius: 50%;
            margin-right: 8px;
            animation: pulse 1s infinite;
        }
        
        .stat-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 0;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .stat-row:last-child {
            border-bottom: none;
        }
        
        .navbar-custom {
            background: rgba(15, 12, 41, 0.9) !important;
            backdrop-filter: blur(10px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .action-button {
            background: linear-gradient(135deg, #667eea, #764ba2);
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            color: white;
            text-decoration: none;
            transition: all 0.3s ease;
            display: inline-block;
            margin: 5px;
        }
        
        .action-button:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(102, 126, 234, 0.4);
            color: white;
        }
        
        .refreshing {
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark navbar-custom sticky-top">
        <div class="container-fluid">
            <a class="navbar-brand fw-bold" href="#">
                <i class="fas fa-traffic-light"></i> Traffic Alert System
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link active" href="#">Dashboard</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="core/camera_simulator.php">Simulator</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="core/test_idempotent.php">Tests</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="creative.php">Creative Hub</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="logout.php">Logout</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Header -->
    <div class="dashboard-header">
        <div class="container-fluid">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <h1 class="mb-2">Real-Time Traffic Monitoring</h1>
                    <p class="text-muted">
                        <span class="live-indicator"></span>
                        Live System Status - Event-Driven Architecture
                    </p>
                </div>
                <div class="col-md-6 text-end">
                    <button class="action-button" onclick="location.reload()">
                        <i class="fas fa-sync"></i> Refresh
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div class="container-fluid" style="padding-bottom: 40px;">
        <!-- Key Metrics -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="metric-card">
                    <div class="metric-value"><?php echo $metrics['total_events'] ?? 0; ?></div>
                    <div class="metric-label">Total Events Processed</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="metric-card">
                    <div class="metric-value" style="color: #ff6464;"><?php echo $violations['total_violations'] ?? 0; ?></div>
                    <div class="metric-label">Speed Violations</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="metric-card">
                    <div class="metric-value" style="color: #ffc864;">Rs. <?php echo number_format($revenue['total_revenue'] ?? 0, 0); ?></div>
                    <div class="metric-label">Total Revenue</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="metric-card">
                    <div class="metric-value" style="color: #64ff64;"><?php echo count($congestion); ?></div>
                    <div class="metric-label">Active Congestion Points</div>
                </div>
            </div>
        </div>

        <div class="row mb-4">
            <div class="col-lg-8">
                <div class="ai-panel">
                    <h4>AI Traffic Insights</h4>
                    <div class="ai-suggestion">
                        <strong>Suggested Action:</strong> Increase green-light duration at high-congestion intersections in the next 10 minutes to reduce delay.
                    </div>
                    <div class="ai-suggestion">
                        <strong>Detected Pattern:</strong> Repeated speed violations on Expressway North near camera CAM 02. Recommend deploying an additional mobile checkpoint.
                    </div>
                    <div class="ai-suggestion">
                        <strong>Forecast:</strong> Traffic flow is expected to remain heavy for the next hour on Airport Road due to weather and ongoing events.
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="ai-panel">
                    <h4>Quick Actions</h4>
                    <p class="muted">Use the dashboard and simulator together to validate event handling.</p>
                    <ul style="list-style:none;padding-left:0;margin-top:16px;">
                        <li class="ai-suggestion"><strong>Run simulator:</strong> Generate congestion alerts.</li>
                        <li class="ai-suggestion"><strong>Review penalties:</strong> Confirm fines in the professional view.</li>
                        <li class="ai-suggestion"><strong>Monitor live metrics:</strong> Refresh every 5 seconds.</li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="row mb-4">
            <div class="col-12">
                <div class="section-header">
                    <i class="fas fa-video"></i> Traffic Video Gallery
                </div>
                <div class="video-gallery">
                    <div class="video-card">
                        <iframe src="https://www.youtube.com/embed/N0iF82vW6O8" title="Traffic intelligence" allowfullscreen></iframe>
                        <p class="muted">Intersection management and live monitoring</p>
                    </div>
                    <div class="video-card">
                        <iframe src="https://www.youtube.com/embed/viUq7Jo1Ww0" title="Smart traffic system" allowfullscreen></iframe>
                        <p class="muted">Smart city traffic control with AI routing</p>
                    </div>
                    <div class="video-card">
                        <iframe src="https://www.youtube.com/embed/YiB5sKp6PpA" title="Traffic flow prediction" allowfullscreen></iframe>
                        <p class="muted">Predictive analytics for peak-hour traffic</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Recent Events -->
            <div class="col-md-6">
                <div class="section-header">
                    <i class="fas fa-events"></i> Recent Events
                </div>
                <div style="max-height: 400px; overflow-y: auto;">
                    <?php if (empty($events)): ?>
                        <div class="alert alert-info">No events recorded yet</div>
                    <?php else: ?>
                        <?php foreach ($events as $event): ?>
                            <div class="event-card">
                                <div>
                                    <span class="event-badge badge-vehicle"><?php echo htmlspecialchars($event['event_type']); ?></span>
                                    <strong><?php echo htmlspecialchars($event['source_id']); ?></strong>
                                </div>
                                <div class="mt-2 text-muted small">
                                    <i class="fas fa-clock"></i> <?php echo htmlspecialchars($event['created_at']); ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Congestion Status -->
            <div class="col-md-6">
                <div class="section-header">
                    <i class="fas fa-exclamation-triangle"></i> Congestion Alerts
                </div>
                <div style="max-height: 400px; overflow-y: auto;">
                    <?php if (empty($congestion)): ?>
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle"></i> No active congestion points
                        </div>
                    <?php else: ?>
                        <?php foreach ($congestion as $c): ?>
                            <div class="event-card">
                                <div class="d-flex justify-content-between">
                                    <strong><?php echo htmlspecialchars($c['location']); ?></strong>
                                    <span class="badge bg-warning text-dark">Level <?php echo $c['congestion_level']; ?>/10</span>
                                </div>
                                <small class="text-muted">Vehicles: <?php echo $c['vehicle_count']; ?></small>
                                <div class="congestion-bar">
                                    <div class="congestion-fill" style="width: <?php echo ($c['congestion_level'] * 10); ?>%"></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="row mt-4">
            <!-- Recent Penalties -->
            <div class="col-md-6">
                <div class="section-header">
                    <i class="fas fa-receipt"></i> Recent Penalties
                </div>
                <div style="max-height: 400px; overflow-y: auto;">
                    <?php if (empty($penalties)): ?>
                        <div class="alert alert-info">No penalties issued</div>
                    <?php else: ?>
                        <?php foreach ($penalties as $p): ?>
                            <div class="event-card">
                                <div class="d-flex justify-content-between">
                                    <strong><?php echo htmlspecialchars($p['vehicle_number']); ?></strong>
                                    <span class="badge bg-danger">Rs. <?php echo number_format($p['fine_amount'], 0); ?></span>
                                </div>
                                <small class="text-muted">
                                    <i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($p['location']); ?>
                                </small>
                                <div class="mt-2 text-warning small">
                                    Speed: <?php echo $p['violation_speed']; ?> km/h (Limit: <?php echo $p['speed_limit']; ?> km/h)
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Statistics -->
            <div class="col-md-6">
                <div class="section-header">
                    <i class="fas fa-chart-bar"></i> Traffic Statistics
                </div>
                <div style="max-height: 400px; overflow-y: auto;">
                    <?php if (empty($statistics)): ?>
                        <div class="alert alert-info">No statistics available</div>
                    <?php else: ?>
                        <?php foreach ($statistics as $s): ?>
                            <div class="event-card">
                                <div class="stat-row">
                                    <div>
                                        <strong><?php echo htmlspecialchars($s['event_type']); ?></strong>
                                        <br><small class="text-muted"><?php echo htmlspecialchars($s['location']); ?></small>
                                    </div>
                                    <div class="text-right">
                                        <strong class="badge bg-primary"><?php echo $s['count']; ?></strong>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto-refresh every 5 seconds
        setTimeout(() => {
            location.reload();
        }, 5000);
    </script>
</body>
</html>
