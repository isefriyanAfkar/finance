import {
    Chart,
    BarController,
    BarElement,
    DoughnutController,
    ArcElement,
    CategoryScale,
    LinearScale,
    Tooltip,
    Legend,
} from 'chart.js';

Chart.register(BarController, BarElement, DoughnutController, ArcElement, CategoryScale, LinearScale, Tooltip, Legend);

const rupiah = (n) => 'Rp' + Math.round(n).toLocaleString('id-ID');
const short = (n) => {
    const a = Math.abs(n);
    if (a >= 1e9) return (n / 1e9).toFixed(1).replace('.0', '') + 'M';
    if (a >= 1e6) return (n / 1e6).toFixed(1).replace('.0', '') + 'jt';
    if (a >= 1e3) return Math.round(n / 1e3) + 'rb';
    return String(n);
};

const dark = window.matchMedia('(prefers-color-scheme: dark)').matches;
Chart.defaults.font.family = 'Inter, system-ui, sans-serif';
Chart.defaults.color = dark ? '#94a3b8' : '#64748b';

function readJson(id) {
    const el = document.getElementById(id);
    return el ? JSON.parse(el.textContent) : null;
}

// Grafik pengeluaran per hari / per jam
const flow = readJson('chart-flow-data');
const flowCanvas = document.getElementById('chart-flow');
if (flow && flowCanvas) {
    new Chart(flowCanvas, {
        type: 'bar',
        data: {
            labels: flow.map((r) => r.label),
            datasets: [
                { label: 'Pengeluaran', data: flow.map((r) => r.expense), backgroundColor: '#f43f5e', hoverBackgroundColor: '#e11d48', borderRadius: 6, maxBarThickness: 22 },
            ],
        },
        options: {
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: { display: false },
                tooltip: { callbacks: { label: (c) => `${c.dataset.label}: ${rupiah(c.raw)}` } },
            },
            scales: {
                x: { grid: { display: false }, ticks: { autoSkip: true, maxRotation: 0 } },
                y: { grid: { color: dark ? '#1e293b' : '#f1f5f9' }, border: { display: false }, ticks: { callback: (v) => short(v) } },
            },
        },
    });
}

// Komposisi pengeluaran per kategori
const comp = readJson('chart-cat-data');
const compCanvas = document.getElementById('chart-cat');
if (comp && compCanvas && comp.length) {
    new Chart(compCanvas, {
        type: 'doughnut',
        data: {
            labels: comp.map((c) => c.name),
            datasets: [{ data: comp.map((c) => c.value), backgroundColor: comp.map((c) => c.color), borderWidth: 0, hoverOffset: 6 }],
        },
        options: {
            cutout: '72%',
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: { callbacks: { label: (c) => `${c.label}: ${rupiah(c.raw)}` } },
            },
        },
    });
}

// Dialog transaksi / kategori
document.addEventListener('click', (e) => {
    const opener = e.target.closest('[data-open]');
    if (opener) {
        const dlg = document.getElementById(opener.dataset.open);
        if (!dlg) return;
        const fill = opener.dataset.fill ? JSON.parse(opener.dataset.fill) : null;
        const form = dlg.querySelector('form');
        if (form) {
            form.reset();
            form.action = opener.dataset.action || form.dataset.defaultAction;
            const method = form.querySelector('input[name=_method]');
            if (method) method.value = opener.dataset.method || 'POST';
            const title = dlg.querySelector('[data-title]');
            if (title) title.textContent = opener.dataset.title || title.dataset.title;
            if (fill) {
                Object.entries(fill).forEach(([k, v]) => {
                    form.querySelectorAll(`[name="${k}"]`).forEach((el) => {
                        if (el.type === 'radio') el.checked = el.value === String(v);
                        else el.value = v ?? '';
                    });
                });
            }
            form.dispatchEvent(new Event('change'));
        }
        dlg.showModal();
        const first = dlg.querySelector('[autofocus]');
        if (first) setTimeout(() => first.focus(), 50);
    }
    if (e.target.closest('[data-close]')) e.target.closest('dialog')?.close();
    if (e.target.tagName === 'DIALOG') e.target.close();
});

// Form transaksi: kategori mengikuti tipe yang dipilih
document.querySelectorAll('form[data-tx-form]').forEach((form) => {
    const sync = () => {
        const type = form.querySelector('input[name=type]:checked')?.value;
        const select = form.querySelector('select[name=category_id]');
        if (!select) return;
        let valid = false;
        select.querySelectorAll('option[data-type]').forEach((o) => {
            o.hidden = o.dataset.type !== type;
            if (!o.hidden && o.selected) valid = true;
        });
        if (!valid) {
            const firstVisible = select.querySelector(`option[data-type="${type}"]`);
            select.value = firstVisible ? firstVisible.value : '';
        }
    };
    form.addEventListener('change', sync);
    sync();
});

// Konfirmasi hapus
document.addEventListener('submit', (e) => {
    const msg = e.target.dataset.confirm;
    if (msg && !window.confirm(msg)) e.preventDefault();
});

// Sembunyikan notifikasi
const toast = document.getElementById('toast');
if (toast) setTimeout(() => toast.remove(), 3500);
