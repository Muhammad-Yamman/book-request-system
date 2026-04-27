<?php
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/db.php';
require_login('superadmin');

function allowed_statuses($currentStatus)
{
    $map = [
        'pending' => ['pending', 'in_progress'],
        'in_progress' => ['in_progress', 'completed'],
        'completed' => ['completed'],
        'cancelled' => ['cancelled'],
    ];

    return $map[$currentStatus] ?? ['pending'];
}

$pageTitle = 'Manage Requests';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (isset($_POST['update_status'])) {
            $currentStmt = $pdo->prepare('SELECT status FROM book_requests WHERE id = ? LIMIT 1');
            $currentStmt->execute([(int) $_POST['request_id']]);
            $currentStatus = $currentStmt->fetchColumn();
            $nextStatus = $_POST['status'] ?? '';

            if (!$currentStatus || !in_array($nextStatus, allowed_statuses($currentStatus), true)) {
                throw new Exception('Invalid status transition requested.');
            }

            $stmt = $pdo->prepare('UPDATE book_requests SET status = ?, seen_notification = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?');
            $stmt->execute([$nextStatus, $nextStatus !== $currentStatus ? 0 : 1, (int) $_POST['request_id']]);
            set_flash('success', 'Request status updated successfully.');
        }

        if (isset($_POST['delete_request'])) {
            $stmt = $pdo->prepare('DELETE FROM book_requests WHERE id = ?');
            $stmt->execute([(int) $_POST['request_id']]);
            set_flash('success', 'Request deleted successfully.');
        }
    } catch (Exception $exception) {
        error_log('Manage requests error: ' . $exception->getMessage());
        set_flash('danger', 'Unable to complete the request action.');
    }

    header('Location: /book-request-system/superadmin/manage_requests.php');
    exit;
}

try {
    $stmt = $pdo->prepare('SELECT br.id, br.category, br.status, br.created_at, u.username, u.email, b.title
        FROM book_requests br
        INNER JOIN users u ON u.id = br.user_id
        INNER JOIN books b ON b.id = br.book_id
        ORDER BY br.created_at DESC');
    $stmt->execute();
    $requests = $stmt->fetchAll();
} catch (Exception $exception) {
    error_log('Manage requests fetch error: ' . $exception->getMessage());
    $requests = [];
    set_flash('danger', 'Unable to load request records.');
}

require_once __DIR__ . '/../includes/header.php';
?>
<section class="page-section">
<div class="section-head">
    <div>
        <h1 class="section-title">Manage Requests</h1>
        <p class="section-copy">Review all user submissions, update workflow status, or remove invalid requests.</p>
    </div>
</div>
<div class="surface-card">
    <div class="table-shell">
        <div class="table-responsive">
            <table class="table modern-table align-middle mb-0">
                <thead><tr><th>User</th><th>Email</th><th>Book</th><th>Category</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody>
                <?php if (!$requests): ?>
                    <tr><td colspan="6" class="text-center py-5">No requests found.</td></tr>
                <?php endif; ?>
                <?php foreach ($requests as $request): ?>
                    <tr>
                        <td><?= e($request['username']) ?></td>
                        <td><?= e($request['email']) ?></td>
                        <td><?= e($request['title']) ?></td>
                        <td><?= e(format_category($request['category'])) ?></td>
                        <td>
                            <form method="post" class="d-flex gap-2 align-items-center">
                                <input type="hidden" name="request_id" value="<?= e($request['id']) ?>">
                                <select class="form-select form-select-sm" name="status">
                                    <?php foreach (allowed_statuses($request['status']) as $statusOption): ?>
                                        <option value="<?= e($statusOption) ?>" <?= $request['status'] === $statusOption ? 'selected' : '' ?>>
                                            <?= e(format_status($statusOption)) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <button class="btn btn-sm btn-primary" name="update_status" type="submit">Update</button>
                            </form>
                        </td>
                        <td>
                            <div class="d-flex gap-2 align-items-center">
                            <span class="status-badge <?= e(status_badge_class($request['status'])) ?>"><?= e(format_status($request['status'])) ?></span>
                            <form method="post" onsubmit="return confirm('Delete this request?');">
                                <input type="hidden" name="request_id" value="<?= e($request['id']) ?>">
                                <button class="btn btn-sm btn-outline-danger rounded-3" name="delete_request" type="submit">Delete</button>
                            </form>
                            </div>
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
