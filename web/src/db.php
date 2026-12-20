<?php
// src/db.php — PDO подключение. Настройки через env или значения по умолчанию для XAMPP.
$DB_HOST = getenv('DB_HOST') ?: '127.0.0.1';
$DB_NAME = getenv('DB_NAME') ?: 'college_schedule';
$DB_USER = getenv('DB_USER') ?: 'root';
$DB_PASS = getenv('DB_PASS') ?: '';

try {
    $pdo = new PDO(
        "mysql:host=$DB_HOST;dbname=$DB_NAME;charset=utf8mb4",
        $DB_USER,
        $DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );
} catch (PDOException $e) {
    // Подробности — только в серверный журнал, пользователю — нейтральное сообщение.
    error_log('Database connection error: ' . $e->getMessage());
    http_response_code(500);
    die('Ошибка сервера. Попробуйте позже.');
}
