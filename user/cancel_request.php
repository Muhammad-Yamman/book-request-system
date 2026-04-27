<?php
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/db.php';
require_login('user');

$requestId = (int) ($_GET['id'] ?? 0);

try {
    $cancel = $pdo->prepare('UPDATE book_requests SET status = ?, seen_notification = 1, updated_at = CURRENT_TIMESTAMP WHERE id = ? AND user_id = ? AND status = ?');
    $cancel->execute(['cancelled', $requestId, $_SESSION['user_id'], 'pending']);
    set_flash($cancel->rowCount() ? 'success' : 'warning', $cancel->rowCount() ? 'Request cancelled successfully.' : 'Only pending requests can be cancelled.');
} catch (Exception $exception) {
    error_log('Cancel request error: ' . $exception->getMessage());
    set_flash('danger', 'Unable to cancel request right now.');
}

header('Location: /book-request-system/user/dashboard.php');
exit;
