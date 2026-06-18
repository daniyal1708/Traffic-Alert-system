<?php
session_start();
mysqli_report(MYSQLI_REPORT_OFF);
include 'db.php';

$error = '';
$setupNeeded = false;

// Verify the users table exists before login attempts
$tableCheck = mysqli_query($conn, "SHOW TABLES LIKE 'users'");
if ($tableCheck === false || mysqli_num_rows($tableCheck) === 0) {
    $setupNeeded = true;
}

if ($setupNeeded) {
    header('Location: setup.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = mysqli_real_escape_string($conn, $_POST['username'] ?? '');
    $password = mysqli_real_escape_string($conn, $_POST['password'] ?? '');

    $query = "SELECT * FROM users WHERE username = '$username' LIMIT 1";
    $result = mysqli_query($conn, $query);

    if ($result && mysqli_num_rows($result) === 1) {
        $user = mysqli_fetch_assoc($result);
        if ($password === $user['password']) {
            $_SESSION['user'] = $user['username'];
            header('Location: dashboard.php');
            exit;
        }
    }
    $error = 'Invalid username or password.';
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Traffic Officer Login</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>

<body data-page="login">
    <div id="messageBox"></div>
    <div class="login-shell">
        <div class="login-panel">
            <div class="login-brand">
                <span>Secure Access</span>
                <h1>Officer Login</h1>
                <p>Sign in to monitor live feeds, detect violations, and issue challans.</p>
            </div>
            <?php if (!empty($setupNeeded)): ?>
                <div class="error-message">The application is not fully set up yet. Please run <a href="setup.php">setup.php</a> to initialize the database.</div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="error-message"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            <form id="phpLoginForm" class="login-form" method="POST" action="login.php">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" placeholder="Traffic Officer" required>

                <label for="password">Password</label>
                <input type="password" id="password" name="password" placeholder="Enter password" required>

                <button type="submit" class="button">Login</button>
                <p class="login-note">Demo credentials: <strong>traffic</strong> / <strong>secure123</strong></p>
            </form>
        </div>
    </div>

    <script src="script.js"></script>
</body>

</html>