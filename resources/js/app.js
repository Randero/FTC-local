import Alpine from 'alpinejs';
import { Chart, registerables } from 'chart.js';

Chart.register(...registerables);
window.Alpine = Alpine;

const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content ?? '';
const json = (url, opts = {}) =>
    fetch(url, { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': csrf() }, credentials: 'same-origin', ...opts }).then((r) => {
        if (r.status === 401 || r.status === 419) { window.location.href = '/login'; throw new Error('session ended'); }
        return r.json();
    });

/* ---------------------------------------------------------------- theme */
Alpine.store('theme', {
    mode: document.documentElement.classList.contains('dark') ? 'dark' : 'light',
    toggle() { this.set(this.mode === 'dark' ? 'light' : 'dark'); },
    set(mode) {
        this.mode = mode;
        document.documentElement.classList.toggle('dark', mode === 'dark');
        document.documentElement.dataset.theme = mode;
        try { localStorage.setItem('clinic-theme', mode); } catch (e) { /* private mode */ }
        window.dispatchEvent(new CustomEvent('theme-changed'));
    },
});

/* ---------------------------------------------------------------- confirm dialog */
Alpine.store('confirm', {
    open: false, message: '', label: 'Confirm', tone: 'danger', action: null,
    ask(message, label = 'Confirm', action, tone = 'danger') {
        Object.assign(this, { open: true, message, label, action, tone });
    },
    accept() { const a = this.action; this.open = false; this.action = null; a && a(); },
    cancel() { this.open = false; this.action = null; },
});

document.addEventListener('submit', (e) => {
    const form = e.target;
    if (!(form instanceof HTMLFormElement)) return;
    // a confirmation can sit on the form or on the specific button that was pressed
    const submitter = e.submitter;
    const source = submitter?.dataset.confirm ? submitter : form;
    const message = source.dataset.confirm;
    if (message && !form.dataset.confirmed) {
        e.preventDefault();
        Alpine.store('confirm').ask(message, source.dataset.confirmLabel || 'Confirm', () => {
            form.dataset.confirmed = '1';
            form.requestSubmit(submitter ?? undefined);
            setTimeout(() => delete form.dataset.confirmed, 50);
        }, source.dataset.confirmTone || 'danger');
        return;
    }
    // stop accidental double submits
    setTimeout(() => form.querySelectorAll('button[type=submit]:not([data-keep])').forEach((b) => { b.disabled = true; b.classList.add('opacity-60', 'cursor-wait'); }), 0);
}, true);

/* Back/forward cache: re-enable buttons if the user comes back to the page */
window.addEventListener('pageshow', (e) => {
    if (e.persisted) document.querySelectorAll('button[type=submit]').forEach((b) => { b.disabled = false; b.classList.remove('opacity-60', 'cursor-wait'); });
});

/* ---------------------------------------------------------------- charts */
const token = (name) => getComputedStyle(document.documentElement).getPropertyValue(`--chart-${name}`).trim() || name;
const palette = ['blue', 'teal', 'amber', 'rose', 'violet', 'green'];

Alpine.data('chart', (spec) => ({
    inst: null,
    init() {
        this.draw();
        this._h = () => this.draw();
        window.addEventListener('theme-changed', this._h);
    },
    destroy() { window.removeEventListener('theme-changed', this._h); this.inst?.destroy(); },
    draw() {
        this.inst?.destroy();
        const grid = token('grid'), text = token('text');
        const type = spec.type || 'bar';
        const donut = type === 'doughnut' || type === 'pie';
        const datasets = spec.datasets.map((d, i) => {
            const c = token(d.color || palette[i % palette.length]);
            if (donut) {
                const colours = (d.colors || d.data.map((_, j) => palette[j % palette.length])).map(token);
                return { data: d.data, backgroundColor: colours, borderColor: token('ring'), borderWidth: 3, hoverOffset: 4 };
            }
            return {
                label: d.label, data: d.data, borderColor: c, backgroundColor: type === 'line' ? c + '22' : c,
                borderRadius: type === 'bar' ? 6 : 0, borderWidth: type === 'line' ? 2.5 : 0, fill: type === 'line', tension: 0.35,
                pointRadius: type === 'line' ? 2 : 0, pointHoverRadius: 5, maxBarThickness: 34,
            };
        });
        const horizontal = spec.horizontal;
        this.inst = new Chart(this.$refs.canvas, {
            type,
            data: { labels: spec.labels, datasets },
            options: {
                responsive: true, maintainAspectRatio: false, indexAxis: horizontal ? 'y' : 'x',
                cutout: donut ? '72%' : undefined,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { display: !!spec.legend, position: 'bottom', labels: { color: text, usePointStyle: true, boxWidth: 8, font: { family: 'Inter Variable, Inter, sans-serif', size: 12 } } },
                    tooltip: { padding: 10, cornerRadius: 10, backgroundColor: '#0b1730', titleFont: { family: 'Inter Variable, Inter, sans-serif' }, bodyFont: { family: 'Inter Variable, Inter, sans-serif' } },
                },
                scales: donut ? {} : {
                    x: { stacked: !!spec.stacked, grid: { display: horizontal, color: grid }, ticks: { color: text, font: { size: 11 }, maxRotation: 0, autoSkipPadding: 12 }, border: { display: false } },
                    y: { stacked: !!spec.stacked, beginAtZero: true, grid: { color: grid }, ticks: { color: text, font: { size: 11 }, precision: 0 }, border: { display: false } },
                },
            },
        });
    },
}));

/* Vital-sign trend: several lines on one chart, each on its own scale-friendly axis */
Alpine.data('trendChart', (spec) => ({
    inst: null,
    init() { this.draw(); this._h = () => this.draw(); window.addEventListener('theme-changed', this._h); },
    destroy() { window.removeEventListener('theme-changed', this._h); this.inst?.destroy(); },
    draw() {
        this.inst?.destroy();
        const grid = token('grid'), text = token('text');
        this.inst = new Chart(this.$refs.canvas, {
            type: 'line',
            data: {
                labels: spec.labels,
                datasets: spec.datasets.map((d, i) => ({
                    label: d.label, data: d.data, borderColor: token(d.color || palette[i]), backgroundColor: token(d.color || palette[i]),
                    borderWidth: 2.25, tension: 0.3, pointRadius: 3.5, pointHoverRadius: 6, spanGaps: true, yAxisID: d.axis || 'y',
                })),
            },
            options: {
                responsive: true, maintainAspectRatio: false, interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { position: 'bottom', labels: { color: text, usePointStyle: true, boxWidth: 8 } },
                    tooltip: { padding: 10, cornerRadius: 10, backgroundColor: '#0b1730' },
                },
                scales: {
                    x: { grid: { color: grid }, ticks: { color: text, font: { size: 11 } }, border: { display: false } },
                    y: { position: 'left', grid: { color: grid }, ticks: { color: text, font: { size: 11 } }, border: { display: false }, title: { display: !!spec.leftTitle, text: spec.leftTitle, color: text } },
                    y2: { position: 'right', grid: { display: false }, ticks: { color: text, font: { size: 11 } }, border: { display: false }, title: { display: !!spec.rightTitle, text: spec.rightTitle, color: text } },
                },
            },
        });
    },
}));

/* ---------------------------------------------------------------- live vital-sign warnings */
Alpine.data('vitalsForm', ({ ranges, weight = null, height = null }) => ({
    v: {}, ranges, w: weight, h: height,
    flag(p) {
        const r = this.ranges[p], raw = this.v[p];
        if (!r || raw === undefined || raw === null || raw === '') return null;
        const n = parseFloat(raw);
        if (Number.isNaN(n)) return null;
        if (r.min !== null && n < r.min) return 'low';
        if (r.max !== null && n > r.max) return 'high';
        return null;
    },
    hint(p) {
        const r = this.ranges[p];
        if (!r) return '';
        return `Normal ${r.min ?? '…'}–${r.max ?? '…'} ${r.unit}`;
    },
    get any() { return Object.keys(this.ranges).some((p) => this.flag(p)); },
    get bmi() {
        const w = parseFloat(this.w), h = parseFloat(this.h) / 100;
        return w > 0 && h > 0 ? (w / (h * h)).toFixed(1) : null;
    },
}));

/* ---------------------------------------------------------------- prescribing */
Alpine.data('rxForm', (cfg) => ({
    patientId: cfg.patientId, drugs: cfg.drugs, templates: cfg.templates, freqs: cfg.frequencies, checkUrl: cfg.checkUrl,
    weightKg: cfg.weight ?? '', rows: [], n: 0, override: cfg.override ?? '', timers: {},
    init() {
        (cfg.rows.length ? cfg.rows : []).forEach((r) => this.addRow(r, true));
        if (!this.rows.length) this.addRow();
        this.$watch('weightKg', () => this.rows.forEach((r) => this.check(r)));
    },
    addRow(r = {}, fromOld = false) {
        const row = {
            key: ++this.n, item_id: r.item_id ?? '', dose_qty: r.dose_qty ?? 1, frequency: r.frequency ?? 'BD', route: r.route ?? 'oral',
            duration_days: r.duration_days ?? 3, quantity: r.quantity ?? '', instructions: r.instructions ?? '', warnings: [], manualQty: fromOld && !!r.quantity,
        };
        this.rows.push(row);
        const live = this.rows[this.rows.length - 1];
        if (!live.manualQty) this.calc(live);
        if (live.item_id) this.check(live);
        return live;
    },
    remove(i) { this.rows.splice(i, 1); if (!this.rows.length) this.addRow(); this.rows.forEach((r) => this.check(r)); },
    perDay(r) { return this.freqs.find((f) => f.key === r.frequency)?.per_day ?? 1; },
    calc(r) {
        if (r.manualQty) return;
        const q = (parseFloat(r.dose_qty) || 0) * this.perDay(r) * (parseInt(r.duration_days) || 0);
        r.quantity = q ? Math.round(q * 100) / 100 : '';
    },
    touch(r) { this.calc(r); clearTimeout(this.timers[r.key]); this.timers[r.key] = setTimeout(() => this.check(r), 350); },
    drug(r) { return this.drugs.find((d) => d.id == r.item_id); },
    low(r) { const d = this.drug(r); return d && r.quantity && d.stock < parseFloat(r.quantity); },
    async check(r) {
        if (!r.item_id || !(parseFloat(r.dose_qty) > 0)) { r.warnings = []; return; }
        try {
            const res = await json(this.checkUrl, {
                method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf() },
                body: JSON.stringify({
                    patient_id: this.patientId, item_id: r.item_id, dose_qty: r.dose_qty, doses_per_day: this.perDay(r),
                    weight_kg: this.weightKg || null, other_item_ids: this.rows.filter((x) => x !== r && x.item_id).map((x) => x.item_id),
                }),
            });
            r.warnings = res.warnings || [];
        } catch (e) { /* offline: the server re-checks on save */ }
    },
    fits(t) {
        const w = parseFloat(this.weightKg);
        if (!w) return true;
        return (t.min === null || w >= t.min) && (t.max === null || w <= t.max);
    },
    get usableTemplates() { return this.templates.filter((t) => this.fits(t)); },
    applyTemplate(t) {
        const empty = this.rows.length === 1 && !this.rows[0].item_id;
        const row = { item_id: t.item_id, dose_qty: t.dose_qty, frequency: t.frequency, route: t.route, duration_days: t.days, instructions: t.instructions || '' };
        if (empty) { this.rows.splice(0, 1); }
        this.addRow(row);
        this.rows.forEach((r) => this.check(r));
    },
    get anyDanger() { return this.rows.some((r) => r.warnings.some((w) => w.level === 'danger')); },
    get anyWarning() { return this.rows.some((r) => r.warnings.length); },
}));

/* ---------------------------------------------------------------- searchable list (diagnoses etc.) */
// "+ Add new" beside a drop-down: creates the entry on the server and selects it straight away
Alpine.data('quickAdd', (url) => ({
    open: false, name: '', gender: 'mixed', busy: false, error: '',
    async save(select) {
        if (this.busy) return;
        if (!this.name.trim()) { this.error = 'Type a name first.'; return; }
        this.busy = true; this.error = '';
        try {
            const res = await fetch(url, {
                method: 'POST', credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': csrf() },
                body: JSON.stringify({ name: this.name, gender: this.gender }),
            });
            const data = await res.json().catch(() => ({}));
            if (!res.ok) { this.error = data.errors?.name?.[0] ?? data.message ?? 'Could not add it. Please try again.'; return; }
            const option = new Option(data.name, data.id, true, true);
            select.add(option);
            select.value = String(data.id);
            select.dispatchEvent(new Event('input', { bubbles: true }));
            select.dispatchEvent(new Event('change', { bubbles: true }));
            this.name = ''; this.open = false;
        } catch (e) {
            this.error = 'Could not add it. Check the connection and try again.';
        } finally { this.busy = false; }
    },
}));

Alpine.data('quickSearch', ({ items, limit = 8 }) => ({
    q: '', items, open: false,
    get results() {
        const t = this.q.trim().toLowerCase();
        if (!t) return this.items.slice(0, limit);
        return this.items.filter((i) => `${i.code ?? ''} ${i.name}`.toLowerCase().includes(t)).slice(0, limit);
    },
}));

/* ---------------------------------------------------------------- inactivity sign-out */
Alpine.data('idleGuard', ({ minutes, pingUrl }) => ({
    warn: false, left: 60, last: Date.now(), lastPing: Date.now(), timer: null,
    init() {
        const bump = () => { if (!this.warn) this.last = Date.now(); };
        ['mousemove', 'keydown', 'click', 'scroll', 'touchstart'].forEach((ev) => window.addEventListener(ev, bump, { passive: true }));
        this.timer = setInterval(() => this.tick(), 1000);
    },
    tick() {
        const idleFor = (Date.now() - this.last) / 1000;
        const limit = minutes * 60;
        if (idleFor >= limit) { this.$refs.logout.submit(); return; }
        this.warn = idleFor >= limit - 60;
        this.left = Math.max(0, Math.ceil(limit - idleFor));
        // keep the server session alive while the person is actually working
        if (!this.warn && Date.now() - this.lastPing > 120000 && idleFor < 120) {
            this.lastPing = Date.now();
            json(pingUrl, { method: 'POST' }).catch(() => {});
        }
    },
    stay() { this.last = Date.now(); this.warn = false; json(pingUrl, { method: 'POST' }).catch(() => {}); },
}));

/* ---------------------------------------------------------------- global search ( / ) */
Alpine.data('globalSearch', ({ url, pages }) => ({
    q: '', open: false, results: [], active: 0, busy: false, t: null,
    init() {
        window.addEventListener('keydown', (e) => {
            const el = e.target;
            if (e.key === '/' && !/INPUT|TEXTAREA|SELECT/.test(el.tagName) && !el.isContentEditable) { e.preventDefault(); this.$refs.input.focus(); }
        });
    },
    search() {
        clearTimeout(this.t);
        const term = this.q.trim();
        if (term.length < 2) { this.results = this.matchPages(term); this.open = term.length > 0; return; }
        this.t = setTimeout(async () => {
            this.busy = true;
            try {
                const res = await json(`${url}?q=${encodeURIComponent(term)}`);
                this.results = [...res.results, ...this.matchPages(term)];
                this.active = 0; this.open = true;
            } finally { this.busy = false; }
        }, 180);
    },
    matchPages(term) {
        const t = term.toLowerCase();
        return t ? pages.filter((p) => (p.group + ' ' + p.label).toLowerCase().includes(t)).slice(0, 4).map((p) => ({ type: 'page', title: p.label, subtitle: p.group, url: p.url, icon: 'arrow-right' })) : [];
    },
    move(d) { this.active = Math.max(0, Math.min(this.results.length - 1, this.active + d)); },
    go() { const r = this.results[this.active]; if (r) window.location.href = r.url; },
}));

/* ---------------------------------------------------------------- patient picker (live search) */
Alpine.data('patientPicker', ({ url, name = 'patient_id', selected = null, activeOnly = true }) => ({
    q: '', open: false, results: [], busy: false, t: null, picked: selected, active: 0,
    search() {
        clearTimeout(this.t);
        if (this.q.trim().length < 2) { this.results = []; this.open = false; return; }
        this.t = setTimeout(async () => {
            this.busy = true;
            try {
                const res = await json(`${url}?q=${encodeURIComponent(this.q.trim())}${activeOnly ? '' : '&all=1'}`);
                this.results = res.results; this.active = 0; this.open = true;
            } finally { this.busy = false; }
        }, 160);
    },
    pick(p) { this.picked = p; this.open = false; this.q = ''; this.$dispatch('patient-picked', p); },
    clear() { this.picked = null; this.$dispatch('patient-picked', null); this.$nextTick(() => this.$refs.input?.focus()); },
    move(d) { this.active = Math.max(0, Math.min(this.results.length - 1, this.active + d)); },
    enter() { if (this.results[this.active]) this.pick(this.results[this.active]); },
}));

/* ---------------------------------------------------------------- notification bell */
Alpine.data('alertsBell', ({ url }) => ({
    open: false, items: [], count: 0, loaded: false,
    async init() { await this.load(); setInterval(() => this.load(), 90000); },
    async load() {
        try { const r = await json(url); this.items = r.alerts; this.count = r.total; this.loaded = true; } catch (e) { /* offline */ }
    },
}));

/* ---------------------------------------------------------------- live panel (queue auto refresh) */
Alpine.data('livePanel', ({ url, every = 20000 }) => ({
    updated: new Date(), busy: false,
    init() { setInterval(() => { if (!document.hidden) this.refresh(); }, every); },
    async refresh() {
        if (this.busy) return;
        this.busy = true;
        try {
            const r = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' });
            if (r.status === 401 || r.status === 419) { window.location.href = '/login'; return; }
            if (r.ok) { this.$refs.body.innerHTML = await r.text(); this.updated = new Date(); }
        } finally { this.busy = false; }
    },
}));

/* ---------------------------------------------------------------- keyboard shortcuts */
window.addEventListener('keydown', (e) => {
    const shortcuts = window.clinicShortcuts || {};
    const el = e.target;
    const typing = /INPUT|TEXTAREA|SELECT/.test(el.tagName) || el.isContentEditable;
    if (e.altKey && !e.ctrlKey && !e.metaKey && shortcuts[e.key.toLowerCase()]) {
        e.preventDefault();
        window.location.href = shortcuts[e.key.toLowerCase()].url;
    } else if (e.key === '?' && !typing) {
        window.dispatchEvent(new CustomEvent('show-shortcuts'));
    }
});

/* Small helper for forms that print then return */
window.printPage = () => window.print();

Alpine.start();
