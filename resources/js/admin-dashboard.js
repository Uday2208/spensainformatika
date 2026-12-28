// Chart dashboard admin. Dipindah dari Blade admin/dashboard
// (anti-slop tahap 20); data lewat #chart-config (JSON).
    function spInitChartAdmin() {
        const canvas = document.getElementById('chartKehadiran');
        // Grafik dirender belakangan saat terlihat (audit Ajeng 4):
        // ringkasan dashboard tampil dulu tanpa menunggu Chart.js.
        if (canvas && 'IntersectionObserver' in window && !canvas.dataset.spChartSiap) {
            canvas.dataset.spChartSiap = '1';
            new IntersectionObserver((e, o) => { if (e[0].isIntersecting) { o.disconnect(); spGambarChartAdmin(); } }, { rootMargin: '120px' }).observe(canvas);
            return;
        }
        spGambarChartAdmin();
    }
    async function spGambarChartAdmin() {
        const canvas = document.getElementById('chartKehadiran');
        const cfgEl = document.getElementById('chart-config');
        if (!canvas || !cfgEl) return;
        const Chart = await window.spMuatChart();
        if (Chart.getChart && Chart.getChart(canvas)) return;
        const cfg = JSON.parse(cfgEl.textContent);

        const ctx = canvas.getContext('2d');
        
        // Gradient fill di bawah garis
        const gradient = ctx.createLinearGradient(0, 0, 0, 220);
        gradient.addColorStop(0, 'rgba(23, 102, 59, 0.25)');
        gradient.addColorStop(1, 'rgba(23, 102, 59, 0.0)');

        new Chart(ctx, {
            type: 'line',
            data: {
                labels: cfg.labels,
                datasets: [{
                    label: 'Kehadiran (%)',
                    data: cfg.data,
                    borderColor: '#17663B',
                    backgroundColor: gradient,
                    borderWidth: 3,
                    fill: true,
                    tension: 0.35,
                    pointBackgroundColor: '#ffffff',
                    pointBorderColor: '#17663B',
                    pointBorderWidth: 2.5,
                    pointRadius: 4.5,
                    pointHoverRadius: 6.5,
                    pointHoverBackgroundColor: '#1d4ed8',
                    pointHoverBorderColor: '#ffffff',
                    pointHoverBorderWidth: 2.5,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    intersect: false,
                    mode: 'index',
                },
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        backgroundColor: 'rgba(6, 71, 47, 0.9)',
                        titleFont: { size: 12, weight: 'bold', family: 'Plus Jakarta Sans, sans-serif' },
                        bodyFont: { size: 12, family: 'Plus Jakarta Sans, sans-serif' },
                        padding: 10,
                        cornerRadius: 8,
                        displayColors: false,
                        callbacks: {
                            label: function(context) {
                                return `Kehadiran: ${context.parsed.y}%`;
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 100,
                        ticks: {
                            stepSize: 20,
                            callback: function(value) {
                                return value + '%';
                            },
                            font: { size: 10, family: 'Plus Jakarta Sans, sans-serif' },
                            color: '#94a3b8'
                        },
                        grid: {
                            color: 'rgba(226, 232, 240, 0.6)',
                            drawBorder: false
                        }
                    },
                    x: {
                        ticks: {
                            font: { size: 10, family: 'Plus Jakarta Sans, sans-serif' },
                            color: '#52665A', maxRotation: 45, minRotation: 0,
                            autoSkip: true, maxTicksLimit: 7
                        },
                        grid: {
                            display: false,
                            drawBorder: false
                        }
                    }
                }
            }
        });
    }
    document.addEventListener("DOMContentLoaded", spInitChartAdmin);
    document.addEventListener("spensa:halaman", spInitChartAdmin);
