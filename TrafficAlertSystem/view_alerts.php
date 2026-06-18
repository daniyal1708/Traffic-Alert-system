<?php

include 'db.php';

$alertQuery = "SELECT * FROM alerts ORDER BY created_at DESC LIMIT 20";
$result = mysqli_query($conn, $alertQuery);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Live Alerts</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>
    <header class="site-header">
        <div class="brand-copy">
            <span>Live Alert Feed</span>
            <h1>Traffic Event Logs</h1>
            <p>Most recent alerts stored in the database.</p>
        </div>
        <nav class="site-nav">
            <a href="index.html" class="ghost-button">Home</a>
            <a href="login.php" class="ghost-button">Officer Login</a>
        </nav>
    </header>

    <main class="cards-section">
        <?php if (mysqli_num_rows($result) > 0): ?>
            <?php while ($row = mysqli_fetch_assoc($result)): ?>
                <article class="card alert-card">
                    <h3><?php echo htmlspecialchars($row['event_type']); ?></h3>
                    <p><strong>Camera:</strong> <?php echo htmlspecialchars($row['camera_id']); ?></p>
                    <p><strong>Location:</strong> <?php echo htmlspecialchars($row['location_name']); ?></p>
                    <p><?php echo htmlspecialchars($row['alert_message']); ?></p>
                    <p class="alert-timestamp"><?php echo htmlspecialchars($row['created_at']); ?></p>
                </article>
            <?php endwhile; ?>
        <?php else: ?>
            <article class="card">
                <h3>No Alerts Found</h3>
                <p>There are no alerts in the database yet. Use the homepage form to add one.</p>
            </article>
        <?php endif; ?>
    </main>
</body>

</html>