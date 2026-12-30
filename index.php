<?php

declare(strict_types=1);

require_once __DIR__ . '/config/app.php';
loadEnv(__DIR__ . '/.env');

require_once __DIR__ . '/src/Book.php';
require_once __DIR__ . '/src/Member.php';
require_once __DIR__ . '/src/PremiumMember.php';
require_once __DIR__ . '/src/Library.php';

session_start();

$appName = getEnvValue('APP_NAME', 'Library Management System');
$appEnv = getEnvValue('APP_ENV', 'production');

function createSampleLibrary(string $name): Library
{
    $library = new Library($name);

    $library->addBook(new Book(1, 'Clean Code', 'Robert C. Martin', '978-0132350884'));
    $library->addBook(new Book(2, 'PHP Objects, Patterns, and Practice', 'Matt Zandstra', '978-1484267905'));
    $library->addBook(new Book(3, 'The Pragmatic Programmer', 'Andrew Hunt', '978-0135957059'));
    $library->addBook(new Book(4, 'Design Patterns', 'Erich Gamma', '978-0201633610'));

    $library->registerMember(new Member(1, 'Ali Khan', 'ali@example.com', 'MEM-1001'));
    $library->registerMember(new PremiumMember(2, 'Sara Ahmed', 'sara@example.com', 'PREM-2001'));

    // Issue one sample book initially so issued books section has data on first load
    $library->issueBook(4, 2);
    
    return $library;
}

function escapeHtml(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

if (
    !isset($_SESSION['library'])
    || !($_SESSION['library'] instanceof Library)
    || (empty($_SESSION['library']->displayAllBooks()) && empty($_SESSION['library']->getAllMembers()))
) {
    $_SESSION['library'] = createSampleLibrary($appName);
}

$library = $_SESSION['library'];

$flashMessage = '';
$flashType = 'success';

if (isset($_SESSION['flash']) && is_array($_SESSION['flash'])) {
    $flashMessage = (string) ($_SESSION['flash']['message'] ?? '');
    $flashType = (string) ($_SESSION['flash']['type'] ?? 'success');
    unset($_SESSION['flash']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $message = '';
    $type = 'success';

    try {
        if ($action === 'add-book') {
            $book = new Book(
                $library->getNextBookId(),
                (string) ($_POST['title'] ?? ''),
                (string) ($_POST['author'] ?? ''),
                (string) ($_POST['isbn'] ?? '')
            );
            $message = $library->addBook($book);
        } elseif ($action === 'register-member') {
            $memberType = $_POST['member_type'] ?? 'standard';
            $nextId = $library->getNextMemberId();
            $name = (string) ($_POST['name'] ?? '');
            $email = (string) ($_POST['email'] ?? '');
            $membershipNumber = (string) ($_POST['membership_number'] ?? '');

            $member = $memberType === 'premium'
                ? new PremiumMember($nextId, $name, $email, $membershipNumber)
                : new Member($nextId, $name, $email, $membershipNumber);

            $message = $library->registerMember($member);
        } elseif ($action === 'issue-book') {
            $bookId = (int) ($_POST['book_id'] ?? 0);
            $memberId = (int) ($_POST['member_id'] ?? 0);
            $message = $library->issueBook($bookId, $memberId);
        } elseif ($action === 'return-book') {
            $bookId = (int) ($_POST['book_id'] ?? 0);
            $message = $library->returnBook($bookId);
        } elseif ($action === 'reset-demo') {
            $library = createSampleLibrary($appName);
            $_SESSION['library'] = $library;
            $message = 'Demo data reset.';
        }
    } catch (Throwable $e) {
        $message = $e->getMessage();
        $type = 'error';
    }

    // Redirect after POST so refreshing the page does not resubmit the form
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
    header('Location: index.php');
    exit;
}

$searchQuery = trim((string) ($_GET['q'] ?? ''));
$allBooks = $searchQuery !== '' ? $library->searchBook($searchQuery) : $library->displayAllBooks();
$availableBooks = $library->getAvailableBooks();
$issuedBooks = $library->getIssuedBooks();
$members = $library->getAllMembers();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo escapeHtml($appName); ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <main class="page-container">
        <header class="page-header">
            <div>
                <h1 class="page-title"><?php echo escapeHtml($appName); ?></h1>
                <p class="page-subtitle">Environment: <?php echo escapeHtml($appEnv); ?></p>
            </div>
            <form method="post">
                <input type="hidden" name="action" value="reset-demo">
                <button type="submit" class="btn-secondary">Reset Demo Data</button>
            </form>
        </header>

        <?php if ($flashMessage !== ''): ?>
            <div id="status-alert" class="alert-box <?php echo $flashType === 'error' ? 'alert-error' : 'alert-success'; ?>">
                <?php echo escapeHtml($flashMessage); ?>
            </div>
        <?php endif; ?>

        <section class="summary-row" aria-label="Library summary">
            <div class="summary-card">
                <div class="summary-label">Total Books</div>
                <div class="summary-value"><?php echo count($library->displayAllBooks()); ?></div>
            </div>
            <div class="summary-card">
                <div class="summary-label">Available Books</div>
                <div class="summary-value"><?php echo count($availableBooks); ?></div>
            </div>
            <div class="summary-card">
                <div class="summary-label">Issued Books</div>
                <div class="summary-value"><?php echo count($issuedBooks); ?></div>
            </div>
            <div class="summary-card">
                <div class="summary-label">Registered Members</div>
                <div class="summary-value"><?php echo count($members); ?></div>
            </div>
        </section>

        <section class="forms-grid" aria-label="Library actions">
            <div class="panel-card">
                <h2 class="panel-title">Add Book</h2>
                <form method="post" class="form-stack">
                    <input type="hidden" name="action" value="add-book">
                    <div class="field-group">
                        <label for="book-title" class="field-label">Title</label>
                        <input id="book-title" name="title" type="text" class="field-input" placeholder="e.g. Refactoring" required>
                    </div>
                    <div class="field-group">
                        <label for="book-author" class="field-label">Author</label>
                        <input id="book-author" name="author" type="text" class="field-input" placeholder="e.g. Martin Fowler" required>
                    </div>
                    <div class="field-group">
                        <label for="book-isbn" class="field-label">ISBN</label>
                        <input id="book-isbn" name="isbn" type="text" class="field-input" placeholder="e.g. 978-0134757599" required>
                    </div>
                    <button type="submit" class="btn-primary">Add Book</button>
                </form>
            </div>

            <div class="panel-card">
                <h2 class="panel-title">Register Member</h2>
                <form method="post" class="form-stack">
                    <input type="hidden" name="action" value="register-member">
                    <div class="field-group">
                        <label for="member-name" class="field-label">Name</label>
                        <input id="member-name" name="name" type="text" class="field-input" placeholder="e.g. Usman Tariq" required>
                    </div>
                    <div class="field-group">
                        <label for="member-email" class="field-label">Email</label>
                        <input id="member-email" name="email" type="email" class="field-input" placeholder="e.g. usman@example.com" required>
                    </div>
                    <div class="field-group">
                        <label for="membership-number" class="field-label">Membership Number</label>
                        <input id="membership-number" name="membership_number" type="text" class="field-input" placeholder="e.g. MEM-1002" required>
                    </div>
                    <div class="field-group">
                        <label for="member-type" class="field-label">Membership Type</label>
                        <select id="member-type" name="member_type" class="field-select">
                            <option value="standard">Standard (Limit: 2)</option>
                            <option value="premium">Premium (Limit: 5)</option>
                        </select>
                    </div>
                    <button type="submit" class="btn-primary">Register Member</button>
                </form>
            </div>

            <div class="panel-card">
                <h2 class="panel-title">Issue Book</h2>
                <form method="post" class="form-stack">
                    <input type="hidden" name="action" value="issue-book">
                    <div class="field-group">
                        <label for="issue-book-id" class="field-label">Available Book</label>
                        <select id="issue-book-id" name="book_id" class="field-select" required>
                            <option value="">Select a book</option>
                            <?php foreach ($availableBooks as $book): ?>
                                <option value="<?php echo $book->getId(); ?>">
                                    <?php echo escapeHtml($book->getTitle()); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field-group">
                        <label for="issue-member-id" class="field-label">Member</label>
                        <select id="issue-member-id" name="member_id" class="field-select" required>
                            <option value="">Select a member</option>
                            <?php foreach ($members as $member): ?>
                                <option value="<?php echo $member->getId(); ?>">
                                    <?php echo escapeHtml($member->getName() . ' (' . $member->getMemberType() . ')'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" class="btn-primary">Issue Book</button>
                </form>
            </div>

            <div class="panel-card">
                <h2 class="panel-title">Return Book</h2>
                <form method="post" class="form-stack">
                    <input type="hidden" name="action" value="return-book">
                    <div class="field-group">
                        <label for="return-book-id" class="field-label">Issued Book</label>
                        <select id="return-book-id" name="book_id" class="field-select" required>
                            <option value="">Select an issued book</option>
                            <?php foreach ($issuedBooks as $book): ?>
                                <option value="<?php echo $book->getId(); ?>">
                                    <?php echo escapeHtml($book->getTitle()); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" class="btn-primary">Return Book</button>
                </form>
            </div>
        </section>

        <section class="panel-card">
            <h2 class="panel-title">All Books</h2>
            <form method="get" class="search-bar">
                <input
                    id="book-search-input"
                    type="text"
                    name="q"
                    value="<?php echo escapeHtml($searchQuery); ?>"
                    placeholder="Search by title, author, or ISBN..."
                    class="field-input search-input"
                >
                <button type="submit" class="btn-primary">Search</button>
                <?php if ($searchQuery !== ''): ?>
                    <a href="index.php" class="btn-secondary">Clear</a>
                <?php endif; ?>
            </form>

            <?php if (empty($allBooks)): ?>
                <p class="empty-text">No books matched your search.</p>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Title</th>
                                <th>Author</th>
                                <th>ISBN</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($allBooks as $book): ?>
                                <tr>
                                    <td><?php echo $book->getId(); ?></td>
                                    <td><?php echo escapeHtml($book->getTitle()); ?></td>
                                    <td><?php echo escapeHtml($book->getAuthor()); ?></td>
                                    <td><?php echo escapeHtml($book->getIsbn()); ?></td>
                                    <td>
                                        <span class="status-badge <?php echo $book->isAvailable() ? 'status-available' : 'status-issued'; ?>">
                                            <?php echo escapeHtml($book->getStatusLabel()); ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

        <section class="split-grid">
            <div class="panel-card">
                <h2 class="panel-title">Available Books</h2>
                <?php if (empty($availableBooks)): ?>
                    <p class="empty-text">No available books right now.</p>
                <?php else: ?>
                    <div class="table-wrap">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Title</th>
                                    <th>Author</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($availableBooks as $book): ?>
                                    <tr>
                                        <td><?php echo escapeHtml($book->getTitle()); ?></td>
                                        <td><?php echo escapeHtml($book->getAuthor()); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <div class="panel-card">
                <h2 class="panel-title">Issued Books</h2>
                <?php if (empty($issuedBooks)): ?>
                    <p class="empty-text">No books are currently issued.</p>
                <?php else: ?>
                    <div class="table-wrap">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Title</th>
                                    <th>Issued To</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($issuedBooks as $book): ?>
                                    <?php
                                        $borrowerId = $book->getIssuedToMemberId();
                                        $borrower = $borrowerId !== null ? $library->findMemberById($borrowerId) : null;
                                    ?>
                                    <tr>
                                        <td><?php echo escapeHtml($book->getTitle()); ?></td>
                                        <td><?php echo escapeHtml($borrower !== null ? $borrower->getName() : 'Unknown'); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <section class="panel-card">
            <h2 class="panel-title">Registered Members</h2>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Membership #</th>
                            <th>Type</th>
                            <th>Borrowed / Limit</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($members as $member): ?>
                            <tr>
                                <td><?php echo $member->getId(); ?></td>
                                <td><?php echo escapeHtml($member->getName()); ?></td>
                                <td><?php echo escapeHtml($member->getEmail()); ?></td>
                                <td><?php echo escapeHtml($member->getMembershipNumber()); ?></td>
                                <td>
                                    <?php
                                        $typeLabel = $member->getMemberType();
                                        if ($member instanceof PremiumMember) {
                                            $typeLabel .= ' (' . $member->getDiscountPercent() . '% off)';
                                        }
                                        echo escapeHtml($typeLabel);
                                    ?>
                                </td>
                                <td><?php echo count($member->getBorrowedBookIds()) . ' / ' . $member->getBorrowLimit(); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</body>
</html>