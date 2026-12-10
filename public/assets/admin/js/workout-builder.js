/*
 * Workout builder: edits the steps JSON in <input name="steps_json">.
 * Shape: [{kind, duration (s), low, high, cue_en, cue_ar}, {kind: "repeat", times, steps: [...]}]
 * Labels come from window.SAC_BUILDER (set by the Blade view, in the page language).
 */
(function () {
    'use strict';

    const root = document.getElementById('workout-builder');
    if (!root) return;

    const cfg = window.SAC_BUILDER || {};
    const t = cfg.labels || {};
    const kinds = cfg.kinds || {};
    const input = document.querySelector('input[name="steps_json"]');
    const list = root.querySelector('[data-steps]');
    const chart = root.querySelector('[data-chart]');
    const totalEl = document.querySelector('[data-total]');
    const preview = document.querySelector('[data-preview]');
    const ftp = Number(cfg.exampleFtp || 155);

    const DEFAULTS = {
        warmup: [10, 50, 65], interval: [5, 88, 94], recovery: [3, 50, 55],
        cooldown: [8, 45, 55], free: [20, 56, 75],
    };

    let steps;
    try { steps = JSON.parse(input.value || '[]'); } catch (e) { steps = []; }
    if (!Array.isArray(steps)) steps = [];

    function newStep(kind) {
        const d = DEFAULTS[kind] || DEFAULTS.interval;
        return { kind: kind, duration: d[0] * 60, low: d[1], high: d[2], cue_en: '', cue_ar: '' };
    }

    function el(tag, attrs, children) {
        const node = document.createElement(tag);
        Object.entries(attrs || {}).forEach(([k, v]) => {
            if (k === 'text') node.textContent = v;
            else if (k.startsWith('on')) node.addEventListener(k.slice(2), v);
            else node.setAttribute(k, v);
        });
        (children || []).forEach((c) => c && node.appendChild(c));
        return node;
    }

    function field(label, control) {
        return el('div', {}, [el('label', { text: label }), control]);
    }

    function numberInput(value, step, min, max, onInput, cls) {
        return el('input', {
            type: 'number', class: 'form-control' + (cls ? ' ' + cls : ''), value: String(value), step: String(step),
            min: String(min), max: String(max), dir: 'ltr', oninput: (e) => onInput(e.target.value),
        });
    }

    function iconButton(label, svgPath, onClick, danger) {
        const btn = el('button', { type: 'button', class: 'icon-btn' + (danger ? ' danger' : ''), title: label, 'aria-label': label, onclick: onClick });
        btn.innerHTML = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + svgPath + '</svg>';
        return btn;
    }

    const UP = '<path d="M12 19V5M5 12l7-7 7 7"/>';
    const DOWN = '<path d="M12 5v14M19 12l-7 7-7-7"/>';
    const TRASH = '<path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6"/>';

    function move(arr, i, dir) {
        const j = i + dir;
        if (j < 0 || j >= arr.length) return;
        [arr[i], arr[j]] = [arr[j], arr[i]];
        render();
    }

    function stepRow(arr, i) {
        const s = arr[i];
        const kindSelect = el('select', { class: 'form-control', onchange: (e) => { s.kind = e.target.value; sync(); } });
        Object.keys(kinds).filter((k) => k !== 'repeat').forEach((k) => {
            const o = el('option', { value: k, text: kinds[k] });
            if (k === s.kind) o.selected = true;
            kindSelect.appendChild(o);
        });

        return el('div', { class: 'step-row' }, [
            field(t.kind, kindSelect),
            field(t.minutes, numberInput(+(s.duration / 60).toFixed(2), 0.5, 0.5, 240, (v) => { s.duration = Math.round(Number(v) * 60) || 0; sync(); })),
            field(t.low, numberInput(s.low, 1, 30, 200, (v) => { s.low = Number(v) || 0; sync(); })),
            field(t.high, numberInput(s.high, 1, 30, 200, (v) => { s.high = Number(v) || 0; sync(); })),
            el('div', { class: 'cue' }, [el('label', { text: t.cue_en }), el('input', { class: 'form-control', value: s.cue_en || '', placeholder: t.cue_en_placeholder || '', maxlength: '120', dir: 'ltr', oninput: (e) => { s.cue_en = e.target.value; sync(); } })]),
            el('div', { class: 'cue' }, [el('label', { text: t.cue_ar }), el('input', { class: 'form-control', value: s.cue_ar || '', placeholder: t.cue_ar_placeholder || '', maxlength: '120', dir: 'rtl', lang: 'ar', oninput: (e) => { s.cue_ar = e.target.value; sync(); } })]),
            el('div', { class: 'step-tools' }, [
                iconButton(t.move_up, UP, () => move(arr, i, -1)),
                iconButton(t.move_down, DOWN, () => move(arr, i, 1)),
                iconButton(t.remove, TRASH, () => { arr.splice(i, 1); render(); }, true),
            ]),
        ]);
    }

    function repeatBlock(i) {
        const block = steps[i];
        block.steps = Array.isArray(block.steps) ? block.steps : [];
        const inner = el('div', { class: 'steps-list' }, block.steps.map((_, j) => stepRow(block.steps, j)));

        return el('div', { class: 'repeat-block' }, [
            el('div', { class: 'repeat-head' }, [
                el('span', { text: t.repeat }),
                numberInput(block.times, 1, 2, 30, (v) => { block.times = Number(v) || 2; sync(); }),
                el('span', { text: t.times }),
                el('div', { class: 'step-tools' }, [
                    iconButton(t.move_up, UP, () => move(steps, i, -1)),
                    iconButton(t.move_down, DOWN, () => move(steps, i, 1)),
                    iconButton(t.remove, TRASH, () => { steps.splice(i, 1); render(); }, true),
                ]),
            ]),
            inner,
            el('div', {}, [el('button', { type: 'button', class: 'btn btn-dashed btn-sm', text: t.add_in_repeat, onclick: () => { block.steps.push(newStep('interval')); render(); } })]),
        ]);
    }

    function flatten(arr) {
        const out = [];
        arr.forEach((s) => {
            if (s.kind === 'repeat') {
                for (let n = 0; n < (s.times || 1); n++) out.push(...flatten(s.steps || []));
            } else {
                out.push(s);
            }
        });
        return out;
    }

    function formatTime(sec) {
        sec = Math.max(0, Math.round(sec));
        const h = Math.floor(sec / 3600), m = Math.floor((sec % 3600) / 60), s = sec % 60;
        const pad = (n) => String(n).padStart(2, '0');
        return h ? h + ':' + pad(m) + ':' + pad(s) : m + ':' + pad(s);
    }

    function drawChart(flat) {
        const total = flat.reduce((a, s) => a + (s.duration || 0), 0);
        const W = 600, H = 84;
        let x = 0;
        let bars = '';
        flat.forEach((s) => {
            const w = total ? (s.duration / total) * W : 0;
            const level = Math.min(1, ((s.low + s.high) / 2) / 130);
            const h = Math.max(10, level * (H - 10));
            const hard = (s.low + s.high) / 2 >= 76;
            bars += '<rect x="' + (x + 1).toFixed(1) + '" y="' + (H - h).toFixed(1) + '" width="' + Math.max(1, w - 2).toFixed(1) + '" height="' + h.toFixed(1) + '" rx="3" fill="' + (hard ? '#0B6FB0' : '#B9DDF3') + '"/>';
            x += w;
        });
        chart.innerHTML = '<svg viewBox="0 0 ' + W + ' ' + H + '" preserveAspectRatio="none" role="img" aria-label="' + t.preview_label + '" style="width:100%;height:100%;' + (document.dir === 'rtl' ? 'transform:scaleX(-1)' : '') + '">' + bars + '</svg>';
        if (totalEl) totalEl.textContent = formatTime(total);
    }

    function rpe(low, high) {
        const mid = (low + high) / 2;
        if (mid <= 55) return '1–2';
        if (mid <= 75) return '3–4';
        if (mid <= 90) return '5–6';
        if (mid <= 105) return '7–8';
        if (mid <= 120) return '9';
        return '10';
    }

    function hrBand(low, high) {
        const mid = (low + high) / 2;
        if (mid <= 55) return [0, 68];
        if (mid <= 75) return [69, 83];
        if (mid <= 90) return [84, 94];
        if (mid <= 105) return [95, 105];
        return [106, 120];
    }

    function drawPreview(flat) {
        if (!preview) return;
        const hard = flat.find((s) => (s.low + s.high) / 2 >= 76) || flat[0];
        if (!hard) { preview.hidden = true; return; }
        preview.hidden = false;
        const w = [Math.round(ftp * hard.low / 100), Math.round(ftp * hard.high / 100)];
        const hr = hrBand(hard.low, hard.high);
        preview.querySelector('[data-phone]').textContent = t.effort.replace(':rpe', rpe(hard.low, hard.high)) + ' · ~' + w[0] + '–' + w[1] + ' W';
        preview.querySelector('[data-hr]').textContent = t.of_threshold_hr.replace(':low', hr[0]).replace(':high', hr[1]);
        preview.querySelector('[data-power]').textContent = w[0] + '–' + w[1] + ' W';
    }

    function sync() {
        input.value = JSON.stringify(steps);
        const flat = flatten(steps);
        drawChart(flat);
        drawPreview(flat);
    }

    function render() {
        list.innerHTML = '';
        steps.forEach((s, i) => list.appendChild(s.kind === 'repeat' ? repeatBlock(i) : stepRow(steps, i)));
        sync();
    }

    root.querySelectorAll('[data-add]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const kind = btn.getAttribute('data-add');
            steps.push(kind === 'repeat'
                ? { kind: 'repeat', times: 3, steps: [newStep('interval'), newStep('recovery')] }
                : newStep(kind));
            render();
        });
    });

    if (!steps.length) {
        steps = [newStep('warmup'), { kind: 'repeat', times: 3, steps: [newStep('interval'), newStep('recovery')] }, newStep('cooldown')];
    }
    render();
})();
