<?php
defined('ROOT') or exit;
$page_title = 'Search Items';

// --- Filters (all optional, all safely bound as parameters) ---
$search    = get_str('search');
$category  = get_str('category');
$location  = get_str('location');
$type      = get_str('type');
$date_from = get_str('date_from');
$date_to   = get_str('date_to');

// Ignore values that are not real: unknown categories/types, malformed dates
if (!in_array($category, ITEM_CATEGORIES, true)) { $category = ''; }
if (!in_array($type, ['Lost', 'Found'], true))   { $type = ''; }
if ($date_from !== '' && !is_valid_date($date_from)) { $date_from = ''; }
if ($date_to !== ''   && !is_valid_date($date_to))   { $date_to = ''; }

$where  = ' WHERE deleted_at IS NULL';
$types  = '';
$params = [];

if ($search !== '') {
    $where .= ' AND (item_name LIKE ? OR description LIKE ? OR location LIKE ? OR item_code LIKE ?)';
    $like   = '%' . like_escape($search) . '%';
    $types .= 'ssss';
    array_push($params, $like, $like, $like, $like);
}
if ($category !== '') {
    $where .= ' AND category = ?';
    $types .= 's';
    $params[] = $category;
}
if ($location !== '') {
    $where .= ' AND location LIKE ?';
    $types .= 's';
    $params[] = '%' . like_escape($location) . '%';
}
if ($date_from !== '') {
    $where .= ' AND item_date >= ?';
    $types .= 's';
    $params[] = $date_from;
}
if ($date_to !== '') {
    $where .= ' AND item_date <= ?';
    $types .= 's';
    $params[] = $date_to;
}
if ($type !== '') {
    $where .= ' AND type = ?';
    $types .= 's';
    $params[] = $type;
}

// NFR-09: one page of results at a time
$total = (int) db_row('SELECT COUNT(*) AS c FROM items' . $where, $types, $params)['c'];
$pg    = paginate($total, ITEMS_PER_PAGE);

$result = db_query(
    'SELECT * FROM items' . $where . ' ORDER BY id DESC LIMIT ? OFFSET ?',
    $types . 'ii',
    array_merge($params, [$pg['per_page'], $pg['offset']])
);

// --- Items the CURRENT user has already claimed (for the "your claim" marker) ---
$my_claims = [];
$me        = (int) ($_SESSION['user_id'] ?? 0);
if ($me > 0) {
    // ORDER BY id: if a user claimed the same item twice, the newest claim wins
    $cr = db_query('SELECT item_id, status FROM claims WHERE user_id = ? ORDER BY id', 'i', [$me]);
    while ($c = mysqli_fetch_assoc($cr)) {
        $my_claims[(int) $c['item_id']] = $c['status'];
    }
}

include INCLUDES . '/header.php';
?>

<main class="container container-wide">
    <h1>Search Lost &amp; Found Items</h1>

    <form method="GET" action="<?= url('/items') ?>" class="filter-bar">
        <div class="filter-field filter-grow">
            <label for="search">Search</label>
            <input type="text" id="search" name="search"
                   placeholder="Name, description, location or ID (e.g. ELEC-042)"
                   value="<?= e($search) ?>">
        </div>
        <div class="filter-field">
            <label for="type">Type</label>
            <select id="type" name="type">
                <option value="">All</option>
                <option value="Lost" <?= $type === 'Lost' ? 'selected' : '' ?>>Lost</option>
                <option value="Found" <?= $type === 'Found' ? 'selected' : '' ?>>Found</option>
            </select>
        </div>
        <div class="filter-field">
            <label for="category">Category</label>
            <select id="category" name="category">
                <option value="">All</option>
                <?php foreach (ITEM_CATEGORIES as $cat): ?>
                    <option value="<?= e($cat) ?>" <?= $category === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="filter-field">
            <label for="location">Location</label>
            <input type="text" id="location" name="location" placeholder="e.g. Library"
                   value="<?= e($location) ?>">
        </div>
        <div class="filter-field">
            <label for="date_from">From date</label>
            <input type="date" id="date_from" name="date_from" value="<?= e($date_from) ?>">
        </div>
        <div class="filter-field">
            <label for="date_to">To date</label>
            <input type="date" id="date_to" name="date_to" value="<?= e($date_to) ?>">
        </div>
        <div class="filter-actions">
            <button type="submit" class="button">Search</button>
            <a class="button button-ghost" href="<?= url('/items') ?>">Clear</a>
        </div>
    </form>

    <p class="muted">
        <?= $total ?> item(s) found
        <?php if ($pg['pages'] > 1): ?>&middot; page <?= $pg['page'] ?> of <?= $pg['pages'] ?><?php endif; ?>
        &middot; <span class="badge badge-star">🌟</span> = claimed item
    </p>

    <?php if ($total === 0): ?>
        <div class="empty-state">
            <p>😕 No items match your search.</p>
            <a class="button button-secondary" href="<?= url('/items') ?>">Clear filters</a>
        </div>
    <?php endif; ?>

    <div class="items-grid">
        <?php while ($row = mysqli_fetch_assoc($result)): ?>
            <?php
                $status  = $row['status'];
                $claimed = in_array($status, ['Claimed', 'Returned'], true);
                $mine    = $my_claims[(int) $row['id']] ?? null;
                $own     = $row['user_id'] !== null && (int) $row['user_id'] === $me;
                $can_claim = $status === 'Open' && $row['type'] === 'Found' && !$own && $mine !== 'Pending';
            ?>
            <article class="item-card <?= $claimed ? 'item-card-claimed' : '' ?>">
                <div class="item-card-top">
                    <span class="badge badge-type-<?= strtolower(e($row['type'])) ?>"><?= e($row['type']) ?></span>
                    <span class="item-code"><?= e(item_label($row)) ?></span>
                    <span class="badge badge-<?= strtolower(e($status)) ?>">
                        <?= $claimed ? '🌟 ' : '' ?><?= e($status) ?>
                    </span>
                </div>

                <?php if ($mine !== null): ?>
                    <div class="my-claim-flag">🌟 You claimed this item — <?= e($mine) ?></div>
                <?php endif; ?>

                <?php if ($img = item_image_url($row['image'])): ?>
                    <a href="<?= e($img) ?>" target="_blank" rel="noopener"><img class="item-img" src="<?= e($img) ?>" alt="Photo of <?= e($row['item_name']) ?>" loading="lazy"></a>
                <?php endif; ?>
                <h3><?= e($row['item_name']) ?></h3>
                <ul class="item-meta">
                    <li>📁 <?= e($row['category']) ?></li>
                    <li>📍 <?= e($row['location']) ?></li>
                    <li>📅 <?= e($row['item_date']) ?></li>
                </ul>
                <p class="item-desc"><?= e($row['description']) ?></p>

                <?php if ($can_claim): ?>
                    <a class="button button-block" href="<?= url('/claim?item_id=' . (int) $row['id']) ?>">Claim Item</a>
                <?php elseif ($mine !== null): ?>
                    <a class="button button-secondary button-block" href="<?= url('/my-claims') ?>">Track My Claim</a>
                <?php elseif ($own && $status === 'Open'): ?>
                    <p class="muted">You reported this item. <a href="<?= url('/my-items') ?>">Edit or delete</a></p>
                <?php elseif ($status === 'Open' && $row['type'] === 'Lost'): ?>
                    <p class="muted">Someone is looking for this. Found it? <a href="<?= url('/report') ?>">Report it as Found</a>.</p>
                <?php endif; ?>
            </article>
        <?php endwhile; ?>
    </div>

    <?= pager_html($pg) ?>
</main>

<?php include INCLUDES . '/footer.php'; ?>
