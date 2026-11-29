<?php
defined('ROOT') or exit;
$page_title = 'Home';

// One query for all hero statistics
$stats = mysqli_fetch_assoc(db_query(
    "SELECT COUNT(*) AS total,
            COALESCE(SUM(type = 'Lost'), 0)       AS lost,
            COALESCE(SUM(type = 'Found'), 0)      AS found,
            COALESCE(SUM(status = 'Returned'), 0) AS returned
     FROM items WHERE deleted_at IS NULL"
));

include INCLUDES . '/header.php';
?>

<main class="container container-wide">

    <section class="hero">
        <h1>Lost something?<br>We'll help you find it.</h1>
        <p class="hero-sub">
            UniTrace is the university's lost &amp; found portal. Report lost or found
            items, search the board, and claim your belongings with proof of ownership.
        </p>
        <div class="hero-actions">
            <a class="button" href="<?= url('/report') ?>">Report an Item</a>
            <a class="button button-light" href="<?= url('/items') ?>">Browse Items</a>
        </div>
        <div class="hero-stats">
            <div><strong><?= (int) $stats['total'] ?></strong><span>Items reported</span></div>
            <div><strong><?= (int) $stats['found'] ?></strong><span>Found &amp; posted</span></div>
            <div><strong><?= (int) $stats['lost'] ?></strong><span>Lost reports</span></div>
            <div><strong><?= (int) $stats['returned'] ?></strong><span>Returned home</span></div>
        </div>
    </section>

    <section class="feature-grid">

        <a class="feature-card" href="<?= url('/report') ?>">
            <span class="feature-icon">📝</span>
            <h3>Report a lost item</h3>
            <p>Submit details of something you've lost so the campus community can help find it.</p>
            <span class="feature-link">Report Lost →</span>
        </a>

        <a class="feature-card" href="<?= url('/report') ?>">
            <span class="feature-icon">📦</span>
            <h3>Report a found item</h3>
            <p>Found something on campus? Post it so the owner can come forward and claim it.</p>
            <span class="feature-link">Report Found →</span>
        </a>

        <a class="feature-card" href="<?= url('/items') ?>">
            <span class="feature-icon">🔎</span>
            <h3>Search &amp; filter</h3>
            <p>Look through reported items by keyword, category, type, location, or date.</p>
            <span class="feature-link">Search Items →</span>
        </a>

        <a class="feature-card" href="<?= url($user ? '/items' : '/login') ?>">
            <span class="feature-icon">✋</span>
            <h3>Claim with proof</h3>
            <p>Found your item? Submit a claim describing a hidden detail only the real owner would know.</p>
            <span class="feature-link"><?= $user ? 'Browse &amp; Claim →' : 'Login to Claim →' ?></span>
        </a>

        <a class="feature-card" href="<?= url($user ? '/my-claims' : '/login') ?>">
            <span class="feature-icon">🕒</span>
            <h3>Track your claims</h3>
            <p>Follow every claim you've submitted — pending, approved, or rejected.</p>
            <span class="feature-link"><?= $user ? 'My Claims →' : 'Login to Track →' ?></span>
        </a>

        <?php if ($user && $user['role'] === 'admin'): ?>
        <a class="feature-card" href="<?= url('/admin/dashboard') ?>">
            <span class="feature-icon">🛡️</span>
            <h3>Admin tools</h3>
            <p>Verify claims, mark items as returned, and watch live dashboard statistics.</p>
            <span class="feature-link">Dashboard →</span>
        </a>
        <?php endif; ?>

    </section>

</main>

<?php include INCLUDES . '/footer.php'; ?>
