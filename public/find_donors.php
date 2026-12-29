<?php
/**
 * Public / Universal Find Donors Page.
 * Dedicated donor listing page reachable from the main "Find Donors" navbar button.
 * Displays donor cards with Name, Blood Group, and Address (Area, City),
 * with filters for Blood Group, City, and Area. Phone numbers remain private.
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/compatibility.php';

$pdo = getDBConnection();

$bloodGroup = $_GET['blood_group'] ?? '';
$city       = trim($_GET['city'] ?? '');
$area       = trim($_GET['area'] ?? '');

$sql = "SELECT u.full_name, dp.blood_group, dp.city, dp.area, dp.is_available, dp.last_donation_date, dp.total_donations
        FROM donor_profiles dp
        INNER JOIN users u ON u.id = dp.user_id
        WHERE u.status IN ('active', 'warned')";
$params = [];

if (in_array($bloodGroup, getAllBloodGroups(), true)) {
    $sql .= ' AND dp.blood_group = ?';
    $params[] = $bloodGroup;
}
if ($city !== '') {
    $sql .= ' AND LOWER(dp.city) LIKE LOWER(?)';
    $params[] = '%' . $city . '%';
}
if ($area !== '') {
    $sql .= ' AND LOWER(dp.area) LIKE LOWER(?)';
    $params[] = '%' . $area . '%';
}

$sql .= ' ORDER BY dp.is_available DESC, dp.id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$donors = $stmt->fetchAll();

$isLoggedIn = !empty($_SESSION['user_id']);
$activeMode = $_SESSION['active_mode'] ?? 'seeker';
$bodyClass  = $isLoggedIn
    ? 'theme-' . ($activeMode === 'donor' ? 'donor' : ($activeMode === 'admin' ? 'admin' : 'seeker'))
    : 'landing-body';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Find Donors — BloodLink</title>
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
                    <a href="<?= escape(BASE_URL) ?>/public/find_donors.php" class="btn btn-outline nav-active" aria-current="page">Find Donors</a>
                    <a href="<?= escape(BASE_URL) ?>/public/eligibility.php" class="btn btn-outline">Eligibility Checker</a>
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
                    <h1>Find Blood Donors</h1>
                    <p class="muted">Browse verified voluntary donors by blood group and location. Sign in to post an SOS request and connect.</p>
                </div>
                <?php if ($isLoggedIn): ?>
                    <a href="<?= escape(BASE_URL) ?>/public/seeker/post_request.php?urgency=sos" class="btn btn-sos">+ Post SOS Request</a>
                <?php else: ?>
                    <a href="<?= escape(BASE_URL) ?>/public/auth/login.php" class="btn btn-primary">Sign In to Request Blood</a>
                <?php endif; ?>
            </div>

            <form method="GET" action="" class="card filter-bar">
                <div class="form-group">
                    <label for="blood_group">Blood Group</label>
                    <select id="blood_group" name="blood_group">
                        <option value="">All Blood Groups</option>
                        <?php foreach (getAllBloodGroups() as $bg): ?>
                            <option value="<?= escape($bg) ?>" <?= $bloodGroup === $bg ? 'selected' : '' ?>><?= escape($bg) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="city">City / District</label>
                    <input type="text" id="city" name="city" value="<?= escape($city) ?>" placeholder="e.g. Dhaka">
                </div>
                <div class="form-group">
                    <label for="area">Area</label>
                    <input type="text" id="area" name="area" value="<?= escape($area) ?>" placeholder="e.g. Dhanmondi">
                </div>
                <button type="submit" class="btn btn-primary">Filter Donors</button>
            </form>

            <div class="card-grid">
                <?php if (empty($donors)): ?>
                    <div class="card">
                        <p class="muted">No donors matched your filters. Try clearing filters or posting an SOS request.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($donors as $donor): ?>
                        <?php $cooldown = getCooldownStatus($donor['last_donation_date']); ?>
                        <div class="card donor-card">
                            <div class="card-header">
                                <h3><?= escape($donor['full_name']) ?></h3>
                                <span class="badge badge-blood"><?= escape($donor['blood_group']) ?></span>
                            </div>
                            <p class="muted-sm">
                                <strong>Address:</strong> <?= escape($donor['area']) ?>, <?= escape($donor['city']) ?>
                            </p>
                            <p class="muted-sm">Completed Donations: <?= (int) $donor['total_donations'] ?></p>
                            <div class="card-footer">
                                <?php if ($cooldown['in_cooldown']): ?>
                                    <span class="badge badge-warning">Cooldown: <?= (int) $cooldown['days_remaining'] ?>d left</span>
                                <?php elseif ((int) $donor['is_available'] === 1): ?>
                                    <span class="badge badge-success">Available Now</span>
                                <?php else: ?>
                                    <span class="badge badge-muted">Currently Unavailable</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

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
