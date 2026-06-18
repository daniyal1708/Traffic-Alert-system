<?php

include 'db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.html");
    exit;
}

$event_type = mysqli_real_escape_string($conn, $_POST['event_type'] ?? '');
$camera_id = mysqli_real_escape_string($conn, $_POST['camera_id'] ?? '');
$location_name = mysqli_real_escape_string($conn, $_POST['location_name'] ?? '');
$alert_message = mysqli_real_escape_string($conn, $_POST['alert_message'] ?? '');

$sql = "INSERT INTO alerts (event_type, camera_id, location_name, alert_message) VALUES ('$event_type', '$camera_id', '$location_name', '$alert_message')";
$isAjax = !empty($_POST['ajax']);

if (mysqli_query($conn, $sql)) {
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => true]);
    } else {
        header("Location: index.html?success=1");
    }
} else {
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => mysqli_error($conn)]);
    } else {
        header("Location: index.html?error=1");
    }
}
exit;

?>