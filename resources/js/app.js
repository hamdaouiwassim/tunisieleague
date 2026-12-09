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
});
