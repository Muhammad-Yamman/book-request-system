<?php
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/db.php';
require_login('superadmin');

$pageTitle = 'Super Admin Dashboard';

$summary = ['requests' => 0, 'users' => 0, 'admins' => 0, 'completed' => 0];

try {
    $requestStmt = $pdo->prepare('SELECT COUNT(*) FROM book_requests');
    $requestStmt->execute();
    $summary['requests'] = (int) $requestStmt->fetchColumn();

    $userStmt = $pdo->prepare('SELECT COUNT(*) FROM users');
    $userStmt->execute();
    $summary['users'] = (int) $userStmt->fetchColumn();

    $adminCountStmt = $pdo->prepare('SELECT COUNT(*) FROM admins WHERE role = ?');
    $adminCountStmt->execute(['admin']);
    $summary['admins'] = (int) $adminCountStmt->fetchColumn();

    $completeStmt = $pdo->prepare('SELECT COUNT(*) FROM book_requests WHERE status = ?');
    $completeStmt->execute(['completed']);
    $summary['completed'] = (int) $completeStmt->fetchColumn();
} catch (Exception $exception) {
    error_log('Super admin dashboard error: ' . $exception->getMessage());
    set_flash('danger', 'Unable to load dashboard statistics right now.');
}

require_once __DIR__ . '/../includes/header.php';
?>
<section class="page-section">
    <div class="section-head">
        <div>
            <h1 class="section-title">Super Admin Dashboard</h1>
            <p class="section-copy">Control request workflows, user accounts, and admin access.</p>
        </div>
    </div>
    <div class="stats-grid mb-4">
        <div class="stat-card"><div class="stat-label">Total Requests</div><div class="stat-value"><?= e($summary['requests']) ?></div></div>
        <div class="stat-card"><div class="stat-label">Registered Users</div><div class="stat-value"><?= e($summary['users']) ?></div></div>
        <div class="stat-card"><div class="stat-label">Admin Accounts</div><div class="stat-value"><?= e($summary['admins']) ?></div></div>
        <div class="stat-card"><div class="stat-label">Completed Requests</div><div class="stat-value"><?= e($summary['completed']) ?></div></div>
    </div>
    <div class="feature-grid">
        <div class="feature-card"><h2 class="feature-title">Manage Requests</h2><p class="feature-copy">Update request progress, review all activity, and remove incorrect entries.</p><a class="btn btn-primary px-4" href="/book-request-system/superadmin/manage_requests.php">Open</a></div>
        <div class="feature-card"><h2 class="feature-title">Manage Users</h2><p class="feature-copy">Reset passwords for students and delete accounts when required.</p><a class="btn btn-primary px-4" href="/book-request-system/superadmin/manage_users.php">Open</a></div>
        <div class="feature-card"><h2 class="feature-title">Manage Admins</h2><p class="feature-copy">Create new admins while keeping the superadmin account protected.</p><a class="btn btn-primary px-4" href="/book-request-system/superadmin/manage_admins.php">Open</a></div>
    </div>
</section>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
