<?php
/**
 * Admin Regional Shortage Broadcasts Page.
 * Sends targeted shortage alert notifications to eligible donors by city and/or blood group.
 */

require_once __DIR__ . '/../../includes/auth_guard.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/compatibility.php';

$admin = requireAdmin();
$pdo   = getDBConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        setFlash('danger', 'Invalid security token.');
        redirect('/public/admin/broadcasts.php');
    }

    $targetCity       = trim($_POST['target_city'] ?? 'ALL');
    $targetBloodGroup = trim($_POST['target_blood_group'] ?? 'ALL');
    $title            = trim($_POST['title'] ?? '');
    $message          = trim($_POST['message'] ?? '');

    if ($title === '' || $message === '') {
        setFlash('danger', 'Broadcast title and message are required.');
        redirect('/public/admin/broadcasts.php');
    }

    // Find matching active donors (not in 90-day cooldown)
    $sql = "SELECT dp.user_id
            FROM donor_profiles dp
            INNER JOIN users u ON u.id = dp.user_id
            WHERE u.status IN ('active', 'warned')
              AND (dp.last_donation_date IS NULL OR DATE_ADD(dp.last_donation_date, INTERVAL " . COOLDOWN_DAYS . " DAY) <= CURDATE())";
    $params = [];

    if ($targetCity !== '' && strtoupper($targetCity) !== 'ALL') {
        $sql .= ' AND LOWER(dp.city) = LOWER(?)';
        $params[] = $targetCity;
    } else {
        $targetCity = 'ALL';
    }

    if ($targetBloodGroup !== '' && strtoupper($targetBloodGroup) !== 'ALL') {
        $sql .= ' AND dp.blood_group = ?';
        $params[] = $targetBloodGroup;
    } else {
        $targetBloodGroup = 'ALL';
    }

    $donorStmt = $pdo->prepare($sql);
    $donorStmt->execute($params);
    $donors = $donorStmt->fetchAll();

    foreach ($donors as $d) {
        createNotification($pdo, (int) $d['user_id'], 'donor', $title, $message, BASE_URL . '/public/donor/alerts.php');
    }

    $pdo->prepare(
        'INSERT INTO broadcasts (admin_id, target_city, target_blood_group, title, message, recipients_count)
         VALUES (?, ?, ?, ?, ?, ?)'
    )->execute([$admin['id'], $targetCity, $targetBloodGroup, $title, $message, count($donors)]);

    setFlash('success', 'Broadcast sent to ' . count($donors) . ' eligible donor(s).');
    redirect('/public/admin/broadcasts.php');
}

$broadcasts = $pdo->query(
    'SELECT b.*, u.full_name AS admin_name
     FROM broadcasts b
     INNER JOIN users u ON u.id = b.admin_id
     ORDER BY b.created_at DESC'
)->fetchAll();

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shortage Broadcasts — BloodLink Admin</title>
    <link rel="stylesheet" href="<?= escape(BASE_URL) ?>/assets/css/style.css">
</head>
<body class="theme-admin">
    <?php include __DIR__ . '/../../includes/navbar.php'; ?>
    <div class="app-shell">
        <?php include __DIR__ . '/../../includes/sidebar.php'; ?>

        <main class="main-content">
            <?php if ($flash): ?>
                <div class="alert alert-<?= escape($flash['type']) ?>"><?= escape($flash['message']) ?></div>
            <?php endif; ?>

            <div class="page-header">
                <div>
                    <h1>Regional Shortage Broadcasts</h1>
                    <p class="muted">Alert eligible donors in a city when specific blood groups are running low.</p>
                </div>
            </div>

            <form method="POST" action="" class="card form-card" style="margin-bottom: 24px;">
                <?= csrfField() ?>
                <div class="form-row">
                    <div class="form-group">
                        <label for="target_city">Target City (or ALL)</label>
                        <input type="text" id="target_city" name="target_city" value="ALL" placeholder="e.g. Dhaka or ALL">
                    </div>
                    <div class="form-group">
                        <label for="target_blood_group">Target Blood Group</label>
                        <select id="target_blood_group" name="target_blood_group">
                            <option value="ALL">ALL Groups</option>
                            <?php foreach (getAllBloodGroups() as $bg): ?>
                                <option value="<?= escape($bg) ?>"><?= escape($bg) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label for="title">Alert Title *</label>
                    <input type="text" id="title" name="title" placeholder="e.g. Urgent O- Shortage in Dhaka" required>
                </div>
                <div class="form-group">
                    <label for="message">Alert Message *</label>
                    <textarea id="message" name="message" rows="3" placeholder="Explain the shortage and encourage available donors to check alerts..." required></textarea>
                </div>
                <button type="submit" class="btn btn-primary">Send Broadcast Alert</button>
            </form>

            <section class="card">
                <h2>Sent Broadcasts</h2>
                <?php if (empty($broadcasts)): ?>
                    <p class="muted">No broadcasts sent yet.</p>
                <?php else: ?>
                    <div class="list-stack">
                        <?php foreach ($broadcasts as $b): ?>
                            <div class="list-item">
                                <div>
                                    <strong><?= escape($b['title']) ?></strong>
                                    <span class="badge badge-blood"><?= escape($b['target_blood_group']) ?></span>
                                    <span class="badge badge-muted"><?= escape($b['target_city']) ?></span>
                                    <div class="muted-sm"><?= escape($b['message']) ?></div>
                                </div>
                                <div class="text-right">
                                    <strong><?= (int) $b['recipients_count'] ?> donor(s)</strong>
                                    <div class="muted-sm"><?= escape($b['created_at']) ?></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>
        </main>
    </div>

    <?php include __DIR__ . '/../../includes/footer.php'; ?>
    <script src="<?= escape(BASE_URL) ?>/assets/js/app.js"></script>
</body>
</html>
