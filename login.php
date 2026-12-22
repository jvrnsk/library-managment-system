
<?php

session_start();

require_once 'config/database.php';

$error = '';
$login = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $login = trim($_POST['login'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($login === '' || $password === '') {

        $error = 'Заполните все поля.';

    } else {

        // Поиск пользователя в базе данных

        $stmt = $pdo->prepare(
            "SELECT id, login, password, role
             FROM users
             WHERE login = :login"
        );

        $stmt->execute([
            'login' => $login
        ]);

        $user = $stmt->fetch();

        // Проверка существования пользователя и пароля

        if ($user && password_verify($password, $user['password'])) {

            // Создание сессии пользователя

            session_regenerate_id(true);

            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_login'] = $user['login'];
            $_SESSION['user_role'] = $user['role'];

            header('Location: index.php');
            exit;

        } else {

            $error = 'Неверный логин или пароль.';

        }
    }
}

?>

<!DOCTYPE html>
<html lang="ru">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Вход — ПОЛКА</title>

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
            <a href="index.php" class="navigation-link">Каталог</a>
            <a href="register.php" class="registration-button">Регистрация</a>
        </nav>

    </div>

</header>

<main>

<section class="catalog">

    <div class="container">

        <div class="featured-book">

            <div class="featured-content">

                <p class="eyebrow">С ВОЗВРАЩЕНИЕМ</p>

                <h2>Вход в аккаунт</h2>

                <p class="featured-description">
                    Войдите, чтобы оценивать книги, оставлять отзывы
                    и собирать свою личную книжную коллекцию.
                </p>

                <?php if ($error !== ''): ?>

                    <p style="color: #b33;">
                        <?= htmlspecialchars($error) ?>
                    </p>

                <?php endif; ?>

                <form method="POST">

                    <p>
                        <label for="login">Логин</label>
                    </p>

                    <input
                        type="text"
                        name="login"
                        id="login"
                        required
                        value="<?= htmlspecialchars($login) ?>"
                        placeholder="Введите логин"
                    >

                    <p>
                        <label for="password">Пароль</label>
                    </p>

                    <input
                        type="password"
                        name="password"
                        id="password"
                        required
                        placeholder="Введите пароль"
                    >

                    <br><br>

                    <button type="submit" class="search-button">
                        Войти
                    </button>

                </form>

                <p>
                    Ещё нет аккаунта?
                    <a href="register.php">Зарегистрироваться</a>
                </p>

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
            © 2026 ПОЛКА
        </p>

    </div>

</footer>

</body>
</html>
