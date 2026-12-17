<?php
require_once __DIR__ . '/includes/bootstrap.php';

$user = currentUser($pdo);
$activePage = 'catalog';

if (!isset($_GET['id']) || !is_string($_GET['id']) || !preg_match('/^[1-9]\d*$/', $_GET['id'])) {
    abortWithStatus(400, 'Некорректный запрос (400)', 'Идентификатор записи id должен быть положительным целым числом.', $pdo);
}

$id = (int)$_GET['id'];

$stmt = $pdo->prepare('SELECT id, title, content, created_at, club FROM news WHERE id = :id');
$stmt->execute([':id' => $id]);
$item = $stmt->fetch();

if (!$item) {
    abortWithStatus(404, 'Новость не найдена (404)', 'Новость с указанным идентификатором не найдена.', $pdo);
}

$savedIds = isset($_SESSION['saved_ids']) && is_array($_SESSION['saved_ids']) ? $_SESSION['saved_ids'] : [];
$isSaved = in_array($id, $savedIds, true);

$pageTitle = $item['title'];

require __DIR__ . '/includes/header.php';
?>

<p><a href="catalog.php">← Вернуться к новостям</a></p>

<article class="prose">
    <span class="tag">Кружок: <?= e($item['club']) ?></span>
    <h1><?= e($item['title']) ?></h1>
    <p class="meta">
        Опубликовано: <time datetime="<?= e($item['created_at']) ?>"><?= e(formatRuDateTime($item['created_at'])) ?></time>
    </p>
    <p><?= nl2br(e($item['content'])) ?></p>
    <p><strong>Кружок:</strong> <?= e($item['club']) ?></p>
</article>

<form action="saved.php" method="post" style="margin-top: 20px;">
    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>" />
    <input type="hidden" name="id" value="<?= (int)$item['id'] ?>" />
    <?php if ($isSaved): ?>
        <input type="hidden" name="action" value="remove" />
        <button type="submit">Убрать из избранного</button>
    <?php else: ?>
        <input type="hidden" name="action" value="add" />
        <button type="submit">Добавить в избранное</button>
    <?php endif; ?>
</form>

<?php require __DIR__ . '/includes/footer.php'; ?>
