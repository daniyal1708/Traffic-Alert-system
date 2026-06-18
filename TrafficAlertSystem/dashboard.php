<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}

$feeds = mysqli_query($conn, "SELECT * FROM feeds ORDER BY id");
$latestAlert = mysqli_query($conn, "SELECT * FROM alerts ORDER BY created_at DESC LIMIT 1");
$challans = mysqli_query($conn, "SELECT * FROM challans ORDER BY created_at DESC LIMIT 8");
$total_alerts = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM alerts"));
$pending_challans = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM challans WHERE payment_status='Pending'"));
$feed_count = mysqli_num_rows($feeds);

// Local traffic assets (drop your Desktop Traffic folder contents here)
$assetImgDir = __DIR__ . '/traffic_assets/images';
$assetVidDir = __DIR__ . '/traffic_assets/videos';

function _getRandomAsset($dir, $extensions = []) {
    if (!is_dir($dir)) return '';
    $all = scandir($dir);
    $files = array_values(array_filter($all, function($f) use ($dir, $extensions){
        if (in_array($f, ['.', '..'])) return false;
        $ext = strtolower(pathinfo($f, PATHINFO_EXTENSION));
        if (count($extensions) && !in_array($ext, $extensions)) return false;
        return is_file($dir . '/' . $f);
    }));
    if (empty($files)) return '';
    shuffle($files);
    return $files[0];
}

function _getAssetList($dir, $relativePath, $extensions = []) {
    if (!is_dir($dir)) return [];
    $all = scandir($dir);
    $files = array_values(array_filter($all, function($f) use ($dir, $extensions) {
        if (in_array($f, ['.', '..'])) return false;
        $ext = strtolower(pathinfo($f, PATHINFO_EXTENSION));
        if (count($extensions) && !in_array($ext, $extensions)) return false;
        return is_file($dir . '/' . $f);
    }));
    sort($files);
    return array_map(function($file) use ($relativePath) {
        return _assetUrl($relativePath . '/' . $file);
    }, $files);
}

function _assetUrl($relativePath) {
    // Return a web-relative path for files placed under the project folder.
    // Encode each path segment to handle spaces and special characters in file names.
    $normalized = str_replace('\\', '/', $relativePath);
    $segments = explode('/', trim($normalized, '/'));
    $encoded = array_map('rawurlencode', $segments);
    return implode('/', $encoded);
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Traffic Control Dashboard</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>

<body data-page="dashboard">
    <div id="messageBox"></div>
    <header class="dashboard-header">
        <div class="dashboard-brand">
            <h1>Traffic Control Dashboard</h1>
            <p>Welcome back, <?php echo htmlspecialchars($_SESSION['user']); ?>. Manage feeds, alerts, and challans from one central console.</p>
        </div>
        <div class="dashboard-actions">
            <a href="index.html" class="ghost-button">Home</a>
            <a href="view_alerts.php" class="ghost-button">Live Alerts</a>
            <a href="creative.php" class="ghost-button">Creative Hub</a>
            <button class="button secondary" onclick="logout()">Logout</button>
        </div>
    </header>

    <section class="dashboard-top">
        <div class="summary-card">
            <span class="summary-label">Total Cameras</span>
            <strong><?php echo $feed_count; ?></strong>
        </div>
        <div class="summary-card">
            <span class="summary-label">Active Alerts</span>
            <strong><?php echo $total_alerts; ?></strong>
        </div>
        <div class="summary-card">
            <span class="summary-label">Pending Challans</span>
            <strong><?php echo $pending_challans; ?></strong>
        </div>
    </section>

    <main class="dashboard-grid">
        <section class="panel feed-panel">
            <div class="panel-head">
                <div>
                    <h2>Camera Feeds</h2>
                    <p>Review current footage and detect violations instantly.</p>
                </div>
                <span class="live-badge">Live</span>
            </div>

            <div class="feed-list">
                <?php
                    $trafficVideoFiles = _getAssetList(__DIR__ . '/Traffic', 'Traffic', ['mp4','webm','ogg']);
                    if (empty($trafficVideoFiles)) {
                        $trafficVideoFiles = _getAssetList(__DIR__ . '/traffic_assets/videos', 'traffic_assets/videos', ['mp4','webm','ogg']);
                    }
                    $feedIndex = 0;
                ?>
                <?php while ($feed = mysqli_fetch_assoc($feeds)): ?>
                    <?php
                        // Determine feed media: use Traffic folder videos first to simulate live cameras.
                        $mediaSrc = '';
                        $mediaType = 'image';
                        if (!empty($trafficVideoFiles)) {
                            $mediaSrc = $trafficVideoFiles[$feedIndex % count($trafficVideoFiles)];
                            $mediaType = 'video';
                        } elseif (!empty($feed['snapshot_url'])) {
                            $mediaSrc = $feed['snapshot_url'];
                            if (preg_match('/\.(mp4|webm|ogg)$/i', $mediaSrc)) {
                                $mediaType = 'video';
                            }
                        }
                        if (empty($mediaSrc)) {
                            // fall back to images from several candidate locations
                            $img = _getRandomAsset($assetImgDir, ['jpg','jpeg','png','webp','gif']);
                            if (!$img) {
                                $img = _getRandomAsset(__DIR__ . '/traffic_assets', ['jpg','jpeg','png','webp','gif']);
                            }
                            if (!$img) {
                                $img = _getRandomAsset(__DIR__ . '/Traffic/images', ['jpg','jpeg','png','webp','gif']);
                            }
                            if (!$img) {
                                $img = _getRandomAsset(__DIR__ . '/Traffic', ['jpg','jpeg','png','webp','gif']);
                            }
                            if ($img) {
                                if (file_exists(__DIR__ . '/traffic_assets/images/' . $img)) {
                                    $mediaSrc = _assetUrl('traffic_assets/images/' . $img);
                                } elseif (file_exists(__DIR__ . '/traffic_assets/' . $img)) {
                                    $mediaSrc = _assetUrl('traffic_assets/' . $img);
                                } elseif (file_exists(__DIR__ . '/Traffic/images/' . $img)) {
                                    $mediaSrc = _assetUrl('Traffic/images/' . $img);
                                } elseif (file_exists(__DIR__ . '/Traffic/' . $img)) {
                                    $mediaSrc = _assetUrl('Traffic/' . $img);
                                } else {
                                    $mediaSrc = _assetUrl('traffic_assets/images/' . $img);
                                }
                                $mediaType = 'image';
                            }
                        }
                        $feedIndex++;
                    ?>
                    <article class="feed-card">
                        <div class="video-placeholder">
                            <?php if ($mediaType === 'video'): ?>
                                <?php
                                    $ext = strtolower(pathinfo(parse_url($mediaSrc, PHP_URL_PATH), PATHINFO_EXTENSION));
                                    $mime = 'video/mp4';
                                    if ($ext === 'webm') $mime = 'video/webm';
                                    if ($ext === 'ogv' || $ext === 'ogg') $mime = 'video/ogg';
                                ?>
                                <video id="feed-video-<?php echo $feedIndex; ?>" class="feed-thumb" data-autoplay muted loop playsinline preload="metadata">
                                    <source src="<?php echo htmlspecialchars($mediaSrc); ?>" type="<?php echo $mime; ?>">
                                </video>
                            <?php else: ?>
                                <img src="<?php echo htmlspecialchars($mediaSrc); ?>" alt="<?php echo htmlspecialchars($feed['camera_code']); ?>" class="feed-thumb">
                            <?php endif; ?>
                            <div class="placeholder-overlay"></div>
                            <div class="placeholder-text"><?php echo htmlspecialchars($feed['camera_code']); ?></div>
                        </div>
                        <div class="feed-copy">
                            <strong><?php echo htmlspecialchars($feed['location']); ?></strong>
                            <p><?php echo htmlspecialchars($feed['description']); ?></p>
                        </div>
                        <div class="feed-actions">
                            <button type="button" class="ghost-button view-video-btn">View</button>
                            <button type="button" class="button detect-btn" data-feed="<?php echo htmlspecialchars($feed['camera_code']); ?>" data-location="<?php echo htmlspecialchars($feed['location']); ?>">Detect Violation</button>
                        </div>
                    </article>
                <?php endwhile; ?>
            </div>
        </section>

        <section class="panel details-panel">
            <div class="panel-head">
                <div>
                    <h2>Violation Details</h2>
                    <p>Track vehicle data, emergency alerts, and payment progress.</p>
                </div>
            </div>

            <div class="incident-card">
                <span class="status-label">Latest Violation</span>
                <?php if ($row = mysqli_fetch_assoc($latestAlert)): ?>
                    <div class="incident-grid">
                        <div>
                            <strong>Event</strong>
                            <p><?php echo htmlspecialchars($row['event_type']); ?></p>
                        </div>
                        <div>
                            <strong>Camera</strong>
                            <p><?php echo htmlspecialchars($row['camera_id']); ?></p>
                        </div>
                        <div>
                            <strong>Location</strong>
                            <p><?php echo htmlspecialchars($row['location_name']); ?></p>
                        </div>
                        <div>
                            <strong>Time</strong>
                            <p><?php echo htmlspecialchars($row['created_at']); ?></p>
                        </div>
                    </div>
                <?php else: ?>
                    <p>No alerts available yet.</p>
                <?php endif; ?>
            </div>

            <div class="alert-row">
                <span class="alert-chip emergency">Emergency</span>
                <span class="alert-chip vvip">VVIP Movement</span>
                <span class="alert-chip info">Speed Violation</span>
            </div>

            <div class="challan-block">
                <div class="section-head">
                    <h3>Challan Summary</h3>
                    <p>Review recent citation records and payment status.</p>
                </div>
                <div class="table-scroll">
                    <table class="challan-table">
                        <thead>
                            <tr>
                                <th>Challan #</th>
                                <th>Vehicle</th>
                                <th>Amount</th>
                                <th>Status</th>
                                <th>Snapshot</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                                $challanIndex = 0;
                                $trafficChallanImages = _getAssetList(__DIR__ . '/Traffic', 'Traffic', ['jpg','jpeg','png','webp','gif']);
                                if (empty($trafficChallanImages)) {
                                    $trafficChallanImages = _getAssetList(__DIR__ . '/traffic_assets/images', 'traffic_assets/images', ['jpg','jpeg','png','webp','gif']);
                                }
                            ?>
                            <?php while ($challan = mysqli_fetch_assoc($challans)): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($challan['challan_number']); ?></td>
                                    <td><?php echo htmlspecialchars($challan['vehicle_number']); ?></td>
                                    <td>₨ <?php echo htmlspecialchars($challan['fine_amount']); ?></td>
                                    <td><span class="status-badge <?php echo strtolower($challan['payment_status']); ?>"><?php echo htmlspecialchars($challan['payment_status']); ?></span></td>
                                    <td>
                                        <?php
                                            $challanImg = '';
                                            if (!empty($trafficChallanImages)) {
                                                $challanImg = $trafficChallanImages[$challanIndex % count($trafficChallanImages)];
                                            }
                                            if (empty($challanImg) && !empty($challan['snapshot_url'])) {
                                                $challanImg = $challan['snapshot_url'];
                                            }
                                            $challanIndex++;
                                        ?>
                                        <?php if ($challanImg): ?>
                                            <img class="challan-image" src="<?php echo htmlspecialchars($challanImg); ?>" alt="Violation snapshot">
                                        <?php else: ?>
                                            <div class="challan-image" style="display:flex;align-items:center;justify-content:center;color:#94a3b8;font-size:0.85rem;background:rgba(255,255,255,0.02);">No Image</div>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="generate-card">
                <div class="section-head">
                    <h3>Generate Challan</h3>
                    <p>Take a snapshot, enter details, and issue a citation.</p>
                </div>
                <form id="challanForm" class="challan-form" action="save_challan.php" method="POST" enctype="multipart/form-data">
                    <div class="form-grid">
                        <input type="text" id="vehicleNumber" name="vehicleNumber" placeholder="Vehicle Number" required>
                        <input type="text" id="vehicleBrand" name="vehicleBrand" placeholder="Brand" required>
                        <input type="text" id="vehicleColor" name="vehicleColor" placeholder="Color" required>
                        <input type="text" id="violationType" name="violationType" placeholder="Violation Type" required>
                    </div>
                    <div class="form-grid small-grid">
                        <input type="text" id="fineAmount" name="fineAmount" placeholder="Fine Amount" required>
                        <select id="paymentStatus" name="paymentStatus" required>
                            <option value="Pending">Pending</option>
                            <option value="Paid">Paid</option>
                            <option value="Draft">Draft</option>
                        </select>
                    </div>
                    <label class="upload-label" for="snapshot">Upload Snapshot</label>
                    <input type="file" id="snapshot" name="snapshot" accept="image/*">
                    <button type="submit" class="button">Create Challan</button>
                </form>
                <div class="preview-box" id="previewBox">
                    <span>Snapshot Preview</span>
                    <img id="previewImage" src="" alt="Snapshot preview">
                </div>
            </div>
        </section>
    </main>

    <footer class="dashboard-footer">
        <p>Simple, professional, and ready for operational use.</p>
    </footer>

    <script src="script.js"></script>
</body>

</html>