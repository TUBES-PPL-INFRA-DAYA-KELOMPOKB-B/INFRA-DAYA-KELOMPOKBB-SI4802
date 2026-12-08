/**
 * PBI-31: Modul Visualisasi Grafik Capaian SLA (ES6)
 * Sesuai PRD Bagian 7.2 (KF-31.2, KF-31.3, KF-31.5, KF-31.6, KF-31.7):
 * - Grafik batang capaian SLA (%) per kategori dengan 2 seri: SLA Respons & SLA Penyelesaian.
 * - Grafik donat proporsi laporan memenuhi vs melewati SLA penyelesaian.
 * - Tooltip persentase + jumlah laporan per kategori.
 * - Mendukung pengambilan data JSON dari endpoint GET /sla/data serta fallback Canvas 2D ES6.
 */

const PALETTE = Object.freeze({
    respon: '#0E7C86',
    selesai: '#10B981',
    melewati: '#F59E0B',
    grid: 'rgba(148, 163, 184, 0.25)',
    axisText: '#475569',
});

class SlaDashboardCharts {
    constructor({ barCanvas, donutCanvas, payload }) {
        this.barCanvas = barCanvas;
        this.donutCanvas = donutCanvas;
        this.payload = payload;
        this.barInstance = null;
        this.donutInstance = null;
    }

    render() {
        if (!this.payload || !this.payload.has_data) {
            return;
        }

        if (this.barCanvas) {
            this.renderBarChart(this.payload.bar_per_kategori);
        }

        if (this.donutCanvas) {
            this.renderDonutChart(this.payload.donat_penyelesaian);
        }
    }

    renderBarChart(barData) {
        if (!barData) return;

        if (typeof window.Chart !== 'undefined') {
            if (this.barInstance) this.barInstance.destroy();

            this.barInstance = new window.Chart(this.barCanvas, {
                type: 'bar',
                data: {
                    labels: barData.labels || [],
                    datasets: [
                        {
                            label: 'SLA Respons (%)',
                            data: barData.respon_persen || [],
                            backgroundColor: PALETTE.respon,
                            borderRadius: 6,
                            maxBarThickness: 38,
                            slaMeta: barData.respon_meta || [],
                        },
                        {
                            label: 'SLA Penyelesaian (%)',
                            data: barData.selesai_persen || [],
                            backgroundColor: PALETTE.selesai,
                            borderRadius: 6,
                            maxBarThickness: 38,
                            slaMeta: barData.selesai_meta || [],
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: { duration: 300 },
                    plugins: {
                        legend: {
                            position: 'top',
                            labels: { boxWidth: 12, font: { size: 11, weight: '600' } },
                        },
                        tooltip: {
                            backgroundColor: '#0F172A',
                            titleColor: '#F8FAFC',
                            bodyColor: '#E2E8F0',
                            padding: 12,
                            cornerRadius: 10,
                            callbacks: {
                                label: (context) => {
                                    const val = context.parsed.y ?? 0;
                                    const meta = context.dataset.slaMeta?.[context.dataIndex];
                                    if (!meta) return `${context.dataset.label}: ${val}%`;
                                    return `${context.dataset.label}: ${val}% (${meta.memenuhi}/${meta.total} laporan · target ≤ ${meta.target_jam} jam)`;
                                },
                            },
                        },
                    },
                    scales: {
                        x: {
                            grid: { display: false },
                            ticks: { color: PALETTE.axisText, font: { size: 11, weight: '600' } },
                        },
                        y: {
                            beginAtZero: true,
                            max: 100,
                            grid: { color: PALETTE.grid },
                            ticks: {
                                color: PALETTE.axisText,
                                stepSize: 20,
                                callback: (v) => `${v}%`,
                            },
                        },
                    },
                },
            });

            this.barCanvas.setAttribute('data-rendered', 'true');
            this.barCanvas.setAttribute('data-chart-engine', 'chartjs');
            return;
        }

        this.renderBarFallback(barData);
        this.barCanvas.setAttribute('data-rendered', 'true');
        this.barCanvas.setAttribute('data-chart-engine', 'canvas2d-fallback');
    }

    renderDonutChart(donutData) {
        if (!donutData) return;

        if (typeof window.Chart !== 'undefined') {
            if (this.donutInstance) this.donutInstance.destroy();

            this.donutInstance = new window.Chart(this.donutCanvas, {
                type: 'doughnut',
                data: {
                    labels: donutData.labels || ['Memenuhi SLA', 'Melewati SLA'],
                    datasets: [
                        {
                            data: donutData.data || [0, 0],
                            backgroundColor: [PALETTE.selesai, PALETTE.melewati],
                            borderColor: '#FFFFFF',
                            borderWidth: 2,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '64%',
                    animation: { duration: 300 },
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: { boxWidth: 12, font: { size: 11, weight: '600' } },
                        },
                        tooltip: {
                            backgroundColor: '#0F172A',
                            padding: 12,
                            cornerRadius: 10,
                            callbacks: {
                                label: (context) => {
                                    const count = context.parsed ?? 0;
                                    const pct = donutData.persen?.[context.dataIndex] ?? 0;
                                    return `${context.label}: ${count} laporan (${pct}%)`;
                                },
                            },
                        },
                    },
                },
            });

            this.donutCanvas.setAttribute('data-rendered', 'true');
            this.donutCanvas.setAttribute('data-chart-engine', 'chartjs');
            return;
        }

        this.renderDonutFallback(donutData);
        this.donutCanvas.setAttribute('data-rendered', 'true');
        this.donutCanvas.setAttribute('data-chart-engine', 'canvas2d-fallback');
    }

    renderBarFallback(barData) {
        const ctx = this.barCanvas.getContext('2d');
        if (!ctx) return;
        const width = Math.max(this.barCanvas.parentElement?.clientWidth || 560, 300);
        const height = 280;
        this.barCanvas.width = width;
        this.barCanvas.height = height;
        ctx.clearRect(0, 0, width, height);

        const pad = { top: 20, right: 16, bottom: 40, left: 42 };
        const plotW = width - pad.left - pad.right;
        const plotH = height - pad.top - pad.bottom;
        const labels = barData.labels || [];
        const groupW = plotW / Math.max(labels.length, 1);
        const barW = Math.min(28, groupW * 0.32);

        labels.forEach((label, idx) => {
            const cx = pad.left + idx * groupW + groupW / 2;
            const rVal = Number(barData.respon_persen?.[idx] || 0);
            const sVal = Number(barData.selesai_persen?.[idx] || 0);
            const rH = (rVal / 100) * plotH;
            const sH = (sVal / 100) * plotH;

            ctx.fillStyle = PALETTE.respon;
            ctx.fillRect(cx - barW - 3, pad.top + plotH - rH, barW, rH);
            ctx.fillStyle = PALETTE.selesai;
            ctx.fillRect(cx + 3, pad.top + plotH - sH, barW, sH);

            ctx.fillStyle = PALETTE.axisText;
            ctx.font = '11px Inter, system-ui, sans-serif';
            ctx.textAlign = 'center';
            ctx.fillText(label.slice(0, 12), cx, height - 14);
        });
    }

    renderDonutFallback(donutData) {
        const ctx = this.donutCanvas.getContext('2d');
        if (!ctx) return;
        const size = 240;
        this.donutCanvas.width = size;
        this.donutCanvas.height = size;
        ctx.clearRect(0, 0, size, size);

        const [met = 0, missed = 0] = donutData.data || [0, 0];
        const total = met + missed;
        if (total <= 0) return;

        const cx = size / 2;
        const cy = size / 2;
        const r = 82;
        const metAngle = (met / total) * Math.PI * 2;

        ctx.beginPath();
        ctx.moveTo(cx, cy);
        ctx.arc(cx, cy, r, -Math.PI / 2, -Math.PI / 2 + metAngle);
        ctx.fillStyle = PALETTE.selesai;
        ctx.fill();

        ctx.beginPath();
        ctx.moveTo(cx, cy);
        ctx.arc(cx, cy, r, -Math.PI / 2 + metAngle, -Math.PI / 2 + Math.PI * 2);
        ctx.fillStyle = PALETTE.melewati;
        ctx.fill();

        ctx.beginPath();
        ctx.arc(cx, cy, r * 0.62, 0, Math.PI * 2);
        ctx.fillStyle = '#FFFFFF';
        ctx.fill();
    }
}

export const initSlaDashboardCharts = () => {
    const dataEl = document.getElementById('slaChartsPayload');
    if (!dataEl) return;

    try {
        const payload = JSON.parse(dataEl.textContent || '{}');
        const charts = new SlaDashboardCharts({
            barCanvas: document.getElementById('slaCategoryBarChart'),
            donutCanvas: document.getElementById('slaComplianceDonutChart'),
            payload,
        });
        charts.render();
    } catch (error) {
        console.error('Gagal merender Grafik Capaian SLA:', error);
    }
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initSlaDashboardCharts);
} else {
    initSlaDashboardCharts();
}
