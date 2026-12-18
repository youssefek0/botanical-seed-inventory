(function () {
    'use strict';

    // ---- Persistent dark mode (progressive enhancement) ----------------
    const toggleBtn = document.getElementById('darkModeToggle');
    let darkMode = localStorage.getItem('darkMode') === 'true';

    function applyTheme() {
        document.documentElement.setAttribute('data-bs-theme', darkMode ? 'dark' : 'light');
        if (toggleBtn) {
            toggleBtn.innerHTML = darkMode ? '<i class="bi bi-sun" aria-hidden="true"></i>' : '<i class="bi bi-moon" aria-hidden="true"></i>';
            toggleBtn.setAttribute('aria-pressed', String(darkMode));
            toggleBtn.setAttribute('aria-label', darkMode ? 'Switch to light mode' : 'Switch to dark mode');
        }
        if (window.seedChart) { styleChart(window.seedChart); window.seedChart.update(); }
    }
    if (toggleBtn) {
        toggleBtn.addEventListener('click', function () {
            darkMode = !darkMode;
            localStorage.setItem('darkMode', String(darkMode));
            applyTheme();
        });
    }

    // ---- Delete confirmation (server still enforces manager + CSRF) ----
    document.querySelectorAll('.delete-form').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            const name = form.querySelector('button').dataset.name || 'this seed';
            if (!confirm('Delete "' + name + '"? This cannot be undone.')) {
                e.preventDefault();
            }
        });
    });

    // ---- Move focus to the error summary after a failed submission -----
    const summary = document.getElementById('errorSummary');
    if (summary) { summary.focus(); }

    // ---- Category chart -------------------------------------------------
    function styleChart(chart) {
        const css = getComputedStyle(document.documentElement);
        const ink = css.getPropertyValue('--ink-soft').trim();
        const grid = css.getPropertyValue('--moss-100').trim();
        chart.options.scales.x.ticks.color = ink;
        chart.options.scales.y.ticks.color = ink;
        chart.options.scales.y.grid.color = grid;
        chart.data.datasets[0].backgroundColor = darkMode ? '#4ade80' : '#15803d';
    }

    const canvas = document.getElementById('inventoryChart');
    if (canvas && typeof Chart !== 'undefined') {
        const data = JSON.parse(canvas.dataset.chart || '[]');
        if (data.length) {
            window.seedChart = new Chart(canvas, {
                type: 'bar',
                data: {
                    labels: data.map(function (d) { return d.category; }),
                    datasets: [{ label: 'Seed packets', data: data.map(function (d) { return parseInt(d.total, 10); }), borderRadius: 6, maxBarThickness: 56 }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? false : { duration: 250 },
                    plugins: { legend: { display: false }, tooltip: { callbacks: { label: function (c) { return c.parsed.y + ' packets'; } } } },
                    scales: { x: { grid: { display: false }, ticks: {} }, y: { beginAtZero: true, ticks: { precision: 0 }, grid: {} } }
                }
            });
            styleChart(window.seedChart);
            window.seedChart.update();
        }
    }

    applyTheme();
})();
