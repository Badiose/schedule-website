<?php
require __DIR__ . '/../src/helpers.php';

ob_start();

$page = $_GET['page'] ?? 'schedule';
$navItems = [
    'schedule' => ['label' => 'Расписание', 'href' => 'index.php?page=schedule'],
    'replacements' => ['label' => 'Замены', 'href' => 'index.php?page=replacements'],
];
if (isAuth()) {
    $navItems['admin'] = ['label' => 'Админ-панель', 'href' => 'index.php?page=admin'];
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Расписание занятий</title>
    <meta name="description" content="Современный сервис просмотра расписания и замен занятий">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <link rel="stylesheet" href="style.css">
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
    <div class="min-h-screen flex flex-col">
        <!-- Top Navigation -->
        <header class="sticky top-0 z-40 border-b border-slate-200/80 bg-white/90 backdrop-blur">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="flex h-16 items-center justify-between gap-4">
                    <div class="flex items-center gap-8 min-w-0">
                        <a href="index.php" class="flex items-center gap-3 shrink-0 group">
                            <div class="h-9 w-9 rounded-xl bg-indigo-600 text-white flex items-center justify-center shadow-sm shadow-indigo-200 group-hover:bg-indigo-700 transition-colors">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10m-12 9h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v11a2 2 0 002 2z"/>
                                </svg>
                            </div>
                            <div class="min-w-0">
                                <div class="text-sm font-semibold tracking-tight text-slate-900 leading-tight">Schedule</div>
                                <div class="text-xs text-slate-500 leading-tight hidden sm:block">Расписание колледжа</div>
                            </div>
                        </a>

                        <nav class="hidden md:flex items-center gap-1">
                            <?php foreach ($navItems as $key => $item): ?>
                                <?php $active = ($page === $key); ?>
                                <a href="<?= e($item['href']) ?>"
                                   class="px-3 py-2 rounded-lg text-sm font-medium transition-colors <?= $active ? 'bg-indigo-50 text-indigo-700' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' ?>">
                                    <?= e($item['label']) ?>
                                </a>
                            <?php endforeach; ?>
                        </nav>
                    </div>

                    <div class="flex items-center gap-2 sm:gap-3">
                        <?php if (isAuth()): ?>
                            <div class="hidden lg:flex items-center gap-2 px-3 py-1.5 rounded-lg bg-slate-50 border border-slate-200 text-sm text-slate-600">
                                <span class="inline-block h-2 w-2 rounded-full bg-emerald-500"></span>
                                <span class="max-w-[160px] truncate"><?= e($_SESSION['user']) ?></span>
                            </div>
                            <a href="index.php?page=logout" class="hidden sm:inline-flex items-center gap-2 px-3 py-2 rounded-lg text-sm font-medium text-slate-600 hover:text-slate-900 hover:bg-slate-100 transition-colors">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6A2.25 2.25 0 005.25 5.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9"/></svg>
                                Выйти
                            </a>
                        <?php else: ?>
                            <a href="index.php?page=login" class="hidden sm:inline-flex items-center gap-2 px-4 py-2 rounded-lg text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700 shadow-sm shadow-indigo-200 transition-colors">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.5 20.118a7.5 7.5 0 0115 0A17.933 17.933 0 0112 21.75c-2.68 0-5.216-.584-7.5-1.632z"/></svg>
                                Войти
                            </a>
                        <?php endif; ?>

                        <button id="mobileMenuBtn" type="button" class="md:hidden inline-flex items-center justify-center h-10 w-10 rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 hover:text-slate-900 transition-colors" aria-label="Открыть меню" aria-expanded="false">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <!-- Mobile menu -->
                <div id="mobileMenu" class="hidden md:hidden pb-4 border-t border-slate-100 mt-1 pt-3">
                    <nav class="flex flex-col gap-1">
                        <?php foreach ($navItems as $key => $item): ?>
                            <?php $active = ($page === $key); ?>
                            <a href="<?= e($item['href']) ?>"
                               class="px-3 py-2.5 rounded-lg text-sm font-medium transition-colors <?= $active ? 'bg-indigo-50 text-indigo-700' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' ?>">
                                <?= e($item['label']) ?>
                            </a>
                        <?php endforeach; ?>
                        <div class="h-px bg-slate-100 my-1"></div>
                        <?php if (isAuth()): ?>
                            <div class="px-3 py-2 text-sm text-slate-500">Вы вошли как <span class="font-medium text-slate-700"><?= e($_SESSION['user']) ?></span></div>
                            <a href="index.php?page=logout" class="px-3 py-2.5 rounded-lg text-sm font-medium text-slate-600 hover:text-slate-900 hover:bg-slate-100">Выйти</a>
                        <?php else: ?>
                            <a href="index.php?page=login" class="px-3 py-2.5 rounded-lg text-sm font-medium text-indigo-700 bg-indigo-50 hover:bg-indigo-100">Войти в систему</a>
                        <?php endif; ?>
                    </nav>
                </div>
            </div>
        </header>

        <!-- Main content -->
        <main class="flex-1">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-6 sm:py-8">
