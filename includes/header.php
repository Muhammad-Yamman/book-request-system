<?php
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

$flash = get_flash();
$roleLabel = ucfirst($_SESSION['role'] ?? 'Guest');
$pageTitle = $pageTitle ?? 'Book Request Management System';
$isAuthenticatedView = is_logged_in();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="/book-request-system/assets/css/style.css" rel="stylesheet">
</head>
<body class="<?= $isAuthenticatedView ? 'app-body' : 'auth-body' ?>">
<?php if ($isAuthenticatedView): ?>
<div class="app-shell">
    <aside class="sidebar-panel">
        <a class="brand-mark" href="/book-request-system/index.php">Book Request System</a>
        <div class="sidebar-role"><?= e($roleLabel) ?> Panel</div>
        <nav class="sidebar-nav">
            <?php foreach (nav_links() as $link): ?>
                <a class="sidebar-link <?= current_path() === $link['href'] ? 'active' : '' ?>" href="<?= e($link['href']) ?>">
                    <?= e($link['label']) ?>
                </a>
            <?php endforeach; ?>
        </nav>
    </aside>
    <div class="content-shell">
        <nav class="topbar">
            <div>
                <div class="topbar-title"><?= e($pageTitle) ?></div>
                <div class="topbar-subtitle">University assignment dashboard</div>
            </div>
            <div class="topbar-actions">
                <span class="user-pill"><?= e($_SESSION['username'] ?? 'Guest') ?></span>
                <a class="btn btn-dark btn-sm px-3" href="/book-request-system/logout.php">Logout</a>
            </div>
        </nav>
        <main class="content-panel">
<?php else: ?>
<main class="auth-panel">
    <div class="auth-panel-inner">
        <div class="auth-brand">Book Request System</div>
        <div class="auth-copy">Secure request workflow for users, admins, and super admins.</div>
<?php endif; ?>
<?php if ($flash): ?>
    <div class="toast-stack">
        <div class="toast-card toast-<?= e($flash['type']) ?>" role="status">
            <div class="toast-text"><?= e($flash['message']) ?></div>
        </div>
    </div>
<?php endif; ?>
