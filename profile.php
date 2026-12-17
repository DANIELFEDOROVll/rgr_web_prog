<?php
require_once __DIR__ . '/includes/bootstrap.php';

header('Cache-Control: no-store');

$user = currentUser($pdo);
if (!$user) {
    redirectSeeOther('login.php');
}

$pageTitle = 'Личный профиль';
$activePage = 'profile';

require __DIR__ . '/includes/header.php';
?>

<h1>Личный профиль</h1>

<dl>
    <dt>Имя</dt>
    <dd><?= e($user['name']) ?></dd>
    <dt>Email</dt>
    <dd><?= e($user['email']) ?></dd>
    <dt>Роль</dt>
    <dd><?= $user['role'] === 'admin' ? 'Администратор (admin)' : 'Пользователь (user)' ?></dd>
</dl>

<p><a href="saved.php">Перейти в избранное</a></p>
<?php if ($user['role'] === 'admin'): ?>
    <p><a href="admin.php">Перейти в панель управления</a></p>
<?php endif; ?>

<form action="logout.php" method="post" style="margin-top: 20px;">
    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>" />
    <button type="submit">Выйти</button>
</form>

<?php require __DIR__ . '/includes/footer.php'; ?>
