<?php
require_once __DIR__ . '/includes/bootstrap.php';

$user = currentUser($pdo);
$pageTitle = 'Контакты';
$activePage = 'contacts';

$contacts = $pdo->query('SELECT id, name, email, address, working_hours FROM contacts ORDER BY id ASC')->fetchAll();

require __DIR__ . '/includes/header.php';
?>

<h1>Контакты</h1>

<?php if (empty($contacts)): ?>
    <p class="notice">Контактные данные пока не добавлены.</p>
<?php else: ?>
    <div class="grid">
        <?php foreach ($contacts as $contact): ?>
            <section class="card">
                <h2><?= e($contact['name']) ?></h2>
                <p><a href="mailto:<?= e($contact['email']) ?>"><?= e($contact['email']) ?></a></p>
                <p><?= e($contact['address']) ?></p>
                <p class="meta"><?= e($contact['working_hours']) ?></p>
            </section>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
