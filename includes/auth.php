<?php
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function set_flash($type, $message)
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash()
{
    if (empty($_SESSION['flash'])) {
        return null;
    }

    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function is_logged_in()
{
    return !empty($_SESSION['role']);
}

function require_login($role = null)
{
    if (!is_logged_in()) {
        redirect_by_role($role ?: 'user');
    }

    if ($role !== null && ($_SESSION['role'] ?? '') !== $role) {
        set_flash('danger', 'You are not authorized to access that page.');
        redirect_by_role($_SESSION['role'] ?? 'user');
    }
}

function redirect_by_role($role)
{
    $map = [
        'user' => '/book-request-system/user/login.php',
        'admin' => '/book-request-system/admin/login.php',
        'superadmin' => '/book-request-system/superadmin/login.php',
    ];

    header('Location: ' . ($map[$role] ?? $map['user']));
    exit;
}

function current_path()
{
    return parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '';
}

function nav_links()
{
    $role = $_SESSION['role'] ?? '';

    if ($role === 'user') {
        return [
            ['label' => 'Dashboard', 'href' => '/book-request-system/user/dashboard.php'],
            ['label' => 'Request Book', 'href' => '/book-request-system/user/request_book.php'],
        ];
    }

    if ($role === 'admin') {
        return [['label' => 'Dashboard', 'href' => '/book-request-system/admin/dashboard.php']];
    }

    if ($role === 'superadmin') {
        return [
            ['label' => 'Dashboard', 'href' => '/book-request-system/superadmin/dashboard.php'],
            ['label' => 'Manage Requests', 'href' => '/book-request-system/superadmin/manage_requests.php'],
            ['label' => 'Manage Users', 'href' => '/book-request-system/superadmin/manage_users.php'],
            ['label' => 'Manage Admins', 'href' => '/book-request-system/superadmin/manage_admins.php'],
        ];
    }

    return [];
}

function format_status($status)
{
    return ucwords(str_replace('_', ' ', (string) $status));
}

function status_badge_class($status)
{
    $map = [
        'pending' => 'status-pending',
        'in_progress' => 'status-in-progress',
        'completed' => 'status-completed',
        'cancelled' => 'status-cancelled',
    ];

    return $map[$status] ?? 'status-pending';
}

function format_category($category)
{
    return $category === 'App Development' ? 'Web Development' : (string) $category;
}
