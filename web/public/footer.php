            </div>
        </main>

        <footer class="border-t border-slate-200 bg-white">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-5">
                <div class="flex flex-col sm:flex-row items-center justify-between gap-3 text-sm text-slate-500">
                    <div class="flex items-center gap-2">
                        <span class="inline-flex h-6 w-6 items-center justify-center rounded-md bg-indigo-50 text-indigo-600">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10m-12 9h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v11a2 2 0 002 2z"/></svg>
                        </span>
                        <span>Schedule Service</span>
                        <span class="text-slate-300">•</span>
                        <span>Расписание колледжа</span>
                    </div>
                    <div class="text-slate-400">Актуальное расписание и замены</div>
                </div>
            </div>
        </footer>
    </div>

    <!-- Toast container -->
    <div id="toastContainer" class="fixed bottom-4 right-4 z-[80] flex flex-col gap-3 w-[calc(100vw-2rem)] max-w-sm pointer-events-none"></div>

    <!-- Confirm modal -->
    <div id="confirmModal" class="fixed inset-0 z-[70] hidden" aria-hidden="true">
        <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-[2px]" data-confirm-cancel></div>
        <div class="relative min-h-full flex items-end sm:items-center justify-center p-4">
            <div class="w-full max-w-md rounded-2xl bg-white border border-slate-200 shadow-xl p-6 transform transition-all">
                <div class="flex items-start gap-4">
                    <div class="h-11 w-11 rounded-full bg-rose-50 text-rose-600 flex items-center justify-center shrink-0">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z"/></svg>
                    </div>
                    <div class="min-w-0">
                        <h3 id="confirmTitle" class="text-lg font-semibold text-slate-900">Подтвердите действие</h3>
                        <p id="confirmMessage" class="mt-1 text-sm text-slate-600">Вы уверены, что хотите продолжить?</p>
                    </div>
                </div>
                <div class="mt-6 flex flex-col-reverse sm:flex-row sm:justify-end gap-3">
                    <button type="button" id="confirmCancelBtn" class="inline-flex items-center justify-center px-4 py-2.5 rounded-xl border border-slate-200 bg-white text-sm font-medium text-slate-700 hover:bg-slate-50 transition-colors">Отмена</button>
                    <button type="button" id="confirmOkBtn" class="inline-flex items-center justify-center px-4 py-2.5 rounded-xl bg-rose-600 text-sm font-medium text-white hover:bg-rose-700 shadow-sm transition-colors">Удалить</button>
                </div>
            </div>
        </div>
    </div>

    <script>
    (function () {
        // Mobile menu
        const menuBtn = document.getElementById('mobileMenuBtn');
        const mobileMenu = document.getElementById('mobileMenu');
        if (menuBtn && mobileMenu) {
            menuBtn.addEventListener('click', function () {
                const isHidden = mobileMenu.classList.toggle('hidden');
                menuBtn.setAttribute('aria-expanded', String(!isHidden));
            });
        }

        // Toasts
        const toastContainer = document.getElementById('toastContainer');
        window.showToast = function (message, type) {
            if (!toastContainer || !message) return;
            const tone = type === 'error'
                ? { wrap: 'bg-white border-rose-200 text-slate-800', icon: 'text-rose-600 bg-rose-50', label: 'Ошибка' }
                : { wrap: 'bg-white border-emerald-200 text-slate-800', icon: 'text-emerald-600 bg-emerald-50', label: 'Готово' };

            const el = document.createElement('div');
            el.className = 'toast-enter pointer-events-auto flex items-start gap-3 rounded-2xl border shadow-lg shadow-slate-200/60 p-4 ' + tone.wrap;
            const icon = document.createElement('div');
            icon.className = 'h-9 w-9 rounded-xl flex items-center justify-center shrink-0 ' + tone.icon;
            const iconSvg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
            iconSvg.setAttribute('xmlns', 'http://www.w3.org/2000/svg');
            iconSvg.setAttribute('class', 'h-5 w-5');
            iconSvg.setAttribute('viewBox', '0 0 24 24');
            iconSvg.setAttribute('fill', 'none');
            iconSvg.setAttribute('stroke', 'currentColor');
            iconSvg.setAttribute('stroke-width', '1.8');
            const iconPath = document.createElementNS('http://www.w3.org/2000/svg', 'path');
            iconPath.setAttribute('stroke-linecap', 'round');
            iconPath.setAttribute('stroke-linejoin', 'round');
            iconPath.setAttribute('d', type === 'error'
                ? 'M12 9v3.75m9.303 3.376c-.866 1.5.217 3.374-1.948 3.374H4.645c-1.73 0-2.813-1.874-1.948-3.374L10.051 3.378c.866-1.5 3.032-1.5 3.898 0l7.354 12.748zM12 15.75h.007v.008H12v-.008z'
                : 'M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z');
            iconSvg.appendChild(iconPath);
            icon.appendChild(iconSvg);

            const content = document.createElement('div');
            content.className = 'min-w-0 flex-1';
            const title = document.createElement('p');
            title.className = 'text-sm font-semibold text-slate-900';
            title.textContent = tone.label;
            const body = document.createElement('p');
            body.className = 'text-sm text-slate-600 mt-0.5 break-words';
            body.textContent = message;
            content.append(title, body);

            const closeBtn = document.createElement('button');
            closeBtn.type = 'button';
            closeBtn.className = 'shrink-0 text-slate-400 hover:text-slate-700 transition-colors';
            closeBtn.setAttribute('aria-label', 'Закрыть');
            closeBtn.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>';

            el.append(icon, content, closeBtn);
            const close = () => {
                el.classList.remove('toast-enter');
                el.classList.add('toast-leave');
                setTimeout(() => el.remove(), 180);
            };
            el.querySelector('button').addEventListener('click', close);
            toastContainer.appendChild(el);
            setTimeout(close, 3800);
        };

        // Toasts from PHP-rendered notes
        document.querySelectorAll('[data-toast]').forEach((node) => {
            const msg = node.getAttribute('data-toast');
            const type = node.getAttribute('data-toast-type') || 'success';
            if (msg) showToast(msg, type);
        });

        // Toasts from URL status
        const params = new URLSearchParams(window.location.search);
        const status = params.get('status');
        if (status === 'success') showToast('Действие выполнено успешно.', 'success');
        if (status === 'saved') showToast('Замена сохранена.', 'success');
        if (status === 'deleted') showToast('Запись удалена.', 'success');
        if (status === 'error') showToast('Не удалось выполнить действие. Проверьте данные.', 'error');

        // Confirm modal for delete forms (POST + CSRF)
        const confirmModal = document.getElementById('confirmModal');
        const confirmTitle = document.getElementById('confirmTitle');
        const confirmMessage = document.getElementById('confirmMessage');
        const confirmOkBtn = document.getElementById('confirmOkBtn');
        const confirmCancelBtn = document.getElementById('confirmCancelBtn');
        let pendingForm = null;

        function openConfirm(options) {
            pendingForm = options.form || null;
            confirmTitle.textContent = options.title || 'Подтвердите действие';
            confirmMessage.textContent = options.message || 'Вы уверены, что хотите продолжить?';
            confirmOkBtn.textContent = options.okText || 'Удалить';
            confirmModal.classList.remove('hidden');
            confirmModal.setAttribute('aria-hidden', 'false');
            document.body.classList.add('overflow-hidden');
            confirmOkBtn.focus();
        }
        function closeConfirm() {
            confirmModal.classList.add('hidden');
            confirmModal.setAttribute('aria-hidden', 'true');
            document.body.classList.remove('overflow-hidden');
            pendingForm = null;
        }

        if (confirmModal) {
            confirmCancelBtn.addEventListener('click', closeConfirm);
            confirmModal.querySelectorAll('[data-confirm-cancel]').forEach((el) => el.addEventListener('click', closeConfirm));
            confirmOkBtn.addEventListener('click', function () {
                if (pendingForm) pendingForm.submit();
                closeConfirm();
            });
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && !confirmModal.classList.contains('hidden')) closeConfirm();
            });
        }

        document.addEventListener('click', function (e) {
            const link = e.target.closest('[data-confirm]');
            if (!link) return;
            e.preventDefault();
            openConfirm({
                form: link.closest('form'),
                title: link.getAttribute('data-confirm-title') || 'Удалить запись',
                message: link.getAttribute('data-confirm') || 'Вы уверены, что хотите удалить эту запись?',
                okText: link.getAttribute('data-confirm-ok') || 'Удалить'
            });
        });

        // Generic modal toggles (admin add/edit)
        function openModal(modal) {
            if (!modal) return;
            modal.classList.remove('hidden');
            modal.setAttribute('aria-hidden', 'false');
            document.body.classList.add('overflow-hidden');
            const first = modal.querySelector('input, select, textarea, button');
            if (first) first.focus({ preventScroll: true });
        }
        function closeModal(modal) {
            if (!modal) return;
            modal.classList.add('hidden');
            modal.setAttribute('aria-hidden', 'true');
            if (!document.querySelector('.modal-root:not(.hidden)') && (!confirmModal || confirmModal.classList.contains('hidden'))) {
                document.body.classList.remove('overflow-hidden');
            }
        }

        document.addEventListener('click', function (e) {
            const openBtn = e.target.closest('[data-modal-open]');
            if (openBtn) {
                const modal = document.getElementById(openBtn.getAttribute('data-modal-open'));
                openModal(modal);
                return;
            }
            const closeBtn = e.target.closest('[data-modal-close]');
            if (closeBtn) {
                const modal = closeBtn.closest('.modal-root');
                closeModal(modal);
            }
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                document.querySelectorAll('.modal-root:not(.hidden)').forEach(closeModal);
            }
        });

        // Admin: prefill edit modal
        document.addEventListener('click', function (e) {
            const btn = e.target.closest('[data-edit-replacement]');
            if (!btn) return;
            const modal = document.getElementById('replacementModal');
            if (!modal) return;
            const form = modal.querySelector('form');
            if (!form) return;
            const map = {
                date: 'date',
                group_id: 'groupId',
                lesson_num: 'lessonNum',
                subject_id: 'subjectId',
                teacher_id: 'teacherId',
                room_id: 'roomId',
                comment: 'comment'
            };
            Object.keys(map).forEach((field) => {
                const input = form.querySelector('[name="' + field + '"]');
                if (input) input.value = btn.dataset[map[field]] || '';
            });
            const title = modal.querySelector('[data-modal-title]');
            const submit = modal.querySelector('[data-modal-submit]');
            if (title) title.textContent = 'Редактировать замену';
            if (submit) submit.textContent = 'Сохранить изменения';
            openModal(modal);
        });

        // Admin: reset modal for "add"
        document.addEventListener('click', function (e) {
            const btn = e.target.closest('[data-add-replacement]');
            if (!btn) return;
            const modal = document.getElementById('replacementModal');
            if (!modal) return;
            const form = modal.querySelector('form');
            if (form) {
                form.reset();
                const dateInput = form.querySelector('[name="date"]');
                if (dateInput && btn.dataset.date) dateInput.value = btn.dataset.date;
            }
            const title = modal.querySelector('[data-modal-title]');
            const submit = modal.querySelector('[data-modal-submit]');
            if (title) title.textContent = 'Новая замена';
            if (submit) submit.textContent = 'Сохранить замену';
            openModal(modal);
        });

        // Schedule: client-side quick filter
        const scheduleSearch = document.getElementById('scheduleSearch');
        if (scheduleSearch) {
            const items = Array.from(document.querySelectorAll('[data-schedule-item]'));
            const emptyState = document.getElementById('scheduleEmptySearch');
            const counter = document.getElementById('scheduleVisibleCount');
            const applyFilter = function () {
                const q = scheduleSearch.value.trim().toLowerCase();
                let visible = 0;
                items.forEach((item) => {
                    const hay = (item.getAttribute('data-search') || item.textContent || '').toLowerCase();
                    const match = !q || hay.indexOf(q) !== -1;
                    item.classList.toggle('hidden', !match);
                    if (match) visible++;
                });
                if (counter) counter.textContent = String(visible);
                if (emptyState) emptyState.classList.toggle('hidden', visible !== 0);
            };
            scheduleSearch.addEventListener('input', applyFilter);
            applyFilter();
        }
    })();
    </script>
</body>
</html>
