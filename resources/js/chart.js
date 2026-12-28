import { BarController, BarElement, CategoryScale, Chart, LinearScale, Tooltip } from 'chart.js';
import { ringkas, rupiah } from './format';

Chart.register(BarController, BarElement, CategoryScale, LinearScale, Tooltip);

const INK_SOFT = '#78857E';
const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

/** Grafik omzet harian. `days` disimpan di luar Alpine karena proxy Alpine merusak Chart.js. */
export const createRevenueChart = (canvas) => {
    let days = [];

    Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
    Chart.defaults.font.size = 12;
    Chart.defaults.color = INK_SOFT;

    const chart = new Chart(canvas, {
        type: 'bar',
        data: {
            labels: [],
            datasets: [
                {
                    data: [],
                    backgroundColor: '#8DAE96',
                    hoverBackgroundColor: '#24634D',
                    borderRadius: { topLeft: 5, topRight: 5 },
                    maxBarThickness: 24,
                    categoryPercentage: 0.85,
                    barPercentage: 0.85,
                },
            ],
        },
        options: {
            maintainAspectRatio: false,
            animation: reduceMotion ? false : { duration: 350 },
            interaction: { mode: 'index', intersect: false },
            scales: {
                x: { grid: { display: false }, border: { display: false }, ticks: { maxRotation: 0, autoSkipPadding: 12, font: { size: 10 } } },
                y: {
                    beginAtZero: true,
                    border: { display: false },
                    grid: { color: '#EDF1EE' },
                    ticks: { maxTicksLimit: 5, precision: 0, callback: (value) => ringkas(value) },
                },
            },
            plugins: {
                tooltip: {
                    displayColors: false,
                    backgroundColor: '#173F32',
                    padding: 12,
                    cornerRadius: 8,
                    titleFont: { weight: 500 },
                    bodyFont: { size: 14, weight: 700 },
                    callbacks: {
                        title: ([item]) => days[item.dataIndex].full,
                        label: (item) => rupiah(item.raw),
                        footer: ([item]) => `${days[item.dataIndex].count} transaksi`,
                    },
                },
            },
        },
    });

    return (nextDays) => {
        days = nextDays;
        chart.data.labels = days.map((day) => day.label);
        chart.data.datasets[0].data = days.map((day) => day.omzet);
        chart.options.scales.y.suggestedMax = days.some((day) => day.omzet > 0) ? undefined : 1000000;
        chart.update();
    };
};
