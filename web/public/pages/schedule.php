<?php
// pages/schedule.php
$groups = $pdo->query("SELECT * FROM groups_tbl ORDER BY name")->fetchAll();

$groupIdRaw = $_GET['group_id'] ?? ($groups[0]['id'] ?? 0);
$groupId = filter_var($groupIdRaw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$groupId = $groupId === false ? 0 : (int)$groupId;
$validGroupIds = array_map('intval', array_column($groups, 'id'));
if (!in_array($groupId, $validGroupIds, true)) $groupId = 0;

// Некорректная дата отклоняется — используется сегодняшний день.
$date = validateDate($_GET['date'] ?? null) ?? date('Y-m-d');
$weekday = (int)date('N', strtotime($date)); // 1-7, где 7 — воскресенье
$schedule = ($groupId && $weekday !== 7) ? getSchedule($pdo, $groupId, $weekday, $date) : [];

$isToday = ($date === date('Y-m-d'));
$groupName = '';
foreach ($groups as $g) {
    if ((int)$g['id'] === $groupId) { $groupName = $g['name']; break; }
}
$lessonCount = count($schedule);
$replacementCount = 0;
foreach ($schedule as $l) {
    if (!empty($l['is_replacement'])) $replacementCount++;
}
?>

<div class="space-y-6">
    <!-- Page header -->
    <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
        <div class="space-y-2">
            <div class="inline-flex items-center gap-2 rounded-full border border-indigo-100 bg-indigo-50 px-3 py-1 text-xs font-medium text-indigo-700">
                <span class="inline-block h-1.5 w-1.5 rounded-full bg-indigo-500"></span>
                Учебное расписание
            </div>
            <div>
                <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-slate-900">Расписание занятий</h1>
                <p class="mt-1 text-sm sm:text-base text-slate-600">
                    <?= e(weekdayName($weekday)) ?>, <?= e($date) ?>
                    <?php if ($groupName): ?>
                        <span class="text-slate-300 mx-1">•</span>
                        <span class="font-medium text-slate-700"><?= e($groupName) ?></span>
                    <?php endif; ?>
                </p>
            </div>
        </div>

        <?php if (isAuth()): ?>
            <a href="index.php?page=admin" class="inline-flex items-center justify-center gap-2 self-start px-4 py-2.5 rounded-xl bg-indigo-600 text-white text-sm font-medium shadow-sm shadow-indigo-200 hover:bg-indigo-700 transition-colors">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                Добавить замену
            </a>
        <?php endif; ?>
    </div>

    <!-- Filters -->
    <section class="bg-white border border-slate-200 rounded-2xl shadow-sm p-4 sm:p-5">
        <form method="get" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-[minmax(0,1.2fr)_minmax(0,0.8fr)_minmax(0,1fr)_auto] gap-4 items-end">
            <input type="hidden" name="page" value="schedule">

            <label class="block">
                <span class="block text-sm font-medium text-slate-700 mb-1.5">Группа</span>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 003.741-.479 3 3 0 00-4.682-2.72m.94 3.198l.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0112 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 016 18.719m12 0a5.971 5.971 0 00-.941-3.197m0 0A5.995 5.995 0 0012 12.75a5.995 5.995 0 00-5.058 2.772m0 0a3 3 0 00-4.681 2.72 8.986 8.986 0 003.74.477m.94-3.197a5.971 5.971 0 00-.94 3.197M15 6.75a3 3 0 11-6 0 3 3 0 016 0zm6 3a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0zm-13.5 0a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0z"/></svg>
                    </span>
                    <select class="w-full rounded-xl border border-slate-200 bg-white pl-10 pr-3 py-2.5 text-sm text-slate-900 shadow-sm outline-none transition focus:border-indigo-400 focus:ring-4 focus:ring-indigo-100" name="group_id">
                        <?php foreach ($groups as $g): ?>
                            <option value="<?= $g['id'] ?>" <?= $g['id'] == $groupId ? 'selected' : '' ?>><?= e($g['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </label>

            <label class="block">
                <span class="block text-sm font-medium text-slate-700 mb-1.5">Дата</span>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5"/></svg>
                    </span>
                    <input class="w-full rounded-xl border border-slate-200 bg-white pl-10 pr-3 py-2.5 text-sm text-slate-900 shadow-sm outline-none transition focus:border-indigo-400 focus:ring-4 focus:ring-indigo-100" type="date" name="date" value="<?= e($date) ?>">
                </div>
            </label>

            <label class="block">
                <span class="block text-sm font-medium text-slate-700 mb-1.5">Быстрый поиск по занятиям</span>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m1.1-5.4a6.5 6.5 0 11-13 0 6.5 6.5 0 0113 0z"/></svg>
                    </span>
                    <input id="scheduleSearch" type="text" placeholder="Предмет или аудитория..." class="w-full rounded-xl border border-slate-200 bg-white pl-10 pr-3 py-2.5 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-indigo-400 focus:ring-4 focus:ring-indigo-100">
                </div>
            </label>

            <div class="flex gap-3">
                <button class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-medium text-white shadow-sm shadow-indigo-200 hover:bg-indigo-700 transition-colors">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                    Показать
                </button>
            </div>
        </form>
    </section>

    <!-- Summary cards -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-sm">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <p class="text-sm text-slate-500">Занятий в этот день</p>
                    <p class="mt-1 text-2xl font-semibold text-slate-900"><?= $lessonCount ?></p>
                </div>
                <div class="h-10 w-10 rounded-xl bg-slate-100 text-slate-600 flex items-center justify-center">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6l4 2m6-2a10 10 0 11-20 0 10 10 0 0120 0z"/></svg>
                </div>
            </div>
        </div>
        <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-sm">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <p class="text-sm text-slate-500">Замены</p>
                    <p class="mt-1 text-2xl font-semibold text-slate-900"><?= $replacementCount ?></p>
                </div>
                <div class="h-10 w-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M7.5 21L3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5"/></svg>
                </div>
            </div>
        </div>
        <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-sm <?= $isToday ? 'ring-1 ring-indigo-100' : '' ?>">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <p class="text-sm text-slate-500">Выбранный день</p>
                    <div class="mt-1 flex items-center gap-2">
                        <p class="text-lg font-semibold text-slate-900"><?= e(weekdayName($weekday)) ?></p>
                        <?php if ($isToday): ?>
                            <span class="inline-flex items-center rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-medium text-emerald-700 border border-emerald-100">Сегодня</span>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="h-10 w-10 rounded-xl <?= $isToday ? 'bg-indigo-50 text-indigo-600' : 'bg-slate-100 text-slate-600' ?> flex items-center justify-center">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5"/></svg>
                </div>
            </div>
        </div>
    </div>

    <!-- Schedule list -->
    <section class="space-y-4">
        <div class="flex items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold text-slate-900">Занятия на день</h2>
                <p class="text-sm text-slate-500">Показано: <span id="scheduleVisibleCount"><?= $lessonCount ?></span></p>
            </div>
        </div>

        <div id="live" class="hidden"></div>

        <?php if ($schedule): ?>
            <div id="scheduleCards" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                <?php foreach ($schedule as $num => $l): ?>
                    <?php
                        $isReplacement = !empty($l['is_replacement']);
                        $searchText = mb_strtolower(trim(($l['subject'] ?? '') . ' ' . ($l['room'] ?? '') . ' ' . ($l['teacher'] ?? '') . ' ' . bellTime($num)));
                    ?>
                    <article data-schedule-item data-search="<?= e($searchText) ?>" class="group bg-white border <?= $isReplacement ? 'border-amber-200 ring-1 ring-amber-100' : 'border-slate-200' ?> rounded-2xl shadow-sm hover:shadow-md transition-shadow overflow-hidden">
                        <div class="p-5">
                            <div class="flex items-start justify-between gap-3">
                                <div class="flex items-center gap-3">
                                    <div class="h-11 w-11 rounded-xl <?= $isReplacement ? 'bg-amber-50 text-amber-700 border border-amber-100' : 'bg-indigo-50 text-indigo-700 border border-indigo-100' ?> flex items-center justify-center font-semibold text-sm shrink-0">
                                        <?= $num ?>
                                    </div>
                                    <div>
                                        <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Пара <?= $num ?></p>
                                        <p class="text-sm font-semibold text-slate-900 mt-0.5"><?= e(bellTime($num)) ?></p>
                                    </div>
                                </div>
                                <?php if ($isReplacement): ?>
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-2.5 py-1 text-xs font-medium text-amber-700 border border-amber-200">
                                        <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                                        Замена
                                    </span>
                                <?php else: ?>
                                    <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600 border border-slate-200">
                                        По плану
                                    </span>
                                <?php endif; ?>
                            </div>

                            <div class="mt-4 space-y-3">
                                <div>
                                    <p class="text-xs text-slate-500 mb-1">Предмет</p>
                                    <p class="text-base font-semibold text-slate-900 leading-snug"><?= e($l['subject']) ?></p>
                                </div>

                                <div class="grid grid-cols-2 gap-3 pt-3 border-t border-slate-100">
                                    <div class="min-w-0">
                                        <p class="text-xs text-slate-500 mb-1">Аудитория</p>
                                        <div class="inline-flex items-center gap-2 text-sm text-slate-700">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-slate-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 10.5-7.5 10.5S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z"/></svg>
                                            <span class="truncate font-medium"><?= e($l['room']) ?></span>
                                        </div>
                                    </div>
                                    <div class="min-w-0">
                                        <p class="text-xs text-slate-500 mb-1">Статус</p>
                                        <p class="text-sm <?= $isReplacement ? 'text-amber-700 font-medium' : 'text-slate-700' ?>">
                                            <?= $isReplacement ? 'Обновлено заменой' : 'Обычное занятие' ?>
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="h-1 <?= $isReplacement ? 'bg-amber-300/70' : 'bg-indigo-500/70' ?>"></div>
                    </article>
                <?php endforeach; ?>
            </div>

            <div id="scheduleEmptySearch" class="hidden bg-white border border-slate-200 rounded-2xl shadow-sm p-10 text-center">
                <div class="mx-auto h-14 w-14 rounded-2xl bg-slate-100 text-slate-500 flex items-center justify-center">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m1.1-5.4a6.5 6.5 0 11-13 0 6.5 6.5 0 0113 0z"/></svg>
                </div>
                <h3 class="mt-4 text-base font-semibold text-slate-900">Ничего не найдено</h3>
                <p class="mt-1 text-sm text-slate-500">Попробуйте изменить поисковый запрос по предмету или аудитории.</p>
            </div>
        <?php else: ?>
            <div class="bg-white border border-slate-200 rounded-2xl shadow-sm p-10 sm:p-14 text-center">
                <div class="mx-auto h-16 w-16 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5"/><path stroke-linecap="round" stroke-linejoin="round" d="M9 13.5h6m-3-3v6"/></svg>
                </div>
                <h3 class="mt-5 text-lg font-semibold text-slate-900">На этот день занятий нет</h3>
                <p class="mt-2 text-sm text-slate-500 max-w-md mx-auto">Для выбранной группы и даты расписание не найдено. Попробуйте выбрать другую дату или группу.</p>
                <div class="mt-6 flex flex-col sm:flex-row items-center justify-center gap-3">
                    <a href="index.php?page=schedule" class="inline-flex items-center justify-center px-4 py-2.5 rounded-xl border border-slate-200 bg-white text-sm font-medium text-slate-700 hover:bg-slate-50 transition-colors">Сбросить фильтры</a>
                    <?php if (isAuth()): ?>
                        <a href="index.php?page=admin" class="inline-flex items-center justify-center px-4 py-2.5 rounded-xl bg-indigo-600 text-sm font-medium text-white hover:bg-indigo-700 transition-colors">Добавить замену</a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </section>
</div>
