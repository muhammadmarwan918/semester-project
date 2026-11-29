<?php
defined('ROOT') or exit;
$page_title = 'Alerts';

$user_id = (int) $_SESSION['user_id'];
$total   = (int) db_row('SELECT COUNT(*) AS c FROM notifications WHERE user_id = ?', 'i', [$user_id])['c'];
$pg      = paginate($total, ROWS_PER_PAGE);

$result = db_query(
    'SELECT id, message, link, is_read, created_at FROM notifications
     WHERE user_id = ? ORDER BY id DESC LIMIT ? OFFSET ?',
    'iii',
    [$user_id, $pg['per_page'], $pg['offset']]
);
$unread = (int) db_row('SELECT COUNT(*) AS c FROM notifications WHERE user_id = ? AND is_read = 0', 'i', [$user_id])['c'];

include INCLUDES . '/header.php';
?>

<main class="container container-narrow">
    <h1>Alerts</h1>
    <p class="muted">Updates about your claims and reports. The same messages are emailed to you.</p>

    <?php if ($unread > 0): ?>
        <form method="POST" action="<?= url('/notifications/read') ?>" class="inline-form">
            <?= csrf_field() ?>
            <button type="submit" class="button button-small button-secondary">Mark all as read (<?= $unread ?>)</button>
        </form>
    <?php endif; ?>

    <?php if ($total === 0): ?>
        <div class="empty-state"><p>No alerts yet.</p></div>
    <?php endif; ?>

    <?php while ($row = mysqli_fetch_assoc($result)): ?>
        <article class="notice <?= $row['is_read'] ? '' : 'notice-unread' ?>">
            <p><?= e($row['message']) ?></p>
            <p class="muted">
                <?= e($row['created_at']) ?>
                <?php if ($row['link']): ?>&middot; <a href="<?= e(url($row['link'])) ?>">View</a><?php endif; ?>
            </p>
        </article>
    <?php endwhile; ?>

    <?= pager_html($pg) ?>
</main>

<?php include INCLUDES . '/footer.php'; ?>
