<?php
// src/helpers.php
if (session_status() !== PHP_SESSION_ACTIVE) {
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_strict_mode', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => $https,
    ]);
    session_start();
}

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

// Текущий пользователь. Роль берётся из БД (при первом обращении к старой сессии),
// поэтому смена роли в БД сразу же действует на авторизованного пользователя.
function currentUser(): ?array
{
    global $pdo;
    if (empty($_SESSION['user'])) return null;

    if (empty($_SESSION['user_role'])) {
        if (!isset($pdo)) return null;
        $st = $pdo->prepare("SELECT login, role FROM users WHERE login=?");
        $st->execute([$_SESSION['user']]);
        $u = $st->fetch();
        if (!$u) {
            unset($_SESSION['user'], $_SESSION['user_role']);
            return null;
        }
        $_SESSION['user_role'] = $u['role'];
        return $u;
    }

    return ['login' => $_SESSION['user'], 'role' => $_SESSION['user_role']];
}

function isAuth(): bool { return currentUser() !== null; }

function userRole(): ?string
{
    $u = currentUser();
    return $u ? (string)$u['role'] : null;
}

// Разрешения по ролям: админ может всё, диспетчер — управлять заменами, но не удалять.
function can(string $permission): bool
{
    $role = userRole();
    if ($role === null) return false;
    $map = [
        'admin' => ['view_admin', 'manage_replacements', 'delete_replacement'],
        'dispatcher' => ['view_admin', 'manage_replacements'],
    ];
    return in_array($permission, $map[$role] ?? [], true);
}

function hasRole($roles): bool
{
    $role = userRole();
    if ($role === null) return false;
    return in_array($role, (array)$roles, true);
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

function requireRole($roles): void
{
    if (!hasRole($roles)) abortRequest(403, 'Недостаточно прав для выполнения действия.');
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

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_valid(?string $token): bool
{
    return is_string($token)
        && !empty($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function weekdayName(int $d): string
{
    return [1=>'Понедельник',2=>'Вторник',3=>'Среда',4=>'Четверг',5=>'Пятница',6=>'Суббота'][$d] ?? '';
}

// Время пар для колледжа (таблица bells в БД, дублирование в app.js для демо-режима)
function bellTime(int $n): string
{
    return [1=>'08:30-10:05',2=>'10:15-11:50',3=>'12:50-14:25',4=>'14:35-16:10',5=>'16:15-17:40'][$n] ?? '';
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
