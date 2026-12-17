<?php
require_once __DIR__ . '/includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    abortWithStatus(405, 'Метод не поддерживается (405)', 'Выход выполняется только через POST-запрос.', $pdo);
}

if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
    abortWithStatus(403, 'Ошибка безопасности (403)', 'Неверный CSRF-токен.', $pdo);
}

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
}
session_destroy();

redirectSeeOther('login.php');
