/* ============================================================
   historial.js — Análisis histórico de distribución horaria
   Independiente de presupuesto_1.php
   ============================================================ */
'use strict';

(function () {

    var _charts = {};

    // ----------------------------------------------------------------
    // Helpers
    // ----------------------------------------------------------------
    function nf(v) {
        var n = parseFloat(v);
        return isNaN(n) ? '0.00' : n.toFixed(2);
    }

    function pct(v) {
        var n = parseFloat(v);
        return isNaN(n) ? '0.0' : n.toFixed(1);
    }

    function destruirGrafico(key) {
        if (_charts[key]) { _charts[key].destroy(); _charts[key] = null; }
    }

    var COLORES = ['#004E8C', '#00A3D7', '#f59e0b', '#10b981', '#6366f1', '#ec4899', '#14b8a6', '#f97316'];

    function estadoBadge(estado) {
        var m = {
            completo: '<span class="badge hst-badge-ok">Completo</span>',
            faltante: '<span class="badge hst-badge-falt">Faltante</span>',
            exceso:   '<span class="badge hst-badge-exc">Exceso</span>',
        };
        return m[estado] || '<span class="badge bg-secondary">' + (estado || '—') + '</span>';
    }

    function tipoBadge(tipo, estado) {
        var cls = estado === 'up' ? 'success' : (estado === 'down' ? 'danger' : 'secondary');
        return '<span class="badge bg-' + cls + '">' + (tipo || 'Sin cambio') + '</span>';
    }

    function emptyState(msg) {
        return '<div class="hst-empty"><i class="bi bi-inbox"></i>' +
               (msg || 'Sin datos para los filtros seleccionados') + '</div>';
    }

    // ----------------------------------------------------------------
    // Serializar filtros
    // ----------------------------------------------------------------
    function serializeHistorialFiltros() {
        var form = document.getElementById('frmHistorial');
        if (!form) return '';
        return new URLSearchParams(new FormData(form)).toString();
    }

    function getMesSeleccionado() {
        var el = document.querySelector('#frmHistorial select[name="mes"]');
        return el ? parseInt(el.value, 10) || 0 : 0;
    }

    function getAnoSeleccionado() {
        var el = document.querySelector('#frmHistorial select[name="ano"]');
        return el ? parseInt(el.value, 10) || 0 : 0;
    }

    function toggleAlertaMesCurso(on) {
        var el = document.getElementById('alerta-mes-curso');
        if (el) el.style.display = on ? 'block' : 'none';
    }

    function advertirMesCurso() {
        if (window.Swal) {
            Swal.fire({
                title: 'Mes en curso',
                text: 'Estás visualizando el mes actual. Estos datos aún no están cerrados y pueden recibir modificaciones hasta que se realice el cierre mensual.',
                icon: 'warning',
                confirmButtonText: 'Entendido'
            });
        }
    }

    // ----------------------------------------------------------------
    // Carga principal
    // ----------------------------------------------------------------
    function cargarHistorial() {
        var url = 'ajax/historial_data.php?' + serializeHistorialFiltros();
        mostrarCargando(true);
        ocultarError();

        fetch(url)
            .then(function (r) { return r.json(); })
            .then(function (data) {
                mostrarCargando(false);
                if (!data.ok) { mostrarError(data.error || 'Error desconocido'); return; }
                toggleAlertaMesCurso(!!data.es_mes_actual);
                renderHistorialKpis(data.kpis);
                renderGraficoBloques(data.bloques);
                renderGraficoEvolucion(data.evolucion_mensual);
                renderGraficoEvolucionBloques(data.evolucion_bloques);
                renderTablaFuncionarios(data.funcionarios);
                renderRankings(data);
                renderGraficoDepartamentos(data.departamentos);
                renderTablaDepartamentos(data.departamentos);
                renderTablaCambios(data.cambios);
            })
            .catch(function (err) {
                mostrarCargando(false);
                mostrarError('Error de red: ' + err.message);
            });
    }

    function mostrarCargando(on) {
        var el  = document.getElementById('historial-cargando');
        var app = document.getElementById('historial-app');
        if (el)  el.style.display  = on ? 'flex' : 'none';
        if (app) app.style.opacity = on ? '0.45' : '1';
    }

    function mostrarError(msg) {
        var el = document.getElementById('historial-error');
        if (!el) return;
        el.textContent = msg;
        el.style.display = 'block';
    }

    function ocultarError() {
        var el = document.getElementById('historial-error');
        if (el) el.style.display = 'none';
    }

    // ----------------------------------------------------------------
    // TAB 1 — KPIs
    // ----------------------------------------------------------------
    function renderHistorialKpis(kpis) {
        if (!kpis) return;
        function set(id, v) { var e = document.getElementById(id); if (e) e.textContent = v; }
        set('kpi-total-prof',  nf(kpis.total_horas_profesor));
        set('kpi-total-dist',  nf(kpis.total_distribuido));
        set('kpi-diferencia',  nf(kpis.total_horas_profesor - kpis.total_distribuido));
        set('kpi-faltantes',   nf(kpis.horas_faltantes));
        set('kpi-exceso',      nf(kpis.horas_exceso));
        set('kpi-pct',         pct(kpis.pct_distribucion) + '%');
        set('kpi-func-ok',     kpis.func_completos);
        set('kpi-func-falt',   kpis.func_faltantes);
        set('kpi-func-exceso', kpis.func_exceso);
        set('kpi-func-total',  kpis.total_funcionarios);
        set('kpi-lectivas',    nf(kpis.total_lectivas));
        set('kpi-no-lectivas', nf(kpis.total_no_lectivas));
        set('kpi-tecnico',     nf(kpis.total_tecnico));
        set('kpi-no-docentes', nf(kpis.total_no_docentes));
    }

    // ----------------------------------------------------------------
    // TAB 1 — Donut bloques
    // ----------------------------------------------------------------
    function renderGraficoBloques(bloques) {
        destruirGrafico('donut');
        var canvas = document.getElementById('chart-donut') || document.getElementById('chart-donut-bloques');
        if (!canvas || !bloques || !bloques.length) return;

        _charts['donut'] = new Chart(canvas, {
            type: 'doughnut',
            data: {
                labels: bloques.map(function (b) { return b.label; }),
                datasets: [{
                    data: bloques.map(function (b) { return parseFloat(b.horas) || 0; }),
                    backgroundColor: COLORES,
                    borderWidth: 2,
                    borderColor: '#fff',
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '60%',
                plugins: {
                    legend: { position: 'bottom', labels: { font: { size: 12 } } },
                    tooltip: {
                        callbacks: {
                            label: function (ctx) {
                                return ' ' + ctx.label + ': ' + nf(ctx.raw) + ' hrs';
                            }
                        }
                    }
                }
            }
        });
    }

    // ----------------------------------------------------------------
    // TAB 2 — Líneas evolución
    // ----------------------------------------------------------------
    function renderGraficoEvolucion(rows) {
        destruirGrafico('evolucion');
        var canvas = document.getElementById('chart-evolucion');
        var wrap   = document.getElementById('chart-evolucion-wrap');
        if (!canvas) return;
        if (!rows || !rows.length) {
            if (wrap) wrap.innerHTML = emptyState();
            return;
        }

        var labels = rows.map(function (r) { return r.nombre_mes; });

        _charts['evolucion'] = new Chart(canvas, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [
                    {
                        label: 'Horas profesor',
                        data: rows.map(function (r) { return parseFloat(r.total_horas_profesor) || 0; }),
                        borderColor: '#004E8C', backgroundColor: 'rgba(0,78,140,.07)',
                        tension: .35, fill: true, pointRadius: 5,
                    },
                    {
                        label: 'Total distribuido',
                        data: rows.map(function (r) { return parseFloat(r.total_distribuido) || 0; }),
                        borderColor: '#10b981', backgroundColor: 'rgba(16,185,129,.07)',
                        tension: .35, fill: true, pointRadius: 5,
                    },
                    {
                        label: 'Diferencia',
                        data: rows.map(function (r) { return parseFloat(r.diferencia) || 0; }),
                        borderColor: '#f59e0b', backgroundColor: 'transparent',
                        tension: .35, fill: false, pointRadius: 5, borderDash: [5, 4],
                    }
                ]
            },
            options: lineOptions()
        });
    }

    // ----------------------------------------------------------------
    // TAB 2 — Barras apiladas bloques por mes
    // ----------------------------------------------------------------
    function renderGraficoEvolucionBloques(rows) {
        destruirGrafico('evo-bloques');
        var canvas = document.getElementById('chart-evolucion-bloques');
        if (!canvas || !rows || !rows.length) return;

        var labels = rows.map(function (r) { return r.nombre_mes; });

        _charts['evo-bloques'] = new Chart(canvas, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [
                    { label: 'Lectivas',         data: rows.map(function(r){return parseFloat(r.lectivas)||0;}),    backgroundColor: COLORES[0] },
                    { label: 'No Lectivas',       data: rows.map(function(r){return parseFloat(r.no_lectivas)||0;}), backgroundColor: COLORES[1] },
                    { label: 'Téc. Pedagógicas',  data: rows.map(function(r){return parseFloat(r.tecnico)||0;}),    backgroundColor: COLORES[2] },
                    { label: 'No Docentes',        data: rows.map(function(r){return parseFloat(r.no_docentes)||0;}),backgroundColor: COLORES[3] },
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index' },
                plugins: { legend: { position: 'bottom' } },
                scales: {
                    x: { stacked: true },
                    y: { stacked: true, beginAtZero: true,
                         ticks: { callback: function (v) { return nf(v); } } }
                }
            }
        });
    }

    function lineOptions() {
        return {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: { position: 'bottom' },
                tooltip: { callbacks: { label: function (c) { return ' ' + c.dataset.label + ': ' + nf(c.raw); } } }
            },
            scales: { y: { beginAtZero: false, ticks: { callback: function (v) { return nf(v); } } } }
        };
    }

    // ----------------------------------------------------------------
    // TAB 3 — Tabla funcionarios
    // ----------------------------------------------------------------
    function renderTablaFuncionarios(rows) {
        var tbody = document.getElementById('tbody-funcionarios');
        if (!tbody) return;
        if (!rows || !rows.length) {
            tbody.innerHTML = '<tr><td colspan="10">' + emptyState() + '</td></tr>';
            return;
        }
        var html = '';
        rows.forEach(function (r) {
            html += '<tr>' +
                '<td>' + r.funcionario + '</td>' +
                '<td class="num">' + nf(r.total_horas_profesor) + '</td>' +
                '<td class="num">' + nf(r.lectivas) + '</td>' +
                '<td class="num">' + nf(r.no_lectivas) + '</td>' +
                '<td class="num">' + nf(r.tecnico) + '</td>' +
                '<td class="num">' + nf(r.no_docentes) + '</td>' +
                '<td class="num">' + nf(r.total_distribuido) + '</td>' +
                '<td class="num">' + nf(r.diferencia) + '</td>' +
                '<td>' + estadoBadge(r.estado) + '</td>' +
                '</tr>';
        });
        tbody.innerHTML = html;
    }

    // ----------------------------------------------------------------
    // TAB 3 — Rankings
    // ----------------------------------------------------------------
    function renderRankings(data) {
        renderRankingLista('lista-ranking-faltantes', data.ranking_faltantes, 'faltante');
        renderRankingLista('lista-ranking-exceso',    data.ranking_exceso,    'exceso');

        // Funcionarios OK
        var ok = (data.funcionarios || []).filter(function (f) { return f.estado === 'completo'; });
        renderRankingLista('lista-ranking-ok', ok.slice(0, 5), 'completo');
    }

    function renderRankingLista(id, rows, tipo) {
        var el = document.getElementById(id);
        if (!el) return;
        if (!rows || !rows.length) {
            el.innerHTML = '<li class="list-group-item text-muted small">Sin datos</li>';
            return;
        }
        var html = '';
        rows.forEach(function (r, i) {
            var dif = Math.abs(parseFloat(r.diferencia) || 0);
            html += '<li class="list-group-item d-flex justify-content-between align-items-center py-2">' +
                '<span class="small">' + (i + 1) + '. ' + r.funcionario + '</span>' +
                '<span class="badge ' + (tipo === 'completo' ? 'hst-badge-ok' : (tipo === 'faltante' ? 'hst-badge-falt' : 'hst-badge-exc')) + '">' +
                (tipo === 'completo' ? 'OK' : nf(dif) + ' hrs') +
                '</span></li>';
        });
        el.innerHTML = html;
    }

    // ----------------------------------------------------------------
    // TAB 4 — Gráfico departamentos
    // ----------------------------------------------------------------
    function renderGraficoDepartamentos(rows) {
        destruirGrafico('deptos');
        var canvas = document.getElementById('chart-departamentos');
        if (!canvas || !rows || !rows.length) return;

        _charts['deptos'] = new Chart(canvas, {
            type: 'bar',
            data: {
                labels: rows.map(function (r) { return r.departamento; }),
                datasets: [{
                    label: 'Horas lectivas',
                    data:  rows.map(function (r) { return parseFloat(r.total_horas) || 0; }),
                    backgroundColor: rows.map(function (_, i) { return COLORES[i % COLORES.length]; }),
                    borderRadius: 6,
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: { x: { beginAtZero: true, ticks: { callback: function (v) { return nf(v); } } } }
            }
        });
    }

    // ----------------------------------------------------------------
    // TAB 4 — Tabla departamentos + KPIs
    // ----------------------------------------------------------------
    function renderTablaDepartamentos(rows) {
        var wrap = document.getElementById('tabla-departamentos-wrap');
        if (!wrap) return;
        if (!rows || !rows.length) { wrap.innerHTML = emptyState(); return; }

        function setKpi(id, v) { var e = document.getElementById(id); if (e) e.textContent = v; }
        setKpi('kpi-dept-mas',    rows[0].departamento);
        setKpi('kpi-dept-menos',  rows[rows.length - 1].departamento);
        setKpi('kpi-dept-total',  rows.length);
        var totalHoras = rows.reduce(function (s, r) { return s + (parseFloat(r.total_horas) || 0); }, 0);
        setKpi('kpi-dept-horas', nf(totalHoras));

        var html = '<table class="hst-table"><thead><tr>' +
            '<th>Departamento</th>' +
            '<th class="num">Asig. 1</th><th class="num">Asig. 2</th>' +
            '<th class="num">Asig. 3</th><th class="num">Electiva</th>' +
            '<th class="num">Total</th><th class="num">%</th>' +
            '</tr></thead><tbody>';

        rows.forEach(function (r) {
            html += '<tr>' +
                '<td>' + r.departamento + '</td>' +
                '<td class="num">' + nf(r.horas_asig1)    + '</td>' +
                '<td class="num">' + nf(r.horas_asig2)    + '</td>' +
                '<td class="num">' + nf(r.horas_asig3)    + '</td>' +
                '<td class="num">' + nf(r.horas_electiva) + '</td>' +
                '<td class="num"><strong>' + nf(r.total_horas) + '</strong></td>' +
                '<td class="num">' + pct(r.pct) + '%</td>' +
                '</tr>';
        });
        html += '</tbody></table>';
        wrap.innerHTML = html;
    }

    // ----------------------------------------------------------------
    // TAB 5 — Cambios detectados
    // ----------------------------------------------------------------
    function renderTablaCambios(rows) {
        var tbody = document.getElementById('tbody-cambios');
        if (!tbody) return;
        if (!rows || !rows.length) {
            tbody.innerHTML = '<tr><td colspan="8">' + emptyState('No se detectaron cambios entre meses') + '</td></tr>';
            return;
        }

        var labels = {
            ht: 'Horas profesor', lectivas: 'Lectivas', no_lectivas: 'No Lectivas',
            tecnico: 'Téc. Pedagógicas', no_docentes: 'No Docentes',
            total_distribuido: 'Total distribuido', todos: '—',
        };

        var html = '';
        rows.forEach(function (r) {
            if (r.estado === 'neutral' && r.campo === 'todos') {
                html += '<tr class="table-light text-muted">' +
                    '<td>' + r.funcionario + '</td>' +
                    '<td>' + r.nombre_mes_anterior + '</td>' +
                    '<td>' + r.nombre_mes_actual   + '</td>' +
                    '<td colspan="4" class="text-center fst-italic small">Sin cambios detectados</td>' +
                    '<td>' + tipoBadge('Sin cambio', 'neutral') + '</td></tr>';
                return;
            }
            var signo = parseFloat(r.variacion) >= 0 ? '+' : '';
            html += '<tr>' +
                '<td>' + r.funcionario + '</td>' +
                '<td>' + r.nombre_mes_anterior + '</td>' +
                '<td>' + r.nombre_mes_actual   + '</td>' +
                '<td>' + (labels[r.campo] || r.campo) + '</td>' +
                '<td class="num">' + nf(r.valor_anterior) + '</td>' +
                '<td class="num">' + nf(r.valor_actual)   + '</td>' +
                '<td class="num">' + signo + nf(r.variacion) + '</td>' +
                '<td>' + tipoBadge(r.tipo, r.estado) + '</td>' +
                '</tr>';
        });
        tbody.innerHTML = html;
    }

    // ----------------------------------------------------------------
    // Inicialización
    // ----------------------------------------------------------------
    function init() {
        cargarHistorial();
        var form = document.getElementById('frmHistorial');
        if (form) {
            form.querySelectorAll('select, input[type=hidden]').forEach(function (el) {
                el.addEventListener('change', function () {
                    var hoy = new Date();
                    if (el.name === 'mes' && getAnoSeleccionado() === hoy.getFullYear() && getMesSeleccionado() === (hoy.getMonth() + 1)) {
                        advertirMesCurso();
                    }
                    cargarHistorial();
                });
            });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }

})();
