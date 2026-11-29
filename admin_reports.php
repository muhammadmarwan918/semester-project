<?php
defined('ROOT') or exit;
$page_title = 'Summary Reports';

// FR-11 / US-08: trends and campus hot spots. Deleted items are left out.
$periods = ['30' => 'Last 30 days', '90' => 'Last 90 days', '365' => 'Last 12 months', '0' => 'All time'];
$days    = get_str('days');
if (!isset($periods[$days])) {
    $days = '0';
}

$where  = 'deleted_at IS NULL';
$types  = '';
$params = [];
if ($days !== '0') {
    $where   .= ' AND item_date >= ?';
    $types   .= 's';
    $params[] = date('Y-m-d', strtotime("-{$days} days"));
}

$totals = db_row(
    "SELECT COUNT(*) AS total,
            COALESCE(SUM(type = 'Lost'), 0)  AS lost,
            COALESCE(SUM(type = 'Found'), 0) AS found,
            COALESCE(SUM(status = 'Open'), 0)     AS s_open,
            COALESCE(SUM(status = 'Claimed'), 0)  AS s_claimed,
            COALESCE(SUM(status = 'Returned'), 0) AS s_returned,
            COALESCE(SUM(type = 'Found' AND status = 'Returned'), 0) AS found_returned
     FROM items WHERE $where",
    $types, $params
);

$categories = [];
$res = db_query("SELECT category, COUNT(*) AS total, SUM(type = 'Lost') AS lost, SUM(type = 'Found') AS found
                 FROM items WHERE $where GROUP BY category ORDER BY total DESC, category", $types, $params);
while ($r = mysqli_fetch_assoc($res)) { $categories[] = $r; }

$locations = [];
$res = db_query("SELECT MIN(TRIM(location)) AS location, COUNT(*) AS total, SUM(type = 'Lost') AS lost, SUM(type = 'Found') AS found
                 FROM items WHERE $where GROUP BY LOWER(TRIM(location)) ORDER BY total DESC, location LIMIT 10", $types, $params);
while ($r = mysqli_fetch_assoc($res)) { $locations[] = $r; }

// Monthly trend: always the last 6 months
$months = [];
for ($i = 5; $i >= 0; $i--) {
    $months[date('Y-m', strtotime("first day of -$i month"))] = ['lost' => 0, 'found' => 0];
}
$res = db_query(
    "SELECT DATE_FORMAT(item_date, '%Y-%m') AS ym, SUM(type = 'Lost') AS lost, SUM(type = 'Found') AS found
     FROM items WHERE deleted_at IS NULL AND item_date >= ? GROUP BY ym",
    's', [date('Y-m-01', strtotime('first day of -5 month'))]
);
while ($r = mysqli_fetch_assoc($res)) {
    if (isset($months[$r['ym']])) {
        $months[$r['ym']] = ['lost' => (int) $r['lost'], 'found' => (int) $r['found']];
    }
}

$claim_stats = db_row(
    "SELECT COUNT(*) AS total,
            COALESCE(SUM(status = 'Pending'), 0)  AS pending,
            COALESCE(SUM(status = 'Approved'), 0) AS approved,
            COALESCE(SUM(status = 'Rejected'), 0) AS rejected
     FROM claims"
);

$return_rate = (int) $totals['found'] > 0 ? round(100 * (int) $totals['found_returned'] / (int) $totals['found']) : 0;

/** One horizontal bar row */
function bar_row(string $label, int $value, int $max, string $extra = ''): string
{
    $pct = $max > 0 ? max(2, (int) round(100 * $value / $max)) : 0;
    return '<div class="bar-row"><div class="bar-label">' . e($label) . '</div>'
         . '<div class="bar-track"><div class="bar-fill" style="width:' . $pct . '%"></div></div>'
         . '<div class="bar-value">' . $value . ($extra !== '' ? ' <span class="muted">' . e($extra) . '</span>' : '') . '</div></div>';
}

include INCLUDES . '/header.php';
?>

<main class="container container-wide">
    <h1>Summary Reports</h1>

    <form method="GET" action="<?= url('/admin/reports') ?>" class="filter-bar">
        <div class="filter-field">
            <label for="days">Period (by item date)</label>
            <select id="days" name="days" onchange="this.form.submit()">
                <?php foreach ($periods as $k => $label): ?>
                    <option value="<?= $k ?>" <?= $days === (string) $k ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="filter-actions"><noscript><button type="submit" class="button">Show</button></noscript></div>
    </form>

    <div class="stats-grid">
        <div class="stat-card"><div class="stat-label">Items reported</div><div class="stat-value"><?= (int) $totals['total'] ?></div></div>
        <div class="stat-card"><div class="stat-label">Lost reports</div><div class="stat-value"><?= (int) $totals['lost'] ?></div></div>
        <div class="stat-card"><div class="stat-label">Found reports</div><div class="stat-value"><?= (int) $totals['found'] ?></div></div>
        <div class="stat-card"><div class="stat-label">Found items returned</div><div class="stat-value"><?= $return_rate ?>%</div></div>
    </div>

    <?php if ((int) $totals['total'] === 0): ?>
        <div class="empty-state"><p>No items in this period.</p></div>
    <?php else: ?>

    <section class="report-block">
        <h2>Most common lost categories</h2>
        <?php $max = max(array_map(fn($c) => (int) $c['total'], $categories)); ?>
        <?php foreach ($categories as $c): ?>
            <?= bar_row($c['category'], (int) $c['total'], $max, 'lost ' . (int) $c['lost'] . ' · found ' . (int) $c['found']) ?>
        <?php endforeach; ?>
    </section>

    <section class="report-block">
        <h2>Campus hot spots (top locations)</h2>
        <?php $max = max(array_map(fn($c) => (int) $c['total'], $locations)); ?>
        <?php foreach ($locations as $l): ?>
            <?= bar_row($l['location'], (int) $l['total'], $max, 'lost ' . (int) $l['lost'] . ' · found ' . (int) $l['found']) ?>
        <?php endforeach; ?>
    </section>

    <section class="report-block">
        <h2>Item status</h2>
        <?php $max = max((int) $totals['s_open'], (int) $totals['s_claimed'], (int) $totals['s_returned']); ?>
        <?= bar_row('Open', (int) $totals['s_open'], $max) ?>
        <?= bar_row('Claimed', (int) $totals['s_claimed'], $max) ?>
        <?= bar_row('Returned', (int) $totals['s_returned'], $max) ?>
    </section>

    <?php endif; ?>

    <section class="report-block">
        <h2>Trend: last 6 months</h2>
        <?php $max = max(1, ...array_map(fn($m) => $m['lost'] + $m['found'], $months)); ?>
        <?php foreach ($months as $ym => $m): ?>
            <?= bar_row(date('M Y', strtotime($ym . '-01')), $m['lost'] + $m['found'], $max, 'lost ' . $m['lost'] . ' · found ' . $m['found']) ?>
        <?php endforeach; ?>
    </section>

    <section class="report-block">
        <h2>Claims (all time)</h2>
        <p>
            Total <b><?= (int) $claim_stats['total'] ?></b> &middot;
            Pending <b><?= (int) $claim_stats['pending'] ?></b> &middot;
            Approved <b><?= (int) $claim_stats['approved'] ?></b> &middot;
            Rejected <b><?= (int) $claim_stats['rejected'] ?></b>
        </p>
    </section>
</main>

<?php include INCLUDES . '/footer.php'; ?>
