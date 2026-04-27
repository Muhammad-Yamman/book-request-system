<?php
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/db.php';
require_login('superadmin');

$pageTitle = 'Manage Admins';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (isset($_POST['add_admin'])) {
            $username = trim($_POST['username'] ?? '');
            $password = $_POST['password'] ?? '';

            if ($username === '' || $password === '') {
                throw new Exception('Username and password are required.');
            }

            $check = $pdo->prepare('SELECT id FROM admins WHERE username = ? LIMIT 1');
            $check->execute([$username]);
            if ($check->fetch()) {
                throw new Exception('That admin username already exists.');
            }

            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare('INSERT INTO admins (username, password, role) VALUES (?, ?, ?)');
            $stmt->execute([$username, $hash, 'admin']);
            set_flash('success', 'Admin account created successfully.');
        }

        if (isset($_POST['delete_admin'])) {
            $roleStmt = $pdo->prepare('SELECT role FROM admins WHERE id = ? LIMIT 1');
            $roleStmt->execute([(int) $_POST['admin_id']]);
            $account = $roleStmt->fetch();

            if ($account && $account['role'] === 'superadmin') {
                throw new Exception('Superadmin account cannot be deleted.');
            }

            $stmt = $pdo->prepare('DELETE FROM admins WHERE id = ? AND role = ?');
            $stmt->execute([(int) $_POST['admin_id'], 'admin']);
            set_flash('success', 'Admin account deleted successfully.');
        }
    } catch (Exception $exception) {
        error_log('Manage admins error: ' . $exception->getMessage());
        set_flash('danger', $exception->getMessage());
    }

    header('Location: /book-request-system/superadmin/manage_admins.php');
    exit;
}

try {
    $stmt = $pdo->prepare('SELECT id, username, role, created_at FROM admins ORDER BY created_at DESC');
    $stmt->execute();
    $admins = $stmt->fetchAll();
} catch (Exception $exception) {
    error_log('Manage admins fetch error: ' . $exception->getMessage());
    $admins = [];
    set_flash('danger', 'Unable to load admin accounts.');
}

require_once __DIR__ . '/../includes/header.php';
?>
<section class="page-section">
<div class="section-head">
    <div>
        <h1 class="section-title">Manage Admins</h1>
        <p class="section-copy">Create admin accounts and keep protected roles intact.</p>
    </div>
</div>
<div class="row g-4">
    <div class="col-lg-4">
        <div class="surface-card h-100">
            <div class="surface-card-body">
                <h2 class="feature-title mb-3">Add New Admin</h2>
                <form method="post">
                    <div class="mb-3"><label class="form-label">Username</label><input class="form-control" name="username" required></div>
                    <div class="mb-3"><label class="form-label">Password</label><input class="form-control" type="password" name="password" required></div>
                    <button class="btn btn-primary w-100" name="add_admin" type="submit">Add Admin</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="surface-card">
            <div class="table-shell">
                <div class="table-responsive">
                    <table class="table modern-table align-middle mb-0">
                        <thead><tr><th>Username</th><th>Role</th><th>Created At</th><th>Action</th></tr></thead>
                        <tbody>
                        <?php if (!$admins): ?>
                            <tr><td colspan="4" class="text-center py-5">No admin accounts found.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($admins as $admin): ?>
                            <tr>
                                <td><?= e($admin['username']) ?></td>
                                <td><span class="status-badge <?= e($admin['role'] === 'superadmin' ? 'status-completed' : 'status-in-progress') ?>"><?= e(ucfirst($admin['role'])) ?></span></td>
                                <td><?= e($admin['created_at']) ?></td>
                                <td>
                                    <?php if ($admin['role'] === 'superadmin'): ?>
                                        <span class="table-muted">Protected</span>
                                    <?php else: ?>
                                        <form method="post" onsubmit="return confirm('Delete this admin account?');">
                                            <input type="hidden" name="admin_id" value="<?= e($admin['id']) ?>">
                                            <button class="btn btn-sm btn-outline-danger rounded-3" name="delete_admin" type="submit">Delete</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
</section>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
