<?php

if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }
if (!isset($_SESSION['id_usuario'])) {
    echo '<script>top.location.replace("../login.php");</script>';
    exit;
}

$defaultColegioId = null;
$colegios = array();
$ccostos = array();
$cargos = array();
$nacionalidades = array();
$sexos = array();

require_once __DIR__ . '/config.php';
$isSuperAdmin = calculoHoraIsSuperAdmin();
$isAgregarHorarioPage = !empty($calculoHoraAgregarHorarioPage);
$anoActual = (int)date('Y');
$filtroActual = isset($_GET['filtro']) ? trim((string)$_GET['filtro']) : '';
$colegioVistaId = $defaultColegioId !== null ? (int)$defaultColegioId : null;
$totalSinHorario = 0;

try {
    $pdo = calculoHoraPdo();
    if (!$isSuperAdmin && $defaultColegioId !== null) {
        $stmtColegios = $pdo->prepare("SELECT id_colegio, nom_colegio FROM colegio WHERE id_colegio = :id_colegio ORDER BY nom_colegio");
        $stmtColegios->execute(['id_colegio' => $defaultColegioId]);
    } else {
        $stmtColegios = $pdo->query("SELECT id_colegio, nom_colegio FROM colegio WHERE id_colegio <> 15 ORDER BY nom_colegio");
    }
    $colegios = $stmtColegios->fetchAll(PDO::FETCH_ASSOC);

    $stmtCcosto = $pdo->query("SELECT id_ccosto, nom_ccosto, nom_corto FROM ccosto WHERE id_ccosto NOT IN (9900, 9901) ORDER BY id_ccosto");
    $ccostos = $stmtCcosto->fetchAll(PDO::FETCH_ASSOC);

    $stmtCargo = $pdo->query("SELECT id_cargo, nom_cargo FROM cargo ORDER BY nom_cargo");
    $cargos = $stmtCargo->fetchAll(PDO::FETCH_ASSOC);

    $stmtNacionalidad = $pdo->query("SELECT id_nacionalidad, nom_nacionalidad FROM nacionalidad ORDER BY nom_nacionalidad");
    $nacionalidades = $stmtNacionalidad->fetchAll(PDO::FETCH_ASSOC);

    $stmtSexo = $pdo->query("SELECT id_sexo, nom_sexo FROM sexo ORDER BY id_sexo");
    $sexos = $stmtSexo->fetchAll(PDO::FETCH_ASSOC);

    if ($isSuperAdmin) {
        if (isset($_GET['id_colegio']) && (int)$_GET['id_colegio'] > 0) {
            $colegioVistaId = (int)$_GET['id_colegio'];
        } elseif (isset($colegios[0]['id_colegio'])) {
            $colegioVistaId = (int)$colegios[0]['id_colegio'];
        }
    }

    if ($colegioVistaId !== null) {
        $stmtSinHorario = $pdo->prepare("
            SELECT COUNT(*) AS total
            FROM funcionario f
            INNER JOIN funcionario_colegio fco
                ON fco.id_funcionario = f.id_funcionario
            INNER JOIN (
                SELECT
                    ctr_sub.id_funcionario,
                    ctr_sub.id_colegio
                FROM (
                    SELECT
                        fc.*,
                        ROW_NUMBER() OVER (
                            PARTITION BY fc.id_funcionario, fc.id_colegio
                            ORDER BY
                                CASE
                                    WHEN fc.fec_fin_contrato = '0000-00-00' OR fc.fec_fin_contrato >= CURDATE() THEN 0
                                    ELSE 1
                                END,
                                CASE
                                    WHEN fc.fec_inicio_contrato = '0000-00-00' THEN '1000-01-01'
                                    ELSE fc.fec_inicio_contrato
                                END DESC,
                                fc.id DESC
                        ) AS rn
                    FROM funcionario_contrato fc
                ) ctr_sub
                WHERE ctr_sub.rn = 1
            ) ctr
                ON ctr.id_funcionario = fco.id_funcionario
               AND ctr.id_colegio = fco.id_colegio
            LEFT JOIN funcionario_horario fh
                ON fh.id_funcionario = f.id_funcionario
               AND fh.id_colegio = ctr.id_colegio
               AND fh.ano = :ano
            WHERE (fco.vigente = 'si' OR fco.vigente IS NULL OR fco.vigente = '')
              AND ctr.id_colegio = :id_colegio
              AND fh.id_funcionario IS NULL
        ");
        $stmtSinHorario->execute([
            'ano' => $anoActual,
            'id_colegio' => $colegioVistaId,
        ]);
        $rowSinHorario = $stmtSinHorario->fetch(PDO::FETCH_ASSOC);
        $totalSinHorario = isset($rowSinHorario['total']) ? (int)$rowSinHorario['total'] : 0;
    }
} catch (Exception $e) {
    $colegios = array();
    $ccostos = array();
    $cargos = array();
    $nacionalidades = array();
    $sexos = array();
}

$dias = array(
    array('code' => 'lun', 'db' => 'LUN', 'label' => 'Lunes'),
    array('code' => 'mar', 'db' => 'MAR', 'label' => 'Martes'),
    array('code' => 'mie', 'db' => 'MIE', 'label' => 'Miércoles'),
    array('code' => 'jue', 'db' => 'JUE', 'label' => 'Jueves'),
    array('code' => 'vie', 'db' => 'VIE', 'label' => 'Viernes'),
);

function h($value)
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function selectHours($name)
{
    $html = '<select name="' . h($name) . '" class="ch-time-select">';
    for ($i = 0; $i <= 23; $i++) {
        $value = str_pad((string)$i, 2, '0', STR_PAD_LEFT);
        $html .= '<option value="' . $value . '">' . $value . '</option>';
    }
    return $html . '</select>';
}

function selectMinutes($name)
{
    $html = '<select name="' . h($name) . '" class="ch-time-select">';
    for ($i = 0; $i <= 55; $i += 5) {
        $value = str_pad((string)$i, 2, '0', STR_PAD_LEFT);
        $html .= '<option value="' . $value . '">' . $value . '</option>';
    }
    return $html . '</select>';
}

function timeControl($dayCode, $block, $point)
{
    $nameHour = $dayCode . '_' . $block . '_' . $point . '_h';
    $nameMin = $dayCode . '_' . $block . '_' . $point . '_m';

    return '<div class="ch-time-wrap">'
        . selectHours($nameHour)
        . '<span class="ch-time-sep">:</span>'
        . selectMinutes($nameMin)
        . '</div>';
}
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Calculadora de Horas</title>
    <link rel="stylesheet" href="../css/bootstrap.min.css?v=<?= filemtime(__DIR__ . '/../css/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="../css/font-awesome.min.css?v=<?= filemtime(__DIR__ . '/../css/font-awesome.min.css') ?>">
    <link rel="stylesheet" href="../css/tabla.css?v=<?= filemtime(__DIR__ . '/../css/tabla.css') ?>">
    <link rel="stylesheet" href="../css/calculo_hora.css?v=<?= filemtime(__DIR__ . '/../css/calculo_hora.css') ?>">
</head>
<body>
<div class="ch-page">
    <main class="ch-layout">
        <section class="ch-hero">
            <div class="ch-hero__eyebrow">
                <i class="bi bi-calculator"></i>
                Calculadora docente
            </div>
            <h1 class="ch-hero__title">Calculadora de Horas Pedagógicas y Cronológicas</h1>
            <!-- <p class="ch-hero__copy">Configura la jornada semanal, define horas lectivas y no lectivas, y guarda o modifica contratos sin salir del módulo.</p> -->
            <div class="alert alert-warning d-flex justify-content-between align-items-center ch-hero-alert" id="alertSinHorario" role="alert">
                <div>
                    <i class="bi bi-exclamation-triangle-fill"></i>
                    Hay <strong><?php echo (int)$totalSinHorario; ?> funcionarios sin horario</strong>
                </div>
                <button class="btn btn-sm btn-outline-dark" id="btnFiltrarSinHorario" type="button">
                    Ver solo estos
                </button>
            </div>
            <div class="ch-hero__chips">
                <span class="ch-chip">Ley 21.561: 40 horas legales</span>
                <span class="ch-chip">1 hora pedagógica = 40 min cronológicos</span>
                <span class="ch-chip">Colación configurable por contrato</span>
                <a href="subir_horarios.php" class="ch-chip ch-chip--action">
                    <i class="bi bi-upload"></i> Carga masiva
                </a>
            </div>
        </section>

        <section class="ch-card"<?php echo $isAgregarHorarioPage ? ' hidden' : ''; ?>>
            <div class="ch-card__header ch-card__header--toolbar">
                <div>
                    <h2 id="employeeSectionTitle">Funcionarios</h2>
                    <p>Selecciona una fila para abrir el editor de horario en el panel lateral.</p>
                </div>
                <div class="ch-toolbar">
                    <?php if ($isSuperAdmin): ?>
                    <label class="ch-filter-select">
                        <span>Colegio</span>
                        <select id="empColegio">
                            <?php foreach ($colegios as $colegio): ?>
                            <option value="<?php echo (int)$colegio['id_colegio']; ?>"<?php echo $colegioVistaId === null && (int)$colegio['id_colegio'] === (int)$colegios[0]['id_colegio'] ? ' selected' : ($colegioVistaId !== null && (int)$colegio['id_colegio'] === (int)$colegioVistaId ? ' selected' : ''); ?>>
                                <?php echo h($colegio['nom_colegio']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <?php endif; ?>
                    <label class="ch-filter-select">
                        <span>Centro de costo</span>
                        <select id="empCcosto">
                            <option value="0">Todos</option>
                            <?php foreach ($ccostos as $ccosto): ?>
                            <option value="<?php echo (int)$ccosto['id_ccosto']; ?>">
                                <?php echo h($ccosto['nom_ccosto']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <div class="ch-search">
                        <i class="bi bi-search"></i>
                        <input type="search" id="empSearch" placeholder="Buscar por RUN, nombres, apellidos, cargo o colegio">
                    </div>
                    <label class="ch-page-size">
                        <span>Mostrar</span>
                        <select id="empPageSize">
                            <option value="10">10</option>
                            <option value="20" selected>20</option>
                            <option value="50">50</option>
                            <option value="100">100</option>
                        </select>
                    </label>
                    <!-- <button type="button" class="ch-btn ch-btn--ghost" id="empClear">Limpiar búsqueda</button> -->
                    <button type="button" class="ch-btn ch-btn--excel" id="btnExportarExcel">
                        <i class="bi bi-file-earmark-excel"></i>
                        Descargar Excel
                    </button>
                </div>
            </div>
            <div class="ch-card__body ch-card__body--no-pad">
                <div class="ch-table-responsive">
                    <table class="ch-employee-table" id="empTable">
                        <thead>
                            <tr>
                                <th class="sortable" data-type="number" data-sort-type="number" data-sort-key="numero">N°</th>
                                <th>Avatar</th>
                                <th class="sortable" data-type="text" data-sort-type="text" data-sort-key="run">RUN</th>
                                <th class="sortable" data-type="text" data-sort-type="text" data-sort-key="nombres">Nombres</th>
                                <th class="sortable" data-type="text" data-sort-type="text" data-sort-key="apellido_paterno">Apellido<br>Paterno</th>
                                <th class="sortable" data-type="text" data-sort-type="text" data-sort-key="apellido_materno">Apellido<br>Materno</th>
                                <th class="sortable" data-type="text" data-sort-type="text" data-sort-key="cargo">Cargo</th>
                                <th class="sortable" data-type="text" data-sort-type="text" data-sort-key="ccosto">Centro<br> costo</th>
                                <?php if ($isSuperAdmin): ?>
                                <th class="sortable" data-type="text" data-sort-type="text" data-sort-key="colegio">Colegio</th>
                                <?php endif; ?>
                                <th class="sortable" data-type="number" data-sort-type="number" data-sort-key="ano_actual">Año</th>
                                <th class="sortable" data-type="time" data-sort-type="time" data-sort-key="jornada">Jornada<br> ordinaria</th>
                                <th class="sortable" data-type="minutes" data-sort-type="minutes" data-sort-key="colacion">Colación</th>
                                <th class="sortable" data-type="time" data-sort-type="time" data-sort-key="noLectivas">Horas<br> no lectivas</th>
                                <th class="sortable" data-type="time" data-sort-type="time" data-sort-key="lectivas">Horas<br> lectivas</th>
                                <th class="sortable" data-type="text" data-sort-type="text" data-sort-key="estado_horario">Estado</th>
                                <th data-sort-type="text" data-sort-key="opciones">Acción</th>
                            </tr>
                        </thead>
                        <tbody id="employeeTableBody">
                            <tr>
                                <td colspan="<?php echo $isSuperAdmin ? '16' : '15'; ?>" class="ch-empty-table">Cargando funcionarios...</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div class="ch-table-footer">
                    <div class="ch-table-status" id="empTableStatus">Sin registros cargados.</div>
                    <div class="ch-pagination" id="empPagination"></div>
                </div>
            </div>
        </section>

        <<?php echo $isAgregarHorarioPage ? 'section' : 'div'; ?> class="<?php echo $isAgregarHorarioPage ? 'ch-editor-page ch-editor-page--inline' : 'offcanvas offcanvas-end ch-editor-offcanvas'; ?>"<?php echo $isAgregarHorarioPage ? ' data-editor-inline="1"' : ' tabindex="-1"'; ?> id="offcanvasHorarioFuncionario" aria-labelledby="offcanvasRightLabel">
            <div class="<?php echo $isAgregarHorarioPage ? 'ch-editor-page__header' : 'offcanvas-header'; ?>"<?php echo $isAgregarHorarioPage ? ' hidden' : ''; ?>>
                <div>
                    <div class="ch-offcanvas-kicker">Calculadora docente</div>
                    <h5 class="<?php echo $isAgregarHorarioPage ? 'ch-editor-page__title' : 'offcanvas-title'; ?>" id="offcanvasRightLabel">Horario del funcionario</h5>
                    <div class="ch-offcanvas-subtitle">Visualiza el horario actual o histórico y administra su carga al año en curso.</div>
                </div>
                <?php if (!$isAgregarHorarioPage): ?>
                <button type="button" class="btn-close text-reset" data-bs-dismiss="offcanvas" aria-label="Cerrar"></button>
                <?php endif; ?>
            </div>
            <div class="<?php echo $isAgregarHorarioPage ? 'ch-editor-page__body' : 'offcanvas-body'; ?>">
                <section class="ch-selected-employee ch-selected-employee--offcanvas" id="selectedEmployeeCard" hidden>
                    <div class="ch-selected-employee__label">Funcionario seleccionado</div>
                    <div class="ch-selected-employee__name" id="selectedEmployeeName">Sin selección</div>
                    <div class="ch-selected-employee__meta" id="selectedEmployeeMeta"></div>
                    <div class="ch-selected-employee__meta ch-selected-employee__meta--stack" id="selectedEmployeeExtra"></div>
                </section>

                <div class="ch-alert ch-alert--warn ch-history-alert" id="historicalScheduleAlert" hidden>
                    <div class="ch-history-alert__copy" id="historicalScheduleAlertText"></div>
                    <div class="ch-history-alert__actions">
                        <button type="button" class="ch-btn ch-btn--primary" id="btnCopyHistoricalSchedule">Usar para <?php echo $anoActual; ?></button>
                        <button type="button" class="ch-btn ch-btn--ghost" id="btnViewHistoricalOnly">Solo ver</button>
                    </div>
                </div>

                <section class="ch-grid ch-grid--editor">
                    <div class="ch-card">
                        <div class="ch-card__header">
                            <div>
                                <h2>Horario semanal</h2>
                                <p>Marca los días activos y define mañana y tarde. La jornada se recalcula automáticamente.</p>
                            </div>
                        </div>
                        <div class="ch-card__body ch-card__body--no-pad">
                            <div class="ch-table-responsive">
                                <table class="ch-schedule-table">
                                    <thead>
                                        <tr>
                                            <th class="th-dia" rowspan="2">Día</th>
                                            <th class="th-group" colspan="2">Mañana</th>
                                            <th class="th-group" colspan="2">
                                                <span class="ch-filldown-head">
                                                    <span>Tarde</span>
                                                    <label class="ch-filldown-toggle" title="Copiar horario hacia abajo">
                                                        <input type="checkbox" id="copyDownToggle">
                                                        <span class="ch-filldown-toggle__ui">
                                                            <i class="bi bi-arrow-down-square"></i>
                                                        </span>
                                                    </label>
                                                </span>
                                            </th>
                                        </tr>
                                        <tr>
                                            <th>Inicio</th>
                                            <th>Término</th>
                                            <th>Inicio</th>
                                            <th>Término</th>
                                        </tr>
                                    </thead>
                                    <tbody id="scheduleBody">
                                        <?php foreach ($dias as $dia): ?>
                                        <tr data-day-row="<?php echo h($dia['code']); ?>">
                                            <td class="td-dia">
                                                <label class="ch-day-pill">
                                                    <input type="checkbox" class="day-lock-toggle" data-day-toggle="<?php echo h($dia['code']); ?>">
                                                    <span class="ch-day-pill__ui">
                                                        <span class="ch-day-pill__icon"><i class="bi bi-lock-fill"></i></span>
                                                        <span class="ch-day-pill__text"><?php echo h($dia['label']); ?></span>
                                                    </span>
                                                </label>
                                            </td>
                                            <td><?php echo timeControl($dia['code'], 'man', 'ini'); ?></td>
                                            <td><?php echo timeControl($dia['code'], 'man', 'fin'); ?></td>
                                            <td><?php echo timeControl($dia['code'], 'tar', 'ini'); ?></td>
                                            <td><?php echo timeControl($dia['code'], 'tar', 'fin'); ?></td>
                                        </tr>
                                        <tr class="ch-day-warning-row" data-day-warning-row="<?php echo h($dia['code']); ?>" hidden>
                                            <td></td>
                                            <td colspan="4">
                                                <div class="ch-inline-warning" id="warn_<?php echo h($dia['code']); ?>"></div>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            <div class="ch-schedule-footer-note">
                                <div class="ch-alert ch-alert--warn" id="horasLectivasMsg" hidden></div>
                                <div class="ch-alert ch-alert--warn" id="weeklyLawWarning" hidden></div>
                            </div>
                        </div>
                    </div>

                    <aside class="ch-card">
                        <div class="ch-card__header">
                            <div>
                                <h2>Resumen</h2>
                                <p>Las conversiones se calculan solas y el límite de 54 horas se valida al instante.</p>
                            </div>
                        </div>
                        <div class="ch-card__body">
                            <div class="ch-summary-stack">
                                <section class="ch-summary-block ch-summary-block--main">
                                    <div class="ch-summary-block__title" id="summaryMainTitle">Jornada ordinaria</div>
                                    <div class="ch-summary-row" id="summaryPedRow">
                                        <label id="summaryPedLabel">Pedagógicas</label>
                                        <span id="sumJornadaPed">0</span>
                                    </div>
                                    <div class="ch-summary-row">
                                        <label id="summaryCroLabel">Cronológicas</label>
                                        <span id="sumJornadaCro">00:00</span>
                                    </div>
                                </section>

                                <div class="ch-summary-grid">
                                    <div class="ch-sg-header">
                                        <div></div>
                                        <div class="ch-sg-col-head"><span class="ch-dot ch-dot--red"></span>Pedagógicas</div>
                                        <div class="ch-sg-col-head"><span class="ch-dot ch-dot--yellow"></span>Cronológicas</div>
                                    </div>
                                    <div class="ch-sg-row" id="summaryLectivasBlock">
                                        <div class="ch-sg-row-label">
                                            <span class="ch-sg-row-title">Horas lectivas</span>
                                            <span class="ch-sg-row-copy">Clases / aula</span>
                                        </div>
                                        <div class="ch-sg-cell">
                                            <input type="text" id="sumLectivasPed" min="0" max="54" step="0.5" value="0">
                                        </div>
                                        <div class="ch-sg-cell">
                                            <input type="text" id="sumLectivasCro" value="00:00" readonly>
                                        </div>
                                    </div>
                                    <div class="ch-sg-row" id="summaryNoLectivasBlock">
                                        <div class="ch-sg-row-label">
                                            <span class="ch-sg-row-title">Horas no lectivas</span>
                                            <span class="ch-sg-row-copy">Clases / aula</span>
                                        </div>
                                        <div class="ch-sg-cell">
                                            <input type="text" id="sumNoLectivasPed" min="0" max="54" step="0.5" value="0">
                                        </div>
                                        <div class="ch-sg-cell">
                                            <input type="text" id="sumNoLectivasCro" value="00:00" readonly>
                                        </div>
                                    </div>
                                </div>

                                <section class="ch-summary-block ch-colacion-block">
                                    <label class="ch-colacion-label" for="sumColacionSelect">Colación (minutos)</label>
                                    <select id="sumColacionSelect" class="ch-colacion-select">
                                        <option value="">Selecciona...</option>
                                        <option value="0">0 min</option>
                                        <option value="15">15 min</option>
                                        <option value="30">30 min</option>
                                        <option value="45">45 min</option>
                                        <option value="60">60 min</option>
                                    </select>
                                </section>

                                <div class="ch-message-stack">
                                    <div class="ch-alert ch-alert--warn" id="jornadaLegalMsg" hidden></div>
                                    <div class="ch-alert ch-alert--warn" id="horarioIgualMsg" hidden>Hay bloques con la misma hora de inicio y término.</div>
                                    <div class="ch-alert ch-alert--error" id="pedagogicLimitWarning" hidden></div>
                                </div>

                                <div hidden aria-hidden="true">
                                    <span id="sumColacionMin">0</span>
                                    <span id="sumColacionHHMM">00:00</span>
                                </div>

                                <div class="ch-actions">
                                    <button type="button" class="ch-btn ch-btn--ghost" id="btnLimpiar">Limpiar</button>
                                    <button type="button" class="ch-btn ch-btn--primary" id="btnGuardar">Agregar</button>
                                </div>
                            </div>
                        </div>
                    </aside>
                </section>
            </div>
        </<?php echo $isAgregarHorarioPage ? 'section' : 'div'; ?>>
    </main>
</div>

<script>
window.CALCULO_HORA_CONFIG = {
    anoActual: <?php echo $anoActual; ?>,
    defaultColegioId: <?php echo $isSuperAdmin ? ($colegioVistaId === null ? 'null' : (int)$colegioVistaId) : ($defaultColegioId === null ? 'null' : (int)$defaultColegioId); ?>,
    defaultCcostoId: 0,
    isSuperAdmin: <?php echo $isSuperAdmin ? 'true' : 'false'; ?>,
    initialFilter: <?php echo json_encode($filtroActual, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>,
    totalSinHorario: <?php echo (int)$totalSinHorario; ?>,
    dias: <?php echo json_encode($dias, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>,
    colegios: <?php echo json_encode($colegios, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>,
    ccostos: <?php echo json_encode($ccostos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>,
    cargos: <?php echo json_encode($cargos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>,
    nacionalidades: <?php echo json_encode($nacionalidades, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>,
    sexos: <?php echo json_encode($sexos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>,
    globalView: <?php echo $isSuperAdmin ? 'true' : 'false'; ?>,
    inlineEditor: <?php echo $isAgregarHorarioPage ? 'true' : 'false'; ?>
};
window.DIAS_LV = <?php echo json_encode(array_map(function ($dia) {
    return array('label' => $dia['label'], 'prefix' => $dia['code']);
}, $dias), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
</script>
<script src="../sistema_version_5/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.sheetjs.com/xlsx-latest/package/dist/xlsx.full.min.js"></script>
<script src="js/funciones.js"></script>
<script src="js/horas_cronologicas.js"></script>
<script src="js/button.js"></script>
<script src="js/tabla_dinamicas.js"></script>
<script src="js/calculo_hora.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var scheduleBody = document.getElementById('scheduleBody');
    if (scheduleBody) {
        scheduleBody.id = 'tbodyHorario';
    }
    if (typeof window.bindRecalculoHorario === 'function') {
        window.bindRecalculoHorario({ tbodySelector: '#tbodyHorario', dayPrefixes: (window.DIAS_LV || []).map(function (d) { return d.prefix; }) });
    }
    if (typeof window.bindColacionFija === 'function') {
        window.bindColacionFija();
    }
});
</script>
</body>
</html>
