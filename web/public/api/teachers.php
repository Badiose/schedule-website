<?php
require __DIR__ . '/../../src/db.php';
require __DIR__ . '/../../src/api_helpers.php';

try {
    jsonSuccess(getDictionaryRows($pdo, 'teachers'));
} catch (Throwable $e) {
    error_log('API teachers failed: ' . $e->getMessage());
    jsonError('Не удалось получить список преподавателей.', 500, 'db_error');
}
