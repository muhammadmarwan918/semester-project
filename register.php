<?php
defined('ROOT') or exit;
$page_title = 'Register';
$hide_nav   = true;
include INCLUDES . '/header.php';
?>

<div class="auth-wrap">
    <div class="auth-card">
        <a href="<?= url('/home') ?>" class="brand brand-center">Uni<span>Trace</span></a>
        <h1>Create account</h1>
        <p class="muted">Only university members can register. Use your university email or just your CMS ID.</p>

        <?php if ($m = flash('error')): ?><div class="flash flash-error"><?= e($m) ?></div><?php endif; ?>

        <form action="<?= url('/register/submit') ?>" method="POST">
            <?= csrf_field() ?>
            <label for="name">Full Name</label>
            <input type="text" id="name" name="name" required maxlength="100" autofocus>

            <label for="identity">University email or CMS ID</label>
            <input type="text" id="identity" name="identity" required maxlength="100" autocomplete="username"
                   placeholder="72196  or  name@<?= e(ALLOWED_EMAIL_DOMAINS[0]) ?>">
            <small class="muted">A CMS ID such as 72196 is turned into 72196@<?= e(CMS_EMAIL_DOMAIN) ?>.</small>

            <label for="password">Password</label>
            <input type="password" id="password" name="password" required minlength="8" maxlength="72" autocomplete="new-password">
            <small class="muted">8 to 72 characters.</small>

            <button type="submit" class="button button-block">Register</button>
        </form>

        <p class="muted auth-switch">Already have an account? <a href="<?= url('/login') ?>">Login</a></p>
    </div>
</div>

<?php include INCLUDES . '/footer.php'; ?>
