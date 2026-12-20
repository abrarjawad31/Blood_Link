<?php
/**
 * Admin Abuse & Broker Moderation Queue.
 * Allows moderators to Dismiss, Warn, Suspend, or Ban reported accounts.
 */

require_once __DIR__ . '/../../includes/auth_guard.php';
require_once __DIR__ . '/../../includes/csrf.php';

$admin = requireAdmin();
$pdo   = getDBConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        setFlash('danger', 'Invalid security token.');
        redirect('/public/admin/moderation.php');
    }

    $reportId       = (int) ($_POST['report_id'] ?? 0);
    $reportedUserId = (int) ($_POST['reported_user_id'] ?? 0);
    $decision       = $_POST['decision'] ?? '';
    $adminNotes     = trim($_POST['admin_notes'] ?? '');

    $allowedDecisions = ['dismissed', 'warned', 'suspended', 'banned'];
    if ($reportId > 0 && in_array($decision, $allowedDecisions, true)) {
        $pdo->beginTransaction();
        try {
            $pdo->prepare(
                'UPDATE abuse_reports
                 SET status = ?, admin_notes = ?, resolved_by = ?, resolved_at = NOW()
                 WHERE id = ?'
            )->execute([$decision, $adminNotes ?: null, $admin['id'], $reportId]);

            if ($decision !== 'dismissed' && $reportedUserId > 0) {
                $pdo->prepare('UPDATE users SET status = ? WHERE id = ? AND role != ?')
                    ->execute([$decision, $reportedUserId, 'admin']);
            }

            $pdo->commit();
            setFlash('success', 'Report #' . $reportId . ' resolved as "' . $decision . '".');
        } catch (Throwable $e) {
            $pdo->rollBack();
            setFlash('danger', 'Error updating report: ' . $e->getMessage());
        }
    }
    redirect('/public/admin/moderation.php');
}

$reports = $pdo->query(
    "SELECT ar.*,
            rep.full_name AS reporter_name,
            tgt.full_name AS reported_name, tgt.phone AS reported_phone, tgt.status AS reported_status
     FROM abuse_reports ar
     INNER JOIN users rep ON rep.id = ar.reporter_id
     INNER JOIN users tgt ON tgt.id = ar.reported_user_id
     ORDER BY FIELD(ar.status, 'pending', 'warned', 'suspended', 'banned', 'dismissed'), ar.created_at DESC"
)->fetchAll();

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Abuse Moderation — BloodLink Admin</title>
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
                    <h1>Abuse &amp; Broker Moderation Queue</h1>
                    <p class="muted">Review reports of brokers, fee demands, or misconduct and take action.</p>
                </div>
            </div>

            <div class="list-stack">
                <?php if (empty($reports)): ?>
                    <div class="card"><p class="muted">No abuse reports found.</p></div>
                <?php else: ?>
                    <?php foreach ($reports as $rep): ?>
                        <section class="card">
                            <div class="card-header">
                                <div>
                                    <h3>
                                        Report #<?= (int) $rep['id'] ?> — <?= escape(str_replace('_', ' ', ucfirst($rep['reason']))) ?>
                                    </h3>
                                    <p class="muted-sm">
                                        Reported User: <strong><?= escape($rep['reported_name']) ?></strong> (<?= escape($rep['reported_phone']) ?>)
                                        &middot; Account Status: <span class="badge badge-muted"><?= escape($rep['reported_status']) ?></span>
                                        &middot; Reporter: <?= escape($rep['reporter_name']) ?>
                                    </p>
                                </div>
                                <span class="badge badge-status-<?= escape($rep['status']) ?>"><?= escape(ucfirst($rep['status'])) ?></span>
                            </div>

                            <p><?= escape($rep['details']) ?></p>

                            <?php if ($rep['status'] === 'pending'): ?>
                                <form method="POST" action="" class="moderation-form">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="report_id" value="<?= (int) $rep['id'] ?>">
                                    <input type="hidden" name="reported_user_id" value="<?= (int) $rep['reported_user_id'] ?>">
                                    <input type="text" name="admin_notes" placeholder="Optional moderator note...">
                                    <div class="response-actions">
                                        <button type="submit" name="decision" value="dismissed" class="btn btn-outline btn-sm">Dismiss</button>
                                        <button type="submit" name="decision" value="warned" class="btn btn-warning btn-sm">Warn</button>
                                        <button type="submit" name="decision" value="suspended" class="btn btn-danger btn-sm">Suspend</button>
                                        <button type="submit" name="decision" value="banned" class="btn btn-danger btn-sm">Ban</button>
                                    </div>
                                </form>
                            <?php elseif ($rep['admin_notes']): ?>
                                <p class="muted-sm">Moderator Note: <?= escape($rep['admin_notes']) ?></p>
                            <?php endif; ?>
                        </section>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <?php include __DIR__ . '/../../includes/footer.php'; ?>
    <script src="<?= escape(BASE_URL) ?>/assets/js/app.js"></script>
</body>
</html>
