<?php
defined('ROOT') or exit;
$page_title = 'Claim Item';

$item_id = (int) ($_GET['item_id'] ?? 0);
$item    = db_row('SELECT * FROM items WHERE id = ? AND deleted_at IS NULL', 'i', [$item_id]);

// Only open items that were FOUND can be claimed (a "Lost" report has nothing to claim yet)
if (!$item) {
    flash('error', 'Item not found.');
    redirect('/items');
}
if ($item['type'] !== 'Found') {
    flash('error', 'Only found items can be claimed. If you found this lost item, report it as Found.');
    redirect('/items');
}
if ($item['status'] !== 'Open') {
    flash('error', 'This item is no longer available to claim.');
    redirect('/items');
}
if ($item['user_id'] !== null && (int) $item['user_id'] === (int) $_SESSION['user_id']) {
    flash('error', 'You cannot claim an item that you reported yourself.');
    redirect('/items');
}

include INCLUDES . '/header.php';
?>

<main class="container container-narrow">
    <h1>Claim Item</h1>

    <article class="item-card item-card-static">
        <div class="item-card-top">
            <span class="badge badge-type-<?= strtolower(e($item['type'])) ?>"><?= e($item['type']) ?></span>
            <span class="item-code"><?= e(item_label($item)) ?></span>
            <span class="badge badge-<?= strtolower(e($item['status'])) ?>"><?= e($item['status']) ?></span>
        </div>
        <?php if ($img = item_image_url($item['image'])): ?>
            <a href="<?= e($img) ?>" target="_blank" rel="noopener"><img class="item-img" src="<?= e($img) ?>" alt="Photo of <?= e($item['item_name']) ?>"></a>
        <?php endif; ?>
        <h3><?= e($item['item_name']) ?></h3>
        <ul class="item-meta">
            <li>📁 <?= e($item['category']) ?></li>
            <li>📍 <?= e($item['location']) ?></li>
            <li>📅 <?= e($item['item_date']) ?></li>
        </ul>
        <p class="item-desc"><?= e($item['description']) ?></p>
    </article>

    <form action="<?= url('/claim/submit') ?>" method="POST">
        <?= csrf_field() ?>
        <input type="hidden" name="item_id" value="<?= (int) $item['id'] ?>">

        <label for="message">Proof of ownership</label>
        <textarea id="message" name="message" required rows="4" maxlength="1000"
                  placeholder="Describe a hidden detail only the real owner would know — e.g. contents, engraving, serial number, a password or lock-screen detail."></textarea>
        <small class="muted">The Security Office compares this with the item before approving. Do not just repeat what is visible in the post.</small>

        <button type="submit" class="button button-block">Submit Claim</button>
    </form>
</main>

<?php include INCLUDES . '/footer.php'; ?>
