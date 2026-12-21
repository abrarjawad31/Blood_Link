<?php
/**
 * Admin User Messages / Contact Inquiries Page.
 * Allows admins to view incoming messages from contact_messages, send a reply
 * (notifying registered users in-app), and mark inquiries as replied or resolved.
 */

require_once __DIR__ . '/../../includes/auth_guard.php';
require_once __DIR__ . '/../../includes/csrf.php';

$admin = requireAdmin();
$pdo   = getDBConnection();

// Ensure contact_messages table and admin-handling columns exist
$pdo->exec(
    "CREATE TABLE IF NOT EXISTS `contact_messages` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
        `user_id` INT UNSIGNED DEFAULT NULL,
        `full_name` VARCHAR(100) NOT NULL,
        `email` VARCHAR(120) NOT NULL,
        `subject` VARCHAR(160) NOT NULL,
        `message` TEXT NOT NULL,
        `status` ENUM('unread', 'replied', 'resolved') NOT NULL DEFAULT 'unread',
        `admin_reply` TEXT DEFAULT NULL,
        `replied_by` INT UNSIGNED DEFAULT NULL,
        `replied_at` DATETIME DEFAULT NULL,
        `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
);

// Safely add status/reply columns if table was created earlier without them
$colCheck = $pdo->query("SHOW COLUMNS FROM contact_messages LIKE 'status'")->fetch();
if (!$colCheck) {
    $pdo->exec(
        "ALTER TABLE contact_messages
         ADD COLUMN `status` ENUM('unread', 'replied', 'resolved') NOT NULL DEFAULT 'unread' AFTER `message`,
         ADD COLUMN `admin_reply` TEXT DEFAULT NULL AFTER `status`,
         ADD COLUMN `replied_by` INT UNSIGNED DEFAULT NULL AFTER `admin_reply`,
         ADD COLUMN `replied_at` DATETIME DEFAULT NULL AFTER `replied_by`"
    );
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        setFlash('danger', 'Invalid security token.');
        redirect('/public/admin/messages.php');
    }

    $msgId      = (int) ($_POST['message_id'] ?? 0);
    $action     = $_POST['action'] ?? '';
    $adminReply = trim($_POST['admin_reply'] ?? '');

    if ($msgId > 0 && in_array($action, ['reply', 'resolve'], true)) {
        $rowStmt = $pdo->prepare('SELECT id, user_id, subject FROM contact_messages WHERE id = ? LIMIT 1');
        $rowStmt->execute([$msgId]);
        $msgRow = $rowStmt->fetch();

        if ($msgRow) {
            if ($action === 'reply' && $adminReply !== '') {
                $pdo->prepare(
                    "UPDATE contact_messages
                     SET status = 'replied', admin_reply = ?, replied_by = ?, replied_at = NOW()
                     WHERE id = ?"
                )->execute([$adminReply, $admin['id'], $msgId]);

                // Notify registered user in-app when they have an account
                if (!empty($msgRow['user_id'])) {
                    createNotification(
                        $pdo,
                        (int) $msgRow['user_id'],
                        'seeker',
                        'Reply to: ' . $msgRow['subject'],
                        $adminReply,
                        BASE_URL . '/public/contact.php'
                    );
                }
                setFlash('success', 'Reply saved for message #' . $msgId . '.');
            } elseif ($action === 'resolve') {
                $pdo->prepare(
                    "UPDATE contact_messages
                     SET status = 'resolved', replied_by = ?, replied_at = COALESCE(replied_at, NOW())
                     WHERE id = ?"
                )->execute([$admin['id'], $msgId]);
                setFlash('info', 'Message #' . $msgId . ' marked as resolved.');
            }
        }
    }
    redirect('/public/admin/messages.php');
}

$messages = $pdo->query(
    "SELECT cm.*, u.phone AS user_phone, adm.full_name AS admin_name
     FROM contact_messages cm
     LEFT JOIN users u ON u.id = cm.user_id
     LEFT JOIN users adm ON adm.id = cm.replied_by
     ORDER BY FIELD(cm.status, 'unread', 'replied', 'resolved'), cm.created_at DESC"
)->fetchAll();

$unreadCount = 0;
foreach ($messages as $m) {
    if ($m['status'] === 'unread') {
        $unreadCount++;
    }
}

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Messages — BloodLink Admin</title>
    <link rel="stylesheet" href="<?= escape(BASE_URL) ?>/assets/css/style.css?v=<?= filemtime(__DIR__ . '/../../assets/css/style.css') ?>">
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
                    <h1>User Messages &amp; Inquiries</h1>
                    <p class="muted">Handle support questions and contact messages submitted by users and visitors (<?= $unreadCount ?> unread).</p>
                </div>
            </div>

            <div class="list-stack">
                <?php if (empty($messages)): ?>
                    <div class="card"><p class="muted">No user messages received yet.</p></div>
                <?php else: ?>
                    <?php foreach ($messages as $msg): ?>
                        <section class="card">
                            <div class="card-header">
                                <div>
                                    <h3><?= escape($msg['subject']) ?></h3>
                                    <p class="muted-sm">
                                        From: <strong><?= escape($msg['full_name']) ?></strong>
                                        (&lt;<?= escape($msg['email']) ?>&gt;)
                                        <?php if ($msg['user_phone']): ?>
                                            &middot; Registered User (<?= escape($msg['user_phone']) ?>)
                                        <?php else: ?>
                                            &middot; Guest Visitor
                                        <?php endif; ?>
                                        &middot; <?= escape($msg['created_at']) ?>
                                    </p>
                                </div>
                                <span class="badge badge-status-<?= $msg['status'] === 'unread' ? 'pending' : ($msg['status'] === 'replied' ? 'matched' : 'fulfilled') ?>">
                                    <?= escape(ucfirst($msg['status'])) ?>
                                </span>
                            </div>

                            <p style="margin-bottom: 12px;"><?= nl2br(escape($msg['message'])) ?></p>

                            <?php if ($msg['admin_reply']): ?>
                                <div class="alert alert-info" style="margin-bottom: 12px;">
                                    <strong>Admin Reply<?= $msg['admin_name'] ? ' (' . escape($msg['admin_name']) . ')' : '' ?>:</strong>
                                    <?= nl2br(escape($msg['admin_reply'])) ?>
                                </div>
                            <?php endif; ?>

                            <?php if ($msg['status'] !== 'resolved'): ?>
                                <form method="POST" action="" class="moderation-form">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="message_id" value="<?= (int) $msg['id'] ?>">
                                    <input type="text" name="admin_reply" placeholder="Write a reply or resolution note..." style="flex: 1; min-width: 220px;">
                                    <div class="response-actions">
                                        <button type="submit" name="action" value="reply" class="btn btn-primary btn-sm">Send Reply</button>
                                        <button type="submit" name="action" value="resolve" class="btn btn-outline btn-sm">Mark Resolved</button>
                                    </div>
                                </form>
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
