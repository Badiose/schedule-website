<?php
header('Content-Type: application/json; charset=utf-8');
require __DIR__ . '/../../src/db.php';

$table = basename($_SERVER['SCRIPT_NAME'], '.php'); // subjects|teachers|rooms
$allowed = ['subjects', 'teachers', 'rooms'];
if (!in_array($table, $allowed, true)) {
    http_response_code(404);
    echo '{}';
    exit;
}

if ($table === 'teachers') {
    // В схеме колонка full_name; псевдоним name сохраняет совместимость с фронтендом.
    $sql = 'SELECT id, full_name AS name, short_name FROM teachers ORDER BY full_name';
} else {
    $sql = "SELECT id, name FROM $table ORDER BY id";
}

echo json_encode($pdo->query($sql)->fetchAll(), JSON_UNESCAPED_UNICODE);
