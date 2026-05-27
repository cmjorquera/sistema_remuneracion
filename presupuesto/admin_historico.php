<?php
session_start();

require_once __DIR__ . '/class/HistoricoHorasDocentes.php';

$historico = new HistoricoHorasDocentes();
$claveEliminarFoto = 'Ingeniero86#';

function admin_hist_id_usuario_tipo()
{
    if (isset($_SESSION['id_usuario_tipo'])) {
        return (int)$_SESSION['id_usuario_tipo'];
    }
    if (isset($_SESSION['idusuario_tipo'])) {
        return (int)$_SESSION['idusuario_tipo'];
    }
    return 0;
}

$esUsuarioTipoAdmin = admin_hist_id_usuario_tipo() === 1;

function admin_hist_json($payload, $status = 200)
{
    http_response_code($status);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function admin_hist_h($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function admin_hist_colegio_permitido($historico, $idColegio)
{
    $esUsuarioTipoAdmin = admin_hist_id_usuario_tipo() === 1;
    if (!$esUsuarioTipoAdmin) {
        return (int)$historico->getIdColegioSesion();
    }
    return max(0, (int)$idColegio);
}

function admin_hist_primer_colegio_valido($colegios, $idColegioSesion)
{
    foreach ($colegios as $colegio) {
        $idColegio = isset($colegio['id_colegio']) ? (int)$colegio['id_colegio'] : 0;
        if ($idColegio > 0 && $idColegio === (int)$idColegioSesion) {
            return $idColegio;
        }
    }
    foreach ($colegios as $colegio) {
        $idColegio = isset($colegio['id_colegio']) ? (int)$colegio['id_colegio'] : 0;
        if ($idColegio > 0) {
            return $idColegio;
        }
    }
    return (int)$idColegioSesion;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion'])) {
    try {
        $accion = trim((string)$_POST['accion']);
        $ano = isset($_POST['ano']) ? (int)$_POST['ano'] : (int)date('Y');
        $mes = isset($_POST['mes']) ? (int)$_POST['mes'] : 0;
        $idColegio = admin_hist_colegio_permitido($historico, isset($_POST['id_colegio']) ? (int)$_POST['id_colegio'] : 0);
        if ($idColegio <= 0) {
            admin_hist_json(array('ok' => false, 'mensaje' => 'Debes seleccionar un colegio específico.'), 400);
        }

        if ($accion === 'resumen') {
            $resumen = $historico->obtenerResumenAdminHistorico($ano, $idColegio);
            $resumen['estado_cron'] = $historico->obtenerEstadoCronMensual($idColegio);
            admin_hist_json(array(
                'ok' => true,
                'mensaje' => 'Resumen cargado.',
                'data' => $resumen,
            ));
        }

        if ($accion === 'detalle') {
            admin_hist_json(array(
                'ok' => true,
                'mensaje' => 'Detalle cargado.',
                'data' => $historico->obtenerDetalleSnapshot($ano, $mes, $idColegio),
            ));
        }

        if ($accion === 'contar_snapshot') {
            admin_hist_json(array(
                'ok' => true,
                'mensaje' => 'Conteo cargado.',
                'data' => array(
                    'total' => $historico->contarSnapshot($ano, $mes, $idColegio),
                ),
            ));
        }

        if ($accion === 'funcionarios_snapshot') {
            admin_hist_json(array(
                'ok' => true,
                'mensaje' => 'Funcionarios cargados.',
                'data' => $historico->obtenerFuncionariosSnapshot($ano, $mes, $idColegio),
            ));
        }

        if ($accion === 'crear_snapshot') {
            $modo = isset($_POST['modo']) ? trim((string)$_POST['modo']) : 'crear';
            $observacion = isset($_POST['observacion']) ? trim((string)$_POST['observacion']) : '';
            $resultado = $historico->crearSnapshotMensual($ano, $mes, $idColegio, $modo, $observacion);
            $mensaje = 'Foto mensual generada correctamente.';
            if (isset($resultado['esperados']) && (int)$resultado['esperados'] <= 0) {
                $mensaje = 'No existen funcionarios vigentes para generar la foto mensual.';
            } elseif ($modo === 'agregar_faltantes') {
                $mensaje = 'Funcionarios faltantes agregados correctamente.';
            } elseif ($modo === 'reemplazar') {
                $mensaje = 'Foto mensual reemplazada correctamente.';
            }
            admin_hist_json(array(
                'ok' => true,
                'mensaje' => $mensaje,
                'data' => $resultado,
            ));
        }

        if ($accion === 'eliminar_snapshot') {
            $clave = isset($_POST['clave']) ? (string)$_POST['clave'] : '';
            if (!hash_equals($claveEliminarFoto, $clave)) {
                admin_hist_json(array('ok' => false, 'mensaje' => 'Clave incorrecta. No se eliminó la foto mensual.'), 403);
            }
            $eliminados = $historico->eliminarSnapshotMensual($ano, $mes, $idColegio);
            admin_hist_json(array(
                'ok' => true,
                'mensaje' => 'Snapshot mensual eliminado correctamente.',
                'data' => array('eliminados' => $eliminados),
            ));
        }

        admin_hist_json(array('ok' => false, 'mensaje' => 'Accion no reconocida.'), 400);
    } catch (Throwable $e) {
        admin_hist_json(array('ok' => false, 'mensaje' => $e->getMessage()), 500);
    }
}

$filtros = $historico->sanitizeFilters($_GET);
$anios = $historico->getAniosDisponibles();
$colegios = $historico->obtenerColegiosDisponibles();
$meses = $historico->obtenerMesesArray();
$esSuperadmin = $esUsuarioTipoAdmin;
$idColegioSesion = $historico->getIdColegioSesion();
$idColegioInicial = admin_hist_colegio_permitido($historico, isset($_GET['id_colegio']) ? (int)$_GET['id_colegio'] : 0);
$idColegioInicial = $idColegioInicial > 0 ? $idColegioInicial : admin_hist_primer_colegio_valido($colegios, $idColegioSesion);
$anoInicial = isset($_GET['ano']) ? (int)$_GET['ano'] : (int)$filtros['ano'];
$mesInicial = isset($_GET['mes']) ? (int)$_GET['mes'] : 0;
if ($mesInicial < 0 || $mesInicial > 12) {
    $mesInicial = 0;
}
$nombreColegioSesion = '';
foreach ($colegios as $colegio) {
    if ((int)$colegio['id_colegio'] === (int)$idColegioSesion) {
        $nombreColegioSesion = (string)$colegio['nom_colegio'];
        break;
    }
}
if ($nombreColegioSesion === '') {
    $nombreColegioSesion = 'Colegio ' . (int)$idColegioSesion;
}
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Administrador de Histórico Mensual</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.5.0/css/responsive.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.2/css/buttons.bootstrap5.min.css">
    <link rel="stylesheet" type="text/css" href="../css/modulo_layout.css">
    <link rel="stylesheet" type="text/css" href="../css/presupuesto.css">
</head>
<body class="modulo-presupuesto-body">
<main class="modulo-page-wrap py-3">
    <div class="modulo-shell">
        <div class="modulo-shell-inner">
            <div class="admin-hist-shell">
                <section class="admin-hist-header">
                    <div>
                        <h4>Administrador de Histórico Mensual</h4>
                        <small>Gestión de snapshots mensuales de distribución horaria docente</small>
                    </div>
                    <div class="fs-3"><i class="bi bi-database-check"></i></div>
                </section>

                <section class="admin-panel filter-admin-card">
                    <div class="admin-section-title"><i class="bi bi-funnel-fill"></i> Filtros</div>
                    <form id="form_admin_hist" class="row g-3 align-items-end">
                        <div class="col-12 col-md-2">
                            <label class="form-label fw-semibold">Año</label>
                            <select class="form-select" id="filtro_ano" name="ano">
                                <?php foreach ($anios as $anio) { ?>
                                    <option value="<?php echo (int)$anio; ?>"<?php echo (int)$anio === (int)$anoInicial ? ' selected' : ''; ?>><?php echo (int)$anio; ?></option>
                                <?php } ?>
                            </select>
                        </div>
                        <div class="col-12 col-md-3">
                            <label class="form-label fw-semibold">Mes</label>
                            <select class="form-select" id="filtro_mes" name="mes">
                                <option value="0"<?php echo $mesInicial === 0 ? ' selected' : ''; ?>>Todos los meses</option>
                                <?php foreach ($meses as $idMes => $nombreMes) { ?>
                                    <option value="<?php echo (int)$idMes; ?>"<?php echo (int)$idMes === (int)$mesInicial ? ' selected' : ''; ?>>
                                        <?php echo admin_hist_h($nombreMes); ?>
                                    </option>
                                <?php } ?>
                            </select>
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label fw-semibold">Colegio</label>
                            <?php if ($esSuperadmin) { ?>
                                <select class="form-select" id="filtro_colegio" name="id_colegio">
                                    <?php foreach ($colegios as $colegio) { ?>
                                        <option value="<?php echo (int)$colegio['id_colegio']; ?>"<?php echo (int)$colegio['id_colegio'] === (int)$idColegioInicial ? ' selected' : ''; ?>>
                                            <?php echo admin_hist_h($colegio['nom_colegio']); ?>
                                        </option>
                                    <?php } ?>
                                </select>
                            <?php } else { ?>
                                <input type="hidden" id="filtro_colegio" name="id_colegio" value="<?php echo (int)$idColegioSesion; ?>">
                                <span class="colegio-badge-admin"><i class="bi bi-building me-2"></i><?php echo admin_hist_h($nombreColegioSesion); ?></span>
                            <?php } ?>
                        </div>
                        <div class="col-12 col-md-3 d-flex gap-2">
                            <button type="button" id="btn_sacar_foto" class="btn btn-admin-success flex-fill"><i class="bi bi-camera-fill"></i> Sacar foto mensual</button>
                        </div>
                    </form>
                </section>

                <section class="cron-status-card" id="cron_status_card">
                    <div>
                        <div class="cron-status-title"><i class="bi bi-calendar2-check-fill"></i> Estado del cron mensual</div>
                        <div class="cron-status-text" data-cron="texto">Validando estado de la foto mensual...</div>
                        <div class="cron-status-meta">
                            <span data-cron="cantidad">Funcionarios cargados: -</span>
                            <span class="mx-2">|</span>
                            <span data-cron="ultima">Última creación: -</span>
                        </div>
                    </div>
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <span class="cron-status-badge is-pending" data-cron="badge"><i class="bi bi-hourglass-split"></i> Cron pendiente</span>
                        <button type="button" id="btn_cron_sacar_foto" class="btn btn-admin-success d-none"><i class="bi bi-camera-fill"></i> Sacar foto mensual</button>
                    </div>
                </section>

                <section class="row g-3 mb-3" id="cards_resumen">
                    <div class="col-12 col-md-6 col-xl-3"><div class="admin-card card-admin-historico"><div class="admin-card-icon"><i class="bi bi-calendar-check"></i></div><div class="admin-card-value admin-card-list" data-card="meses">Sin datos</div><div class="admin-card-label">Meses con foto</div></div></div>
                    <div class="col-12 col-md-6 col-xl-3"><div class="admin-card card-admin-historico"><div class="admin-card-icon"><i class="bi bi-people-fill"></i></div><div class="admin-card-value" data-card="funcionarios">0</div><div class="admin-card-label">Total funcionarios históricos</div></div></div>
                    <div class="col-12 col-md-6 col-xl-3"><div class="admin-card card-admin-historico"><div class="admin-card-icon"><i class="bi bi-clock-history"></i></div><div class="admin-card-value fs-6 pt-2" data-card="ultima">Sin datos</div><div class="admin-card-label">Última foto generada</div></div></div>
                    <div class="col-12 col-md-6 col-xl-3"><div class="admin-card card-admin-historico"><div class="admin-card-icon"><i class="bi bi-exclamation-circle"></i></div><div class="admin-card-value admin-card-list" data-card="pendientes">Enero, Febrero, Marzo, Abril, Mayo, Junio, Julio, Agosto, Septiembre, Octubre, Noviembre, Diciembre</div><div class="admin-card-label">Meses pendientes</div></div></div>
                </section>

                <section class="admin-panel">
                    <div class="d-flex flex-column flex-lg-row justify-content-between gap-2 mb-3">
                        <div class="admin-section-title mb-0"><i class="bi bi-table"></i> Snapshots por mes</div>
                        <div class="text-muted small">El snapshot automático debe ejecutarse mediante cron_snapshot_historico.php el día 01 de cada mes. Este botón manual es solo respaldo.</div>
                    </div>
                    <div class="table-responsive">
                        <table id="tabla_admin_historico" class="table table-striped table-bordered table-hover w-100">
                            <thead>
                                <tr>
                                    <th>Año</th>
                                    <th>Mes</th>
                                    <th>Estado</th>
                                    <th>Funcionarios cargados</th>
                                    <th>Primera carga</th>
                                    <th>Última actualización</th>
                                    <th>Acciones</th>
                                    <th>Orden mes</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </section>
            </div>
        </div>
    </div>
</main>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.datatables.net/responsive/2.5.0/js/dataTables.responsive.min.js"></script>
<script src="https://cdn.datatables.net/responsive/2.5.0/js/responsive.bootstrap5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/jszip@3.10.1/dist/jszip.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js"></script>
<script>
const MESES = <?php echo json_encode($meses, JSON_UNESCAPED_UNICODE); ?>;
const COLEGIOS = <?php echo json_encode($colegios, JSON_UNESCAPED_UNICODE); ?>;
const ES_SUPERADMIN = <?php echo $esSuperadmin ? 'true' : 'false'; ?>;
const NOMBRE_COLEGIO_SESION = <?php echo json_encode($nombreColegioSesion, JSON_UNESCAPED_UNICODE); ?>;
const CLAVE_ELIMINAR_FOTO = <?php echo json_encode($claveEliminarFoto, JSON_UNESCAPED_UNICODE); ?>;
let tablaAdmin = null;
let estadoCronMensual = null;

function postAdmin(data) {
    return $.ajax({
        url: 'admin_historico.php',
        type: 'POST',
        dataType: 'json',
        data: data
    });
}

function filtros() {
    return {
        ano: $('#filtro_ano').val(),
        mes: $('#filtro_mes').val(),
        id_colegio: $('#filtro_colegio').val()
    };
}

function estadoBadge(estado) {
    if (estado === 'cargado') {
        return '<span class="badge rounded-pill bg-success-subtle text-success badge-estado">Cargado</span>';
    }
    return '<span class="badge rounded-pill bg-secondary-subtle text-secondary badge-estado">Sin foto</span>';
}

function fmtFecha(valor) {
    if (!valor) return '-';
    return String(valor);
}

function escapeHtml(valor) {
    return String(valor ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');
}

function renderAcciones(row) {
    const attrs = `data-ano="${row.ano}" data-mes="${row.mes}"`;
    return `
        <div class="table-actions justify-content-end">
            <button type="button" class="btn btn-admin-primary btn-action-admin js-detalle" ${attrs}><i class="bi bi-eye"></i> </button>
            <button type="button" class="btn btn-admin-success btn-action-admin js-foto" ${attrs} data-modo="crear"><i class="bi bi-camera"></i> </button>
            <div class="dropdown">
                <button type="button" class="btn btn-outline-secondary btn-icon" data-bs-toggle="dropdown" aria-expanded="false" title="Más acciones"><i class="bi bi-three-dots-vertical"></i></button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><button type="button" class="dropdown-item js-funcionarios" ${attrs}><i class="bi bi-people me-2"></i>Ver funcionarios cargados</button></li>
                    <li><button type="button" class="dropdown-item js-foto" ${attrs} data-modo="agregar_faltantes"><i class="bi bi-person-plus me-2"></i>Agregar faltantes</button></li>
                    <li><button type="button" class="dropdown-item js-foto" ${attrs} data-modo="reemplazar"><i class="bi bi-arrow-repeat me-2"></i>Reemplazar</button></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><button type="button" class="dropdown-item text-danger js-eliminar" ${attrs}><i class="bi bi-trash me-2"></i>Eliminar snapshot</button></li>
                </ul>
            </div>
        </div>
    `;
}

function actualizarCards(cards) {
    $('[data-card="meses"]').text(cards.meses_con_foto || 'Sin datos');
    $('[data-card="funcionarios"]').text(cards.total_funcionarios_historicos || 0);
    $('[data-card="ultima"]').text(cards.ultima_foto || 'Sin datos');
    $('[data-card="pendientes"]').text(cards.meses_pendientes || 'Sin pendientes');
}

function actualizarEstadoCron(estado) {
    estadoCronMensual = estado || null;
    if (!estadoCronMensual) return;

    const nombreMes = estadoCronMensual.mes_nombre || MESES[estadoCronMensual.mes] || 'Mes';
    const ano = Number(estadoCronMensual.ano || 0);
    const total = Number(estadoCronMensual.total || 0);
    const ejecutado = total > 0 || estadoCronMensual.ejecutado === true;
    const badge = $('[data-cron="badge"]');

    if (ejecutado) {
        badge
            .removeClass('is-pending')
            .addClass('is-ok')
            .html('<i class="bi bi-check-circle-fill"></i> Cron ejecutado');
        $('[data-cron="texto"]').text(`La foto de ${nombreMes} ${ano} ya fue generada.`);
        $('#btn_cron_sacar_foto').addClass('d-none');
    } else {
        badge
            .removeClass('is-ok')
            .addClass('is-pending')
            .html('<i class="bi bi-exclamation-circle-fill"></i> Cron pendiente');
        $('[data-cron="texto"]').text(`Aún no existe foto para ${nombreMes} ${ano}.`);
        $('#btn_cron_sacar_foto').removeClass('d-none');
    }

    $('[data-cron="cantidad"]').text(`Funcionarios cargados: ${total}`);
    $('[data-cron="ultima"]').text(`Última creación: ${fmtFecha(estadoCronMensual.ultima_fecha)}`);
}

function nombreColegio(idColegio) {
    const id = Number(idColegio || 0);
    const colegio = COLEGIOS.find(item => Number(item.id_colegio) === id);
    return colegio ? colegio.nom_colegio : (id > 0 ? `Colegio ${id}` : 'Colegio no seleccionado');
}

function aplicarCardsPorMes(cards, rows) {
    const mesSeleccionado = Number(filtros().mes || 0);
    if (!mesSeleccionado) {
        actualizarCards(cards || {});
        return;
    }

    const row = rows.find(item => Number(item.mes) === mesSeleccionado) || null;
    const nombreMes = row ? row.mes_nombre : (MESES[mesSeleccionado] || 'Mes');
    const funcionarios = row ? Number(row.funcionarios || 0) : 0;
    actualizarCards({
        meses_con_foto: funcionarios > 0 ? nombreMes : 'Sin datos',
        total_funcionarios_historicos: funcionarios,
        ultima_foto: row && row.ultima_actualizacion ? row.ultima_actualizacion : 'Sin datos',
        meses_pendientes: funcionarios > 0 ? 'Sin pendientes' : nombreMes
    });
}

function cargarResumen() {
    return postAdmin(Object.assign({ accion: 'resumen' }, filtros()))
        .done(function(resp) {
            if (!resp || !resp.ok) {
                Swal.fire('Error', resp && resp.mensaje ? resp.mensaje : 'No se pudo cargar el resumen.', 'error');
                return;
            }

            const mesSeleccionado = Number(filtros().mes || 0);
            const dataMeses = (resp.data.meses || []);
            const mesesFiltrados = mesSeleccionado > 0
                ? dataMeses.filter(row => Number(row.mes) === mesSeleccionado)
                : dataMeses;
            actualizarEstadoCron(resp.data.estado_cron || null);
            aplicarCardsPorMes(resp.data.cards || {}, dataMeses);

            const rows = mesesFiltrados.map(function(row) {
                return [
                    row.ano,
                    row.mes_nombre,
                    estadoBadge(row.estado),
                    Number(row.funcionarios || 0),
                    fmtFecha(row.primera_carga),
                    fmtFecha(row.ultima_actualizacion),
                    renderAcciones(row),
                    Number(row.mes || 0)
                ];
            });

            if (tablaAdmin) {
                tablaAdmin.clear().rows.add(rows).draw();
            } else {
                tablaAdmin = $('#tabla_admin_historico').DataTable({
                    data: rows,
                    pageLength: 12,
                    ordering: true,
                    responsive: typeof $.fn.dataTable.Responsive !== 'undefined',
                    scrollX: true,
                    dom: 'Bfrtip',
                    order: [[0, 'desc'], [7, 'asc']],
                    columnDefs: [
                        { targets: 6, orderable: false, searchable: false },
                        { targets: 3, className: 'text-center' },
                        { targets: 7, visible: false, searchable: false }
                    ],
                    buttons: [
                        { extend: 'csvHtml5', text: '<i class="bi bi-filetype-csv"></i> CSV', className: 'btn btn-sm btn-outline-primary' },
                        { extend: 'excelHtml5', text: '<i class="bi bi-file-earmark-excel"></i> Excel', className: 'btn btn-sm btn-outline-success' }
                    ],
                    language: { url: 'https://cdn.datatables.net/plug-ins/1.13.8/i18n/es-ES.json' }
                });
            }
            document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(el => bootstrap.Tooltip.getOrCreateInstance(el));
        })
        .fail(function(xhr) {
            Swal.fire('Error', xhr.responseJSON && xhr.responseJSON.mensaje ? xhr.responseJSON.mensaje : 'No se pudo cargar el resumen.', 'error');
        });
}

async function pedirDatosSnapshot(defaultMes, defaultModo, defaultAno) {
    const f = filtros();
    const mesOptions = Object.entries(MESES).map(([num, nombre]) => `<option value="${num}" ${Number(num) === Number(defaultMes || 0) ? 'selected' : ''}>${nombre}</option>`).join('');
    const colegiosOptions = COLEGIOS
            .map(col => `<option value="${Number(col.id_colegio)}" ${Number(col.id_colegio) === Number(f.id_colegio || 0) ? 'selected' : ''}>${escapeHtml(col.nom_colegio)}</option>`)
            .join('');
    const colegioControl = ES_SUPERADMIN
        ? `<select id="sw_colegio" class="form-select">${colegiosOptions}</select>`
        : `<input id="sw_colegio" type="hidden" value="${Number(f.id_colegio || 0)}"><span class="colegio-badge-admin">${escapeHtml(NOMBRE_COLEGIO_SESION)}</span>`;
    const result = await Swal.fire({
        title: 'Sacar foto mensual',
        html: `
            <div class="text-start">
                <div class="row g-3">
                    <div class="col-12 col-md-4">
                        <label class="form-label fw-semibold">Año</label>
                        <input id="sw_ano" class="form-control" type="number" min="2020" max="2100" value="${Number(defaultAno || f.ano)}">
                    </div>
                    <div class="col-12 col-md-4">
                        <label class="form-label fw-semibold">Mes</label>
                        <select id="sw_mes" class="form-select">${mesOptions}</select>
                    </div>
                    <div class="col-12 col-md-4">
                        <label class="form-label fw-semibold">Modo</label>
                        <select id="sw_modo" class="form-select">
                            <option value="crear" ${defaultModo === 'crear' ? 'selected' : ''}>Crear si no existe</option>
                            <option value="agregar_faltantes" ${defaultModo === 'agregar_faltantes' ? 'selected' : ''}>Agregar faltantes</option>
                            <option value="reemplazar" ${defaultModo === 'reemplazar' ? 'selected' : ''}>Reemplazar foto completa</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold">Colegio</label>
                        ${colegioControl}
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold">Observación</label>
                        <textarea id="sw_obs" class="form-control" rows="3" placeholder="Observación opcional"></textarea>
                    </div>
                </div>
            </div>
        `,
        showCancelButton: true,
        confirmButtonText: 'Continuar',
        cancelButtonText: 'Cancelar',
        customClass: {
            popup: 'modal-nice',
            confirmButton: 'btn btn-admin-primary',
            cancelButton: 'btn btn-outline-secondary'
        },
        buttonsStyling: false,
        preConfirm: function() {
            const data = {
                ano: $('#sw_ano').val(),
                mes: $('#sw_mes').val(),
                id_colegio: $('#sw_colegio').val(),
                modo: $('#sw_modo').val(),
                observacion: $('#sw_obs').val()
            };
            if (!data.ano || !data.mes || !data.id_colegio || Number(data.id_colegio) <= 0) {
                Swal.showValidationMessage('Debes seleccionar año, mes y colegio.');
                return false;
            }
            return data;
        }
    });
    return result.isConfirmed ? result.value : null;
}

async function crearSnapshot(defaultMes, defaultModo, defaultAno) {
    const data = await pedirDatosSnapshot(defaultMes, defaultModo || 'crear', defaultAno);
    if (!data) return;

    let existentes = 0;
    try {
        const conteo = await postAdmin({ accion: 'contar_snapshot', ano: data.ano, mes: data.mes, id_colegio: data.id_colegio });
        existentes = conteo && conteo.ok && conteo.data ? Number(conteo.data.total || 0) : 0;
    } catch (xhr) {
        Swal.fire('Error', xhr.responseJSON && xhr.responseJSON.mensaje ? xhr.responseJSON.mensaje : 'No se pudo validar si el mes tiene datos.', 'error');
        return;
    }

    if (existentes > 0) {
        const decision = await Swal.fire({
            title: 'Mes con datos históricos',
            text: `Ya existen ${existentes} funcionarios cargados para ${MESES[data.mes]} ${data.ano} en este colegio.`,
            icon: 'warning',
            showDenyButton: true,
            showCancelButton: true,
            confirmButtonText: 'Agregar faltantes',
            denyButtonText: 'Reemplazar foto completa',
            cancelButtonText: 'Cancelar',
            customClass: {
                confirmButton: 'btn btn-admin-primary',
                denyButton: 'btn btn-admin-danger',
                cancelButton: 'btn btn-outline-secondary'
            },
            buttonsStyling: false
        });
        if (decision.isConfirmed) data.modo = 'agregar_faltantes';
        else if (decision.isDenied) data.modo = 'reemplazar';
        else return;
    }
    if (existentes === 0) {
        data.modo = 'crear';
    }
    if (data.modo === 'reemplazar') {
        const confirma = await Swal.fire({
            title: 'Confirmar reemplazo',
            text: `Se eliminará la foto completa de ${MESES[data.mes]} ${data.ano} y se generará nuevamente.`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Reemplazar foto completa',
            cancelButtonText: 'Cancelar',
            customClass: {
                confirmButton: 'btn btn-admin-danger',
                cancelButton: 'btn btn-outline-secondary'
            },
            buttonsStyling: false
        });
        if (!confirma.isConfirmed) return;
    }

    Swal.fire({ title: 'Generando foto mensual...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });
    postAdmin(Object.assign({ accion: 'crear_snapshot' }, data))
        .done(function(resp) {
            if (!resp || !resp.ok) {
                Swal.fire('Error', resp && resp.mensaje ? resp.mensaje : 'No se pudo generar la foto mensual.', 'error');
                return;
            }
            const sinFuncionarios = resp.data && Number(resp.data.esperados || 0) <= 0;
            Swal.fire({
                title: sinFuncionarios ? 'Sin funcionarios vigentes' : 'Listo',
                text: resp.mensaje,
                icon: sinFuncionarios ? 'info' : 'success',
                customClass: { confirmButton: 'btn btn-admin-primary' },
                buttonsStyling: false
            });
            cargarResumen();
        })
        .fail(function(xhr) {
            Swal.fire('Error', xhr.responseJSON && xhr.responseJSON.mensaje ? xhr.responseJSON.mensaje : 'No se pudo generar la foto mensual.', 'error');
        });
}

function verFuncionariosSnapshot(ano, mes) {
    postAdmin(Object.assign({ accion: 'funcionarios_snapshot', ano: ano, mes: mes }, { id_colegio: filtros().id_colegio }))
        .done(function(resp) {
            if (!resp || !resp.ok) {
                Swal.fire('Error', resp && resp.mensaje ? resp.mensaje : 'No se pudo cargar funcionarios.', 'error');
                return;
            }

            const data = resp.data || {};
            const rows = data.funcionarios || [];
            const total = Number(data.total || rows.length || 0);
            const colegioTexto = data.colegio || nombreColegio(filtros().id_colegio);
            Swal.fire({
                title: `Funcionarios cargados`,
                width: 'min(1080px, 96vw)',
                html: `
                    <div class="text-start">
                        <div class="alert alert-primary py-2">
                            ${escapeHtml(MESES[mes])} ${Number(ano)} tiene <strong>${total}</strong> funcionarios cargados en histórico.
                            <div class="small text-muted">Colegio: ${escapeHtml(colegioTexto)} · Centro de costo 2811</div>
                        </div>
                        <div class="table-responsive">
                            <table id="tabla_funcionarios_snapshot" class="table table-sm table-striped table-bordered w-100">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>RUN</th>
                                        <th>Funcionario</th>
                                        <th>Colegio</th>
                                        <th>Fecha creación</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    ${rows.map(row => `
                                        <tr>
                                            <td>${Number(row.id_funcionario || 0)}</td>
                                            <td>${escapeHtml(row.run || '')}</td>
                                            <td>${escapeHtml(row.funcionario || '')}</td>
                                            <td>${escapeHtml(row.colegio || nombreColegio(row.id_colegio))}</td>
                                            <td>${escapeHtml(row.created_at || '')}</td>
                                        </tr>
                                    `).join('')}
                                </tbody>
                            </table>
                        </div>
                    </div>
                `,
                confirmButtonText: 'Cerrar',
                customClass: { confirmButton: 'btn btn-primary' },
                buttonsStyling: false,
                didOpen: function() {
                    $('#tabla_funcionarios_snapshot').DataTable({
                        pageLength: 10,
                        responsive: typeof $.fn.dataTable.Responsive !== 'undefined',
                        language: { url: 'https://cdn.datatables.net/plug-ins/1.13.8/i18n/es-ES.json' }
                    });
                }
            });
        })
        .fail(function(xhr) {
            Swal.fire('Error', xhr.responseJSON && xhr.responseJSON.mensaje ? xhr.responseJSON.mensaje : 'No se pudo cargar funcionarios.', 'error');
        });
}

function verDetalle(ano, mes) {
    postAdmin(Object.assign({ accion: 'detalle', ano: ano, mes: mes }, { id_colegio: filtros().id_colegio }))
        .done(function(resp) {
            if (!resp || !resp.ok) {
                Swal.fire('Error', resp && resp.mensaje ? resp.mensaje : 'No se pudo cargar detalle.', 'error');
                return;
            }
            const rows = resp.data || [];
            const htmlRows = rows.map(row => `
                <tr>
                    <td>${escapeHtml(row.funcionario || '')}</td>
                    <td class="text-end">${Number(row.cd_horas_total || 0).toFixed(2)}</td>
                    <td class="text-end">${Number(row.total_distribuido || 0).toFixed(2)}</td>
                    <td class="text-end">${Number(row.diferencia || 0).toFixed(2)}</td>
                    <td>${escapeHtml(row.observacion || '')}</td>
                </tr>
            `).join('');
            Swal.fire({
                title: `Detalle ${MESES[mes]} ${ano}`,
                width: 'min(980px, 96vw)',
                html: `
                    <div class="table-responsive text-start">
                        <table class="table table-sm table-striped">
                            <thead><tr><th>Funcionario</th><th>HT</th><th>Distribuido</th><th>Diferencia</th><th>Observación</th></tr></thead>
                            <tbody>${htmlRows || '<tr><td colspan="5" class="text-center text-muted">Sin datos</td></tr>'}</tbody>
                        </table>
                    </div>
                `,
                confirmButtonText: 'Cerrar',
                customClass: { confirmButton: 'btn btn-primary' },
                buttonsStyling: false
            });
        });
}

function eliminarSnapshot(ano, mes) {
    Swal.fire({
        title: 'Eliminar foto mensual',
        html: `
            <div class="text-start">
                <p class="mb-2">Para eliminar la foto mensual debes ingresar la clave de seguridad.</p>
                <div class="alert alert-warning py-2 small mb-3">Se eliminarán los registros de <strong>${escapeHtml(MESES[mes])} ${Number(ano)}</strong>.</div>
                <label class="form-label fw-semibold">Clave de seguridad</label>
                <input id="sw_clave_eliminar" type="password" class="form-control" autocomplete="off">
            </div>
        `,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Eliminar',
        cancelButtonText: 'Cancelar',
        focusConfirm: false,
        customClass: {
            popup: 'modal-nice',
            confirmButton: 'btn btn-admin-danger',
            cancelButton: 'btn btn-outline-secondary'
        },
        buttonsStyling: false,
        preConfirm: function() {
            const clave = $('#sw_clave_eliminar').val();
            if (!clave) {
                Swal.showValidationMessage('Ingresa la clave de seguridad.');
                return false;
            }
            if (clave !== CLAVE_ELIMINAR_FOTO) {
                Swal.showValidationMessage('Clave incorrecta. No se eliminó la foto mensual.');
                return false;
            }
            return clave;
        }
    }).then(function(result) {
        if (!result.isConfirmed) return;
        postAdmin(Object.assign({ accion: 'eliminar_snapshot', ano: ano, mes: mes, clave: result.value }, { id_colegio: filtros().id_colegio }))
            .done(function(resp) {
                if (!resp || !resp.ok) {
                    Swal.fire('Error', resp && resp.mensaje ? resp.mensaje : 'No se pudo eliminar.', 'error');
                    return;
                }
                Swal.fire({
                    title: 'Foto mensual eliminada',
                    text: `${resp.mensaje} Registros: ${resp.data.eliminados || 0}.`,
                    icon: 'success',
                    customClass: { confirmButton: 'btn btn-admin-primary' },
                    buttonsStyling: false
                });
                cargarResumen();
            })
            .fail(function(xhr) {
                Swal.fire('Error', xhr.responseJSON && xhr.responseJSON.mensaje ? xhr.responseJSON.mensaje : 'No se pudo eliminar.', 'error');
            });
    });
}

$(function() {
    $('#form_admin_hist').on('submit', function(ev) {
        ev.preventDefault();
        cargarResumen();
    });

    $('#filtro_ano, #filtro_mes, #filtro_colegio').on('change', function() {
        cargarResumen();
    });

    $('#btn_sacar_foto').on('click', function() {
        crearSnapshot(new Date().getMonth() + 1, 'crear');
    });

    $('#btn_cron_sacar_foto').on('click', function() {
        if (!estadoCronMensual) return;
        crearSnapshot(estadoCronMensual.mes, 'crear', estadoCronMensual.ano);
    });

    $('#tabla_admin_historico').on('click', '.js-detalle', function() {
        verDetalle($(this).data('ano'), $(this).data('mes'));
    });

    $('#tabla_admin_historico').on('click', '.js-foto', function() {
        crearSnapshot($(this).data('mes'), $(this).data('modo'));
    });

    $('#tabla_admin_historico').on('click', '.js-funcionarios', function() {
        verFuncionariosSnapshot($(this).data('ano'), $(this).data('mes'));
    });

    $('#tabla_admin_historico').on('click', '.js-eliminar', function() {
        eliminarSnapshot($(this).data('ano'), $(this).data('mes'));
    });

    cargarResumen();
});
</script>
</body>
</html>
