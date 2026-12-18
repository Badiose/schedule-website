<?php
header('Content-Type: application/json; charset=utf-8');
require __DIR__ . '/../../src/db.php';
echo json_encode($pdo->query("SELECT id, name, course FROM groups_tbl ORDER BY course, name")->fetchAll(), JSON_UNESCAPED_UNICODE);
