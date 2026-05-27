<?php
session_start();
//  IMPORTANTE:
//  Este archivo NO debería contener toda la lógica SQL directamente.
//  La lógica de consultas y cálculos se delega a la clase
//  Este archivo construye la vista principal del módulo histórico de presupuesto.
// | Su función es preparar los datos necesarios para cargar las pestañas:


require_once __DIR__ . '/class/HistoricoHorasDocentes.php';  

$historico              = new HistoricoHorasDocentes();
$filtros                = $historico->sanitizeFilters($_GET);
$anios                  = $historico->getAniosDisponibles();
$mesesDisponibles       = $historico->getMesesDisponibles($filtros);
$colegios               = $historico->getColegiosDisponibles();
$departamentos          = $historico->getDepartamentosDisponibles($filtros);
$funcionarios           = $historico->getFuncionariosDisponibles($filtros);
$ccostos                = $historico->getCentrosCostoDisponibles();
$esSuperadmin           = $historico->esSuperadmin();
$idColegioSesion        = $historico->getIdColegioSesion();
$nombreColegioSesion    = '';

foreach ($colegios as $colegio) {
    if ((int)$colegio['id_colegio'] === (int)$idColegioSesion) {
        $nombreColegioSesion = (string)$colegio['nom_colegio'];
        break;
    }
}

if ($nombreColegioSesion === '' && !$esSuperadmin) {
    $nombreColegioSesion = 'Colegio ' . $idColegioSesion;
}
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Histórico de Horas Docentes</title>
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.2/css/buttons.dataTables.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" type="text/css" href="../css/modulo_layout.css">
    <link rel="stylesheet" type="text/css" href="../css/presupuesto.css">
    <link rel="stylesheet" type="text/css" href="../css/historico.css">
    <link rel="stylesheet" type="text/css" href="../css/modales.css">
    <link rel="stylesheet" type="text/css" href="../css/buton.css">
    <link rel="stylesheet" type="text/css" href="../css/cargandoDatos.css">
</head>

<body class="modulo-presupuesto-body">

<div id="pantalla-cargando" class="pantalla-cargando">
    <div class="tabla-loader-box historico-loader-box">
        <?php include("include/logo_3d_seduc.php"); ?>
        <div class="tabla-loader"></div>
        <div class="tabla-loader-text">Cargando histórico...</div>
    </div>
</div>

<main id="historico_app" class="modulo-page-wrap py-3 historico-app-hidden">
    <div class="modulo-shell">
        <div class="modulo-shell-inner">
            <div class="historico-shell">

                <!-- HEADER -->
                <section class="header-historico">
                    <div class="header-historico-left">
                        <div class="header-texto">
                            <h4>Histórico de Horas Docentes</h4>
                            <small>Totales por bloque — Lectivas · No Lectivas · Técnico Pedagógicas · No Docentes</small>
                        </div>
                    </div>
                    <div class="header-historico-right">
                        <i class="bi bi-clock-history icono-header" aria-hidden="true"></i>
                        <small>Año base: <?php echo (int)$filtros['ano']; ?> | Lectura desde histórico mensual</small>
                    </div>
                </section>

                <!-- FILTROS -->
                <section class="hist-filter-card">
                    <div class="hist-filter-title"><i class="bi bi-funnel-fill"></i> Filtros</div>
                    <form id="frmHistorico" class="row g-3">
                        <input type="hidden" name="tab" id="historico_tab" value="resumen">

                        <div class="col-12 col-md-3 col-xl-2">
                            <label class="form-label fw-semibold">Año</label>
                            <select class="form-select" name="ano" id="filtro_ano">
                                <?php foreach ($anios as $anio) { ?>
                                    <option value="<?php echo (int)$anio; ?>"<?php echo ((int)$filtros['ano'] === (int)$anio) ? ' selected' : ''; ?>>
                                        <?php echo (int)$anio; ?>
                                    </option>
                                <?php } ?>
                            </select>
                        </div>

                        <div class="col-12 col-md-3 col-xl-2">
                            <label class="form-label fw-semibold">Mes</label>
                            <select class="form-select" name="mes" id="filtro_mes">
                                <option value="0">Todos</option>
                                <?php foreach ($mesesDisponibles as $numeroMes) { ?>
                                    <option value="<?php echo (int)$numeroMes; ?>"<?php echo ((int)$filtros['mes'] === (int)$numeroMes) ? ' selected' : ''; ?>>
                                        <?php echo htmlspecialchars($historico->getNombreMes((int)$numeroMes), ENT_QUOTES, 'UTF-8'); ?>
                                    </option>
                                <?php } ?>
                            </select>
                        </div>

                        <?php if ($esSuperadmin) { ?>
                        <div class="col-12 col-md-6 col-xl-3">
                            <label class="form-label fw-semibold">Colegio</label>
                            <select class="form-select" name="id_colegio" id="filtro_colegio">
                                <option value="0">Todos los colegios</option>
                                <?php foreach ($colegios as $colegio) { ?>
                                    <option value="<?php echo (int)$colegio['id_colegio']; ?>"<?php echo ((int)$filtros['id_colegio'] === (int)$colegio['id_colegio']) ? ' selected' : ''; ?>>
                                        <?php echo htmlspecialchars($colegio['nom_colegio'], ENT_QUOTES, 'UTF-8'); ?>
                                    </option>
                                <?php } ?>
                            </select>
                        </div>
                        <?php } else { ?>
                            <input type="hidden" name="id_colegio" value="<?php echo (int)$idColegioSesion; ?>">
                        <?php } ?>

                        <div class="col-12 col-md-6 col-xl-3">
                            <label class="form-label fw-semibold">Funcionario</label>
                            <select class="form-select" name="id_funcionario" id="filtro_funcionario">
                                <option value="0">Todos</option>
                                <?php foreach ($funcionarios as $funcionario) { ?>
                                    <option value="<?php echo (int)$funcionario['id_funcionario']; ?>"<?php echo ((int)$filtros['id_funcionario'] === (int)$funcionario['id_funcionario']) ? ' selected' : ''; ?>>
                                        <?php echo htmlspecialchars($funcionario['funcionario'], ENT_QUOTES, 'UTF-8'); ?>
                                    </option>
                                <?php } ?>
                            </select>
                        </div>

                        <div class="col-12 col-md-4 col-xl-2">
                            <label class="form-label fw-semibold">Departamento</label>
                            <select class="form-select" name="id_departamento" id="filtro_departamento">
                                <option value="0">Todos</option>
                                <?php foreach ($departamentos as $departamento) { ?>
                                    <option value="<?php echo (int)$departamento['id_departamento']; ?>"<?php echo ((int)$filtros['id_departamento'] === (int)$departamento['id_departamento']) ? ' selected' : ''; ?>>
                                        <?php echo htmlspecialchars($departamento['departamento'], ENT_QUOTES, 'UTF-8'); ?>
                                    </option>
                                <?php } ?>
                            </select>
                        </div>

                        <div class="col-12 col-md-4 col-xl-2">
                            <label class="form-label fw-semibold">Centro de costo</label>
                            <select class="form-select" name="id_ccosto" id="filtro_ccosto">
                                <?php foreach ($ccostos as $ccosto) {
                                    $idCcosto = (int)$ccosto['id_ccosto'];
                                    $nombreCcosto = trim((string)$ccosto['nom_ccosto']);
                                    $textoCcosto = $idCcosto > 0
                                        ? $idCcosto . ' - ' . ($nombreCcosto !== '' ? $nombreCcosto : 'Centro de costo')
                                        : 'Todos';
                                ?>
                                    <option value="<?php echo $idCcosto; ?>"<?php echo ((int)$filtros['id_ccosto'] === $idCcosto) ? ' selected' : ''; ?>>
                                        <?php echo htmlspecialchars($textoCcosto, ENT_QUOTES, 'UTF-8'); ?>
                                    </option>
                                <?php } ?>
                            </select>
                        </div>

                        <div class="col-12 col-md-4 col-xl-2 d-flex align-items-end">
                            <button type="button" id="btn_limpiar_filtros" class="btn btn-outline-secondary w-100">
                                <i class="bi bi-eraser"></i> Limpiar filtros
                            </button>
                        </div>
                    </form>
                </section>

                <!-- ACCIONES -->
                <section class="hist-panel hist-action-bar">
                    <div class="d-flex flex-column flex-lg-row gap-2 justify-content-between align-items-lg-center">
                        <div class="hist-section-title mb-0"><i class="bi bi-stars"></i> Acciones del reporte</div>
                        <div class="d-flex flex-column flex-md-row gap-2">
                            <button type="button" class="btn btn-outline-danger"  id="btn_descargar_pdf"><i class="bi bi-file-earmark-pdf-fill"></i> Descargar PDF</button>
                            <button type="button" class="btn btn-outline-success" id="btn_descargar_excel"><i class="bi bi-file-earmark-excel-fill"></i> Descargar Excel</button>
                            <button type="button" class="btn btn-primary"         id="btn_enviar_correo"><i class="bi bi-envelope-paper-fill"></i> Enviar correo con PDF</button>
                        </div>
                    </div>
                </section>

                <!-- RESUMEN TEXTO -->
                <div id="historico_resumen_texto" class="hist-inline-note">Cargando resumen histórico...</div>

                <!-- PESTAÑAS -->
                <section class="hist-panel">
                    <ul class="nav nav-pills mb-4 gap-2 flex-wrap" id="historicoTabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link hist-tab active" data-bs-toggle="pill" data-bs-target="#tab_estado_actual" type="button" data-tab="estado_actual">
                                <i class="bi bi-check2-circle me-1"></i>Estado actual
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link hist-tab" data-bs-toggle="pill" data-bs-target="#tab_resumen_general" type="button" data-tab="resumen">
                                <i class="bi bi-bar-chart-fill me-1"></i>Resumen general
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link hist-tab" data-bs-toggle="pill" data-bs-target="#tab_por_funcionario" type="button" data-tab="detalle">
                                <i class="bi bi-person-lines-fill me-1"></i>Por funcionario
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link hist-tab" data-bs-toggle="pill" data-bs-target="#tab_cambios" type="button" data-tab="cambios">
                                <i class="bi bi-activity me-1"></i>Cambios detectados
                            </button>
                        </li>
                    </ul>

                    <div class="tab-content">

                        <!-- TAB 0: ESTADO ACTUAL -->
                        <div class="tab-pane fade show active" id="tab_estado_actual">
                            <div id="panel_estado_actual">
                                <div class="hist-empty">Cargando datos actuales...</div>
                            </div>
                        </div>

                        <!-- TAB 1: RESUMEN GENERAL (HISTÓRICO) -->
                        <div class="tab-pane fade" id="tab_resumen_general">
                            <!-- KPI fila 1: HT + 4 bloques -->
                            <div class="row g-3 mb-3" id="kpi_fila1">
                                <div class="col-12"><div class="hist-empty">Cargando KPI...</div></div>
                            </div>
                            <!-- KPI fila 2: distribuido + diferencia + variación -->
                            <div class="row g-3 mb-4" id="kpi_fila2"></div>

                            <!-- Gráfico -->
                            <div class="hist-chart-box mb-4">
                                <div class="hist-chart-head">
                                    <h6 class="fw-semibold text-secondary">
                                        <i class="bi bi-graph-up me-1 text-primary"></i>
                                        Evolución mensual — Clasificación · Distribuido · Diferencia
                                    </h6>
                                    <button type="button" class="btn btn-sm btn-outline-primary"
                                            onclick="descargarGrafico('chart_principal', 'evolucion_mensual.png')">
                                        <i class="bi bi-download"></i> PNG
                                    </button>
                                </div>
                                <canvas id="chart_principal"></canvas>
                            </div>

                            <!-- Tabla por mes -->
                            <div class="hist-section-title"><i class="bi bi-table"></i> Totales por mes</div>
                            <div id="tabla_resumen_mensual">
                                <div class="hist-empty">Cargando tabla...</div>
                            </div>
                        </div>

                        <!-- TAB 2: POR FUNCIONARIO -->
                        <div class="tab-pane fade" id="tab_por_funcionario">
                            <div class="hist-tab-info">
                                <i class="bi bi-info-circle me-1"></i>
                                Selecciona un <strong>Funcionario</strong> en los filtros superiores para ver su evolución mensual.
                                Muestra: <strong>HT Clasificación · Total Distribuido · Diferencia · Variación</strong>
                            </div>
                            <div id="tabla_funcionario">
                                <div class="hist-empty"><i class="bi bi-person-vcard"></i><p>Selecciona un funcionario en los filtros.</p></div>
                            </div>
                        </div>

                        <!-- TAB 3: CAMBIOS DETECTADOS -->
                        <div class="tab-pane fade" id="tab_cambios">
                            <div class="hist-tab-info">
                                <i class="bi bi-info-circle me-1"></i>
                                Variaciones detectadas entre meses consecutivos para cada funcionario.
                            </div>
                            <div id="tabla_cambios">
                                <div class="hist-empty">Cargando tabla...</div>
                            </div>
                        </div>

                    </div>
                </section>

            </div>
        </div>
    </div>
</main>

<!-- MODAL CORREO -->
<div class="modal fade" id="modalHistoricoCorreo" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">Enviar reporte histórico</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <form id="frmHistoricoCorreo">
                    <div class="mb-3">
                        <label class="form-label">Correo destino</label>
                        <input type="email" class="form-control" name="correo_destino" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Asunto</label>
                        <input type="text" class="form-control" name="asunto" value="Reporte histórico de horas docentes">
                    </div>
                    <div class="mb-0">
                        <label class="form-label">Mensaje</label>
                        <textarea class="form-control" name="mensaje" rows="4" placeholder="Mensaje opcional para acompañar el reporte."></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-primary" id="btn_confirmar_envio_correo">Enviar</button>
            </div>
        </div>
    </div>
</div>

<!-- SCRIPTS -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/jszip@3.10.1/dist/jszip.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js"></script>
<script src="../js/historico.js"></script>
</body>
</html>
