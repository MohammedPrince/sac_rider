/* Small helpers for every admin page. */
(function () {
    'use strict';

    // Mobile: open / close the sidebar.
    const toggle = document.querySelector('[data-menu-toggle]');
    const sidebar = document.querySelector('.sidebar');
    if (toggle && sidebar) {
        toggle.addEventListener('click', () => {
            const open = sidebar.classList.toggle('open');
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
    }

    // Forms with data-confirm ask before submitting (delete, status changes).
    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (e) => {
            if (!window.confirm(form.getAttribute('data-confirm'))) e.preventDefault();
        });
    });

    // Lists with "Delete selected": a select-all box, a count, and a button that works only with a selection.
    const bulk = document.querySelector('[data-bulk]');
    if (bulk) {
        const items = () => Array.from(document.querySelectorAll('[data-bulk-item]'));
        const all = document.querySelector('[data-bulk-all]');
        const count = bulk.querySelector('[data-bulk-count]');
        const submit = bulk.querySelector('[data-bulk-submit]');
        const update = () => {
            const ticked = items().filter((i) => i.checked).length;
            submit.disabled = ticked === 0;
            count.hidden = ticked === 0;
            count.textContent = count.getAttribute('data-template').replace('#', ticked);
            if (all) {
                all.checked = ticked > 0 && ticked === items().length;
                all.indeterminate = ticked > 0 && ticked < items().length;
            }
        };
        items().forEach((i) => i.addEventListener('change', update));
        if (all) all.addEventListener('change', () => { items().forEach((i) => { i.checked = all.checked; }); update(); });
        update();
    }

    // Copy buttons: data-copy="#element" copies that element's text.
    document.querySelectorAll('[data-copy]').forEach((button) => {
        button.addEventListener('click', async () => {
            const source = document.querySelector(button.getAttribute('data-copy'));
            if (!source) return;
            const label = button.textContent;
            try {
                await navigator.clipboard.writeText(source.textContent.trim());
                button.textContent = button.getAttribute('data-copied') || label;
                setTimeout(() => { button.textContent = label; }, 1500);
            } catch (e) {
                // No clipboard (plain http): select the text so it can be copied by hand.
                const range = document.createRange();
                range.selectNodeContents(source);
                const selection = window.getSelection();
                selection.removeAllRanges();
                selection.addRange(range);
            }
        });
    });

    // Plan form: show only the weeks the plan has, and highlight chosen days.
    const weeksInput = document.querySelector('[data-plan-weeks]');
    if (weeksInput) {
        const showWeeks = () => {
            const n = Number(weeksInput.value) || 1;
            document.querySelectorAll('[data-week-row]').forEach((row) => {
                row.hidden = Number(row.getAttribute('data-week-row')) > n;
            });
        };
        weeksInput.addEventListener('input', showWeeks);
        showWeeks();
    }
    document.querySelectorAll('.plan-grid select').forEach((select) => {
        const mark = () => select.classList.toggle('filled', select.value !== '');
        select.addEventListener('change', mark);
        mark();
    });

    // Plan assignment: show the rider or group picker.
    const target = document.querySelector('[data-assign-target]');
    if (target) {
        const update = () => {
            document.querySelectorAll('[data-assign-field]').forEach((f) => {
                f.hidden = f.getAttribute('data-assign-field') !== target.value;
            });
        };
        target.addEventListener('change', update);
        update();
    }
})();
