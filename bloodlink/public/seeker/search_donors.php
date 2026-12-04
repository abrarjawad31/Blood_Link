<?php
/**
 * Search Compatible Peer Donors Page.
 * Filters donors by ABO/Rh compatibility, city/area, and availability.
 * Excludes self-matches, checks 90-day cooldown, masks phone numbers, and sorts by Haversine distance.
 */

require_once __DIR__ . '/../../includes/auth_guard.php';
require_once __DIR__ . '/../../includes/compatibility.php';

$user = requireLogin();
$_SESSION['active_mode'] = 'seeker';
$pdo = getDBConnection();

$bloodGroup    = $_GET['blood_group'] ?? '';
$city          = trim($_GET['city'] ?? '');
$area          = trim($_GET['area'] ?? '');
$availableOnly = isset($_GET['available_only']) ? (bool) $_GET['available_only'] : true;

$compatibleGroups = in_array($bloodGroup, getAllBloodGroups(), true)
    ? getCompatibleDonorGroups($bloodGroup)
    : getAllBloodGroups();

$placeholders = implode(',', array_fill(0, count($compatibleGroups), '?'));

// Query eligible peer donors (excluding self and suspended/banned accounts)
$sql = "SELECT u.id AS user_id, u.full_name, u.phone, dp.blood_group, dp.city, dp.area,
               dp.latitude, dp.longitude, dp.is_available, dp.last_donation_date, dp.total_donations
        FROM donor_profiles dp
        INNER JOIN users u ON u.id = dp.user_id
        WHERE dp.user_id != ?
          AND u.status IN ('active', 'warned')
          AND dp.blood_group IN ($placeholders)";

$params = array_merge([$user['id']], $compatibleGroups);

if ($city !== '') {
    $sql .= ' AND LOWER(dp.city) LIKE LOWER(?)';
    $params[] = '%' . $city . '%';
}
if ($area !== '') {
    $sql .= ' AND LOWER(dp.area) LIKE LOWER(?)';
    $params[] = '%' . $area . '%';
}
if ($availableOnly) {
    $sql .= ' AND dp.is_available = 1';
}

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$donors = $stmt->fetchAll();

// Compute Haversine distance & 90-day cooldown status for each donor
$userLat = $user['latitude'] !== null ? (float) $user['latitude'] : null;
$userLng = $user['longitude'] !== null ? (float) $user['longitude'] : null;

$results = [];
foreach ($donors as $d) {
    $cooldown = getCooldownStatus($d['last_donation_date']);
    if ($availableOnly && $cooldown['in_cooldown']) {
        continue;
    }
    $dLat = $d['latitude'] !== null ? (float) $d['latitude'] : null;
    $dLng = $d['longitude'] !== null ? (float) $d['longitude'] : null;
    $d['distance_km'] = calculateHaversineKm($userLat, $userLng, $dLat, $dLng);
    $d['tier_label']  = getDistanceTierLabel($d['distance_km']);
    $d['cooldown']    = $cooldown;
    $results[] = $d;
}

// Sort closest donors first when distance is available
usort($results, function ($a, $b) {
    if ($a['distance_km'] === null && $b['distance_km'] === null) {
        return 0;
    }
    if ($a['distance_km'] === null) {
        return 1;
    }
    if ($b['distance_km'] === null) {
        return -1;
    }
    return $a['distance_km'] <=> $b['distance_km'];
});
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Search Donors — BloodLink</title>
    <link rel="stylesheet" href="<?= escape(BASE_URL) ?>/assets/css/style.css">
</head>
<body class="theme-seeker">
    <?php include __DIR__ . '/../../includes/navbar.php'; ?>
    <div class="app-shell">
        <?php include __DIR__ . '/../../includes/sidebar.php'; ?>

        <main class="main-content">
            <div class="page-header">
                <div>
                    <h1>Search Compatible Donors</h1>
                    <p class="muted">Contact details remain masked until a donor accepts your blood request.</p>
                </div>
                <a href="<?= escape(BASE_URL) ?>/public/seeker/post_request.php" class="btn btn-sos">+ Post Request to Alert Donors</a>
            </div>

            <form method="GET" action="" class="card filter-bar">
                <div class="form-group">
                    <label for="blood_group">Recipient Blood Group</label>
                    <select id="blood_group" name="blood_group">
                        <option value="">All Compatible</option>
                        <?php foreach (getAllBloodGroups() as $bg): ?>
                            <option value="<?= escape($bg) ?>" <?= $bloodGroup === $bg ? 'selected' : '' ?>><?= escape($bg) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="city">City</label>
                    <input type="text" id="city" name="city" value="<?= escape($city) ?>" placeholder="e.g. Dhaka">
                </div>
                <div class="form-group">
                    <label for="area">Area</label>
                    <input type="text" id="area" name="area" value="<?= escape($area) ?>" placeholder="e.g. Dhanmondi">
                </div>
                <div class="form-group checkbox-group">
                    <label>
                        <input type="checkbox" name="available_only" value="1" <?= $availableOnly ? 'checked' : '' ?>>
                        Available &amp; Eligible Only
                    </label>
                </div>
                <button type="submit" class="btn btn-primary">Filter</button>
            </form>

            <?php if ($bloodGroup !== ''): ?>
                <p class="muted-sm" style="margin-bottom: 12px;">
                    Compatible donor groups for <strong><?= escape($bloodGroup) ?></strong>:
                    <strong><?= escape(implode(', ', $compatibleGroups)) ?></strong>
                </p>
            <?php endif; ?>

            <div class="card-grid">
                <?php if (empty($results)): ?>
                    <div class="card">
                        <p class="muted">No matching donors found for your filters. Try posting an SOS request to alert nearby donors.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($results as $donor): ?>
                        <div class="card donor-card">
                            <div class="card-header">
                                <h3><?= escape($donor['full_name']) ?></h3>
                                <span class="badge badge-blood"><?= escape($donor['blood_group']) ?></span>
                            </div>
                            <p class="muted-sm"><?= escape($donor['area']) ?>, <?= escape($donor['city']) ?></p>
                            <p class="muted-sm">
                                Distance: <strong><?= escape($donor['tier_label']) ?></strong>
                                <?php if ($donor['distance_km'] !== null): ?>
                                    (<?= escape((string) $donor['distance_km']) ?> km)
                                <?php endif; ?>
                            </p>
                            <p class="muted-sm">Contact: <code><?= escape(maskPhone($donor['phone'])) ?></code> (masked)</p>
                            <p class="muted-sm">Past Donations: <?= (int) $donor['total_donations'] ?></p>
                            <div class="card-footer">
                                <?php if ($donor['cooldown']['in_cooldown']): ?>
                                    <span class="badge badge-warning">Cooldown: <?= (int) $donor['cooldown']['days_remaining'] ?>d left</span>
                                <?php elseif ((int) $donor['is_available'] === 1): ?>
                                    <span class="badge badge-success">Available Now</span>
                                <?php else: ?>
                                    <span class="badge badge-muted">Unavailable</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script src="<?= escape(BASE_URL) ?>/assets/js/app.js"></script>
</body>
</html>
