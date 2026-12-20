<?php
/**
 * Donor History & Printable Appreciation Certificate Page.
 * Lists all verified completed donations and renders a clean printable HTML/CSS certificate.
 */

require_once __DIR__ . '/../../includes/auth_guard.php';

$user = requireDonor();
$pdo  = getDBConnection();

$stmt = $pdo->prepare(
    'SELECT d.*, u.full_name AS seeker_name,
            COALESCE(NULLIF(br.location_details, \'\'), d.city) AS meetup_location
     FROM donations d
     LEFT JOIN users u ON u.id = d.seeker_id
     LEFT JOIN blood_requests br ON br.id = d.request_id
     WHERE d.donor_id = ?
     ORDER BY d.donation_date DESC, d.id DESC'
);
$stmt->execute([$user['id']]);
$donations = $stmt->fetchAll();

// Optional selected certificate to preview/print
$certId = (int) ($_GET['cert'] ?? 0);
$selectedCert = null;
foreach ($donations as $don) {
    if ((int) $don['id'] === $certId) {
        $selectedCert = $don;
        break;
    }
}
if (!$selectedCert && !empty($donations)) {
    $selectedCert = $donations[0];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Donation History &amp; Certificate — BloodLink</title>
    <link rel="stylesheet" href="<?= escape(BASE_URL) ?>/assets/css/style.css">
</head>
<body class="theme-donor">
    <?php include __DIR__ . '/../../includes/navbar.php'; ?>
    <div class="app-shell">
        <?php include __DIR__ . '/../../includes/sidebar.php'; ?>

        <main class="main-content">
            <div class="page-header no-print">
                <div>
                    <h1>Donation History &amp; Certificate</h1>
                    <p class="muted">Every voluntary donation saves lives. Print or save your appreciation certificate.</p>
                </div>
                <?php if ($selectedCert): ?>
                    <button type="button" onclick="window.print()" class="btn btn-primary">Print Certificate</button>
                <?php endif; ?>
            </div>

            <?php if ($selectedCert): ?>
                <!-- Printable Appreciation Certificate -->
                <section class="certificate-box" id="printableCertificate">
                    <div class="certificate-inner">
                        <div class="cert-brand">&#10084; BloodLink Voluntary Network</div>
                        <h2>Certificate of Appreciation</h2>
                        <p class="cert-subtitle">This certificate is proudly presented to</p>
                        <div class="cert-name"><?= escape($user['full_name']) ?></div>
                        <p class="cert-body">
                            In grateful recognition of your selfless voluntary blood donation of
                            <strong><?= escape($selectedCert['blood_group']) ?></strong>
                            (<?= (int) $selectedCert['units_donated'] ?> unit) on
                            <strong><?= escape($selectedCert['donation_date']) ?></strong> at
                            <strong><?= escape($selectedCert['meetup_location']) ?></strong>.
                        </p>
                        <div class="cert-meta">
                            <span>Certificate ID: <code><?= escape($selectedCert['certificate_code']) ?></code></span>
                            <span>100% Voluntary Peer-to-Peer Gift of Life</span>
                        </div>
                    </div>
                </section>
            <?php endif; ?>

            <section class="card no-print">
                <div class="card-header">
                    <h2>Past Donations (<?= count($donations) ?>)</h2>
                </div>
                <?php if (empty($donations)): ?>
                    <p class="muted">No completed donations recorded yet.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Blood Group</th>
                                    <th>Units</th>
                                    <th>Meetup / Clinic Address</th>
                                    <th>Seeker</th>
                                    <th>Certificate</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($donations as $don): ?>
                                    <tr>
                                        <td><?= escape($don['donation_date']) ?></td>
                                        <td><span class="badge badge-blood"><?= escape($don['blood_group']) ?></span></td>
                                        <td><?= (int) $don['units_donated'] ?></td>
                                        <td><?= escape($don['meetup_location']) ?></td>
                                        <td><?= escape($don['seeker_name'] ?? 'Peer Seeker') ?></td>
                                        <td>
                                            <a href="?cert=<?= (int) $don['id'] ?>" class="btn btn-outline btn-sm">
                                                View <?= escape($don['certificate_code']) ?>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>
        </main>
    </div>

    <?php include __DIR__ . '/../../includes/footer.php'; ?>
    <script src="<?= escape(BASE_URL) ?>/assets/js/app.js"></script>
</body>
</html>
