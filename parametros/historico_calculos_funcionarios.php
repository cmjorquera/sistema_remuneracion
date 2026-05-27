<?php
session_start();

if (!isset($_SESSION['id_usuario']) || (int)$_SESSION['id_usuario'] <= 0) {
    echo '<script>top.location.replace("../login.php");</script>';
    exit;
}

require_once __DIR__ . '/../class/mysql.php';

$db = new MySQL('personal', '', '');
$db->consulta("SET NAMES 'utf8mb4'");

function hHistCalc(string $v): string { return htmlspecialchars($v, ENT_QUOTES, 'UTF-8'); }

function existeTabla($db, string $tabla): bool {
    $tabla = str_replace(['\\', "'"], ['\\\\', "\\'"], $tabla);
    $r = $db->consulta("SHOW TABLES LIKE '$tabla'");
    return ($r && $db->num_rows($r) > 0);
}

function columnasTabla($db, string $tabla): array {
    $tabla = preg_replace('/[^A-Za-z0-9_]/', '', $tabla);
    if ($tabla === '') return [];
    $cols = [];
    $r = $db->consulta("SHOW COLUMNS FROM $tabla");
    while ($r && ($row = $db->fetch_array($r))) { if (isset($row['Field'])) $cols[] = $row['Field']; }
    return $cols;
}

$ano       = isset($_GET['ano'])          ? (int)$_GET['ano']              : (int)date('Y');
$mes       = isset($_GET['mes'])          ? (int)$_GET['mes']              : 0;
$idColegio = isset($_GET['id_colegio'])   ? (int)$_GET['id_colegio']       : 0;
$tipo      = isset($_GET['tipo_calculo']) ? trim((string)$_GET['tipo_calculo']) : '';

$where = "WHERE hc.ano = $ano";
$mensajeError = '';
$tablaExiste  = existeTabla($db, 'historico_calculos_funcionarios');

if ($mes > 0)        $where .= " AND hc.mes = $mes";
if ($idColegio > 0)  $where .= " AND hc.id_colegio = $idColegio";
if ($tipo !== '')    $where .= " AND hc.tipo_calculo = '" . str_replace(["\\", "'"], ["\\\\", "\\'"], $tipo) . "'";

$datos = []; $tipos = []; $porTipo = []; $porMes = [];

$columnasRequeridas = ['id','ano','mes','tabla_origen','id_registro_origen','tipo_calculo','campo_valor','id_colegio','id_asignatura','valor_calculo','observacion','fecha_snapshot','origen_snapshot'];

if ($tablaExiste) {
    $faltantes = array_diff($columnasRequeridas, columnasTabla($db, 'historico_calculos_funcionarios'));
    if (!empty($faltantes)) {
        $mensajeError = 'Faltan columnas en historico_calculos_funcionarios: ' . implode(', ', $faltantes);
    }
}

if ($tablaExiste && $mensajeError === '') {
    $r = $db->consulta("SELECT hc.*, CONCAT('Colegio ', hc.id_colegio) AS nombre_colegio, CASE WHEN hc.id_asignatura IS NULL THEN '-' ELSE CONCAT('Asignatura ', hc.id_asignatura) END AS nombre_asignatura FROM historico_calculos_funcionarios hc $where ORDER BY hc.mes, hc.tipo_calculo, hc.id_colegio, hc.id_asignatura");
    while ($row = $db->fetch_array($r)) {
        $datos[] = $row;
        $tipos[$row['tipo_calculo']] = $row['tipo_calculo'];
        $porTipo[$row['tipo_calculo']] = ($porTipo[$row['tipo_calculo']] ?? 0) + 1;
        $porMes[$row['mes']]           = ($porMes[$row['mes']] ?? 0) + 1;
    }
} elseif (!$tablaExiste) {
    $mensajeError = 'No existe la tabla historico_calculos_funcionarios. Debes importar el SQL correspondiente.';
}

$meses = [];
if (existeTabla($db, 'meses')) {
    $r = $db->consulta("SELECT id_mes, nombre FROM meses ORDER BY orden, id_mes");
    while ($r && ($row = $db->fetch_array($r))) { $meses[(int)$row['id_mes']] = $row['nombre']; }
}
if (empty($meses)) { $meses = [1=>'Enero',2=>'Febrero',3=>'Marzo',4=>'Abril',5=>'Mayo',6=>'Junio',7=>'Julio',8=>'Agosto',9=>'Septiembre',10=>'Octubre',11=>'Noviembre',12=>'Diciembre']; }

$db->CerrarConexion();
$totalRegistros = count($datos);
$nombrePeriodo  = $mes > 0 ? ($meses[$mes] ?? $mes) : 'Todos';
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Histórico de cálculos</title>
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
            <div class="tl-header__eyebrow"><i class="bi bi-clock-history"></i> Parámetros</div>
            <h1 class="tl-header__title">Histórico de cálculos</h1>
            <p class="tl-header__sub">Foto mensual de los valores institucionales usados para calcular las horas.</p>
        </div>
    </div>

    <!-- Filtros -->
    <form method="GET" class="tl-card p-3 mb-3">
        <div class="row g-3 align-items-end">
            <div class="col-md-2">
                <label class="form-label fw-semibold" style="font-size:.78rem">Año</label>
                <input type="number" name="ano" class="form-control" value="<?= $ano ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label fw-semibold" style="font-size:.78rem">Mes</label>
                <select name="mes" class="form-select">
                    <option value="0">Todos</option>
                    <?php foreach ($meses as $num => $nom): ?>
                    <option value="<?= $num ?>" <?= $mes == $num ? 'selected' : '' ?>><?= hHistCalc($nom) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label fw-semibold" style="font-size:.78rem">Colegio</label>
                <input type="number" name="id_colegio" class="form-control" value="<?= $idColegio ?>" placeholder="ID colegio">
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold" style="font-size:.78rem">Tipo cálculo</label>
                <select name="tipo_calculo" class="form-select">
                    <option value="">Todos</option>
                    <?php foreach ($tipos as $t): ?>
                    <option value="<?= hHistCalc($t) ?>" <?= $tipo === $t ? 'selected' : '' ?>><?= hHistCalc(ucfirst(str_replace('_', ' ', $t))) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <button class="btn btn-dark w-100 fw-bold"><i class="bi bi-search me-1"></i> Filtrar</button>
            </div>
        </div>
    </form>

    <?php if ($mensajeError !== ''): ?>
    <div class="alert alert-warning"><strong>Atención:</strong> <?= hHistCalc($mensajeError) ?></div>
    <?php endif; ?>

    <!-- KPIs -->
    <div class="par-kpi-grid">
        <div class="par-kpi-card">
            <div class="par-kpi-label">Registros</div>
            <div class="par-kpi-value"><?= number_format($totalRegistros, 0, ',', '.') ?></div>
        </div>
        <div class="par-kpi-card">
            <div class="par-kpi-label">Tipos cálculo</div>
            <div class="par-kpi-value"><?= count($tipos) ?></div>
        </div>
        <div class="par-kpi-card">
            <div class="par-kpi-label">Período</div>
            <div class="par-kpi-value" style="font-size:1.2rem"><?= hHistCalc((string)$nombrePeriodo) ?> <?= $ano ?></div>
        </div>
    </div>

    <!-- Gráficos -->
    <?php if (!empty($porTipo) || !empty($porMes)): ?>
    <div class="row g-3 mb-3">
        <div class="col-md-6">
            <div class="tl-card p-3">
                <h6 class="fw-bold mb-3"><i class="bi bi-pie-chart me-1"></i> Registros por tipo</h6>
                <canvas id="graficoTipo" height="160"></canvas>
            </div>
        </div>
        <div class="col-md-6">
            <div class="tl-card p-3">
                <h6 class="fw-bold mb-3"><i class="bi bi-bar-chart-line me-1"></i> Registros por mes</h6>
                <canvas id="graficoMes" height="160"></canvas>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Tabla -->
    <div class="tl-card">
        <div class="table-responsive">
            <table id="tablaHistoricoCalculo" class="table table-hover mb-0" style="width:100%">
                <thead style="background:#2d3748;color:#fff">
                    <tr>
                        <th>Mes</th>
                        <th>Tipo cálculo</th>
                        <th>Colegio</th>
                        <th>Asignatura</th>
                        <th class="text-end">Valor usado</th>
                        <th>Tabla origen</th>
                        <th>Campo</th>
                        <th>Registro</th>
                        <th>Origen</th>
                        <th>Fecha snapshot</th>
                        <th class="text-center">Detalle</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($datos as $d): ?>
                    <tr>
                        <td><?= hHistCalc(isset($meses[(int)$d['mes']]) ? $meses[(int)$d['mes']] : (string)$d['mes']) ?></td>
                        <td><span class="par-badge par-badge--enviado"><?= hHistCalc(ucfirst(str_replace('_', ' ', $d['tipo_calculo']))) ?></span></td>
                        <td><?= hHistCalc($d['nombre_colegio']) ?><br><small class="text-muted">ID: <?= (int)$d['id_colegio'] ?></small></td>
                        <td><?= hHistCalc($d['nombre_asignatura']) ?><?php if (!empty($d['id_asignatura'])): ?><br><small class="text-muted">ID: <?= (int)$d['id_asignatura'] ?></small><?php endif; ?></td>
                        <td class="text-end fw-bold"><?= number_format((float)$d['valor_calculo'], 2, ',', '.') ?></td>
                        <td><code><?= hHistCalc($d['tabla_origen']) ?></code></td>
                        <td><code><?= hHistCalc($d['campo_valor']) ?></code></td>
                        <td class="text-center"><?= hHistCalc((string)$d['id_registro_origen']) ?></td>
                        <td><?= hHistCalc($d['origen_snapshot']) ?></td>
                        <td><?= hHistCalc($d['fecha_snapshot']) ?></td>
                        <td class="text-center">
                            <button type="button" class="par-action-btn" onclick='verDetalle(<?= json_encode($d, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>
                                <i class="bi bi-info-circle"></i>
                            </button>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Offcanvas detalle -->
<div class="offcanvas offcanvas-end" tabindex="-1" id="offcanvasDetalle" style="width:520px">
    <div class="offcanvas-header" style="background:#2d3748;color:#fff">
        <h5 class="offcanvas-title"><i class="bi bi-calculator me-2"></i>Detalle del valor histórico</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body" id="contenidoDetalle"></div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
$(function () {
    $('#tablaHistoricoCalculo').DataTable({
        pageLength: 10,
        order: [[0,'asc'],[1,'asc']],
        language: { decimal:',', thousands:'.', info:'Mostrando _START_ a _END_ de _TOTAL_', infoEmpty:'Sin resultados', lengthMenu:'Mostrar _MENU_', zeroRecords:'Sin datos', emptyTable:'Sin registros', paginate:{first:'«',last:'»',next:'›',previous:'‹'} }
    });
});

var porTipo = <?= json_encode($porTipo) ?>;
var porMes  = <?= json_encode($porMes) ?>;
var meses   = <?= json_encode($meses) ?>;

var colores = ['#2d3748','#4a5568','#718096','#a0aec0','#e2e8f0','#64748b','#475569','#334155'];

if (Object.keys(porTipo).length) {
    new Chart(document.getElementById('graficoTipo'), {
        type: 'doughnut',
        data: { labels: Object.keys(porTipo).map(function (t) { return t.replace(/_/g,' '); }), datasets: [{ data: Object.values(porTipo), backgroundColor: colores }] },
        options: { responsive: true, plugins: { legend: { position: 'bottom' } } }
    });
}

if (Object.keys(porMes).length) {
    new Chart(document.getElementById('graficoMes'), {
        type: 'bar',
        data: { labels: Object.keys(porMes).map(function (m) { return meses[m] || m; }), datasets: [{ label: 'Registros', data: Object.values(porMes), backgroundColor: '#2d3748' }] },
        options: { responsive: true, plugins: { legend: { position: 'bottom' } } }
    });
}

function esc(v) { return String(v == null ? '' : v).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#039;'); }
function fmt(v) { return parseFloat(v||0).toLocaleString('es-CL', {minimumFractionDigits:2, maximumFractionDigits:2}); }

function verDetalle(d) {
    var m = esc(meses[d.mes] || d.mes);
    var t = esc(String(d.tipo_calculo).replace(/_/g,' '));
    document.getElementById('contenidoDetalle').innerHTML =
        '<h6 class="fw-bold mb-1">' + t + '</h6><small class="text-muted">' + m + ' ' + esc(d.ano) + '</small>' +
        '<div class="mt-3 p-3 rounded" style="background:#f8fafc;border:1px solid #e2e8f0"><div style="font-size:.7rem;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:#64748b">Valor usado ese mes</div><div style="font-size:1.8rem;font-weight:900;color:#2d3748">' + fmt(d.valor_calculo) + '</div></div>' +
        '<table class="table table-sm mt-3"><tbody>' +
        '<tr><td>Tabla origen</td><td><code>' + esc(d.tabla_origen) + '</code></td></tr>' +
        '<tr><td>Campo</td><td><code>' + esc(d.campo_valor) + '</code></td></tr>' +
        '<tr><td>Colegio</td><td>' + esc(d.nombre_colegio) + '</td></tr>' +
        '<tr><td>Asignatura</td><td>' + esc(d.nombre_asignatura || '-') + '</td></tr>' +
        '<tr><td>Origen snapshot</td><td>' + esc(d.origen_snapshot) + '</td></tr>' +
        '<tr><td>Fecha snapshot</td><td>' + esc(d.fecha_snapshot) + '</td></tr>' +
        '</tbody></table>';
    bootstrap.Offcanvas.getOrCreateInstance(document.getElementById('offcanvasDetalle')).show();
}
</script>
</body>
</html>
