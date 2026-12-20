<?php
// pages/admin.php
requirePermission('view_admin');
require_once __DIR__ . '/../../src/validation.php';

$groups = $pdo->query("SELECT * FROM groups_tbl")->fetchAll();
$subjects = $pdo->query("SELECT * FROM subjects")->fetchAll();
$teachers = $pdo->query("SELECT * FROM teachers")->fetchAll();
$rooms = $pdo->query("SELECT * FROM rooms")->fetchAll();

$flash = null;
$flashType = 'success';

if (($_POST['action'] ?? '') === 'delete') {
    requireRole('admin');
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        abortRequest(403, 'Сессия устарела. Обновите страницу.');
    }
    $id = filter_var((string)($_POST['id'] ?? ''), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($id === false) {
        $flash = 'Некорректный идентификатор записи.';
        $flashType = 'error';
    } else {
        try {
            $pdo->prepare("DELETE FROM replacements WHERE id=?")->execute([(int)$id]);
            $flash = 'Запись удалена.';
            $flashType = 'success';
        } catch (PDOException $e) {
            error_log('Failed to delete replacement: ' . $e->getMessage());
            $flash = 'Не удалось удалить запись.';
            $flashType = 'error';
        }
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireRole('admin', 'dispatcher');
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        abortRequest(403, 'Сессия устарела. Обновите страницу.');
    }
    [$errors, $values] = validateReplacement($pdo, $_POST);
    if ($errors) {
        $flash = implode(' ', $errors);
        $flashType = 'error';
    } else {
        try {
            saveReplacement($pdo, $values);
            $flash = 'Замена успешно сохранена.';
            $flashType = 'success';
        } catch (PDOException $e) {
            error_log('Failed to save replacement: ' . $e->getMessage());
            $flash = 'Не удалось сохранить замену.';
            $flashType = 'error';
        }
    }
}
$list = $pdo->query("SELECT r.id, r.date, g.name AS grp, r.lesson_num, s.name AS subject, r.group_id, r.subject_id, r.teacher_id, r.room_id, r.comment
  FROM replacements r JOIN groups_tbl g ON g.id=r.group_id JOIN subjects s ON s.id=r.subject_id
  ORDER BY r.date DESC LIMIT 20")->fetchAll();
?>

<div class="space-y-6">
    <?php if ($flash): ?>
        <div data-toast="<?= e($flash) ?>" data-toast-type="<?= e($flashType) ?>" class="hidden"></div>
    <?php endif; ?>

    <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
        <div class="space-y-2">
            <div class="inline-flex items-center gap-2 rounded-full border border-indigo-100 bg-indigo-50 px-3 py-1 text-xs font-medium text-indigo-700">
                <span class="inline-block h-1.5 w-1.5 rounded-full bg-indigo-500"></span>
                Управление расписанием
            </div>
            <div>
                <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-slate-900">Админ-панель</h1>
                <p class="mt-1 text-sm sm:text-base text-slate-600">Добавляйте и обновляйте замены занятий. Изменения сразу отображаются в расписании.</p>
            </div>
        </div>

        <button type="button"
                data-add-replacement
                data-date="<?= e(date('Y-m-d')) ?>"
                class="inline-flex items-center justify-center gap-2 self-start px-4 py-2.5 rounded-xl bg-indigo-600 text-white text-sm font-medium shadow-sm shadow-indigo-200 hover:bg-indigo-700 transition-colors">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
            Добавить замену
        </button>
    </div>

    <!-- Quick stats / hint -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-sm">
            <p class="text-sm text-slate-500">Последние записи</p>
            <p class="mt-1 text-2xl font-semibold text-slate-900"><?= count($list) ?></p>
            <p class="mt-2 text-xs text-slate-500">Показаны последние 20 замен</p>
        </div>
        <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-sm md:col-span-2">
            <div class="flex items-start gap-3">
                <div class="h-10 w-10 rounded-xl bg-slate-100 text-slate-600 flex items-center justify-center shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z"/></svg>
                </div>
                <div>
                    <p class="text-sm font-medium text-slate-900">Как работает сохранение</p>
                    <p class="mt-1 text-sm text-slate-600">Форма использует тот же обработчик: при совпадении даты, группы и номера пары запись обновляется. Для удаления используется подтверждение.</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Replacements list -->
    <section class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold text-slate-900">Последние замены</h2>
                <p class="text-sm text-slate-500">История последних добавленных/обновлённых замен.</p>
            </div>
        </div>

        <?php if ($list): ?>
            <div class="hidden lg:block overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-slate-50 border-b border-slate-200">
                        <tr>
                            <th class="px-5 py-3.5 text-left font-semibold text-slate-600">Дата</th>
                            <th class="px-5 py-3.5 text-left font-semibold text-slate-600">Группа</th>
                            <th class="px-5 py-3.5 text-left font-semibold text-slate-600">Пара</th>
                            <th class="px-5 py-3.5 text-left font-semibold text-slate-600">Предмет</th>
                            <th class="px-5 py-3.5 text-left font-semibold text-slate-600">Комментарий</th>
                            <th class="px-5 py-3.5 text-right font-semibold text-slate-600">Действия</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($list as $r): ?>
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="px-5 py-4 whitespace-nowrap text-slate-700"><?= e($r['date']) ?></td>
                                <td class="px-5 py-4">
                                    <span class="inline-flex items-center rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700"><?= e($r['grp']) ?></span>
                                </td>
                                <td class="px-5 py-4">
                                    <span class="inline-flex items-center justify-center h-8 w-8 rounded-lg bg-indigo-50 text-indigo-700 font-semibold text-xs border border-indigo-100"><?= $r['lesson_num'] ?></span>
                                </td>
                                <td class="px-5 py-4 font-medium text-slate-900"><?= e($r['subject']) ?></td>
                                <td class="px-5 py-4 text-slate-500 max-w-xs truncate">
                                    <?= !empty(trim((string)$r['comment'])) ? e($r['comment']) : '<span class="text-slate-400">—</span>' ?>
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex items-center justify-end gap-2">
                                        <button type="button"
                                                class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-slate-200 bg-white text-xs font-medium text-slate-700 hover:bg-slate-50 transition-colors"
                                                data-edit-replacement
                                                data-date="<?= e($r['date']) ?>"
                                                data-group-id="<?= e((string)$r['group_id']) ?>"
                                                data-lesson-num="<?= e((string)$r['lesson_num']) ?>"
                                                data-subject-id="<?= e((string)$r['subject_id']) ?>"
                                                data-teacher-id="<?= e((string)$r['teacher_id']) ?>"
                                                data-room-id="<?= e((string)$r['room_id']) ?>"
                                                data-comment="<?= e((string)$r['comment']) ?>">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931z"/></svg>
                                            Редактировать
                                        </button>
                                        <?php if (can('delete_replacement')): ?>
                                        <form method="post" class="inline-flex">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                                            <button type="submit"
                                                    data-confirm="Запись о замене будет удалена. Это действие нельзя отменить."
                                                    data-confirm-title="Удалить замену"
                                                    data-confirm-ok="Удалить"
                                                    class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-rose-200 bg-rose-50 text-xs font-medium text-rose-700 hover:bg-rose-100 transition-colors">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0"/></svg>
                                            Удалить
                                            </button>
                                        </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="lg:hidden p-4 grid grid-cols-1 md:grid-cols-2 gap-4">
                <?php foreach ($list as $r): ?>
                    <article class="border border-slate-200 rounded-2xl p-4 bg-slate-50/40">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="text-sm font-semibold text-slate-900"><?= e($r['subject']) ?></p>
                                <p class="text-xs text-slate-500 mt-1"><?= e($r['date']) ?></p>
                            </div>
                            <span class="inline-flex items-center justify-center h-9 w-9 rounded-lg bg-indigo-50 text-indigo-700 font-semibold text-sm border border-indigo-100"><?= $r['lesson_num'] ?></span>
                        </div>
                        <div class="mt-3 flex flex-wrap gap-2">
                            <span class="inline-flex items-center rounded-lg bg-white border border-slate-200 px-2.5 py-1 text-xs font-medium text-slate-700"><?= e($r['grp']) ?></span>
                            <?php if (!empty(trim((string)$r['comment']))): ?>
                                <span class="inline-flex items-center rounded-lg bg-white border border-slate-200 px-2.5 py-1 text-xs text-slate-500"><?= e($r['comment']) ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="mt-4 flex gap-2">
                            <button type="button"
                                    class="flex-1 inline-flex items-center justify-center gap-1.5 px-3 py-2.5 rounded-xl border border-slate-200 bg-white text-sm font-medium text-slate-700 hover:bg-slate-50 transition-colors"
                                    data-edit-replacement
                                    data-date="<?= e($r['date']) ?>"
                                    data-group-id="<?= e((string)$r['group_id']) ?>"
                                    data-lesson-num="<?= e((string)$r['lesson_num']) ?>"
                                    data-subject-id="<?= e((string)$r['subject_id']) ?>"
                                    data-teacher-id="<?= e((string)$r['teacher_id']) ?>"
                                    data-room-id="<?= e((string)$r['room_id']) ?>"
                                    data-comment="<?= e((string)$r['comment']) ?>">
                                Редактировать
                            </button>
                            <?php if (can('delete_replacement')): ?>
                            <form method="post" class="flex-1">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                                <button type="submit"
                                        data-confirm="Запись о замене будет удалена. Это действие нельзя отменить."
                                        data-confirm-title="Удалить замену"
                                        data-confirm-ok="Удалить"
                                        class="w-full inline-flex items-center justify-center gap-1.5 px-3 py-2.5 rounded-xl border border-rose-200 bg-rose-50 text-sm font-medium text-rose-700 hover:bg-rose-100 transition-colors">
                                    Удалить
                                </button>
                            </form>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="p-10 sm:p-14 text-center">
                <div class="mx-auto h-16 w-16 rounded-2xl bg-slate-100 text-slate-500 flex items-center justify-center">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m3.75 9v6m3-3H9m1.5-12H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"/></svg>
                </div>
                <h3 class="mt-5 text-lg font-semibold text-slate-900">Пока нет замен</h3>
                <p class="mt-2 text-sm text-slate-500 max-w-md mx-auto">Добавьте первую замену — она появится здесь и в публичном расписании.</p>
                <button type="button" data-add-replacement data-date="<?= e(date('Y-m-d')) ?>" class="mt-6 inline-flex items-center justify-center px-4 py-2.5 rounded-xl bg-indigo-600 text-sm font-medium text-white hover:bg-indigo-700 transition-colors">
                    Добавить замену
                </button>
            </div>
        <?php endif; ?>
    </section>
</div>

<!-- Add/Edit replacement modal -->
<div id="replacementModal" class="modal-root fixed inset-0 z-[70] hidden" aria-hidden="true">
    <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-[2px]" data-modal-close></div>
    <div class="relative min-h-full flex items-end sm:items-center justify-center p-4">
        <div class="w-full max-w-3xl bg-white border border-slate-200 rounded-2xl shadow-xl overflow-hidden modal-scroll overflow-y-auto">
            <div class="px-5 sm:px-6 py-4 border-b border-slate-200 flex items-start justify-between gap-4 sticky top-0 bg-white z-10">
                <div>
                    <h2 data-modal-title class="text-lg font-semibold text-slate-900">Новая замена</h2>
                    <p class="mt-1 text-sm text-slate-500">Заполните данные замены. Поля и обработка остаются стандартными для текущего PHP-обработчика.</p>
                </div>
                <button type="button" data-modal-close class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 text-slate-500 hover:bg-slate-50 hover:text-slate-700 transition-colors" aria-label="Закрыть">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <form method="post" class="p-5 sm:p-6">
                <?= csrf_field() ?>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    <label class="block">
                        <span class="block text-sm font-medium text-slate-700 mb-1.5">Дата</span>
                        <input class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-900 shadow-sm outline-none transition focus:border-indigo-400 focus:ring-4 focus:ring-indigo-100" type="date" name="date" value="<?= e(date('Y-m-d')) ?>" required>
                    </label>

                    <label class="block">
                        <span class="block text-sm font-medium text-slate-700 mb-1.5">Группа</span>
                        <select class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-900 shadow-sm outline-none transition focus:border-indigo-400 focus:ring-4 focus:ring-indigo-100" name="group_id">
                            <?php foreach ($groups as $g): ?>
                                <option value="<?= $g['id'] ?>"><?= e($g['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>

                    <label class="block">
                        <span class="block text-sm font-medium text-slate-700 mb-1.5">№ пары</span>
                        <input class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-900 shadow-sm outline-none transition focus:border-indigo-400 focus:ring-4 focus:ring-indigo-100" type="number" name="lesson_num" min="1" max="7" value="1" required>
                    </label>

                    <label class="block">
                        <span class="block text-sm font-medium text-slate-700 mb-1.5">Предмет</span>
                        <select class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-900 shadow-sm outline-none transition focus:border-indigo-400 focus:ring-4 focus:ring-indigo-100" name="subject_id">
                            <?php foreach ($subjects as $s): ?>
                                <option value="<?= $s['id'] ?>"><?= e($s['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>

                    <label class="block">
                        <span class="block text-sm font-medium text-slate-700 mb-1.5">Преподаватель</span>
                        <select class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-900 shadow-sm outline-none transition focus:border-indigo-400 focus:ring-4 focus:ring-indigo-100" name="teacher_id">
                            <?php foreach ($teachers as $t): ?>
                                <option value="<?= $t['id'] ?>"><?= e($t['short_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>

                    <label class="block">
                        <span class="block text-sm font-medium text-slate-700 mb-1.5">Кабинет</span>
                        <select class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-900 shadow-sm outline-none transition focus:border-indigo-400 focus:ring-4 focus:ring-indigo-100" name="room_id">
                            <?php foreach ($rooms as $r): ?>
                                <option value="<?= $r['id'] ?>"><?= e($r['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>

                    <label class="block sm:col-span-2 lg:col-span-3">
                        <span class="block text-sm font-medium text-slate-700 mb-1.5">Комментарий</span>
                        <input class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-indigo-400 focus:ring-4 focus:ring-indigo-100" name="comment" placeholder="Причина замены или примечание">
                    </label>
                </div>

                <div class="mt-6 flex flex-col-reverse sm:flex-row sm:justify-end gap-3 pt-5 border-t border-slate-100">
                    <button type="button" data-modal-close class="inline-flex items-center justify-center px-4 py-2.5 rounded-xl border border-slate-200 bg-white text-sm font-medium text-slate-700 hover:bg-slate-50 transition-colors">
                        Отмена
                    </button>
                    <button data-modal-submit class="inline-flex items-center justify-center px-5 py-2.5 rounded-xl bg-indigo-600 text-sm font-medium text-white shadow-sm shadow-indigo-200 hover:bg-indigo-700 transition-colors">
                        Сохранить замену
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
