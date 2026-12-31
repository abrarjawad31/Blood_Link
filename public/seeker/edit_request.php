<?php
/**
 * Edit Blood Request Page.
 * Allows a seeker to edit their request details only while the request is still 'open'
 * (before any donor has accepted it).
 */

require_once __DIR__ . '/../../includes/auth_guard.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/compatibility.php';

$user = requireLogin();
$_SESSION['active_mode'] = 'seeker';
$pdo = getDBConnection();

$requestId = (int) ($_GET['id'] ?? $_POST['request_id'] ?? 0);

// Fetch request owned by this seeker that has not yet been accepted by any donor
$stmt = $pdo->prepare(
    "SELECT br.*
     FROM blood_requests br
     WHERE br.id = ?
       AND br.seeker_id = ?
       AND br.status = 'open'
       AND NOT EXISTS (
           SELECT 1 FROM request_responses rr
           WHERE rr.request_id = br.id
             AND rr.response_status IN ('accepted', 'on_the_way', 'arrived', 'completed')
       )
     LIMIT 1"
);
$stmt->execute([$requestId, $user['id']]);
$request = $stmt->fetch();

if (!$request) {
    setFlash('warning', 'Only open requests before donor acceptance can be edited.');
    redirect('/public/seeker/my_requests.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $error = 'Invalid security token. Please refresh and try again.';
    } else {
        $patientName     = trim($_POST['patient_name'] ?? '');
        $patientIllness  = trim($_POST['patient_illness'] ?? '');
        $bloodGroup      = $_POST['blood_group'] ?? '';
        $unitsNeeded     = (int) ($_POST['units_needed'] ?? 1);
        $urgency         = ($_POST['urgency'] ?? 'sos') === 'scheduled' ? 'scheduled' : 'sos';
        $neededDate      = trim($_POST['needed_date'] ?? '');
        $city            = trim($_POST['city'] ?? '');
        $area            = trim($_POST['area'] ?? '');
        $locationDetails = trim($_POST['location_details'] ?? '');
        $notes           = trim($_POST['notes'] ?? '');

        if ($patientName === '' || $patientIllness === '' || !in_array($bloodGroup, getAllBloodGroups(), true) || $city === '' || $area === '' || $locationDetails === '') {
            $error = 'Please fill in all required fields.';
        } elseif ($unitsNeeded < 1 || $unitsNeeded > 10) {
            $error = 'Units needed must be between 1 and 10.';
        } elseif ($neededDate !== '' && $neededDate < date('Y-m-d')) {
            $error = 'Needed date cannot be in the past. Please select today or a future date.';
        } else {
            $slipPath = $request['slip_path'];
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
                $updateStmt = $pdo->prepare(
                    "UPDATE blood_requests
                     SET patient_name = ?, patient_illness = ?, blood_group = ?, units_needed = ?,
                         urgency = ?, needed_date = ?, city = ?, area = ?, location_details = ?,
                         slip_path = ?, notes = ?
                     WHERE id = ? AND seeker_id = ? AND status = 'open'"
                );
                $updateStmt->execute([
                    $patientName,
                    $patientIllness,
                    $bloodGroup,
                    $unitsNeeded,
                    $urgency,
                    $neededDate !== '' ? $neededDate : date('Y-m-d'),
                    $city,
                    $area,
                    $locationDetails,
                    $slipPath,
                    $notes ?: null,
                    $requestId,
                    $user['id'],
                ]);

                setFlash('success', 'Blood request #' . $requestId . ' updated successfully.');
                redirect('/public/seeker/my_requests.php');
            }
        }
    }
}

$val = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : $request;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Blood Request — BloodLink</title>
    <link rel="stylesheet" href="<?= escape(BASE_URL) ?>/assets/css/style.css?v=<?= filemtime(__DIR__ . '/../../assets/css/style.css') ?>">
</head>
<body class="theme-seeker">
    <?php include __DIR__ . '/../../includes/navbar.php'; ?>
    <div class="app-shell">
        <?php include __DIR__ . '/../../includes/sidebar.php'; ?>

        <main class="main-content">
            <div class="page-header">
                <div>
                    <h1>Edit Blood Request #<?= (int) $requestId ?></h1>
                    <p class="muted">You can update request details before a donor accepts it.</p>
                </div>
                <a href="<?= escape(BASE_URL) ?>/public/seeker/my_requests.php" class="btn btn-outline">Back to My Requests</a>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?= escape($error) ?></div>
            <?php endif; ?>

            <form method="POST" action="" enctype="multipart/form-data" class="card form-card">
                <?= csrfField() ?>
                <input type="hidden" name="request_id" value="<?= (int) $requestId ?>">

                <div class="form-row">
                    <div class="form-group">
                        <label for="patient_name">Patient Name *</label>
                        <input type="text" id="patient_name" name="patient_name" value="<?= escape($val['patient_name'] ?? '') ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="patient_illness">Patient Illness / Reason for Blood *</label>
                        <input type="text" id="patient_illness" name="patient_illness" value="<?= escape($val['patient_illness'] ?? '') ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="blood_group">Required Blood Group *</label>
                        <select id="blood_group" name="blood_group" required>
                            <?php foreach (getAllBloodGroups() as $bg): ?>
                                <option value="<?= escape($bg) ?>" <?= ($val['blood_group'] ?? '') === $bg ? 'selected' : '' ?>><?= escape($bg) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="urgency">Urgency *</label>
                        <select id="urgency" name="urgency">
                            <option value="sos" <?= ($val['urgency'] ?? '') === 'sos' ? 'selected' : '' ?>>SOS (Immediate Emergency)</option>
                            <option value="scheduled" <?= ($val['urgency'] ?? '') === 'scheduled' ? 'selected' : '' ?>>Scheduled (Upcoming Date)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="units_needed">Units Needed *</label>
                        <input type="number" id="units_needed" name="units_needed" min="1" max="10" value="<?= (int) ($val['units_needed'] ?? 1) ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="needed_date">Needed Date</label>
                        <input type="date" id="needed_date" name="needed_date" min="<?= date('Y-m-d') ?>" value="<?= escape($val['needed_date'] ?? date('Y-m-d')) ?>">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="city">City *</label>
                        <input type="text" id="city" name="city" value="<?= escape($val['city'] ?? '') ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="area">Area / Neighborhood *</label>
                        <input type="text" id="area" name="area" value="<?= escape($val['area'] ?? '') ?>" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="location_details">Exact Meetup / Clinic Address *</label>
                    <input type="text" id="location_details" name="location_details" value="<?= escape($val['location_details'] ?? '') ?>" required>
                </div>

                <div class="form-group">
                    <label for="slip">Replace Requisition Slip (Optional — JPG, PNG, PDF, max 2MB)</label>
                    <input type="file" id="slip" name="slip" accept=".jpg,.jpeg,.png,.pdf">
                    <?php if (!empty($request['slip_path'])): ?>
                        <div class="muted-sm" style="margin-top: 6px;">
                            Current slip: <a href="<?= escape(BASE_URL . '/' . $request['slip_path']) ?>" target="_blank">View Slip</a>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="notes">Additional Notes</label>
                    <textarea id="notes" name="notes" rows="3"><?= escape($val['notes'] ?? '') ?></textarea>
                </div>

                <div class="page-actions">
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                    <a href="<?= escape(BASE_URL) ?>/public/seeker/my_requests.php" class="btn btn-outline">Cancel</a>
                </div>
            </form>
        </main>
    </div>

    <?php include __DIR__ . '/../../includes/footer.php'; ?>
    <script src="<?= escape(BASE_URL) ?>/assets/js/app.js"></script>
</body>
</html>
