<?php
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/db.php';

$pageTitle = 'Super Admin Login';

if (is_logged_in()) {
    redirect_by_role($_SESSION['role']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    try {
        $stmt = $pdo->prepare('SELECT id, username, password, role FROM admins WHERE username = ? AND role = ? LIMIT 1');
        $stmt->execute([$username, 'superadmin']);
        $admin = $stmt->fetch();

        if (!$admin || !password_verify($password, $admin['password'])) {
            throw new Exception('Invalid super admin credentials.');
        }

        session_regenerate_id(true);
        $_SESSION['admin_id'] = (int) $admin['id'];
        $_SESSION['username'] = $admin['username'];
        $_SESSION['role'] = 'superadmin';
        header('Location: /book-request-system/superadmin/dashboard.php');
        exit;
    } catch (Exception $exception) {
        error_log('Super admin login error: ' . $exception->getMessage());
        set_flash('danger', 'Unable to login with those super admin credentials.');
    }
}

require_once __DIR__ . '/../includes/header.php';
?>
<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <div class="surface-card">
            <div class="surface-card-body">
                <h2 class="h4 mb-3">Super Admin Login</h2>
                <form method="post">
                    <div class="mb-3"><label class="form-label">Username</label><input class="form-control" name="username" value="<?= e($_POST['username']) ?>" required></div>
                    <div class="mb-3"><label class="form-label">Password</label><input class="form-control" type="password" name="password" required></div>
                    <button class="btn btn-primary w-100" type="submit">Login</button>
                </form>
                <div class="d-flex justify-content-between mt-3 small">
                    <a href="/book-request-system/user/login.php">User login</a>
                    <a href="/book-request-system/admin/login.php">Admin login</a>
                </div>
            </div>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
