<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (empty($_SESSION['id_colegio'])) {
    header('Location: ../index.php');
    exit;
}

require_once __DIR__ . '/class/HistoricoHorasDocentes.php';

$historico        = new HistoricoHorasDocentes();
$filtros          = $historico->sanitizeFilters($_GET);
$anios            = $historico->getAniosDisponibles();
$mesesDisponibles = $historico->getMesesDisponibles($filtros);
$colegios         = $historico->getColegiosDisponibles();
$departamentos    = $historico->getDepartamentosDisponibles($filtros);
$funcionarios     = $historico->getFuncionariosDisponibles($filtros);
$ccostos          = $historico->getCentrosCostoDisponibles();
$esSuperadmin     = $historico->esSuperadmin();
$idColegioSesion  = $historico->getIdColegioSesion();
$mesesCatalogo    = $historico->obtenerMesesArray();

$nombreColegio = '';
foreach ($colegios as $c) {
    if ((int)$c['id_colegio'] === (int)$idColegioSesion) {
        $nombreColegio = (string)$c['nom_colegio'];
        break;
    }
}
if ($nombreColegio === '' && !$esSuperadmin) {
    $nombreColegio = 'Colegio ' . $idColegioSesion;
}
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Análisis Histórico — Horas Docentes</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../css/modulo_layout.css">
    <link rel="stylesheet" href="../css/historial.css">
</head>

<body class="modulo-presupuesto-body">

<!-- Pantalla de carga -->
<div id="historial-cargando">
    <div class="hst-loader-box">
        <div class="hst-spinner"></div>
        <div class="hst-loader-text">Cargando análisis histórico&hellip;</div>
    </div>
</div>

<!-- Error inline -->
<div id="historial-error"
     class="alert alert-danger position-fixed top-0 start-50 translate-middle-x mt-3 z-3 shadow"
     style="display:none;min-width:300px;max-width:500px;"></div>

<main id="historial-app" class="modulo-page-wrap py-3">
    <div class="modulo-shell">
        <div class="modulo-shell-inner">
            <div class="hst-shell">

                <!-- ================================================== -->
                <!-- HEADER                                              -->
                <!-- ================================================== -->
                <section class="hst-header mb-3">
                    <div class="hst-header-left">
                        <i class="bi bi-bar-chart-steps fs-2"></i>
                        <div>
                            <h4>Análisis Histórico de Horas Docentes</h4>
                            <small>Dashboard de distribución &mdash; Lectivas · No Lectivas · Téc. Pedagógicas · No Docentes</small>
                        </div>
                    </div>
                    <div class="hst-header-right">
                        <i class="bi bi-graph-up-arrow"></i>
                        <small>Año <?php echo (int)$filtros['ano']; ?> &nbsp;|&nbsp;
                            <?php echo htmlspecialchars($nombreColegio ?: 'Todos los colegios', ENT_QUOTES, 'UTF-8'); ?></small>
                    </div>
                </section>

                <!-- ================================================== -->
                <!-- FILTROS                                             -->
                <!-- ================================================== -->
                <section class="hst-filter-card">
                    <div class="hst-filter-title"><i class="bi bi-funnel-fill"></i> Filtros</div>
                    <form id="frmHistorial" class="row g-2 align-items-end">

                        <!-- Año -->
                        <div class="col-6 col-md-2 col-xl-1">
                            <label class="form-label fw-semibold small mb-1">Año</label>
                            <select class="form-select form-select-sm" name="ano">
                                <?php foreach ($anios as $anio): ?>
                                    <option value="<?php echo (int)$anio; ?>"
                                        <?php if ((int)$filtros['ano'] === (int)$anio) echo ' selected'; ?>>
                                        <?php echo (int)$anio; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Mes -->
                        <div class="col-6 col-md-2 col-xl-2">
                            <label class="form-label fw-semibold small mb-1">Mes</label>
                            <select class="form-select form-select-sm" name="mes">
                                <option value="0">Todos</option>
                                <?php foreach ($mesesCatalogo as $idMes => $nomMes):
                                    if (!in_array((int)$idMes, $mesesDisponibles, true)) continue; ?>
                                    <option value="<?php echo (int)$idMes; ?>"
                                        <?php if ((int)$filtros['mes'] === (int)$idMes) echo ' selected'; ?>>
                                        <?php echo htmlspecialchars($nomMes, ENT_QUOTES, 'UTF-8'); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Colegio (solo superadmin) -->
                        <?php if ($esSuperadmin): ?>
                        <div class="col-12 col-md-3 col-xl-2">
                            <label class="form-label fw-semibold small mb-1">Colegio</label>
                            <select class="form-select form-select-sm" name="id_colegio">
                                <option value="0">Todos</option>
                                <?php foreach ($colegios as $col): ?>
                                    <option value="<?php echo (int)$col['id_colegio']; ?>"
                                        <?php if ((int)$filtros['id_colegio'] === (int)$col['id_colegio']) echo ' selected'; ?>>
                                        <?php echo htmlspecialchars($col['nom_colegio'], ENT_QUOTES, 'UTF-8'); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php else: ?>
                            <input type="hidden" name="id_colegio" value="<?php echo (int)$idColegioSesion; ?>">
                        <?php endif; ?>

                        <!-- Funcionario -->
                        <div class="col-12 col-md-3 col-xl-3">
                            <label class="form-label fw-semibold small mb-1">Funcionario</label>
                            <select class="form-select form-select-sm" name="id_funcionario">
                                <option value="0">Todos</option>
                                <?php foreach ($funcionarios as $func): ?>
                                    <option value="<?php echo (int)$func['id_funcionario']; ?>"
                                        <?php if ((int)$filtros['id_funcionario'] === (int)$func['id_funcionario']) echo ' selected'; ?>>
                                        <?php echo htmlspecialchars($func['funcionario'], ENT_QUOTES, 'UTF-8'); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Departamento -->
                        <div class="col-6 col-md-2 col-xl-2">
                            <label class="form-label fw-semibold small mb-1">Departamento</label>
                            <select class="form-select form-select-sm" name="id_departamento">
                                <option value="0">Todos</option>
                                <?php foreach ($departamentos as $dep): ?>
                                    <option value="<?php echo (int)$dep['id_departamento']; ?>"
                                        <?php if ((int)$filtros['id_departamento'] === (int)$dep['id_departamento']) echo ' selected'; ?>>
                                        <?php echo htmlspecialchars($dep['departamento'], ENT_QUOTES, 'UTF-8'); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Centro de costo -->
                        <div class="col-6 col-md-2 col-xl-2">
                            <label class="form-label fw-semibold small mb-1">Centro de costo</label>
                            <select class="form-select form-select-sm" name="id_ccosto">
                                <?php foreach ($ccostos as $cc): ?>
                                    <option value="<?php echo (int)$cc['id_ccosto']; ?>"
                                        <?php if ((int)$filtros['id_ccosto'] === (int)$cc['id_ccosto']) echo ' selected'; ?>>
                                        <?php echo htmlspecialchars($cc['nom_ccosto'], ENT_QUOTES, 'UTF-8'); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                    </form>
                </section>

                <!-- ================================================== -->
                <!-- TABS                                                -->
                <!-- ================================================== -->
                <ul class="nav nav-pills hst-tabs mb-3 gap-1 flex-wrap" id="hstTabs" role="tablist">
                    <li class="nav-item"><button class="nav-link active" data-bs-toggle="pill" data-bs-target="#tab-estado"      type="button"><i class="bi bi-speedometer2 me-1"></i>Estado general</button></li>
                    <li class="nav-item"><button class="nav-link"        data-bs-toggle="pill" data-bs-target="#tab-evolucion"   type="button"><i class="bi bi-graph-up me-1"></i>Evolución mensual</button></li>
                    <li class="nav-item"><button class="nav-link"        data-bs-toggle="pill" data-bs-target="#tab-funcionario" type="button"><i class="bi bi-person-lines-fill me-1"></i>Por funcionario</button></li>
                    <li class="nav-item"><button class="nav-link"        data-bs-toggle="pill" data-bs-target="#tab-depto"       type="button"><i class="bi bi-diagram-3 me-1"></i>Por departamento</button></li>
                    <li class="nav-item"><button class="nav-link"        data-bs-toggle="pill" data-bs-target="#tab-cambios"     type="button"><i class="bi bi-arrow-left-right me-1"></i>Cambios detectados</button></li>
                </ul>

                <div class="tab-content">

                    <!-- ============================================== -->
                    <!-- TAB 1: ESTADO GENERAL                         -->
                    <!-- ============================================== -->
                    <div class="tab-pane fade show active" id="tab-estado" role="tabpanel">

                        <!-- Fila KPIs principales -->
                        <div class="row g-3 mb-3">
                            <div class="col-6 col-md-4 col-xl-2">
                                <div class="hst-kpi kpi-blue">
                                    <i class="bi bi-clock hst-kpi-icon"></i>
                                    <div class="hst-kpi-label">Horas profesor</div>
                                    <div class="hst-kpi-value" id="kpi-total-prof">—</div>
                                    <div class="hst-kpi-sub">SUM cd_horas_total</div>
                                </div>
                            </div>
                            <div class="col-6 col-md-4 col-xl-2">
                                <div class="hst-kpi kpi-green">
                                    <i class="bi bi-check2-circle hst-kpi-icon"></i>
                                    <div class="hst-kpi-label">Total distribuido</div>
                                    <div class="hst-kpi-value" id="kpi-total-dist">—</div>
                                    <div class="hst-kpi-sub">Suma 4 bloques</div>
                                </div>
                            </div>
                            <div class="col-6 col-md-4 col-xl-2">
                                <div class="hst-kpi kpi-slate">
                                    <i class="bi bi-dash-circle hst-kpi-icon"></i>
                                    <div class="hst-kpi-label">Diferencia neta</div>
                                    <div class="hst-kpi-value" id="kpi-diferencia">—</div>
                                    <div class="hst-kpi-sub">Profesor − distribuido</div>
                                </div>
                            </div>
                            <div class="col-6 col-md-4 col-xl-2">
                                <div class="hst-kpi kpi-orange">
                                    <i class="bi bi-exclamation-triangle hst-kpi-icon"></i>
                                    <div class="hst-kpi-label">Horas faltantes</div>
                                    <div class="hst-kpi-value" id="kpi-faltantes">—</div>
                                    <div class="hst-kpi-sub">Diferencia &gt; 0</div>
                                </div>
                            </div>
                            <div class="col-6 col-md-4 col-xl-2">
                                <div class="hst-kpi kpi-red">
                                    <i class="bi bi-exclamation-octagon hst-kpi-icon"></i>
                                    <div class="hst-kpi-label">Horas en exceso</div>
                                    <div class="hst-kpi-value" id="kpi-exceso">—</div>
                                    <div class="hst-kpi-sub">Diferencia &lt; 0</div>
                                </div>
                            </div>
                            <div class="col-6 col-md-4 col-xl-2">
                                <div class="hst-kpi kpi-teal">
                                    <i class="bi bi-percent hst-kpi-icon"></i>
                                    <div class="hst-kpi-label">% Distribución</div>
                                    <div class="hst-kpi-value" id="kpi-pct">—</div>
                                    <div class="hst-kpi-sub">Dist. / Prof. × 100</div>
                                </div>
                            </div>
                        </div>

                        <!-- Contadores de funcionarios -->
                        <div class="row g-3 mb-3">
                            <div class="col-6 col-md-3">
                                <div class="hst-panel text-center hst-estado-ok">
                                    <div class="fs-1 fw-bold text-success" id="kpi-func-ok">—</div>
                                    <div class="small text-muted mt-1"><i class="bi bi-check-circle-fill text-success me-1"></i>Distribución completa</div>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="hst-panel text-center hst-estado-falt">
                                    <div class="fs-1 fw-bold text-warning" id="kpi-func-falt">—</div>
                                    <div class="small text-muted mt-1"><i class="bi bi-exclamation-circle-fill text-warning me-1"></i>Horas faltantes</div>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="hst-panel text-center hst-estado-exc">
                                    <div class="fs-1 fw-bold text-danger" id="kpi-func-exceso">—</div>
                                    <div class="small text-muted mt-1"><i class="bi bi-x-circle-fill text-danger me-1"></i>Exceso de horas</div>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="hst-panel text-center">
                                    <div class="fs-1 fw-bold text-primary" id="kpi-func-total">—</div>
                                    <div class="small text-muted mt-1"><i class="bi bi-people me-1"></i>Total funcionarios</div>
                                </div>
                            </div>
                        </div>

                        <!-- Donut + tabla bloques -->
                        <div class="row g-3">
                            <div class="col-12 col-md-5">
                                <div class="hst-panel">
                                    <div class="hst-section-title"><i class="bi bi-pie-chart-fill"></i> Distribución por bloque</div>
                                    <div class="hst-chart-wrap" style="max-height:270px">
                                        <canvas id="chart-donut"></canvas>
                                    </div>
                                </div>
                            </div>
                            <div class="col-12 col-md-7">
                                <div class="hst-panel">
                                    <div class="hst-section-title"><i class="bi bi-list-ul"></i> Horas por bloque</div>
                                    <table class="hst-table">
                                        <thead>
                                            <tr><th>Bloque</th><th class="num">Total horas</th></tr>
                                        </thead>
                                        <tbody>
                                            <tr><td><span class="badge badge-hl">Lectivas</span></td>         <td class="num" id="kpi-lectivas">—</td></tr>
                                            <tr><td><span class="badge badge-hnl">No Lectivas</span></td>      <td class="num" id="kpi-no-lectivas">—</td></tr>
                                            <tr><td><span class="badge badge-htp">Téc. Pedagógicas</span></td> <td class="num" id="kpi-tecnico">—</td></tr>
                                            <tr><td><span class="badge badge-nod">No Docentes</span></td>      <td class="num" id="kpi-no-docentes">—</td></tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                    </div><!-- /tab-estado -->

                    <!-- ============================================== -->
                    <!-- TAB 2: EVOLUCIÓN MENSUAL                      -->
                    <!-- ============================================== -->
                    <div class="tab-pane fade" id="tab-evolucion" role="tabpanel">

                        <div class="hst-panel mb-3">
                            <div class="hst-section-title"><i class="bi bi-graph-up"></i> Horas profesor vs distribuido vs diferencia</div>
                            <div class="hst-chart-wrap" id="chart-evolucion-wrap">
                                <canvas id="chart-evolucion"></canvas>
                            </div>
                        </div>

                        <div class="hst-panel">
                            <div class="hst-section-title"><i class="bi bi-bar-chart-fill"></i> Distribución mensual por bloque (apilado)</div>
                            <div class="hst-chart-wrap">
                                <canvas id="chart-evolucion-bloques"></canvas>
                            </div>
                        </div>

                    </div><!-- /tab-evolucion -->

                    <!-- ============================================== -->
                    <!-- TAB 3: POR FUNCIONARIO                        -->
                    <!-- ============================================== -->
                    <div class="tab-pane fade" id="tab-funcionario" role="tabpanel">

                        <!-- Rankings -->
                        <div class="row g-3 mb-3">
                            <div class="col-12 col-md-4">
                                <div class="hst-panel hst-estado-ok">
                                    <div class="hst-section-title"><i class="bi bi-check-circle-fill text-success"></i> Top 5 — Distribución OK</div>
                                    <ul class="list-group list-group-flush" id="lista-ranking-ok"></ul>
                                </div>
                            </div>
                            <div class="col-12 col-md-4">
                                <div class="hst-panel hst-estado-falt">
                                    <div class="hst-section-title"><i class="bi bi-exclamation-circle-fill text-warning"></i> Top 5 — Más horas faltantes</div>
                                    <ul class="list-group list-group-flush" id="lista-ranking-faltantes"></ul>
                                </div>
                            </div>
                            <div class="col-12 col-md-4">
                                <div class="hst-panel hst-estado-exc">
                                    <div class="hst-section-title"><i class="bi bi-x-circle-fill text-danger"></i> Top 5 — Mayor exceso</div>
                                    <ul class="list-group list-group-flush" id="lista-ranking-exceso"></ul>
                                </div>
                            </div>
                        </div>

                        <!-- Tabla funcionarios -->
                        <div class="hst-panel">
                            <div class="hst-section-title"><i class="bi bi-table"></i> Tabla completa de funcionarios</div>
                            <div class="hst-table-wrap">
                                <table class="hst-table">
                                    <thead>
                                        <tr>
                                            <th>Funcionario</th>
                                            <th class="num">Hrs. profesor</th>
                                            <th class="num">Lectivas</th>
                                            <th class="num">No Lectivas</th>
                                            <th class="num">Téc. Ped.</th>
                                            <th class="num">No Docentes</th>
                                            <th class="num">Total dist.</th>
                                            <th class="num">Diferencia</th>
                                            <th>Estado</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tbody-funcionarios">
                                        <tr><td colspan="9" class="text-center text-muted">Cargando&hellip;</td></tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                    </div><!-- /tab-funcionario -->

                    <!-- ============================================== -->
                    <!-- TAB 4: POR DEPARTAMENTO                       -->
                    <!-- ============================================== -->
                    <div class="tab-pane fade" id="tab-depto" role="tabpanel">

                        <!-- KPIs departamento -->
                        <div class="row g-3 mb-3">
                            <div class="col-6 col-md-3">
                                <div class="hst-panel text-center">
                                    <div class="hst-section-title justify-content-center"><i class="bi bi-trophy-fill text-warning"></i> Mayor carga</div>
                                    <div class="fw-bold small" id="kpi-dept-mas">—</div>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="hst-panel text-center">
                                    <div class="hst-section-title justify-content-center"><i class="bi bi-arrow-down-circle text-secondary"></i> Menor carga</div>
                                    <div class="fw-bold small" id="kpi-dept-menos">—</div>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="hst-panel text-center">
                                    <div class="hst-section-title justify-content-center"><i class="bi bi-diagram-3"></i> Departamentos</div>
                                    <div class="fs-2 fw-bold text-primary" id="kpi-dept-total">—</div>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="hst-panel text-center">
                                    <div class="hst-section-title justify-content-center"><i class="bi bi-sigma"></i> Total horas</div>
                                    <div class="fs-2 fw-bold text-success" id="kpi-dept-horas">—</div>
                                </div>
                            </div>
                        </div>

                        <!-- Gráfico -->
                        <div class="hst-panel mb-3">
                            <div class="hst-section-title"><i class="bi bi-bar-chart-fill"></i> Horas lectivas por departamento</div>
                            <div class="hst-chart-wrap" style="max-height:360px">
                                <canvas id="chart-departamentos"></canvas>
                            </div>
                        </div>

                        <!-- Tabla -->
                        <div class="hst-panel">
                            <div class="hst-section-title"><i class="bi bi-table"></i> Detalle por departamento</div>
                            <div class="hst-table-wrap" id="tabla-departamentos-wrap">
                                <div class="text-center text-muted py-3">Cargando&hellip;</div>
                            </div>
                        </div>

                    </div><!-- /tab-depto -->

                    <!-- ============================================== -->
                    <!-- TAB 5: CAMBIOS DETECTADOS                     -->
                    <!-- ============================================== -->
                    <div class="tab-pane fade" id="tab-cambios" role="tabpanel">
                        <div class="hst-panel">
                            <div class="hst-section-title"><i class="bi bi-arrow-left-right"></i> Cambios detectados entre meses consecutivos</div>
                            <div class="hst-table-wrap">
                                <table class="hst-table">
                                    <thead>
                                        <tr>
                                            <th>Funcionario</th>
                                            <th>Mes anterior</th>
                                            <th>Mes actual</th>
                                            <th>Campo</th>
                                            <th class="num">Valor ant.</th>
                                            <th class="num">Valor act.</th>
                                            <th class="num">Variación</th>
                                            <th>Tipo</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tbody-cambios">
                                        <tr><td colspan="8" class="text-center text-muted">Cargando&hellip;</td></tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div><!-- /tab-cambios -->

                </div><!-- /tab-content -->

            </div><!-- /hst-shell -->
        </div>
    </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script src="../js/historial.js"></script>
</body>
</html>
