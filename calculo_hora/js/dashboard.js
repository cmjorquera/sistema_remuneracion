(function () {
    'use strict';

    var cfg     = window.DSH_CONFIG || {};
    var ajaxUrl = cfg.ajaxUrl || 'ajax/dashboard_data.php';

    // ── KPI definitions ───────────────────────────────────────────────────
    var KPIS = [
        { key: 'total',          label: 'Total funcionarios',         icon: 'bi-people-fill',               color: '#1369ab' },
        { key: 'con_horario',    label: 'Con horario vigente',        icon: 'bi-check-circle-fill',         color: '#16a34a' },
        { key: 'solo_historico', label: 'Solo histórico',             icon: 'bi-clock-history',             color: '#0891b2' },
        { key: 'sin_horario',    label: 'Sin horario',                icon: 'bi-dash-circle-fill',          color: '#d97706' },
        { key: 'sobre_40h',      label: 'Sobre 40h cronológicas',     icon: 'bi-exclamation-triangle-fill', color: '#ea580c' },
        { key: 'sobre_54ped',    label: 'Sobre 54h pedagógicas',      icon: 'bi-x-circle-fill',             color: '#dc2626' },
    ];

    var ESTADO_CFG = {
        sin_horario: { label: 'Sin horario',        cls: 'dsh-badge--warn'   },
        sobre40:     { label: 'Sobre 40h',          cls: 'dsh-badge--orange' },
        sobre54:     { label: 'Sobre 54 ped.',      cls: 'dsh-badge--red'    },
        ok:          { label: 'OK',                 cls: 'dsh-badge--ok'     },
    };

    var chartEstados = null;
    var chartTop10   = null;

    // ── Render KPI cards ──────────────────────────────────────────────────
    function renderKPIs(totales) {
        var grid = document.getElementById('kpiGrid');
        if (!grid) return;
        var html = '';
        KPIS.forEach(function (kpi) {
            var val = totales[kpi.key] !== undefined ? totales[kpi.key] : '—';
            html += '<div class="dsh-kpi-card" style="background:' + kpi.color + '">'
                  +   '<div class="dsh-kpi-card__icon"><i class="bi ' + kpi.icon + '"></i></div>'
                  +   '<div class="dsh-kpi-card__body">'
                  +     '<div class="dsh-kpi-card__num">' + val + '</div>'
                  +     '<div class="dsh-kpi-card__label">' + kpi.label + '</div>'
                  +   '</div>'
                  + '</div>';
        });
        grid.innerHTML = html;
    }

    // ── Gráfico dona – estado ─────────────────────────────────────────────
    function renderChartEstados(estados) {
        var ctx = document.getElementById('chartEstados');
        if (!ctx) return;
        if (chartEstados) { chartEstados.destroy(); }
        chartEstados = new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: ['Horario vigente', 'Solo histórico', 'Sin horario'],
                datasets: [{
                    data: [
                        estados.vigente   || 0,
                        estados.historico || 0,
                        estados.sin       || 0,
                    ],
                    backgroundColor: ['#16a34a', '#0891b2', '#d97706'],
                    borderWidth: 3,
                    borderColor: '#fff',
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                cutout: '62%',
                plugins: {
                    legend: { position: 'bottom', labels: { padding: 16, font: { size: 12 } } }
                }
            }
        });
    }

    // ── Gráfico barras – top 10 ───────────────────────────────────────────
    function renderChartTop10(top) {
        var ctx = document.getElementById('chartTop10');
        if (!ctx) return;
        if (chartTop10) { chartTop10.destroy(); }
        if (!top || !top.length) {
            ctx.parentNode.innerHTML = '<p class="dsh-empty">Sin datos para el año ' + (cfg.ano || '') + '.</p>';
            return;
        }
        var labels = top.map(function (f) { return f.ape_paterno + ', ' + f.nombre; });
        var values = top.map(function (f) { return parseFloat(f.horas_total) || 0; });
        chartTop10 = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Horas cronológicas',
                    data: values,
                    backgroundColor: function (ctx) {
                        var v = values[ctx.dataIndex] || 0;
                        return v > 40 ? '#dc2626' : '#1369ab';
                    },
                    borderRadius: 6,
                    barThickness: 18,
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: function (ctx) { return ' ' + ctx.parsed.x + 'h cronológicas'; }
                        }
                    }
                },
                scales: {
                    x: {
                        beginAtZero: true,
                        title: { display: true, text: 'Horas cronológicas' },
                        grid: { color: '#edf2f7' }
                    },
                    y: { grid: { display: false } }
                }
            }
        });
    }

    // ── Tabla alertas ─────────────────────────────────────────────────────
    function renderAlertas(alertas) {
        var tbody  = document.getElementById('alertasBody');
        var badge  = document.getElementById('alertasBadge');
        if (!tbody) return;

        if (!alertas || !alertas.length) {
            tbody.innerHTML = '<tr><td colspan="7" class="ch-empty-table">Sin alertas para el año ' + (cfg.ano || '') + '.</td></tr>';
            if (badge) badge.hidden = true;
            return;
        }

        if (badge) {
            badge.textContent = alertas.length + ' alerta' + (alertas.length !== 1 ? 's' : '');
            badge.hidden = false;
        }

        var rows = alertas.map(function (a) {
            var est = ESTADO_CFG[a.estado] || ESTADO_CFG.ok;
            return '<tr>'
                 + '<td><span class="dsh-run">' + (a.run || '—') + '</span></td>'
                 + '<td>' + (a.nombre || '—') + '</td>'
                 + '<td>' + (a.htotal || '—') + '</td>'
                 + '<td>' + (a.hpl_num || 0) + '</td>'
                 + '<td>' + (a.hpnl_num || 0) + '</td>'
                 + '<td>' + (a.colacion || 0) + '</td>'
                 + '<td><span class="dsh-badge ' + est.cls + '">' + est.label + '</span></td>'
                 + '</tr>';
        });
        tbody.innerHTML = rows.join('');
    }

    // ── Carga principal ───────────────────────────────────────────────────
    function loadData() {
        fetch(ajaxUrl)
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (!data.ok) {
                    showError(data.msg || 'Error desconocido');
                    return;
                }
                renderKPIs(data.totales        || {});
                renderChartEstados(data.estados || {});
                renderChartTop10(data.topFuncionarios || []);
                renderAlertas(data.alertas     || []);
            })
            .catch(function () { showError('No se pudo conectar al servidor.'); });
    }

    function showError(msg) {
        var grid = document.getElementById('kpiGrid');
        if (grid) grid.innerHTML = '<p class="dsh-error"><i class="bi bi-exclamation-circle-fill"></i> ' + msg + '</p>';
    }

    document.addEventListener('DOMContentLoaded', loadData);
})();
