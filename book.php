
<?php

session_start();

require_once 'config/database.php';

$id = (int)($_GET['id'] ?? 0);

if ($id <= 0) {
    die('Некорректный идентификатор книги.');
}

// Получение информации о книге

$stmt = $pdo->prepare(
    "SELECT id, title, author, genre, description, cover
     FROM books
     WHERE id = :id"
);

$stmt->execute(['id' => $id]);

$book = $stmt->fetch();

if (!$book) {
    die('Книга не найдена.');
}

// Обработка действий пользователя

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!isset($_SESSION['user_id'])) {
        header('Location: login.php');
        exit;
    }

    $userId = (int)$_SESSION['user_id'];


    // Добавление или изменение статуса чтения

if (isset($_POST['reading_status'])) {

    $status = $_POST['reading_status'];

    $allowedStatuses = ['want', 'reading', 'finished'];

    if (in_array($status, $allowedStatuses, true)) {

        $stmt = $pdo->prepare(
            "INSERT INTO reading_list (user_id, book_id, status)
             VALUES (:user_id, :book_id, :status)
             ON DUPLICATE KEY UPDATE status = VALUES(status)"
        );

        $stmt->execute([
            'user_id' => $userId,
            'book_id' => $id,
            'status' => $status
        ]);
    }

    header("Location: book.php?id=" . $id);
    exit;
}

// Удаление книги из списка чтения

if (isset($_POST['remove_reading_list'])) {

    $stmt = $pdo->prepare(
        "DELETE FROM reading_list
         WHERE user_id = :user_id
         AND book_id = :book_id"
    );

    $stmt->execute([
        'user_id' => $userId,
        'book_id' => $id
    ]);

    header("Location: book.php?id=" . $id);
    exit;
}

    // Сохранение оценки

    if (isset($_POST['rating'])) {

        $rating = (int)$_POST['rating'];

        if ($rating >= 1 && $rating <= 5) {

            $stmt = $pdo->prepare(
                "INSERT INTO ratings (user_id, book_id, rating)
                 VALUES (:user_id, :book_id, :rating)
                 ON DUPLICATE KEY UPDATE rating = VALUES(rating)"
            );

            $stmt->execute([
                'user_id' => $userId,
                'book_id' => $id,
                'rating' => $rating
            ]);
        }

        header("Location: book.php?id=" . $id);
        exit;
    }

    // Сохранение отзыва

    if (isset($_POST['review_text'])) {

        $reviewText = trim($_POST['review_text']);

        if ($reviewText !== '') {

            $stmt = $pdo->prepare(
                "INSERT INTO reviews (user_id, book_id, text)
                 VALUES (:user_id, :book_id, :text)"
            );

            $stmt->execute([
                'user_id' => $userId,
                'book_id' => $id,
                'text' => $reviewText
            ]);
        }

        header("Location: book.php?id=" . $id);
        exit;
    }
}

// Проверка статуса книги в списке чтения

$readingStatus = null;

if (isset($_SESSION['user_id'])) {

    $stmt = $pdo->prepare(
        "SELECT status
         FROM reading_list
         WHERE user_id = :user_id
         AND book_id = :book_id"
    );

    $stmt->execute([
        'user_id' => (int)$_SESSION['user_id'],
        'book_id' => $id
    ]);

    $readingStatus = $stmt->fetchColumn();
}

// Получение среднего рейтинга

$stmt = $pdo->prepare(
    "SELECT AVG(rating) AS average_rating,
            COUNT(*) AS ratings_count
     FROM ratings
     WHERE book_id = :id"
);

$stmt->execute(['id' => $id]);

$ratingData = $stmt->fetch();

// Получение собственной оценки пользователя

$userRating = null;

if (isset($_SESSION['user_id'])) {

    $stmt = $pdo->prepare(
        "SELECT rating
         FROM ratings
         WHERE user_id = :user_id
         AND book_id = :book_id"
    );

    $stmt->execute([
        'user_id' => (int)$_SESSION['user_id'],
        'book_id' => $id
    ]);

    $userRating = $stmt->fetchColumn();
}

// Получение отзывов

$stmt = $pdo->prepare(
    "SELECT
        reviews.id,
        reviews.text,
        reviews.created_at,
        users.login
     FROM reviews
     INNER JOIN users ON reviews.user_id = users.id
     WHERE reviews.book_id = :id
     ORDER BY reviews.created_at DESC"
);

$stmt->execute(['id' => $id]);

$reviews = $stmt->fetchAll();

?>

<!DOCTYPE html>
<html lang="ru">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title><?= htmlspecialchars($book['title']) ?> — ПОЛКА</title>

<link rel="stylesheet" href="css/style.css">

<style>

/* Обложка книги */

.featured-cover {
    min-height: 420px;
    padding: 20px;
    background-color: var(--light-olive);
}

.featured-cover img {
    display: block;
    width: 100%;
    height: 100%;
    max-height: 480px;
    object-fit: contain;
    object-position: center;
}

/* Блок рейтинга */

.book-rating {
    margin-top: 35px;
    padding: 25px;
    background: #f3f3ed;
    border: 1px solid #deded3;
    border-radius: 12px;
}

.book-rating h3 {
    margin: 0 0 12px;
    font-family: Georgia, "Times New Roman", serif;
    font-size: 25px;
    font-weight: 400;
}

.book-rating > p {
    margin-bottom: 20px;
    color: #777;
    font-size: 15px;
}

.rating-form {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    gap: 15px;
}

.rating-form > label {
    font-size: 14px;
    color: #626b45;
    font-weight: 600;
}

.rating-options {
    display: flex;
    flex-wrap: wrap;
    gap: 9px;
}

.rating-option input {
    position: absolute;
    opacity: 0;
    pointer-events: none;
}

.rating-option label {
    display: flex;
    align-items: center;
    justify-content: center;
    min-width: 48px;
    height: 46px;
    padding: 0 13px;
    border: 1px solid #d5d5c9;
    border-radius: 8px;
    background: #fff;
    color: #777;
    cursor: pointer;
    font-size: 17px;
    transition: 0.2s ease;
}

.rating-option label:hover {
    border-color: #858d66;
    color: #626b45;
}

.rating-option input:checked + label {
    background: #626b45;
    border-color: #626b45;
    color: #fff;
}

.rating-option input:focus-visible + label {
    outline: 2px solid #858d66;
    outline-offset: 3px;
}

.rating-submit,
.review-submit {
    padding: 12px 23px;
    border: none;
    border-radius: 7px;
    background: #626b45;
    color: #fff;
    font-family: inherit;
    font-size: 14px;
    cursor: pointer;
    transition: background 0.2s ease;
}

.rating-submit:hover,
.review-submit:hover {
    background: #4e5737;
}

/* Блок отзывов */

.reviews-section {
    margin-top: 65px;
}

.reviews-section > h2 {
    margin-bottom: 25px;
    font-family: Georgia, "Times New Roman", serif;
    font-size: 36px;
    font-weight: 400;
}

/* Форма отзыва */

.review-form {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    gap: 15px;
    padding: 28px;
    margin-bottom: 35px;
    background: #f3f3ed;
    border: 1px solid #deded3;
    border-radius: 12px;
}

.review-form label {
    color: #626b45;
    font-size: 15px;
    font-weight: 600;
}

.review-form textarea {
    display: block;
    width: 100%;
    min-height: 150px;
    padding: 17px 18px;
    box-sizing: border-box;
    resize: vertical;
    border: 1px solid #d5d5c9;
    border-radius: 8px;
    outline: none;
    background: #fff;
    color: #333;
    font-family: inherit;
    font-size: 15px;
    line-height: 1.7;
    transition: border-color 0.2s ease, box-shadow 0.2s ease;
}

.review-form textarea::placeholder {
    color: #aaa;
}

.review-form textarea:focus {
    border-color: #858d66;
    box-shadow: 0 0 0 3px rgba(98, 107, 69, 0.1);
}

/* Карточки отзывов */

.reviews-list {
    margin-top: 25px;
}

.review-card {
    padding: 23px 25px;
    margin-bottom: 16px;
    border: 1px solid #deded3;
    border-radius: 10px;
    background: #fff;
}

.review-card h3 {
    margin-bottom: 6px;
    color: #626b45;
    font-size: 17px;
}

.review-date {
    margin-bottom: 13px;
    color: #999;
    font-size: 13px;
}

.review-text {
    line-height: 1.75;
    overflow-wrap: anywhere;
}

/* Адаптация для телефона */

@media (max-width: 600px) {

    .book-rating,
    .review-form {
        padding: 20px;
    }

    .rating-options {
        gap: 6px;
    }

    .rating-option label {
        min-width: 40px;
        height: 42px;
        padding: 0 9px;
    }

    .reviews-section > h2 {
        font-size: 30px;
    }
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

    <a href="index.php" class="navigation-link">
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

<section class="catalog">

<div class="container">

<a href="index.php" class="view-all">
    ← Вернуться в каталог
</a>

<div class="featured-book">

<div class="featured-cover">

    <?php if (!empty($book['cover'])): ?>

        <img
            src="<?= htmlspecialchars($book['cover']) ?>"
            alt="Обложка книги <?= htmlspecialchars($book['title']) ?>"
        >

    <?php else: ?>

        <span>ОБЛОЖКА</span>

    <?php endif; ?>

</div>

<div class="featured-content">

<p class="eyebrow">
    <?= htmlspecialchars($book['genre']) ?>
</p>

<h2>
    <?= htmlspecialchars($book['title']) ?>
</h2>

<p class="featured-author">
    <?= htmlspecialchars($book['author']) ?>
</p>

<p class="featured-description">
    <?= nl2br(htmlspecialchars($book['description'] ?? 'Описание пока отсутствует.')) ?>
</p>

<div class="book-reading">

    <a
        href="read.php?id=<?= (int)$book['id'] ?>"
        class="search-button"
    >
        Читать книгу
    </a>

</div>

<!-- Список чтения -->

<div class="book-favorite">

    <?php if (isset($_SESSION['user_id'])): ?>

        <form method="POST">

            <label for="reading_status">
                Статус чтения:
            </label>

            <select name="reading_status" id="reading_status">

                <option value="want"
                    <?= $readingStatus === 'want' ? 'selected' : '' ?>>
                    Хочу прочитать
                </option>

                <option value="reading"
                    <?= $readingStatus === 'reading' ? 'selected' : '' ?>>
                    Читаю
                </option>

                <option value="finished"
                    <?= $readingStatus === 'finished' ? 'selected' : '' ?>>
                    Прочитана
                </option>

            </select>

            <button type="submit" class="search-button">
                <?= $readingStatus ? 'Изменить статус' : 'Добавить в список' ?>
            </button>

        </form>

        <?php if ($readingStatus): ?>

            <form method="POST" style="margin-top: 10px;">

                <button
                    type="submit"
                    name="remove_reading_list"
                    class="search-button"
                >
                    Удалить из списка
                </button>

            </form>

        <?php endif; ?>

    <?php else: ?>

        <p>
            <a href="login.php">Войдите в аккаунт</a>,
            чтобы сохранить книгу в список чтения.
        </p>

    <?php endif; ?>

</div>

<!-- Рейтинг книги -->

<div class="book-rating">

    <h3>Рейтинг книги</h3>

    <p>

        <?php if ($ratingData['average_rating'] !== null): ?>

            ★ <?= number_format((float)$ratingData['average_rating'], 1) ?>
            (<?= (int)$ratingData['ratings_count'] ?> оценок)

        <?php else: ?>

            Пока нет оценок

        <?php endif; ?>

    </p>

    <?php if (isset($_SESSION['user_id'])): ?>

        <form method="POST" class="rating-form">

            <label>Поставить оценку:</label>

            <div class="rating-options">

                <?php for ($i = 1; $i <= 5; $i++): ?>

                    <div class="rating-option">

                        <input
                            type="radio"
                            name="rating"
                            id="rating-<?= $i ?>"
                            value="<?= $i ?>"
                            <?= (int)$userRating === $i ? 'checked' : '' ?>
                            required
                        >

                        <label for="rating-<?= $i ?>">
                            <?= $i ?> ★
                        </label>

                    </div>

                <?php endfor; ?>

            </div>

            <button type="submit" class="rating-submit">
                Отправить оценку
            </button>

        </form>

    <?php else: ?>

        <p>
            <a href="login.php">Войдите в аккаунт</a>,
            чтобы оценить книгу.
        </p>

    <?php endif; ?>

</div>

</div>

</div>

<!-- Отзывы о книге -->

<div class="reviews-section">

    <h2>Отзывы читателей</h2>

    <?php if (isset($_SESSION['user_id'])): ?>

        <form method="POST" class="review-form">

            <label for="review_text">
                Поделитесь своим мнением о книге
            </label>

            <textarea
                name="review_text"
                id="review_text"
                rows="5"
                placeholder="Что вам понравилось? Какие впечатления оставила книга?"
                required
            ></textarea>

            <button type="submit" class="review-submit">
                Опубликовать отзыв
            </button>

        </form>

    <?php else: ?>

        <p>
            <a href="login.php">Войдите в аккаунт</a>,
            чтобы оставить отзыв.
        </p>

    <?php endif; ?>

    <div class="reviews-list">

        <?php if (count($reviews) > 0): ?>

            <?php foreach ($reviews as $review): ?>

                <article class="review-card">

                    <h3>
                        <?= htmlspecialchars($review['login']) ?>
                    </h3>

                    <p class="review-date">
                        <?= date('d.m.Y H:i', strtotime($review['created_at'])) ?>
                    </p>

                    <p class="review-text">
                        <?= nl2br(htmlspecialchars($review['text'])) ?>
                    </p>

                </article>

            <?php endforeach; ?>

        <?php else: ?>

            <p>Пока нет отзывов. Будьте первым!</p>

        <?php endif; ?>

    </div>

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

<p class="copyright">
    © 2026 Онлайн-библиотека
</p>

</div>

</footer>

</body>
</html>
