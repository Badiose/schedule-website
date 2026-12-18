<?php require __DIR__ . '/../src/helpers.php'; ?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Расписание колледжа</title>
<link rel="stylesheet" href="style.css">
</head>
<body>
<header class="header">
  <div class="container header__inner">
    <a class="header__logo" href="index.php">📅 Расписание</a>
    <nav class="header__nav">
      <a class="header__link" href="index.php?page=schedule">Расписание</a>
      <a class="header__link" href="index.php?page=replacements">Замены</a>
      <?php if (isAuth()): ?>
        <a class="header__link" href="index.php?page=admin">Админ</a>
        <a class="header__link" href="index.php?page=logout">Выйти (<?=e($_SESSION['user'])?>)</a>
      <?php else: ?>
        <a class="header__link" href="index.php?page=login">Войти</a>
      <?php endif; ?>
    </nav>
  </div>
</header>
<main class="container content">
