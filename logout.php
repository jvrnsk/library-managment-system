<?php

session_start();

// Удаление всех данных сессии

$_SESSION = [];

// Уничтожение сессии

session_destroy();

// Возвращение в каталог

header('Location: index.php');
exit;

?>
