<?php
/**
 * Post Blood Request Page (Fast SOS or Scheduled) with optional requisition slip upload.
 * Automatically notifies compatible, available peer donors in the same city (excluding self).
 */

require_once __DIR__ . '/../../includes/auth_guard.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/compatibility.php';

$user = requireLogin();
$_SESSION['active_mode'] = 'seeker';
$pdo = getDBConnection();

$error = '';
$urgency = ($_GET['urgency'] ?? 'sos') === 'scheduled' ? 'scheduled' : 'sos';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $error = 'Invalid security token. Please refresh and try again.';
    } else {
        $patientName     = trim($_POST['patient_name'] ?? '');
        $bloodGroup      = $_POST['blood_group'] ?? '';
        $unitsNeeded     = (int) ($_POST['units_needed'] ?? 1);
        $urgency         = ($_POST['urgency'] ?? 'sos') === 'scheduled' ? 'scheduled' : 'sos';
        $neededDate      = trim($_POST['needed_date'] ?? '');
        $city            = trim($_POST['city'] ?? '');
        $area            = trim($_POST['area'] ?? '');
        $locationDetails = trim($_POST['location_details'] ?? '');
        $notes           = trim($_POST['notes'] ?? '');
        $lat             = $_POST['latitude'] !== '' ? (float) $_POST['latitude'] : null;
        $lng             = $_POST['longitude'] !== '' ? (float) $_POST['longitude'] : null;

        if ($patientName === '' || !in_array($bloodGroup, getAllBloodGroups(), true) || $city === '' || $area === '' || $locationDetails === '') {
            $error = 'Please fill in all required fields (Patient Name, Blood Group, City, Area, Location Details).';
        } elseif ($unitsNeeded < 1 || $unitsNeeded > 10) {
            $error = 'Units needed must be between 1 and 10.';
        } else {
            // Handle optional slip upload safely (JPG, PNG, or PDF up to 2MB)
            $slipPath = null;
            if (!empty($_FILES['slip']['name']) && $_FILES['slip']['error'] !== UPLOAD_ERR_NO_FILE) {
                if ($_FILES['slip']['error'] !== UPLOAD_ERR_OK) {
                    $error = 'File upload failed. Please try again.';
                } elseif ($_FILES['slip']['size'] > MAX_SLIP_SIZE_BYTES) {
                    $error = 'Slip file must be 2 MB or smaller.';
                } else {
                    $finfo = new finfo(FILEINFO_MIME_TYPE);
                    $mime  = $finfo->file($_FILES['slip']['tmp_name']);
                    $allowedMimes = [
                        'image/jpeg'      => 'jpg',
                        'image/png'       => 'png',
                        'application/pdf' => 'pdf',
                    ];
                    if (!isset($allowedMimes[$mime])) {
                        $error = 'Only JPG, PNG, or PDF files are allowed for the requisition slip.';
                    } else {
                        $uploadDir = dirname(__DIR__, 2) . '/uploads/slips';
                        if (!is_dir($uploadDir)) {
                            mkdir($uploadDir, 0755, true);
                        }
                        $filename = 'slip_' . $user['id'] . '_' . bin2hex(random_bytes(8)) . '.' . $allowedMimes[$mime];
                        if (move_uploaded_file($_FILES['slip']['tmp_name'], $uploadDir . '/' . $filename)) {
                            $slipPath = 'uploads/slips/' . $filename;
                        } else {
                            $error = 'Could not save uploaded slip file.';
                        }
                    }
                }
            }

            if ($error === '') {
                $stmt = $pdo->prepare(
                    'INSERT INTO blood_requests
                     (seeker_id, patient_name, blood_group, units_needed, urgency, needed_date, city, area, location_details, latitude, longitude, slip_path, notes, status)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([
                    $user['id'],
                    $patientName,
                    $bloodGroup,
                    $unitsNeeded,
                    $urgency,
                    $neededDate !== '' ? $neededDate : date('Y-m-d'),
                    $city,
                    $area,
                    $locationDetails,
                    $lat,
                    $lng,
                    $slipPath,
                    $notes ?: null,
                    'open',
                ]);

                // Notify compatible, available donors in the same city (excluding self-match!)
                $compatibleGroups = getCompatibleDonorGroups($bloodGroup);
                if (!empty($compatibleGroups)) {
                    $placeholders = implode(',', array_fill(0, count($compatibleGroups), '?'));
                    $notifySql = "SELECT dp.user_id
                                  FROM donor_profiles dp
                                  INNER JOIN users u ON u.id = dp.user_id
                                  WHERE dp.is_available = 1
                                    AND u.status IN ('active', 'warned')
                                    AND dp.user_id != ?
                                    AND LOWER(dp.city) = LOWER(?)
                                    AND dp.blood_group IN ($placeholders)
                                    AND (dp.last_donation_date IS NULL OR DATE_ADD(dp.last_donation_date, INTERVAL " . COOLDOWN_DAYS . " DAY) <= CURDATE())";
                    $params = array_merge([$user['id'], $city], $compatibleGroups);
                    $donorStmt = $pdo->prepare($notifySql);
                    $donorStmt->execute($params);
                    $donors = $donorStmt->fetchAll();

                    $notifTitle = ($urgency === 'sos' ? 'Urgent SOS: ' : 'Scheduled Request: ') . $bloodGroup . ' Needed';
                    $notifBody  = $patientName . ' needs ' . $unitsNeeded . ' unit(s) of ' . $bloodGroup . ' in ' . $area . ', ' . $city . '.';
                    foreach ($donors as $d) {
                        createNotification($pdo, (int) $d['user_id'], 'donor', $notifTitle, $notifBody, BASE_URL . '/public/donor/alerts.php');
                    }
                }

                setFlash('success', 'Your blood request has been posted and compatible nearby donors have been alerted.');
                redirect('/public/seeker/my_requests.php');
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Post Blood Request — BloodLink</title>
    <link rel="stylesheet" href="<?= escape(BASE_URL) ?>/assets/css/style.css">
</head>
<body class="theme-seeker">
    <?php include __DIR__ . '/../../includes/navbar.php'; ?>
    <div class="app-shell">
        <?php include __DIR__ . '/../../includes/sidebar.php'; ?>

        <main class="main-content">
            <div class="page-header">
                <div>
                    <h1>Post a Blood Request</h1>
                    <p class="muted">Alert compatible peer donors in your area immediately.</p>
                </div>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?= escape($error) ?></div>
            <?php endif; ?>

            <form method="POST" action="" enctype="multipart/form-data" class="card form-card">
                <?= csrfField() ?>

                <div class="form-row">
                    <div class="form-group">
                        <label for="patient_name">Patient Name *</label>
                        <input type="text" id="patient_name" name="patient_name" required>
                    </div>
                    <div class="form-group">
                        <label for="blood_group">Required Blood Group *</label>
                        <select id="blood_group" name="blood_group" required>
                            <option value="">Select Group</option>
                            <?php foreach (getAllBloodGroups() as $bg): ?>
                                <option value="<?= escape($bg) ?>"><?= escape($bg) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="urgency">Urgency *</label>
                        <select id="urgency" name="urgency">
                            <option value="sos" <?= $urgency === 'sos' ? 'selected' : '' ?>>SOS (Immediate Emergency)</option>
                            <option value="scheduled" <?= $urgency === 'scheduled' ? 'selected' : '' ?>>Scheduled (Upcoming Date)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="units_needed">Units Needed *</label>
                        <input type="number" id="units_needed" name="units_needed" min="1" max="10" value="1" required>
                    </div>
                    <div class="form-group">
                        <label for="needed_date">Needed Date</label>
                        <input type="date" id="needed_date" name="needed_date" value="<?= date('Y-m-d') ?>">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="city">City *</label>
                        <input type="text" id="city" name="city" value="<?= escape($user['city'] ?? '') ?>" placeholder="e.g. Dhaka" required>
                    </div>
                    <div class="form-group">
                        <label for="area">Area / Neighborhood *</label>
                        <input type="text" id="area" name="area" value="<?= escape($user['area'] ?? '') ?>" placeholder="e.g. Dhanmondi" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="location_details">Exact Meetup / Clinic Address *</label>
                    <input type="text" id="location_details" name="location_details" placeholder="e.g. Near Green Road Gate 2, Dhanmondi" required>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="latitude">Latitude (Optional, for distance tiering)</label>
                        <input type="number" step="0.0000001" id="latitude" name="latitude" value="<?= escape((string) ($user['latitude'] ?? '')) ?>" placeholder="23.7465">
                    </div>
                    <div class="form-group">
                        <label for="longitude">Longitude (Optional, for distance tiering)</label>
                        <input type="number" step="0.0000001" id="longitude" name="longitude" value="<?= escape((string) ($user['longitude'] ?? '')) ?>" placeholder="90.3760">
                    </div>
                </div>

                <div class="form-group">
                    <label for="slip">Optional Requisition Slip (JPG, PNG, PDF — max 2MB)</label>
                    <input type="file" id="slip" name="slip" accept=".jpg,.jpeg,.png,.pdf">
                </div>

                <div class="form-group">
                    <label for="notes">Additional Notes</label>
                    <textarea id="notes" name="notes" rows="3" placeholder="Any helpful details for the donor..."></textarea>
                </div>

                <button type="submit" class="btn btn-primary">Publish Blood Request</button>
            </form>
        </main>
    </div>

    <script src="<?= escape(BASE_URL) ?>/assets/js/app.js"></script>
</body>
</html>
