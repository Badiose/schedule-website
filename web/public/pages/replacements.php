<?php
// pages/replacements.php
$date = $_GET['date'] ?? date('Y-m-d');
$st = $pdo->prepare("SELECT r.date, g.name AS grp, r.lesson_num, s.name AS subject,
  rm.name AS room, r.comment
  FROM replacements r
  JOIN groups_tbl g ON g.id=r.group_id
  JOIN subjects s ON s.id=r.subject_id
  JOIN rooms rm ON rm.id=r.room_id
  WHERE r.date=? ORDER BY g.name, r.lesson_num");
$st->execute([$date]);
$rows = $st->fetchAll();
$count = count($rows);
?>

<div class="space-y-6">
    <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
        <div class="space-y-2">
            <div class="inline-flex items-center gap-2 rounded-full border border-amber-100 bg-amber-50 px-3 py-1 text-xs font-medium text-amber-700">
                <span class="inline-block h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                Изменения в расписании
            </div>
            <div>
                <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-slate-900">Замены на <?= e($date) ?></h1>
                <p class="mt-1 text-sm sm:text-base text-slate-600">Список актуальных замен по группам на выбранную дату.</p>
            </div>
        </div>
        <div class="inline-flex items-center gap-2 self-start rounded-xl border border-slate-200 bg-white px-4 py-2.5 shadow-sm">
            <span class="text-sm text-slate-500">Найдено замен:</span>
            <span class="text-sm font-semibold text-slate-900"><?= $count ?></span>
        </div>
    </div>

    <section class="bg-white border border-slate-200 rounded-2xl shadow-sm p-4 sm:p-5">
        <form method="get" class="flex flex-col sm:flex-row gap-4 sm:items-end">
            <input type="hidden" name="page" value="replacements">
            <label class="block flex-1 max-w-sm">
                <span class="block text-sm font-medium text-slate-700 mb-1.5">Дата</span>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5"/></svg>
                    </span>
                    <input class="w-full rounded-xl border border-slate-200 bg-white pl-10 pr-3 py-2.5 text-sm text-slate-900 shadow-sm outline-none transition focus:border-indigo-400 focus:ring-4 focus:ring-indigo-100" type="date" name="date" value="<?= e($date) ?>">
                </div>
            </label>
            <button class="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-medium text-white shadow-sm shadow-indigo-200 hover:bg-indigo-700 transition-colors">
                Показать
            </button>
        </form>
    </section>

    <?php if ($rows): ?>
        <!-- Desktop table -->
        <section class="hidden lg:block bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-slate-50 border-b border-slate-200">
                        <tr>
                            <th class="px-5 py-3.5 text-left font-semibold text-slate-600">Группа</th>
                            <th class="px-5 py-3.5 text-left font-semibold text-slate-600">Пара</th>
                            <th class="px-5 py-3.5 text-left font-semibold text-slate-600">Время</th>
                            <th class="px-5 py-3.5 text-left font-semibold text-slate-600">Предмет</th>
                            <th class="px-5 py-3.5 text-left font-semibold text-slate-600">Кабинет</th>
                            <th class="px-5 py-3.5 text-left font-semibold text-slate-600">Комментарий</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($rows as $r): ?>
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="px-5 py-4">
                                    <span class="inline-flex items-center rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700"><?= e($r['grp']) ?></span>
                                </td>
                                <td class="px-5 py-4">
                                    <span class="inline-flex items-center justify-center h-8 w-8 rounded-lg bg-indigo-50 text-indigo-700 font-semibold text-xs border border-indigo-100"><?= $r['lesson_num'] ?></span>
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-slate-600"><?= e(bellTime((int)$r['lesson_num'])) ?></td>
                                <td class="px-5 py-4 font-medium text-slate-900"><?= e($r['subject']) ?></td>
                                <td class="px-5 py-4 text-slate-700"><?= e($r['room']) ?></td>
                                <td class="px-5 py-4 text-slate-500">
                                    <?php if (!empty(trim((string)$r['comment']))): ?>
                                        <?= e($r['comment']) ?>
                                    <?php else: ?>
                                        <span class="text-slate-400">—</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- Mobile cards -->
        <div class="lg:hidden grid grid-cols-1 md:grid-cols-2 gap-4">
            <?php foreach ($rows as $r): ?>
                <article class="bg-white border border-amber-200 ring-1 ring-amber-100 rounded-2xl shadow-sm p-5">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="inline-flex items-center rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700"><?= e($r['grp']) ?></span>
                                <span class="inline-flex items-center rounded-full bg-amber-50 px-2.5 py-1 text-xs font-medium text-amber-700 border border-amber-200">Замена</span>
                            </div>
                            <h3 class="mt-3 text-base font-semibold text-slate-900"><?= e($r['subject']) ?></h3>
                        </div>
                        <div class="h-10 w-10 rounded-xl bg-indigo-50 text-indigo-700 border border-indigo-100 flex items-center justify-center font-semibold text-sm shrink-0">
                            <?= $r['lesson_num'] ?>
                        </div>
                    </div>
                    <div class="mt-4 grid grid-cols-2 gap-3 text-sm">
                        <div>
                            <p class="text-xs text-slate-500 mb-1">Время</p>
                            <p class="text-slate-700 font-medium"><?= e(bellTime((int)$r['lesson_num'])) ?></p>
                        </div>
                        <div>
                            <p class="text-xs text-slate-500 mb-1">Кабинет</p>
                            <p class="text-slate-700 font-medium"><?= e($r['room']) ?></p>
                        </div>
                    </div>
                    <div class="mt-3 pt-3 border-t border-slate-100">
                        <p class="text-xs text-slate-500 mb-1">Комментарий</p>
                        <p class="text-sm text-slate-600"><?= !empty(trim((string)$r['comment'])) ? e($r['comment']) : '—' ?></p>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="bg-white border border-slate-200 rounded-2xl shadow-sm p-10 sm:p-14 text-center">
            <div class="mx-auto h-16 w-16 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <h3 class="mt-5 text-lg font-semibold text-slate-900">Замен на эту дату нет</h3>
            <p class="mt-2 text-sm text-slate-500 max-w-md mx-auto">На выбранный день замены не запланированы. Можно проверить другую дату.</p>
        </div>
    <?php endif; ?>
</div>
