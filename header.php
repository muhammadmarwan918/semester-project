<?php
defined('ROOT') or exit;
/**
 * UniTrace — shared page header: <!DOCTYPE>, <head>, navbar, flash messages.
 * Expects $page_title (string) and $route (string) to be set by the router.
 */
$user    = current_user();
$current = $route ?? '';

$unread = 0;
if ($user) {
    $row    = db_row('SELECT COUNT(*) AS c FROM notifications WHERE user_id = ? AND is_read = 0', 'i', [$user['id']]);
    $unread = (int) ($row['c'] ?? 0);
}

function nav_active(string $path): string
{
    global $current;
    return $current === $path ? 'active' : '';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e(($page_title ?? 'Home') . ' — UniTrace') ?></title>
    <link rel="stylesheet" href="<?= url('assets/style.css') ?>">
</head>
<body>

<?php if (empty($hide_nav)): ?>
<header class="navbar">
    <div class="navbar-inner">
        <a href="<?= url('/home') ?>" class="brand">Uni<span>Trace</span></a>

        <input type="checkbox" id="nav-toggle" class="nav-toggle">
        <label for="nav-toggle" class="nav-toggle-label" aria-label="Toggle menu">☰</label>

        <nav class="nav-links">
            <a href="<?= url('/home') ?>" class="<?= nav_active('/home') ?>">Home</a>
            <a href="<?= url('/report') ?>" class="<?= nav_active('/report') ?>">Report Item</a>
            <a href="<?= url('/items') ?>" class="<?= nav_active('/items') ?>">Search Items</a>

            <?php if ($user): ?>
                <a href="<?= url('/my-items') ?>" class="<?= nav_active('/my-items') ?>">My Reports</a>
                <a href="<?= url('/my-claims') ?>" class="<?= nav_active('/my-claims') ?>">My Claims</a>
                <a href="<?= url('/notifications') ?>" class="<?= nav_active('/notifications') ?>">🔔 Alerts<?php if ($unread > 0): ?> <span class="nav-count"><?= $unread > 99 ? '99+' : $unread ?></span><?php endif; ?></a>

                <?php if ($user['role'] === 'admin'): ?>
                    <a href="<?= url('/admin') ?>" class="<?= nav_active('/admin') ?>">Claims</a>
                    <a href="<?= url('/admin/dashboard') ?>" class="<?= nav_active('/admin/dashboard') ?>">Dashboard</a>
                    <a href="<?= url('/admin/items') ?>" class="<?= nav_active('/admin/items') ?>">Manage Items</a>
                    <a href="<?= url('/admin/reports') ?>" class="<?= nav_active('/admin/reports') ?>">Reports</a>
                    <a href="<?= url('/admin/users') ?>" class="<?= nav_active('/admin/users') ?>">Users</a>
                <?php endif; ?>

                <span class="nav-user"><?= e(explode(' ', $user['name'])[0]) ?></span>
                <form method="POST" action="<?= url('/logout') ?>" class="nav-logout-form">
                    <?= csrf_field() ?>
                    <button type="submit" class="nav-logout">Logout</button>
                </form>

            <?php else: ?>
                <a href="<?= url('/login') ?>" class="<?= nav_active('/login') ?>">Login</a>
                <a href="<?= url('/register') ?>" class="nav-cta <?= nav_active('/register') ?>">Register</a>
            <?php endif; ?>
        </nav>
    </div>
</header>

<?php if ($m = flash('success')): ?>
    <div class="flash flash-success"><?= e($m) ?></div>
<?php endif; ?>
<?php if ($m = flash('error')): ?>
    <div class="flash flash-error"><?= e($m) ?></div>
<?php endif; ?>
<?php endif; ?>
