<?php
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/db.php';
require_login('user');

$pageTitle = 'User Dashboard';

try {
    $stmt = $pdo->prepare('SELECT br.id, br.category, br.status, br.created_at, br.updated_at, b.title
        FROM book_requests br
        INNER JOIN books b ON b.id = br.book_id
        WHERE br.user_id = ?
        ORDER BY br.created_at DESC');
    $stmt->execute([$_SESSION['user_id']]);
    $requests = $stmt->fetchAll();

    $notificationStmt = $pdo->prepare('SELECT br.id, br.status, b.title
        FROM book_requests br
        INNER JOIN books b ON b.id = br.book_id
        WHERE br.user_id = ? AND br.seen_notification = 0 AND br.status IN (?, ?, ?)
        ORDER BY br.updated_at DESC');
    $notificationStmt->execute([$_SESSION['user_id'], 'in_progress', 'completed', 'cancelled']);
    $notifications = $notificationStmt->fetchAll();

    if ($notifications) {
        $markSeen = $pdo->prepare('UPDATE book_requests SET seen_notification = 1 WHERE id = ?');
        foreach ($notifications as $notification) {
            $markSeen->execute([$notification['id']]);
        }
    }
} catch (Exception $exception) {
    error_log('User dashboard error: ' . $exception->getMessage());
    $requests = [];
    $notifications = [];
    set_flash('danger', 'Unable to load your requests right now.');
}

require_once __DIR__ . '/../includes/header.php';
?>
<?php if ($notifications): ?>
    <div class="toast-stack">
        <?php foreach ($notifications as $notification): ?>
        <div class="toast-card toast-info" role="status">
            <div class="toast-text">Your request for <?= e($notification['title']) ?> is now <?= e(strtolower(format_status($notification['status']))) ?>.</div>
        </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<section class="page-section">
<div class="section-head">
    <div>
        <h1 class="section-title">My Book Requests</h1>
        <p class="section-copy">Track every request and see where it stands in the approval flow.</p>
    </div>
    <a class="btn btn-primary px-4" href="/book-request-system/user/request_book.php">Request a Book</a>
</div>
<div class="surface-card">
    <div class="table-shell">
        <div class="table-responsive">
            <table class="table modern-table align-middle mb-0">
                <thead><tr><th>Book Title</th><th>Category</th><th>Status</th><th>Action</th></tr></thead>
                <tbody>
                <?php if (!$requests): ?>
                    <tr><td colspan="4" class="text-center py-5">No requests submitted yet.</td></tr>
                <?php endif; ?>
                <?php foreach ($requests as $request): ?>
                    <tr>
                        <td><?= e($request['title']) ?></td>
                        <td><?= e(format_category($request['category'])) ?></td>
                        <td><span class="status-badge <?= e(status_badge_class($request['status'])) ?>"><?= e(format_status($request['status'])) ?></span></td>
                        <td>
                            <?php if ($request['status'] === 'pending'): ?>
                                <a class="btn btn-sm btn-outline-danger rounded-3" href="/book-request-system/user/cancel_request.php?id=<?= e($request['id']) ?>" onclick="return confirm('Cancel this request?');">Cancel</a>
                            <?php else: ?>
                                <span class="table-muted">Locked</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</section>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
