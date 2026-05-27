/*
|--------------------------------------------------------------------------
| ESTADO GLOBAL DEL MODULO HISTORICO
|--------------------------------------------------------------------------
| Variables utilizadas por graficos, modales, cargas AJAX y control visual.
|--------------------------------------------------------------------------
*/
var chartPrincipal = null;
var modalCorreo = null;
var splashInicio = Date.now();
var splashMinimoMs = 3000;
var splashInicialPendiente = true;
var filtrosInicialesHistorico = {
    ano: '',
    colegio: '0'
};

/*
|--------------------------------------------------------------------------
| PANTALLA DE CARGA
|--------------------------------------------------------------------------
| Funciones para mostrar y ocultar pantalla de carga del modulo.
|--------------------------------------------------------------------------
*/
function mostrarPantallaCargando() {
    $('#pantalla-cargando').stop(true, true).removeClass('ocultando').css('display', 'flex');
}

function ocultarPantallaCargando() {
    var $p = $('#pantalla-cargando');
    var $app = $('#historico_app');

    if (!$p.length) {
        $app.removeClass('historico-app-hidden');
        return;
    }

    var espera = 0;
    if (splashInicialPendiente) {
        espera = Math.max(0, splashMinimoMs - (Date.now() - splashInicio));
        splashInicialPendiente = false;
    }

    window.setTimeout(function () {
        $p.addClass('ocultando').fadeOut(280, function () {
            $app.removeClass('historico-app-hidden');
        });
    }, espera);
}

/*
|--------------------------------------------------------------------------
| HELPERS NUMERICOS
|--------------------------------------------------------------------------
| Funciones para formatear numeros, porcentajes y variaciones.
|--------------------------------------------------------------------------
*/
function nf(val) {
    var n = parseFloat(val) || 0;
    return n.toLocaleString('es-CL', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    });
}

function formatearDelta(val) {
    var n = parseFloat(val) || 0;
    return (n > 0 ? '+' : '') + nf(n);
}

/*
|--------------------------------------------------------------------------
| BADGES Y ESTADOS VISUALES
|--------------------------------------------------------------------------
| Funciones que generan etiquetas visuales para tendencias y variaciones.
|--------------------------------------------------------------------------
*/
function renderTrendBadge(trend) {
    if (trend === 'up') {
        return '<span class="hist-trend hist-trend-up"><i class="bi bi-arrow-up-right"></i></span>';
    }
    if (trend === 'down') {
        return '<span class="hist-trend hist-trend-down"><i class="bi bi-arrow-down-right"></i></span>';
    }
    return '<span class="hist-trend hist-trend-neutral"><i class="bi bi-dash-lg"></i></span>';
}

function variacionBadge(val) {
    var n = parseFloat(val) || 0;
    if (Math.abs(n) < 0.01) {
        return '<span class="badge rounded-pill bg-secondary-subtle text-secondary">Sin cambio</span>';
    }
    if (n > 0) {
        return '<span class="badge rounded-pill bg-success-subtle text-success"><i class="bi bi-arrow-up-right"></i> +' + nf(n) + '</span>';
    }
    return '<span class="badge rounded-pill bg-danger-subtle text-danger"><i class="bi bi-arrow-down-right"></i> ' + nf(n) + '</span>';
}

/*
|--------------------------------------------------------------------------
| COMPONENTES HTML DINAMICOS
|--------------------------------------------------------------------------
| Funciones que renderizan cards, KPIs y estados vacios.
|--------------------------------------------------------------------------
*/
function histEmpty(icon, msg) {
    return '<div class="hist-empty"><i class="bi ' + icon + '"></i><p>' + msg + '</p></div>';
}

function renderCard(c, colClass) {
    var html = '<div class="' + colClass + '">';
    html += '<article class="hist-card hist-card-' + c.tone + '">';
    html += '<div class="d-flex justify-content-between align-items-start gap-2">';
    html += '<div class="hist-card-meta">' + c.meta + '</div>';
    if (c.trend) {
        html += renderTrendBadge(c.trend);
    }
    html += '</div>';
    html += '<div class="hist-card-icon"><i class="bi ' + c.icon + '"></i></div>';
    html += '<div class="hist-card-value">' + c.value + '</div>';
    html += '<div class="hist-card-label">' + c.label + '</div>';
    html += '</article></div>';
    return html;
}

function renderKpisResumen(kpis) {
    var ultimoMes = kpis.ultimo_mes || 'Sin datos';

    var fila1 = [
        { label: 'HT Clasificación', value: nf(kpis.horas_totales), meta: 'Último mes: ' + ultimoMes, icon: 'bi-clock-history', tone: 'primary' },
        { label: 'Horas Lectivas', value: nf(kpis.lectivas), meta: 'Último mes registrado', icon: 'bi-journal-bookmark-fill', tone: 'lectivas' },
        { label: 'Horas No Lectivas', value: nf(kpis.no_lectivas), meta: 'Último mes registrado', icon: 'bi-stack', tone: 'hnl' },
        { label: 'Téc. Pedagógicas', value: nf(kpis.tecnico), meta: 'Último mes registrado', icon: 'bi-diagram-3-fill', tone: 'htp' },
        { label: 'No Docentes', value: nf(kpis.no_docentes), meta: 'Último mes registrado', icon: 'bi-briefcase-fill', tone: 'ond' }
    ];
    var fila2 = [
        { label: 'Total Distribuido', value: nf(kpis.total_distribuido), meta: 'Suma de los 4 bloques', icon: 'bi-calculator-fill', tone: 'primary' },
        { label: 'Diferencia con HT', value: nf(kpis.diferencia), meta: 'Clasif. - distribuido', icon: 'bi-sliders', tone: 'hnl' },
        { label: 'Variación mes ant.', value: formatearDelta(kpis.variacion), meta: 'Total distribuido', icon: 'bi-activity', tone: 'ond', trend: kpis.variacion_estado }
    ];

    var htmlFila1 = '';
    fila1.forEach(function (c) {
        htmlFila1 += renderCard(c, 'col-12 col-sm-6 col-xl');
    });

    var htmlFila2 = '';
    fila2.forEach(function (c) {
        htmlFila2 += renderCard(c, 'col-12 col-sm-6 col-xl-4');
    });

    $('#kpi_fila1').html(htmlFila1);
    $('#kpi_fila2').html(htmlFila2);
}

function renderTablaFuncionario(rows) {
    var filtroFunc = parseInt($('#filtro_funcionario').val(), 10) || 0;
    if (filtroFunc <= 0) {
        $('#tabla_funcionario').html(histEmpty('bi-person-vcard', 'Selecciona un funcionario en los filtros para ver su evolución mensual.'));
        return;
    }
    if (!rows || rows.length === 0) {
        $('#tabla_funcionario').html(histEmpty('bi-inbox', 'Sin datos para el período seleccionado.'));
        return;
    }

    var html = '<div class="table-responsive">';
    html += '<table class="table table-striped table-hover tabla-historico w-100">';
    html += '<thead><tr>';
    html += '<th>Mes</th>';
    html += '<th class="text-end">HT Clasif.</th>';
    html += '<th class="text-end">Total Distrib.</th>';
    html += '<th class="text-end">Diferencia</th>';
    html += '<th>Variación</th>';
    html += '</tr></thead><tbody>';

    rows.forEach(function (row) {
        html += '<tr>';
        html += '<td>' + (row.nombre_mes || '') + '</td>';
        html += '<td class="text-end">' + nf(row.ht) + '</td>';
        html += '<td class="text-end fw-semibold">' + nf(row.total_distribuido) + '</td>';
        html += '<td class="text-end">' + nf(row.diferencia) + '</td>';
        html += '<td>' + variacionBadge(row.variacion) + '</td>';
        html += '</tr>';
    });

    html += '</tbody></table></div>';
    $('#tabla_funcionario').html(html);
    inicializarTablasHistorico();
}

/*
|--------------------------------------------------------------------------
| TABLAS DATATABLES
|--------------------------------------------------------------------------
| Funciones para construir, destruir e inicializar tablas del historico.
|--------------------------------------------------------------------------
*/
function destruirDataTablesHistorico() {
    $('.tabla-historico').each(function () {
        if ($.fn.DataTable.isDataTable(this)) {
            $(this).DataTable().destroy();
        }
    });
}

function inicializarTablasHistorico() {
    $('.tabla-historico').each(function () {
        if ($.fn.DataTable.isDataTable(this)) {
            $(this).DataTable().destroy();
        }
        $(this).DataTable({
            pageLength: 15,
            scrollX: true,
            responsive: false,
            order: [],
            language: { url: 'https://cdn.datatables.net/plug-ins/1.13.8/i18n/es-ES.json' },
            dom: 'Bfrtip',
            buttons: [
                { extend: 'csvHtml5', text: '<i class="bi bi-filetype-csv"></i> CSV', className: 'btn btn-sm btn-outline-primary' },
                { extend: 'excelHtml5', text: '<i class="bi bi-file-earmark-excel"></i> Excel', className: 'btn btn-sm btn-outline-success' }
            ]
        });
    });
}

function inicializarTooltips() {
    $('[data-bs-toggle="tooltip"]').each(function () {
        if (!bootstrap.Tooltip.getInstance(this)) {
            new bootstrap.Tooltip(this);
        }
    });
}

/*
|--------------------------------------------------------------------------
| GRAFICOS
|--------------------------------------------------------------------------
| Funciones relacionadas con Chart.js y descarga de graficos.
|--------------------------------------------------------------------------
*/
function renderGrafico(payload) {
    var ctx = document.getElementById('chart_principal');
    if (!ctx) {
        return;
    }
    if (chartPrincipal) {
        chartPrincipal.destroy();
    }
    chartPrincipal = new Chart(ctx, {
        type: 'line',
        data: payload || { labels: [], datasets: [] },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom' } },
            scales: { y: { beginAtZero: true } }
        }
    });
}

function descargarGrafico(canvasId, nombreArchivo) {
    var canvas = document.getElementById(canvasId);
    if (!canvas) {
        return;
    }
    var enlace = document.createElement('a');
    enlace.href = canvas.toDataURL('image/png', 1);
    enlace.download = nombreArchivo || (canvasId + '.png');
    enlace.click();
}

/*
|--------------------------------------------------------------------------
| FILTROS Y ACCIONES
|--------------------------------------------------------------------------
| Funciones para serializar filtros, resetear filtros y construir URLs.
|--------------------------------------------------------------------------
*/
function capturarFiltrosIniciales() {
    filtrosInicialesHistorico.ano = $('#filtro_ano').val() || '';
    filtrosInicialesHistorico.colegio = $('#filtro_colegio').length ? ($('#filtro_colegio').val() || '0') : '0';
}

function resetFiltros() {
    $('#filtro_ano').val(filtrosInicialesHistorico.ano);
    $('#filtro_mes').val('0');
    if ($('#filtro_colegio').length) {
        $('#filtro_colegio').val(filtrosInicialesHistorico.colegio);
    }
    $('#filtro_funcionario').val('0');
    $('#filtro_departamento').val('0');
    $('#filtro_ccosto').val('0');
    cargarHistorico();
}

function serializarFiltros() {
    return $('#frmHistorico').serialize();
}

function construirUrlAccion(base) {
    return base + '?' + serializarFiltros();
}

function abrirDescargaPdf() {
    window.open(construirUrlAccion('ajax/historico_export_pdf.php'), '_blank');
}

function abrirDescargaExcel() {
    window.open(construirUrlAccion('ajax/historico_export_excel.php'), '_blank');
}

function enviarCorreoHistorico() {
    var payload = $('#frmHistorico').serializeArray();
    $('#frmHistoricoCorreo').serializeArray().forEach(function (i) {
        payload.push(i);
    });
    mostrarPantallaCargando();
    $.ajax({
        url: 'ajax/historico_send_mail.php',
        type: 'POST',
        dataType: 'json',
        data: $.param(payload),
        success: function (resp) {
            if (!resp || !resp.ok) {
                Swal.fire('Error', resp && resp.error ? resp.error : 'No fue posible enviar el correo.', 'error');
                return;
            }
            modalCorreo.hide();
            Swal.fire('Enviado', resp.message, 'success');
        },
        error: function (xhr) {
            var msg = 'No fue posible enviar el correo.';
            if (xhr && xhr.responseJSON && xhr.responseJSON.error) {
                msg = xhr.responseJSON.error;
            }
            Swal.fire('Error', msg, 'error');
        },
        complete: function () {
            ocultarPantallaCargando();
        }
    });
}

/*
|--------------------------------------------------------------------------
| CARGA AJAX DEL HISTORICO
|--------------------------------------------------------------------------
| Funciones que consultan datos del historico mediante AJAX.
|--------------------------------------------------------------------------
*/
function cargarHistorico() {
    mostrarPantallaCargando();
    $.ajax({
        url: 'ajax/historico_data.php',
        type: 'GET',
        dataType: 'json',
        data: $('#frmHistorico').serialize(),
        success: function (resp) {
            if (!resp || !resp.ok) {
                Swal.fire('Error', resp && resp.error ? resp.error : 'No fue posible cargar el histórico.', 'error');
                return;
            }

            $('#historico_resumen_texto').text(resp.resumen_texto);

            var mesActual = $('#filtro_mes').val();
            $('#filtro_mes').html(resp.mes_options_html);
            if ($('#filtro_mes option[value="' + mesActual + '"]').length > 0) {
                $('#filtro_mes').val(mesActual);
            } else {
                $('#filtro_mes').val('0');
            }

            var funcActual = $('#filtro_funcionario').val();
            $('#filtro_funcionario').html(resp.funcionario_options_html);
            if ($('#filtro_funcionario option[value="' + funcActual + '"]').length > 0) {
                $('#filtro_funcionario').val(funcActual);
            }

            renderKpisResumen(resp.kpis_raw);
            renderGrafico(resp.charts.resumen_lineas);

            destruirDataTablesHistorico();
            $('#tabla_resumen_mensual').html(resp.tablas.resumen);
            $('#tabla_cambios').html(resp.tablas.cambios);
            renderTablaFuncionario(resp.detalle_raw);
            inicializarTablasHistorico();
            inicializarTooltips();
        },
        error: function (xhr) {
            var msg = 'No fue posible cargar la información histórica.';
            if (xhr && xhr.responseJSON && xhr.responseJSON.error) {
                msg = xhr.responseJSON.error;
            }
            Swal.fire('Error', msg, 'error');
        },
        complete: function () {
            ocultarPantallaCargando();
        }
    });
}

/*
|--------------------------------------------------------------------------
| ESTADO ACTUAL
|--------------------------------------------------------------------------
| Funciones para cargar y renderizar la pestana de estado actual.
|--------------------------------------------------------------------------
*/
function cargarEstadoActual() {
    $('#panel_estado_actual').html('<div class="hist-empty"><i class="bi bi-arrow-repeat"></i><p>Cargando datos actuales...</p></div>');
    $.ajax({
        url: 'ajax/historico_estado_actual.php',
        type: 'GET',
        dataType: 'json',
        success: function (resp) {
            if (!resp || !resp.ok) {
                $('#panel_estado_actual').html(histEmpty('bi-exclamation-triangle',
                    resp && resp.error ? resp.error : 'Error al cargar datos actuales.'));
                return;
            }
            renderEstadoActual(resp.datos, resp.es_superadmin);
        },
        error: function () {
            $('#panel_estado_actual').html(histEmpty('bi-exclamation-triangle', 'No fue posible cargar los datos actuales.'));
        }
    });
}

function renderEstadoActual(datos, esSuperadmin) {
    if (!datos || datos.length === 0) {
        $('#panel_estado_actual').html(histEmpty('bi-person-x',
            'No existen funcionarios vigentes con datos de distribución.'));
        return;
    }

    if (esSuperadmin && datos.length > 1) {
        var html = '<div class="table-responsive">';
        html += '<table class="table table-striped table-hover tabla-historico w-100">';
        html += '<thead><tr>';
        html += '<th>Colegio</th>';
        html += '<th class="text-center">Funcionarios</th>';
        html += '<th class="text-end">HT Clasif.</th>';
        html += '<th class="text-end">Lectivas</th>';
        html += '<th class="text-end">No Lectivas</th>';
        html += '<th class="text-end">Téc. Ped.</th>';
        html += '<th class="text-end">No Docentes</th>';
        html += '<th class="text-end">Total Distrib.</th>';
        html += '<th class="text-end">Diferencia</th>';
        html += '</tr></thead><tbody>';

        datos.forEach(function (d) {
            var dif = parseFloat(d.diferencia) || 0;
            var difClass = Math.abs(dif) < 0.01 ? 'text-success fw-semibold' :
                (dif > 0 ? 'text-warning fw-semibold' : 'text-danger fw-semibold');
            html += '<tr>';
            html += '<td><strong>' + d.colegio + '</strong></td>';
            html += '<td class="text-center">' + d.total_funcionarios + '</td>';
            html += '<td class="text-end">' + nf(d.total_clasificacion) + '</td>';
            html += '<td class="text-end">' + nf(d.total_lectivas) + '</td>';
            html += '<td class="text-end">' + nf(d.total_no_lectivas) + '</td>';
            html += '<td class="text-end">' + nf(d.total_tecnico_pedagogicas) + '</td>';
            html += '<td class="text-end">' + nf(d.total_no_docentes) + '</td>';
            html += '<td class="text-end fw-semibold">' + nf(d.total_distribuido) + '</td>';
            html += '<td class="text-end ' + difClass + '">' + nf(dif) + '</td>';
            html += '</tr>';
        });

        html += '</tbody></table></div>';
        $('#panel_estado_actual').html(html);
        inicializarTablasHistorico();
        return;
    }

    var d = datos[0];
    var cabecera = '<div class="hist-tab-info mb-4">'
        + '<i class="bi bi-building me-1"></i>'
        + '<strong>' + d.colegio + '</strong>'
        + ' &mdash; <strong>' + d.total_funcionarios + '</strong> funcionario(s) vigente(s) con distribución horaria.'
        + '</div>';

    var fila1 = [
        { label: 'HT Clasificación', value: nf(d.total_clasificacion), meta: 'Clasificación docente vigente', icon: 'bi-clock-history', tone: 'primary' },
        { label: 'Horas Lectivas', value: nf(d.total_lectivas), meta: 'Total horas lectivas', icon: 'bi-journal-bookmark-fill', tone: 'lectivas' },
        { label: 'Horas No Lectivas', value: nf(d.total_no_lectivas), meta: 'Total horas no lectivas', icon: 'bi-stack', tone: 'hnl' },
        { label: 'Téc. Pedagógicas', value: nf(d.total_tecnico_pedagogicas), meta: 'Total horas técnico ped.', icon: 'bi-diagram-3-fill', tone: 'htp' },
        { label: 'No Docentes', value: nf(d.total_no_docentes), meta: 'Otras horas no docentes', icon: 'bi-briefcase-fill', tone: 'ond' }
    ];

    var difVal = parseFloat(d.diferencia) || 0;
    var difTone = Math.abs(difVal) < 0.01 ? 'htp' : (difVal > 0 ? 'hnl' : 'lectivas');
    var fila2 = [
        { label: 'Total Distribuido', value: nf(d.total_distribuido), meta: 'Suma de los 4 bloques', icon: 'bi-calculator-fill', tone: 'primary' },
        { label: 'Diferencia con HT', value: nf(difVal), meta: 'Clasif. - distribuido', icon: 'bi-sliders', tone: difTone }
    ];

    var htmlF1 = '';
    var htmlF2 = '';
    fila1.forEach(function (c) {
        htmlF1 += renderCard(c, 'col-12 col-sm-6 col-xl');
    });
    fila2.forEach(function (c) {
        htmlF2 += renderCard(c, 'col-12 col-sm-6 col-xl-6');
    });

    $('#panel_estado_actual').html(
        cabecera +
        '<div class="row g-3 mb-3">' + htmlF1 + '</div>' +
        '<div class="row g-3">' + htmlF2 + '</div>'
    );
}

/*
|--------------------------------------------------------------------------
| INICIALIZACION DEL MODULO
|--------------------------------------------------------------------------
| Eventos iniciales cuando carga la pagina.
|--------------------------------------------------------------------------
*/
$(function () {
    capturarFiltrosIniciales();
    modalCorreo = new bootstrap.Modal(document.getElementById('modalHistoricoCorreo'));

    $('#frmHistorico').on('change', 'select', function () {
        cargarHistorico();
    });

    $('#historicoTabs button[data-tab]').on('shown.bs.tab', function () {
        if (chartPrincipal) {
            chartPrincipal.resize();
        }
    });

    $('#btn_limpiar_filtros').on('click', resetFiltros);
    $('#btn_descargar_pdf').on('click', abrirDescargaPdf);
    $('#btn_descargar_excel').on('click', abrirDescargaExcel);

    $('#btn_enviar_correo').on('click', function () {
        $('input[name="asunto"]').val('Reporte histórico de horas docentes - ' + $('#filtro_ano').val());
        modalCorreo.show();
    });

    $('#btn_confirmar_envio_correo').on('click', function () {
        if (!$('#frmHistoricoCorreo')[0].checkValidity()) {
            $('#frmHistoricoCorreo')[0].reportValidity();
            return;
        }
        enviarCorreoHistorico();
    });

    cargarEstadoActual();
    cargarHistorico();
});
