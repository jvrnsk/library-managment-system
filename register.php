
<?php

require_once 'config/database.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $login = trim($_POST['login'] ?? '');
    $password = $_POST['password'] ?? '';
    $passwordConfirm = $_POST['password_confirm'] ?? '';

    // Проверка заполнения полей

    if ($login === '' || $password === '' || $passwordConfirm === '') {

        $error = 'Заполните все поля.';

    } elseif (mb_strlen($login) < 3) {

        $error = 'Логин должен содержать не менее 3 символов.';

    } elseif (strlen($password) < 8) {

        $error = 'Пароль должен содержать не менее 8 символов.';

    } elseif ($password !== $passwordConfirm) {

        $error = 'Пароли не совпадают.';

    } else {

        // Проверка существования логина

        $stmt = $pdo->prepare(
            "SELECT id FROM users WHERE login = :login"
        );

        $stmt->execute([
            'login' => $login
        ]);

        if ($stmt->fetch()) {

            $error = 'Пользователь с таким логином уже существует.';

        } else {

            // Защищённое хеширование пароля

            $hashedPassword = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            // Добавление нового пользователя

            $stmt = $pdo->prepare(
                "INSERT INTO users (login, password, role)
                 VALUES (:login, :password, 'user')"
            );

            $stmt->execute([
                'login' => $login,
                'password' => $hashedPassword
            ]);

            $success = 'Регистрация успешно завершена!';
        }
    }
}

?>

<!DOCTYPE html>
<html lang="ru">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Регистрация — ПОЛКА</title>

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
            <a href="login.php" class="navigation-link">Войти</a>
        </nav>

    </div>

</header>

<main>

<section class="catalog">

    <div class="container">

        <div class="featured-book">

            <div class="featured-content">

                <p class="eyebrow">НОВЫЙ АККАУНТ</p>

                <h2>Регистрация</h2>

                <p class="featured-description">
                    Создайте аккаунт, чтобы оставлять отзывы,
                    оценивать книги и собирать свою личную книжную коллекцию.
                </p>

                <?php if ($error !== ''): ?>

                    <p style="color: #b33;">
                        <?= htmlspecialchars($error) ?>
                    </p>

                <?php endif; ?>

                <?php if ($success !== ''): ?>

                    <p style="color: #47734b;">
                        <?= htmlspecialchars($success) ?>
                    </p>

                    <p>
                        Теперь можно перейти к
                        <a href="login.php">авторизации</a>.
                    </p>

                <?php else: ?>

                    <form method="POST">

                        <p>
                            <label for="login">Логин</label>
                        </p>

                        <input
                            type="text"
                            name="login"
                            id="login"
                            minlength="3"
                            required
                            value="<?= htmlspecialchars($login ?? '') ?>"
                            placeholder="Придумайте логин"
                        >

                        <p>
                            <label for="password">Пароль</label>
                        </p>

                        <input
                            type="password"
                            name="password"
                            id="password"
                            minlength="8"
                            required
                            placeholder="Не менее 8 символов"
                        >

                        <p>
                            <label for="password_confirm">
                                Повторите пароль
                            </label>
                        </p>

                        <input
                            type="password"
                            name="password_confirm"
                            id="password_confirm"
                            minlength="8"
                            required
                            placeholder="Повторите пароль"
                        >

                        <br><br>

                        <button type="submit" class="search-button">
                            Зарегистрироваться
                        </button>

                    </form>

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
            © 2026 ПОЛКА
        </p>

    </div>

</footer>

</body>
</html>
