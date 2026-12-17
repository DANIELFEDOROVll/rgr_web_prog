<?php
require_once __DIR__ . '/includes/bootstrap.php';

header('Cache-Control: no-store');

$user = currentUser($pdo);
if ($user) {
    redirectSeeOther('profile.php');
}

$pageTitle = 'Вход';
$activePage = 'login';

$error = '';
$email = '';
$justRegistered = isset($_GET['registered']) && $_GET['registered'] === '1';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        abortWithStatus(403, 'Ошибка безопасности (403)', 'Неверный CSRF-токен.', $pdo);
    }

    $rawEmail = $_POST['email'] ?? null;
    $password = $_POST['password'] ?? null;

    if (!is_string($rawEmail) || !is_string($password)) {
        $error = 'Неверный email или пароль.';
    } else {
        $email = mb_strtolower(trim($rawEmail), 'UTF-8');

        $stmt = $pdo->prepare('SELECT id, password_hash FROM users WHERE email = :email');
        $stmt->execute([':email' => $email]);
        $row = $stmt->fetch();

        if (!$row || !password_verify($password, $row['password_hash'])) {
            $error = 'Неверный email или пароль.';
        } else {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int)$row['id'];
            redirectSeeOther('profile.php');
        }
    }
}

require __DIR__ . '/includes/header.php';
?>

<h1>Вход</h1>

<?php if ($justRegistered): ?>
    <p class="notice" role="status">Регистрация прошла успешно. Теперь войдите в систему.</p>
<?php endif; ?>

<?php if ($error !== ''): ?>
    <p class="notice" role="alert"><?= e($error) ?></p>
<?php endif; ?>

<form class="form" action="login.php" method="post" novalidate>
    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>" />
    <label>
        Email
        <input type="email" name="email" required value="<?= e($email) ?>" autocomplete="username" />
    </label>
    <label>
        Пароль
        <input type="password" name="password" required autocomplete="current-password" />
    </label>
    <button type="submit">Войти</button>
</form>

<p><a href="register.php">Создать учётную запись</a></p>

<?php require __DIR__ . '/includes/footer.php'; ?>
