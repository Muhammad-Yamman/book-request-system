<?php
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/db.php';

$pageTitle = 'User Registration';

if (is_logged_in()) {
    redirect_by_role($_SESSION['role']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    try {
        if ($username === '' || $email === '' || $password === '') {
            throw new Exception('All fields are required.');
        }

        $check = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $check->execute([$email]);
        if ($check->fetch()) {
            throw new Exception('That email address is already registered.');
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $insert = $pdo->prepare('INSERT INTO users (username, email, password) VALUES (?, ?, ?)');
        $insert->execute([$username, $email, $hash]);
        set_flash('success', 'Registration successful. Please log in.');
        header('Location: /book-request-system/user/login.php');
        exit;
    } catch (Exception $exception) {
        error_log('Registration error: ' . $exception->getMessage());
        set_flash('danger', $exception->getMessage());
    }
}

require_once __DIR__ . '/../includes/header.php';
?>
<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <div class="surface-card">
            <div class="surface-card-body">
                <h2 class="h4 mb-3">User Registration</h2>
                <form method="post">
                    <div class="mb-3"><label class="form-label">Username</label><input class="form-control" name="username" value="<?= e($_POST['username']) ?>" required></div>
                    <div class="mb-3"><label class="form-label">Email</label><input class="form-control" type="email" name="email" value="<?= e($_POST['email']) ?>" required></div>
                    <div class="mb-3"><label class="form-label">Password</label><input class="form-control" type="password" name="password" required></div>
                    <button class="btn btn-primary w-100" type="submit">Register</button>
                </form>
                <p class="mt-3 mb-0 text-center"><a href="/book-request-system/user/login.php">Already have an account? Login</a></p>
            </div>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
