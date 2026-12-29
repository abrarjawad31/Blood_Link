<?php
/**
 * Blood Donation Eligibility Checker Page.
 * Allows any user (guest or logged-in) to enter personal and health details
 * and immediately check whether they meet medical eligibility criteria to donate blood.
 */

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/helpers.php';

$isLoggedIn = !empty($_SESSION['user_id']);
$activeMode = $_SESSION['active_mode'] ?? 'seeker';
$bodyClass  = $isLoggedIn
    ? 'theme-' . ($activeMode === 'donor' ? 'donor' : ($activeMode === 'admin' ? 'admin' : 'seeker'))
    : 'landing-body';

$checked    = false;
$isEligible = false;
$reasons    = [];
$error      = '';

$fullName     = trim($_POST['full_name'] ?? '');
$age          = $_POST['age'] ?? '';
$weight       = $_POST['weight_kg'] ?? '';
$lastDonation = trim($_POST['last_donation_date'] ?? '');
$hemoglobin   = $_POST['hemoglobin_ok'] ?? 'yes';
$feelingWell  = $_POST['feeling_well'] ?? 'yes';
$recentTattoo = $_POST['recent_tattoo_surgery'] ?? 'no';
$pregnant     = $_POST['pregnant_breastfeeding'] ?? 'no';
$chronic      = $_POST['chronic_condition'] ?? 'no';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $error = 'Invalid security token. Please refresh and try again.';
    } else {
        $checked   = true;
        $ageInt    = (int) $age;
        $weightNum = (float) $weight;

        if ($ageInt < 18 || $ageInt > 65) {
            $reasons[] = 'Age must be between 18 and 65 years.';
        }
        if ($weightNum < 50) {
            $reasons[] = 'Minimum body weight required is 50 kg.';
        }
        if ($lastDonation !== '') {
            $cooldown = getCooldownStatus($lastDonation);
            if ($cooldown['in_cooldown']) {
                $reasons[] = '90-day medical cooldown is active (' . $cooldown['days_remaining'] . ' day(s) remaining until ' . $cooldown['next_eligible_date'] . ').';
            }
        }
        if ($hemoglobin === 'no') {
            $reasons[] = 'Hemoglobin level must be at least 12.5 g/dL to donate safely.';
        }
        if ($feelingWell !== 'yes') {
            $reasons[] = 'You should be feeling healthy with no fever, cold, or active infection in the last 14 days.';
        }
        if ($recentTattoo === 'yes') {
            $reasons[] = 'Donors with a tattoo, piercing, or major surgery in the last 6 months must wait until 6 months have passed.';
        }
        if ($pregnant === 'yes') {
            $reasons[] = 'Blood donation is not recommended during pregnancy or breastfeeding.';
        }
        if ($chronic === 'yes') {
            $reasons[] = 'Chronic or blood-borne conditions (e.g., Hepatitis B/C, HIV, uncontrolled heart disorder) require medical clearance.';
        }

        $isEligible = empty($reasons);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blood Donation Eligibility Checker — BloodLink</title>
    <link rel="stylesheet" href="<?= escape(BASE_URL) ?>/assets/css/style.css?v=<?= filemtime(__DIR__ . '/../assets/css/style.css') ?>">
</head>
<body class="<?= escape($bodyClass) ?>">
    <?php if ($isLoggedIn): ?>
        <?php include __DIR__ . '/../includes/navbar.php'; ?>
        <div class="app-shell">
            <?php include __DIR__ . '/../includes/sidebar.php'; ?>
            <main class="main-content">
    <?php else: ?>
        <header class="landing-header">
            <div class="container landing-nav">
                <a href="<?= escape(BASE_URL) ?>/public/index.php" class="brand">
                    <span class="brand-drop">&#10084;</span>
                    <span class="brand-text">BloodLink</span>
                </a>
                <div class="landing-actions">
                    <a href="<?= escape(BASE_URL) ?>/public/index.php" class="btn btn-outline">Home</a>
                    <a href="<?= escape(BASE_URL) ?>/public/find_donors.php" class="btn btn-outline">Find Donors</a>
                    <a href="<?= escape(BASE_URL) ?>/public/eligibility.php" class="btn btn-outline nav-active" aria-current="page">Eligibility Checker</a>
                    <a href="<?= escape(BASE_URL) ?>/public/index.php#about" class="btn btn-outline">About Us</a>
                    <a href="<?= escape(BASE_URL) ?>/public/index.php#contact" class="btn btn-outline">Contact Us</a>
                    <a href="<?= escape(BASE_URL) ?>/public/auth/login.php" class="btn btn-outline">Login</a>
                    <a href="<?= escape(BASE_URL) ?>/public/auth/register.php" class="btn btn-primary">Create Account</a>
                </div>
            </div>
        </header>
        <main class="container contact-public-main">
    <?php endif; ?>

            <div class="page-header">
                <div>
                    <h1>Blood Donation Eligibility Checker</h1>
                    <p class="muted">Answer a few quick personal and health questions to check if you are eligible to donate blood today.</p>
                </div>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?= escape($error) ?></div>
            <?php endif; ?>

            <?php if ($checked): ?>
                <?php if ($isEligible): ?>
                    <div class="alert alert-success eligibility-result">
                        <strong><?= $fullName !== '' ? escape($fullName) . ', you' : 'You' ?> are eligible to donate blood!</strong>
                        <p class="muted-sm" style="margin-top: 6px; color: inherit;">
                            You meet the age, weight, cooldown, and health screening guidelines.
                        </p>
                        <div style="margin-top: 12px;">
                            <?php if ($isLoggedIn): ?>
                                <a href="<?= escape(BASE_URL) ?>/public/seeker/become_donor.php" class="btn btn-success btn-sm">Activate Donor Mode</a>
                            <?php else: ?>
                                <a href="<?= escape(BASE_URL) ?>/public/auth/register.php" class="btn btn-success btn-sm">Register as a Donor</a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="alert alert-warning eligibility-result">
                        <strong><?= $fullName !== '' ? escape($fullName) . ', you' : 'You' ?> are not currently eligible to donate.</strong>
                        <ul class="eligibility-reasons">
                            <?php foreach ($reasons as $r): ?>
                                <li><?= escape($r) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
            <?php endif; ?>

            <form method="POST" action="" class="card form-card">
                <?= csrfField() ?>

                <div class="form-row">
                    <div class="form-group">
                        <label for="full_name">Your Name (Optional)</label>
                        <input type="text" id="full_name" name="full_name" value="<?= escape($fullName) ?>" placeholder="e.g. Ayesha Rahman">
                    </div>
                    <div class="form-group">
                        <label for="age">Age (Years) *</label>
                        <input type="number" id="age" name="age" min="1" max="120" value="<?= escape((string) $age) ?>" placeholder="18 - 65" required>
                    </div>
                    <div class="form-group">
                        <label for="weight_kg">Weight (kg) *</label>
                        <input type="number" step="0.1" id="weight_kg" name="weight_kg" min="1" max="300" value="<?= escape((string) $weight) ?>" placeholder="50+" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="last_donation_date">Last Donation Date (Leave blank if never)</label>
                        <input type="date" id="last_donation_date" name="last_donation_date" max="<?= date('Y-m-d') ?>" value="<?= escape($lastDonation) ?>">
                    </div>
                    <div class="form-group">
                        <label for="hemoglobin_ok">Hemoglobin Level (&ge; 12.5 g/dL) *</label>
                        <select id="hemoglobin_ok" name="hemoglobin_ok">
                            <option value="yes" <?= $hemoglobin === 'yes' ? 'selected' : '' ?>>Yes / Normal (&ge; 12.5 g/dL)</option>
                            <option value="unsure" <?= $hemoglobin === 'unsure' ? 'selected' : '' ?>>Not Sure (Will verify at donation)</option>
                            <option value="no" <?= $hemoglobin === 'no' ? 'selected' : '' ?>>No (Low / Anemic)</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="feeling_well">Feeling healthy &amp; fever-free for the last 14 days? *</label>
                        <select id="feeling_well" name="feeling_well">
                            <option value="yes" <?= $feelingWell === 'yes' ? 'selected' : '' ?>>Yes, feeling healthy</option>
                            <option value="no" <?= $feelingWell === 'no' ? 'selected' : '' ?>>No (Had fever, cold, or infection)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="recent_tattoo_surgery">Tattoo, piercing, or major surgery in last 6 months? *</label>
                        <select id="recent_tattoo_surgery" name="recent_tattoo_surgery">
                            <option value="no" <?= $recentTattoo === 'no' ? 'selected' : '' ?>>No</option>
                            <option value="yes" <?= $recentTattoo === 'yes' ? 'selected' : '' ?>>Yes</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="pregnant_breastfeeding">Currently pregnant or breastfeeding? *</label>
                        <select id="pregnant_breastfeeding" name="pregnant_breastfeeding">
                            <option value="no" <?= $pregnant === 'no' ? 'selected' : '' ?>>No / Not Applicable</option>
                            <option value="yes" <?= $pregnant === 'yes' ? 'selected' : '' ?>>Yes</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="chronic_condition">Any transmissible or chronic blood/heart condition? *</label>
                        <select id="chronic_condition" name="chronic_condition">
                            <option value="no" <?= $chronic === 'no' ? 'selected' : '' ?>>No</option>
                            <option value="yes" <?= $chronic === 'yes' ? 'selected' : '' ?>>Yes</option>
                        </select>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-lg">Check My Eligibility</button>
            </form>

        </main>
    <?php if ($isLoggedIn): ?>
        </div>
    <?php endif; ?>

    <?php include __DIR__ . '/../includes/footer.php'; ?>

    <?php if ($isLoggedIn): ?>
        <script src="<?= escape(BASE_URL) ?>/assets/js/app.js"></script>
    <?php endif; ?>
</body>
</html>
