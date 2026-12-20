<?php
// api/schedule.php — JSON для Kotlin-приложения
header('Content-Type: application/json; charset=utf-8');
require __DIR__ . '/../../src/db.php';
require __DIR__ . '/../../src/helpers.php';

function scheduleError(int $code, string $error): void
{
    http_response_code($code);
    echo json_encode(['error' => $error], JSON_UNESCAPED_UNICODE);
    exit;
}

$groupId = filter_var($_GET['group_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($groupId === false) scheduleError(400, 'group_id required');
$groupId = (int)$groupId;

$date = validateDate($_GET['date'] ?? null);
if ($date === null) scheduleError(400, 'invalid date');

$st = $pdo->prepare('SELECT 1 FROM groups_tbl WHERE id=? LIMIT 1');
$st->execute([$groupId]);
if (!$st->fetchColumn()) scheduleError(404, 'group not found');

$weekday = (int)date('N', strtotime($date)); // 1-7, где 7 — воскресенье
$lessons = $weekday === 7 ? [] : array_values(getSchedule($pdo, $groupId, $weekday, $date));

echo json_encode([
  'group_id' => $groupId,
  'date' => $date,
  'weekday' => $weekday,
  'lessons' => $lessons,
], JSON_UNESCAPED_UNICODE);
