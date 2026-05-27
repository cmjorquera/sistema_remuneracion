<?php
session_start();

if (!isset($_SESSION['id_usuario'])) {
    echo '<script>top.location.replace("../login.php");</script>';
    exit;
}

require_once __DIR__ . '/../class/mysql.php';

/* ── Helpers ── */
function hLogCalculo(mixed $v): string {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

function sqlLogCalculo(string $v): string {
    return str_replace(["\\","'","\0","\n","\r","\x1a"], ["\\\\","\\'","\\0","\\n","\\r","\\Z"], $v);
}

function existeTablaLogCalculo(object $db, string $tabla): bool {
    $res = $db->consulta("SHOW TABLES LIKE '" . sqlLogCalculo($tabla) . "'");
    return ($res && $db->num_rows($res) > 0);
}

function existeColumnaLogCalculo(object $db, string $tabla, string $col): bool {
    $res = $db->consulta("SHOW COLUMNS FROM " . sqlLogCalculo($tabla) . " LIKE '" . sqlLogCalculo($col) . "'");
    return ($res && $db->num_rows($res) > 0);
}

function valorGetLogCalculo(string $nombre, string $default = ''): string {
    return isset($_GET[$nombre]) ? trim((string)$_GET[$nombre]) : $default;
}

function columnaLog(array $cols, string $nombre): bool {
    return in_array($nombre, $cols, true);
}

function valorLogFila(array $fila, string $campo, string $default = '-'): string {
    return (isset($fila[$campo]) && $fila[$campo] !== '' && $fila[$campo] !== null)
        ? (string)$fila[$campo] : $default;
}

function obtenerNombreUsuarioLog(object $db, int $idUsuario): string {
    if ($idUsuario <= 0 || !existeTablaLogCalculo($db, 'usuario')) return '-';
    $campos = [];
    foreach (['nombre','apellido','ape_paterno','correo'] as $c) {
        if (existeColumnaLogCalculo($db, 'usuario', $c)) $campos[] = $c;
    }
    if (empty($campos)) return 'Usuario #' . $idUsuario;
    $res = $db->consulta("SELECT " . implode(', ', $campos) . " FROM usuario WHERE id_usuario = {$idUsuario} LIMIT 1");
    if (!$res || $db->num_rows($res) == 0) return 'Usuario #' . $idUsuario;
    $row   = $db->fetch_array($res);
    $partes = [];
    foreach (['nombre','apellido','ape_paterno'] as $c) {
        if (isset($row[$c]) && trim($row[$c]) !== '') $partes[] = trim($row[$c]);
    }
    if (!empty($partes)) return implode(' ', $partes);
    return (isset($row['correo']) && trim($row['correo']) !== '') ? trim($row['correo']) : 'Usuario #' . $idUsuario;
}

function obtenerNombreColegioLog(object $db, int $idColegio): string {
    if ($idColegio <= 0 || !existeTablaLogCalculo($db, 'colegio')) return '-';
    $campoNombre = existeColumnaLogCalculo($db, 'colegio', 'nom_colegio') ? 'nom_colegio'
                 : (existeColumnaLogCalculo($db, 'colegio', 'nombre') ? 'nombre' : null);
    if (!$campoNombre) return 'Colegio #' . $idColegio;
    $res = $db->consulta("SELECT {$campoNombre} AS nombre FROM colegio WHERE id_colegio = {$idColegio} LIMIT 1");
    if (!$res || $db->num_rows($res) == 0) return 'Colegio #' . $idColegio;
    $row = $db->fetch_array($res);
    return (isset($row['nombre']) && trim($row['nombre']) !== '') ? trim($row['nombre']) : 'Colegio #' . $idColegio;
}

function obtenerColegiosActivosLog(object $db): array {
    $colegios = [];
    if (!existeTablaLogCalculo($db, 'colegio')) return $colegios;
    $campoNombre = existeColumnaLogCalculo($db, 'colegio', 'nom_colegio') ? 'nom_colegio'
                 : (existeColumnaLogCalculo($db, 'colegio', 'nombre') ? 'nombre' : null);
    if (!$campoNombre || !existeColumnaLogCalculo($db, 'colegio', 'id_colegio')) return $colegios;
    $whereEstado = existeColumnaLogCalculo($db, 'colegio', 'estado') ? 'WHERE estado = 1' : '';
    $res = $db->consulta("SELECT id_colegio, {$campoNombre} AS nombre FROM colegio {$whereEstado} ORDER BY {$campoNombre}");
    while ($res && ($row = $db->fetch_array($res))) {
        $colegios[] = ['id_colegio' => $row['id_colegio'], 'nombre' => $row['nombre']];
    }
    return $colegios;
}

function badgeLmClass(string $accion): string {
    return match(strtoupper($accion)) {
        'INSERT' => 'lm-badge-insert',
        'UPDATE' => 'lm-badge-update',
        'DELETE' => 'lm-badge-delete',
        default  => 'lm-badge-other',
    };
}

/* ── Conexión ── */
$db = new MySQL('personal', '', '');
$db->consulta("SET NAMES 'utf8mb4'");

$tablaLog = 'log_parametros_calculo';

$mensajeError          = '';
$logs                  = [];
$columnasLog           = [];
$tablasDisponibles     = [];
$accionesDisponibles   = [];
$anosDisponibles       = [];
$colegios              = [];
$resumen               = ['total' => 0, 'insert' => 0, 'update' => 0, 'delete' => 0, 'colegios' => 0, 'usuarios' => 0];
$graficoAccionesLabels = [];
$graficoAccionesData   = [];
$graficoTiposLabels    = [];
$graficoTiposData      = [];
$graficoAnosLabels     = [];
$graficoAnosData       = [];

$filtroColegio = intval(valorGetLogCalculo('id_colegio', '0'));
$filtroAno     = intval(valorGetLogCalculo('ano', '0'));
$filtroTabla   = valorGetLogCalculo('tabla_afectada', '');
$filtroAccion  = valorGetLogCalculo('accion', '');

if (!existeTablaLogCalculo($db, $tablaLog)) {
    $mensajeError = "La tabla {$tablaLog} no existe. Debes crearla antes de revisar el historial.";
} else {

    $resCols = $db->consulta("SHOW COLUMNS FROM {$tablaLog}");
    while ($resCols && ($col = $db->fetch_array($resCols))) {
        if (isset($col['Field'])) $columnasLog[] = $col['Field'];
    }

    $where = [];
    if ($filtroColegio > 0 && columnaLog($columnasLog, 'id_colegio')) $where[] = "id_colegio = {$filtroColegio}";
    if ($filtroAno > 0 && columnaLog($columnasLog, 'ano'))            $where[] = "ano = {$filtroAno}";
    if ($filtroTabla !== '' && columnaLog($columnasLog, 'tabla_afectada'))
        $where[] = "tabla_afectada = '" . sqlLogCalculo($filtroTabla) . "'";
    if ($filtroAccion !== '' && columnaLog($columnasLog, 'accion'))
        $where[] = "accion = '" . sqlLogCalculo($filtroAccion) . "'";

    $whereSql = empty($where) ? '' : 'WHERE ' . implode(' AND ', $where);

    $colegios = obtenerColegiosActivosLog($db);

    if (columnaLog($columnasLog, 'ano')) {
        $res = $db->consulta("SELECT DISTINCT ano FROM {$tablaLog} WHERE ano IS NOT NULL AND ano <> 0 ORDER BY ano DESC");
        while ($res && ($row = $db->fetch_array($res))) $anosDisponibles[] = $row['ano'];
    }

    if (columnaLog($columnasLog, 'tabla_afectada')) {
        $res = $db->consulta("SELECT DISTINCT tabla_afectada FROM {$tablaLog} WHERE tabla_afectada IS NOT NULL AND tabla_afectada <> '' ORDER BY tabla_afectada");
        while ($res && ($row = $db->fetch_array($res))) $tablasDisponibles[] = $row['tabla_afectada'];
    }

    if (columnaLog($columnasLog, 'accion')) {
        $res = $db->consulta("SELECT DISTINCT accion FROM {$tablaLog} WHERE accion IS NOT NULL AND accion <> '' ORDER BY accion");
        while ($res && ($row = $db->fetch_array($res))) $accionesDisponibles[] = $row['accion'];
    }

    $res = $db->consulta("SELECT COUNT(*) AS total FROM {$tablaLog} {$whereSql}");
    if ($res && ($row = $db->fetch_array($res))) $resumen['total'] = intval($row['total']);

    if (columnaLog($columnasLog, 'accion')) {
        $res = $db->consulta("SELECT accion, COUNT(*) AS total FROM {$tablaLog} {$whereSql} GROUP BY accion");
        while ($res && ($row = $db->fetch_array($res))) {
            $a = strtoupper((string)$row['accion']); $t = intval($row['total']);
            if ($a === 'INSERT') $resumen['insert'] = $t;
            elseif ($a === 'UPDATE') $resumen['update'] = $t;
            elseif ($a === 'DELETE') $resumen['delete'] = $t;
            $graficoAccionesLabels[] = $a; $graficoAccionesData[] = $t;
        }
    }

    if (columnaLog($columnasLog, 'id_colegio')) {
        $res = $db->consulta("SELECT COUNT(DISTINCT id_colegio) AS total FROM {$tablaLog} {$whereSql}");
        if ($res && ($row = $db->fetch_array($res))) $resumen['colegios'] = intval($row['total']);
    }

    if (columnaLog($columnasLog, 'id_usuario')) {
        $res = $db->consulta("SELECT COUNT(DISTINCT id_usuario) AS total FROM {$tablaLog} {$whereSql}");
        if ($res && ($row = $db->fetch_array($res))) $resumen['usuarios'] = intval($row['total']);
    }

    if (columnaLog($columnasLog, 'tipo_calculo')) {
        $res = $db->consulta("
            SELECT CASE WHEN tipo_calculo IS NULL OR tipo_calculo = '' THEN 'Sin tipo' ELSE tipo_calculo END AS tipo_calculo, COUNT(*) AS total
            FROM {$tablaLog} {$whereSql}
            GROUP BY CASE WHEN tipo_calculo IS NULL OR tipo_calculo = '' THEN 'Sin tipo' ELSE tipo_calculo END
            ORDER BY total DESC LIMIT 10
        ");
        while ($res && ($row = $db->fetch_array($res))) {
            $graficoTiposLabels[] = $row['tipo_calculo']; $graficoTiposData[] = intval($row['total']);
        }
    }

    if (columnaLog($columnasLog, 'ano')) {
        $wa = array_filter([
            $filtroColegio > 0 && columnaLog($columnasLog, 'id_colegio') ? "id_colegio = {$filtroColegio}" : '',
            $filtroTabla !== '' && columnaLog($columnasLog, 'tabla_afectada')  ? "tabla_afectada = '" . sqlLogCalculo($filtroTabla) . "'" : '',
            $filtroAccion !== '' && columnaLog($columnasLog, 'accion') ? "accion = '" . sqlLogCalculo($filtroAccion) . "'" : '',
            "ano IS NOT NULL AND ano <> 0",
        ]);
        $res = $db->consulta("SELECT ano, COUNT(*) AS total FROM {$tablaLog} WHERE " . implode(' AND ', $wa) . " GROUP BY ano ORDER BY ano ASC");
        while ($res && ($row = $db->fetch_array($res))) {
            $graficoAnosLabels[] = $row['ano']; $graficoAnosData[] = intval($row['total']);
        }
    }

    $campoOrden = null;
    foreach (['fecha_registro','fecha','created_at','id_log','id'] as $c) {
        if (columnaLog($columnasLog, $c)) { $campoOrden = $c; break; }
    }
    if ($campoOrden === null) $campoOrden = $columnasLog[0] ?? 'id';

    $res = $db->consulta("SELECT * FROM {$tablaLog} {$whereSql} ORDER BY {$campoOrden} DESC LIMIT 1000");
    while ($res && ($row = $db->fetch_array($res))) {
        $row['_usuario_nombre'] = obtenerNombreUsuarioLog($db, isset($row['id_usuario']) ? intval($row['id_usuario']) : 0);
        $row['_colegio_nombre'] = obtenerNombreColegioLog($db, isset($row['id_colegio']) ? intval($row['id_colegio']) : 0);
        $logs[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Log mantenimiento cálculos</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css">
<link rel="stylesheet" href="../css/tabla_dt.css?v=<?= filemtime(__DIR__ . '/../css/tabla_dt.css') ?>">
<link rel="stylesheet" href="../css/parametros.css?v=<?= filemtime(__DIR__ . '/../css/parametros.css') ?>">
</head>
<body>
<div class="tl-wrap">

    <div class="tl-header">
        <div>
            <div class="tl-header__eyebrow"><i class="bi bi-journal-text"></i> Parámetros</div>
            <h1 class="tl-header__title">Log de mantenimiento de cálculos</h1>
            <p class="tl-header__sub">Historial y auditoría de cambios realizados en parámetros institucionales.</p>
        </div>
    </div>

    <?php if ($mensajeError !== ''): ?>
        <div class="alert alert-danger">
            <strong>No se pudo cargar el historial.</strong><br><?= hLogCalculo($mensajeError) ?>
        </div>
    <?php else: ?>

    <!-- Filtros -->
    <div class="tl-card mb-3">
        <div class="px-3 py-3">
            <form method="GET" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Colegio</label>
                    <select name="id_colegio" class="form-select">
                        <option value="0">Todos</option>
                        <?php foreach ($colegios as $c): ?>
                            <option value="<?= hLogCalculo($c['id_colegio']) ?>" <?= intval($c['id_colegio']) === $filtroColegio ? 'selected' : '' ?>>
                                <?= hLogCalculo($c['nombre']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold">Año</label>
                    <select name="ano" class="form-select">
                        <option value="0">Todos</option>
                        <?php foreach ($anosDisponibles as $a): ?>
                            <option value="<?= hLogCalculo($a) ?>" <?= intval($a) === $filtroAno ? 'selected' : '' ?>>
                                <?= hLogCalculo($a) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Tabla afectada</label>
                    <select name="tabla_afectada" class="form-select">
                        <option value="">Todas</option>
                        <?php foreach ($tablasDisponibles as $t): ?>
                            <option value="<?= hLogCalculo($t) ?>" <?= $t === $filtroTabla ? 'selected' : '' ?>>
                                <?= hLogCalculo($t) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold">Acción</label>
                    <select name="accion" class="form-select">
                        <option value="">Todas</option>
                        <?php foreach ($accionesDisponibles as $a): ?>
                            <option value="<?= hLogCalculo($a) ?>" <?= $a === $filtroAccion ? 'selected' : '' ?>>
                                <?= hLogCalculo($a) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-dark w-100">
                        <i class="bi bi-funnel-fill me-1"></i> Filtrar
                    </button>
                    <a href="log_mantenimiento_calculos.php" class="btn btn-outline-secondary">
                        <i class="bi bi-x-lg"></i>
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- KPIs -->
    <div class="par-kpi-grid mb-3">
        <div class="par-kpi-card">
            <div class="par-kpi-label">Total cambios</div>
            <div class="par-kpi-value"><?= hLogCalculo($resumen['total']) ?></div>
        </div>
        <div class="par-kpi-card">
            <div class="par-kpi-label">Insert</div>
            <div class="par-kpi-value"><?= hLogCalculo($resumen['insert']) ?></div>
        </div>
        <div class="par-kpi-card">
            <div class="par-kpi-label">Update</div>
            <div class="par-kpi-value"><?= hLogCalculo($resumen['update']) ?></div>
        </div>
        <div class="par-kpi-card">
            <div class="par-kpi-label">Colegios</div>
            <div class="par-kpi-value"><?= hLogCalculo($resumen['colegios']) ?></div>
        </div>
        <div class="par-kpi-card">
            <div class="par-kpi-label">Usuarios</div>
            <div class="par-kpi-value"><?= hLogCalculo($resumen['usuarios']) ?></div>
        </div>
    </div>

    <!-- Gráficos -->
    <div class="lm-charts-grid">
        <div class="lm-chart-card">
            <div class="lm-chart-title">Cambios por acción</div>
            <?php if (!empty($graficoAccionesData)): ?>
                <div class="lm-chart-wrap"><canvas id="graficoAcciones"></canvas></div>
            <?php else: ?>
                <div class="lm-empty-chart">No hay datos suficientes para graficar acciones.</div>
            <?php endif; ?>
        </div>
        <div class="lm-chart-card">
            <div class="lm-chart-title">Cambios por tipo de cálculo</div>
            <?php if (!empty($graficoTiposData)): ?>
                <div class="lm-chart-wrap"><canvas id="graficoTipos"></canvas></div>
            <?php else: ?>
                <div class="lm-empty-chart">No hay datos suficientes para graficar tipos de cálculo.</div>
            <?php endif; ?>
        </div>
        <div class="lm-chart-card">
            <div class="lm-chart-title">Cambios por año</div>
            <?php if (!empty($graficoAnosData)): ?>
                <div class="lm-chart-wrap"><canvas id="graficoAnos"></canvas></div>
            <?php else: ?>
                <div class="lm-empty-chart">No hay datos suficientes para graficar años.</div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Tabla detalle -->
    <div class="tl-card">
        <div class="px-3 pt-3 d-flex justify-content-between align-items-center">
            <span class="fw-semibold text-secondary" style="font-size:.82rem">Detalle de modificaciones</span>
            <small class="text-muted">Últimos 1000 registros según filtros aplicados</small>
        </div>
        <div class="px-3 pb-3">
            <div class="table-responsive mt-2">
                <table id="tablaLogCalculos" class="table table-sm table-hover align-middle w-100">
                    <thead style="background:#2d3748;color:#fff">
                        <tr>
                            <th>Fecha</th>
                            <th>Usuario</th>
                            <th>Colegio</th>
                            <th>Año</th>
                            <th>Tabla</th>
                            <th>Tipo cálculo</th>
                            <th>Registro</th>
                            <th>Valor anterior</th>
                            <th>Valor nuevo</th>
                            <th>Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($logs as $log):
                        $fecha   = valorLogFila($log, 'fecha_registro', valorLogFila($log, 'fecha', valorLogFila($log, 'created_at', '-')));
                        $usuario = valorLogFila($log, '_usuario_nombre', '-');
                        $colegio = valorLogFila($log, '_colegio_nombre', '-');
                        $anoLog  = valorLogFila($log, 'ano', '-');
                        $tabla   = valorLogFila($log, 'tabla_afectada', '-');
                        $tipo    = valorLogFila($log, 'tipo_calculo', valorLogFila($log, 'tipo', '-'));
                        $regist  = valorLogFila($log, 'registro_afectado', valorLogFila($log, 'id_registro_afectado', valorLogFila($log, 'id_registro', '-')));
                        $valAnts = valorLogFila($log, 'valor_anterior', '-');
                        $valNuev = valorLogFila($log, 'valor_nuevo', '-');
                        $accion  = strtoupper((string)valorLogFila($log, 'accion', '-'));
                        $bdgCls  = badgeLmClass($accion);
                    ?>
                        <tr>
                            <td><?= hLogCalculo($fecha) ?></td>
                            <td><?= hLogCalculo($usuario) ?></td>
                            <td><?= hLogCalculo($colegio) ?></td>
                            <td><?= hLogCalculo($anoLog) ?></td>
                            <td><?= hLogCalculo($tabla) ?></td>
                            <td><?= hLogCalculo($tipo) ?></td>
                            <td><?= hLogCalculo($regist) ?></td>
                            <td><span class="lm-val-old"><?= hLogCalculo($valAnts) ?></span></td>
                            <td><span class="lm-val-new"><?= hLogCalculo($valNuev) ?></span></td>
                            <td><span class="lm-badge <?= hLogCalculo($bdgCls) ?>"><?= hLogCalculo($accion) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <?php endif; ?>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
$(document).ready(function () {
    $('#tablaLogCalculos').DataTable({
        pageLength: 10,
        order: [[0, 'desc']],
        language: {
            sProcessing:"Procesando...", sLengthMenu:"Mostrar _MENU_ registros",
            sZeroRecords:"No se encontraron resultados", sEmptyTable:"Ningún dato disponible",
            sInfo:"Mostrando _START_ a _END_ de _TOTAL_ registros", sInfoEmpty:"Mostrando 0 a 0 de 0 registros",
            sInfoFiltered:"(filtrado de _MAX_ registros totales)", sSearch:"Buscar:",
            oPaginate:{ sFirst:"Primero", sLast:"Último", sNext:"Siguiente", sPrevious:"Anterior" }
        }
    });
});

const accionesLabels = <?= json_encode($graficoAccionesLabels, JSON_UNESCAPED_UNICODE) ?>;
const accionesData   = <?= json_encode($graficoAccionesData,   JSON_UNESCAPED_UNICODE) ?>;
const tiposLabels    = <?= json_encode($graficoTiposLabels,    JSON_UNESCAPED_UNICODE) ?>;
const tiposData      = <?= json_encode($graficoTiposData,      JSON_UNESCAPED_UNICODE) ?>;
const anosLabels     = <?= json_encode($graficoAnosLabels,     JSON_UNESCAPED_UNICODE) ?>;
const anosData       = <?= json_encode($graficoAnosData,       JSON_UNESCAPED_UNICODE) ?>;

const paleta = ['#2d3748','#4a5568','#64748b','#94a3b8','#475569','#1e293b','#334155'];

function crearGraficoDona(id, labels, data) {
    const canvas = document.getElementById(id);
    if (!canvas || !labels.length) return;
    new Chart(canvas, {
        type: 'doughnut',
        data: { labels, datasets: [{ data, backgroundColor: paleta }] },
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
    });
}

function crearGraficoBarras(id, labels, data) {
    const canvas = document.getElementById(id);
    if (!canvas || !labels.length) return;
    new Chart(canvas, {
        type: 'bar',
        data: { labels, datasets: [{ label: 'Cambios', data, backgroundColor: '#2d3748' }] },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
        }
    });
}

crearGraficoDona('graficoAcciones', accionesLabels, accionesData);
crearGraficoBarras('graficoTipos',  tiposLabels,    tiposData);
crearGraficoBarras('graficoAnos',   anosLabels,     anosData);
</script>
</body>
</html>
