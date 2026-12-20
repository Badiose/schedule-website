<?php
require __DIR__ . '/../../src/db.php';
require __DIR__ . '/../../src/helpers.php';
require __DIR__ . '/../../src/validation.php';
require __DIR__ . '/../../src/api.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    jsonError('Требуется POST-запрос.', 405, 'method_not_allowed');
}
if (!isAuth()) {
    jsonError('Требуется авторизация.', 401, 'unauthorized');
}
if (!hasRole('admin', 'dispatcher')) {
    jsonError('Недостаточно прав.', 403, 'forbidden');
}

// Токен может прийти в поле формы или в заголовке X-CSRF-Token.
$token = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
if (!verifyCsrfToken(is_string($token) ? $token : null)) {
    jsonError('Сессия устарела. Обновите страницу.', 403, 'csrf_failed');
}

try {
    [$errors, $values] = validateReplacement($pdo, $_POST);
    if ($errors) {
        jsonError(implode(' ', $errors), 422, 'validation_failed');
    }
    saveReplacement($pdo, $values);
} catch (PDOException $e) {
    error_log('Failed to save replacement: ' . $e->getMessage());
    jsonError('Не удалось сохранить замену.', 500, 'db_error');
}

jsonResponse(['ok' => true]);
