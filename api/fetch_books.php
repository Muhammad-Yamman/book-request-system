<?php
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/db.php';
require_login('user');

header('Content-Type: application/json');

$category = trim($_POST['category'] ?? '');
$queries = [
    'Web Development' => 'https://www.googleapis.com/books/v1/volumes?q=web+development',
    'Mobile Development' => 'https://www.googleapis.com/books/v1/volumes?q=mobile+development',
    'AI' => 'https://www.googleapis.com/books/v1/volumes?q=artificial+intelligence',
];

try {
    if (!isset($queries[$category])) {
        throw new Exception('Please choose a valid category.');
    }

    $rateStmt = $pdo->prepare('SELECT COUNT(*) FROM api_logs WHERE user_id = ? AND request_date >= (NOW() - INTERVAL 1 DAY)');
    $rateStmt->execute([$_SESSION['user_id']]);
    if ((int) $rateStmt->fetchColumn() >= 5) {
        echo json_encode(['success' => false, 'message' => 'API request limit exceeded. Try again after 24 hours.']);
        exit;
    }

    $logStmt = $pdo->prepare('INSERT INTO api_logs (user_id) VALUES (?)');
    $logStmt->execute([$_SESSION['user_id']]);

    $context = stream_context_create(['http' => ['timeout' => 10]]);
    $response = @file_get_contents($queries[$category], false, $context);
    if ($response === false) {
        echo json_encode(['success' => false, 'message' => 'Book service is temporarily unavailable. Please try again later.']);
        exit;
    }

    $payload = json_decode($response, true);
    $items = $payload['items'] ?? [];
    if (!$items) {
        echo json_encode(['success' => false, 'message' => 'No books were found for that category right now.']);
        exit;
    }

    $insertStmt = $pdo->prepare('INSERT INTO books (category, title, author) VALUES (?, ?, ?)');
    $bookStmt = $pdo->prepare('SELECT id, title, author FROM books WHERE category = ? AND title = ? AND author = ? LIMIT 1');
    $unique = [];

    foreach ($items as $item) {
        $title = trim($item['volumeInfo']['title'] ?? '');
        $author = trim(($item['volumeInfo']['authors'][0] ?? 'Unknown Author'));
        if ($title === '') {
            continue;
        }

        $bookStmt->execute([$category, $title, $author]);
        $existing = $bookStmt->fetch();
        if (!$existing) {
            $insertStmt->execute([$category, $title, $author]);
            $bookId = (int) $pdo->lastInsertId();
            $unique[$bookId] = ['id' => $bookId, 'title' => $title, 'author' => $author];
            continue;
        }

        $unique[(int) $existing['id']] = ['id' => (int) $existing['id'], 'title' => $existing['title'], 'author' => $existing['author']];
    }

    echo json_encode([
        'success' => true,
        'message' => 'Books loaded successfully.',
        'books' => array_values($unique),
    ]);
} catch (Exception $exception) {
    error_log('Fetch books error: ' . $exception->getMessage());
    echo json_encode(['success' => false, 'message' => 'Unable to fetch books right now. Please try again later.']);
}
