<?php
// pages/login.php

// Защита от брутфорса: счётчик и время блокировки в файле по IP + логину.
function loginThrottleFile(string $login): string
{
    $key = sha1(($_SERVER['REMOTE_ADDR'] ?? 'unknown') . '|' . strtolower($login));
    return sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'schedule_login_' . $key . '.json';
}

function loginThrottleRead(string $file): array
{
    $default = ['attempts' => 0, 'lock_until' => 0];
    if (!is_file($file)) return $default;
    $data = json_decode((string)@file_get_contents($file), true);
    if (!is_array($data)) return $default;
    return [
        'attempts' => max(0, (int)($data['attempts'] ?? 0)),
        'lock_until' => max(0, (int)($data['lock_until'] ?? 0)),
    ];
}

function loginThrottleWrite(string $file, array $data): void
{
    @file_put_contents($file, json_encode($data), LOCK_EX);
}

$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        abortRequest(403, 'Сессия устарела. Обновите страницу и попробуйте снова.');
    }

    $login = trim((string)($_POST['login'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $now = time();
    $throttleFile = loginThrottleFile($login);
    $throttle = loginThrottleRead($throttleFile);

    if ($throttle['lock_until'] > $now) {
        $err = 'Слишком много неудачных попыток. Повторите через 5 минут.';
        error_log('Login blocked for "' . $login . '" from ' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
    } else {
        if ($throttle['lock_until'] > 0) {
            $throttle = ['attempts' => 0, 'lock_until' => 0];
        }

        if ($login === '' || $password === '') {
            $err = 'Введите логин и пароль.';
        } else {
            $st = $pdo->prepare("SELECT * FROM users WHERE login=?");
            $st->execute([$login]);
            $u = $st->fetch();
            if ($u && password_verify($password, $u['password_hash'])) {
                @unlink($throttleFile);
                session_regenerate_id(true);
                $_SESSION['user'] = [
                    'id' => (int)$u['id'],
                    'login' => (string)$u['login'],
                    'role' => (string)$u['role'],
                ];
                unset($_SESSION['user_role'], $_SESSION['login_attempts'], $_SESSION['login_lock_until'], $_SESSION['csrf_token']);
                header('Location: index.php?page=admin'); exit;
            }

            usleep(250000);
            $throttle['attempts']++;
            if ($throttle['attempts'] >= 5) {
                $throttle['lock_until'] = $now + 300;
                $throttle['attempts'] = 0;
                $err = 'Слишком много неудачных попыток. Повторите через 5 минут.';
                error_log('Login locked after 5 failed attempts for "' . $login . '" from ' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
            } else {
                $err = 'Неверный логин или пароль.';
                error_log('Failed login for "' . $login . '" from ' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
            }
            loginThrottleWrite($throttleFile, $throttle);
        }
    }
}
?>

<div class="min-h-[calc(100vh-12rem)] flex items-center justify-center py-6">
    <div class="w-full max-w-md">
        <div class="text-center mb-6">
            <div class="mx-auto h-12 w-12 rounded-2xl bg-indigo-600 text-white flex items-center justify-center shadow-sm shadow-indigo-200">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z"/></svg>
            </div>
            <h1 class="mt-4 text-2xl font-bold tracking-tight text-slate-900">Вход для диспетчера</h1>
            <p class="mt-2 text-sm text-slate-600">Войдите, чтобы управлять заменами в расписании.</p>
        </div>

        <div class="bg-white border border-slate-200 rounded-2xl shadow-sm p-6 sm:p-7">
            <?php if ($err): ?>
                <div class="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                    <div class="flex items-start gap-3">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9.303 3.376c-.866 1.5.217 3.374-1.948 3.374H4.645c-1.73 0-2.813-1.874-1.948-3.374L10.051 3.378c.866-1.5 3.032-1.5 3.898 0l7.354 12.748zM12 15.75h.007v.008H12v-.008z"/></svg>
                        <span><?= e($err) ?></span>
                    </div>
                </div>
            <?php endif; ?>

            <form method="post" class="space-y-4">
                <?= csrf_field() ?>
                <label class="block">
                    <span class="block text-sm font-medium text-slate-700 mb-1.5">Логин</span>
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.5 20.118a7.5 7.5 0 0115 0A17.933 17.933 0 0112 21.75c-2.68 0-5.216-.584-7.5-1.632z"/></svg>
                        </span>
                        <input class="w-full rounded-xl border border-slate-200 bg-white pl-10 pr-3 py-2.5 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-indigo-400 focus:ring-4 focus:ring-indigo-100" name="login" autocomplete="username" placeholder="Введите логин" required>
                    </div>
                </label>

                <label class="block">
                    <span class="block text-sm font-medium text-slate-700 mb-1.5">Пароль</span>
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z"/></svg>
                        </span>
                        <input class="w-full rounded-xl border border-slate-200 bg-white pl-10 pr-3 py-2.5 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-indigo-400 focus:ring-4 focus:ring-indigo-100" type="password" name="password" autocomplete="current-password" placeholder="Введите пароль" required>
                    </div>
                </label>

                <button class="w-full inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white shadow-sm shadow-indigo-200 hover:bg-indigo-700 transition-colors">
                    Войти
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"/></svg>
                </button>
            </form>
        </div>

        <p class="mt-4 text-center text-xs text-slate-500">
            Доступ только для авторизованных сотрудников.
        </p>
    </div>
</div>
