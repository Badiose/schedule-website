<?php
header('Content-Type: application/json; charset=utf-8');
require __DIR__ . '/../../src/db.php';
$table = basename($_SERVER['SCRIPT_NAME'], '.php'); // subjects|teachers|rooms
$allowed = ['subjects'=>'name','teachers'=>'short_name','rooms'=>'name'];
if (!isset($allowed[$table])) { http_response_code(404); echo '{}'; exit; }
$col = $table === 'teachers' ? 'id, name, short_name' : 'id, name';
echo json_encode($pdo->query("SELECT $col FROM $table ORDER BY id")->fetchAll(), JSON_UNESCAPED_UNICODE);
