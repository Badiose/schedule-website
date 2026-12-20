<?php
// Разовое создание администратора. Доступно, только когда в БД ещё нет admin.
require __DIR__ . '/../src/db.php';
require __DIR__ . '/../src/helpers.php';

$lockFile = __DIR__ . '/../src/.setup_done';
$token = getenv('SETUP_TOKEN');
$tokenRequired = $token !== false && $token !== '';
$error = '';
$createdPassword = '';

try {
    $adminCount = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn();
} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    die('Сервис временно недоступен');
}

if ($adminCount > 0 || is_file($lockFile)) {
    http_response_code(403);
    die('Инициализация уже выполнена');
}

// Пароль задаётся через INIT_ADMIN_PASSWORD или генерируется один раз.
$envPassword = getenv('INIT_ADMIN_PASSWORD');
$password = ($envPassword !== false && $envPassword !== '')
    ? $envPassword
    : bin2hex(random_bytes(8));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $sentToken = (string)($_POST['token'] ?? '');
    $login = trim((string)($_POST['login'] ?? ''));

    if ($tokenRequired && !hash_equals($token, $sentToken)) {
        $error = 'Неверный токен настройки.';
    } elseif (!preg_match('/^[a-zA-Z0-9_.-]{3,50}$/', $login)) {
        $error = 'Логин: 3–50 символов, латиница, цифры, _ . -.';
    } else {
        try {
            $pdo->prepare("INSERT INTO users (login, password_hash, role) VALUES (?,?, 'admin')")
                ->execute([$login, password_hash($password, PASSWORD_DEFAULT)]);
            file_put_contents($lockFile, date('c'));
            $createdPassword = $password;
        } catch (PDOException $e) {
            error_log($e->getMessage());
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

    <?php if ($createdPassword !== ''): ?>
        <div style="padding:1rem;border:1px solid #c7d2fe;background:#eef2ff;border-radius:.75rem">
            <p style="margin:0 0 .5rem;font-weight:600">Администратор создан.</p>
            <p style="margin:0 0 .5rem;color:#3730a3">Логин: <strong><?= e($login) ?></strong></p>
            <p style="margin:0 0 .75rem;color:#3730a3">Пароль (показывается один раз):</p>
            <code style="display:block;padding:.75rem;background:#fff;border:1px solid #c7d2fe;border-radius:.5rem;word-break:break-all"><?= e($createdPassword) ?></code>
            <p style="margin:.75rem 0 0;color:#64748b;font-size:.875rem">Сохраните пароль и удалите setup.php с сервера.</p>
        </div>
    <?php else: ?>
        <p style="color:#64748b">Создание администратора доступно один раз. Пароль генерируется автоматически (или берётся из INIT_ADMIN_PASSWORD).</p>
        <?php if ($error): ?>
            <p style="padding:1rem;border:1px solid #fecdd3;background:#fff1f2;border-radius:.75rem;color:#be123c"><?= e($error) ?></p>
        <?php endif; ?>
        <form method="post" style="display:grid;gap:1rem">
            <?php if ($tokenRequired): ?>
                <label>Токен настройки<input name="token" type="password" required style="width:100%;padding:.75rem;border:1px solid #cbd5e1;border-radius:.75rem"></label>
            <?php endif; ?>
            <label>Логин<input name="login" required style="width:100%;padding:.75rem;border:1px solid #cbd5e1;border-radius:.75rem"></label>
            <button type="submit" style="padding:.75rem 1rem;background:#4f46e5;color:#fff;border:0;border-radius:.75rem">Создать администратора</button>
        </form>
    <?php endif; ?>
</body>
</html>
