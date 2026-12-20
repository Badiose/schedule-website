<?php
require __DIR__ . '/../../src/db.php';
require __DIR__ . '/../../src/api.php';

try {
    jsonResponse(getDictionaryRows($pdo, 'groups'));
} catch (Throwable $e) {
    error_log('API groups failed: ' . $e->getMessage());
    jsonError('?? ??????? ???????? ?????? ?????.', 500, 'db_error');
}
