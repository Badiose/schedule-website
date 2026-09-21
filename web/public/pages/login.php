<?php
// pages/login.php
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $st = $pdo->prepare("SELECT * FROM users WHERE login=?");
    $st->execute([$_POST['login'] ?? '']);
    $u = $st->fetch();
    if ($u && password_verify($_POST['password'] ?? '', $u['password_hash'])) {
        $_SESSION['user'] = $u['login'];
        header('Location: index.php?page=admin'); exit;
    }
    $err = 'Неверный логин или пароль (для демо создайте пользователя в БД)';
}
?>
<h1 class="title">Вход для диспетчера</h1>
<?php if ($err): ?><p class="note note--error"><?=e($err)?></p><?php endif; ?>
<form method="post" class="form">
  <label class="form__field">Логин <input class="form__control" name="login" required></label>
  <label class="form__field">Пароль <input class="form__control" type="password" name="password" required></label>
  <button class="button">Войти</button>
</form>
