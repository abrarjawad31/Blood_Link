<?php
/**
 * Become a Donor / Donor Eligibility Checklist Page.
 * Validates medical eligibility (Age >= 18, Weight >= 50 kg, Blood Group, Location, Last Donation Date),
 * creates/updates donor_profiles, and sets users.is_donor = 1.
 */

require_once __DIR__ . '/../../includes/auth_guard.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/compatibility.php';

$user = requireLogin();
$pdo  = getDBConnection();

// Load existing donor profile if user already registered as donor
$profStmt = $pdo->prepare('SELECT * FROM donor_profiles WHERE user_id = ? LIMIT 1');
$profStmt->execute([$user['id']]);
$profile = $profStmt->fetch();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $error = 'Invalid security token.';
    } else {
        $bloodGroup     = $_POST['blood_group'] ?? '';
        $age            = (int) ($_POST['age'] ?? 0);
        $weightKg       = (float) ($_POST['weight_kg'] ?? 0);
        $city           = trim($_POST['city'] ?? '');
        $area           = trim($_POST['area'] ?? '');
        $lat            = $_POST['latitude'] !== '' ? (float) $_POST['latitude'] : null;
        $lng            = $_POST['longitude'] !== '' ? (float) $_POST['longitude'] : null;
        $lastDonation   = trim($_POST['last_donation_date'] ?? '');
        $confirmed      = !empty($_POST['eligibility_confirmed']);

        if (!in_array($bloodGroup, getAllBloodGroups(), true)) {
            $error = 'Please select a valid ABO/Rh blood group.';
        } elseif ($age < 18 || $age > 65) {
            $error = 'Donors must be between 18 and 65 years old.';
        } elseif ($weightKg < 50) {
            $error = 'Donors must weigh at least 50 kg.';
        } elseif ($city === '' || $area === '') {
            $error = 'City and Area are required.';
        } elseif (!$confirmed) {
            $error = 'You must confirm the voluntary health & eligibility checklist.';
        } else {
            $lastDateVal = $lastDonation !== '' ? $lastDonation : null;
            $cooldown    = getCooldownStatus($lastDateVal);
            $isAvailable = $cooldown['in_cooldown'] ? 0 : 1;

            if ($profile) {
                $stmt = $pdo->prepare(
                    'UPDATE donor_profiles
                     SET blood_group = ?, age = ?, weight_kg = ?, city = ?, area = ?, latitude = ?, longitude = ?,
                         last_donation_date = ?, is_available = ?, eligibility_confirmed = 1
                     WHERE user_id = ?'
                );
                $stmt->execute([$bloodGroup, $age, $weightKg, $city, $area, $lat, $lng, $lastDateVal, $isAvailable, $user['id']]);
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO donor_profiles
                     (user_id, blood_group, age, weight_kg, city, area, latitude, longitude, is_available, last_donation_date, eligibility_confirmed)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)'
                );
                $stmt->execute([$user['id'], $bloodGroup, $age, $weightKg, $city, $area, $lat, $lng, $isAvailable, $lastDateVal]);
            }

            $pdo->prepare('UPDATE users SET is_donor = 1, city = ?, area = ? WHERE id = ?')
                ->execute([$city, $area, $user['id']]);

            $_SESSION['is_donor']    = 1;
            $_SESSION['active_mode'] = 'donor';

            setFlash('success', 'Donor profile saved! You are now in Donor Mode.');
            redirect('/public/donor/dashboard.php');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Become a Donor — BloodLink</title>
    <link rel="stylesheet" href="<?= escape(BASE_URL) ?>/assets/css/style.css">
</head>
<body class="theme-seeker">
    <?php include __DIR__ . '/../../includes/navbar.php'; ?>
    <div class="app-shell">
        <?php include __DIR__ . '/../../includes/sidebar.php'; ?>

        <main class="main-content">
            <div class="page-header">
                <div>
                    <h1>Donor Eligibility Checklist</h1>
                    <p class="muted">Complete this short medical &amp; location check to activate Donor Mode.</p>
                </div>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?= escape($error) ?></div>
            <?php endif; ?>

            <form method="POST" action="" class="card form-card">
                <?= csrfField() ?>

                <div class="form-row">
                    <div class="form-group">
                        <label for="blood_group">Your Blood Group *</label>
                        <select id="blood_group" name="blood_group" required>
                            <option value="">Select Group</option>
                            <?php foreach (getAllBloodGroups() as $bg): ?>
                                <option value="<?= escape($bg) ?>" <?= ($profile['blood_group'] ?? '') === $bg ? 'selected' : '' ?>>
                                    <?= escape($bg) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="age">Age (18–65) *</label>
                        <input type="number" id="age" name="age" min="18" max="65" value="<?= escape((string) ($profile['age'] ?? '')) ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="weight_kg">Weight in kg (&ge; 50) *</label>
                        <input type="number" step="0.1" id="weight_kg" name="weight_kg" min="50" value="<?= escape((string) ($profile['weight_kg'] ?? '')) ?>" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="city">City *</label>
                        <input type="text" id="city" name="city" value="<?= escape($profile['city'] ?? ($user['city'] ?? '')) ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="area">Area *</label>
                        <input type="text" id="area" name="area" value="<?= escape($profile['area'] ?? ($user['area'] ?? '')) ?>" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="last_donation_date">Last Donation Date (Leave blank if never donated)</label>
                        <input type="date" id="last_donation_date" name="last_donation_date" max="<?= date('Y-m-d') ?>"
                               value="<?= escape((string) ($profile['last_donation_date'] ?? '')) ?>">
                    </div>
                    <div class="form-group">
                        <label for="latitude">Latitude (Optional)</label>
                        <input type="number" step="0.0000001" id="latitude" name="latitude" value="<?= escape((string) ($profile['latitude'] ?? '')) ?>">
                    </div>
                    <div class="form-group">
                        <label for="longitude">Longitude (Optional)</label>
                        <input type="number" step="0.0000001" id="longitude" name="longitude" value="<?= escape((string) ($profile['longitude'] ?? '')) ?>">
                    </div>
                </div>

                <div class="form-group checkbox-group">
                    <label>
                        <input type="checkbox" name="eligibility_confirmed" value="1" required>
                        I confirm I am feeling healthy, have no recent fever or disqualifying infections, and will donate voluntarily without financial compensation.
                    </label>
                </div>

                <button type="submit" class="btn btn-primary">Save &amp; Activate Donor Mode</button>
            </form>
        </main>
    </div>

    <script src="<?= escape(BASE_URL) ?>/assets/js/app.js"></script>
</body>
</html>
