<?php
defined('ROOT') or exit;
$page_title = 'Users';

$total = (int) db_row('SELECT COUNT(*) AS c FROM users')['c'];
$pg    = paginate($total, ROWS_PER_PAGE);

// Unverified accounts first, so the Security Office sees what needs checking
$result = db_query(
    'SELECT id, name, email, cms_id, role, is_verified, created_at
     FROM users ORDER BY is_verified ASC, id DESC LIMIT ? OFFSET ?',
    'ii',
    [$pg['per_page'], $pg['offset']]
);

include INCLUDES . '/header.php';
?>

<main class="container container-wide">
    <h1>Users</h1>
    <p class="muted">Verify registrations. Admin accounts are created by a system administrator in the database (see README).</p>

    <div class="table-wrap">
        <table>
            <thead><tr><th>Name</th><th>Email</th><th>CMS ID</th><th>Role</th><th>Registered</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
            <?php while ($row = mysqli_fetch_assoc($result)): ?>
                <tr>
                    <td><?= e($row['name']) ?></td>
                    <td><?= e($row['email']) ?></td>
                    <td><?= $row['cms_id'] !== null ? e($row['cms_id']) : '&mdash;' ?></td>
                    <td><?= $row['role'] === 'admin' ? 'Admin' : 'Student / Faculty' ?></td>
                    <td><?= e($row['created_at']) ?></td>
                    <td>
                        <?php if ((int) $row['is_verified'] === 1): ?>
                            <span class="badge badge-returned">Verified</span>
                        <?php else: ?>
                            <span class="badge badge-pending">Not verified</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ((int) $row['is_verified'] !== 1): ?>
                            <form method="POST" action="<?= url('/admin/verify-user') ?>" class="inline-form">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                <button type="submit" class="button button-small">Verify</button>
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
