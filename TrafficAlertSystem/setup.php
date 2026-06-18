<?php
$host = 'localhost';
$user = 'root';
$password = '';
$database = 'traffic_system';

$success = '';
$error = '';

$conn = mysqli_connect($host, $user, $password);
if (!$conn) {
    $error = 'MySQL connection failed: ' . mysqli_connect_error();
} else {
    $needsSetup = true;
    if (mysqli_query($conn, "USE `$database`")) {
        $tables = mysqli_query($conn, "SHOW TABLES LIKE 'users'");
        if ($tables && mysqli_num_rows($tables) > 0) {
            $needsSetup = false;
        }
    }

    if ($needsSetup) {
        $sql = file_get_contents(__DIR__ . '/init_db.sql');
        if ($sql === false) {
            $error = 'Could not read init_db.sql';
        } else {
            if (mysqli_multi_query($conn, $sql)) {
                do {
                    if ($result = mysqli_store_result($conn)) {
                        mysqli_free_result($result);
                    }
                } while (mysqli_next_result($conn));
                $success = 'Database initialized successfully. ';

                require_once __DIR__ . '/core/schema.php';
                createTables($conn);
                $success .= 'Event system tables are now created. You can now visit <a href="dashboard_professional.php">dashboard_professional.php</a>.';
            } else {
                $error = 'Database initialization failed: ' . mysqli_error($conn);
            }
        }
    } else {
        require_once __DIR__ . '/core/schema.php';
        createTables($conn);
        $success = 'Database is already initialized. Event system tables were created/verified. You can <a href="login.php">login</a> now.';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TrafficAlertSystem Setup</title>
    <style>
        body { font-family: Arial, sans-serif; background: #0f172a; color: #e2e8f0; margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 20px; }
        .box { background: rgba(15,23,42,0.95); border: 1px solid rgba(148,163,184,0.18); border-radius: 20px; padding: 28px; max-width: 600px; width: 100%; }
        h1 { margin-top: 0; color: #7dd3fc; }
        p { line-height: 1.7; }
        .success { color: #86efac; }
        .error { color: #fecaca; }
        a { color: #38bdf8; }
    </style>
</head>
<body>
    <div class="box">
        <h1>TrafficAlertSystem Setup</h1>
        <?php if (!empty($success)): ?>
            <p class="success"><?php echo $success; ?></p>
        <?php elseif (!empty($error)): ?>
            <p class="error"><?php echo htmlspecialchars($error); ?></p>
        <?php else: ?>
            <p>Click the button below to initialize the database.</p>
            <form method="POST">
                <button type="submit" style="font-size:1rem;padding:12px 20px;border-radius:999px;border:none;background:#38bdf8;color:#0f172a;cursor:pointer;">Initialize Database</button>
            </form>
        <?php endif; ?>
    </div>
</body>
</html>