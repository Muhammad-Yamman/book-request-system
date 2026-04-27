<?php
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/db.php';

$pageTitle = 'User Login';

if (is_logged_in()) {
    redirect_by_role($_SESSION['role']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    try {
        $stmt = $pdo->prepare('SELECT id, username, email, password FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password'])) {
            throw new Exception('Invalid email or password.');
        }

        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['role'] = 'user';
        header('Location: /book-request-system/user/dashboard.php');
        exit;
    } catch (Exception $exception) {
        error_log('User login error: ' . $exception->getMessage());
        set_flash('danger', 'Unable to login with those credentials.');
    }
}

require_once __DIR__ . '/../includes/header.php';
?>
<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <div class="surface-card">
            <div class="surface-card-body">
                <h2 class="h4 mb-3">User Login</h2>
                <form method="post">
                    <div class="mb-3"><label class="form-label">Email</label><input class="form-control" type="email" name="email" value="<?= e($_POST['email']) ?>" required></div>
                    <div class="mb-3"><label class="form-label">Password</label><input class="form-control" type="password" name="password" required></div>
                    <button class="btn btn-primary w-100" type="submit">Login</button>
                </form>
                <div class="d-flex justify-content-between mt-3 small">
                    <a href="/book-request-system/user/register.php">Create account</a>
                    <a href="/book-request-system/admin/login.php">Admin login</a>
                </div>
            </div>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
