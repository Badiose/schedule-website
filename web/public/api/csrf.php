<?php
// Возвращает CSRF-токен текущей сессии для одностраничных HTML-форм (admin.html).
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
require __DIR__ . '/../../src/db.php';
require __DIR__ . '/../../src/helpers.php';

if (!isAuth()) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'unauthorized'], JSON_UNESCAPED_UNICODE);
    exit;
}

echo json_encode(['ok' => true, 'csrf_token' => generateCsrfToken()], JSON_UNESCAPED_UNICODE);
