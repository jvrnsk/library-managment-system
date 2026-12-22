
<?php

session_start();

require_once 'config/database.php';

// Получение параметров поиска и фильтрации

$search = trim($_GET['search'] ?? '');
$genre = trim($_GET['genre'] ?? '');

$sort = $_GET['sort'] ?? 'newest';

$allowedSorts = ['newest', 'rating', 'popular'];

if (!in_array($sort, $allowedSorts, true)) {
    $sort = 'newest';
}

// Получение книг из базы данных

$sql = "
    SELECT
        books.id,
        books.title,
        books.author,
        books.genre,
        books.description,
        books.cover,
        AVG(ratings.rating) AS average_rating,
        COUNT(ratings.id) AS ratings_count
    FROM books
    LEFT JOIN ratings ON books.id = ratings.book_id
    WHERE 1=1
";

$params = [];

if ($search !== '') {
    $sql .= " AND books.title LIKE :search";
    $params['search'] = '%' . $search . '%';
}

if ($genre !== '') {
    $sql .= " AND books.genre = :genre";
    $params['genre'] = $genre;
}

$sql .= "
    GROUP BY books.id
";

switch ($sort) {
    case 'rating':
        $sql .= " ORDER BY average_rating DESC, books.id DESC";
        break;

    case 'popular':
        $sql .= " ORDER BY ratings_count DESC, average_rating DESC, books.id DESC";
        break;

    default:
        $sql .= " ORDER BY books.id DESC";
        break;
}

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$books = $stmt->fetchAll();

// Если запрос пришёл через AJAX, возвращаем только карточки книг
if (
    isset($_SERVER['HTTP_X_REQUESTED_WITH']) &&
    strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest'
) {
    if (!empty($books)) {
        foreach ($books as $book) {
            ?>

            <a href="book.php?id=<?= (int)$book['id'] ?>" class="book-card">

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

                    <h3><?= htmlspecialchars($book['title']) ?></h3>

                    <p class="book-author">
                        <?= htmlspecialchars($book['author']) ?>
                    </p>

                    <div class="book-meta">

                        <span><?= htmlspecialchars($book['genre']) ?></span>

                        <span class="rating">
                            ★
                            <?= $book['average_rating'] !== null
                                ? number_format((float)$book['average_rating'], 1)
                                : 'Нет оценок'
                            ?>
                        </span>

                    </div>

                </div>

            </a>

            <?php
        }
    } else {
        echo '<p>Книги не найдены.</p>';
    }

    exit;
}

// Список жанров

$genres = [
    'Роман',
    'Фантастика',
    'Детектив',
    'Фэнтези',
    'Драма',
    'Антиутопия',
    'Рассказ',
    'Комедия',
    'Триллер',
    'Ужасы',
    'Приключения',
    'Историческая проза',
    'Повесть',
    'Романтика',
    'Поэзия',
    'Биография',
    'Психология',
    'Философия'
];

// Выбор книги дня

$stmt = $pdo->query("
    SELECT id, title, author, genre, description, cover
    FROM books
    ORDER BY id ASC
");

$dailyBooks = $stmt->fetchAll();

$bookOfTheDay = null;

if (!empty($dailyBooks)) {

    $today = date('Y-m-d');
    $hash = sprintf('%u', crc32($today));
    $dailyIndex = (int)($hash % count($dailyBooks));

    $bookOfTheDay = $dailyBooks[$dailyIndex];
}

?>

<!DOCTYPE html>
<html lang="ru">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>ПОЛКА — пространство для чтения</title>

<link rel="stylesheet" href="css/style.css">

</head>

<body>

<header class="header">

<div class="container header-content">

<a href="index.php" class="logo">
    <span class="logo-main">ПОЛКА</span>
    <span class="logo-subtitle">книжный клуб</span>
</a>

<nav class="navigation">

    <a href="index.php" class="navigation-link active">
        Каталог
    </a>

   <?php if (isset($_SESSION['user_id'])): ?>

    <a href="reading_list.php" class="navigation-link">
        Мои книги
    </a>

    <?php endif; ?>

    <?php if (
        isset($_SESSION['user_role']) &&
        $_SESSION['user_role'] === 'admin'
    ): ?>

        <a href="admin/index.php" class="navigation-link">
            Админ-панель
        </a>

    <?php endif; ?>

    <?php if (isset($_SESSION['user_id'])): ?>

        <span class="navigation-link">
            Привет, <?= htmlspecialchars($_SESSION['user_login']) ?>!
        </span>

        <a href="logout.php" class="registration-button">
            Выйти
        </a>

    <?php else: ?>

        <a href="login.php" class="navigation-link">
            Войти
        </a>

        <a href="register.php" class="registration-button">
            Регистрация
        </a>

    <?php endif; ?>

</nav>

</div>

</header>


<main>

<section class="hero">

<div class="container">

<p class="eyebrow">ОНЛАЙН-БИБЛИОТЕКА</p>

<h1>
Найди книгу,<br>
которую захочется прочитать.
</h1>

<p class="hero-text">
Ищи книги, открывай новые истории,
отслеживай прочитанное и делись впечатлениями.
</p>

<form class="search-form" id="search-form" method="GET" action="index.php">

    <input
        type="search"
        name="search"
        placeholder="Поиск по названию книги..."
        aria-label="Поиск по названию книги"
        value="<?= htmlspecialchars($search) ?>"
    >

    <input
        type="hidden"
        name="genre"
        id="selected-genre"
        value="<?= htmlspecialchars($genre) ?>"
    >

    <select name="sort" aria-label="Сортировка книг">

    <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>
        По умолчанию
    </option>

    <option value="rating" <?= $sort === 'rating' ? 'selected' : '' ?>>
        По рейтингу
    </option>

    <option value="popular" <?= $sort === 'popular' ? 'selected' : '' ?>>
        По популярности
    </option>

</select>

    <button type="submit" class="search-button">
        Найти
    </button>

</form>

</div>

</section>


<section class="genres">

<div class="container">

    <div class="section-label">
        Популярные жанры
    </div>

    <div class="genre-list">

        <button
            type="button"
            class="genre <?= $genre === '' ? 'active' : '' ?>"
            data-genre=""
        >
            Все книги
        </button>

        <?php foreach ($genres as $genreName): ?>

            <button
                type="button"
                class="genre <?= $genre === $genreName ? 'active' : '' ?>"
                data-genre="<?= htmlspecialchars($genreName) ?>"
            >
                <?= htmlspecialchars($genreName) ?>
            </button>

        <?php endforeach; ?>

    </div>

</div>

</section>


<section class="catalog" id="catalog">

<div class="container">

<div class="section-heading">

<h2>Книги</h2>

<a href="index.php" class="view-all">
Смотреть все →
</a>

</div>


<div class="books">

<?php foreach ($books as $book): ?>

    <a href="book.php?id=<?= (int)$book['id'] ?>" class="book-card">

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

                <span class="rating">
                    ★
                    <?= $book['average_rating'] !== null
                        ? number_format((float)$book['average_rating'], 1)
                        : 'Нет оценок'
                    ?>
                </span>

            </div>

        </div>

    </a>

<?php endforeach; ?>

<?php if (empty($books)): ?>

    <p>Книги не найдены.</p>

<?php endif; ?>

</div>

</div>

</section>


<?php if ($bookOfTheDay !== null): ?>

<section class="book-of-the-day">

    <div class="container">

        <div class="featured-book">

            <div class="featured-cover">

                <?php if (!empty($bookOfTheDay['cover'])): ?>

                    <img
                        src="<?= htmlspecialchars($bookOfTheDay['cover']) ?>"
                        alt="Обложка книги <?= htmlspecialchars($bookOfTheDay['title']) ?>"
                    >

                <?php else: ?>

                    <span>КНИГА<br>ДНЯ</span>

                <?php endif; ?>

            </div>

            <div class="featured-content">

                <p class="eyebrow">
                    ВЫБОР ДНЯ
                </p>

                <h2>
                    <?= htmlspecialchars($bookOfTheDay['title']) ?>
                </h2>

                <p class="featured-author">
                    <?= htmlspecialchars($bookOfTheDay['author']) ?>
                </p>

                <p class="featured-description">
                    <?= htmlspecialchars(
                        $bookOfTheDay['description'] ?: 'Откройте для себя эту историю в нашей онлайн-библиотеке.'
                    ) ?>
                </p>

                <a
                    href="book.php?id=<?= (int)$bookOfTheDay['id'] ?>"
                    class="read-button"
                >
                    Подробнее →
                </a>

            </div>

        </div>

    </div>

</section>

<?php endif; ?>

</main>


<footer class="footer">

<div class="container footer-content">

<div>
    <div class="footer-logo">ПОЛКА</div>
    <p>Пространство для тех, кто любит читать</p>
</div>

<div class="footer-links">
    <a href="index.php">Каталог</a>

    <?php if (isset($_SESSION['user_id'])): ?>
        <a href="reading_list.php">Мои книги</a>
    <?php else: ?>
        <a href="login.php">Войти</a>
    <?php endif; ?>
</div>

<p class="copyright">
© 2026 Онлайн-библиотека
</p>

</div>

</footer>


<script>
const searchForm = document.getElementById('search-form');

// Выбор жанра
document.querySelectorAll('.genre').forEach(button => {

    button.addEventListener('click', function () {

        document.getElementById('selected-genre').value =
            this.dataset.genre;

        document.querySelectorAll('.genre').forEach(item => {
            item.classList.remove('active');
        });

        this.classList.add('active');

    });

});

// Поиск без перезагрузки страницы
searchForm.addEventListener('submit', async function (event) {

    event.preventDefault();

    const params = new URLSearchParams(new FormData(searchForm));

    try {

        const response = await fetch(
            'index.php?' + params.toString(),
            {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            }
        );

        if (!response.ok) {
            throw new Error('Ошибка загрузки книг');
        }

        const booksHTML = await response.text();

        document.querySelector('.books').innerHTML = booksHTML;

        // Обновляем адресную строку без перезагрузки
        history.replaceState(
            null,
            '',
            'index.php?' + params.toString()
        );

    } catch (error) {

        console.error(error);
        alert('Не удалось загрузить книги. Попробуйте ещё раз.');

    }

});
</script>

</body>
</html>
