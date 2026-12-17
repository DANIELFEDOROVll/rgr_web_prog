<?php
require_once __DIR__ . '/includes/bootstrap.php';

$user = currentUser($pdo);
$pageTitle = 'Новости';
$activePage = 'catalog';

// 1. Проверка GET-параметров до trim()
$q = '';
if (isset($_GET['q'])) {
    if (!is_string($_GET['q'])) {
        abortWithStatus(400, 'Некорректный запрос (400)', 'Параметр поиска q должен быть строкой.', $pdo);
    }
    $q = trim($_GET['q']);
    if (mb_strlen($q, 'UTF-8') > 100) {
        abortWithStatus(400, 'Некорректный запрос (400)', 'Поисковый запрос не может быть длиннее 100 символов.', $pdo);
    }
}

$club = '';
if (isset($_GET['club'])) {
    if (!is_string($_GET['club'])) {
        abortWithStatus(400, 'Некорректный запрос (400)', 'Параметр club должен быть строкой.', $pdo);
    }
    $club = trim($_GET['club']);
    if ($club !== '' && !isValidClub($club)) {
        abortWithStatus(400, 'Некорректный запрос (400)', 'Недопустимое значение фильтра club.', $pdo);
    }
}

// Белый список сортировки
$sortWhitelist = [
    'new' => 'created_at DESC, id DESC',
    'old' => 'created_at ASC, id ASC',
    'title' => 'title ASC, id ASC',
];

$sort = 'new';
if (isset($_GET['sort'])) {
    if (!is_string($_GET['sort']) || !array_key_exists($_GET['sort'], $sortWhitelist)) {
        abortWithStatus(400, 'Некорректный запрос (400)', 'Недопустимый параметр сортировки sort.', $pdo);
    }
    $sort = $_GET['sort'];
}

$page = 1;
if (isset($_GET['page'])) {
    if (!is_string($_GET['page']) || !preg_match('/^[1-9]\d*$/', $_GET['page'])) {
        abortWithStatus(400, 'Некорректный запрос (400)', 'Параметр page должен быть целым числом больше 0.', $pdo);
    }
    $page = (int)$_GET['page'];
}

// 2. Условия фильтрации (пересечение q и club)
$where = [];
$params = [];

if ($q !== '') {
    $where[] = 'title LIKE :q';
    $params[':q'] = '%' . $q . '%';
}

if ($club !== '') {
    $where[] = 'club = :club';
    $params[':club'] = $club;
}

$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

// 3. Подсчёт общего количества записей с теми же фильтрами
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM news {$whereSql}");
foreach ($params as $key => $val) {
    $countStmt->bindValue($key, $val, PDO::PARAM_STR);
}
$countStmt->execute();
$totalItems = (int)$countStmt->fetchColumn();

$totalPages = $totalItems > 0 ? (int)ceil($totalItems / PER_PAGE) : 0;
if ($totalPages > 0 && $page > $totalPages) {
    $page = $totalPages;
}

$offset = ($page - 1) * PER_PAGE;

// 4. Выборка текущей страницы (LIMIT и OFFSET — строго INT)
$orderBySql = $sortWhitelist[$sort];
$sql = "SELECT id, title, content, created_at, club
        FROM news
        {$whereSql}
        ORDER BY {$orderBySql}
        LIMIT :limit OFFSET :offset";

$stmt = $pdo->prepare($sql);
foreach ($params as $key => $val) {
    $stmt->bindValue($key, $val, PDO::PARAM_STR);
}
$stmt->bindValue(':limit', PER_PAGE, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$newsList = $stmt->fetchAll();

// Сборка ссылок пагинации с сохранением q, club, sort
$buildPageUrl = function (int $targetPage) use ($q, $club, $sort): string {
    $query = ['page' => $targetPage];
    if ($q !== '') {
        $query['q'] = $q;
    }
    if ($club !== '') {
        $query['club'] = $club;
    }
    if ($sort !== 'new') {
        $query['sort'] = $sort;
    }
    return 'catalog.php?' . http_build_query($query);
};

require __DIR__ . '/includes/header.php';
?>

<h1>Новости кружков</h1>

<form class="filters" action="catalog.php" method="get">
    <label>
        Поиск по заголовку
        <input type="search" name="q" maxlength="100" value="<?= e($q) ?>" placeholder="Например: Фестиваль или концерт" />
    </label>
    <label>
        Кружок
        <select name="club">
            <option value="">Все кружки</option>
            <?php foreach (ALLOWED_CLUBS as $clubOption): ?>
                <option value="<?= e($clubOption) ?>"<?= $club === $clubOption ? ' selected' : '' ?>><?= e($clubOption) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>
        Сортировка
        <select name="sort">
            <option value="new"<?= $sort === 'new' ? ' selected' : '' ?>>Сначала новые</option>
            <option value="old"<?= $sort === 'old' ? ' selected' : '' ?>>Сначала старые</option>
            <option value="title"<?= $sort === 'title' ? ' selected' : '' ?>>По названию (А–Я)</option>
        </select>
    </label>
    <button type="submit">Найти</button>
    <?php if ($q !== '' || $club !== '' || $sort !== 'new'): ?>
        <a class="button" href="catalog.php">Сбросить</a>
    <?php endif; ?>
</form>

<div class="actions" style="align-items: center; margin-bottom: 16px;">
    <p class="meta" id="search-note" style="margin: 0;">
        Найдено новостей: <?= $totalItems ?>.
        <span id="visible-counter"></span>
    </p>
    <button type="button" id="toggle-desc-btn">Скрыть описания</button>
</div>

<?php if (empty($newsList)): ?>
    <p class="notice">Ничего не найдено. Попробуйте изменить запрос или выбрать другой кружок.</p>
<?php else: ?>
    <div class="grid" id="catalog-grid">
        <?php foreach ($newsList as $item): ?>
            <article class="card">
                <span class="tag">Кружок: <?= e($item['club']) ?></span>
                <h2><a href="detail.php?id=<?= (int)$item['id'] ?>"><?= e($item['title']) ?></a></h2>
                <p class="meta"><time datetime="<?= e($item['created_at']) ?>"><?= e(formatRuDateTime($item['created_at'])) ?></time></p>
                <p class="card-desc"><?= e(mb_strimwidth($item['content'], 0, 180, '…', 'UTF-8')) ?></p>
                <a href="detail.php?id=<?= (int)$item['id'] ?>">Читать новость</a>
            </article>
        <?php endforeach; ?>
    </div>

    <nav aria-label="Пагинация" style="margin-top: 24px;">
        <?php if ($page > 1): ?>
            <a href="<?= e($buildPageUrl($page - 1)) ?>">← Предыдущая</a>
        <?php endif; ?>

        <?php for ($p = 1; $p <= $totalPages; $p++): ?>
            <?php if ($p === $page): ?>
                <span aria-current="page"><strong>Страница <?= $p ?> из <?= $totalPages ?></strong></span>
            <?php else: ?>
                <a href="<?= e($buildPageUrl($p)) ?>"><?= $p ?></a>
            <?php endif; ?>
        <?php endfor; ?>

        <?php if ($page < $totalPages): ?>
            <a href="<?= e($buildPageUrl($page + 1)) ?>">Следующая →</a>
        <?php endif; ?>
    </nav>
<?php endif; ?>

<script src="catalog.js" defer></script>

<?php require __DIR__ . '/includes/footer.php'; ?>
