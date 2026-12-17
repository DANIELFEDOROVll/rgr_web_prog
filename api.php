<?php
require_once __DIR__ . '/includes/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

try {
    $rows = $pdo->query('SELECT id, title, content, created_at, club FROM news ORDER BY created_at DESC, id DESC')->fetchAll();
    echo json_encode([
        'ok' => true,
        'site' => SITE_TITLE,
        'count' => count($rows),
        'items' => $rows,
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
} catch (Throwable $ex) {
    http_response_code(500);
    echo json_encode([
        'ok' => false,
        'error' => 'Ошибка чтения данных из базы.',
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
}
