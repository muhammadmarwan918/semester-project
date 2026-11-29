<?php
defined('ROOT') or exit;
$page_title = 'Admin Dashboard';

// Item stats in ONE aggregate query (deleted items are not counted)
$stats = mysqli_fetch_assoc(db_query(
    "SELECT COUNT(*) AS total,
            COALESCE(SUM(status = 'Open'), 0)     AS open_items,
            COALESCE(SUM(status = 'Claimed'), 0)  AS claimed_items,
            COALESCE(SUM(status = 'Returned'), 0) AS returned_items
     FROM items WHERE deleted_at IS NULL"
));
$pending    = (int) db_row("SELECT COUNT(*) AS c FROM claims WHERE status = 'Pending'")['c'];
$unverified = (int) db_row('SELECT COUNT(*) AS c FROM users WHERE is_verified = 0')['c'];
$mail_wait  = (int) db_row('SELECT COUNT(*) AS c FROM email_queue WHERE sent_at IS NULL AND failed = 0')['c'];
$mail_fail  = (int) db_row('SELECT COUNT(*) AS c FROM email_queue WHERE failed = 1')['c'];

include INCLUDES . '/header.php';
?>

<main class="container container-wide">
    <h1>Admin Dashboard</h1>

    <div class="stats-grid">
        <div class="stat-card"><div class="stat-label">Total Items</div><div class="stat-value"><?= (int) $stats['total'] ?></div></div>
        <div class="stat-card"><div class="stat-label">Open Items</div><div class="stat-value"><?= (int) $stats['open_items'] ?></div></div>
        <div class="stat-card"><div class="stat-label">Claimed Items</div><div class="stat-value"><?= (int) $stats['claimed_items'] ?></div></div>
        <div class="stat-card"><div class="stat-label">Returned Items</div><div class="stat-value"><?= (int) $stats['returned_items'] ?></div></div>
        <div class="stat-card"><div class="stat-label">Pending Claims</div><div class="stat-value"><?= $pending ?></div></div>
        <div class="stat-card"><div class="stat-label">Unverified Users</div><div class="stat-value"><?= $unverified ?></div></div>
        <div class="stat-card"><div class="stat-label">Emails Waiting</div><div class="stat-value"><?= $mail_wait ?></div></div>
        <div class="stat-card"><div class="stat-label">Emails Failed</div><div class="stat-value"><?= $mail_fail ?></div></div>
    </div>

    <?php if ($mail_fail > 0): ?>
        <p class="muted">Some emails could not be delivered after several retries. Check the mail settings in <code>config.php</code> (MAIL_TRANSPORT). Students still received the in-app alert.</p>
    <?php endif; ?>

    <div class="button-row">
        <a class="button" href="<?= url('/admin') ?>">Review Claims</a>
        <a class="button button-secondary" href="<?= url('/admin/items') ?>">Manage Items</a>
        <a class="button button-secondary" href="<?= url('/admin/reports') ?>">Summary Reports</a>
        <a class="button button-secondary" href="<?= url('/admin/users') ?>">Verify Users</a>
    </div>
</main>

<?php include INCLUDES . '/footer.php'; ?>
