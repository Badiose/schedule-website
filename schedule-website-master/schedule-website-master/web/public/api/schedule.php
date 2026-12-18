<?php
// api/schedule.php — JSON для Kotlin-приложения
header('Content-Type: application/json; charset=utf-8');
require __DIR__ . '/../../src/db.php';
require __DIR__ . '/../../src/helpers.php';

$groupId = (int)($_GET['group_id'] ?? 0);
$date = $_GET['date'] ?? date('Y-m-d');
if (!$groupId) { http_response_code(400); echo json_encode(['error'=>'group_id required']); exit; }
$weekday = (int)date('N', strtotime($date));
if ($weekday === 7) $weekday = 1;

echo json_encode([
  'group_id' => $groupId,
  'date' => $date,
  'weekday' => $weekday,
  'lessons' => array_values(getSchedule($pdo, $groupId, $weekday, $date)),
], JSON_UNESCAPED_UNICODE);
