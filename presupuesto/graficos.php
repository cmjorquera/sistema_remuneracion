<?php
session_start();

if (!isset($_SESSION['id_usuario'])) {
    header('Location: ../index.php');
    exit;
}

require_once __DIR__ . '/../class/mysql.php';

function h($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function toFloatValue($value)
{
    if ($value === null || $value === '') {
        return 0.0;
    }
    if (is_numeric($value)) {
        return (float)$value;
    }
    $value = str_replace('.', '', (string)$value);
    $value = str_replace(',', '.', $value);
    return is_numeric($value) ? (float)$value : 0.0;
}

function timeToHours($value)
{
    if ($value === null || $value === '') {
        return 0.0;
    }
    if (is_numeric($value)) {
        return (float)$value;
    }
    $parts   = explode(':', trim((string)$value));
    $hours   = isset($parts[0]) ? (int)$parts[0] : 0;
    $minutes = isset($parts[1]) ? (int)$parts[1] : 0;
    $seconds = isset($parts[2]) ? (int)$parts[2] : 0;
    return $hours + ($minutes / 60) + ($seconds / 3600);
}

function percentage($part, $total)
{
    if ($total <= 0) {
        return 0.0;
    }
    return round(($part / $total) * 100, 1);
}

$db      = new MySQL('personal', '', '');
$dbComun = new MySQL('comun', '', '');

$ano      = isset($_GET['ano'])        ? (int)$_GET['ano']        : (int)date('Y');
$idColegio = isset($_GET['id_colegio']) ? (int)$_GET['id_colegio'] : (isset($_SESSION['id_colegio']) ? (int)$_SESSION['id_colegio'] : 0);

$vigenteSesion = isset($_SESSION['vigente']) ? strtolower(trim((string)$_SESSION['vigente'])) : 'si';
$vigente       = isset($_GET['vigente'])     ? strtolower(trim((string)$_GET['vigente']))     : $vigenteSesion;
$vigenteSql    = ($vigente === 'si' || $vigente === '1') ? 'si' : 'no';

$nombreColegio = 'Todos los colegios';
if ($idColegio > 0) {
    $rsColegio = $dbComun->consulta("SELECT nom_colegio FROM colegio WHERE id_colegio = {$idColegio} LIMIT 1");
    if ($rsColegio && ($rowColegio = $dbComun->fetch_array($rsColegio))) {
        $nombreColegio = $rowColegio['nom_colegio'];
    }
}

$filtroColegio = ($idColegio > 0) ? " AND fc.id_colegio = {$idColegio}" : "";

$sql = "
SELECT
    fc.id_colegio,
    f.id_funcionario,
    f.run,
    f.nombre,
    f.ape_paterno,
    f.ape_materno,
    cd.id_funcionario AS tiene_cd,
    cd.prof_jefe,
    cd.jefe_departamento,
    cd.coordinador,
    ne.nom_nivel_educativo AS ciclo,
    d1.nombre_corto AS asig1,
    d2.nombre_corto AS asig2,
    d3.nombre_corto AS asig3,
    d4.nombre_corto AS electivo,
    hld.id_funcionario AS tiene_hld,
    hld.hl_total,
    hnl.id_funcionario AS tiene_hnl,
    hnl.total AS hnl_total,
    htp.id_funcionario AS tiene_htp,
    htp.total AS htp_total,
    ond.id_funcionario AS tiene_ond,
    ond.total_horas_no_docentes,
    bfa.htotal,
    cct.sueldo
FROM funcionario f
INNER JOIN funcionario_colegio fc
    ON fc.id_funcionario = f.id_funcionario
LEFT JOIN clasificacion_docente cd
    ON cd.id_funcionario = f.id_funcionario
   AND cd.id_colegio = fc.id_colegio
   AND cd.ano = {$ano}
LEFT JOIN horas_lectivas_docente hld
    ON hld.id_funcionario = f.id_funcionario
   AND hld.id_colegio = fc.id_colegio
   AND hld.ano = {$ano}
LEFT JOIN horas_no_lectivas_docente hnl
    ON hnl.id_funcionario = f.id_funcionario
   AND hnl.id_colegio = fc.id_colegio
   AND hnl.ano = {$ano}
LEFT JOIN horas_tecnico_pedagogicas_docente htp
    ON htp.id_funcionario = f.id_funcionario
   AND htp.id_colegio = fc.id_colegio
   AND htp.ano = {$ano}
LEFT JOIN horas_no_docentes_docente ond
    ON ond.id_funcionario = f.id_funcionario
   AND ond.id_colegio = fc.id_colegio
   AND ond.ano = {$ano}
LEFT JOIN funcionario_anexo bfa
    ON bfa.id_funcionario = f.id_funcionario
   AND bfa.id_colegio = fc.id_colegio
   AND bfa.ano = {$ano}
LEFT JOIN funcionario_contrato cct
    ON cct.id_funcionario = f.id_funcionario
   AND cct.id_colegio = fc.id_colegio
LEFT JOIN departamentos d1 ON d1.id = cd.asignatura_1
LEFT JOIN departamentos d2 ON d2.id = cd.asignatura_2
LEFT JOIN departamentos d3 ON d3.id = cd.asignatura_3
LEFT JOIN departamentos d4 ON d4.id = cd.electivo_depto
LEFT JOIN nivel_educativo ne ON ne.id_nivel_educativo = cd.id_nivel_educativo
WHERE LOWER(fc.vigente) = '{$vigenteSql}'
{$filtroColegio}
ORDER BY f.ape_paterno ASC, f.ape_materno ASC, f.nombre ASC
";

$consulta = $db->consulta($sql);

$rows = [];
while ($consulta && ($row = $db->fetch_array($consulta))) {
    $rows[] = $row;
}

$kpis = [
    'docentes'         => 0,
    'con_clasificacion'=> 0,
    'con_hld'          => 0,
    'con_hnl'          => 0,
    'con_htp'          => 0,
    'con_ond'          => 0,
    'con_sueldo'       => 0,
    'con_anexo'        => 0,
    'prof_jefe'        => 0,
    'jefe_depto'       => 0,
    'coordinador'      => 0,
];

$totals = [
    'lectivas'           => 0.0,
    'no_lectivas'        => 0.0,
    'tecnico_pedagogicas'=> 0.0,
    'no_docentes'        => 0.0,
    'ht'                 => 0.0,
    'sueldo'             => 0.0,
];

$ciclos       = [];
$departamentos= [];
$alertas      = [];

foreach ($rows as $row) {
    $kpis['docentes']++;

    $hlTotal   = toFloatValue($row['hl_total']);
    $hnlTotal  = toFloatValue($row['hnl_total']);
    $htpTotal  = toFloatValue($row['htp_total']);
    $ondTotal  = toFloatValue($row['total_horas_no_docentes']);
    $htTotal   = timeToHours($row['htotal']);
    $distribuidas = $hlTotal + $hnlTotal + $htpTotal + $ondTotal;
    $diferencia   = round($htTotal - $distribuidas, 2);

    if (!empty($row['tiene_cd']))  $kpis['con_clasificacion']++;
    if (!empty($row['tiene_hld'])) $kpis['con_hld']++;
    if (!empty($row['tiene_hnl'])) $kpis['con_hnl']++;
    if (!empty($row['tiene_htp'])) $kpis['con_htp']++;
    if (!empty($row['tiene_ond'])) $kpis['con_ond']++;
    if ((int)$row['sueldo'] > 0)   $kpis['con_sueldo']++;
    if ($htTotal > 0)              $kpis['con_anexo']++;
    if ((int)$row['prof_jefe'] === 1)       $kpis['prof_jefe']++;
    if ((int)$row['jefe_departamento'] === 1) $kpis['jefe_depto']++;
    if ((int)$row['coordinador'] === 1)     $kpis['coordinador']++;

    $totals['lectivas']            += $hlTotal;
    $totals['no_lectivas']         += $hnlTotal;
    $totals['tecnico_pedagogicas'] += $htpTotal;
    $totals['no_docentes']         += $ondTotal;
    $totals['ht']                  += $htTotal;
    $totals['sueldo']              += (float)$row['sueldo'];

    $ciclo = trim((string)$row['ciclo']);
    if ($ciclo === '') $ciclo = 'Sin ciclo';
    if (!isset($ciclos[$ciclo])) $ciclos[$ciclo] = 0;
    $ciclos[$ciclo]++;

    foreach (['asig1', 'asig2', 'asig3', 'electivo'] as $campoDepto) {
        $depto = trim((string)$row[$campoDepto]);
        if ($depto === '') continue;
        if (!isset($departamentos[$depto])) $departamentos[$depto] = 0;
        $departamentos[$depto]++;
    }

    $faltantes = [];
    if (empty($row['tiene_cd']))  $faltantes[] = 'Clasificación';
    if (empty($row['tiene_hld'])) $faltantes[] = 'H. lectivas';
    if (empty($row['tiene_hnl'])) $faltantes[] = 'H. no lectivas';
    if (empty($row['tiene_htp'])) $faltantes[] = 'HTP';
    if (empty($row['tiene_ond'])) $faltantes[] = 'No docentes';
    if ($htTotal <= 0)            $faltantes[] = 'HT anexo';

    $alertas[] = [
        'run'         => $row['run'],
        'nombre'      => trim($row['ape_paterno'] . ' ' . $row['ape_materno'] . ', ' . $row['nombre']),
        'ht'          => $htTotal,
        'distribuidas'=> $distribuidas,
        'diferencia'  => $diferencia,
        'faltantes'   => implode(', ', $faltantes),
    ];
}

arsort($ciclos);
arsort($departamentos);
usort($alertas, static function ($a, $b) {
    $diffA = abs($a['diferencia']);
    $diffB = abs($b['diferencia']);
    return $diffA === $diffB ? 0 : ($diffA < $diffB ? 1 : -1);
});

$topCiclos  = array_slice($ciclos,       0, 6, true);
$topDeptos  = array_slice($departamentos,0, 8, true);
$alertas    = array_slice($alertas,      0, 12);

$totals['distribuidas'] = $totals['lectivas'] + $totals['no_lectivas'] + $totals['tecnico_pedagogicas'] + $totals['no_docentes'];
$totals['diferencia']   = round($totals['ht'] - $totals['distribuidas'], 2);

$cobertura = [
    'Clasificación' => percentage($kpis['con_clasificacion'], $kpis['docentes']),
    'H. Lectivas'   => percentage($kpis['con_hld'],           $kpis['docentes']),
    'H. No Lectivas'=> percentage($kpis['con_hnl'],           $kpis['docentes']),
    'HTP'           => percentage($kpis['con_htp'],           $kpis['docentes']),
    'No Docentes'   => percentage($kpis['con_ond'],           $kpis['docentes']),
    'Remuneración'  => percentage($kpis['con_sueldo'],        $kpis['docentes']),
    'HT Anexo'      => percentage($kpis['con_anexo'],         $kpis['docentes']),
];
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard Presupuesto</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../css/presupuesto.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="graficos-body">
    <main class="graficos-page">

        <section class="graficos-hero">
            <div class="graficos-hero__eyebrow"><i class="bi bi-bar-chart-fill"></i> Presupuesto Docente</div>
            <h1>Dashboard de Distribución Docente</h1>
            <div class="graficos-hero__sub">Vista ejecutiva del presupuesto y carga horaria a partir de las tablas activas del módulo.</div>
            <div class="hero-meta">
                <span class="hero-chip"><i class="bi bi-building"></i> <?= h($nombreColegio) ?></span>
                <span class="hero-chip"><i class="bi bi-calendar3"></i> <?= (int)$ano ?></span>
                <span class="hero-chip"><i class="bi bi-check-circle"></i> Vigencia: <?= h(strtoupper($vigenteSql)) ?></span>
                <span class="hero-chip"><i class="bi bi-people-fill"></i> <?= (int)$kpis['docentes'] ?> docentes</span>
            </div>
        </section>

        <section class="kpi-grid">
            <article class="kpi-card">
                <div class="kpi-icon kpi-icon--blue"><i class="bi bi-people-fill"></i></div>
                <div class="kpi-label">Docentes Activos</div>
                <div class="kpi-value"><?= number_format($kpis['docentes'], 0, ',', '.') ?></div>
                <div class="kpi-foot">Base vigente para el dashboard</div>
            </article>
            <article class="kpi-card">
                <div class="kpi-icon kpi-icon--teal"><i class="bi bi-clock-history"></i></div>
                <div class="kpi-label">Horas Totales (HT)</div>
                <div class="kpi-value"><?= number_format($totals['ht'], 1, ',', '.') ?></div>
                <div class="kpi-foot">Jornada contrato (htotal)</div>
            </article>
            <article class="kpi-card">
                <div class="kpi-icon kpi-icon--green"><i class="bi bi-pie-chart-fill"></i></div>
                <div class="kpi-label">Horas Distribuidas</div>
                <div class="kpi-value"><?= number_format($totals['distribuidas'], 1, ',', '.') ?></div>
                <div class="kpi-foot">HL + HNL + HTP + No doc.</div>
            </article>
            <article class="kpi-card">
                <div class="kpi-icon kpi-icon--orange"><i class="bi bi-exclamation-triangle-fill"></i></div>
                <div class="kpi-label">Brecha Global</div>
                <div class="kpi-value"><?= number_format($totals['diferencia'], 1, ',', '.') ?></div>
                <div class="kpi-foot">HT menos horas distribuidas</div>
            </article>
            <article class="kpi-card">
                <div class="kpi-icon kpi-icon--violet"><i class="bi bi-currency-dollar"></i></div>
                <div class="kpi-label">Sueldo Asignado</div>
                <div class="kpi-value kpi-value--sm">$<?= number_format($totals['sueldo'], 0, ',', '.') ?></div>
                <div class="kpi-foot"><?= percentage($kpis['con_sueldo'], $kpis['docentes']) ?>% con remuneración cargada</div>
            </article>
            <article class="kpi-card">
                <div class="kpi-icon kpi-icon--slate"><i class="bi bi-award-fill"></i></div>
                <div class="kpi-label">Roles Docentes</div>
                <div class="kpi-value"><?= number_format($kpis['prof_jefe'] + $kpis['jefe_depto'] + $kpis['coordinador'], 0, ',', '.') ?></div>
                <div class="kpi-foot"><?= $kpis['prof_jefe'] ?> PJ / <?= $kpis['jefe_depto'] ?> JD / <?= $kpis['coordinador'] ?> Coord.</div>
            </article>
        </section>

        <section class="graficos-layout">
            <article class="graficos-panel">
                <h2><i class="bi bi-pie-chart-fill"></i> Distribución de horas</h2>
                <canvas id="chartDistribucion" height="180"></canvas>
            </article>
            <article class="graficos-panel">
                <h2><i class="bi bi-bar-chart-steps"></i> Cobertura de carga por sección</h2>
                <div class="coverage-list">
                    <?php foreach ($cobertura as $label => $value) { ?>
                        <div class="coverage-row">
                            <div><?= h($label) ?></div>
                            <div class="coverage-bar">
                                <div class="coverage-fill" style="width: <?= max(0, min(100, $value)) ?>%;"></div>
                            </div>
                            <div><?= number_format($value, 1, ',', '.') ?>%</div>
                        </div>
                    <?php } ?>
                </div>
            </article>
        </section>

        <section class="graficos-layout">
            <article class="graficos-panel">
                <h2><i class="bi bi-mortarboard-fill"></i> Docentes por ciclo</h2>
                <canvas id="chartCiclos" height="180"></canvas>
            </article>
            <article class="graficos-panel">
                <h2><i class="bi bi-diagram-3-fill"></i> Asignaturas / departamentos más frecuentes</h2>
                <canvas id="chartDeptos" height="180"></canvas>
            </article>
        </section>

        <section class="graficos-panel">
            <h2><i class="bi bi-exclamation-triangle-fill" style="color:#b91c1c"></i> Alertas operativas</h2>
            <table class="alert-table">
                <thead>
                    <tr>
                        <th>RUN</th>
                        <th>Funcionario</th>
                        <th>HT</th>
                        <th>Distribuidas</th>
                        <th>Diferencia</th>
                        <th>Faltantes</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($alertas)) { ?>
                        <tr><td colspan="6">No hay alertas para mostrar.</td></tr>
                    <?php } else { ?>
                        <?php foreach ($alertas as $alerta) {
                            $deltaClass = 'delta-good';
                            if (abs($alerta['diferencia']) >= 5)      $deltaClass = 'delta-bad';
                            elseif (abs($alerta['diferencia']) >= 1)   $deltaClass = 'delta-warn';
                        ?>
                            <tr>
                                <td><?= h($alerta['run']) ?></td>
                                <td><?= h($alerta['nombre']) ?></td>
                                <td><?= number_format($alerta['ht'],           2, ',', '.') ?></td>
                                <td><?= number_format($alerta['distribuidas'], 2, ',', '.') ?></td>
                                <td class="<?= $deltaClass ?>"><?= number_format($alerta['diferencia'], 2, ',', '.') ?></td>
                                <td><?= h($alerta['faltantes'] === '' ? 'Sin faltantes críticos' : $alerta['faltantes']) ?></td>
                            </tr>
                        <?php } ?>
                    <?php } ?>
                </tbody>
            </table>
            <div class="footer-note">
                Este dashboard está pensado para detectar cobertura incompleta, desequilibrios entre HT y horas distribuidas y concentración de carga por ciclo/departamento antes de ejecutar ajustes o cargas masivas.
            </div>
        </section>

    </main>

    <script>
        Chart.defaults.font.family = "'Inter', 'Segoe UI', system-ui, sans-serif";
        Chart.defaults.color = '#4b5563';

        new Chart(document.getElementById('chartDistribucion'), {
            type: 'doughnut',
            data: {
                labels: ['Lectivas', 'No Lectivas', 'Téc. Pedagógicas', 'No Docentes'],
                datasets: [{
                    data: [
                        <?= json_encode(round($totals['lectivas'],            2)) ?>,
                        <?= json_encode(round($totals['no_lectivas'],          2)) ?>,
                        <?= json_encode(round($totals['tecnico_pedagogicas'],  2)) ?>,
                        <?= json_encode(round($totals['no_docentes'],          2)) ?>
                    ],
                    backgroundColor: ['#2d5a8e','#00A3D7','#f59e0b','#10b981'],
                    borderWidth: 3,
                    borderColor: '#fff',
                    hoverOffset: 8
                }]
            },
            options: {
                responsive: true,
                cutout: '62%',
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { padding: 16, font: { size: 13, weight: '600' }, usePointStyle: true, pointStyleWidth: 10 }
                    },
                    tooltip: { callbacks: { label: ctx => ` ${ctx.label}: ${ctx.parsed.toLocaleString('es-CL', {minimumFractionDigits:1})} hrs` } }
                }
            }
        });

        new Chart(document.getElementById('chartCiclos'), {
            type: 'bar',
            data: {
                labels: <?= json_encode(array_keys($topCiclos), JSON_UNESCAPED_UNICODE) ?>,
                datasets: [{ label: 'Docentes', data: <?= json_encode(array_values($topCiclos)) ?>, backgroundColor: '#2d5a8e', borderRadius: 6, borderSkipped: false }]
            },
            options: {
                responsive: true,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, grid: { color: '#e5edf5' }, ticks: { font: { size: 12 } } },
                    x: { grid: { display: false }, ticks: { font: { size: 12 } } }
                }
            }
        });

        new Chart(document.getElementById('chartDeptos'), {
            type: 'bar',
            data: {
                labels: <?= json_encode(array_keys($topDeptos), JSON_UNESCAPED_UNICODE) ?>,
                datasets: [{ label: 'Frecuencia', data: <?= json_encode(array_values($topDeptos)) ?>, backgroundColor: '#f59e0b', borderRadius: 6, borderSkipped: false }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                plugins: { legend: { display: false } },
                scales: {
                    x: { beginAtZero: true, grid: { color: '#e5edf5' }, ticks: { font: { size: 12 } } },
                    y: { grid: { display: false }, ticks: { font: { size: 12 } } }
                }
            }
        });
    </script>
</body>
</html>
