<?php
defined('ROOT') or exit;
$page_title = 'Login';
$hide_nav   = true;   // standalone auth page, no navbar
include INCLUDES . '/header.php';
?>

<div class="auth-wrap">
    <div class="auth-card">
        <a href="<?= url('/home') ?>" class="brand brand-center">Uni<span>Trace</span></a>
        <h1>Welcome back</h1>
        <p class="muted">Log in to report items and track your claims.</p>

        <?php if ($m = flash('error')): ?><div class="flash flash-error"><?= e($m) ?></div><?php endif; ?>
        <?php if ($m = flash('success')): ?><div class="flash flash-success"><?= e($m) ?></div><?php endif; ?>

        <form action="<?= url('/login/submit') ?>" method="POST">
            <?= csrf_field() ?>
            <label for="identity">University email or CMS ID</label>
            <input type="text" id="identity" name="identity" required autofocus autocomplete="username">

            <label for="password">Password</label>
            <input type="password" id="password" name="password" required autocomplete="current-password">

            <button type="submit" class="button button-block">Login</button>
        </form>

        <p class="muted auth-switch">Don't have an account? <a href="<?= url('/register') ?>">Register</a></p>
    </div>
</div>

<?php include INCLUDES . '/footer.php'; ?>
