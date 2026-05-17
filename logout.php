<?php
session_start();

// Очищаем все переменные сессии
$_SESSION = array();

// Удаляем cookie сессии
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time()-3600, '/');
}

// Разрушаем сессию
session_destroy();

// Перенаправляем на главную страницу (неавторизованный пользователь увидит кнопку "Войти")
header('Location: /urst/index.php');
exit();
?>