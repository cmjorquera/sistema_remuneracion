<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (!isset($_SESSION['id_usuario'])) {
    header('Location: ../index.php');
    exit;
}

require_once __DIR__ . '/../class/mysql.php';

function h($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function numeroDecimal($valor)
{
    if ($valor === null || $valor === '') {
        return 0.0;
    }
    if (is_numeric($valor)) {
        return (float)$valor;
    }
    $valor = str_replace('.', '', (string)$valor);
    $valor = str_replace(',', '.', $valor);
    return is_numeric($valor) ? (float)$valor : 0.0;
}

function obtenerDepartamentos()
{
    $db = new MySQL('personal', '', '');
    $db->consulta("SET NAMES 'utf8mb4'");

    $sql = "
        SELECT id, nombre, COALESCE(nombre_corto, '') AS nombre_corto
        FROM departamentos
        WHERE id NOT IN (17,18,19,20,21,22,23)
        ORDER BY nombre ASC
    ";

    $consulta      = $db->consulta($sql);
    $departamentos = [];

    while ($consulta && ($row = $db->fetch_array($consulta))) {
        $departamentos[] = [
            'id_departamento' => (int)$row['id'],
            'departamento'    => (string)$row['nombre'],
            'nombre_corto'    => (string)$row['nombre_corto'],
        ];
    }

    return $departamentos;
}

function obtenerColegios()
{
    $dbComun = new MySQL('comun', '', '');
    $dbComun->consulta("SET NAMES 'utf8mb4'");

    $consulta = $dbComun->consulta("SELECT id_colegio, nom_colegio FROM colegio ORDER BY nom_colegio ASC");
    $colegios = [];

    while ($consulta && ($row = $dbComun->fetch_array($consulta))) {
        $colegios[] = [
            'id_colegio'  => (int)$row['id_colegio'],
            'nom_colegio' => (string)$row['nom_colegio'],
        ];
    }

    return $colegios;
}

function obtenerNombreColegioPorId($idColegio)
{
    $idColegio = (int)$idColegio;
    if ($idColegio <= 0) {
        return '';
    }

    $dbComun  = new MySQL('comun', '', '');
    $dbComun->consulta("SET NAMES 'utf8mb4'");

    $consulta = $dbComun->consulta("SELECT nom_colegio FROM colegio WHERE id_colegio = {$idColegio} LIMIT 1");
    if ($consulta && ($row = $dbComun->fetch_array($consulta))) {
        return (string)$row['nom_colegio'];
    }

    return '';
}

function obtenerResumenMensualPorDepartamento($idColegio, $ano, $mes)
{
    $idColegio = (int)$idColegio;
    $ano       = (int)$ano;
    $mes       = (int)$mes;

    $db = new MySQL('personal', '', '');
    $db->consulta("SET NAMES 'utf8mb4'");

    $sql = "
        SELECT
            d.id AS id_departamento,
            d.nombre AS departamento,
            COALESCE(d.nombre_corto, '') AS nombre_corto,
            ROUND(COALESCE(rmd.horas_lectivas, 0), 2) AS horas_mes,
            COALESCE(rmd.total_funcionarios, 0) AS total_funcionarios
        FROM departamentos d
        LEFT JOIN resumen_mensual_departamento rmd
            ON rmd.id_departamento = d.id
           AND rmd.id_colegio = {$idColegio}
           AND rmd.ano = {$ano}
           AND rmd.mes = {$mes}
        ORDER BY d.nombre ASC
    ";

    $consulta  = $db->consulta($sql);
    $resultado = [];

    while ($consulta && ($row = $db->fetch_array($consulta))) {
        $resultado[] = [
            'id_departamento'   => (int)$row['id_departamento'],
            'departamento'      => (string)$row['departamento'],
            'nombre_corto'      => (string)$row['nombre_corto'],
            'horas_mes'         => numeroDecimal($row['horas_mes']),
            'total_funcionarios'=> (int)$row['total_funcionarios'],
        ];
    }

    return $resultado;
}

function obtenerHorasLectivasPorDepartamento($idColegio, $ano, $mes)
{
    return obtenerResumenMensualPorDepartamento($idColegio, $ano, $mes);
}

$meses = [
    1 => 'Enero',   2 => 'Febrero', 3 => 'Marzo',
    4 => 'Abril',   5 => 'Mayo',    6 => 'Junio',
    7 => 'Julio',   8 => 'Agosto',  9 => 'Septiembre',
    10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre',
];

$anoActual  = (int)date('Y');
$anos       = array_values(array_unique([$anoActual - 2, $anoActual - 1, $anoActual, $anoActual + 1]));
sort($anos);

$colegios         = obtenerColegios();
$departamentosBase= obtenerDepartamentos();

$idColegioSesion       = isset($_SESSION['id_colegio']) ? (int)$_SESSION['id_colegio'] : 0;
$mesBase               = (int)date('n');
$mesComparacionDefault = $mesBase === 12 ? 1 : $mesBase + 1;

$anoSeleccionado     = isset($_GET['ano'])             ? (int)$_GET['ano']             : $anoActual;
$mesActual           = isset($_GET['mes_actual'])      ? (int)$_GET['mes_actual']      : $mesBase;
$mesComparacion      = isset($_GET['mes_comparacion']) ? (int)$_GET['mes_comparacion'] : $mesComparacionDefault;
$idColegioSeleccionado = isset($_GET['id_colegio'])    ? (int)$_GET['id_colegio']      : $idColegioSesion;

if (!isset($meses[$mesActual]))     $mesActual    = $mesBase;
if (!isset($meses[$mesComparacion])) $mesComparacion = $mesComparacionDefault;
if ($idColegioSeleccionado <= 0 && !empty($colegios)) {
    $idColegioSeleccionado = (int)$colegios[0]['id_colegio'];
}

$colegioSeleccionadoNombre = obtenerNombreColegioPorId($idColegioSeleccionado);
if ($colegioSeleccionadoNombre === '') $colegioSeleccionadoNombre = 'Colegio no definido';

$horasMesActual     = $idColegioSeleccionado > 0 ? obtenerHorasLectivasPorDepartamento($idColegioSeleccionado, $anoSeleccionado, $mesActual)     : [];
$horasMesComparacion= $idColegioSeleccionado > 0 ? obtenerHorasLectivasPorDepartamento($idColegioSeleccionado, $anoSeleccionado, $mesComparacion) : [];

$mapaActual = [];
foreach ($horasMesActual as $fila) {
    $mapaActual[(int)$fila['id_departamento']] = $fila;
}
$mapaComparacion = [];
foreach ($horasMesComparacion as $fila) {
    $mapaComparacion[(int)$fila['id_departamento']] = $fila;
}

$departamentos            = [];
$totalActual              = 0;
$totalSiguiente           = 0;
$departamentosConVariacion= 0;
$mayorAlza   = null;
$mayorBaja   = null;
$mayorCarga  = null;
$masEstable  = null;

foreach ($departamentosBase as $deptoBase) {
    $idDepartamento = (int)$deptoBase['id_departamento'];
    $actual   = isset($mapaActual[$idDepartamento])      ? numeroDecimal($mapaActual[$idDepartamento]['horas_mes'])      : 0.0;
    $siguiente= isset($mapaComparacion[$idDepartamento]) ? numeroDecimal($mapaComparacion[$idDepartamento]['horas_mes']) : 0.0;

    $diferencia = $siguiente - $actual;
    $variacion  = $actual > 0 ? round(($diferencia / $actual) * 100, 1) : ($siguiente > 0 ? 100.0 : 0.0);

    $fila = [
        'id_departamento' => $idDepartamento,
        'nombre'          => (string)$deptoBase['departamento'],
        'nombre_corto'    => (string)$deptoBase['nombre_corto'],
        'actual'          => $actual,
        'siguiente'       => $siguiente,
        'diferencia'      => $diferencia,
        'variacion'       => $variacion,
        'estado'          => 'Sin cambios',
        'badge'           => 'badge-neutral',
    ];

    if ($diferencia > 0)      { $fila['estado'] = 'Subió'; $fila['badge'] = 'badge-up'; }
    elseif ($diferencia < 0)  { $fila['estado'] = 'Bajó';  $fila['badge'] = 'badge-down'; }

    $departamentos[]  = $fila;
    $totalActual     += $actual;
    $totalSiguiente  += $siguiente;

    if (abs($diferencia) > 0.0001) $departamentosConVariacion++;

    if ($mayorAlza  === null || $diferencia > $mayorAlza['diferencia'])    $mayorAlza  = $fila;
    if ($mayorBaja  === null || $diferencia < $mayorBaja['diferencia'])    $mayorBaja  = $fila;
    if ($mayorCarga === null || $siguiente  > $mayorCarga['siguiente'])    $mayorCarga = $fila;
    if ($masEstable === null || abs($diferencia) < abs($masEstable['diferencia'])) $masEstable = $fila;
}

$departamentos = array_values(array_filter($departamentos, static fn($i) => $i['actual'] > 0 || $i['siguiente'] > 0));

if (empty($departamentos)) {
    $departamentos = array_values(array_map(static fn($i) => [
        'id_departamento' => (int)$i['id_departamento'],
        'nombre'          => (string)$i['departamento'],
        'nombre_corto'    => (string)$i['nombre_corto'],
        'actual'          => 0.0, 'siguiente' => 0.0,
        'diferencia'      => 0.0, 'variacion'  => 0.0,
        'estado'          => 'Sin cambios', 'badge' => 'badge-neutral',
    ], $departamentosBase));
}

$diferenciaTotal = $totalSiguiente - $totalActual;
$variacionTotal  = $totalActual > 0
    ? round(($diferenciaTotal / $totalActual) * 100, 1)
    : ($totalSiguiente > 0 ? 100.0 : 0.0);

$textoMayorAlza = ($mayorAlza !== null && $mayorAlza['diferencia'] > 0)
    ? $mayorAlza['nombre'] . ' aumentó ' . number_format(abs($mayorAlza['diferencia']), 2, ',', '.') . ' horas respecto de ' . $meses[$mesActual] . '.'
    : 'No hay variaciones positivas registradas en el período.';

$textoMayorBaja = ($mayorBaja !== null && $mayorBaja['diferencia'] < 0)
    ? $mayorBaja['nombre'] . ' presenta una disminución de ' . number_format(abs($mayorBaja['diferencia']), 2, ',', '.') . ' horas.'
    : 'No se observan disminuciones relevantes entre ambos meses.';

$departamentosEstables = array_values(array_filter($departamentos, static fn($i) =>
    abs((float)$i['diferencia']) < 0.0001 && ($i['actual'] > 0 || $i['siguiente'] > 0)
));

$textoEstables = !empty($departamentosEstables)
    ? implode(', ', array_slice(array_map(static fn($i) => $i['nombre'], $departamentosEstables), 0, 3)) . ' mantuvieron estabilidad en su carga lectiva.'
    : 'Todos los departamentos con horas registraron alguna variación en el período comparado.';

$textoTotal = 'El total general muestra una variación '
    . ($diferenciaTotal > 0 ? 'positiva' : ($diferenciaTotal < 0 ? 'negativa' : 'neutra'))
    . ' del ' . number_format($variacionTotal, 1, ',', '.') . '%.';

$destacadoMayorAlzaNombre = ($mayorAlza !== null && $mayorAlza['diferencia'] > 0) ? $mayorAlza['nombre'] : 'Sin alza';
$destacadoMayorAlzaHoras  = ($mayorAlza !== null && $mayorAlza['diferencia'] > 0) ? $mayorAlza['diferencia'] : 0;
$destacadoMayorBajaNombre = ($mayorBaja !== null && $mayorBaja['diferencia'] < 0) ? $mayorBaja['nombre'] : 'Sin baja';
$destacadoMayorBajaHoras  = ($mayorBaja !== null && $mayorBaja['diferencia'] < 0) ? $mayorBaja['diferencia'] : 0;

$labelsChart   = array_map(static fn($i) => $i['nombre_corto'] !== '' ? $i['nombre_corto'] : $i['nombre'], $departamentos);
$serieActual   = array_map(static fn($i) => round((float)$i['actual'],    2), $departamentos);
$serieSiguiente= array_map(static fn($i) => round((float)$i['siguiente'], 2), $departamentos);
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Informes por mes | Presupuesto</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/presupuesto.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="informes-body">
    <main class="page-wrap">
        <div class="dashboard-shell">
            <div class="p-4 p-lg-5">

                <section class="upload-hero mb-4">
                    <div class="upload-hero__content">
                        <div class="upload-hero__eyebrow">
                            <i class="bi bi-bar-chart-line-fill"></i>
                            Presupuesto Docente
                        </div>
                        <h1 class="dashboard-title">Informes por mes</h1>
                        <div class="upload-hero__subtitle">Resumen mensual por departamento y comparación con el mes siguiente</div>
                        <p class="upload-hero__text">
                            Visualiza la distribución mensual de horas por departamento y compara su variación respecto del mes siguiente.
                        </p>
                    </div>
                    <div class="hero-stats">
                        <div class="hero-stat">
                            <div class="hero-stat__label">Periodo base</div>
                            <div class="hero-stat__value"><?= $meses[$mesActual] . ' ' . $anoSeleccionado ?></div>
                        </div>
                        <div class="hero-stat">
                            <div class="hero-stat__label">Comparación</div>
                            <div class="hero-stat__value"><?= $meses[$mesComparacion] . ' ' . $anoSeleccionado ?></div>
                        </div>
                        <div class="hero-stat">
                            <div class="hero-stat__label">Colegio</div>
                            <div class="hero-stat__value"><?= h($colegioSeleccionadoNombre) ?></div>
                        </div>
                    </div>
                </section>

                <section class="card-surface filters-card mb-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <div>
                            <h2 class="section-title">Filtros del informe</h2>
                            <p class="section-subtitle">Selecciona el período y el establecimiento para preparar la comparación mensual.</p>
                        </div>
                    </div>
                    <form method="get">
                        <div class="row g-3 align-items-end">
                            <div class="col-12 col-md-6 col-xl-2">
                                <label for="filtro_ano" class="form-label">Año</label>
                                <select id="filtro_ano" name="ano" class="form-select">
                                    <?php foreach ($anos as $ano) { ?>
                                        <option value="<?= $ano ?>" <?= $ano === $anoSeleccionado ? 'selected' : '' ?>><?= $ano ?></option>
                                    <?php } ?>
                                </select>
                            </div>
                            <div class="col-12 col-md-6 col-xl-2">
                                <label for="filtro_mes_actual" class="form-label">Mes actual</label>
                                <select id="filtro_mes_actual" name="mes_actual" class="form-select">
                                    <?php foreach ($meses as $numeroMes => $nombreMes) { ?>
                                        <option value="<?= $numeroMes ?>" <?= $numeroMes === $mesActual ? 'selected' : '' ?>><?= $nombreMes ?></option>
                                    <?php } ?>
                                </select>
                            </div>
                            <div class="col-12 col-md-6 col-xl-2">
                                <label for="filtro_mes_comparacion" class="form-label">Mes de comparación</label>
                                <select id="filtro_mes_comparacion" name="mes_comparacion" class="form-select">
                                    <?php foreach ($meses as $numeroMes => $nombreMes) { ?>
                                        <option value="<?= $numeroMes ?>" <?= $numeroMes === $mesComparacion ? 'selected' : '' ?>><?= $nombreMes ?></option>
                                    <?php } ?>
                                </select>
                            </div>
                            <div class="col-12 col-md-6 col-xl-3">
                                <label for="filtro_colegio" class="form-label">Colegio</label>
                                <select id="filtro_colegio" name="id_colegio" class="form-select">
                                    <?php foreach ($colegios as $colegio) { ?>
                                        <option value="<?= (int)$colegio['id_colegio'] ?>" <?= (int)$colegio['id_colegio'] === $idColegioSeleccionado ? 'selected' : '' ?>>
                                            <?= h($colegio['nom_colegio']) ?>
                                        </option>
                                    <?php } ?>
                                </select>
                            </div>
                            <div class="col-12 col-xl-3">
                                <div class="row g-3">
                                    <div class="col-12 col-sm-6">
                                        <button type="submit" class="btn btn-primary w-100">
                                            <i class="bi bi-search me-2"></i>Ver informe
                                        </button>
                                    </div>
                                    <div class="col-12 col-sm-6">
                                        <button type="button" class="btn btn-outline-secondary w-100"
                                                onclick="window.location.href='informes_por_mes.php'">
                                            <i class="bi bi-arrow-counterclockwise me-2"></i>Limpiar
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </form>
                </section>

                <section class="mb-4">
                    <div class="row g-3">
                        <div class="col-12 col-md-6 col-xl-3">
                            <article class="card-surface kpi-card kpi-tone-blue">
                                <div class="kpi-icon"><i class="bi bi-clock-history"></i></div>
                                <div class="kpi-label">Total horas del mes actual</div>
                                <div class="kpi-value"><?= number_format($totalActual, 0, ',', '.') ?></div>
                                <p class="kpi-foot"><?= $meses[$mesActual] . ' ' . $anoSeleccionado ?> consolida la carga base del período.</p>
                            </article>
                        </div>
                        <div class="col-12 col-md-6 col-xl-3">
                            <article class="card-surface kpi-card kpi-tone-green">
                                <div class="kpi-icon"><i class="bi bi-calendar2-check"></i></div>
                                <div class="kpi-label">Total horas del mes siguiente</div>
                                <div class="kpi-value"><?= number_format($totalSiguiente, 0, ',', '.') ?></div>
                                <p class="kpi-foot"><?= $meses[$mesComparacion] . ' ' . $anoSeleccionado ?> proyecta el siguiente escenario.</p>
                            </article>
                        </div>
                        <div class="col-12 col-md-6 col-xl-3">
                            <article class="card-surface kpi-card kpi-tone-orange">
                                <div class="kpi-icon"><i class="bi bi-arrow-left-right"></i></div>
                                <div class="kpi-label">Diferencia total</div>
                                <div class="kpi-value"><?= ($diferenciaTotal > 0 ? '+' : '') . number_format($diferenciaTotal, 0, ',', '.') ?></div>
                                <p class="kpi-foot">Variación general de <?= ($variacionTotal > 0 ? '+' : '') . number_format($variacionTotal, 1, ',', '.') ?>% entre ambos meses.</p>
                            </article>
                        </div>
                        <div class="col-12 col-md-6 col-xl-3">
                            <article class="card-surface kpi-card kpi-tone-violet">
                                <div class="kpi-icon"><i class="bi bi-diagram-3"></i></div>
                                <div class="kpi-label">Departamentos con variación</div>
                                <div class="kpi-value"><?= number_format($departamentosConVariacion, 0, ',', '.') ?></div>
                                <p class="kpi-foot">Áreas con movimiento en su carga horaria comparada.</p>
                            </article>
                        </div>
                    </div>
                </section>

                <section class="card-surface table-card mb-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <div>
                            <h2 class="section-title">Comparativo por departamento</h2>
                            <p class="section-subtitle">Vista consolidada de horas asignadas, diferencia y comportamiento porcentual.</p>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-modern align-middle">
                            <thead>
                                <tr>
                                    <th>Departamento</th>
                                    <th>Horas mes actual</th>
                                    <th>Horas mes siguiente</th>
                                    <th>Diferencia</th>
                                    <th>Variación %</th>
                                    <th>Estado</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($departamentos as $item) {
                                    $deltaClass = 'delta-neutral';
                                    if ($item['diferencia'] > 0)      $deltaClass = 'delta-up';
                                    elseif ($item['diferencia'] < 0)  $deltaClass = 'delta-down';
                                ?>
                                    <tr>
                                        <td class="depto-name"><?= h($item['nombre']) ?></td>
                                        <td><?= number_format($item['actual'],    0, ',', '.') ?></td>
                                        <td><?= number_format($item['siguiente'], 0, ',', '.') ?></td>
                                        <td class="<?= $deltaClass ?>">
                                            <?= ($item['diferencia'] > 0 ? '+' : '') . number_format($item['diferencia'], 0, ',', '.') ?>
                                        </td>
                                        <td class="<?= $deltaClass ?>">
                                            <?= ($item['variacion'] > 0 ? '+' : '') . number_format($item['variacion'], 1, ',', '.') ?>%
                                        </td>
                                        <td>
                                            <span class="soft-badge <?= $item['badge'] ?>">
                                                <i class="bi <?= $item['estado'] === 'Subió' ? 'bi-graph-up-arrow' : ($item['estado'] === 'Bajó' ? 'bi-graph-down-arrow' : 'bi-dash-circle') ?>"></i>
                                                <?= $item['estado'] ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>
                </section>

                <section class="mb-4">
                    <div class="row g-3">
                        <div class="col-12 col-xl-7">
                            <article class="card-surface analysis-card h-100">
                                <h2 class="section-title">Resumen del análisis</h2>
                                <p class="section-subtitle mb-3">Lectura ejecutiva del comportamiento mensual por departamento.</p>
                                <ul class="analysis-list">
                                    <li>
                                        <span class="list-icon"><i class="bi bi-arrow-up-right"></i></span>
                                        <div><?= h($textoMayorAlza) ?></div>
                                    </li>
                                    <li>
                                        <span class="list-icon"><i class="bi bi-equals"></i></span>
                                        <div><?= h($textoEstables) ?></div>
                                    </li>
                                    <li>
                                        <span class="list-icon"><i class="bi bi-arrow-down-right"></i></span>
                                        <div><?= h($textoMayorBaja) ?></div>
                                    </li>
                                    <li>
                                        <span class="list-icon"><i class="bi bi-pie-chart"></i></span>
                                        <div><?= h($textoTotal) ?> Equivale a <?= ($diferenciaTotal > 0 ? '+' : '') . number_format($diferenciaTotal, 2, ',', '.') ?> horas.</div>
                                    </li>
                                </ul>
                            </article>
                        </div>
                        <div class="col-12 col-xl-5">
                            <article class="card-surface analysis-card h-100">
                                <h2 class="section-title">Departamentos destacados</h2>
                                <p class="section-subtitle mb-3">Mini ranking para detectar focos de atención y continuidad.</p>
                                <ul class="highlight-list">
                                    <li>
                                        <div>
                                            <div class="highlight-label">Mayor alza</div>
                                            <div class="highlight-value"><?= h($destacadoMayorAlzaNombre) ?></div>
                                        </div>
                                        <div class="highlight-meta delta-up">+<?= number_format($destacadoMayorAlzaHoras, 2, ',', '.') ?> horas</div>
                                    </li>
                                    <li>
                                        <div>
                                            <div class="highlight-label">Mayor baja</div>
                                            <div class="highlight-value"><?= h($destacadoMayorBajaNombre) ?></div>
                                        </div>
                                        <div class="highlight-meta delta-down"><?= number_format($destacadoMayorBajaHoras, 2, ',', '.') ?> horas</div>
                                    </li>
                                    <li>
                                        <div>
                                            <div class="highlight-label">Mayor carga horaria</div>
                                            <div class="highlight-value"><?= h($mayorCarga['nombre']) ?></div>
                                        </div>
                                        <div class="highlight-meta"><?= number_format($mayorCarga['siguiente'], 0, ',', '.') ?> horas</div>
                                    </li>
                                    <li>
                                        <div>
                                            <div class="highlight-label">Departamento más estable</div>
                                            <div class="highlight-value"><?= h($masEstable['nombre']) ?></div>
                                        </div>
                                        <div class="highlight-meta delta-neutral"><?= number_format($masEstable['diferencia'], 0, ',', '.') ?> horas</div>
                                    </li>
                                </ul>
                            </article>
                        </div>
                    </div>
                </section>

                <section class="card-surface chart-card mb-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <div>
                            <h2 class="section-title">Comparación visual por departamento</h2>
                            <p class="section-subtitle">Gráfico de barras para contrastar la carga del mes actual con el mes siguiente.</p>
                        </div>
                    </div>
                    <div class="chart-shell">
                        <canvas id="chartInformesMes"></canvas>
                    </div>
                </section>

                <section class="card-surface notes-card">
                    <div class="notes-header">
                        <div class="notes-icon"><i class="bi bi-journal-text"></i></div>
                        <div>
                            <h2 class="section-title mb-1">Observaciones y conclusiones</h2>
                            <p class="section-subtitle">Notas de apoyo para futuras decisiones y comparación histórica.</p>
                        </div>
                    </div>
                    <ul class="notes-list">
                        <li>
                            <span class="list-icon"><i class="bi bi-lightbulb"></i></span>
                            <div>Los cambios de carga horaria entre meses permiten detectar ajustes de planificación docente con mayor anticipación.</div>
                        </li>
                        <li>
                            <span class="list-icon"><i class="bi bi-clock-history"></i></span>
                            <div>Este informe facilitará la comparación histórica y la toma de decisiones por departamento cuando se conecte a datos reales.</div>
                        </li>
                        <li>
                            <span class="list-icon"><i class="bi bi-shield-check"></i></span>
                            <div>La maqueta está preparada para reemplazar los datos mockeados por consultas reales sin cambiar la estructura visual principal.</div>
                        </li>
                    </ul>
                </section>

            </div>
        </div>
    </main>

    <script>
        const ctxInformesMes = document.getElementById('chartInformesMes');
        if (ctxInformesMes) {
            new Chart(ctxInformesMes, {
                type: 'bar',
                data: {
                    labels: <?= json_encode($labelsChart, JSON_UNESCAPED_UNICODE) ?>,
                    datasets: [
                        {
                            label: '<?= $meses[$mesActual] . ' ' . $anoSeleccionado ?>',
                            data: <?= json_encode($serieActual) ?>,
                            backgroundColor: 'rgba(15,91,157,.80)',
                            borderColor: 'rgba(8,52,95,1)',
                            borderWidth: 1,
                            borderRadius: 10,
                            maxBarThickness: 34
                        },
                        {
                            label: '<?= $meses[$mesComparacion] . ' ' . $anoSeleccionado ?>',
                            data: <?= json_encode($serieSiguiente) ?>,
                            backgroundColor: 'rgba(86,164,255,.55)',
                            borderColor: 'rgba(27,112,201,1)',
                            borderWidth: 1,
                            borderRadius: 10,
                            maxBarThickness: 34
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend: {
                            position: 'top',
                            labels: { usePointStyle: true, pointStyle: 'rectRounded', padding: 18, color: '#203448', font: { family: 'system-ui', size: 12, weight: '600' } }
                        },
                        tooltip: { backgroundColor: 'rgba(8,52,95,.96)', padding: 12, cornerRadius: 12 }
                    },
                    scales: {
                        x: { grid: { display: false }, ticks: { color: '#556575', font: { size: 11, weight: '600' } } },
                        y: { beginAtZero: true, ticks: { color: '#556575', precision: 0 }, grid: { color: 'rgba(219,228,239,.8)' } }
                    }
                }
            });
        }
    </script>
</body>
</html>
