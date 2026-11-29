<?php
defined('ROOT') or exit;
$page_title = 'My Claims';

$user_id = (int) $_SESSION['user_id'];
$total   = (int) db_row('SELECT COUNT(*) AS c FROM claims WHERE user_id = ?', 'i', [$user_id])['c'];
$pg      = paginate($total, ROWS_PER_PAGE);

$result = db_query(
    'SELECT claims.id, claims.message, claims.status,
            items.id AS item_id, items.item_code, items.item_name, items.type, items.category, items.location, items.deleted_at
     FROM claims
     JOIN items ON claims.item_id = items.id
     WHERE claims.user_id = ?
     ORDER BY claims.id DESC LIMIT ? OFFSET ?',
    'iii',
    [$user_id, $pg['per_page'], $pg['offset']]
);

$stars = ['Pending' => '⏳', 'Approved' => '🌟', 'Rejected' => '❌'];

include INCLUDES . '/header.php';
?>

<main class="container container-wide">
    <h1>My Claims</h1>
    <p class="muted">Track the status of every claim you've submitted. You also get an alert (and an email) when a claim is decided.</p>

    <?php if ($total === 0): ?>
        <div class="empty-state">
            <p>You haven't submitted any claims yet.</p>
            <a class="button" href="<?= url('/items') ?>">Browse Items</a>
        </div>
    <?php endif; ?>

    <?php while ($row = mysqli_fetch_assoc($result)): ?>
        <article class="claim-card">
            <div class="claim-card-head">
                <h3><?= ($stars[$row['status']] ?? '') . ' ' . e($row['item_name']) ?> <span class="item-code"><?= e(item_label(['id' => $row['item_id'], 'item_code' => $row['item_code']])) ?></span></h3>
                <span class="badge badge-<?= strtolower(e($row['status'])) ?>"><?= e($row['status']) ?></span>
            </div>
            <ul class="item-meta">
                <li><?= e($row['type']) ?></li>
                <li>📁 <?= e($row['category']) ?></li>
                <li>📍 <?= e($row['location']) ?></li>
            </ul>
            <p class="muted"><em>"<?= e($row['message']) ?>"</em></p>

            <?php if ($row['deleted_at'] !== null): ?>
                <p class="muted">This item was removed from the portal.</p>
            <?php elseif ($row['status'] === 'Approved'): ?>
                <p class="claim-success-note">🌟 Your claim was approved! Collect your item from <?= e(PICKUP_POINT) ?>.</p>
            <?php endif; ?>
        </article>
    <?php endwhile; ?>

    <?= pager_html($pg) ?>
</main>

<?php include INCLUDES . '/footer.php'; ?>
