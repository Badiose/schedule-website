<?php
// src/helpers.php
if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_strict_mode', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']),
    ]);
    session_start();
}

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

// Строгая проверка даты ГГГГ-ММ-ДД. Возвращает исходную строку или null.
function validateDate(?string $date): ?string
{
    if ($date === null) return null;
    $date = trim($date);
    if ($date === '') return null;

    $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
    $errors = DateTimeImmutable::getLastErrors();
    if (!$parsed) return null;
    if (is_array($errors) && ($errors['warning_count'] > 0 || $errors['error_count'] > 0)) return null;

    return $parsed->format('Y-m-d') === $date ? $date : null;
}

// --- CSRF ---------------------------------------------------------------
function generateCsrfToken(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrfToken(?string $token): bool
{
    if ($token === null || empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(generateCsrfToken()) . '">';
}

// Обратная совместимость со старыми вызовами.
function csrf_token(): string { return generateCsrfToken(); }
function csrf_valid(?string $token): bool { return verifyCsrfToken($token); }

// --- Сессия и роли ------------------------------------------------------
// $_SESSION['user'] = ['id' => int, 'login' => string, 'role' => 'admin'|'dispatcher']
function currentUser(): ?array
{
    if (empty($_SESSION['user'])) return null;

    // Миграция со старой сессии, где хранился только логин строкой.
    if (is_string($_SESSION['user'])) {
        global $pdo;
        if (!isset($pdo)) { unset($_SESSION['user']); return null; }
        $st = $pdo->prepare("SELECT id, login, role FROM users WHERE login=?");
        $st->execute([$_SESSION['user']]);
        $u = $st->fetch();
        if (!$u) { unset($_SESSION['user']); return null; }
        $_SESSION['user'] = [
            'id' => (int)$u['id'],
            'login' => (string)$u['login'],
            'role' => (string)$u['role'],
        ];
    }

    $u = $_SESSION['user'];
    if (!is_array($u) || !isset($u['id'], $u['login'], $u['role'])) {
        unset($_SESSION['user']);
        return null;
    }

    return [
        'id' => (int)$u['id'],
        'login' => (string)$u['login'],
        'role' => (string)$u['role'],
    ];
}

function isAuth(): bool { return currentUser() !== null; }

function userRole(): ?string
{
    $u = currentUser();
    return $u ? $u['role'] : null;
}

function hasRole(string ...$roles): bool
{
    $u = currentUser();
    if ($u === null) return false;
    return in_array($u['role'], $roles, true);
}

function abortRequest(int $code, string $message): void
{
    while (ob_get_level() > 0) { ob_end_clean(); }
    http_response_code($code);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!doctype html><html lang="ru"><head><meta charset="utf-8"><title>Ошибка</title></head>'
        . '<body style="font-family:system-ui,sans-serif;padding:3rem"><h1>' . e($message) . '</h1></body></html>';
    exit;
}

function requireRole(string ...$roles): void
{
    if (!hasRole(...$roles)) {
        abortRequest(403, 'Недостаточно прав для выполнения действия.');
    }
}

// Разрешения: админ может всё, диспетчер — только управлять заменами.
function can(string $permission): bool
{
    $u = currentUser();
    if ($u === null) return false;
    $map = [
        'admin' => ['view_admin', 'manage_replacements', 'delete_replacement'],
        'dispatcher' => ['view_admin', 'manage_replacements'],
    ];
    return in_array($permission, $map[$u['role']] ?? [], true);
}

function requirePermission(string $permission): void
{
    if (!isAuth()) {
        header('Location: index.php?page=login');
        exit;
    }
    if (!can($permission)) abortRequest(403, 'Недостаточно прав для выполнения действия.');
}

function requireAuth()
{
    if (!isAuth()) { header('Location: index.php?page=login'); exit; }
}

function weekdayName(int $d): string
{
    return [1=>'Понедельник',2=>'Вторник',3=>'Среда',4=>'Четверг',5=>'Пятница',6=>'Суббота',7=>'Воскресенье'][$d] ?? '';
}

// Время пар для колледжа (дублирует таблицу bells; 6–7 пары добавлены для полного расписания).
function bellTime(int $n): string
{
    return [
        1 => '08:30-10:05',
        2 => '10:15-11:50',
        3 => '12:50-14:25',
        4 => '14:35-16:10',
        5 => '16:15-17:40',
        6 => '17:45-19:10',
        7 => '19:20-20:45',
    ][$n] ?? '';
}

// Расписание группы на день недели с учётом замен на дату (если $date передан)
function getSchedule(PDO $pdo, int $groupId, int $weekday, ?string $date = null): array
{
    $stmt = $pdo->prepare("
        SELECT l.lesson_num, s.name AS subject, t.short_name AS teacher, r.name AS room
        FROM lessons l
        JOIN subjects s ON s.id=l.subject_id
        JOIN teachers t ON t.id=l.teacher_id
        JOIN rooms r ON r.id=l.room_id
        WHERE l.group_id=? AND l.weekday=? ORDER BY l.lesson_num");
    $stmt->execute([$groupId, $weekday]);
    $rows = $stmt->fetchAll();
    $map = [];
    foreach ($rows as $r) $map[(int)$r['lesson_num']] = $r + ['is_replacement'=>false];

    if ($date) {
        $st = $pdo->prepare("
            SELECT r.lesson_num, s.name AS subject, t.short_name AS teacher, rm.name AS room, r.comment
            FROM replacements r
            JOIN subjects s ON s.id=r.subject_id
            JOIN teachers t ON t.id=r.teacher_id
            JOIN rooms rm ON rm.id=r.room_id
            WHERE r.group_id=? AND r.date=?");
        $st->execute([$groupId, $date]);
        foreach ($st->fetchAll() as $rep) {
            $map[(int)$rep['lesson_num']] = $rep + ['is_replacement'=>true];
        }
    }
    ksort($map);
    return $map;
}
