<?php
defined('ROOT') or exit;
$page_title = 'Report Item';
include INCLUDES . '/header.php';
?>

<main class="container container-narrow">
    <h1>Report Lost or Found Item</h1>
    <p class="muted">Fill in the details below. The more specific you are, the easier it is to match the item with its owner.</p>

    <form action="<?= url('/report/submit') ?>" method="POST" enctype="multipart/form-data">
        <?= csrf_field() ?>

        <div class="form-row">
            <div class="form-col">
                <label for="type">Type</label>
                <select id="type" name="type" required>
                    <option value="Lost">Lost — I lost this item</option>
                    <option value="Found">Found — I found this item</option>
                </select>
            </div>
            <div class="form-col">
                <label for="category">Category</label>
                <select id="category" name="category" required>
                    <?php foreach (ITEM_CATEGORIES as $cat): ?>
                        <option value="<?= e($cat) ?>"><?= e($cat) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <label for="item_name">Item Name</label>
        <input type="text" id="item_name" name="item_name" required maxlength="100"
               placeholder="e.g. Black wallet, Student ID card">

        <div class="form-row">
            <div class="form-col">
                <label for="location">Location</label>
                <input type="text" id="location" name="location" required maxlength="100"
                       placeholder="e.g. Central Library, 2nd floor">
            </div>
            <div class="form-col">
                <label for="item_date">Date</label>
                <input type="date" id="item_date" name="item_date" required max="<?= date('Y-m-d') ?>">
            </div>
        </div>

        <label for="description">Description</label>
        <textarea id="description" name="description" required rows="4" maxlength="2000"
                  placeholder="Color, brand, distinguishing marks, contents..."></textarea>

        <label for="image">Photo <span class="muted">(optional)</span></label>
        <input type="file" id="image" name="image" accept="image/jpeg,image/png">
        <small class="muted">Lost or found — a clear photo helps. JPG or PNG, up to <?= e(rtrim(rtrim(number_format(UPLOAD_MAX_BYTES / 1048576, 1), '0'), '.')) ?> MB. Large photos are shrunk automatically.</small>

        <button type="submit" class="button button-block">Submit Report</button>
    </form>
</main>

<?php include INCLUDES . '/footer.php'; ?>
