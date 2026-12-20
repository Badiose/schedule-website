<?php
header('Content-Type: application/json; charset=utf-8');
require __DIR__ . '/../../src/db.php';
require __DIR__ . '/../../src/helpers.php';
require __DIR__ . '/../../src/validation.php';

function apiError(int $code, string $error, string $message = ''): void
{
    http_response_code($code);
    $payload = ['ok' => false, 'error' => $error];
    if ($message !== '') {
        $payload['message'] = $message;
    }
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    apiError(405, 'method_not_allowed', 'Требуется POST-запрос.');
}
if (!isAuth()) {
    apiError(401, 'unauthorized', 'Требуется авторизация.');
}
if (!hasRole('admin', 'dispatcher')) {
    apiError(403, 'forbidden', 'Недостаточно прав.');
}

// Токен может прийти в поле формы или в заголовке X-CSRF-Token.
$token = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
if (!verifyCsrfToken(is_string($token) ? $token : null)) {
    apiError(403, 'csrf_failed', 'Сессия устарела. Обновите страницу.');
}

try {
    [$errors, $values] = validateReplacement($pdo, $_POST);
    if ($errors) {
        apiError(422, 'validation_failed', implode(' ', $errors));
    }
    saveReplacement($pdo, $values);
} catch (PDOException $e) {
    error_log('Failed to save replacement: ' . $e->getMessage());
    apiError(500, 'db_error', 'Не удалось сохранить замену.');
}

echo json_encode(['ok' => true], JSON_UNESCAPED_UNICODE);
