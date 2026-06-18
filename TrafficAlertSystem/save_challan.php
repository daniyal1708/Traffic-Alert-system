<?php
include 'db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: dashboard.php");
    exit;
}

$vehicle_number = mysqli_real_escape_string($conn, $_POST['vehicleNumber'] ?? '');
$brand = mysqli_real_escape_string($conn, $_POST['vehicleBrand'] ?? '');
$color = mysqli_real_escape_string($conn, $_POST['vehicleColor'] ?? '');
$violation_type = mysqli_real_escape_string($conn, $_POST['violationType'] ?? '');
$fine_amount = floatval($_POST['fineAmount'] ?? 0);
$payment_status = mysqli_real_escape_string($conn, $_POST['paymentStatus'] ?? 'Pending');
$challan_number = 'C' . str_pad(rand(1, 9999), 5, '0', STR_PAD_LEFT);

$default_snapshot = 'https://via.placeholder.com/280x180/0f172a/60a5fa?text=Violation+Snapshot';
$snapshot_url = $default_snapshot;

if (!empty($_FILES['snapshot']['name']) && $_FILES['snapshot']['error'] === UPLOAD_ERR_OK) {
    $uploadDir = 'uploads/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    $fileName = basename($_FILES['snapshot']['name']);
    $targetPath = $uploadDir . time() . '-' . preg_replace('/[^a-zA-Z0-9._-]/', '-', $fileName);
    if (move_uploaded_file($_FILES['snapshot']['tmp_name'], $targetPath)) {
        $snapshot_url = $targetPath;
    }
}

$sql = "INSERT INTO challans (challan_number, vehicle_number, brand, color, violation_type, fine_amount, payment_status, snapshot_url) VALUES ('$challan_number', '$vehicle_number', '$brand', '$color', '$violation_type', '$fine_amount', '$payment_status', '$snapshot_url')";

if (mysqli_query($conn, $sql)) {
    header("Location: dashboard.php?challansuccess=1");
} else {
    header("Location: dashboard.php?challanerror=1");
}
exit;
?>