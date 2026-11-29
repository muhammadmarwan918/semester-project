<?php
defined('ROOT') or exit;
$page_title = 'Manage Items';

$total = (int) db_row('SELECT COUNT(*) AS c FROM items')['c'];
$pg    = paginate($total, ROWS_PER_PAGE);

// Deleted items are still listed (greyed out) because the portal keeps a full history (FR-10)
$result = db_query(
    'SELECT items.*, users.name AS reporter
     FROM items
     LEFT JOIN users ON items.user_id = users.id
     ORDER BY items.id DESC
     LIMIT ? OFFSET ?',
    'ii',
    [$pg['per_page'], $pg['offset']]
);

include INCLUDES . '/header.php';
?>

<main class="container container-wide">
    <h1>Manage Items</h1>
    <p class="muted">Change an item's status (the reporter is notified), view its history, or remove spam. Removed items stay in the history.</p>

    <div class="table-wrap">
        <table>
            <thead>
                <tr><th>ID</th><th>Photo</th><th>Item</th><th>Type</th><th>Category</th><th>Location</th><th>Date</th><th>Reported by</th><th>Status</th><th>Action</th></tr>
            </thead>
            <tbody>
            <?php while ($row = mysqli_fetch_assoc($result)): ?>
                <?php $deleted = $row['deleted_at'] !== null; ?>
                <tr class="<?= $deleted ? 'row-deleted' : '' ?>">
                    <td><span class="item-code"><?= e(item_label($row)) ?></span></td>
                    <td><?php if ($img = item_image_url($row['image'])): ?><a href="<?= e($img) ?>" target="_blank" rel="noopener"><img class="thumb" src="<?= e($img) ?>" alt="" loading="lazy"></a><?php else: ?>&mdash;<?php endif; ?></td>
                    <td><?= e($row['item_name']) ?></td>
                    <td><?= e($row['type']) ?></td>
                    <td><?= e($row['category']) ?></td>
                    <td><?= e($row['location']) ?></td>
                    <td><?= e($row['item_date']) ?></td>
                    <td><?= $row['reporter'] !== null ? e($row['reporter']) : '&mdash;' ?></td>
                    <td>
                        <?php if ($deleted): ?>
                            <span class="badge badge-rejected">Deleted</span>
                        <?php else: ?>
                            <span class="badge badge-<?= strtolower(e($row['status'])) ?>"><?= e($row['status']) ?></span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if (!$deleted): ?>
                            <form method="POST" action="<?= url('/admin/item-status') ?>" class="inline-form status-form">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                <select name="status" aria-label="New status">
                                    <?php foreach (['Open', 'Claimed', 'Returned'] as $s): ?>
                                        <option value="<?= $s ?>" <?= $row['status'] === $s ? 'selected' : '' ?>><?= $s ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="button button-small">Update</button>
                            </form>
                        <?php endif; ?>
                        <a class="button button-small button-secondary" href="<?= url('/admin/history?item_id=' . (int) $row['id']) ?>">History</a>
                        <?php if (!$deleted): ?>
                            <form method="POST" action="<?= url('/admin/delete-item') ?>" class="inline-form"
                                  onsubmit="return confirm('Remove this item? Its pending claims will be rejected. The record stays in the history.');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                <button type="submit" class="button button-small button-danger">Delete</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>

    <?= pager_html($pg) ?>
</main>

<?php include INCLUDES . '/footer.php'; ?>
