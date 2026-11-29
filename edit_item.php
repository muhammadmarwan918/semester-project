<?php
defined('ROOT') or exit;
$page_title = 'Edit Report';

$id   = (int) ($_GET['id'] ?? 0);
$item = db_row('SELECT * FROM items WHERE id = ? AND user_id = ? AND deleted_at IS NULL', 'ii', [$id, (int) $_SESSION['user_id']]);

if (!$item) {
    flash('error', 'Report not found.');
    redirect('/my-items');
}
if ($item['status'] !== 'Open') {
    flash('error', 'Only reports with status Open can be edited.');
    redirect('/my-items');
}

include INCLUDES . '/header.php';
?>

<main class="container container-narrow">
    <h1>Edit Report <span class="item-code"><?= e(item_label($item)) ?></span></h1>

    <form action="<?= url('/edit-item/submit') ?>" method="POST" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">

        <div class="form-row">
            <div class="form-col">
                <label>Type</label>
                <input type="text" value="<?= e($item['type']) ?>" disabled>
            </div>
            <div class="form-col">
                <label for="category">Category</label>
                <select id="category" name="category" required>
                    <?php foreach (ITEM_CATEGORIES as $cat): ?>
                        <option value="<?= e($cat) ?>" <?= $item['category'] === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <small class="muted">Changing the category also changes the prefix of the item ID.</small>

        <label for="item_name">Item Name</label>
        <input type="text" id="item_name" name="item_name" required maxlength="100" value="<?= e($item['item_name']) ?>">

        <div class="form-row">
            <div class="form-col">
                <label for="location">Location</label>
                <input type="text" id="location" name="location" required maxlength="100" value="<?= e($item['location']) ?>">
            </div>
            <div class="form-col">
                <label for="item_date">Date</label>
                <input type="date" id="item_date" name="item_date" required max="<?= date('Y-m-d') ?>" value="<?= e($item['item_date']) ?>">
            </div>
        </div>

        <label for="description">Description</label>
        <textarea id="description" name="description" required rows="4" maxlength="2000"><?= e($item['description']) ?></textarea>

        <label for="image">Photo <span class="muted">(optional)</span></label>
        <?php if ($img = item_image_url($item['image'])): ?>
            <img class="item-img item-img-small" src="<?= e($img) ?>" alt="Current photo">
            <label class="check-row"><input type="checkbox" name="remove_image" value="1"> Remove this photo</label>
        <?php endif; ?>
        <input type="file" id="image" name="image" accept="image/jpeg,image/png">
        <small class="muted">Choose a new JPG or PNG to replace the current photo (up to <?= e(rtrim(rtrim(number_format(UPLOAD_MAX_BYTES / 1048576, 1), '0'), '.')) ?> MB).</small>

        <button type="submit" class="button button-block">Save Changes</button>
        <a class="button button-ghost button-block" href="<?= url('/my-items') ?>">Cancel</a>
    </form>
</main>

<?php include INCLUDES . '/footer.php'; ?>
