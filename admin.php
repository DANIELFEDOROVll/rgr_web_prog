<?php
require_once __DIR__ . '/includes/bootstrap.php';

header('Cache-Control: no-store');

// Проверка авторизации и роли admin до вывода HTML
$user = currentUser($pdo);
if (!$user) {
    redirectSeeOther('login.php');
}
if ($user['role'] !== 'admin') {
    abortWithStatus(403, 'Доступ запрещён (403)', 'Управление новостями доступно только администратору.', $pdo);
}

$pageTitle = 'Управление новостями';
$activePage = 'admin';

$errors = [];
$formMode = 'create';
$editId = null;
$formData = [
    'title' => '',
    'content' => '',
    'club' => 'Театр',
];

$flashMap = [
    'created' => 'Новость успешно опубликована.',
    'updated' => 'Изменения сохранены.',
    'deleted' => 'Новость удалена.',
    'not_found' => 'Запись не найдена или уже была удалена.',
];
$statusKey = isset($_GET['status']) && is_string($_GET['status']) ? $_GET['status'] : '';
$flashMessage = $flashMap[$statusKey] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        abortWithStatus(403, 'Ошибка безопасности (403)', 'Недействительный CSRF-токен. Обновите страницу и повторите действие.', $pdo);
    }

    $action = isset($_POST['action']) && is_string($_POST['action']) ? $_POST['action'] : '';

    if ($action === 'create') {
        $result = validateNewsInput($_POST);
        $formData = $result['data'];
        $errors = $result['errors'];

        if (empty($errors)) {
            $stmt = $pdo->prepare(
                'INSERT INTO news (title, content, club) VALUES (:title, :content, :club)'
            );
            $stmt->execute([
                ':title' => $formData['title'],
                ':content' => $formData['content'],
                ':club' => $formData['club'],
            ]);
            redirectSeeOther('admin.php?status=created');
        }
    } elseif ($action === 'update') {
        $formMode = 'update';
        if (!isset($_POST['id']) || !is_string($_POST['id']) || !preg_match('/^[1-9]\d*$/', $_POST['id'])) {
            abortWithStatus(400, 'Некорректный запрос (400)', 'Неверный id для редактирования.', $pdo);
        }
        $editId = (int)$_POST['id'];

        $existsStmt = $pdo->prepare('SELECT id FROM news WHERE id = :id');
        $existsStmt->execute([':id' => $editId]);
        if (!$existsStmt->fetch()) {
            abortWithStatus(404, 'Запись не найдена (404)', 'Редактируемая новость не существует.', $pdo);
        }

        $result = validateNewsInput($_POST);
        $formData = $result['data'];
        $errors = $result['errors'];

        if (empty($errors)) {
            $stmt = $pdo->prepare(
                'UPDATE news SET title = :title, content = :content, club = :club WHERE id = :id'
            );
            $stmt->execute([
                ':title' => $formData['title'],
                ':content' => $formData['content'],
                ':club' => $formData['club'],
                ':id' => $editId,
            ]);
            redirectSeeOther('admin.php?status=updated');
        }
    } elseif ($action === 'delete') {
        if (!isset($_POST['id']) || !is_string($_POST['id']) || !preg_match('/^[1-9]\d*$/', $_POST['id'])) {
            abortWithStatus(400, 'Некорректный запрос (400)', 'Неверный id для удаления.', $pdo);
        }
        $deleteId = (int)$_POST['id'];

        $stmt = $pdo->prepare('DELETE FROM news WHERE id = :id');
        $stmt->execute([':id' => $deleteId]);

        if ($stmt->rowCount() === 0) {
            redirectSeeOther('admin.php?status=not_found');
        }
        redirectSeeOther('admin.php?status=deleted');
    } else {
        abortWithStatus(400, 'Некорректный запрос (400)', 'Неизвестное действие формы.', $pdo);
    }
} elseif (isset($_GET['edit'])) {
    if (!is_string($_GET['edit']) || !preg_match('/^[1-9]\d*$/', $_GET['edit'])) {
        abortWithStatus(400, 'Некорректный запрос (400)', 'Параметр edit должен быть положительным целым числом.', $pdo);
    }
    $editId = (int)$_GET['edit'];
    $stmt = $pdo->prepare('SELECT id, title, content, club FROM news WHERE id = :id');
    $stmt->execute([':id' => $editId]);
    $row = $stmt->fetch();

    if (!$row) {
        abortWithStatus(404, 'Запись не найдена (404)', 'Новость для редактирования не найдена.', $pdo);
    }

    $formMode = 'update';
    $formData = [
        'title' => $row['title'],
        'content' => $row['content'],
        'club' => $row['club'],
    ];
}

$newsList = $pdo->query('SELECT id, title, club, created_at FROM news ORDER BY created_at DESC, id DESC')->fetchAll();

require __DIR__ . '/includes/header.php';
?>

<h1>Управление новостями</h1>

<?php if ($flashMessage !== ''): ?>
    <p class="notice" role="status"><?= e($flashMessage) ?></p>
<?php endif; ?>

<?php if (!empty($errors)): ?>
    <div class="notice" role="alert">
        <strong>Исправьте ошибки в форме:</strong>
        <ul>
            <?php foreach ($errors as $msg): ?>
                <li><?= e($msg) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<h2><?= $formMode === 'update' ? 'Редактировать новость #' . $editId : 'Добавить новость' ?></h2>

<form class="form" action="admin.php" method="post" novalidate>
    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>" />
    <input type="hidden" name="action" value="<?= e($formMode) ?>" />
    <?php if ($formMode === 'update' && $editId !== null): ?>
        <input type="hidden" name="id" value="<?= $editId ?>" />
    <?php endif; ?>

    <label>
        Заголовок (3–120 символов)
        <input name="title" required minlength="3" maxlength="120" value="<?= e($formData['title']) ?>" />
        <?php if (isset($errors['title'])): ?>
            <small><?= e($errors['title']) ?></small>
        <?php endif; ?>
    </label>

    <label>
        Текст новости (20–3000 символов)
        <textarea name="content" required minlength="20" maxlength="3000"><?= e($formData['content']) ?></textarea>
        <?php if (isset($errors['content'])): ?>
            <small><?= e($errors['content']) ?></small>
        <?php endif; ?>
    </label>

    <label>
        Кружок
        <select name="club" required>
            <?php foreach (ALLOWED_CLUBS as $clubOption): ?>
                <option value="<?= e($clubOption) ?>"<?= $formData['club'] === $clubOption ? ' selected' : '' ?>><?= e($clubOption) ?></option>
            <?php endforeach; ?>
        </select>
        <?php if (isset($errors['club'])): ?>
            <small><?= e($errors['club']) ?></small>
        <?php endif; ?>
    </label>

    <div class="actions">
        <button type="submit"><?= $formMode === 'update' ? 'Сохранить изменения' : 'Опубликовать новость' ?></button>
        <?php if ($formMode === 'update'): ?>
            <a class="button" href="admin.php">Отмена</a>
        <?php endif; ?>
    </div>
</form>

<h2>Список новостей (<?= count($newsList) ?>)</h2>
<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th scope="col">ID</th>
                <th scope="col">Заголовок</th>
                <th scope="col">Кружок</th>
                <th scope="col">Действия</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($newsList as $item): ?>
                <tr>
                    <td><?= (int)$item['id'] ?></td>
                    <td><a href="detail.php?id=<?= (int)$item['id'] ?>"><?= e($item['title']) ?></a></td>
                    <td><?= e($item['club']) ?></td>
                    <td class="actions">
                        <a href="admin.php?edit=<?= (int)$item['id'] ?>">Редактировать</a>
                        <form action="admin.php" method="post" data-title="<?= e($item['title']) ?>" onsubmit="return confirm('Удалить новость «' + this.dataset.title + '»?');">
                            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>" />
                            <input type="hidden" name="action" value="delete" />
                            <input type="hidden" name="id" value="<?= (int)$item['id'] ?>" />
                            <button type="submit">Удалить</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
