
<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$userId = (int) $_SESSION['user_id'];

// Доступные статусы
$statuses = [
    'want' => 'Хочу прочитать',
    'reading' => 'Читаю',
    'finished' => 'Прочитано'
];

// Определяем активную вкладку
$activeStatus = $_GET['status'] ?? 'want';

if (!array_key_exists($activeStatus, $statuses)) {
    $activeStatus = 'want';
}

// Удаление книги из списка
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['remove'])) {
    $bookId = (int) $_POST['remove'];

    if ($bookId > 0) {
        $stmt = $pdo->prepare(
            "DELETE FROM reading_list
             WHERE user_id = :user_id
             AND book_id = :book_id"
        );

        $stmt->execute([
            'user_id' => $userId,
            'book_id' => $bookId
        ]);
    }

    header('Location: reading_list.php?status=' . urlencode($activeStatus));
    exit;
}

// Получаем книги только выбранной категории
$stmt = $pdo->prepare(
    "SELECT books.id, books.title, books.author,
            books.genre, books.cover, reading_list.status
     FROM reading_list
     INNER JOIN books ON reading_list.book_id = books.id
     WHERE reading_list.user_id = :user_id
       AND reading_list.status = :status
     ORDER BY reading_list.id DESC"
);

$stmt->execute([
    'user_id' => $userId,
    'status' => $activeStatus
]);

$readingBooks = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Мои книги — ПОЛКА</title>

    <link rel="stylesheet" href="css/style.css">

    <style>
        .my-books-tabs {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            margin: 25px 0;
        }

        .my-books-tab {
            padding: 10px 18px;
            border: 1px solid #899D31;
            border-radius: 20px;
            color: #5B7917;
            text-decoration: none;
            transition: 0.2s;
        }

        .my-books-tab:hover,
        .my-books-tab.active {
            background: #5B7917;
            color: white;
        }

        .reading-status {
            margin-top: 10px;
            color: #626b45;
            font-size: 13px;
            font-weight: 600;
        }

        .reading-remove {
            margin-top: 12px;
        }
    </style>
</head>

<body>

<header class="header">
    <div class="container header-content">

        <a href="index.php" class="logo">
            <span class="logo-main">ПОЛКА</span>
            <span class="logo-subtitle">книжный клуб</span>
        </a>

        <nav class="navigation">
            <a href="index.php" class="navigation-link">Каталог</a>

            <a href="reading_list.php" class="navigation-link active">
                Мои книги
            </a>

            <?php if (
                isset($_SESSION['user_role']) &&
                $_SESSION['user_role'] === 'admin'
            ): ?>
                <a href="admin/index.php" class="navigation-link">
                    Админ-панель
                </a>
            <?php endif; ?>

            <span class="navigation-link">
                Привет, <?= htmlspecialchars($_SESSION['user_login']) ?>!
            </span>

            <a href="logout.php" class="registration-button">Выйти</a>
        </nav>

    </div>
</header>

<main>
    <section class="catalog">
        <div class="container">

            <div class="section-heading">
                <h2>Мои книги</h2>

                <a href="index.php" class="view-all">
                    ← Вернуться в каталог
                </a>
            </div>

            <!-- Вкладки -->
            <div class="my-books-tabs">

                <?php foreach ($statuses as $key => $name): ?>

                    <a
                        href="reading_list.php?status=<?= urlencode($key) ?>"
                        class="my-books-tab <?= $activeStatus === $key ? 'active' : '' ?>"
                    >
                        <?= htmlspecialchars($name) ?>
                    </a>

                <?php endforeach; ?>

            </div>

            <!-- Книги выбранной категории -->
            <div class="books">

                <?php if (!empty($readingBooks)): ?>

                    <?php foreach ($readingBooks as $book): ?>

                        <div class="book-card">

                            <a href="book.php?id=<?= (int) $book['id'] ?>">

                                <div class="book-cover">

                                    <?php if (!empty($book['cover'])): ?>

                                        <img
                                            src="<?= htmlspecialchars($book['cover']) ?>"
                                            alt="Обложка книги <?= htmlspecialchars($book['title']) ?>"
                                        >

                                    <?php else: ?>

                                        <span>ОБЛОЖКА</span>

                                    <?php endif; ?>

                                </div>

                                <div class="book-info">

                                    <h3>
                                        <?= htmlspecialchars($book['title']) ?>
                                    </h3>

                                    <p class="book-author">
                                        <?= htmlspecialchars($book['author']) ?>
                                    </p>

                                    <div class="book-meta">
                                        <span>
                                            <?= htmlspecialchars($book['genre']) ?>
                                        </span>
                                    </div>

                                </div>

                            </a>

                            <form method="POST" class="reading-remove">

                                <button
                                    type="submit"
                                    name="remove"
                                    value="<?= (int) $book['id'] ?>"
                                    class="search-button"
                                >
                                    Удалить из списка
                                </button>

                            </form>

                        </div>

                    <?php endforeach; ?>

                <?php else: ?>

                    <p>
                        В разделе «<?= htmlspecialchars($statuses[$activeStatus]) ?>»
                        пока нет книг.
                    </p>

                <?php endif; ?>

            </div>

        </div>
    </section>
</main>

<footer class="footer">
    <div class="container footer-content">

        <div>
            <div class="footer-logo">ПОЛКА</div>
            <p>Пространство для тех, кто любит читать</p>
        </div>

        <p class="copyright">© 2026 Онлайн-библиотека</p>

    </div>
</footer>

</body>
</html>
