<?php
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/db.php';
require_login('superadmin');

$pageTitle = 'Manage Users';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (isset($_POST['reset_password'])) {
            $newPassword = 'User' . random_int(1000, 9999) . '@Reset';
            $hash = password_hash($newPassword, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare('UPDATE users SET password = ? WHERE id = ?');
            $stmt->execute([$hash, (int) $_POST['user_id']]);
            set_flash('success', 'Password reset successfully. New password: ' . $newPassword);
        }

        if (isset($_POST['delete_user'])) {
            $stmt = $pdo->prepare('DELETE FROM users WHERE id = ?');
            $stmt->execute([(int) $_POST['user_id']]);
            set_flash('success', 'User deleted successfully.');
        }
    } catch (Exception $exception) {
        error_log('Manage users error: ' . $exception->getMessage());
        set_flash('danger', 'Unable to complete the user action.');
    }

    header('Location: /book-request-system/superadmin/manage_users.php');
    exit;
}

try {
    $stmt = $pdo->prepare('SELECT id, username, email, created_at FROM users ORDER BY created_at DESC');
    $stmt->execute();
    $users = $stmt->fetchAll();
} catch (Exception $exception) {
    error_log('Manage users fetch error: ' . $exception->getMessage());
    $users = [];
    set_flash('danger', 'Unable to load users.');
}

require_once __DIR__ . '/../includes/header.php';
?>
<section class="page-section">
<div class="section-head">
    <div>
        <h1 class="section-title">Manage Users</h1>
        <p class="section-copy">Reset passwords securely and remove accounts when necessary.</p>
    </div>
</div>
<div class="surface-card">
    <div class="table-shell">
        <div class="table-responsive">
            <table class="table modern-table align-middle mb-0">
                <thead><tr><th>Username</th><th>Email</th><th>Created At</th><th>Actions</th></tr></thead>
                <tbody>
                <?php if (!$users): ?>
                    <tr><td colspan="4" class="text-center py-5">No users found.</td></tr>
                <?php endif; ?>
                <?php foreach ($users as $user): ?>
                    <tr>
                        <td><?= e($user['username']) ?></td>
                        <td><?= e($user['email']) ?></td>
                        <td><?= e($user['created_at']) ?></td>
                        <td class="d-flex gap-2 flex-wrap">
                            <form method="post">
                                <input type="hidden" name="user_id" value="<?= e($user['id']) ?>">
                                <button class="btn btn-sm btn-primary" name="reset_password" type="submit">Reset Password</button>
                            </form>
                            <form method="post" onsubmit="return confirm('Delete this user account?');">
                                <input type="hidden" name="user_id" value="<?= e($user['id']) ?>">
                                <button class="btn btn-sm btn-outline-danger rounded-3" name="delete_user" type="submit">Delete</button>
                            </form>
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
