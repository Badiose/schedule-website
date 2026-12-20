<?php
require __DIR__ . '/../../src/db.php';
require __DIR__ . '/../../src/api_helpers.php';

try {
    jsonSuccess(getDictionaryRows($pdo, 'bells'));
} catch (Throwable $e) {
    error_log('API bells failed: ' . $e->getMessage());
    jsonError('Не удалось получить расписание звонков.', 500, 'db_error');
}
