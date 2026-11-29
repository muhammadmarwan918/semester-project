<?php
defined('ROOT') or exit;
$page_title = 'My Reports';

$user_id = (int) $_SESSION['user_id'];
$total   = (int) db_row('SELECT COUNT(*) AS c FROM items WHERE user_id = ? AND deleted_at IS NULL', 'i', [$user_id])['c'];
$pg      = paginate($total, ROWS_PER_PAGE);

$result = db_query(
    'SELECT * FROM items WHERE user_id = ? AND deleted_at IS NULL ORDER BY id DESC LIMIT ? OFFSET ?',
    'iii',
    [$user_id, $pg['per_page'], $pg['offset']]
);

include INCLUDES . '/header.php';
?>

<main class="container container-wide">
    <h1>My Reports</h1>
    <p class="muted">Your lost and found reports. You can edit or delete a report while its status is Open.</p>

    <?php if ($total === 0): ?>
        <div class="empty-state">
            <p>You haven't reported anything yet.</p>
            <a class="button" href="<?= url('/report') ?>">Report an Item</a>
        </div>
    <?php endif; ?>

    <?php while ($row = mysqli_fetch_assoc($result)): ?>
        <article class="claim-card">
            <div class="claim-card-head">
                <h3><?= e($row['item_name']) ?> <span class="item-code"><?= e(item_label($row)) ?></span></h3>
                <span class="badge badge-<?= strtolower(e($row['status'])) ?>"><?= e($row['status']) ?></span>
            </div>
            <ul class="item-meta">
                <li><?= e($row['type']) ?></li>
                <li>📁 <?= e($row['category']) ?></li>
                <li>📍 <?= e($row['location']) ?></li>
                <li>📅 <?= e($row['item_date']) ?></li>
            </ul>
            <p class="muted"><?= e($row['description']) ?></p>

            <?php if ($row['status'] === 'Open'): ?>
                <div class="button-row">
                    <a class="button button-small" href="<?= url('/edit-item?id=' . (int) $row['id']) ?>">Edit</a>
                    <form method="POST" action="<?= url('/my-items/delete') ?>" class="inline-form"
                          onsubmit="return confirm('Delete this report? Pending claims on it will be closed.');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                        <button type="submit" class="button button-small button-danger">Delete</button>
                    </form>
                </div>
            <?php else: ?>
                <p class="muted">Status is <?= e($row['status']) ?>, so this report can no longer be edited or deleted.</p>
            <?php endif; ?>
        </article>
    <?php endwhile; ?>

    <?= pager_html($pg) ?>
</main>

<?php include INCLUDES . '/footer.php'; ?>
