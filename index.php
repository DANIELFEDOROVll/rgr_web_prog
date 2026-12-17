<?php
require_once __DIR__ . '/includes/bootstrap.php';

$user = currentUser($pdo);
$pageTitle = 'Главная';
$activePage = 'index';

$allNews = $pdo->query('SELECT id, title, content, created_at, club FROM news ORDER BY created_at DESC, id DESC')->fetchAll();
$latestNews = array_slice($allNews, 0, 3);
$stats = calculateStats($allNews);
$topClubs = findTopClubs($allNews);

require __DIR__ . '/includes/header.php';
?>

<section class="hero">
    <h1><?= e(SITE_TITLE) ?></h1>
    <p>Премьеры театральной студии, фотовыставки и концерты студенческих кружков.</p>
    <a class="button" href="catalog.php">Открыть ленту новостей</a>
</section>

<section class="notice" aria-label="Статистика ленты">
    <strong>Статистика:</strong>
    всего новостей — <strong><?= $stats['count'] ?></strong>,
    средняя длина заголовка — <strong><?= $stats['avg_title_len'] ?></strong> симв.
    <br />
    <strong>Самый активный кружок:</strong>
    <?php if (empty($topClubs['leaders'])): ?>
        пока нет публикаций.
    <?php else: ?>
        <strong><?= e(implode(', ', $topClubs['leaders'])) ?></strong>
        (новостей: <?= (int)$topClubs['max_count'] ?>).
        <small>
            Распределение:
            <?php
            $parts = [];
            foreach ($topClubs['counts'] as $cName => $cVal) {
                $parts[] = $cName . ' — ' . $cVal;
            }
            echo e(implode(' · ', $parts));
            ?>
        </small>
    <?php endif; ?>
</section>

<h2>Последние обновления</h2>
<?php if (empty($latestNews)): ?>
    <p>Новостей пока нет.</p>
<?php else: ?>
    <div class="grid">
        <?php foreach ($latestNews as $item): ?>
            <article class="card">
                <span class="tag">Кружок: <?= e($item['club']) ?></span>
                <h2><a href="detail.php?id=<?= (int)$item['id'] ?>"><?= e($item['title']) ?></a></h2>
                <p class="meta"><time datetime="<?= e($item['created_at']) ?>"><?= e(formatRuDateTime($item['created_at'])) ?></time></p>
                <p><?= e(mb_strimwidth($item['content'], 0, 160, '…', 'UTF-8')) ?></p>
                <a href="detail.php?id=<?= (int)$item['id'] ?>">Читать новость</a>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<h2>О проекте</h2>
<p><?= e(SITE_TITLE) ?> — студенческая лента событий творческих кружков (Фото, Театр, Музыка) с поиском, фильтрацией и избранным.</p>

<?php require __DIR__ . '/includes/footer.php'; ?>
