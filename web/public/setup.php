<?php
// setup.php — разовое создание админа. Удалить после первого запуска!
require __DIR__ . '/../src/db.php';
$login = 'admin'; $pass = 'admin123';
$hash = password_hash($pass, PASSWORD_DEFAULT);
$pdo->prepare("INSERT INTO users (login, password_hash, role) VALUES (?,?, 'admin')
  ON DUPLICATE KEY UPDATE password_hash=VALUES(password_hash)")
  ->execute([$login, $hash]);
echo "Готово: логин admin / пароль admin123. Удали этот файл.";
