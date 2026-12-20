<?php
// api/schedule.php — JSON для клиентских интеграций.
require __DIR__ . '/../../src/db.php';
require __DIR__ . '/../../src/helpers.php';
require __DIR__ . '/../../src/api.php';

$groupId = filter_var($_GET['group_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($groupId === false || $groupId === null) {
    jsonError('Параметр group_id обязателен.', 400, 'invalid_group_id');
}
$groupId = (int)$groupId;

$date = validateDate($_GET['date'] ?? null);
if ($date === null) {
    jsonError('Некорректная дата. Используйте формат ГГГГ-ММ-ДД.', 400, 'invalid_date');
}

try {
    $st = $pdo->prepare('SELECT 1 FROM groups_tbl WHERE id=? LIMIT 1');
    $st->execute([$groupId]);
    if (!$st->fetchColumn()) {
        jsonError('Группа не найдена.', 404, 'group_not_found');
    }

    $weekday = (int)date('N', strtotime($date)); // 1-7, где 7 — воскресенье
    $lessons = $weekday === 7 ? [] : array_values(getSchedule($pdo, $groupId, $weekday, $date));

    jsonResponse([
        'ok' => true,
        'group_id' => $groupId,
        'date' => $date,
        'weekday' => $weekday,
        'lessons' => $lessons,
    ]);
} catch (Throwable $e) {
    error_log('API schedule failed: ' . $e->getMessage());
    jsonError('Не удалось получить расписание.', 500, 'db_error');
}
