<?php
/**
 * Admin Community Blood Drives Management Page.
 * Allows admins to create new blood drives, edit existing ones, or close drives.
 */

require_once __DIR__ . '/../../includes/auth_guard.php';
require_once __DIR__ . '/../../includes/csrf.php';

$admin = requireAdmin();
$pdo   = getDBConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        setFlash('danger', 'Invalid security token.');
        redirect('/public/admin/drives.php');
    }

    $action = $_POST['action'] ?? 'create';

    if ($action === 'close_drive') {
        $driveId = (int) ($_POST['drive_id'] ?? 0);
        $pdo->prepare("UPDATE blood_drives SET status = 'closed' WHERE id = ?")->execute([$driveId]);
        setFlash('info', 'Blood drive #' . $driveId . ' closed.');
        redirect('/public/admin/drives.php');
    }

    if ($action === 'save_drive') {
        $driveId      = (int) ($_POST['drive_id'] ?? 0);
        $title        = trim($_POST['title'] ?? '');
        $organizer    = trim($_POST['organizer_name'] ?? '');
        $city         = trim($_POST['city'] ?? '');
        $area         = trim($_POST['area'] ?? '');
        $venue        = trim($_POST['venue_address'] ?? '');
        $driveDate    = trim($_POST['drive_date'] ?? '');
        $startTime    = trim($_POST['start_time'] ?? '');
        $endTime      = trim($_POST['end_time'] ?? '');
        $description  = trim($_POST['description'] ?? '');

        if ($title !== '' && $organizer !== '' && $city !== '' && $venue !== '' && $driveDate !== '') {
            if ($driveId > 0) {
                $pdo->prepare(
                    'UPDATE blood_drives
                     SET title = ?, organizer_name = ?, city = ?, area = ?, venue_address = ?,
                         drive_date = ?, start_time = ?, end_time = ?, description = ?
                     WHERE id = ?'
                )->execute([$title, $organizer, $city, $area, $venue, $driveDate, $startTime, $endTime, $description ?: null, $driveId]);
                setFlash('success', 'Blood drive updated.');
            } else {
                $pdo->prepare(
                    'INSERT INTO blood_drives
                     (title, organizer_name, city, area, venue_address, drive_date, start_time, end_time, description, status, created_by)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                )->execute([$title, $organizer, $city, $area, $venue, $driveDate, $startTime, $endTime, $description ?: null, 'upcoming', $admin['id']]);
                setFlash('success', 'New community blood drive published.');
            }
        } else {
            setFlash('danger', 'Please fill in all required drive fields.');
        }
        redirect('/public/admin/drives.php');
    }
}

$editDrive = null;
if (!empty($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM blood_drives WHERE id = ? LIMIT 1');
    $stmt->execute([(int) $_GET['edit']]);
    $editDrive = $stmt->fetch();
}

$drives = $pdo->query(
    'SELECT bd.*, (SELECT COUNT(*) FROM drive_rsvps dr WHERE dr.drive_id = bd.id) AS rsvp_count
     FROM blood_drives bd
     ORDER BY bd.drive_date DESC'
)->fetchAll();

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Blood Drives — BloodLink Admin</title>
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
                    <h1>Community Blood Drives</h1>
                    <p class="muted">Create, edit, or close peer-organized donation camps.</p>
                </div>
            </div>

            <form method="POST" action="" class="card form-card" style="margin-bottom: 24px;">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="save_drive">
                <input type="hidden" name="drive_id" value="<?= (int) ($editDrive['id'] ?? 0) ?>">

                <h3><?= $editDrive ? 'Edit Blood Drive #' . (int) $editDrive['id'] : 'Create New Blood Drive' ?></h3>

                <div class="form-row">
                    <div class="form-group">
                        <label>Title *</label>
                        <input type="text" name="title" value="<?= escape($editDrive['title'] ?? '') ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Organizer Name *</label>
                        <input type="text" name="organizer_name" value="<?= escape($editDrive['organizer_name'] ?? '') ?>" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>City *</label>
                        <input type="text" name="city" value="<?= escape($editDrive['city'] ?? '') ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Area *</label>
                        <input type="text" name="area" value="<?= escape($editDrive['area'] ?? '') ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Venue Address *</label>
                        <input type="text" name="venue_address" value="<?= escape($editDrive['venue_address'] ?? '') ?>" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Date *</label>
                        <input type="date" name="drive_date" value="<?= escape($editDrive['drive_date'] ?? date('Y-m-d')) ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Start Time *</label>
                        <input type="time" name="start_time" value="<?= escape(substr($editDrive['start_time'] ?? '09:00', 0, 5)) ?>" required>
                    </div>
                    <div class="form-group">
                        <label>End Time *</label>
                        <input type="time" name="end_time" value="<?= escape(substr($editDrive['end_time'] ?? '15:00', 0, 5)) ?>" required>
                    </div>
                </div>

                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" rows="2"><?= escape($editDrive['description'] ?? '') ?></textarea>
                </div>

                <div class="page-actions">
                    <button type="submit" class="btn btn-primary"><?= $editDrive ? 'Update Drive' : 'Create Drive' ?></button>
                    <?php if ($editDrive): ?>
                        <a href="<?= escape(BASE_URL) ?>/public/admin/drives.php" class="btn btn-outline">Cancel Edit</a>
                    <?php endif; ?>
                </div>
            </form>

            <section class="card">
                <h2>All Blood Drives</h2>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Title</th>
                                <th>Location</th>
                                <th>Date &amp; Time</th>
                                <th>RSVPs</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($drives as $d): ?>
                                <tr>
                                    <td><strong><?= escape($d['title']) ?></strong><br><span class="muted-sm"><?= escape($d['organizer_name']) ?></span></td>
                                    <td><?= escape($d['area']) ?>, <?= escape($d['city']) ?></td>
                                    <td><?= escape($d['drive_date']) ?> (<?= escape(substr($d['start_time'], 0, 5)) ?>–<?= escape(substr($d['end_time'], 0, 5)) ?>)</td>
                                    <td><?= (int) $d['rsvp_count'] ?></td>
                                    <td><span class="badge badge-status-<?= escape($d['status']) ?>"><?= escape(ucfirst($d['status'])) ?></span></td>
                                    <td class="response-actions">
                                        <a href="?edit=<?= (int) $d['id'] ?>" class="btn btn-outline btn-sm">Edit</a>
                                        <?php if ($d['status'] === 'upcoming'): ?>
                                            <form method="POST" action="" class="inline-form">
                                                <?= csrfField() ?>
                                                <input type="hidden" name="action" value="close_drive">
                                                <input type="hidden" name="drive_id" value="<?= (int) $d['id'] ?>">
                                                <button type="submit" class="btn btn-danger btn-sm">Close</button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </main>
    </div>

    <?php include __DIR__ . '/../../includes/footer.php'; ?>
    <script src="<?= escape(BASE_URL) ?>/assets/js/app.js"></script>
</body>
</html>
