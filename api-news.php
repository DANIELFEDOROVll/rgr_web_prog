<?php
require_once __DIR__ . '/includes/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

$method = $_SERVER['REQUEST_METHOD'];

// GET доступен всем (гость, user, admin)
if ($method === 'GET') {
    $stmt = $pdo->query('SELECT id, title, content, created_at, club FROM news ORDER BY created_at DESC, id DESC');
    $items = $stmt->fetchAll();

    echo json_encode([
        'ok' => true,
        'count' => count($items),
        'items' => $items,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// Изменяющие запросы — только для авторизованного admin + CSRF
$user = currentUser($pdo);
if (!$user) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Требуется вход в систему.'], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($user['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Недостаточно прав (нужна роль admin).'], JSON_UNESCAPED_UNICODE);
    exit;
}

$rawBody = file_get_contents('php://input');
$data = json_decode($rawBody, true);
if (!is_array($data)) {
    $data = $_POST;
}

$token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($data['csrf_token'] ?? null);
if (!verifyCsrf($token)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Неверный CSRF-токен.'], JSON_UNESCAPED_UNICODE);
    exit;
}

// Добавление записи (POST)
if ($method === 'POST' && (($data['action'] ?? 'create') === 'create')) {
    $check = validateNewsInput($data);
    if (!empty($check['errors'])) {
        http_response_code(400);
        echo json_encode([
            'ok' => false,
            'error' => 'Проверьте заполнение полей.',
            'errors' => $check['errors'],
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $clean = $check['data'];
    $stmt = $pdo->prepare(
        'INSERT INTO news (title, content, club) VALUES (:title, :content, :club)'
    );
    $stmt->execute([
        ':title' => $clean['title'],
        ':content' => $clean['content'],
        ':club' => $clean['club'],
    ]);

    $newId = (int)$pdo->lastInsertId();
    $rowStmt = $pdo->prepare('SELECT id, title, content, created_at, club FROM news WHERE id = :id');
    $rowStmt->execute([':id' => $newId]);

    http_response_code(201);
    echo json_encode([
        'ok' => true,
        'item' => $rowStmt->fetch(),
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// Удаление записи (DELETE или POST с action=delete)
if ($method === 'DELETE' || ($method === 'POST' && ($data['action'] ?? '') === 'delete')) {
    $rawId = $_GET['id'] ?? ($data['id'] ?? null);
    if ((is_int($rawId) && $rawId > 0) || (is_string($rawId) && preg_match('/^[1-9]\d*$/', $rawId))) {
        $id = (int)$rawId;
    } else {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Некорректный id.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $stmt = $pdo->prepare('DELETE FROM news WHERE id = :id');
    $stmt->execute([':id' => $id]);

    if ($stmt->rowCount() === 0) {
        http_response_code(404);
        echo json_encode(['ok' => false, 'error' => 'Запись не найдена.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    echo json_encode(['ok' => true, 'deleted_id' => $id], JSON_UNESCAPED_UNICODE);
    exit;
}

http_response_code(405);
echo json_encode(['ok' => false, 'error' => 'Метод не поддерживается.'], JSON_UNESCAPED_UNICODE);
