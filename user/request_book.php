<?php
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/db.php';
require_login('user');

$pageTitle = 'Request a Book';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $category = trim($_POST['category'] ?? '');
    $bookId = (int) ($_POST['book_id'] ?? 0);

    try {
        if ($category === '' || $bookId < 1) {
            throw new Exception('Please choose a category and book title.');
        }

        $bookStmt = $pdo->prepare('SELECT id FROM books WHERE id = ? AND category = ? LIMIT 1');
        $bookStmt->execute([$bookId, $category]);
        if (!$bookStmt->fetch()) {
            throw new Exception('Selected book could not be found.');
        }

        $insert = $pdo->prepare('INSERT INTO book_requests (user_id, book_id, category, status) VALUES (?, ?, ?, ?)');
        $insert->execute([$_SESSION['user_id'], $bookId, $category, 'pending']);
        set_flash('success', 'Book request submitted successfully.');
        header('Location: /book-request-system/user/dashboard.php');
        exit;
    } catch (Exception $exception) {
        error_log('Request book error: ' . $exception->getMessage());
        set_flash('danger', $exception->getMessage());
    }
}

require_once __DIR__ . '/../includes/header.php';
?>
<section class="page-section">
    <div class="row justify-content-center">
        <div class="col-xl-9">
            <div class="surface-card">
                <div class="surface-card-body">
                    <div class="section-head mb-4">
                        <div>
                            <h1 class="section-title">Request a Book</h1>
                            <p class="section-copy">Choose a category, load titles from Google Books, and submit your request.</p>
                        </div>
                    </div>
                <form method="post" id="bookRequestForm">
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label">Username</label><input class="form-control" value="<?= e($_SESSION['username']) ?>" readonly></div>
                        <div class="col-md-6"><label class="form-label">Email</label><input class="form-control" value="<?= e($_SESSION['email']) ?>" readonly></div>
                        <div class="col-md-6">
                            <label class="form-label">Category</label>
                            <select class="form-select" name="category" id="category" required>
                                <option value="">Select category</option>
                                <option value="Web Development">Web Development</option>
                                <option value="Mobile Development">Mobile Development</option>
                                <option value="AI">AI</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Book Title</label>
                            <select class="form-select" name="book_id" id="bookSelect" required>
                                <option value="">Choose a category first</option>
                            </select>
                        </div>
                    </div>
                    <div id="apiMessage" class="mt-3"></div>
                    <button class="btn btn-primary px-4 mt-4" type="submit">Submit Request</button>
                </form>
                </div>
            </div>
        </div>
    </div>
</section>
<script>
const category = document.getElementById('category');
const bookSelect = document.getElementById('bookSelect');
const apiMessage = document.getElementById('apiMessage');

category.addEventListener('change', async () => {
    bookSelect.innerHTML = '<option value="">Loading books...</option>';
    apiMessage.innerHTML = '';

    if (!category.value) {
        bookSelect.innerHTML = '<option value="">Choose a category first</option>';
        return;
    }

    const formData = new FormData();
    formData.append('category', category.value);

    try {
        const response = await fetch('/book-request-system/api/fetch_books.php', {
            method: 'POST',
            body: formData
        });
        const data = await response.json();

        if (!data.success) {
            bookSelect.innerHTML = '<option value="">No books available</option>';
            apiMessage.innerHTML = `<div class="inline-message inline-warning">${data.message}</div>`;
            return;
        }

        bookSelect.innerHTML = '<option value="">Select book title</option>';
        data.books.forEach((book) => {
            const option = document.createElement('option');
            option.value = book.id;
            option.textContent = `${book.title} - ${book.author}`;
            bookSelect.appendChild(option);
        });
        apiMessage.innerHTML = `<div class="inline-message inline-success">${data.message}</div>`;
    } catch (error) {
        bookSelect.innerHTML = '<option value="">No books available</option>';
        apiMessage.innerHTML = '<div class="inline-message inline-warning">Unable to load books right now. Please try again later.</div>';
    }
});
</script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
