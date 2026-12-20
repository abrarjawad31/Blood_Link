<?php
/**
 * Community Blood Drives Page for Donors.
 * Lists upcoming community blood drives and allows donors to RSVP or cancel RSVP.
 */

require_once __DIR__ . '/../../includes/auth_guard.php';
require_once __DIR__ . '/../../includes/csrf.php';

$user = requireDonor();
$pdo  = getDBConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        setFlash('danger', 'Invalid security token.');
        redirect('/public/donor/blood_drives.php');
    }

    $driveId = (int) ($_POST['drive_id'] ?? 0);
    $action  = $_POST['rsvp_action'] ?? 'join';

    if ($driveId > 0) {
        if ($action === 'cancel') {
            $pdo->prepare('DELETE FROM drive_rsvps WHERE drive_id = ? AND donor_id = ?')->execute([$driveId, $user['id']]);
            setFlash('info', 'RSVP cancelled.');
        } else {
            $pdo->prepare('INSERT IGNORE INTO drive_rsvps (drive_id, donor_id) VALUES (?, ?)')->execute([$driveId, $user['id']]);
            setFlash('success', 'You have RSVPed for this community blood drive!');
        }
    }
    redirect('/public/donor/blood_drives.php');
}

$stmt = $pdo->prepare(
    "SELECT bd.*,
        (SELECT COUNT(*) FROM drive_rsvps dr WHERE dr.drive_id = bd.id) AS rsvp_count,
        (SELECT COUNT(*) FROM drive_rsvps dr WHERE dr.drive_id = bd.id AND dr.donor_id = ?) AS user_rsvped
     FROM blood_drives bd
     WHERE bd.status = 'upcoming'
     ORDER BY bd.drive_date ASC"
);
$stmt->execute([$user['id']]);
$drives = $stmt->fetchAll();

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Community Blood Drives — BloodLink</title>
    <link rel="stylesheet" href="<?= escape(BASE_URL) ?>/assets/css/style.css">
</head>
<body class="theme-donor">
    <?php include __DIR__ . '/../../includes/navbar.php'; ?>
    <div class="app-shell">
        <?php include __DIR__ . '/../../includes/sidebar.php'; ?>

        <main class="main-content">
            <?php if ($flash): ?>
                <div class="alert alert-<?= escape($flash['type']) ?>"><?= escape($flash['message']) ?></div>
            <?php endif; ?>

            <div class="page-header">
                <div>
                    <h1>Upcoming Community Blood Drives</h1>
                    <p class="muted">Join peer-organized donation camps in your city.</p>
                </div>
            </div>

            <div class="card-grid">
                <?php if (empty($drives)): ?>
                    <div class="card"><p class="muted">No upcoming blood drives scheduled right now.</p></div>
                <?php else: ?>
                    <?php foreach ($drives as $drive): ?>
                        <div class="card">
                            <div class="card-header">
                                <h3><?= escape($drive['title']) ?></h3>
                                <span class="badge badge-success"><?= (int) $drive['rsvp_count'] ?> Going</span>
                            </div>
                            <p class="muted-sm">Organizer: <strong><?= escape($drive['organizer_name']) ?></strong></p>
                            <p class="muted-sm">
                                Date: <strong><?= escape($drive['drive_date']) ?></strong>
                                (<?= escape(substr($drive['start_time'], 0, 5)) ?> – <?= escape(substr($drive['end_time'], 0, 5)) ?>)
                            </p>
                            <p class="muted-sm">Venue: <?= escape($drive['venue_address']) ?> (<?= escape($drive['area']) ?>, <?= escape($drive['city']) ?>)</p>
                            <?php if ($drive['description']): ?>
                                <p class="muted-sm"><?= escape($drive['description']) ?></p>
                            <?php endif; ?>

                            <div class="card-footer">
                                <form method="POST" action="">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="drive_id" value="<?= (int) $drive['id'] ?>">
                                    <?php if ((int) $drive['user_rsvped'] > 0): ?>
                                        <button type="submit" name="rsvp_action" value="cancel" class="btn btn-outline btn-sm">
                                            Cancel RSVP
                                        </button>
                                    <?php else: ?>
                                        <button type="submit" name="rsvp_action" value="join" class="btn btn-primary btn-sm">
                                            RSVP to Donate
                                        </button>
                                    <?php endif; ?>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <?php include __DIR__ . '/../../includes/footer.php'; ?>
    <script src="<?= escape(BASE_URL) ?>/assets/js/app.js"></script>
</body>
</html>
