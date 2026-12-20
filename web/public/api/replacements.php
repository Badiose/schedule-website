<?php
require __DIR__ . '/../../src/db.php';
require __DIR__ . '/../../src/helpers.php';
require __DIR__ . '/../../src/api_helpers.php';

$date = validateDate($_GET['date'] ?? null);
if ($date === null) {
    jsonError('Некорректная дата. Используйте формат ГГГГ-ММ-ДД.', 400, 'invalid_date');
}

try {
    $st = $pdo->prepare("SELECT g.name AS grp, r.lesson_num, s.name AS subject, t.short_name AS teacher, rm.name AS room, r.comment
      FROM replacements r
      JOIN groups_tbl g ON g.id=r.group_id
      JOIN subjects s ON s.id=r.subject_id
      JOIN teachers t ON t.id=r.teacher_id
      JOIN rooms rm ON rm.id=r.room_id
      WHERE r.date=? ORDER BY g.name, r.lesson_num");
    $st->execute([$date]);
    jsonSuccess($st->fetchAll());
} catch (Throwable $e) {
    error_log('API replacements failed: ' . $e->getMessage());
    jsonError('Не удалось получить замены.', 500, 'db_error');
}
