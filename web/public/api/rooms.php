<?php
require __DIR__ . '/../../src/db.php';
require __DIR__ . '/../../src/api_helpers.php';

try {
    jsonSuccess(getDictionaryRows($pdo, 'rooms'));
} catch (Throwable $e) {
    error_log('API rooms failed: ' . $e->getMessage());
    jsonError('Не удалось получить список аудиторий.', 500, 'db_error');
}
