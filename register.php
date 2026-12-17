<?php
require_once __DIR__ . '/includes/bootstrap.php';

header('Cache-Control: no-store');

$user = currentUser($pdo);
if ($user) {
    redirectSeeOther('profile.php');
}

$pageTitle = 'Регистрация';
$activePage = 'login';

$errors = [];
$name = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        abortWithStatus(403, 'Ошибка безопасности (403)', 'Неверный CSRF-токен.', $pdo);
    }

    if (!is_string($_POST['name'] ?? null)) {
        $errors[] = 'Имя должно быть строкой.';
    } else {
        $name = trim($_POST['name']);
        $nameLen = mb_strlen($name, 'UTF-8');
        if ($nameLen < 2 || $nameLen > 80) {
            $errors[] = 'Имя должно содержать от 2 до 80 символов.';
        }
    }

    if (!is_string($_POST['email'] ?? null)) {
        $errors[] = 'Email должен быть строкой.';
    } else {
        $email = mb_strtolower(trim($_POST['email']), 'UTF-8');
        if (strlen($email) > 191 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Укажите корректный адрес электронной почты.';
        }
    }

    $password = $_POST['password'] ?? null;
    $confirmation = $_POST['confirmation'] ?? null;

    if (!is_string($password) || !is_string($confirmation)) {
        $errors[] = 'Пароль должен быть строкой.';
    } else {
        $bytes = strlen($password);
        if ($bytes < 12 || $bytes > 72) {
            $errors[] = 'Длина пароля должна быть от 12 до 72 байт.';
        }
        if ($password !== $confirmation) {
            $errors[] = 'Пароль и его повтор не совпадают.';
        }
    }

    if (empty($errors)) {
        $check = $pdo->prepare('SELECT id FROM users WHERE email = :email');
        $check->execute([':email' => $email]);
        if ($check->fetch()) {
            $errors[] = 'Пользователь с таким email уже зарегистрирован.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);

            try {
                $stmt = $pdo->prepare(
                    'INSERT INTO users (name, email, password_hash, role) VALUES (:name, :email, :hash, :role)'
                );
                $stmt->execute([
                    ':name' => $name,
                    ':email' => $email,
                    ':hash' => $hash,
                    ':role' => 'user',
                ]);
                redirectSeeOther('login.php?registered=1');
            } catch (PDOException $ex) {
                if ($ex->getCode() === '23000') {
                    $errors[] = 'Пользователь с таким email уже зарегистрирован.';
                } else {
                    throw $ex;
                }
            }
        }
    }
}

require __DIR__ . '/includes/header.php';
?>

<h1>Регистрация</h1>

<?php if (!empty($errors)): ?>
    <div class="notice" role="alert">
        <ul>
            <?php foreach ($errors as $err): ?>
                <li><?= e($err) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form class="form" action="register.php" method="post" novalidate>
    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>" />
    <label>
        Имя
        <input name="name" required minlength="2" maxlength="80" value="<?= e($name) ?>" autocomplete="name" />
    </label>
    <label>
        Email
        <input name="email" type="email" required maxlength="191" value="<?= e($email) ?>" autocomplete="email" />
        <small>Email используется для входа.</small>
    </label>
    <label>
        Пароль
        <input name="password" type="password" required autocomplete="new-password" aria-describedby="password-hint" />
    </label>
    <p id="password-hint" class="meta">От 12 до 72 байт. Например: латинские буквы и цифры.</p>
    <label>
        Повтор пароля
        <input name="confirmation" type="password" required autocomplete="new-password" />
    </label>
    <button type="submit">Зарегистрироваться</button>
</form>

<p><a href="login.php">Уже есть учётная запись</a></p>

<?php require __DIR__ . '/includes/footer.php'; ?>
