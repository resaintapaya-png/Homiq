/**
 * Dashboard charts (Chart.js), themed with the HOMIQ design tokens.
 * Each <canvas data-chart="..."> reads its data from the JSON <script> next to it.
 * Every chart also has a table view in the page, so no value is tooltip-only.
 */
import {
    ArcElement,
    BarController,
    BarElement,
    CategoryScale,
    Chart,
    DoughnutController,
    LinearScale,
    LineController,
    LineElement,
    PointElement,
    Tooltip,
} from 'chart.js';

Chart.register(BarController, BarElement, LineController, LineElement, PointElement, DoughnutController, ArcElement, CategoryScale, LinearScale, Tooltip);

const css = getComputedStyle(document.documentElement);
const token = (name, fallback) => css.getPropertyValue(name).trim() || fallback;

const color = {
    ink: token('--color-ink', '#0e0e0e'),
    muted: token('--color-muted', '#6b655a'),
    line: token('--color-line', '#e7e1d3'),
    gold: token('--color-gold', '#c9a227'),
    stone: token('--color-stone', '#5e5a52'),
    white: '#ffffff',
};

// Ageing ramp: one hue (gold), light → dark = not yet due → longest overdue. Validated as an ordinal ramp.
const ageRamp = ['#d4b23e', '#ae8a1e', '#7f6213', '#4f3d0a'];

const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const peso = new Intl.NumberFormat('en-PH', { style: 'currency', currency: 'PHP' });
const pesoShort = (v) => (Math.abs(v) >= 1000 ? `₱${(v / 1000).toLocaleString('en-PH', { maximumFractionDigits: 1 })}k` : `₱${v}`);

Chart.defaults.font.family = token('--font-sans', 'sans-serif');
Chart.defaults.font.size = 12;
Chart.defaults.color = color.muted;
Chart.defaults.animation = reducedMotion ? false : { duration: 200 };
Chart.defaults.maintainAspectRatio = false;

const tooltip = {
    backgroundColor: color.ink,
    titleColor: color.white,
    bodyColor: color.white,
    padding: 10,
    cornerRadius: 6,
    displayColors: true,
    boxPadding: 4,
    titleFont: { weight: '600' },
};

const axes = (yFormat) => ({
    x: { grid: { display: false }, border: { color: color.line }, ticks: { maxRotation: 0, autoSkipPadding: 12 } },
    y: {
        beginAtZero: true,
        grid: { color: color.line, drawTicks: false },
        border: { display: false },
        ticks: { padding: 8, maxTicksLimit: 5, callback: yFormat },
    },
});

const bar = (data, backgroundColor, label) => ({
    label,
    data,
    backgroundColor,
    hoverBackgroundColor: backgroundColor,
    borderRadius: { topLeft: 4, topRight: 4 },
    borderSkipped: 'start',
    borderColor: color.white,
    borderWidth: { left: 1, right: 1 }, // 2px surface gap between adjacent bars
    maxBarThickness: 28,
});

const builders = {
    collections: (rows) => ({
        type: 'bar',
        data: { labels: rows.map((r) => r.label), datasets: [bar(rows.map((r) => r.collected / 100), color.gold, 'Collected')] },
        options: {
            scales: axes(pesoShort),
            plugins: { tooltip: { ...tooltip, callbacks: { label: (c) => ` Collected ${peso.format(c.parsed.y)}` } } },
        },
    }),

    billedVsCollected: (rows) => ({
        type: 'bar',
        data: {
            labels: rows.map((r) => r.label),
            datasets: [
                bar(rows.map((r) => r.billed / 100), color.stone, 'Billed'),
                bar(rows.map((r) => r.collected / 100), color.gold, 'Collected'),
            ],
        },
        options: {
            scales: axes(pesoShort),
            interaction: { mode: 'index', intersect: false },
            plugins: { tooltip: { ...tooltip, callbacks: { label: (c) => ` ${c.dataset.label} ${peso.format(c.parsed.y)}` } } },
        },
    }),

    occupancy: (rows) => ({
        type: 'line',
        data: {
            labels: rows.map((r) => r.label),
            datasets: [{
                label: 'Occupancy',
                data: rows.map((r) => r.rate),
                borderColor: color.gold,
                borderWidth: 2,
                cubicInterpolationMode: 'monotone', // never overshoots the real values
                pointRadius: 0,
                pointHoverRadius: 5,
                pointHoverBackgroundColor: color.gold,
                pointHoverBorderColor: color.white,
                pointHoverBorderWidth: 2,
                fill: false,
            }],
        },
        options: {
            scales: (() => {
                const s = axes((v) => `${v}%`);
                s.y.max = 100;
                return s;
            })(),
            interaction: { mode: 'index', intersect: false },
            plugins: { tooltip: { ...tooltip, callbacks: { label: (c) => ` Occupancy ${c.parsed.y}% (${rows[c.dataIndex].occupied} beds)` } } },
        },
    }),

    ageing: (rows) => ({
        type: 'doughnut',
        data: {
            labels: rows.map((r) => r.label),
            datasets: [{
                data: rows.map((r) => r.amount / 100),
                backgroundColor: ageRamp,
                hoverBackgroundColor: ageRamp,
                borderColor: color.white,
                borderWidth: 2,
                hoverOffset: 4,
            }],
        },
        options: {
            cutout: '68%',
            plugins: { tooltip: { ...tooltip, callbacks: { label: (c) => ` ${peso.format(c.parsed)} (${rows[c.dataIndex].bills} bills)` } } },
        },
    }),
};

document.querySelectorAll('canvas[data-chart]').forEach((canvas) => {
    const build = builders[canvas.dataset.chart];
    const source = document.getElementById(canvas.dataset.source);
    if (!build || !source) return;
    new Chart(canvas, build(JSON.parse(source.textContent)));
});
