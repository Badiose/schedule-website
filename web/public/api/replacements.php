<?php
header('Content-Type: application/json; charset=utf-8');
require __DIR__ . '/../../src/db.php';
require __DIR__ . '/../../src/helpers.php';

$date = validateDate($_GET['date'] ?? null);
if ($date === null) {
    http_response_code(400);
    echo json_encode(['error' => 'invalid date'], JSON_UNESCAPED_UNICODE);
    exit;
}

$st = $pdo->prepare("SELECT g.name AS grp, r.lesson_num, s.name AS subject, t.short_name AS teacher, rm.name AS room, r.comment
  FROM replacements r
  JOIN groups_tbl g ON g.id=r.group_id JOIN subjects s ON s.id=r.subject_id
  JOIN teachers t ON t.id=r.teacher_id JOIN rooms rm ON rm.id=r.room_id
  WHERE r.date=? ORDER BY g.name, r.lesson_num");
$st->execute([$date]);
echo json_encode($st->fetchAll(), JSON_UNESCAPED_UNICODE);
