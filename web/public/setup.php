<?php
// Разовое создание администратора.
// Доступно только если задан SETUP_TOKEN и администратор ещё не создан.
require __DIR__ . '/../src/db.php';
require __DIR__ . '/../src/helpers.php';

$lockFile = __DIR__ . '/../src/.setup_done';
$token = getenv('SETUP_TOKEN');
$error = '';

if (!$token || is_file($lockFile) || (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn() > 0) {
    http_response_code(403);
    die('Настройка недоступна: токен не задан или первоначальная настройка уже выполнена.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $sentToken = (string)($_POST['token'] ?? '');
    $login = trim((string)($_POST['login'] ?? ''));
    $pass = (string)($_POST['password'] ?? '');
    $confirm = (string)($_POST['password_confirm'] ?? '');

    if (!hash_equals($token, $sentToken)) {
        $error = 'Неверный токен настройки.';
    } elseif (!preg_match('/^[a-zA-Z0-9_.-]{3,50}$/', $login)) {
        $error = 'Логин: 3–50 символов, латиница, цифры, _ . -.';
    } elseif (strlen($pass) < 12 || $pass !== $confirm) {
        $error = 'Пароль должен быть не короче 12 символов и совпадать с подтверждением.';
    } else {
        try {
            $pdo->prepare("INSERT INTO users (login, password_hash, role) VALUES (?,?, 'admin')")
                ->execute([$login, password_hash($pass, PASSWORD_DEFAULT)]);
            file_put_contents($lockFile, date('c'));
            die('Готово. Удалите setup.php и закройте доступ к этому файлу.');
        } catch (PDOException $e) {
            error_log('Setup failed: ' . $e->getMessage());
            $error = 'Не удалось создать администратора. Проверьте серверный журнал.';
        }
    }
}
?>
<!doctype html>
<html lang="ru">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Первоначальная настройка</title></head>
<body style="font-family:system-ui,sans-serif;max-width:32rem;margin:4rem auto;padding:0 1rem;color:#0f172a">
    <h1>Первоначальная настройка</h1>
    <p style="color:#64748b">Создание администратора доступно один раз. Токен задаётся переменной окружения SETUP_TOKEN.</p>
    <?php if ($error): ?>
        <p style="padding:1rem;border:1px solid #fecdd3;background:#fff1f2;border-radius:.75rem;color:#be123c"><?= e($error) ?></p>
    <?php endif; ?>
    <form method="post" style="display:grid;gap:1rem">
        <label>Токен настройки<input name="token" type="password" required style="width:100%;padding:.75rem;border:1px solid #cbd5e1;border-radius:.75rem"></label>
        <label>Логин<input name="login" required style="width:100%;padding:.75rem;border:1px solid #cbd5e1;border-radius:.75rem"></label>
        <label>Пароль (не менее 12 символов)<input name="password" type="password" required style="width:100%;padding:.75rem;border:1px solid #cbd5e1;border-radius:.75rem"></label>
        <label>Подтверждение пароля<input name="password_confirm" type="password" required style="width:100%;padding:.75rem;border:1px solid #cbd5e1;border-radius:.75rem"></label>
        <button type="submit" style="padding:.75rem 1rem;background:#4f46e5;color:#fff;border:0;border-radius:.75rem">Создать администратора</button>
    </form>
</body>
</html>
