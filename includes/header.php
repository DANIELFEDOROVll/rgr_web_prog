<?php
$pageTitle = $pageTitle ?? SITE_TITLE;
$activePage = $activePage ?? '';
$savedCount = isset($_SESSION['saved_ids']) && is_array($_SESSION['saved_ids'])
    ? count($_SESSION['saved_ids'])
    : 0;
?>
<!doctype html>
<html lang="ru">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <title><?= e($pageTitle) ?> — <?= e(SITE_TITLE) ?></title>
        <link rel="stylesheet" href="styles.css" />
    </head>
    <body>
        <a class="skip" href="#main">К содержимому</a>
        <header>
            <a class="brand" href="index.php"><?= e(SITE_TITLE) ?></a>
            <nav aria-label="Основная навигация">
                <a href="index.php"<?= $activePage === 'index' ? ' aria-current="page"' : '' ?>>Главная</a>
                <a href="catalog.php"<?= $activePage === 'catalog' ? ' aria-current="page"' : '' ?>>Новости</a>
                <a href="api-app.php"<?= $activePage === 'api-app' ? ' aria-current="page"' : '' ?>>API-лента</a>
                <a href="contacts.php"<?= $activePage === 'contacts' ? ' aria-current="page"' : '' ?>>Контакты</a>
                <a href="saved.php"<?= $activePage === 'saved' ? ' aria-current="page"' : '' ?>>Избранное<?= $savedCount > 0 ? ' (' . $savedCount . ')' : '' ?></a>
                <?php if (!empty($user)): ?>
                    <a href="profile.php"<?= $activePage === 'profile' ? ' aria-current="page"' : '' ?>>Профиль (<?= e($user['name']) ?>)</a>
                <?php else: ?>
                    <a href="login.php"<?= $activePage === 'login' ? ' aria-current="page"' : '' ?>>Вход</a>
                <?php endif; ?>
                <?php if (!empty($user) && $user['role'] === 'admin'): ?>
                    <a href="admin.php"<?= $activePage === 'admin' ? ' aria-current="page"' : '' ?>>Управление</a>
                <?php endif; ?>
            </nav>
        </header>
        <main class="guide" id="main">
