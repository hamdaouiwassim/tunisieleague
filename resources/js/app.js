import './bootstrap';

document.addEventListener('DOMContentLoaded', () => {
    const wysiwygEditors = document.querySelectorAll('[data-wysiwyg-editor]');
    if (wysiwygEditors.length > 0) {
        import('quill').then(({ default: Quill }) => {
            wysiwygEditors.forEach((container) => {
                const targetSelector = container.getAttribute('data-target');
                const target = targetSelector ? document.querySelector(targetSelector) : null;
                if (!target) return;

                const dir = container.getAttribute('data-dir') || 'rtl';

                const quill = new Quill(container, {
                    theme: 'snow',
                    modules: {
                        table: true,
                        toolbar: [
                            [{ header: [2, 3, false] }],
                            ['bold', 'italic', 'underline', 'strike'],
                            [{ list: 'ordered' }, { list: 'bullet' }],
                            ['blockquote', 'link', 'table'],
                            [{ direction: 'rtl' }, { align: [] }],
                            ['clean'],
                        ],
                    },
                });

                const tableModule = quill.getModule('table');
                if (tableModule) {
                    const tableBar = document.createElement('div');
                    tableBar.className = 'mb-2 flex flex-wrap items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-[11px]';
                    const actions = [
                        ['+ جدول 3×3', () => tableModule.insertTable(3, 3)],
                        ['+ صف', () => tableModule.insertRowBelow()],
                        ['+ عمود', () => tableModule.insertColumnRight()],
                        ['− صف', () => tableModule.deleteRow()],
                        ['− عمود', () => tableModule.deleteColumn()],
                        ['حذف الجدول', () => tableModule.deleteTable()],
                    ];
                    actions.forEach(([label, handler]) => {
                        const btn = document.createElement('button');
                        btn.type = 'button';
                        btn.textContent = label;
                        btn.className = 'rounded border border-slate-300 bg-white px-2 py-0.5 font-semibold text-slate-700 hover:bg-slate-100';
                        btn.addEventListener('click', () => {
                            quill.focus();
                            handler();
                        });
                        tableBar.appendChild(btn);
                    });
                    container.parentNode?.insertBefore(tableBar, container.previousElementSibling || container);
                }

                quill.root.setAttribute('dir', dir);

                const initialValue = target.value.trim();
                if (initialValue !== '') {
                    if (initialValue.startsWith('<')) {
                        quill.clipboard.dangerouslyPasteHTML(initialValue);
                    } else {
                        quill.setText(initialValue);
                    }
                }

                if (dir === 'rtl' && initialValue === '') {
                    quill.format('direction', 'rtl');
                    quill.format('align', 'right');
                }

                const form = container.closest('form');
                const wordCountEl = form?.querySelector('[data-word-count]');
                const readingTimeEl = form?.querySelector('[data-reading-time]');
                const readingMinutesInput = form?.querySelector('[data-reading-minutes-input]');

                const syncToTarget = () => {
                    const html = quill.getSemanticHTML().trim();
                    const plainText = quill.getText().trim();
                    target.value = plainText === '' ? '' : html;

                    const words = plainText === '' ? 0 : plainText.split(/\s+/).filter(Boolean).length;
                    const minutes = Math.max(1, Math.ceil(words / 200));

                    if (wordCountEl) wordCountEl.textContent = String(words);
                    if (readingTimeEl) readingTimeEl.textContent = String(minutes);
                    if (readingMinutesInput) readingMinutesInput.value = String(minutes);
                };

                syncToTarget();
                quill.on('text-change', syncToTarget);

                if (form) {
                    form.addEventListener('submit', syncToTarget);
                }
            });
        });
    }

    // Live Arabic slug generation when creating/editing blog articles
    const slugSource = document.querySelector('[data-slug-source]');
    const slugTarget = document.querySelector('[data-slug-target]');
    if (slugSource && slugTarget) {
        let slugManuallyEdited = false;

        slugTarget.addEventListener('input', () => {
            slugManuallyEdited = slugTarget.value.trim() !== '';
        });

        const toArabicSlug = (value) => value
            .replace(/[\u064B-\u065F\u0670\u0640]/g, '')
            .replace(/[^\p{L}\p{N}]+/gu, '-')
            .replace(/^-+|-+$/g, '')
            .toLowerCase();

        slugSource.addEventListener('input', () => {
            if (!slugManuallyEdited) {
                slugTarget.value = toArabicSlug(slugSource.value);
            }
        });
    }

    // Copy article link button
    document.querySelectorAll('[data-copy-link]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const url = btn.getAttribute('data-copy-link');
            const label = btn.getAttribute('data-copy-label') || 'نسخ الرابط';
            const copiedLabel = btn.getAttribute('data-copied-label') || 'تم النسخ!';
            if (!url) return;

            try {
                await navigator.clipboard.writeText(url);
                btn.textContent = copiedLabel;
                setTimeout(() => {
                    btn.textContent = label;
                }, 2000);
            } catch {
                // Fallback ignored
            }
        });
    });

    // Real-time live match clock (synchronized with server time)
    const liveClocks = document.querySelectorAll('[data-live-clock]');
    if (liveClocks.length > 0) {
        const firstServerNow = document.querySelector('[data-live-clock][data-server-now]')?.getAttribute('data-server-now');
        window.__serverOffsetMs = firstServerNow && !Number.isNaN(Date.parse(firstServerNow))
            ? Date.parse(firstServerNow) - Date.now()
            : 0;

        const updateClocks = () => {
            const nowMs = Date.now() + (window.__serverOffsetMs || 0);
            liveClocks.forEach((el) => {
                const status = el.getAttribute('data-status') || 'live';
                const phase = el.getAttribute('data-phase') || '';
                const startedAt = el.getAttribute('data-started-at');
                const showSeconds = el.getAttribute('data-show-seconds') === 'true';
                const firstHalfAddedTime = parseInt(el.getAttribute('data-first-half-added-time') || '0', 10) || 0;
                const addedTime = parseInt(el.getAttribute('data-added-time') || '0', 10) || 0;
                const autoFinish = el.getAttribute('data-auto-finish') === 'true';

                if (status === 'finished') {
                    el.textContent = 'انتهت';
                    return;
                }

                if (phase === 'halftime') {
                    el.textContent = "استراحة (45')";
                    return;
                }

                if (!startedAt) {
                    return;
                }

                const startedMs = Date.parse(startedAt);
                if (Number.isNaN(startedMs)) {
                    return;
                }

                const elapsedSec = Math.max(0, Math.floor((nowMs - startedMs) / 1000));
                const baseMinute = phase === 'second_half' ? 46 : 1;
                const minute = baseMinute + Math.floor(elapsedSec / 60);
                const sec = String(elapsedSec % 60).padStart(2, '0');

                if (phase === 'second_half' && autoFinish && minute >= 90 + addedTime) {
                    el.textContent = 'انتهت';
                    return;
                }

                let minuteDisplay = `${minute}'`;
                if (phase === 'first_half' && minute > 45 && firstHalfAddedTime > 0) {
                    minuteDisplay = `45+${minute - 45}'`;
                } else if (phase === 'second_half' && minute > 90 && addedTime > 0) {
                    minuteDisplay = `90+${minute - 90}'`;
                }

                el.textContent = showSeconds
                    ? `${minuteDisplay} (${String(minute - 1).padStart(2, '0')}:${sec})`
                    : `مباشر ${minuteDisplay}`;
            });
        };

        window.__updateLiveClocks = updateClocks;
        updateClocks();
        setInterval(updateClocks, 1000);
    }

    // Bulk checkbox selection for admin tables
    document.querySelectorAll('[data-bulk-container]').forEach((container) => {
        const selectAll = container.querySelector('[data-select-all]');
        const bulkForm = container.querySelector('[data-bulk-form]');
        const bulkBtn = container.querySelector('[data-bulk-delete-btn]');
        const getRows = () => Array.from(container.querySelectorAll('[data-row-checkbox]'));

        const syncState = () => {
            const rows = getRows();
            const checkedCount = rows.filter((cb) => cb.checked).length;

            if (selectAll) {
                selectAll.checked = rows.length > 0 && checkedCount === rows.length;
                selectAll.indeterminate = checkedCount > 0 && checkedCount < rows.length;
            }

            if (bulkBtn) {
                bulkBtn.disabled = checkedCount === 0;
                bulkBtn.textContent = checkedCount > 0 ? `حذف المحدد (${checkedCount})` : 'حذف المحدد';
            }
        };

        selectAll?.addEventListener('change', () => {
            getRows().forEach((cb) => {
                cb.checked = selectAll.checked;
            });
            syncState();
        });

        container.addEventListener('change', (e) => {
            if (e.target.matches('[data-row-checkbox]')) {
                syncState();
            }
        });

        bulkForm?.addEventListener('submit', (e) => {
            const selected = getRows().filter((cb) => cb.checked).map((cb) => cb.value);
            if (selected.length === 0) {
                e.preventDefault();
                return;
            }

            if (!window.confirm(`هل أنت متأكد من حذف العناصر المحددة (${selected.length})؟`)) {
                e.preventDefault();
                return;
            }

            bulkForm.querySelectorAll('input[name="ids[]"]').forEach((el) => el.remove());
            selected.forEach((id) => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'ids[]';
                input.value = id;
                bulkForm.appendChild(input);
            });
        });

        syncState();
    });

    // Global loading spinner for all form submit buttons
    const spinnerSvg = '<svg class="h-4 w-4 animate-spin shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" aria-hidden="true"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>';

    document.addEventListener('submit', (e) => {
        if (e.defaultPrevented) {
            return;
        }

        const form = e.target;
        if (!(form instanceof HTMLFormElement)) {
            return;
        }

        const submitBtn = e.submitter instanceof HTMLButtonElement
            ? e.submitter
            : form.querySelector('button[type="submit"], button:not([type])');

        if (!submitBtn || submitBtn.dataset.loadingActive === 'true') {
            return;
        }

        submitBtn.dataset.loadingActive = 'true';
        submitBtn.dataset.originalHtml = submitBtn.innerHTML;
        submitBtn.classList.add('inline-flex', 'items-center', 'justify-center', 'gap-2', 'opacity-80', 'cursor-wait');
        submitBtn.innerHTML = `${spinnerSvg}<span>${submitBtn.textContent.trim()}</span>`;

        setTimeout(() => {
            submitBtn.disabled = true;
        }, 0);
    });

    window.addEventListener('pageshow', (e) => {
        if (!e.persisted) return;
        document.querySelectorAll('[data-loading-active="true"]').forEach((btn) => {
            btn.disabled = false;
            btn.dataset.loadingActive = 'false';
            btn.classList.remove('opacity-80', 'cursor-wait');
            if (btn.dataset.originalHtml) {
                btn.innerHTML = btn.dataset.originalHtml;
            }
        });
    });
});
