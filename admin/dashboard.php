<?php
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/db.php';
require_login('admin');

$pageTitle = 'Admin Dashboard';

$stats = ['unique_users' => 0, 'total_requests' => 0, 'in_progress' => 0, 'completed' => 0];

try {
    $uniqueStmt = $pdo->prepare('SELECT COUNT(DISTINCT user_id) FROM book_requests');
    $uniqueStmt->execute();
    $stats['unique_users'] = (int) $uniqueStmt->fetchColumn();

    $totalStmt = $pdo->prepare('SELECT COUNT(*) FROM book_requests');
    $totalStmt->execute();
    $stats['total_requests'] = (int) $totalStmt->fetchColumn();

    $statusStmt = $pdo->prepare('SELECT COUNT(*) FROM book_requests WHERE status = ?');
    $statusStmt->execute(['in_progress']);
    $stats['in_progress'] = (int) $statusStmt->fetchColumn();
    $statusStmt->execute(['completed']);
    $stats['completed'] = (int) $statusStmt->fetchColumn();
} catch (Exception $exception) {
    error_log('Admin dashboard error: ' . $exception->getMessage());
    set_flash('danger', 'Unable to load dashboard statistics right now.');
}

require_once __DIR__ . '/../includes/header.php';
?>
<section class="page-section">
    <div class="section-head">
        <div>
            <h1 class="section-title">Admin Dashboard</h1>
            <p class="section-copy">View request activity across the platform without editing data.</p>
        </div>
    </div>
    <div class="stats-grid">
        <div class="stat-card"><div class="stat-label">Total Unique Users</div><div class="stat-value"><?= e($stats['unique_users']) ?></div></div>
        <div class="stat-card"><div class="stat-label">Total Book Requests</div><div class="stat-value"><?= e($stats['total_requests']) ?></div></div>
        <div class="stat-card"><div class="stat-label">Requests In Progress</div><div class="stat-value"><?= e($stats['in_progress']) ?></div></div>
        <div class="stat-card"><div class="stat-label">Completed Requests</div><div class="stat-value"><?= e($stats['completed']) ?></div></div>
    </div>
</section>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
