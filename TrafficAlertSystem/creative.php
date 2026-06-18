<?php
// Creative page showing AI traffic insights and video resources.
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Creative Traffic Hub</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header class="site-header">
        <div class="brand-copy">
            <span>Creative Traffic Hub</span>
            <h1>AI Traffic Intelligence</h1>
            <p>Explore intelligent recommendations, live video insights, and smart road safety actions.</p>
        </div>
        <nav class="site-nav">
            <a class="ghost-button" href="dashboard_professional.php">Dashboard</a>
            <a class="ghost-button" href="index.html">Home</a>
            <a class="ghost-button" href="login.php">Login</a>
        </nav>
    </header>

    <main class="form-section">
        <section class="ai-panel">
            <h2>AI Traffic Summary</h2>
            <div class="ai-suggestion">
                <strong>Smart Forecast:</strong> Vehicles are expected to back up at the northern expressway by 18:30, so reroute lights and open emergency lanes now.
            </div>
            <div class="ai-suggestion">
                <strong>Energy Savings:</strong> Adaptive signal control can reduce idle time by 22% during peak hours, cutting emissions and improving flow.
            </div>
            <div class="ai-suggestion">
                <strong>Safety Alert:</strong> High-speed detections in the industrial zone are trending upward; activate speed cameras and warning displays.
            </div>
        </section>

        <section class="section-head">
            <h2>Traffic Video Intelligence</h2>
            <p class="muted">Watch live-inspired road safety and traffic management videos from leading smart city operations.</p>
        </section>

        <div class="video-gallery">
            <div class="video-card">
                <iframe src="https://www.youtube.com/embed/N0iF82vW6O8" title="Live traffic control" allowfullscreen></iframe>
                <p class="muted">Live traffic control center operations and dashboard intelligence.</p>
            </div>
            <div class="video-card">
                <iframe src="https://www.youtube.com/embed/viUq7Jo1Ww0" title="AI traffic management" allowfullscreen></iframe>
                <p class="muted">AI-powered traffic system demonstration and flow optimization.</p>
            </div>
            <div class="video-card">
                <iframe src="https://www.youtube.com/embed/YiB5sKp6PpA" title="Predictive traffic analysis" allowfullscreen></iframe>
                <p class="muted">Predictive analytics and congestion forecasting for urban mobility.</p>
            </div>
        </div>

        <section class="section-head" style="margin-top: 40px;">
            <h2>Functional Traffic Tools</h2>
            <p class="muted">Use these quick access cards to simulate workflows and review outputs.</p>
        </section>

        <div class="cards-section">
            <article class="card">
                <h3>Simulate Events</h3>
                <p>Generate realistic vehicle detection, speed violation, and congestion events using the simulator.</p>
                <a class="button" href="core/camera_simulator.php">Open Simulator</a>
            </article>
            <article class="card">
                <h3>Audit & Safety</h3>
                <p>Review event logs, audit trails, and system actions to verify traffic safety policies.</p>
                <a class="button" href="dashboard_professional.php">View Dashboard</a>
            </article>
            <article class="card">
                <h3>Live Alerts</h3>
                <p>Browse the latest traffic alerts and incident reports recorded by the system.</p>
                <a class="button" href="view_alerts.php">See Alerts</a>
            </article>
        </div>
    </main>
</body>
</html>
