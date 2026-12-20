<?php
require __DIR__ . '/../../src/db.php';
require __DIR__ . '/../../src/api_helpers.php';

try {
    jsonSuccess(getDictionaryRows($pdo, 'subjects'));
} catch (Throwable $e) {
    error_log('API subjects failed: ' . $e->getMessage());
    jsonError('Не удалось получить список предметов.', 500, 'db_error');
}
