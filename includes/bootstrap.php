<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config.php';

// Общие настройки проекта (меняются в одном месте)
const SITE_TITLE = 'Творческие новости';
const ALLOWED_CLUBS = ['Фото', 'Театр', 'Музыка'];
const PER_PAGE = 5;

// Безопасное экранирование вывода в HTML
function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// Генерация и получение CSRF-токена текущей сессии
function csrfToken(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Проверка CSRF-токена
function verifyCsrf($token): bool
{
    if (!is_string($token) || empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

// Текущий авторизованный пользователь (роль всегда читается актуально из БД)
function currentUser(PDO $pdo): ?array
{
    if (empty($_SESSION['user_id']) || !is_int($_SESSION['user_id'])) {
        return null;
    }

    static $cached = false;
    static $user = null;

    if ($cached) {
        return $user;
    }

    $stmt = $pdo->prepare('SELECT id, name, email, role, created_at FROM users WHERE id = :id');
    $stmt->execute([':id' => $_SESSION['user_id']]);
    $row = $stmt->fetch();

    if (!$row) {
        unset($_SESSION['user_id']);
        $user = null;
    } else {
        $user = $row;
    }

    $cached = true;
    return $user;
}

// Проверка, что кружок входит в белый список варианта
function isValidClub(string $club): bool
{
    return in_array($club, ALLOWED_CLUBS, true);
}

// Валидация полей новости (проверка типов до trim)
function validateNewsInput(array $input): array
{
    $errors = [];
    $data = [
        'title' => '',
        'content' => '',
        'club' => '',
    ];

    if (!isset($input['title']) || !is_string($input['title'])) {
        $errors['title'] = 'Заголовок должен быть строкой.';
    } else {
        $data['title'] = trim($input['title']);
        $len = mb_strlen($data['title'], 'UTF-8');
        if ($len < 3 || $len > 120) {
            $errors['title'] = 'Заголовок должен содержать от 3 до 120 символов.';
        }
    }

    if (!isset($input['content']) || !is_string($input['content'])) {
        $errors['content'] = 'Описание должно быть строкой.';
    } else {
        $data['content'] = trim($input['content']);
        $len = mb_strlen($data['content'], 'UTF-8');
        if ($len < 20 || $len > 3000) {
            $errors['content'] = 'Описание должно содержать от 20 до 3000 символов.';
        }
    }

    if (!isset($input['club']) || !is_string($input['club'])) {
        $errors['club'] = 'Кружок должен быть строкой.';
    } else {
        $data['club'] = trim($input['club']);
        if (!isValidClub($data['club'])) {
            $errors['club'] = 'Выберите кружок из списка: ' . implode(', ', ALLOWED_CLUBS) . '.';
        }
    }

    return ['data' => $data, 'errors' => $errors];
}

// Статистика: количество записей и средняя длина заголовка (п. 4)
function calculateStats(array $newsList): array
{
    $count = count($newsList);
    if ($count === 0) {
        return ['count' => 0, 'avg_title_len' => 0.0];
    }

    $totalLen = 0;
    foreach ($newsList as $item) {
        $totalLen += mb_strlen((string)$item['title'], 'UTF-8');
    }

    return [
        'count' => $count,
        'avg_title_len' => round($totalLen / $count, 1),
    ];
}

// Индивидуальная особенность варианта 3 (п. 4):
// находит кружок с наибольшим числом новостей; при равенстве возвращает все такие кружки
function findTopClubs(array $newsList): array
{
    $counts = [];
    foreach (ALLOWED_CLUBS as $clubName) {
        $counts[$clubName] = 0;
    }

    foreach ($newsList as $item) {
        $clubName = (string)($item['club'] ?? '');
        if ($clubName !== '') {
            if (!isset($counts[$clubName])) {
                $counts[$clubName] = 0;
            }
            $counts[$clubName]++;
        }
    }

    $maxCount = empty($counts) ? 0 : max($counts);
    $leaders = [];

    if ($maxCount > 0) {
        foreach ($counts as $clubName => $cnt) {
            if ($cnt === $maxCount) {
                $leaders[] = $clubName;
            }
        }
    }

    return [
        'leaders' => $leaders,
        'max_count' => $maxCount,
        'counts' => $counts,
    ];
}

// Форматирование даты создания в читаемый вид
function formatRuDateTime(string $dt): string
{
    $datePart = substr($dt, 0, 10);
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $datePart, $m)) {
        return $dt;
    }
    $months = [
        1 => 'января', 2 => 'февраля', 3 => 'марта', 4 => 'апреля',
        5 => 'мая', 6 => 'июня', 7 => 'июля', 8 => 'августа',
        9 => 'сентября', 10 => 'октября', 11 => 'ноября', 12 => 'декабря',
    ];
    $monthName = $months[(int)$m[2]] ?? $m[2];
    return (int)$m[3] . ' ' . $monthName . ' ' . $m[1];
}

// Редирект 303 See Other (PRG)
function redirectSeeOther(string $url): void
{
    header('Location: ' . $url, true, 303);
    exit;
}

// Вывод страницы ошибки с нужным HTTP-статусом
function abortWithStatus(int $status, string $title, string $message, PDO $pdo): void
{
    http_response_code($status);
    $pageTitle = $title;
    $activePage = '';
    $user = currentUser($pdo);
    require __DIR__ . '/header.php';
    echo '<h1>' . e($title) . '</h1>';
    echo '<p class="notice">' . e($message) . '</p>';
    echo '<p><a href="catalog.php">Вернуться к новостям</a></p>';
    require __DIR__ . '/footer.php';
    exit;
}
