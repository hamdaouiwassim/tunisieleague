import './bootstrap';
import Quill from 'quill';

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-wysiwyg-editor]').forEach((container) => {
        const targetSelector = container.getAttribute('data-target');
        const target = targetSelector ? document.querySelector(targetSelector) : null;
        if (!target) return;

        const dir = container.getAttribute('data-dir') || 'rtl';

        const quill = new Quill(container, {
            theme: 'snow',
            modules: {
                toolbar: [
                    [{ header: [2, 3, false] }],
                    ['bold', 'italic', 'underline', 'strike'],
                    [{ list: 'ordered' }, { list: 'bullet' }],
                    ['blockquote', 'link'],
                    [{ direction: 'rtl' }, { align: [] }],
                    ['clean'],
                ],
            },
        });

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

        const syncToTarget = () => {
            const html = quill.getSemanticHTML().trim();
            const plainText = quill.getText().trim();
            target.value = plainText === '' ? '' : html;
        };

        quill.on('text-change', syncToTarget);

        const form = container.closest('form');
        if (form) {
            form.addEventListener('submit', syncToTarget);
        }
    });

    // Real-time live match clock
    const liveClocks = document.querySelectorAll('[data-live-clock]');
    if (liveClocks.length > 0) {
        const updateClocks = () => {
            const nowMs = Date.now();
            liveClocks.forEach((el) => {
                const phase = el.getAttribute('data-phase') || '';
                const startedAt = el.getAttribute('data-started-at');
                const showSeconds = el.getAttribute('data-show-seconds') === 'true';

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

                el.textContent = showSeconds ? `${minute}' (${String(minute - 1).padStart(2, '0')}:${sec})` : `مباشر ${minute}'`;
            });
        };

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
});
