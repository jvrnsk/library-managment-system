
<?php

session_start();

require_once 'config/database.php';

// Получение идентификатора книги

$id = (int)($_GET['id'] ?? 0);

if ($id <= 0) {
    die('Некорректный идентификатор книги.');
}

// Получение информации о книге и её текста

$stmt = $pdo->prepare(
    "SELECT
        books.id,
        books.title,
        books.author,
        book_contents.content
     FROM books
     INNER JOIN book_contents
        ON books.id = book_contents.book_id
     WHERE books.id = :id"
);

$stmt->execute(['id' => $id]);

$book = $stmt->fetch();

if (!$book) {
    die('Текст этой книги пока недоступен.');
}

?>

<!DOCTYPE html>
<html lang="ru">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Чтение: <?= htmlspecialchars($book['title']) ?> — ПОЛКА</title>

<link rel="stylesheet" href="css/style.css">

<style>

.reader-container {
    max-width: 850px;
    margin: 0 auto;
    padding: 50px 25px;
}

.reader-heading {
    text-align: center;
    margin-bottom: 40px;
}

.reader-heading h1 {
    margin-bottom: 10px;
}

.reader-author {
    color: #777;
    font-size: 16px;
}

.reader-content {
    font-size: 18px;
    line-height: 1.9;
    white-space: pre-wrap;
    overflow-wrap: anywhere;
    padding: 35px;
    background: #fff;
    border-radius: 12px;
}

.reader-navigation {
    margin-bottom: 30px;
}

@media (max-width: 600px) {

    .reader-content {
        padding: 20px;
        font-size: 16px;
    }

    .reader-container {
        padding: 30px 15px;
    }

}

.reader-settings {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 12px;
    margin-bottom: 20px;
    flex-wrap: wrap;
}

.reader-settings button {
    padding: 8px 16px;
    border: 1px solid #ccc;
    border-radius: 6px;
    background: #fff;
    cursor: pointer;
    font-size: 16px;
}

.reader-settings button:hover {
    background: #f0f0f0;
}

.reader-container.dark-theme {
    background: #252525;
    color: #eeeeee;
    border-radius: 12px;
}

.reader-container.dark-theme .reader-content {
    background: #333333;
    color: #eeeeee;
}

.reader-container.dark-theme .reader-author {
    color: #bbbbbb;
}

.reader-container.dark-theme .view-all {
    color: #eeeeee;
}

.reader-container.dark-theme .reader-settings button {
    background: #444444;
    color: #ffffff;
    border-color: #666666;
}

.reader-container.dark-theme .reader-settings button:hover {
    background: #555555;
}

.reader-pagination {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 20px;
    margin-top: 25px;
    flex-wrap: wrap;
}

.reader-pagination button:disabled {
    opacity: 0.4;
    cursor: not-allowed;
}

.reader-content {
    min-height: 400px;
    font-size: 18px;
    line-height: 1.9;
    white-space: pre-wrap;
    overflow-wrap: anywhere;
    padding: 35px;
    background: #fff;
    border-radius: 12px;
}

.reading-progress {
    margin-top: 25px;
    margin-bottom: 20px;
}

.reading-progress-info {
    display: flex;
    justify-content: space-between;
    margin-bottom: 10px;
    font-size: 14px;
}

.reading-progress-track {
    width: 100%;
    height: 8px;
    background: #e5e5e5;
    border-radius: 10px;
    overflow: hidden;
}

#reading-progress-bar {
    width: 0%;
    height: 100%;
    background: #85876b;
    border-radius: 10px;
    transition: width 0.3s ease;
}

.reader-container.dark-theme .reading-progress-track {
    background: #555;
}

.reader-container.dark-theme .reading-progress-info {
    color: #eee;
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

<div class="reader-container">

    <div class="reader-navigation">

        <a href="book.php?id=<?= $book['id'] ?>" class="view-all">
            ← Вернуться к книге
        </a>

    </div>

    <div class="reader-heading">

        <h1>
            <?= htmlspecialchars($book['title']) ?>
        </h1>

        <p class="reader-author">
            <?= htmlspecialchars($book['author']) ?>
        </p>

    </div>

    <div class="reader-settings">

    <span>Размер текста:</span>

    <button type="button" id="decrease-font">
        −
    </button>

    <button type="button" id="increase-font">
        +
    </button>

    <button type="button" id="reset-font">
        Сбросить
    </button>

    <button type="button" id="theme-toggle">
    Тёмная тема
    </button>

</div>

<article class="reader-content" id="reader-content"></article>

<div class="reading-progress">

    <div class="reading-progress-info">
        <span>Прогресс чтения</span>
        <span id="reading-progress-text">0%</span>
    </div>

    <div class="reading-progress-track">
        <div id="reading-progress-bar"></div>
    </div>

</div>

<div class="reader-pagination">

    <button type="button" id="previous-page" class="search-button">
        ← Назад
    </button>

    <span id="page-info">
        Страница 1 из 1
    </span>

    <button type="button" id="next-page" class="search-button">
        Далее →
    </button>

</div>

</div>

</main>

<footer class="footer">

<div class="container footer-content">

<div class="footer-logo">ПОЛКА</div>
<p>Пространство для тех, кто любит читать</p>

    <p class="copyright">
        © 2026 Онлайн-библиотека
    </p>

</div>

</footer>

<script>

const reader = document.getElementById('reader-content');
const readerContainer = document.querySelector('.reader-container');

const decreaseButton = document.getElementById('decrease-font');
const increaseButton = document.getElementById('increase-font');
const resetButton = document.getElementById('reset-font');
const themeButton = document.getElementById('theme-toggle');

const previousButton = document.getElementById('previous-page');
const nextButton = document.getElementById('next-page');
const pageInfo = document.getElementById('page-info');

// Исходный текст книги

const fullText = <?= json_encode($book['content'], JSON_UNESCAPED_UNICODE) ?>;

// Настройки чтения

let fontSize = Number(localStorage.getItem('readerFontSize')) || 18;

let darkTheme = localStorage.getItem('readerDarkTheme') === 'true';

// Отдельный прогресс для каждого пользователя и каждой книги

const readerUserId = <?= isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 'null' ?>;

const bookId = <?= (int)$book['id'] ?>;

const progressKey = readerUserId !== null
    ? 'readerProgress_user_' + readerUserId + '_book_' + bookId
    : 'readerProgress_guest_book_' + bookId;

// Получаем сохранённую страницу

const savedPage = Number(localStorage.getItem(progressKey));

let currentPage = Number.isInteger(savedPage) && savedPage >= 0
    ? savedPage
    : 0;

let pages = [];

// Размер текста

function updateFontSize() {

    reader.style.fontSize = fontSize + 'px';

    localStorage.setItem('readerFontSize', fontSize);

    splitIntoPages();

}

updateFontSize();

// Уменьшение текста

decreaseButton.addEventListener('click', function() {

    if (fontSize > 12) {
        fontSize -= 2;
        updateFontSize();
    }

});

// Увеличение текста

increaseButton.addEventListener('click', function() {

    if (fontSize < 30) {
        fontSize += 2;
        updateFontSize();
    }

});

// Сброс размера

resetButton.addEventListener('click', function() {

    fontSize = 18;
    updateFontSize();

});

// Переключение темы

function updateTheme() {

    readerContainer.classList.toggle('dark-theme', darkTheme);

    themeButton.textContent = darkTheme
        ? 'Светлая тема'
        : 'Тёмная тема';

    localStorage.setItem('readerDarkTheme', darkTheme);

}

updateTheme();

themeButton.addEventListener('click', function() {

    darkTheme = !darkTheme;

    updateTheme();

});

// Разделение текста на страницы

function splitIntoPages() {

    const previousPage = currentPage;

    pages = [];

    const words = fullText.match(/\S+|\s+/g) || [];

    const pageElement = document.createElement('div');

    pageElement.style.position = 'absolute';
    pageElement.style.visibility = 'hidden';
    pageElement.style.width = reader.clientWidth + 'px';
    pageElement.style.fontSize = fontSize + 'px';
    pageElement.style.lineHeight = '1.9';
    pageElement.style.whiteSpace = 'pre-wrap';
    pageElement.style.overflowWrap = 'anywhere';

    document.body.appendChild(pageElement);

    let currentText = '';

    words.forEach(function(word) {

        const testText = currentText + word;

        pageElement.textContent = testText;

        if (
            pageElement.scrollHeight > reader.clientHeight &&
            currentText !== ''
        ) {

            pages.push(currentText);

            currentText = word.replace(/^[ \t]+/, '');

        } else {

            currentText = testText;

        }

    });

    if (currentText !== '') {
        pages.push(currentText);
    }

    document.body.removeChild(pageElement);

    if (pages.length === 0) {
        pages.push('');
    }

    currentPage = Math.min(previousPage, pages.length - 1);

    showPage();

}

// Отображение страницы


function showPage() {

    reader.innerHTML = pages[currentPage]
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/&lt;br\s*\/?&gt;/gi, '<br>');

    pageInfo.textContent =
        'Страница ' + (currentPage + 1) +
        ' из ' + pages.length;

    previousButton.disabled = currentPage === 0;

    nextButton.disabled = currentPage === pages.length - 1;

    // Сохраняем последнюю прочитанную страницу

    localStorage.setItem(progressKey, currentPage);

    // Рассчитываем процент прочитанного

    const progress = Math.round(
        ((currentPage + 1) / pages.length) * 100
    );

    // Обновляем полоску и процент

    document.getElementById('reading-progress-bar').style.width =
        progress + '%';

    document.getElementById('reading-progress-text').textContent =
        progress + '%';

}


// Перелистывание назад

previousButton.addEventListener('click', function() {

    if (currentPage > 0) {

        currentPage--;

        showPage();

    }

});

// Перелистывание вперёд

nextButton.addEventListener('click', function() {

    if (currentPage < pages.length - 1) {

        currentPage++;

        showPage();

    }

});


</script>

</body>
</html>
