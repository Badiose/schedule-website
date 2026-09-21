<?php
header('Content-Type: application/json; charset=utf-8');
require __DIR__ . '/../../src/db.php';
require __DIR__ . '/../../src/helpers.php'; // session
if (!isAuth()) { http_response_code(401); echo json_encode(['error'=>'need login']); exit; }
$st = $pdo->prepare("INSERT INTO replacements (date, group_id, lesson_num, subject_id, teacher_id, room_id, comment)
  VALUES (?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE subject_id=VALUES(subject_id), teacher_id=VALUES(teacher_id), room_id=VALUES(room_id), comment=VALUES(comment)");
$st->execute([$_POST['date'], $_POST['group_id'], $_POST['lesson_num'], $_POST['subject_id'], $_POST['teacher_id'], $_POST['room_id'], $_POST['comment'] ?? '']);
echo json_encode(['ok'=>true], JSON_UNESCAPED_UNICODE);
