<?php
require_once __DIR__ . '/includes/bootstrap.php';

$user = currentUser($pdo);
$pageTitle = 'Избранное';
$activePage = 'saved';

if (!isset($_SESSION['saved_ids']) || !is_array($_SESSION['saved_ids'])) {
    $_SESSION['saved_ids'] = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        abortWithStatus(403, 'Ошибка безопасности (403)', 'Неверный CSRF-токен. Список не изменён.', $pdo);
    }

    $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
    $rawId = $_POST['id'] ?? null;

    if (!is_string($rawId) || !preg_match('/^[1-9]\d*$/', $rawId)) {
        abortWithStatus(400, 'Некорректный запрос (400)', 'Неверный идентификатор записи.', $pdo);
    }
    $id = (int)$rawId;

    if ($action === 'add') {
        $check = $pdo->prepare('SELECT id FROM news WHERE id = :id');
        $check->execute([':id' => $id]);
        if ($check->fetch() && !in_array($id, $_SESSION['saved_ids'], true)) {
            $_SESSION['saved_ids'][] = $id;
        }
        redirectSeeOther('saved.php');
    }

    if ($action === 'remove') {
        $_SESSION['saved_ids'] = array_values(array_filter(
            $_SESSION['saved_ids'],
            fn($savedId) => (int)$savedId !== $id
        ));
        redirectSeeOther('saved.php');
    }

    abortWithStatus(400, 'Некорректный запрос (400)', 'Неизвестное действие.', $pdo);
}

$savedNews = [];
$savedIds = array_values(array_unique(array_map('intval', $_SESSION['saved_ids'])));

if (!empty($savedIds)) {
    $placeholders = implode(',', array_fill(0, count($savedIds), '?'));
    $stmt = $pdo->prepare("SELECT id, title, content, created_at, club FROM news WHERE id IN ($placeholders) ORDER BY created_at DESC, id DESC");
    $stmt->execute($savedIds);
    $savedNews = $stmt->fetchAll();

    // Оставляем в сессии только существующие в БД записи
    $_SESSION['saved_ids'] = array_map(fn($row) => (int)$row['id'], $savedNews);
}

require __DIR__ . '/includes/header.php';
?>

<h1>Избранное</h1>

<?php if (empty($savedNews)): ?>
    <p>Пока здесь нет сохранённых новостей.</p>
    <p><a class="button" href="catalog.php">Выбрать новости</a></p>
<?php else: ?>
    <div class="grid">
        <?php foreach ($savedNews as $item): ?>
            <article class="card">
                <span class="tag">Кружок: <?= e($item['club']) ?></span>
                <h2><a href="detail.php?id=<?= (int)$item['id'] ?>"><?= e($item['title']) ?></a></h2>
                <p><?= e(mb_strimwidth($item['content'], 0, 140, '…', 'UTF-8')) ?></p>
                <form action="saved.php" method="post">
                    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>" />
                    <input type="hidden" name="action" value="remove" />
                    <input type="hidden" name="id" value="<?= (int)$item['id'] ?>" />
                    <button type="submit">Убрать</button>
                </form>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
