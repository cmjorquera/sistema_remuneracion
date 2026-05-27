<?php

session_start();
require_once __DIR__ . '/../class/mysql.php';
require_once __DIR__ . '/../class/funciones.php';
require_once __DIR__ . '/class/datosPresupuesto.php';
$fn = new DatoPresupuesto();   // <-- sin parámetros
$optsTipoCoordAttr  = $fn->get_tipo_coordinador_options_attr();
$optsCicloAttr      = $fn->get_nivel_educativo_options_attr(); //
$cabeceras          = $fn->get_cabeceras_distribucion();  // array de cabeceras
$optsDeptosAttr     = $fn->get_departamentos_options_attr();

$totalColumnasEsperadasDistribucion = 56;
if (!is_array($cabeceras)) {
    $cabeceras = [];
}

$cabeceras = array_values($cabeceras);
$totalCabecerasActual = count($cabeceras);

if ($totalCabecerasActual > $totalColumnasEsperadasDistribucion) {
    $cabeceras = array_slice($cabeceras, 0, $totalColumnasEsperadasDistribucion);
} elseif ($totalCabecerasActual < $totalColumnasEsperadasDistribucion) {
    for ($i = $totalCabecerasActual; $i < $totalColumnasEsperadasDistribucion; $i++) {
        $cabeceras[] = [
            'id' => 'auto_' . $i,
            'nombre' => '',
            'descripcion' => '',
            'titulo' => '',
            'grupo' => '',
            'orden' => $i + 1
        ];
    }
}

$totalColumnasTabla = max(count($cabeceras), 1);




// ============================
// Parámetros base
// ============================
$db = new MySQL("personal", "", "");

$ano        = (int) date('Y');
$idColegio = isset($_SESSION["id_colegio"]) ? (int)$_SESSION["id_colegio"] : 0;
$vigente   = (isset($_SESSION["vigente"]) && $_SESSION["vigente"] === 'si') ? 'si' : '1';
$id_ccosto  = isset($_GET['id_ccosto']) ? (int)$_GET['id_ccosto'] : 0;
$sexoColegio = 0;
if ($idColegio > 0) {
    $qSexoColegio = $db->consulta("SELECT sexo FROM colegio WHERE id_colegio = $idColegio LIMIT 1");
    if ($qSexoColegio && ($rowSexoColegio = $db->fetch_array($qSexoColegio))) {
        $sexoColegio = (int)$rowSexoColegio['sexo'];
    }
}
$editaPorValorHora = ($sexoColegio === 1); // 1 = hombres
$editaPorSueldo    = !$editaPorValorHora;  // 2 = mujeres
// ============================
// Consulta con agregaciones
// ============================
$sql = "
SELECT 
    f.run,
    f.nombre,
    f.ape_paterno,
    f.ape_materno,
    f.id_funcionario,
    COALESCE(f.es_provisorio, 0) AS es_provisorio_funcionario,

    cd.asignatura_1  AS id_asig1,
    cd.asignatura_2  AS id_asig2,
    cd.asignatura_3  AS id_asig3,
    cd.electivo_depto AS id_electivo,
    cd.id_tipo_coordinador,
    cd.id_nivel_educativo,
    cd.prof_jefe,
    cd.jefe_departamento,
    cd.coordinador,
    tc.nombre AS tipo_coordinador,
    ne.nom_nivel_educativo AS ciclo,
    cd.horas_total,

    d1.nombre_corto  AS nom_asig1,
    d2.nombre_corto  AS nom_asig2,
    d3.nombre_corto  AS nom_asig3,
    d4.nombre_corto  AS nom_electivo,

    hld.hl_asig1,
    hld.hl_asig2,
    hld.hl_asig3,
    hld.hl_electiva,
    hld.hl_acomp_coach,
    hld.hl_form_asamblea,
    hld.hl_turno_lectura AS hl_turno_lectura,

    hld.hl_total,
    
    hnl.planificacion,
    hnl.jefatura_curso,
    hnl.tutoria,
    hnl.perfeccionamiento_martes,
    hnl.academia_contrato,
    hnl.extra_programaticas,
    hnl.laboratorio,
    hnl.encargado_epc,
    hnl.turno_almuerzo,
    hnl.turno_patio,
    hnl.turno_entrada_salida,
    hnl.otras_horas,
    hnl.descripcion_otras,
    hnl.total AS hnl_total,
    
    htp.coordinacion,
    htp.jefe_departamento           AS htp_jefe_departamento,
    htp.encargado_utp,
    htp.otras_horas                 AS htp_otras_horas,
    htp.descripcion_otras           AS htp_desc_otras,
    htp.total                       AS htp_total,
    ond.horas                        AS ond_horas,
    ond.descripcion                  AS ond_desc,
    ond.total_horas_no_docentes      AS ond_total_no_docentes,
    bfa.htotal,    
    cct.sueldo,
    CASE WHEN cd.id_funcionario  IS NULL THEN 0 ELSE 1 END AS has_cd,
    CASE WHEN hld.id_funcionario IS NULL THEN 0 ELSE 1 END AS has_hld,
    CASE WHEN hnl.id_funcionario IS NULL THEN 0 ELSE 1 END AS has_hnl,
    CASE WHEN htp.id_funcionario IS NULL THEN 0 ELSE 1 END AS has_htp,
    CASE WHEN ond.id_funcionario IS NULL THEN 0 ELSE 1 END AS has_ond
FROM funcionario f
INNER JOIN funcionario_colegio fc 
    ON f.id_funcionario = fc.id_funcionario    
       
LEFT JOIN funcionario_contrato cct
      ON cct.id_funcionario = f.id_funcionario
     AND cct.id_colegio     = fc.id_colegio

LEFT JOIN ccosto cc
      ON cc.id_ccosto = cct.id_ccosto
    
    
LEFT JOIN clasificacion_docente cd 
    ON cd.id_funcionario = f.id_funcionario 
   AND cd.id_colegio    = fc.id_colegio
   AND cd.ano           = $ano     
   
LEFT JOIN horas_lectivas_docente hld
    ON hld.id_funcionario = f.id_funcionario
   AND hld.id_colegio     = fc.id_colegio
   AND hld.ano            = $ano
   
LEFT JOIN horas_no_lectivas_docente hnl
  ON hnl.id_funcionario = f.id_funcionario
 AND hnl.id_colegio    = fc.id_colegio
    AND hnl.ano = $ano


LEFT JOIN horas_tecnico_pedagogicas_docente htp
  ON htp.id_funcionario = f.id_funcionario
 AND htp.id_colegio     = fc.id_colegio
 AND htp.ano            = $ano


LEFT JOIN horas_no_docentes_docente ond
  ON ond.id_funcionario = f.id_funcionario
 AND ond.id_colegio    = fc.id_colegio
 AND ond.ano           = $ano



LEFT JOIN funcionario_anexo bfa
    ON bfa.id_funcionario = f.id_funcionario
   AND bfa.id_colegio     = fc.id_colegio
   AND bfa.ano            = $ano


LEFT JOIN departamentos     d1 ON cd.asignatura_1   = d1.id
LEFT JOIN departamentos     d2 ON cd.asignatura_2   = d2.id
LEFT JOIN departamentos     d3 ON cd.asignatura_3   = d3.id
LEFT JOIN departamentos     d4 ON cd.electivo_depto = d4.id
LEFT JOIN tipo_coordinador  tc ON cd.id_tipo_coordinador = tc.id
LEFT JOIN nivel_educativo   ne ON cd.id_nivel_educativo  = ne.id_nivel_educativo

WHERE fc.id_colegio = $idColegio
  AND (fc.vigente = 'si' OR COALESCE(fc.es_provisorio, 0) = 1)
  AND cd.id_funcionario IS NOT NULL
";
// echo $sql;

// Solo se aplica filtro por centro de costo si viene seleccionado explícitamente.
if ($id_ccosto > 0) {
    $sql .= " AND cct.id_ccosto = {$id_ccosto}";
}
$sql .= "
ORDER BY
    CASE
        WHEN COALESCE(f.es_provisorio, 0) = 1
          OR f.run LIKE 'PRO_%'
          OR f.run REGEXP '^P[0-9]'
        THEN 1 ELSE 0
    END ASC,
    f.ape_paterno ASC,
    f.ape_materno ASC,
    f.nombre ASC
";
// echo $sql;
// die();
$consulta = $db->consulta($sql);

// ============================
// Helpers de formateo
// ============================
function toFloatNorm($v) {
  if ($v === null || $v === '') return null;
  if (is_numeric($v)) return (float)$v;
  // "12.345,67" -> 12345.67
  $v = str_replace(['.', ','], ['', '.'], $v);
  return is_numeric($v) ? (float)$v : null;
}
function nf2($v) {
  $f = toFloatNorm($v);
  return ($f === null) ? '' : number_format($f, 2, ',', '.');
}
function tb_sin_info_html() {
  return '';
}
   // ===== Helpers compatibles con PHP < 7 =====
if (!function_exists('tb_get')) {
        function tb_get($arr, $key, $default = '') {
        return (isset($arr[$key]) ? $arr[$key] : $default);
    }
}
if (!function_exists('tb_time_to_hours')) {
    function tb_time_to_hours($hhmmss) {
    if (!$hhmmss || !is_string($hhmmss)) return 0.0;
    $p = explode(':', $hhmmss);
    $h = isset($p[0]) ? (int)$p[0] : 0;
    $m = isset($p[1]) ? (int)$p[1] : 0;
    $s = isset($p[2]) ? (int)$p[2] : 0;
    return $h + ($m/60) + ($s/3600);
}
}
if (!function_exists('tb_fmt2')) {
function tb_fmt2($n){ return number_format((float)$n, 2, ',', '.'); }
function tb_factor_planificacion($db, $idColegio, $ano, $idAsignatura) {
    $idColegio = (int)$idColegio;
    $ano = (int)$ano;
    $idAsignatura = (int)$idAsignatura;
    if ($idColegio <= 0 || $ano <= 0 || $idAsignatura <= 0) {
        return 0.0;
    }

    $sql = "
        SELECT h_planificacion
        FROM calculo_planificacion
        WHERE id_colegio = $idColegio
          AND ano = $ano
          AND id_asignatura = $idAsignatura
        LIMIT 1
    ";
    $res = $db->consulta($sql);
    if ($res && $db->num_rows($res) > 0) {
        $row = $db->fetch_array($res);
        return is_numeric($row['h_planificacion']) ? (float)$row['h_planificacion'] : 0.0;
    }
    return 0.0;
}
function tb_factor_formacion_asamblea_planificacion($db, $ano) {
    $ano = (int)$ano;
    if ($ano <= 0) {
        return 0.5;
    }

    $sql = "
        SELECT valor
        FROM calculo_factor_planificacion
        WHERE ano = $ano
        LIMIT 1
    ";
    $res = $db->consulta($sql);
    if ($res && $db->num_rows($res) > 0) {
        $row = $db->fetch_array($res);
        if (isset($row['valor']) && is_numeric($row['valor'])) {
            return (float)$row['valor'];
        }
    }
    return 0.5;
}
function tb_valor_perfeccionamiento_martes($db, $idColegio, $ano, $idAsignatura) {
    $idColegio = (int)$idColegio;
    $ano = (int)$ano;
    if ($idColegio <= 0 || $ano <= 0) {
        return 0.0;
    }

    $sql = "
        SELECT valor_perfeccionamiento_martes
        FROM calculo_perfeccionamiento_martes
        WHERE id_colegio = $idColegio
          AND ano = $ano
        LIMIT 1
    ";
    $res = $db->consulta($sql);
    if ($res && $db->num_rows($res) > 0) {
        $row = $db->fetch_array($res);
        return is_numeric($row['valor_perfeccionamiento_martes']) ? (float)$row['valor_perfeccionamiento_martes'] : 0.0;
    }
    return 0.0;
}

function tb_guardar_turno_lectura($db, $idFuncionario, $idColegio, $ano, $valor) {
    $idFuncionario = (int)$idFuncionario;
    $idColegio = (int)$idColegio;
    $ano = (int)$ano;
    $valor = (float)$valor;

    if ($idFuncionario <= 0 || $idColegio <= 0 || $ano <= 0) {
        return false;
    }

    $sqlCheck = "
        SELECT id
        FROM horas_lectivas_docente
        WHERE id_funcionario = $idFuncionario
          AND id_colegio = $idColegio
          AND ano = $ano
        LIMIT 1
    ";
    $resCheck = $db->consulta($sqlCheck);
    $existe = ($resCheck && $db->num_rows($resCheck) > 0);

    if ($existe) {
        $sql = "
            UPDATE horas_lectivas_docente
            SET hl_turno_lectura = $valor
            WHERE id_funcionario = $idFuncionario
              AND id_colegio = $idColegio
              AND ano = $ano
            LIMIT 1
        ";
    } else {
        $sql = "
            INSERT INTO horas_lectivas_docente (id_funcionario, id_colegio, ano, hl_turno_lectura)
            VALUES ($idFuncionario, $idColegio, $ano, $valor)
        ";
    }

    return (bool)$db->consulta($sql);
}

function tb_upsert_campos_numericos($db, $tabla, $idFuncionario, $idColegio, $ano, $campos) {
    $idFuncionario = (int)$idFuncionario;
    $idColegio = (int)$idColegio;
    $ano = (int)$ano;

    if ($idFuncionario <= 0 || $idColegio <= 0 || $ano <= 0 || !is_array($campos) || empty($campos)) {
        return false;
    }

    $sqlCheck = "
        SELECT id
        FROM {$tabla}
        WHERE id_funcionario = $idFuncionario
          AND id_colegio = $idColegio
          AND ano = $ano
        LIMIT 1
    ";
    $resCheck = $db->consulta($sqlCheck);
    $existe = ($resCheck && $db->num_rows($resCheck) > 0);

    $set = array();
    $columnas = array('id_funcionario', 'id_colegio', 'ano');
    $valores = array($idFuncionario, $idColegio, $ano);

    foreach ($campos as $campo => $valor) {
        $valorSql = number_format((float)$valor, 2, '.', '');
        $set[] = "{$campo} = {$valorSql}";
        $columnas[] = $campo;
        $valores[] = $valorSql;
    }

    if ($existe) {
        $sql = "
            UPDATE {$tabla}
            SET " . implode(', ', $set) . "
            WHERE id_funcionario = $idFuncionario
              AND id_colegio = $idColegio
              AND ano = $ano
            LIMIT 1
        ";
    } else {
        $sql = "
            INSERT INTO {$tabla} (" . implode(', ', $columnas) . ")
            VALUES (" . implode(', ', $valores) . ")
        ";
    }

    return (bool)$db->consulta($sql);
}

function tb_persistir_calculos_presupuesto($db, $idFuncionario, $idColegio, $ano, $valores) {
    if (!is_array($valores)) {
        return false;
    }

    // Persistimos los cálculos efectivos para que la BD quede sincronizada con lo que se muestra en pantalla.
    tb_upsert_campos_numericos($db, 'horas_lectivas_docente', $idFuncionario, $idColegio, $ano, array(
        'hl_form_asamblea' => isset($valores['hl_form_asamblea']) ? $valores['hl_form_asamblea'] : 0,
        'hl_turno_lectura' => isset($valores['hl_turno_lectura']) ? $valores['hl_turno_lectura'] : 0,
        'hl_total' => isset($valores['hl_total']) ? $valores['hl_total'] : 0
    ));

    tb_upsert_campos_numericos($db, 'horas_no_lectivas_docente', $idFuncionario, $idColegio, $ano, array(
        'planificacion' => isset($valores['planificacion']) ? $valores['planificacion'] : 0,
        'jefatura_curso' => isset($valores['jefatura_curso']) ? $valores['jefatura_curso'] : 0,
        'tutoria' => isset($valores['tutoria']) ? $valores['tutoria'] : 0,
        'perfeccionamiento_martes' => isset($valores['perfeccionamiento_martes']) ? $valores['perfeccionamiento_martes'] : 0,
        'total' => isset($valores['hnl_total']) ? $valores['hnl_total'] : 0
    ));

    tb_upsert_campos_numericos($db, 'horas_tecnico_pedagogicas_docente', $idFuncionario, $idColegio, $ano, array(
        'total' => isset($valores['htp_total']) ? $valores['htp_total'] : 0
    ));

    tb_upsert_campos_numericos($db, 'horas_no_docentes_docente', $idFuncionario, $idColegio, $ano, array(
        'total_horas_no_docentes' => isset($valores['ond_total_no_docentes']) ? $valores['ond_total_no_docentes'] : 0
    ));

    tb_upsert_campos_numericos($db, 'resumen_distribucion_docente', $idFuncionario, $idColegio, $ano, array(
        'horas_contrato' => isset($valores['horas_contrato']) ? $valores['horas_contrato'] : 0,
        'horas_lectivas_total' => isset($valores['hl_total']) ? $valores['hl_total'] : 0,
        'horas_no_docentes_total' => isset($valores['ond_total_no_docentes']) ? $valores['ond_total_no_docentes'] : 0,
        'horas_tecnico_pedagogicas_total' => isset($valores['htp_total']) ? $valores['htp_total'] : 0,
        'total_horas_distribuidas' => isset($valores['total_distribuidas']) ? $valores['total_distribuidas'] : 0,
        'diferencia_con_ht' => isset($valores['diferencia_con_ht']) ? $valores['diferencia_con_ht'] : 0,
        'jornada_cronologica' => isset($valores['jornada_cronologica']) ? $valores['jornada_cronologica'] : 0
    ));

    return true;
}

function tb_resolver_perfeccionamiento_martes($db, $idColegio, $ano, $valorGuardado) {
    $valorNorm = tb_numero_decimal_perfeccionamiento($valorGuardado);
    if ($valorNorm !== null) {
        return (float)$valorNorm;
    }

    return tb_valor_perfeccionamiento_martes($db, $idColegio, $ano, 0);
}

function tb_tiene_perfeccionamiento_martes_guardado($valorGuardado) {
    $valorNorm = tb_numero_decimal_perfeccionamiento($valorGuardado);
    return ($valorNorm !== null);
}

function tb_numero_decimal_perfeccionamiento($valor) {
    if ($valor === null || $valor === '') {
        return null;
    }

    $valor = trim((string)$valor);
    if ($valor === '') {
        return null;
    }

    if (strpos($valor, ',') !== false && strpos($valor, '.') !== false) {
        $valor = str_replace('.', '', $valor);
        $valor = str_replace(',', '.', $valor);
    } else {
        $valor = str_replace(',', '.', $valor);
    }

    return is_numeric($valor) ? (float)$valor : null;
}
}
if (!function_exists('tb_up')) {
    function tb_up($t){
    if ($t === null) return '';
    return function_exists('mb_strtoupper')
    ? mb_strtoupper(trim($t), 'UTF-8'): strtoupper(trim($t));}
}
        
?>
<!doctype html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Distribución Docentes</title>
    <!-- Estilos de DataTables -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" type="text/css" href="../css/modulo_layout.css">
    <link rel="stylesheet" type="text/css" href="../css/presupuesto.css?v=<?= filemtime(__DIR__ . '/../css/presupuesto.css') ?>">
    <link rel="stylesheet" type="text/css" href="../css/modales.css">
    <link rel="stylesheet" type="text/css" href="../css/buton.css">
    <link rel="stylesheet" type="text/css" href="../css/cargandoDatos.css">
    <link rel="stylesheet" type="text/css" href="../css/presupuestos.css?v=<?= filemtime(__DIR__ . '/../css/presupuestos.css') ?>">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.2/css/buttons.dataTables.min.css">
</head>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/jszip@3.10.1/dist/jszip.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>


<body class="modulo-presupuesto-body">
        <?php include(__DIR__ . '/../include/pantallaCargando.php'); ?>

    <main class="modulo-page-wrap pt-3">
        <div class="modulo-shell">
            <div class="modulo-shell-inner">
                <section class="dist-hero">
                    <div>
                        <div class="dist-hero__eyebrow">Presupuesto333333 Docente</div>
                        <h1 class="dist-hero__title">Distribución Docentes</h1>
                    </div>
                    <div class="dist-hero__actions">
                        <button class="icon-btn" title="Información de la vista" onclick="mostrarAyudaTabla()">
                            <i class="bi bi-info-circle"></i>
                        </button>
                        <button class="icon-btn" title="Descargar (Excel)" onclick="exportarFuncionarios(<?php echo (int)$idColegio; ?>)">
                            <i class="bi bi-arrow-down-circle-fill"></i>
                        </button>
                        <button class="icon-btn" title="Recorrido guiado" onclick="accionTerciaria()">
                            <i class="bi bi-signpost-2-fill"></i>
                        </button>
                    </div>
                </section>
                <div class="tabla-scroll table-container">
        <table id="tablaDistribucion"
            data-empty-msg="<?php echo htmlspecialchars('Sin datos cargados para este colegio en el año '.(int)$ano.'.', ENT_QUOTES, 'UTF-8'); ?>"
            class="tabla-distribucion tabla_lista wide table table-striped table-bordered tabla-presupuesto">
            <thead>
                <?php


                // ===== FILA SUPERIOR DE GRUPOS =====
                echo '<tr class="titlista-grupo">';

                $currGrupo = null;
                $currCount = 0;

                foreach ($cabeceras as $row) {
                    $g = isset($row['grupo']) ? $row['grupo'] : null;
                    if (is_string($g)) $g = trim($g);

                    // Primer elemento
                    if ($currGrupo === null && $currCount === 0) {
                        $currGrupo = $g;
                        $currCount = 1;
                        continue;
                    }

                    // Si grupo igual, acumula
                    if ($g === $currGrupo) {
                        $currCount++;
                    } else {
                        // Imprime bloque anterior
                        if ($currGrupo === '' || $currGrupo === null) {
                            echo '<th colspan="'.$currCount.'" class="th-azul"></th>';
                        } else {
                            $label = str_replace('_', ' ', (string)$currGrupo);
                            echo '<th colspan="'.$currCount.'" class="text-center fw-bold th-azul-dark">'
                                . htmlspecialchars($label, ENT_QUOTES, 'UTF-8')
                                . '</th>';
                        }

                        // Resetea al nuevo grupo
                        $currGrupo = $g;
                        $currCount = 1;
                    }
                }

                // Imprime último bloque
                if ($currCount > 0) {
                    if ($currGrupo === '' || $currGrupo === null) {
                        echo '<th colspan="'.$currCount.'" class="th-azul"></th>';
                    } else {
                        $label = str_replace('_', ' ', (string)$currGrupo);
                        echo '<th colspan="'.$currCount.'" class="text-center fw-bold th-azul-dark">'
                            . htmlspecialchars($label, ENT_QUOTES, 'UTF-8')
                            . '</th>';
                    }
                }

                echo '</tr>';

        ?>

  <?php
// ===== FILA INFERIOR: CABECERAS (TU CÓDIGO ORIGINAL) =====
echo '<tr class="titlista">';
$colIndex = 0;
foreach ($cabeceras as $row) {
    $colIndex++;

    $nombre = $row['nombre'];
    $desc   = trim((string)$row['descripcion']);
    $titulo = trim((string)$row['titulo']);

    $extraClass = '';
    if ($colIndex === 1) $extraClass = ' sticky-col sticky-col-1';
    if ($colIndex === 2) $extraClass = ' sticky-col sticky-col-2';
    if ($colIndex === 3) $extraClass = ' sticky-col sticky-col-3';

    echo '<th class="txtlink th-azul'.$extraClass.'" scope="col">';
    echo '<span class="me-1">'.$nombre.'</span>';

    if ($desc !== '') {
        $descAttr = htmlspecialchars($desc, ENT_QUOTES, 'UTF-8');
        $nameAttr = htmlspecialchars($titulo, ENT_QUOTES, 'UTF-8');

        echo '<button type="button"
            class="btn btn-sm p-0 ms-1 text-white th-info-btn"
            data-title="'.$nameAttr.'"
            data-desc="'.$descAttr.'"
            aria-label="Info">
            <i class="bi bi-info-circle"></i>
        </button>';
    }

    echo '</th>';
}
echo '</tr>';
?>

            </thead>



            <tbody>
                <?php
                $totalColumnasTabla = isset($cabeceras) && is_array($cabeceras) ? count($cabeceras) : 1;
                 
                  
                // ===== Validación del resultset =====
                if (!isset($db)) {
                // DataTables requiere el mismo número de columnas por fila.
                } elseif (!isset($consulta) || !$consulta) {
                // Para el estado vacío usamos el mensaje nativo de DataTables.
                } else {
                $i = 1;
                $contador = 1;
                $hayRegistrosDistribucion = false;
                while ($row = $db->fetch_array($consulta)):
                    $hayRegistrosDistribucion = true;
                
                    // Campos seguros (sin ??)
                    $rut    = (string) tb_get($row, 'run', '');
                    $nombre_completo_sel = tb_get($row, 'nombre_completo', '');
                    if ($nombre_completo_sel !== '') {
                    $nombre = $nombre_completo_sel;
                    } else {
                    $ap = tb_get($row, 'ape_paterno', '');
                    $am = tb_get($row, 'ape_materno', '');
                    $np = tb_get($row, 'nom_pila', '');
                    $nombre = tb_up($ap.' '.$am.' '.$np);
                    }
                
                    $ccosto = (string) (tb_get($row, 'nom_ccosto', '') !== '' ? tb_get($row, 'nom_ccosto', '') : tb_get($row, 'ccosto', ''));
                
                    // Totales (numéricos)
                    $hl  = is_numeric(tb_get($row, 'hl_total',  null)) ? (float)$row['hl_total']  : 0.0;
                    $hnl = is_numeric(tb_get($row, 'hnl_total', null)) ? (float)$row['hnl_total'] : 0.0;
                    $htp = is_numeric(tb_get($row, 'htp_total', null)) ? (float)$row['htp_total'] : 0.0;
                    $ond = is_numeric(tb_get($row, 'ond_horas', null)) ? (float)$row['ond_horas'] : 0.0;
                
                    $total_distribuidas = $hl + $hnl + $htp + $ond;
                
                    // HT contrato
                    $htotal_time  = (string) tb_get($row, 'htotal', '00:00:00');
                    $htotal_hours = tb_time_to_hours($htotal_time);
                
                    $diff = $htotal_hours - $total_distribuidas;
                
                    // Estilo diferencia
                    if (abs($diff) < 0.005) {
                    $diffStyle = 'color:#198754;font-weight:600;';   // ok
                    } elseif ($diff < 0) {
                    $diffStyle = 'color:#dc3545;font-weight:600;';   // excedido
                    } else {
                    $diffStyle = 'color:#0d6efd;font-weight:600;';   // faltan horas
                    }
                ?>
                <?php
                    // ======================
                    // Variables base (seguras)
                    // ======================
                    $idCabezera     = isset($row['id']) ? (string)$row['id'] : '';   
                    $rut            = isset($row['run']) ? (string)$row['run'] : '';            
                    $ap             = isset($row['ape_paterno']) ? $row['ape_paterno'] : '';
                    $am             = isset($row['ape_materno']) ? $row['ape_materno'] : '';
                    $np             = isset($row['nombre'])      ? $row['nombre']      : '';
                    $nombre         = (function_exists('mb_strtoupper')? mb_strtoupper(trim($ap.' '.$am.' '.$np), 'UTF-8'): strtoupper(trim($ap.' '.$am.' '.$np)));                    
                    $asig1          = isset($row['nom_asig1']) ? $row['nom_asig1'] : '';
                    $asig2          = isset($row['nom_asig2']) ? $row['nom_asig2'] : '';
                    $asig3          = isset($row['nom_asig3']) ? $row['nom_asig3'] : '';
                    $electivo       = isset($row['nom_electivo']) ? $row['nom_electivo'] : '';
                    
                    // Totales por categoría
                    $hl  = (isset($row['hl_total'])  && is_numeric($row['hl_total']))  ? (float)$row['hl_total']  : 0.0;
                    $hnl = (isset($row['hnl_total']) && is_numeric($row['hnl_total'])) ? (float)$row['hnl_total'] : 0.0;
                    $htp = (isset($row['htp_total']) && is_numeric($row['htp_total'])) ? (float)$row['htp_total'] : 0.0;
                    $ond = (isset($row['ond_horas']) && is_numeric($row['ond_horas'])) ? (float)$row['ond_horas'] : 0.0;
                    
                    $total_distribuidas = $hl + $hnl + $htp + $ond;                    
                    // Horas de contrato (tu Excel usa `horas_total` como referencia)
                    $horasContrato = (isset($row['horas_total']) && is_numeric($row['horas_total'])) ? (float)$row['horas_total'] : 0.0;
                    
                    // Diferencia contrato - distribuidas
                    $diff = $horasContrato - $total_distribuidas;
                    
                    $diffStyle = (abs($diff) < 0.005)
                    ? 'color:#198754;font-weight:600;'
                    : ($diff < 0 ? 'color:#dc3545;font-weight:600;' : 'color:#0d6efd;font-weight:600;');
                  
                    
                    /* Tipo coordinador (id : label) */
                    $idTipoCoordVal = !empty($row['id_tipo_coordinador']) ? (int)$row['id_tipo_coordinador'] : '';
                    $tipoCoordLabel = isset($row['tipo_coordinador']) ? (string)$row['tipo_coordinador'] : '';
                    $tieneTipoCoord = (bool)preg_match('/\S/', $tipoCoordLabel);
                    
                    /* Ciclo (id : label) */
                    $idCicloVal     = !empty($row['id_nivel_educativo']) ? (int)$row['id_nivel_educativo'] : '';
                    $cicloLabel     = isset($row['ciclo']) ? (string)$row['ciclo'] : '';
                    $tieneCiclo     = (bool)preg_match('/\S/', $cicloLabel);
                    $idAsig1        = !empty($row['id_asig1']) ? (int)$row['id_asig1'] : '';
                    $idAsig2        = !empty($row['id_asig2']) ? (int)$row['id_asig2'] : '';
                    $idAsig3        = !empty($row['id_asig3']) ? (int)$row['id_asig3'] : '';
                    $idElectivo     = !empty($row['id_electivo']) ? (int)$row['id_electivo'] : '';
                    $profJefeRaw    = isset($row['prof_jefe']) ? (int)$row['prof_jefe'] : 0;    // 1 = si  2 = no 
                    $tieneClasificacion = !empty($row['has_cd']);
                    $tieneHorasLectivas = !empty($row['has_hld']);
                    $tieneHorasNoLectivas = !empty($row['has_hnl']);
                    $tieneHorasTecnicoPed = !empty($row['has_htp']);
                    $tieneHorasNoDocentes = !empty($row['has_ond']);
                    $sinInfoHtml = tb_sin_info_html();


                    // asignatura 1
                    $idAsig1    = !empty($row['id_asig1']) ? (int)$row['id_asig1'] : '';
                    $labelAsig1 = isset($row['nom_asig1']) ? (string)$row['nom_asig1'] : '';
                    $tieneAsig1 = (bool)preg_match('/\S/', $labelAsig1);
                    // asignatura 2
                    $idAsig2    = !empty($row['id_asig2']) ? (int)$row['id_asig2'] : '';
                    $labelAsig2 = isset($row['nom_asig2']) ? (string)$row['nom_asig2'] : '';
                    $tieneAsig2 = (bool)preg_match('/\S/', $labelAsig2);
                     // asignatura 3
                    $idAsig3    = !empty($row['id_asig3']) ? (int)$row['id_asig3'] : '';
                    $labelAsig3 = isset($row['nom_asig3']) ? (string)$row['nom_asig3'] : '';
                    $tieneAsig3 = (bool)preg_match('/\S/', $labelAsig3);
                    // ELECTIVO
                    $idElectivo    = !empty($row['id_electivo']) ? (int)$row['id_electivo'] : '';
                    $labelElectivo = isset($row['nom_electivo']) ? (string)$row['nom_electivo'] : '';
                    $tieneElectivo = (bool)preg_match('/\S/', $labelElectivo);
                    // HORAS TOTALES
                    $horasTotales = isset($row['horas_total']) ? (float)$row['horas_total'] : 0;
                    $idFunc      = (int)$row['id_funcionario'];
                    $esProvisorioFuncionario = !empty($row['es_provisorio_funcionario']) || preg_match('/^(PRO_|P[0-9])/i', trim($rut));
                    $optsBinAttr = htmlspecialchars('0:|1:X', ENT_QUOTES, 'UTF-8'); // 0 = vacío, 1 = X
                    $optsSiNoAttr = htmlspecialchars('0:no|1:si', ENT_QUOTES, 'UTF-8'); // 0 = no, 1 = si
                    // ==== PROFESOR JEFE ====
                    $profJefeRaw   = isset($row['prof_jefe']) ? (int)$row['prof_jefe'] : 2;
                    $profJefeVal   = ($profJefeRaw === 1) ? 1 : 2;
                    $profJefeLabel = !$tieneClasificacion ? $sinInfoHtml : (($profJefeRaw === 1) ? 'SI' : 'NO');

                    // Define (o reutiliza) estas opciones:
                    $optsSiNoAttr = htmlspecialchars('1:SI|2:NO', ENT_QUOTES, 'UTF-8');

                    // ==== JEFE DEPTO ====
                    $jefeDeptoRaw   = isset($row['jefe_departamento']) ? (int)$row['jefe_departamento'] : 2; // default NO
                    $jefeDeptoVal   = ($jefeDeptoRaw === 1) ? 1 : 2; // solo 1 o 2
                    $jefeDeptoLabel = !$tieneClasificacion ? $sinInfoHtml : (($jefeDeptoRaw === 1) ? 'SI' : 'NO');
                   
                    // ==== COORDINADOR ====
                    $coordRaw   = isset($row['coordinador']) ? (int)$row['coordinador'] : 2; // default NO
                    $coordVal   = ($coordRaw === 1) ? 1 : 2; // solo 1 o 2
                    $coordLabel = !$tieneClasificacion ? $sinInfoHtml : (($coordRaw === 1) ? 'SI' : 'NO');
                            
                    // ==== TIPO DE COORDIANDOR ====
                    $idTipoCoordVal = !empty($row['id_tipo_coordinador']) ? (int)$row['id_tipo_coordinador'] : '';
                    $tipoCoordLabel = isset($row['tipo_coordinador']) ? (string)$row['tipo_coordinador'] : '';
                    $tieneTipoCoord = (bool)preg_match('/\S/', $tipoCoordLabel);                            
                    // ==== CICLO ====
                    $idCicloVal = !empty($row['id_nivel_educativo']) ? (int)$row['id_nivel_educativo'] : '';
                    $cicloLabel = isset($row['ciclo']) ? (string)$row['ciclo'] : '';
                    $tieneCiclo = (bool)preg_match('/\S/', $cicloLabel);                  
                ?>

                <!--************************************************************************************************************************************************************************************-->
                <!--****************************************************************************************************************************************************************************************-->
                <!--******************************************************CLASIFICACION DOCENTE (1)**************************************************************************************************************-->
                <!--****************************************************************************************************************************************************************************************-->
                <tr class="fila-docente <?= $esProvisorioFuncionario ? 'fila-provisoria' : ''; ?>" data-colegio="<?= (int)$idColegio; ?>" data-ano="<?= (int)$ano; ?>"
                    data-provisorio="<?= $esProvisorioFuncionario ? '1' : '0'; ?>"
                    data-asig1-label="<?= $labelAsig1; ?>" data-asig2-label="<?= $labelAsig2; ?>"
                    data-asig3-label="<?= $labelAsig3; ?>" data-electivo-label="<?= $labelElectivo ; ?>">
                    <td class="sticky-col sticky-col-1 dt-row-number">
                        <?php echo $contador ++  ?>
                    </td>
                    <!-- RUN -->
                    <td class="sticky-col sticky-col-2" data-id="<?php echo (int)$row['id_funcionario']; ?>"
                        data-table="funcionario" data-field="run" data-type="text">
                        <a href="../tab.php?grupo=funcionario&activo=1&id=<?php echo (int)$row['id_funcionario']; ?>"
                           class="<?= $esProvisorioFuncionario ? 'run-provisorio-link' : 'link-primary fw-semibold'; ?>"
                           title="Ver archivo del funcionario">
                            <?php echo htmlspecialchars($rut, ENT_QUOTES, 'UTF-8'); ?>
                        </a>
                    </td>
                    <!-- NOMBRE COMPLETO -->
                    <td class="sticky-col sticky-col-3" data-id="<?php echo (int)$row['id_funcionario']; ?>"
                        data-table="funcionario" data-field="nombre" data-type="text">
                        <?php echo htmlspecialchars($nombre, ENT_QUOTES, 'UTF-8'); ?>
                    </td>
                    <!-- ASIGNATURA 1 -->
                    <td class="editable" data-id="<?php echo (int)$row['id_funcionario']; ?>"
                        data-table="clasificacion_docente" data-field="asignatura_1" data-type="select"
                        data-slot="asig1" data-label="Asignatura Principal"
                        data-options="<?php echo $optsDeptosAttr; ?>"
                        data-value="<?php echo htmlspecialchars($idAsig1, ENT_QUOTES, 'UTF-8'); ?>"
                        data-colegio="<?php echo (int)$idColegio; ?>" data-ano="<?php echo (int)$ano; ?>">
                        <?php if (!$tieneClasificacion): ?>
                        <?= $sinInfoHtml; ?>
                        <?php elseif ($tieneAsig1): ?>
                        <?php echo htmlspecialchars($labelAsig1, ENT_QUOTES, 'UTF-8'); ?>
                        <?php else: ?>
                        <span class="pres-sin-info">——</span>
                        <?php endif; ?>
                    </td>
                    <!-- ASIGNATURA 2 -->
                    <td class="editable" data-id="<?php echo (int)$row['id_funcionario']; ?>"
                        data-table="clasificacion_docente" data-field="asignatura_2"
                        data-label="Asignatura  Secundario" data-type="select" data-slot="asig2"
                        data-options="<?php echo $optsDeptosAttr; ?>" data-value="<?php echo $idAsig2; ?>"
                        data-colegio="<?php echo (int)$idColegio; ?>" data-ano="<?php echo $ano; ?>">
                        <?php if (!$tieneClasificacion): ?>
                        <?= $sinInfoHtml; ?>
                        <?php elseif ($tieneAsig2): ?>
                        <?php echo htmlspecialchars($labelAsig2, ENT_QUOTES, 'UTF-8'); ?>
                        <?php else: ?>
                        <span class="pres-sin-info">——</span>
                        <?php endif; ?>
                    </td>
                    <!-- ASIGNATURA 3 -->
                    <td class="editable" data-id="<?php echo (int)$row['id_funcionario']; ?>"
                        data-table="clasificacion_docente" data-field="asignatura_3" data-type="select"
                        data-slot="asig3" data-label="Asignatura Terciario"
                        data-options="<?php echo $optsDeptosAttr; ?>" data-value="<?php echo $idAsig3; ?>"
                        data-colegio="<?php echo (int)$idColegio; ?>" data-ano="<?php echo $ano; ?>">
                        <?php if (!$tieneClasificacion): ?>
                        <?= $sinInfoHtml; ?>
                        <?php elseif ($tieneAsig3): ?>
                        <?php echo htmlspecialchars($labelAsig3, ENT_QUOTES, 'UTF-8'); ?>
                        <?php else: ?>
                        <span class="pres-sin-info">——</span>
                        <?php endif; ?>
                    </td>
                    <!-- ELECTIVO DEPARTAMENTO -->
                    <td class="editable" data-id="<?php echo (int)$row['id_funcionario']; ?>"
                        data-table="clasificacion_docente" data-field="electivo_depto" data-type="select"
                        data-slot="electivo" data-label="Departamento Electivo"
                        data-options="<?php echo $optsDeptosAttr; ?>" data-value="<?php echo $idElectivo; ?>"
                        data-colegio="<?php echo (int)$idColegio; ?>" data-ano="<?php echo $ano; ?>">
                        <?php if (!$tieneClasificacion): ?>
                        <?= $sinInfoHtml; ?>
                        <?php elseif ($tieneElectivo): ?>
                        <?php echo htmlspecialchars($labelElectivo, ENT_QUOTES, 'UTF-8'); ?>
                        <?php else: ?>
                        <span class="pres-sin-info">——</span>
                        <?php endif; ?>
                    </td>
                    <!-- PROFESOR JEFE (si / no) -->
                    <td class="editable" data-type="select" data-table="clasificacion_docente"
                        data-field="prof_jefe" data-id="<?php echo $idFunc; ?>"
                        data-colegio="<?php echo (int)$idColegio; ?>" data-ano="<?php echo (int)$ano; ?>"
                        data-options="<?php echo $optsSiNoAttr; ?>" data-value="<?php echo $profJefeVal; ?>">
                        <?php echo $profJefeLabel; ?>
                    </td>
                    <!-- JEFE DEPARTAMENTO (SI/NO -> 1/2) -->
                    <td class="editable" data-type="select" data-table="clasificacion_docente"
                        data-field="jefe_departamento" data-id="<?php echo $idFunc; ?>"
                        data-colegio="<?php echo (int)$idColegio; ?>" data-ano="<?php echo (int)$ano; ?>"
                        data-options="<?php echo $optsSiNoAttr; ?>" data-value="<?php echo $jefeDeptoVal; ?>">
                        <?php echo $jefeDeptoLabel; ?>
                    </td>
                        <!-- COORDINADOR (X / 0) -->
                    <td class="editable" data-type="select"data-table="clasificacion_docente"data-field="coordinador"
                        data-id="<?php echo $idFunc; ?>"
                        data-colegio="<?php echo (int)$idColegio; ?>"
                        data-ano="<?php echo (int)$ano; ?>"
                        data-options="<?php echo $optsSiNoAttr; ?>"
                        data-value="<?php echo $coordVal; ?>">
                        <?php echo $coordLabel; ?>
                    </td>

                    <!-- TIPO DE COORDINADOR -->
                    <td class="editable" data-type="select" data-table="clasificacion_docente"
                        data-field="id_tipo_coordinador" data-id="<?php echo $idFunc; ?>"
                        data-colegio="<?php echo (int)$idColegio; ?>" data-ano="<?php echo (int)$ano; ?>"
                        data-options="<?php echo $optsTipoCoordAttr; ?>" data-value="<?php echo $idTipoCoordVal; ?>">
                        <?php echo !$tieneClasificacion ? $sinInfoHtml : ($tieneTipoCoord ? htmlspecialchars($tipoCoordLabel) : '——'); ?>
                    </td>
                    <!-- CICLO ACADEMICO -->
                    <td class="editable" data-type="select" data-table="clasificacion_docente"
                        data-field="id_nivel_educativo" data-id="<?php echo $idFunc; ?>"
                        data-colegio="<?php echo (int)$idColegio; ?>" data-ano="<?php echo (int)$ano; ?>"
                        data-options="<?php echo $optsCicloAttr; ?>" data-value="<?php echo $idCicloVal; ?>">
                        <?php echo !$tieneClasificacion ? $sinInfoHtml : ($tieneCiclo ? htmlspecialchars($cicloLabel) : '——'); ?>
                    </td>
                    <!--********************************HORAS TOTALES*******-->
                    <td class="editable pres-td-horas-total"
                        data-type="text" data-role="horas" data-table="clasificacion_docente" data-field="horas_total"
                        data-id="<?php echo $idFunc; ?>" data-colegio="<?php echo (int)$idColegio; ?>"
                        data-ano="<?php echo (int)$ano; ?>" data-max="54.00"
                        data-value="<?php echo number_format($horasTotales, 2, '.', ''); ?>">
                        <?php echo $tieneClasificacion ? number_format($horasTotales, 2, ',', '.') : $sinInfoHtml; ?>
                    </td>


<!--****************************************************************************************************************************************************************************************-->
<!--****************************************************************************************************************************************************************************************-->
<!--******************************************************HORAS LECTIVAS (2)***************************************************************************************************************-->
<!--****************************************************************************************************************************************************************************************-->

                    <?php
                            // esto va justo aquí, dentro del while y ANTES de los <td> de horas
                            // TABLA horas_lectivas_docente
                        $idf        = (int)$row['id_funcionario'];
                        $hl1        = isset($row['hl_asig1'])        ? (float)$row['hl_asig1']          : 0;
                        $hl2        = isset($row['hl_asig2'])        ? (float)$row['hl_asig2']          : 0;
                        $hl3        = isset($row['hl_asig3'])        ? (float)$row['hl_asig3']          : 0;
                        $hlElec     = isset($row['hl_electiva'])     ? (float)$row['hl_electiva']       : 0;
                        $hlCoach    = isset($row['hl_acomp_coach'])  ? (float)$row['hl_acomp_coach']    : 0;
                        $hlForm     = isset($row['hl_form_asamblea'])? (float)$row['hl_form_asamblea']  : 0;                        
                        $hnl_lect   = isset($row['hl_turno_lectura'])   ? (float)$row['hl_turno_lectura']     : 0;
                        $hnl_perf_guardado = array_key_exists('perfeccionamiento_martes', $row) ? $row['perfeccionamiento_martes'] : null;
                        $perfMartesEfectivo = tb_resolver_perfeccionamiento_martes($db, $idColegio, $ano, $hnl_perf_guardado);
                        $hlTotal    = isset($row['hl_total'])        ? (float)$row['hl_total']          : 0;   
                    ?>
                    <!-- ASIGNATURA 1 -->
                    <td class="editable text-end <?= $tieneAsig1 ? '' : 'cell-disabled-horas' ?>" data-id="<?= $idf ?>" data-table="horas_lectivas_docente"
                        data-field="hl_asig1" data-type="text" data-role="horas" data-asig-slot="asig1"
                        data-asig-enabled="<?= $tieneAsig1 ? '1' : '0' ?>"
                        data-colegio="<?php echo (int)$idColegio; ?>" data-ano="<?php echo (int)$ano; ?>"
                        data-max="54.99" data-step="0.25" data-value="<?php echo number_format($hl1, 2, '.', ''); ?>">
                        <?php echo $tieneHorasLectivas ? number_format($hl1, 2, ',', '.') : $sinInfoHtml; ?>
                    </td>
                    <!-- ASIGNATURA 2 -->
                    <td class="editable text-end <?= $tieneAsig2 ? '' : 'cell-disabled-horas' ?>" data-id="<?= $idf ?>" data-table="horas_lectivas_docente"
                        data-field="hl_asig2" data-type="text" data-role="horas" data-asig-slot="asig2"
                        data-asig-enabled="<?= $tieneAsig2 ? '1' : '0' ?>"
                        data-colegio="<?php echo (int)$idColegio; ?>" data-ano="<?php echo (int)$ano; ?>"
                        data-max="54.99" data-step="0.25" data-value="<?php echo number_format($hl2, 2, '.', ''); ?>">
                        <?php echo $tieneHorasLectivas ? number_format($hl2, 2, ',', '.') : $sinInfoHtml; ?>
                    </td>
                    <!-- ASIGNATURA 3 -->
                    <td class="editable text-end <?= $tieneAsig3 ? '' : 'cell-disabled-horas' ?>" data-id="<?= $idf ?>" data-table="horas_lectivas_docente"
                        data-field="hl_asig3" data-type="text" data-role="horas" data-asig-slot="asig3"
                        data-asig-enabled="<?= $tieneAsig3 ? '1' : '0' ?>"
                        data-colegio="<?php echo (int)$idColegio; ?>" data-ano="<?php echo (int)$ano; ?>"
                        data-max="54.99" data-step="0.25" data-value="<?php echo number_format($hl3, 2, '.', ''); ?>">
                        <?php echo $tieneHorasLectivas ? number_format($hl3, 2, ',', '.') : $sinInfoHtml; ?>
                    </td>
                    <!-- HORAS LECTIVAS  -->
                    <td class="editable text-end <?= $tieneElectivo ? '' : 'cell-disabled-horas' ?>" data-id="<?= $idf ?>" data-table="horas_lectivas_docente"
                        data-field="hl_electiva" data-type="text" data-role="horas" data-asig-slot="electivo"
                        data-asig-enabled="<?= $tieneElectivo ? '1' : '0' ?>"
                        data-colegio="<?php echo (int)$idColegio; ?>" data-ano="<?php echo (int)$ano; ?>"
                        data-max="54.99" data-step="0.25"
                        data-value="<?php echo number_format($hlElec, 2, '.', ''); ?>">
                        <?php echo $tieneHorasLectivas ? number_format($hlElec, 2, ',', '.') : $sinInfoHtml; ?>
                    </td>
            
                    <!--*********************************************************************************CALCULOS***********************************************-->
                    <?php
                            $idAsignatura = (int)$idAsig1;                   
                            // $idAsignatura = (int)$idAsig1;
                            $calculoFormacionAsamblea = $fn->obtenerValorFormacionAsamblea($idColegio,$ano,$idAsignatura,$profJefeRaw);
                            // El total lectivo debe usar primero el valor calculado efectivo de formación/asamblea.
                            $hlTotal = (float) number_format(
                                $hl1 + $hl2 + $hl3 + $hlElec + $hlCoach + (float)$calculoFormacionAsamblea + $hnl_lect,
                                2,
                                '.',
                                ''
                            );
                    ?>

                    <!-- HORAS FORMACION ASAMBLEA  -->
                    <td class="editable text-end celda-tutoria" data-id="<?= $idf ?>"
                        data-table="horas_lectivas_docente" data-field="hl_form_asamblea" data-type="text"
                        data-role="horas" data-colegio="<?php echo (int)$idColegio; ?>"
                        data-ano="<?php echo (int)$ano; ?>" data-max="54.99" data-step="0.25"
                        data-value="<?= number_format($calculoFormacionAsamblea, 2, '.', ''); ?>">
                        <?php if (!$tieneHorasLectivas): ?>
                        <?= $sinInfoHtml; ?>
                        <?php else: ?>
                        <div class="badge bg-secondary-subtle text-dark w-100 py-2 badge-auto">
                            <i class="bi bi-calculator me-1"></i>
                            <?= number_format($calculoFormacionAsamblea, 2, ',', '.'); ?>
                            <span class="badge-auto-unit"></span>
                        </div>
                        <?php endif; ?>
                    </td>

        <!-- HL ACOPAÑAMIENTO / CO-TEACHER -->
                    <td class="editable text-end" data-id="<?= $idf ?>" data-table="horas_lectivas_docente"
                        data-field="hl_acomp_coach" data-type="text" data-role="horas"
                        data-colegio="<?php echo (int)$idColegio; ?>" data-ano="<?php echo (int)$ano; ?>"
                        data-max="54.99" data-step="0.25"
                        data-value="<?php echo number_format($hlCoach, 2, '.', ''); ?>">
                        <?php echo $tieneHorasLectivas ? number_format($hlCoach, 2, ',', '.') : $sinInfoHtml; ?>
                    </td>


                    <!-- TURNO LECTURA -->
                        <td class="editable text-end"
                            data-id="<?= $idf ?>"
                            data-table="horas_lectivas_docente"
                            data-field="hl_turno_lectura"
                            data-type="text"
                            data-role="horas"
                            data-colegio="<?= (int)$idColegio ?>"
                            data-ano="<?= (int)$ano ?>"
                            data-min="0" data-max="60"
                            data-step="0.25"
                            data-value="<?= number_format($hnl_lect, 2, '.', '') ?>">
                            <?= $tieneHorasLectivas ? number_format($hnl_lect, 2, ',', '.') : $sinInfoHtml ?>
                        </td>


                    <!-- TOTAL HORAS LECTIVAS -->
                    <td class="text-end pres-td-azul" data-id="<?= $idf ?>" data-table="horas_lectivas_docente" data-field="hl_total"
                        data-type="text" data-role="horas" data-colegio="<?php echo (int)$idColegio; ?>"
                        data-ano="<?php echo (int)$ano; ?>" data-max="60" data-step="0.25"
                        data-value="<?php echo number_format($hlTotal, 2, '.', ''); ?>"
                        title="Ver detalle del cálculo">
                        <?php echo $tieneHorasLectivas ? number_format($hlTotal, 2, ',', '.') : $sinInfoHtml; ?>
                    </td>

            


                    <!--***********************************************************************************************************************************************************************************-->
                    <!--*********************************HORAS NO ELECTIVAS***********************************************************************************************************************************-->
                    <!--****************************************************************************************************************************************************************************************-->
                    <!--*****************TABLA horas_no_lectivas_docente****************************************************************************************************************************************************************-->
                    <?php
                        $idf        = (int)$row['id_funcionario'];                            
                        $hnl_jef    = isset($row['jefatura_curso'])         ? (float)$row['jefatura_curso']         : 0;
                        $hnl_tut    = isset($row['tutoria'])                ? (float)$row['tutoria']                : 0;
                        $hnl_perf   = $perfMartesEfectivo;
                        $hnl_acad   = isset($row['academia_contrato'])      ? (float)$row['academia_contrato']      : 0;
                        $hnl_extra  = isset($row['extra_programaticas'])    ? (float)$row['extra_programaticas']    : 0;
                        $hnl_lab    = isset($row['laboratorio'])            ? (float)$row['laboratorio']            : 0;
                        $hnl_epc    = isset($row['encargado_epc'])          ? (float)$row['encargado_epc']          : 0;
                        $hnl_alm    = isset($row['turno_almuerzo'])         ? (float)$row['turno_almuerzo']         : 0;
                        $hnl_patio  = isset($row['turno_patio'])            ? (float)$row['turno_patio']            : 0;
                        $hnl_entSal = isset($row['turno_entrada_salida'])   ? (float)$row['turno_entrada_salida']   : 0;
                        $hnl_otras  = isset($row['otras_horas'])            ? (float)$row['otras_horas']            : 0;
                        $hnl_total  = isset($row['hnl_total'])              ? (float)$row['hnl_total']              : 0;
                        $desc_otras = isset($row['descripcion_otras'])      ? $row['descripcion_otras']             : '';
                        $planificacion_manual = isset($row['planificacion'])   ? (float)$row['planificacion']         : 0;
                    ?>


                    <?php
                    // ----------------------------------------------------------
                    // CÁLCULO DE PLANIFICACIÓN
                    $hl_form_asamblea = (float)$calculoFormacionAsamblea; // este es el 1.00 del badge

                    $hPlan1 = tb_factor_planificacion($db, $idColegio, $ano, $idAsig1);
                    $hPlan2 = tb_factor_planificacion($db, $idColegio, $ano, $idAsig2);
                    $hPlan3 = tb_factor_planificacion($db, $idColegio, $ano, $idAsig3);
                    $factorFormAsambleaPlan = tb_factor_formacion_asamblea_planificacion($db, $ano);
                    $hnl_plan = ($hl1 * $hPlan1) + ($hl2 * $hPlan2) + ($hl3 * $hPlan3) + ($hl_form_asamblea * $factorFormAsambleaPlan);
                    $hnl_plan = (float) number_format((float)$hnl_plan, 2, '.', '');
                    // ----------------------------------------------------------
                    ?>
                    <!-- CALCULA DE PLANIFICACION -->
                    <td class="editable text-end" data-auto="1" data-id="<?= $idf ?>"
                        data-profeJefe="<?= $profJefeRaw ?>" data-horaasAsignacion="<?= $hlTotal ?>"
                        data-table="horas_no_lectivas_docente" data-field="planificacion" data-type="text"
                        data-role="horas" data-colegio="<?= (int)$idColegio; ?>" data-ano="<?= (int)$ano; ?>"
                        data-max="60" data-step="0.25" data-value="<?= number_format($hnl_plan, 2, '.', ''); ?>"
                        onclick="infoDatoAutomatico(event, this)">
                        <?php if (!$tieneHorasNoLectivas): ?>
                        <?= $sinInfoHtml; ?>
                        <?php else: ?>
                        <div class="badge bg-secondary-subtle text-dark w-100 py-2 badge-auto"
                            title="Este valor se calcula automáticamente">
                            <i class="bi bi-calculator me-1"></i>
                            <?= number_format($hnl_plan, 2, ',', '.'); ?>
                            <span class="badge-auto-unit"></span>
                        </div>
                        <?php endif; ?>
                    </td>




                    <!--*********************************************************************************************************************JEFATURA CURSO******************-->
              <?php
                $idAsignatura = (int)$idAsig1;
                $calculoJefaturaCurso = $fn->obtenerValorJefaturaCurso($idf,$idColegio,$ano,$idAsignatura,$profJefeRaw);
                $valorJefaturaActual = $hnl_jef;
            ?>

                    <!-- CALCULA DE JEFATURA-->
                    <td class="editable text-end celda-tutoria"
                        data-id="<?= $idf ?>"
                        data-valor_jefatura="<?= $calculoJefaturaCurso ?>"
                        data-default-jefatura-value="<?= number_format($calculoJefaturaCurso, 2, '.', ''); ?>"
                        data-default-jefatura-label="<?= number_format($calculoJefaturaCurso, 2, ',', '.'); ?>"
                        data-idAsignatura="<?= $idAsignatura ?>"
                        data-colegio="<?= (int)$idColegio; ?>"
                        data-ano="<?= $ano ?>"
                        data-table="horas_no_lectivas_docente"
                        data-field="jefatura_curso"
                        data-type="text"
                        data-role="horas"
                        data-max="60"
                        data-step="0.25"
                        data-value="<?= number_format($valorJefaturaActual, 2, '.', ''); ?>">
                        <?php if (!$tieneHorasNoLectivas): ?>
                        <?= $sinInfoHtml; ?>
                        <?php else: ?>
                        <div class="badge bg-secondary-subtle text-dark w-100 py-2 badge-auto"
                            title="Este valor se calcula automáticamente">
                            <i class="bi bi-calculator me-1"></i>
                            <?= number_format($valorJefaturaActual, 2, ',', '.'); ?>
                            <span class="badge-auto-unit"></span>
                        </div>
                        <?php endif; ?>
                    </td>

                    <!--*************************************************************************************************************CALCULO TUTORIA******************-->
                    <?php
                       $idAsignatura = (int)$idAsig1;
                        $detalleTutoria = $fn->obtenerValorTutoriaDetalle($idf, $idColegio, $ano, $idAsignatura, $profJefeRaw);
                        $calculoTutoria = isset($detalleTutoria['valor']) ? (float)$detalleTutoria['valor'] : 0;
                        $valorDefaultTutoria = isset($detalleTutoria['valor_default']) ? (float)$detalleTutoria['valor_default'] : 0;
                        $fuenteTutoria = isset($detalleTutoria['fuente']) ? (string)$detalleTutoria['fuente'] : 'default';
                        $valorBasePerfeccionamientoMartes = tb_valor_perfeccionamiento_martes($db, $idColegio, $ano, $idAsignatura);
                        $calculoPerfeccionamientoMartes = $hnl_perf;
                        // El total visible debe recalcularse siempre desde sus componentes para no depender de un valor stale en BD.
                        $hnl_total = (float) number_format(
                            $hnl_plan
                            + (float)$valorJefaturaActual
                            + (float)$calculoTutoria
                            + (float)$calculoPerfeccionamientoMartes
                            + $hnl_acad
                            + $hnl_extra
                            + $hnl_lab
                            + $hnl_epc
                            + $hnl_alm
                            + $hnl_patio
                            + $hnl_entSal
                            + $hnl_otras,
                            2,
                            '.',
                            ''
                        );

                    ?>
                    <!-- TUTORÍA -->
                    <td class="editable text-end celda-tutoria" data-id="<?= $idf ?>"
                        data-table="horas_no_lectivas_docente" data-field="tutoria" data-type="text" data-role="horas"
                        data-colegio="<?= (int)$idColegio; ?>" data-ano="<?= (int)$ano; ?>" data-min="0" data-max="60"
                        data-step="0.25" data-asignatura="<?= (int)$idAsignatura; ?>"
                        data-id-asignatura="<?= (int)$idAsignatura; ?>"
                        data-prof-jefe="<?= (int)$profJefeRaw; ?>"
                        data-source="<?= htmlspecialchars($fuenteTutoria, ENT_QUOTES, 'UTF-8'); ?>"
                        data-default-tutoria-value="<?= number_format($valorDefaultTutoria, 2, '.', ''); ?>"
                        data-default-tutoria-label="<?= number_format($valorDefaultTutoria, 2, ',', '.'); ?>"
                        data-value="<?= number_format($calculoTutoria, 2, '.', ''); ?>">
                        <?php if (!$tieneHorasNoLectivas): ?>
                        <?= $sinInfoHtml; ?>
                        <?php else: ?>
                        <div class="badge bg-secondary-subtle text-dark w-100 py-2 badge-auto">
                            <i class="bi bi-calculator me-1"></i>
                            <?= number_format($calculoTutoria, 2, ',', '.'); ?>
                            <span class="badge-auto-unit"></span>
                        </div>
                        <?php endif; ?>
                    </td>
                    <!-- PERFECCIONAMIENTO LOS MARTES -->
                    <td class="editable text-end" data-id="<?= $idf ?>" data-table="horas_no_lectivas_docente"
                        data-field="perfeccionamiento_martes" data-type="text" data-role="horas"
                        data-colegio="<?= (int)$idColegio ?>" data-ano="<?= (int)$ano ?>" data-min="0" data-max="60"
                        data-step="0.25" data-value="<?= number_format($calculoPerfeccionamientoMartes, 2, '.', '') ?>"
                        data-source="<?= tb_tiene_perfeccionamiento_martes_guardado($hnl_perf_guardado) ? 'saved' : 'default' ?>"
                        data-default-colegio-value="<?= number_format($valorBasePerfeccionamientoMartes, 2, '.', '') ?>"
                        data-default-colegio-label="<?= number_format($valorBasePerfeccionamientoMartes, 2, ',', '.') ?>">
                        <?php if (!$tieneHorasNoLectivas): ?>
                        <?= $sinInfoHtml; ?>
                        <?php else: ?>
                        <div class="badge bg-secondary-subtle text-dark w-100 py-2 badge-auto">
                            <i class="bi bi-calculator me-1"></i>
                         <?= number_format($calculoPerfeccionamientoMartes, 2, ',', '.') ?>
                            <span class="badge-auto-unit"></span>
                        </div>
                        <?php endif; ?>
                    </td>
                    <!-- ACADEMIA (sólo hrs. en contrato) -->
                    <td class="editable text-end" data-id="<?= $idf ?>" data-table="horas_no_lectivas_docente"
                        data-field="academia_contrato" data-type="text" data-role="horas"
                        data-colegio="<?= (int)$idColegio ?>" data-ano="<?= (int)$ano ?>" data-min="0" data-max="60"
                        data-step="0.25" data-value="<?= number_format($hnl_acad, 2, '.', '') ?>">
                        <?= $tieneHorasNoLectivas ? number_format($hnl_acad, 2, ',', '.') : $sinInfoHtml ?>
                    </td>
                    <!-- EXTRAPROGRAMÁTICAS (entrenamiento / coro, otros) -->
                    <td class="editable text-end" data-id="<?= $idf ?>" data-table="horas_no_lectivas_docente"
                        data-field="extra_programaticas" data-type="text" data-role="horas"
                        data-colegio="<?= (int)$idColegio ?>" data-ano="<?= (int)$ano ?>" data-min="0" data-max="60"
                        data-step="0.25" data-value="<?= number_format($hnl_extra, 2, '.', '') ?>">
                        <?= $tieneHorasNoLectivas ? number_format($hnl_extra, 2, ',', '.') : $sinInfoHtml ?>
                    </td>
                    <!-- LABORATORIO -->
                    <td class="editable text-end" data-id="<?= $idf ?>" data-table="horas_no_lectivas_docente"
                        data-field="laboratorio" data-type="text" data-role="horas"
                        data-colegio="<?= (int)$idColegio ?>" data-ano="<?= (int)$ano ?>" data-min="0" data-max="60"
                        data-step="0.25" data-value="<?= number_format($hnl_lab, 2, '.', '') ?>">
                        <?= $tieneHorasNoLectivas ? number_format($hnl_lab, 2, ',', '.') : $sinInfoHtml ?>
                    </td>
                    <!-- ENCARGADO(a) EPC -->
                    <td class="editable text-end" data-id="<?= $idf ?>" data-table="horas_no_lectivas_docente"
                        data-field="encargado_epc" data-type="text" data-role="horas"
                        data-colegio="<?= (int)$idColegio ?>" data-ano="<?= (int)$ano ?>" data-min="0" data-max="60"
                        data-step="0.25" data-value="<?= number_format($hnl_epc, 2, '.', '') ?>">
                        <?= $tieneHorasNoLectivas ? number_format($hnl_epc, 2, ',', '.') : $sinInfoHtml ?>
                    </td>

                    <!-- TURNO ALMUERZO -->
                    <td class="editable text-end" data-id="<?= $idf ?>" data-table="horas_no_lectivas_docente"
                        data-field="turno_almuerzo" data-type="text" data-role="horas"
                        data-colegio="<?= (int)$idColegio ?>" data-ano="<?= (int)$ano ?>" data-min="0" data-max="60"
                        data-step="0.25" data-value="<?= number_format($hnl_alm, 2, '.', '') ?>">
                        <?= $tieneHorasNoLectivas ? number_format($hnl_alm, 2, ',', '.') : $sinInfoHtml ?>
                    </td>
                    <!-- TURNO PATIO -->
                    <td class="editable text-end" data-id="<?= $idf ?>" data-table="horas_no_lectivas_docente"
                        data-field="turno_patio" data-type="text" data-role="horas"
                        data-colegio="<?= (int)$idColegio ?>" data-ano="<?= (int)$ano ?>" data-min="0" data-max="60"
                        data-step="0.25" data-value="<?= number_format($hnl_patio, 2, '.', '') ?>">
                        <?= $tieneHorasNoLectivas ? number_format($hnl_patio, 2, ',', '.') : $sinInfoHtml ?>
                    </td>
                    <!-- T. ENTRADA / SALIDA -->
                    <td class="editable text-end" data-id="<?= $idf ?>" data-table="horas_no_lectivas_docente"
                        data-field="turno_entrada_salida" data-type="text" data-role="horas"
                        data-colegio="<?= (int)$idColegio ?>" data-ano="<?= (int)$ano ?>" data-min="0" data-max="60"
                        data-step="0.25" data-value="<?= number_format($hnl_entSal, 2, '.', '') ?>">
                        <?= $tieneHorasNoLectivas ? number_format($hnl_entSal, 2, ',', '.') : $sinInfoHtml ?>
                    </td>
                    <!-- OTRAS HNL -->
                    <td class="editable text-end" data-id="<?= $idf ?>" data-table="horas_no_lectivas_docente"
                        data-field="otras_horas" data-type="text" data-role="horas"
                        data-colegio="<?= (int)$idColegio ?>" data-ano="<?= (int)$ano ?>" data-min="0" data-max="60"
                        data-step="0.25" data-value="<?= number_format($hnl_otras, 2, '.', '') ?>">
                        <?= $tieneHorasNoLectivas ? number_format($hnl_otras, 2, ',', '.') : $sinInfoHtml ?>
                    </td>
                    <!-- Descripción: texto (no número) -->
                    <td class="editable desc-otras" data-id="<?= (int)$idf ?>" data-colegio="<?= (int)$idColegio ?>"
                        data-ano="<?= (int)$ano ?>" onclick="moDescripcion_horas_no_lectivas(this)">
                        <?= $tieneHorasNoLectivas ? htmlspecialchars($row['descripcion_otras'] ?: '—', ENT_QUOTES, 'UTF-8') : $sinInfoHtml; ?>
                    </td>
                    <!--*************************************************-->
                    <!--TOTAL HORAS NO ELECTIVAS -->
                    <td class="text-end pres-td-azul" data-id="<?= $idf ?>" data-table="horas_no_lectivas_docente" data-field="total"
                        data-type="text" data-role="horas" data-colegio="<?php echo (int)$idColegio; ?>"
                        data-ano="<?php echo (int)$ano; ?>" data-max="60" data-step="0.25"
                        data-value="<?php echo number_format($hnl_total, 2, '.', ''); ?>"
                        title="Ver detalle del cálculo">
                        <?php echo $tieneHorasNoLectivas ? number_format($hnl_total, 2, ',', '.') : $sinInfoHtml; ?>
                    </td>







                    <!--********************************************************************************************************************************************************************-->
                    <!--*********************************************************************HORAS TECNICO PEDAGOGICAS**********************************************************************-->
                    <!--********************************************************************************************************************************************************************-->
                    <?php
                        $idf      = (int)$row['id_funcionario'];
                        $htp_coord   = isset($row['coordinacion'])             ? (float)$row['coordinacion']           : 0;
                        $htp_jefe    = isset($row['htp_jefe_departamento'])    ? (float)$row['htp_jefe_departamento']  : 0;
                        $htp_utp     = isset($row['encargado_utp'])            ? (float)$row['encargado_utp']          : 0;
                        $htp_otras   = isset($row['htp_otras_horas'])          ? (float)$row['htp_otras_horas']        : 0;
                        // El total visible debe recalcularse siempre desde sus componentes para no depender de un valor stale en BD.
                        $htp_total   = (float) number_format($htp_coord + $htp_jefe + $htp_utp + $htp_otras, 2, '.', '');
                        $htp_desc    = isset($row['htp_desc_otras'])           ? $row['htp_desc_otras']                : '';
                    ?>
                    <!-- Coordinación (HTP) -->
                    <td class="editable text-end" data-id="<?= $idf ?>" data-table="horas_tecnico_pedagogicas_docente"
                        data-field="coordinacion" data-type="text" data-role="horas"
                        data-colegio="<?= (int)$idColegio ?>" data-ano="<?= (int)$ano ?>" data-min="0" data-max="60"
                        data-step="0.25" data-value="<?= number_format($htp_coord, 2, '.', '') ?>">
                        <?= $tieneHorasTecnicoPed ? number_format($htp_coord, 2, ',', '.') : $sinInfoHtml ?>
                    </td>
                    <!-- Jefe Depto. (HTP) -->
                    <td class="editable text-end" data-id="<?= $idf ?>" data-table="horas_tecnico_pedagogicas_docente"
                        data-field="jefe_departamento" data-type="text" data-role="horas"
                        data-colegio="<?= (int)$idColegio ?>" data-ano="<?= (int)$ano ?>" data-min="0" data-max="60"
                        data-step="0.25" data-value="<?= number_format($htp_jefe, 2, '.', '') ?>">
                        <?= $tieneHorasTecnicoPed ? number_format($htp_jefe, 2, ',', '.') : $sinInfoHtml ?>
                    </td>
                    <!-- Encargado(a) UTP (HTP) -->
                    <td class="editable text-end" data-id="<?= $idf ?>" data-table="horas_tecnico_pedagogicas_docente"
                        data-field="encargado_utp" data-type="text" data-role="horas"
                        data-colegio="<?= (int)$idColegio ?>" data-ano="<?= (int)$ano ?>" data-min="0" data-max="60"
                        data-step="0.25" data-value="<?= number_format($htp_utp, 2, '.', '') ?>">
                        <?= $tieneHorasTecnicoPed ? number_format($htp_utp, 2, ',', '.') : $sinInfoHtml ?>
                    </td>
                    <!-- Otras horas (HTP) -->
                    <td class="editable text-end" data-id="<?= $idf ?>" data-table="horas_tecnico_pedagogicas_docente"
                        data-field="otras_horas" data-type="text" data-role="horas"
                        data-colegio="<?= (int)$idColegio ?>" data-ano="<?= (int)$ano ?>" data-min="0" data-max="60"
                        data-step="0.25" data-value="<?= number_format($htp_otras, 2, '.', '') ?>">
                        <?= $tieneHorasTecnicoPed ? number_format($htp_otras, 2, ',', '.') : $sinInfoHtml ?>
                    </td>
                    <!-- Descripción otras (HTP) -> texto -->
                    <td class="editable desc-htp" data-id="<?= $idf ?>" data-table="horas_tecnico_pedagogicas_docente"
                        data-field="descripcion_otras" data-type="text" data-colegio="<?= (int)$idColegio ?>"
                        data-ano="<?= (int)$ano ?>" onclick="moDescripcion_horas_tecnico_pedagogicas(this)">
                        <?= $tieneHorasTecnicoPed ? htmlspecialchars($htp_desc ?: '——', ENT_QUOTES, 'UTF-8') : $sinInfoHtml ?>
                    </td>

                    <!--TOTAL HORAS TECNICO PEDAGOGICAS-->
                    <td class="text-end pres-td-azul" data-id="<?= $idf ?>" data-table="horas_tecnico_pedagogicas_docente"
                        data-field="total" data-type="text" data-role="horas" data-colegio="<?= (int)$idColegio ?>"
                        data-ano="<?= (int)$ano ?>" data-min="0" data-max="60" data-step="0.25"
                        data-value="<?= number_format($htp_total, 2, '.', '') ?>"
                        title="Ver detalle del cálculo">
                        <?= $tieneHorasTecnicoPed ? number_format($htp_total, 2, ',', '.') : $sinInfoHtml ?> 
                    </td>




                    <!--********************************************************************************************************************************************************************-->
                    <!--*********************************************************************HORAS NO DOCENTES**********************************************************************-->
                    <!--********************************************************************************************************************************************************************-->
                    <?php
                        $idf                       = (int)$row['id_funcionario'];
                        $ond_horas                 = isset($row['ond_horas']) ? (float)$row['ond_horas'] : 0;
                        $ond_desc                  = isset($row['ond_desc'])  ? $row['ond_desc']        : '';
                        // En esta pantalla el total de No Docentes debe ser igual a "horas".
                        $ond_total_no_docentes     = $ond_horas;
                        $total_distribuidas        = (float) number_format($hlTotal + $hnl_total + $htp_total + $ond_total_no_docentes, 2, '.', '');
                        $diferencia                = (float) number_format($horasContrato - $total_distribuidas, 2, '.', '');
                        $jornadaCronologicaHoras   = isset($row['htotal']) ? tb_time_to_hours((string)$row['htotal']) : 0.0;

                        tb_persistir_calculos_presupuesto($db, $idf, $idColegio, $ano, array(
                            'hl_form_asamblea' => (float)$calculoFormacionAsamblea,
                            'hl_turno_lectura' => (float)$hnl_lect,
                            'hl_total' => (float)$hlTotal,
                            'planificacion' => (float)$hnl_plan,
                            'jefatura_curso' => (float)$valorJefaturaActual,
                            'tutoria' => (float)$calculoTutoria,
                            'perfeccionamiento_martes' => (float)$calculoPerfeccionamientoMartes,
                            'hnl_total' => (float)$hnl_total,
                            'htp_total' => (float)$htp_total,
                            'ond_total_no_docentes' => (float)$ond_total_no_docentes,
                            'horas_contrato' => (float)$horasContrato,
                            'total_distribuidas' => (float)$total_distribuidas,
                            'diferencia_con_ht' => (float)$diferencia,
                            'jornada_cronologica' => (float)$jornadaCronologicaHoras
                        ));

                    ?>
                    <!-- OTRAS NO DOCENTES (horas) -->
                    <td class="editable text-end" data-id="<?= $idf ?>" data-table="horas_no_docentes_docente"
                        data-field="horas" data-type="text" data-role="horas" data-colegio="<?= (int)$idColegio ?>"
                        data-ano="<?= (int)$ano ?>" data-min="0" data-max="60" data-step="0.25"
                        data-value="<?= number_format($ond_horas, 2, '.', '') ?>">
                        <?= $tieneHorasNoDocentes ? tb_fmt2($ond_horas) : $sinInfoHtml ?> 
                    </td>

                    <!-- DESCRIPCIÓN HRS. NO DOCENTES -->
                    <td class="editable desc-ond" data-id="<?= $idf ?>" data-table="horas_no_docentes_docente"
                        data-field="descripcion" data-type="text" data-colegio="<?= (int)$idColegio ?>"
                        data-ano="<?= (int)$ano ?>" onclick="moDescrip_horas_no_Docentes(this)">
                        <?= $tieneHorasNoDocentes ? htmlspecialchars($ond_desc ?: '—', ENT_QUOTES, 'UTF-8') : $sinInfoHtml ?>
                    </td>

                    <!-- ********************************************************************************************************************************************************************************************* -->
                    <!-- TOTAL HORAS NO DOCENTES -->

                    <td class="text-end pres-td-azul" data-id="<?= $idf ?>" data-table="horas_no_docentes_docente"
                        data-field="total_horas_no_docentes" data-type="text" data-role="horas"
                        data-colegio="<?= (int)$idColegio ?>" data-ano="<?= (int)$ano ?>" data-min="0" data-max="60"
                        data-step="0.25" data-value="<?= number_format($ond_total_no_docentes, 2, '.', '') ?>"
                        title="Ver detalle del cálculo">
                        <?= $tieneHorasNoDocentes ? tb_fmt2($ond_total_no_docentes) : $sinInfoHtml ?>
                    </td>



                    <!--**************************** (suma de totos los totales)*******************************************************************************************************************-->
                    <!--************************************************************************************************************************************************TOTAL DE TODOS **********-->
                    <?php
                        $htLabel   = number_format((float)$horasTotales, 2, ',', '.');
                        $hlLabel   = tb_fmt2($hlTotal);
                        $hnlLabel  = tb_fmt2($hnl_total);
                        $htpLabel  = tb_fmt2($htp_total);
                        $ondLabel  = tb_fmt2($ond_total_no_docentes);


                        $popSumTitle = 'Total hrs. distribuidas';
                        $popSumHtml  = '
                        <div style="min-width:240px">
                            <div><b>Σ</b> Suma de: <b>HL</b> + <b>HNL</b> + <b>HTP</b> + <b>No docentes</b>.</div>
                            <hr class="my-2">
                            <div><b>HT (Horas Totales):</b> '.$htLabel.'</div>
                            <div class="small text-muted">Referencia: HT debe coincidir con Σ.</div>
                            <hr class="my-2">
                            <div class="small">
                            HL: '.$hlLabel.'<br>
                            HNL: '.$hnlLabel.'<br>
                            HTP: '.$htpLabel.'<br>
                            No Doc.: '.$ondLabel.'
                            </div>
                        </div>
                        ';
                        ?>
                    <td class="text-end td-kpi td-kpi-sum" data-id="<?= (int)$idf ?>" data-table="funcionario_contrato"
                        data-field="total_distribuidas" data-type="text" data-role="horas"
                        data-colegio="<?= (int)$idColegio ?>" data-ano="<?= (int)$ano ?>"
                        data-value="<?= number_format((float)$total_distribuidas, 2, '.', '') ?>">

                        <span class="kpi-icon" data-bs-toggle="popover" data-bs-trigger="hover focus"
                            data-bs-placement="top" data-bs-html="true"
                            data-bs-title="<?= htmlspecialchars($popSumTitle, ENT_QUOTES, 'UTF-8') ?>"
                            data-bs-content="<?= htmlspecialchars($popSumHtml, ENT_QUOTES, 'UTF-8') ?>">
                            Σ
                        </span>

                        <span class="kpi-val"><?= tb_fmt2($total_distribuidas) ?></span>
                    </td>


<!-- ============================================================================================================================================================================-->
<!--TURNO LECTURA EN HORAS LECTIVAS -->    
<!-- ============================================================================================================================================================================-->


                    <?php 
                        // DIFERENCIA CON HORAS TOTALES
                        $diferencia = $horasContrato - $total_distribuidas;   //$row['horas_total'])   -  
                        // JORNADA CRONOLOGICA 
                        $idf        = (int)$row['id_funcionario'];
                        $htotal_raw = isset($row['htotal']) ? substr($row['htotal'], 0, 5) : '00:00';
                        // HL CRONOLOGICO
                        $calc_hl_total_lectivas = (float)$hlTotal;
                        $calc_hl_sumatoria      = $calc_hl_total_lectivas;
                        $calc_hl_cronologicas   = $calc_hl_sumatoria * 40 / 60;
                        $atotall                = $calc_hl_cronologicas;
                        // HTP CRONOLOGICO
                        $calc_htp_total         = (float)$htp_total;
                        $calc_htp_cronologicas  = $calc_htp_total * 40 / 60;
                        $btotall                = $calc_htp_cronologicas;
                        // OTRAS NO DOCENTES CRONOLOGICAS
                        $calc_horas_no_docentes_total   = (float)$ond_total_no_docentes;
                        $factor_cronologico_no_doc      = 40 / 60;
                        $calc_no_doc_cronologicas       = $calc_horas_no_docentes_total * $factor_cronologico_no_doc;
                                    
                        //HNL CRONOLOGICO-->
                        $d1= (float)$row['htotal'];  // base de datos 
                        $d2= (float) $atotall;
                        $d3= (float) $btotall;
                        $d4 = (float) $calc_no_doc_cronologicas;
                        $dtotal= $d1 -$d2 - $d3 - $d4;
                        // Porcentajes sobre base cronologica (HL + HNL)
                        $hl_cronologicas_base      = (float)$atotall;
                        $hnl_cronologicas_base     = (float)$dtotal;
                        $base_hl_hnl_cronologicas  = $hl_cronologicas_base + $hnl_cronologicas_base;

                        $ratio_hl_ht = $base_hl_hnl_cronologicas > 0 ? ($hl_cronologicas_base / $base_hl_hnl_cronologicas) : 0;
                        $ratio_hl_ht = max(0, min(1, $ratio_hl_ht));
                        $porcentaje_hl_ht_calc = number_format($ratio_hl_ht * 100, 2, '.', '');

                        $denominador_hnl_ht = $dtotal + $calc_hl_cronologicas;
                        $ratio_hnl_ht = $denominador_hnl_ht > 0 ? ($calc_hl_cronologicas / $denominador_hnl_ht) : 0;
                        $ratio_hnl_ht = max(0, min(1, $ratio_hnl_ht));
                        $porcentaje_hnl_ht_calc = number_format($ratio_hnl_ht * 100, 2, '.', '');
                        //SUELDO
                        $idf = (int)$row['id_funcionario'];
                        //VALOR HORA  -->
                        $sueldo = (int)$row['sueldo'];
                        $totalHoras = (float)$row['horas_total'];
                        $resultadovh = ($totalHoras > 0) ? ($sueldo / $totalHoras) : 0;
            
                    ?>

                    <!-- DIFERENCIA CON HT -->
                    <?php
                        $diff = (float)$diferencia;
                        $diffOk = (round($diff, 2) == 0.00);

                        $diffClass = $diffOk ? 'td-kpi-diff-ok' : 'td-kpi-diff-bad';

                        $popDiffTitle = 'Diferencia con HT';
                        $popDiffHtml  = '
                            <div style="min-width:240px">
                                <div><b>Δ</b> <b>HT</b> − <b>Σ (Total distribuidas)</b></div>
                                    <hr class="my-2">
                                    <div><b>HT:</b> '.$htLabel.'</div>
                                    <div><b>Σ:</b> '.tb_fmt2($total_distribuidas).'</div>
                                    <div><b>Δ:</b> '.tb_fmt2($diferencia).'</div>
                                    <div class="small text-muted">'.($diffOk ? 'Calza: la distribución coincide con HT.' : 'No calza: revisa asignaciones / totales.').'</div>
                                </div>';
                    ?>
                    <td class="text-end td-kpi <?= $diffClass ?>" data-id="<?= (int)$row['id_funcionario'];?>"
                        data-table="funcionario_contrato" data-field="dif_h_totales" data-type="text" data-role="horas"
                        data-colegio="<?= (int)$idColegio ?>" data-ano="<?= (int)$ano ?>"
                        data-value="<?= number_format($diff, 2, '.', '') ?>">
                        <span class="kpi-icon" data-bs-toggle="popover" data-bs-trigger="hover focus"
                            data-bs-placement="top" data-bs-html="true" data-bs-title="Diferencia con HT"
                            data-bs-content="<?= htmlspecialchars($popDiffHtml, ENT_QUOTES, 'UTF-8') ?>">
                            Δ
                        </span>

                        <span class="kpi-val"><?= tb_fmt2($diferencia) ?></span>
                    </td>

<!-- ============================================================================================================================================================================-->
<!--TURNOS LECTURAS EN HORAS LECTIVAS -->    
<!-- ============================================================================================================================================================================-->

    <!-- JORNADA CRONOLOGICA -->
    <td class="text-end htotal-anexo" data-table="funcionario_anexo" data-field="htotal"data-colegio="<?= (int)$idColegio ?>" 
        data-ano="<?= (int)$ano ?>"
        onclick="editarHtotal(this, <?= (int)$idf ?>, <?= (int)$idColegio ?>, <?= (int)$ano ?>, '<?= htmlspecialchars($htotal_raw, ENT_QUOTES, 'UTF-8') ?>')">
        <?= htmlspecialchars($htotal_raw, ENT_QUOTES, 'UTF-8') ?> 
    </td>

    <!-- HL CRONOLOGICO-->
    <td class="text-end pres-clickable" data-id="<?php echo $row['id_funcionario'];?>" data-table="funcionario_contrato"data-field="hl_cronologicas" 
        data-type="number"data-value="<?php echo number_format((float)$calc_hl_cronologicas, 2, '.', ''); ?>"
        title="Ver cómo se calcula">
        <?php echo tb_fmt2($calc_hl_cronologicas); ?> 
    </td>

    <!-- HTP CRONOLOGICO-->
    <td class="text-end pres-clickable" data-colegio="<?= (int)$idColegio ?>" data-ano="<?= (int)$ano ?>"data-id="<?php echo $row['id_funcionario'];?>"
        data-table="funcionario_contrato" data-field="hora_tecnico_ped_cronologicas" data-type="number"       
        data-value="<?php echo number_format((float)$calc_htp_cronologicas, 2, '.', ''); ?>"
        title="Ver cómo se calcula">
        <?php echo tb_fmt2($calc_htp_cronologicas); ?>
    </td>
    <!--OTRAS NO DOC CRONOLOGICO-->
        <td class="text-end pres-clickable" data-colegio="<?= (int)$idColegio ?>" data-ano="<?= (int)$ano ?>"data-id="<?php echo $row['id_funcionario'];?>" data-table="funcionario_contrato"
            data-field="horas_no_docentes_cronologicas" data-type="number"
            data-value="<?php echo number_format((float)$calc_no_doc_cronologicas, 2, '.', ''); ?>"
            title="Ver cómo se calcula">
            <?php echo tb_fmt2($calc_no_doc_cronologicas); ?>
    </td>

    <!--HNL CRONOLOGICO-->
    <td class="text-end pres-clickable" data-id="<?php echo $row['id_funcionario'];?>"  data-colegio="<?= (int)$idColegio ?>" data-ano="<?= (int)$ano ?>"
        data-table="funcionario_contrato" data-field="horas_no_lectivas_cronologicas"
        data-type="number" data-value="<?php echo number_format((float)$dtotal, 2, '.', ''); ?>"
        title="Ver cómo se calcula">
        <?php echo tb_fmt2($dtotal); ?> 
    </td>

    <!--HL -HT -->
    <td class="text-end pres-clickable" data-id="<?php echo $row['id_funcionario'];?>" data-table="funcionario_contrato"
        data-field="porcentaje_hl_ht" data-type="number"
        data-value="<?php echo number_format((float)$porcentaje_hl_ht_calc, 2, '.', ''); ?>"
        title="Ver cómo se calcula"><?php echo $porcentaje_hl_ht_calc; ?>%
    </td>
    
    <!--HNL -HT -->
    <td class="text-end pres-clickable" data-id="<?php echo $row['id_funcionario'];?>" data-table="funcionario_contrato"
        data-field="porcentaje_hnl_ht" data-type="number" data-value="<?php echo number_format((float)$porcentaje_hnl_ht_calc, 2, '.', ''); ?>"
        title="Ver cómo se calcula"><?php echo $porcentaje_hnl_ht_calc; ?>%
    </td>


<!-- ============================================================================================================================================================================-->
<!--REMUNERACIONES-->    
<!-- ============================================================================================================================================================================-->


                    <!-- SUELDO BASE  (este es un valor fijo )-->
                    <td class="<?= $editaPorSueldo ? 'editable ' : '' ?>text-end" data-id="<?= $idf ?>" data-table="funcionario_contrato" data-field="sueldo"
                        data-type="text" data-role="money" data-colegio="<?= (int)$idColegio ?>"
                        data-ano="<?= (int)$ano ?>" data-value="<?= (int)$row['sueldo'] ?>"
                        <?= $editaPorSueldo ? '' : 'onclick="infoDatoAutomaticoRemuneracion(event, this)"' ?>>
                        <div class="badge bg-secondary-subtle text-dark w-100 py-2 badge-auto"
                            title="<?= $editaPorSueldo ? 'Este valor se usa para calcular Valor Hora' : 'Calculado automáticamente desde Valor Hora × Horas Totales' ?>">
                            <i class="bi bi-calculator me-1"></i>
                            <span class="sueldo-text">
                                <?= '$ ' . number_format((int)$row['sueldo'], 0, ',', '.') ?>
                            </span>
                        </div>
                    </td>

                    <!-- VALOR HORA (este valor es calculado) -->
                    <td class="<?= $editaPorValorHora ? 'editable ' : '' ?>text-end" data-id="<?= (int)$row['id_funcionario']; ?>"
                        data-table="funcionario_contrato" data-field="valorHora" data-type="<?= $editaPorValorHora ? 'text' : 'number' ?>"
                        data-role="<?= $editaPorValorHora ? 'money' : '' ?>"
                        data-colegio="<?= (int)$idColegio ?>" data-sueldo="<?= (int)$row['sueldo'] ?>"
                        data-totalhoras="<?= number_format((float)$row['horas_total'], 2, '.', '') ?>"
                        data-ano="<?= (int)$ano ?>" data-value="<?= (int)$resultadovh ?>"
                        <?= $editaPorValorHora ? '' : 'onclick="infoDatoAutomaticoRemuneracion(event, this)"' ?>>
                        <span class="vh-text">
                            <?= '$ ' . number_format((int)$resultadovh, 0, ',', '.') ?>
                        </span>
                    </td>

                    <td class="text-end" data-id="<?= (int)$row['id_funcionario']; ?>"
                        data-colegio="<?= (int)$idColegio ?>" data-sueldo="<?= (int)$row['sueldo'] ?>">

                        <button type="button"
                            class="btn btn-primary btn-sm w-100 d-flex align-items-center justify-content-center gap-2"
                            onclick="mostrarInfoValorHora(this)" title="Ver detalle del cálculo">
                            <i class="bi bi-info-circle"></i>
                            Info
                        </button>

                    </td>


                </tr>
                <?php
        endwhile;
        }
    ?>
            </tbody>



        </table>
        <!-- Resumen / Totales -->
        <?php if (!empty($hayRegistrosDistribucion)) { include("include/tablaResumen.php"); } ?>
                </div>
            </div>
        </div>
    </main>
<script src="/presupuesto/js/funciones.js?v=<?= filemtime(__DIR__ . '/js/funciones.js') ?>"></script>
<script src="/presupuesto/js/funciuonesRecalculando.js?v=<?= filemtime(__DIR__ . '/js/funciuonesRecalculando.js') ?>"></script>
<script src="/presupuesto/js/antiguo.js?v=<?= filemtime(__DIR__ . '/js/antiguo.js') ?>"></script>
<script src="/presupuesto/js/funcionesComunes.js?v=<?= filemtime(__DIR__ . '/js/funcionesComunes.js') ?>"></script>
<script src="/presupuesto/js/presupuestoPage.js?v=<?= filemtime(__DIR__ . '/js/presupuestoPage.js') ?>"></script>

    <!-- jQuery (necesario para el click-to-edit y AJAX) -->
    <script>
    // ---------- Helpers comunes ----------


    // ******************************************************************************************************************************************
    // ******************************************************************************************************************************************
    // LOGICA PARA GUARDAR Y EL MODAL 
    // ******************************************************************************************************************************************
    // ******************************************************************************************************************************************
    // ================== HELPERS ==================

    // Utilidad: parsear "id:label|id:label"
    function parseOptions(str) {
        if (!str) return [];
        return str.split('|').map(p => {
            const [v, ...rest] = p.split(':');
            return {
                v: (v || '').trim(),
                t: (rest.join(':') || '').trim()
            };
        });
    }

    // Devuelve { id, nombre, fuente } leyendo solo desde el DOM
    async function obtenerFuncionario(tr) {
        const celdaNombre = tr.querySelector('[data-field="nombre"]');
        if (!celdaNombre) {
            return {
                id: null,
                nombre: '',
                fuente: 'na'
            };
        }

        const id = celdaNombre.dataset.id || tr.dataset.id_funcionario || null;
        const nombre = (celdaNombre.textContent || '').trim();

        return {
            id,
            nombre,
            fuente: 'dom'
        };
    }

    const SLOT_TO_ASIG_FIELD = {
        asig1: 'asignatura_1',
        asig2: 'asignatura_2',
        asig3: 'asignatura_3',
        electivo: 'electivo_depto'
    };

    const SLOT_TO_HORAS_FIELD = {
        asig1: 'hl_asig1',
        asig2: 'hl_asig2',
        asig3: 'hl_asig3',
        electivo: 'hl_electiva'
    };

    function asigTieneValor(tdAsig) {
        const v = String(tdAsig?.dataset?.value ?? '').trim();
        return v !== '' && v !== '0';
    }

    function setHorasHabilitada(tdHoras, enabled) {
        if (!tdHoras) return;
        tdHoras.dataset.asigEnabled = enabled ? '1' : '0';
        tdHoras.classList.toggle('cell-disabled-horas', !enabled);
        tdHoras.title = enabled ? '' : 'Seleccione una asignatura para habilitar esta celda';
    }

    function syncHorasByAsignaturas(tr) {
        if (!tr) return;
        Object.keys(SLOT_TO_ASIG_FIELD).forEach(slot => {
            const asigField = SLOT_TO_ASIG_FIELD[slot];
            const horasField = SLOT_TO_HORAS_FIELD[slot];
            const tdAsig = tr.querySelector(`[data-table="clasificacion_docente"][data-field="${asigField}"]`);
            const tdHoras = tr.querySelector(`[data-table="horas_lectivas_docente"][data-field="${horasField}"]`);
            setHorasHabilitada(tdHoras, asigTieneValor(tdAsig));
        });
    }

    function syncHorasAllRows() {
        document.querySelectorAll('tr.fila-docente').forEach(syncHorasByAsignaturas);
    }

    function normalizarNumeroCelda(raw) {
        const s = String(raw ?? '').trim().replace(/\s/g, '').replace(',', '.');
        const n = parseFloat(s);
        return isNaN(n) ? 0 : n;
    }

    function esCeroOVacio(val) {
        const s = String(val ?? '').trim();
        return s === '' || s === '0' || s === '0.00' || s === '0,00';
    }

    async function resetHorasAsignaturaSiCorresponde(tr, asigField) {
        const slot = Object.keys(SLOT_TO_ASIG_FIELD).find(k => SLOT_TO_ASIG_FIELD[k] === asigField);
        if (!slot) return;

        const horasField = SLOT_TO_HORAS_FIELD[slot];
        const tdHoras = tr.querySelector(`[data-table="horas_lectivas_docente"][data-field="${horasField}"]`);
        if (!tdHoras) return;

        const valorActual = normalizarNumeroCelda(tdHoras.dataset.value ?? tdHoras.textContent);
        if (Math.abs(valorActual) < 0.0001) {
            tdHoras.dataset.value = '0.00';
            tdHoras.textContent = '0,00';
            return;
        }

        const id = tdHoras.dataset.id || '';
        const colegio = tdHoras.dataset.colegio || '';
        const ano = tdHoras.dataset.ano || '';
        if (!id || !colegio || !ano) return;

        const payload = new URLSearchParams({
            id: String(id),
            colegio: String(colegio),
            ano: String(ano),
            field: horasField
        });

        try {
            const resp = await fetch('modelos/valor_asignatura_reseteado.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
                },
                body: payload.toString()
            });

            const json = await resp.json().catch(() => null);
            if (!(json && json.ok)) return;

            tdHoras.dataset.value = '0.00';
            tdHoras.textContent = '0,00';
            recalcularTotalHorasLectivas(tr);
            recalcularResumenHorasFila(tr);
        } catch (e) {
            console.error('No se pudo resetear horas de asignatura:', e);
        }
    }

    function campoHorasDesdeAsignatura(asigField) {
        const mapa = {
            asignatura_1: 'hl_asig1',
            asignatura_2: 'hl_asig2',
            asignatura_3: 'hl_asig3',
            electivo_depto: 'hl_electiva'
        };
        return mapa[asigField] || '';
    }

    function obtenerFilaDocenteReal(trBase, idFuncionario) {
        const id = String(idFuncionario || '').trim();
        if (!id) return trBase || null;

        const tds = Array.from(document.querySelectorAll(
            `[data-table="horas_lectivas_docente"][data-field="hl_total"][data-id="${id}"]`
        ));
        const filas = tds.map(td => td.closest('tr')).filter(Boolean);
        if (!filas.length) return trBase || null;

        const filaNoClonada = filas.find(tr =>
            !tr.closest('.DTFC_Cloned, .dtfc-fixed-left, .dtfc-fixed-right, .dtfc-fixed-start, .dtfc-fixed-end')
        );

        return filaNoClonada || filas[0];
    }

    async function persistirHlTotalDirectoDesdeFila(trReal) {
        if (!trReal) return false;
        const tdTotal = trReal.querySelector('[data-table="horas_lectivas_docente"][data-field="hl_total"]');
        if (!tdTotal) return false;

        const payload = new URLSearchParams({
            id: String(tdTotal.dataset.id || ''),
            table: 'horas_lectivas_docente',
            field: 'hl_total',
            value: String(tdTotal.dataset.value || '0.00'),
            dtype: 'text',
            colegio: String(tdTotal.dataset.colegio || ''),
            ano: String(tdTotal.dataset.ano || '')
        });

        try {
            const resp = await fetch('ajax/horas_lectivas_docentes.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
                },
                body: payload.toString()
            });
            const json = await resp.json().catch(() => null);
            return !!(json && json.ok);
        } catch (e) {
            console.error('No se pudo persistir hl_total directo:', e);
            return false;
        }
    }

    async function guardarHorasAsignaturaInmediata(tr, asigField, horasRaw, id, colegio, ano) {
        const horasField = campoHorasDesdeAsignatura(asigField);
        if (!horasField) return { ok: false };

        let horas = normalizarNumeroCelda(horasRaw);
        if (horas < 0) horas = 0;
        if (horas > 54.00) horas = 54.00;
        const horasFixed = horas.toFixed(2);

        const payload = new URLSearchParams({
            id: String(id),
            field: horasField,
            value: horasFixed,
            dtype: 'text',
            colegio: String(colegio),
            ano: String(ano)
        });

        try {
            const resp = await fetch('ajax/horas_lectivas_docentes.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
                },
                body: payload.toString()
            });
            const json = await resp.json().catch(() => null);
            if (!(json && json.ok)) return { ok: false };

            const trReal = obtenerFilaDocenteReal(tr, id);
            const tdHoras = trReal?.querySelector(`[data-table="horas_lectivas_docente"][data-field="${horasField}"]`);
            if (tdHoras) {
                tdHoras.dataset.value = horasFixed;
                tdHoras.textContent = Number(horasFixed).toLocaleString('es-CL', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                });
            }

            if (trReal) {
                recalcularTotalHorasLectivas(trReal);
                recalcularResumenHorasFila(trReal);
                await persistirHlTotalDirectoDesdeFila(trReal);
            }

            return { ok: true, field: horasField, value: horasFixed };
        } catch (e) {
            console.error('No se pudo guardar horas inmediatas de asignatura:', e);
            return { ok: false };
        }
    }

    async function guardarCampoHorasNoLectivas(tr, field, value) {
        if (!tr || !field) return false;
        const tdRef = tr.querySelector(`[data-table="horas_no_lectivas_docente"][data-field="${field}"]`);
        if (!tdRef) return false;

        const payload = new URLSearchParams({
            id: String(tdRef.dataset.id || ''),
            field: String(field),
            value: String(value ?? '0.00'),
            dtype: 'text',
            colegio: String(tdRef.dataset.colegio || ''),
            ano: String(tdRef.dataset.ano || '')
        });

        try {
            const resp = await fetch('ajax/horas_no_lectivas_docente.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
                },
                body: payload.toString()
            });
            const json = await resp.json().catch(() => null);
            return !!(json && json.ok);
        } catch (e) {
            console.error(`No se pudo persistir ${field} en horas_no_lectivas_docente:`, e);
            return false;
        }
    }

    async function guardarCampoHorasLectivas(tr, field, value) {
        if (!tr || !field) return false;
        const tdRef = tr.querySelector(`[data-table="horas_lectivas_docente"][data-field="${field}"]`);
        if (!tdRef) return false;

        const payload = new URLSearchParams({
            id: String(tdRef.dataset.id || ''),
            field: String(field),
            value: String(value ?? '0.00'),
            dtype: 'text',
            colegio: String(tdRef.dataset.colegio || ''),
            ano: String(tdRef.dataset.ano || '')
        });

        try {
            const resp = await fetch('ajax/horas_lectivas_docentes.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
                },
                body: payload.toString()
            });
            const json = await resp.json().catch(() => null);
            return !!(json && json.ok);
        } catch (e) {
            console.error(`No se pudo persistir ${field} en horas_lectivas_docente:`, e);
            return false;
        }
    }

    // Turno lectura es un dato manual de horas_lectivas_docente.hl_turno_lectura.
    // No se sincroniza desde Perfeccionamiento Martes.

    const _cacheDeptoNombre = {};
    async function obtenerNombreDepartamentoPorId(idDepto) {
        const id = String(idDepto ?? '').trim();
        if (!id || id === '0') return '';
        if (_cacheDeptoNombre[id]) return _cacheDeptoNombre[id];

        const payload = new URLSearchParams({ id });
        try {
            const resp = await fetch('ajax/rescatando/departamento.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
                },
                body: payload.toString()
            });
            const json = await resp.json().catch(() => null);
            if (json && json.ok && json.nombre) {
                _cacheDeptoNombre[id] = String(json.nombre);
                return _cacheDeptoNombre[id];
            }
        } catch (e) {
            console.error('No se pudo rescatar nombre de departamento:', e);
        }
        return '';
    }

    syncHorasAllRows();

    // Modal de confirmación (SweetAlert2 + fallback nativo)

    function mostrarModalDatoRemuneracionAutomatico(td) {
        if (!td) return;
        const field = String(td.dataset.field || '').trim();
        const tr = td.closest('tr');
        const tdVh = tr ? tr.querySelector('[data-table="funcionario_contrato"][data-field="valorHora"]') : null;
        const tdSueldo = tr ? tr.querySelector('[data-table="funcionario_contrato"][data-field="sueldo"]') : null;
        const tdHtotal = tr ? tr.querySelector('[data-table="funcionario_anexo"][data-field="htotal"]') : null;
        const sueldo = Number(tdVh?.dataset?.sueldo || 0);
        const horasTotal = Number(tdVh?.dataset?.totalhoras || 0);
        const valorHora = Number(tdVh?.dataset?.value || 0);

        const esSueldo = (field === 'sueldo');
        const campoLabel = esSueldo ? 'Sueldo' : 'Valor Hora';
        const calculadoDesde = esSueldo ? 'Valor hora y horas totales' : 'Sueldo y horas totales';
        const formula = esSueldo
            ? 'Sueldo = ValorHora × HorasTotales'
            : 'ValorHora = Sueldo ÷ HorasTotales';
        const resultado = esSueldo
            ? `$ ${sueldo.toLocaleString('es-CL')}`
            : `$ ${valorHora.toLocaleString('es-CL')}`;

        modalCalculoAuto({
            anchorEl: td,
            campo: campoLabel,
            desde: calculadoDesde,
            formula,
            detalleHtml: `<div style="font-size:12px;"><strong>Sueldo:</strong> $ ${sueldo.toLocaleString('es-CL')}</div>
                <div style="font-size:12px;"><strong>Horas totales:</strong> ${horasTotal.toLocaleString('es-CL', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}</div>
                <div style="font-size:12px;"><strong>Valor hora:</strong> $ ${valorHora.toLocaleString('es-CL')}</div>`,
            resultado,
            depElements: esSueldo ? [tdVh, tdHtotal] : [tdSueldo, tdHtotal],
            depLabels: esSueldo ? ['Valor Hora', 'Horas Totales'] : ['Sueldo', 'Horas Totales'],
            extraHtml: `<p>En caso de detectar inconsistencias o requerir una corrección, se debe <b>informar a la persona encargada del área de Remuneraciones</b> para su revisión y confirmación.</p>`
        });
    }

    function infoDatoAutomaticoRemuneracion(ev, td) {
        if (ev) {
            ev.preventDefault();
            ev.stopPropagation();
        }
        mostrarModalDatoRemuneracionAutomatico(td);
    }

    document.addEventListener('click', function(ev) {
        const td = ev.target.closest('td[data-table="funcionario_contrato"][data-field="sueldo"][data-role="money"], td[data-table="funcionario_contrato"][data-field="valorHora"]');
        if (!td) return;
        if (td.classList.contains('editable')) return;
        if (!td.querySelector('.sueldo-text, .vh-text')) return;

        ev.preventDefault();
        ev.stopPropagation();
        mostrarModalDatoRemuneracionAutomatico(td);
    });

    window.__USE_FORMULA_OFFCANVAS__ = true;

    function numCell(td) {
        if (!td) return 0;
        const dataValue = (td.dataset && typeof td.dataset.value !== 'undefined')
            ? String(td.dataset.value).trim()
            : '';
        if (dataValue !== '') {
            const normalizedData = dataValue.replace(',', '.').replace(/[^\d.-]/g, '');
            const nData = parseFloat(normalizedData);
            if (!isNaN(nData)) return nData;
        }

        const rawText = (td.textContent || '').toString().trim();
        const normalizedText = rawText
            .replace(/\./g, '')
            .replace(',', '.')
            .replace(/[^\d.-]/g, '');
        const nText = parseFloat(normalizedText);
        return isNaN(nText) ? 0 : nText;
    }

    function fmt2(n) {
        return Number(n || 0).toLocaleString('es-CL', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    let formulaPopoverInstance = null;
    let formulaPopoverAnchor = null;
    let formulaPopoverDragCleanup = null;
    let formulaHighlightState = null;

    function ensureFormulaUiOnce() {
        if (!document.getElementById('formula-popover-style')) {
            const style = document.createElement('style');
            style.id = 'formula-popover-style';
            style.textContent = `
                @keyframes formulaPulse {
                    0% { box-shadow: 0 0 0 0 rgba(255, 153, 0, .45); }
                    100% { box-shadow: 0 0 0 8px rgba(255, 153, 0, 0); }
                }
                .formula-src-highlight{
                    position: relative;
                    z-index: 2;
                    background: #FFD54F !important;
                    color: #111 !important;
                    outline: 3px solid #FF8A00 !important;
                    outline-offset: -3px;
                    box-shadow: inset 0 0 0 9999px rgba(255, 224, 102, .88), inset 0 0 0 1px #fff, 0 0 0 1px #fff !important;
                    transition: box-shadow .15s ease, outline-color .15s ease, background-color .15s ease;
                    animation: formulaPulse .9s ease-out 2;
                }
                .tabla-distribucion tbody tr.fila-seleccionada td.formula-src-highlight{
                    background: #FFC107 !important;
                    color: #111 !important;
                    box-shadow: inset 0 0 0 9999px rgba(255, 193, 7, .92), inset 0 0 0 1px #fff, 0 0 0 1px #fff !important;
                }
                .formula-src-input-highlight{
                    background: #FFF3CD !important;
                    border: 2px solid #FF8A00 !important;
                    color: #111 !important;
                    box-shadow: 0 0 0 2px rgba(255, 138, 0, .25) !important;
                }
                .formula-popover{
                    max-width: min(460px, calc(100vw - 24px));
                    width: max-content;
                }
                .formula-popover .popover-body{
                    font-size: 14px;
                    max-height: min(62vh, 560px);
                    overflow: auto;
                }
                .formula-popover .popover-header{
                    display: flex;
                    align-items: center;
                    justify-content: space-between;
                    gap: 12px;
                    cursor: move;
                    user-select: none;
                }
                .formula-popover .formula-popover-title{
                    flex: 1 1 auto;
                    min-width: 0;
                }
                .formula-popover .formula-popover-close{
                    flex: 0 0 auto;
                    width: 28px;
                    height: 28px;
                    border: 0;
                    border-radius: 999px;
                    background: rgba(255,255,255,.14);
                    color: #fff;
                    font-size: 20px;
                    line-height: 1;
                    display: inline-flex;
                    align-items: center;
                    justify-content: center;
                    cursor: pointer;
                    transition: background-color .15s ease, transform .15s ease;
                }
                .formula-popover .formula-popover-close:hover{
                    background: rgba(255,255,255,.24);
                    transform: scale(1.05);
                }
                .formula-popover .formula-popover-close:focus-visible{
                    outline: 2px solid rgba(255,255,255,.85);
                    outline-offset: 2px;
                }
                .formula-popover .formula-box{
                    margin: 10px 0;
                    padding: 10px;
                    border: 1px solid rgba(0,78,140,.18);
                    border-radius: 12px;
                    background: #fff;
                    text-align: left;
                }
                .formula-popover .formula-title{
                    font-weight: 800;
                    color: #004E8C;
                    margin-bottom: 6px;
                }
                .formula-popover .formula-code{
                    margin: 8px 0;
                    font-family: ui-monospace,SFMono-Regular,Menlo,Monaco,Consolas,monospace;
                    font-size: 11px;
                    color: #475569;
                }
                .formula-popover .formula-result{
                    font-weight: 900;
                    color: #004E8C;
                    font-size: 13px;
                }
            `;
            document.head.appendChild(style);
        }

        if (window.__FORMULA_POPOVER_LISTENERS__) return;
        window.__FORMULA_POPOVER_LISTENERS__ = true;

        document.addEventListener('click', function(ev) {
            const inPopover = ev.target.closest('.popover.formula-popover');
            const inAnchor = formulaPopoverAnchor && formulaPopoverAnchor.contains(ev.target);
            if (inPopover || inAnchor) return;
            closeFormulaPopover();
        });

        document.addEventListener('keydown', function(ev) {
            if (ev.key === 'Escape') closeFormulaPopover();
        });

        document.addEventListener('scroll', function() {
            if (!formulaHighlightState) return;
            clearTimeout(window.__formulaHighlightRefreshTimer__);
            window.__formulaHighlightRefreshTimer__ = setTimeout(function() {
                refreshFormulaHighlights();
            }, 25);
        }, true);
    }

    function clearFormulaHighlights() {
        formulaHighlightState = null;
        document.querySelectorAll('.formula-src-highlight').forEach(el => {
            el.classList.remove('formula-src-highlight');
            if (el.dataset.formulaPrevStyle !== undefined) {
                el.setAttribute('style', el.dataset.formulaPrevStyle);
                delete el.dataset.formulaPrevStyle;
            } else {
                el.removeAttribute('style');
            }
        });
        document.querySelectorAll('.formula-src-input-highlight').forEach(el => el.classList.remove('formula-src-input-highlight'));
    }

    function paintFormulaHighlights(depElements) {
        (depElements || []).filter(Boolean).forEach(el => {
            if (el.dataset.formulaPrevStyle === undefined) {
                el.dataset.formulaPrevStyle = el.getAttribute('style') || '';
            }
            el.classList.add('formula-src-highlight');
            el.style.setProperty('background-color', '#FFC107', 'important');
            el.style.setProperty('color', '#111', 'important');
            el.style.setProperty('border', '3px solid #FF3D00', 'important');
            el.style.setProperty('outline', '3px solid #FF3D00', 'important');
            el.style.setProperty('outline-offset', '-3px', 'important');
            el.style.setProperty('box-shadow', 'inset 0 0 0 9999px rgba(255, 193, 7, .88), inset 0 0 0 3px #FF3D00, 0 0 0 1px #fff', 'important');
            el.style.setProperty('position', 'relative', 'important');
            el.style.setProperty('z-index', '3', 'important');
            const inputLike = el.querySelector('input, select, textarea, [contenteditable="true"], [contenteditable=""], .form-control');
            if (inputLike) inputLike.classList.add('formula-src-input-highlight');
        });
    }

    function resolveFormulaHighlightElements(state) {
        if (!state || !state.depTargets || !state.depTargets.length) return [];

        const rows = new Set([state.trReal, state.trClicked].filter(Boolean));

        if (state.idFuncionario) {
            document.querySelectorAll(`td[data-id="${state.idFuncionario}"]`).forEach(cell => {
                const row = cell.closest('tr');
                if (row) rows.add(row);
            });
        }

        if (state.rowIndexInSection >= 0) {
            document.querySelectorAll('tbody').forEach(tbody => {
                const row = tbody.children[state.rowIndexInSection];
                if (row && row.tagName === 'TR') rows.add(row);
            });
        }

        const found = [];
        state.depTargets.forEach(target => {
            const selector = `td[data-table="${target.table}"][data-field="${target.field}"]`;
            rows.forEach(row => {
                row.querySelectorAll(selector).forEach(cell => found.push(cell));
            });
            if (state.idFuncionario) {
                document.querySelectorAll(
                    `td[data-table="${target.table}"][data-field="${target.field}"][data-id="${state.idFuncionario}"]`
                ).forEach(cell => found.push(cell));
            }
        });

        return Array.from(new Set(found.filter(Boolean)));
    }

    function applyFormulaHighlights(depElements, state) {
        clearFormulaHighlights();
        formulaHighlightState = state || null;
        paintFormulaHighlights(depElements);
    }

    function refreshFormulaHighlights() {
        if (!formulaHighlightState) return;
        const nextElements = resolveFormulaHighlightElements(formulaHighlightState);
        document.querySelectorAll('.formula-src-highlight').forEach(el => {
            el.classList.remove('formula-src-highlight');
            if (el.dataset.formulaPrevStyle !== undefined) {
                el.setAttribute('style', el.dataset.formulaPrevStyle);
                delete el.dataset.formulaPrevStyle;
            } else {
                el.removeAttribute('style');
            }
        });
        document.querySelectorAll('.formula-src-input-highlight').forEach(el => el.classList.remove('formula-src-input-highlight'));
        paintFormulaHighlights(nextElements);
    }

    function enableFormulaPopoverDrag() {
        const popoverEl = document.querySelector('.popover.formula-popover.show');
        if (!popoverEl || popoverEl.dataset.dragReady === '1') return;

        const handle = popoverEl.querySelector('.popover-header') || popoverEl;
        let closeBtn = popoverEl.querySelector('.formula-popover-close');
        if (handle && !closeBtn) {
            const titleWrap = document.createElement('span');
            titleWrap.className = 'formula-popover-title';
            titleWrap.textContent = handle.textContent.trim();
            handle.textContent = '';
            handle.appendChild(titleWrap);

            closeBtn = document.createElement('button');
            closeBtn.type = 'button';
            closeBtn.className = 'formula-popover-close';
            closeBtn.setAttribute('aria-label', 'Cerrar');
            closeBtn.innerHTML = '&times;';
            handle.appendChild(closeBtn);
        }

        let dragging = false;
        let startX = 0;
        let startY = 0;
        let startLeft = 0;
        let startTop = 0;

        function clamp(value, min, max) {
            return Math.min(max, Math.max(min, value));
        }

        function onPointerMove(ev) {
            if (!dragging) return;
            const dx = ev.clientX - startX;
            const dy = ev.clientY - startY;
            const maxLeft = Math.max(0, window.innerWidth - popoverEl.offsetWidth);
            const maxTop = Math.max(0, window.innerHeight - popoverEl.offsetHeight);
            const nextLeft = clamp(startLeft + dx, 0, maxLeft);
            const nextTop = clamp(startTop + dy, 0, maxTop);
            popoverEl.style.left = `${nextLeft}px`;
            popoverEl.style.top = `${nextTop}px`;
            ev.preventDefault();
        }

        function stopDragging() {
            if (!dragging) return;
            dragging = false;
            window.removeEventListener('pointermove', onPointerMove);
            window.removeEventListener('pointerup', stopDragging);
            window.removeEventListener('pointercancel', stopDragging);
        }

        function onPointerDown(ev) {
            if (ev.button !== undefined && ev.button !== 0) return;
            if (ev.target.closest('.formula-popover-close')) return;
            const rect = popoverEl.getBoundingClientRect();
            popoverEl.style.position = 'fixed';
            popoverEl.style.margin = '0';
            popoverEl.style.left = `${rect.left}px`;
            popoverEl.style.top = `${rect.top}px`;
            popoverEl.style.transform = 'none';
            popoverEl.style.inset = 'auto';
            startX = ev.clientX;
            startY = ev.clientY;
            startLeft = rect.left;
            startTop = rect.top;
            dragging = true;
            window.addEventListener('pointermove', onPointerMove);
            window.addEventListener('pointerup', stopDragging);
            window.addEventListener('pointercancel', stopDragging);
            ev.preventDefault();
        }

        function onCloseClick(ev) {
            ev.preventDefault();
            ev.stopPropagation();
            closeFormulaPopover();
        }

        handle.addEventListener('pointerdown', onPointerDown);
        if (closeBtn) {
            closeBtn.addEventListener('click', onCloseClick);
        }
        popoverEl.dataset.dragReady = '1';

        formulaPopoverDragCleanup = function() {
            stopDragging();
            handle.removeEventListener('pointerdown', onPointerDown);
            if (closeBtn) {
                closeBtn.removeEventListener('click', onCloseClick);
            }
            delete popoverEl.dataset.dragReady;
        };
    }

    function closeFormulaPopover() {
        if (formulaPopoverDragCleanup) {
            formulaPopoverDragCleanup();
            formulaPopoverDragCleanup = null;
        }
        if (formulaPopoverInstance) {
            formulaPopoverInstance.dispose();
            formulaPopoverInstance = null;
        }
        formulaPopoverAnchor = null;
        clearFormulaHighlights();
    }

    function modalCalculoAuto(opts) {
        ensureFormulaUiOnce();
        const anchorEl = opts.anchorEl || null;
        if (formulaPopoverInstance && formulaPopoverAnchor === anchorEl) {
            closeFormulaPopover();
            return;
        }

        applyFormulaHighlights(opts.depElements || [], opts.highlightState || null);

        const depHtml = (opts.depLabels && opts.depLabels.length)
            ? `<div style="font-size:12px;margin:8px 0 0;"><strong>Entradas involucradas:</strong> ${opts.depLabels.join(' + ')}</div>`
            : '';

        const bodyHtml = `
            <p>El valor correspondiente a <b>${opts.campo}</b> se <b>calcula automáticamente</b>.</p>
            <p>En este caso, se obtiene a partir de <b>${opts.desde}</b>.</p>
            <div class="formula-box">
                <div class="formula-title">Detalle del cálculo</div>
                ${opts.detalleHtml}
                ${depHtml}
                <div class="formula-code">${opts.formula}</div>
                <div class="formula-result">Resultado: ${opts.resultado}</div>
            </div>
            ${opts.extraHtml || ''}
            <p class="mt-2 text-muted" style="font-size:13px;">
                Este dato no puede ser modificado manualmente desde esta pantalla.
            </p>
        `;

        if (window.bootstrap && window.bootstrap.Popover && anchorEl) {
            closeFormulaPopover();
            formulaPopoverAnchor = anchorEl;
            formulaPopoverInstance = new window.bootstrap.Popover(anchorEl, {
                title: 'Validación de información',
                content: bodyHtml,
                html: true,
                trigger: 'manual',
                placement: 'auto',
                container: 'body',
                sanitize: false,
                customClass: 'formula-popover'
            });
            formulaPopoverInstance.show();
            setTimeout(enableFormulaPopoverDrag, 0);
            return;
        }

        Swal.fire({
            icon: 'info',
            title: 'Validación de información',
            html: bodyHtml,
            confirmButtonText: 'Entendido',
            buttonsStyling: false,
            allowOutsideClick: false,
            allowEscapeKey: false,
            customClass: {
                popup: 'modal-nice',
                title: 'modal-nice-title',
                htmlContainer: 'modal-nice-body',
                actions: 'modal-nice-actions',
                confirmButton: 'btn-cc btn-ok'
            }
        }).finally(closeFormulaPopover);
    }

    document.addEventListener('click', function(ev) {
        const td = ev.target.closest('td[data-table="horas_lectivas_docente"][data-field="hl_total"],td[data-table="horas_no_lectivas_docente"][data-field="total"],td[data-table="horas_tecnico_pedagogicas_docente"][data-field="total"],td[data-table="horas_no_docentes_docente"][data-field="total_horas_no_docentes"],td[data-table="funcionario_contrato"][data-field="hl_cronologicas"],td[data-table="funcionario_contrato"][data-field="hora_tecnico_ped_cronologicas"],td[data-table="funcionario_contrato"][data-field="horas_no_docentes_cronologicas"],td[data-table="funcionario_contrato"][data-field="horas_no_lectivas_cronologicas"],td[data-table="funcionario_contrato"][data-field="porcentaje_hl_ht"],td[data-table="funcionario_contrato"][data-field="porcentaje_hnl_ht"]');
        if (!td) return;

        const trClicked = td.closest('tr');
        if (!trClicked) return;
        const idFromRow = String(
            trClicked.querySelector('[data-id]')?.dataset?.id ||
            td.dataset.id ||
            ''
        ).trim();
        const trReal = (idFromRow && typeof obtenerFilaDocenteReal === 'function')
            ? (obtenerFilaDocenteReal(trClicked, idFromRow) || trClicked)
            : trClicked;
        const idFuncionario = String(
            td.dataset.id ||
            trReal.querySelector('[data-id]')?.dataset?.id ||
            trClicked.querySelector('[data-id]')?.dataset?.id ||
            ''
        ).trim();
        const table = td.dataset.table || '';
        const field = td.dataset.field;
        const rowIndexInSection = trClicked.parentElement
            ? Array.from(trClicked.parentElement.children).indexOf(trClicked)
            : -1;

        const getRowsByFuncionario = () => {
            const rows = new Set([trReal, trClicked].filter(Boolean));

            if (idFuncionario) {
                document.querySelectorAll(`td[data-id="${idFuncionario}"]`).forEach(cell => {
                    const row = cell.closest('tr');
                    if (row) rows.add(row);
                });
            }

            if (rowIndexInSection >= 0) {
                document.querySelectorAll('tbody').forEach(tbody => {
                    const row = tbody.children[rowIndexInSection];
                    if (row && row.tagName === 'TR') rows.add(row);
                });
            }

            return Array.from(rows);
        };
        const getTd = (selector) => trReal.querySelector(selector) || trClicked.querySelector(selector);
        const getTds = (selector) => {
            const local = [...trReal.querySelectorAll(selector), ...trClicked.querySelectorAll(selector)];
            return Array.from(new Set(local.filter(Boolean)));
        };
        const getTdsByField = (tableName, fieldName) => {
            const local = getTds(`[data-table="${tableName}"][data-field="${fieldName}"]`);
            const byRow = getRowsByFuncionario().flatMap(row =>
                Array.from(row.querySelectorAll(`td[data-table="${tableName}"][data-field="${fieldName}"]`))
            );
            const global = idFuncionario
                ? Array.from(document.querySelectorAll(
                    `td[data-table="${tableName}"][data-field="${fieldName}"][data-id="${idFuncionario}"]`
                ))
                : [];
            return Array.from(new Set([...local, ...byRow, ...global].filter(Boolean)));
        };

        const tdHlTotal = getTd('[data-table="horas_lectivas_docente"][data-field="hl_total"]');
        const tdHlAsig1 = getTd('[data-table="horas_lectivas_docente"][data-field="hl_asig1"]');
        const tdHlAsig2 = getTd('[data-table="horas_lectivas_docente"][data-field="hl_asig2"]');
        const tdHlAsig3 = getTd('[data-table="horas_lectivas_docente"][data-field="hl_asig3"]');
        const tdHlElectiva = getTd('[data-table="horas_lectivas_docente"][data-field="hl_electiva"]');
        const tdHlAcompCoach = getTd('[data-table="horas_lectivas_docente"][data-field="hl_acomp_coach"]');
        const tdHlFormAsamblea = getTd('[data-table="horas_lectivas_docente"][data-field="hl_form_asamblea"]');
        const tdPlanificacion = getTd('[data-table="horas_no_lectivas_docente"][data-field="planificacion"]');
        const tdJefaturaCurso = getTd('[data-table="horas_no_lectivas_docente"][data-field="jefatura_curso"]');
        const tdTutoria = getTd('[data-table="horas_no_lectivas_docente"][data-field="tutoria"]');
        const tdPerfMartes = getTd('[data-table="horas_no_lectivas_docente"][data-field="perfeccionamiento_martes"]');
        const tdAcademiaContrato = getTd('[data-table="horas_no_lectivas_docente"][data-field="academia_contrato"]');
        const tdExtraProgramaticas = getTd('[data-table="horas_no_lectivas_docente"][data-field="extra_programaticas"]');
        const tdLaboratorio = getTd('[data-table="horas_no_lectivas_docente"][data-field="laboratorio"]');
        const tdEncargadoEpc = getTd('[data-table="horas_no_lectivas_docente"][data-field="encargado_epc"]');
        const tdTurnoAlmuerzo = getTd('[data-table="horas_no_lectivas_docente"][data-field="turno_almuerzo"]');
        const tdTurnoPatio = getTd('[data-table="horas_no_lectivas_docente"][data-field="turno_patio"]');
        const tdTurnoEntradaSalida = getTd('[data-table="horas_no_lectivas_docente"][data-field="turno_entrada_salida"]');
        const tdOtrasHorasHnl = getTd('[data-table="horas_no_lectivas_docente"][data-field="otras_horas"]');
        const tdHtpCoordinacion = getTd('[data-table="horas_tecnico_pedagogicas_docente"][data-field="coordinacion"]');
        const tdHtpJefeDepto = getTd('[data-table="horas_tecnico_pedagogicas_docente"][data-field="jefe_departamento"]');
        const tdHtpEncargadoUtp = getTd('[data-table="horas_tecnico_pedagogicas_docente"][data-field="encargado_utp"]');
        const tdHtpOtrasHoras = getTd('[data-table="horas_tecnico_pedagogicas_docente"][data-field="otras_horas"]');
        const tdNoDocHoras = getTd('[data-table="horas_no_docentes_docente"][data-field="horas"]');
        const tdTurnoLect = getTd('[data-table="horas_lectivas_docente"][data-field="hl_turno_lectura"]');
        const tdHtpTotal = getTd('[data-table="horas_tecnico_pedagogicas_docente"][data-field="total"]');
        const tdNoDocTotal = getTd('[data-table="horas_no_docentes_docente"][data-field="total_horas_no_docentes"]');
        const tdHlCrono = getTd('[data-table="funcionario_contrato"][data-field="hl_cronologicas"]');
        const tdHtpCrono = getTd('[data-table="funcionario_contrato"][data-field="hora_tecnico_ped_cronologicas"]');
        const tdNoDocCrono = getTd('[data-table="funcionario_contrato"][data-field="horas_no_docentes_cronologicas"]');
        const tdHnlCrono = getTd('[data-table="funcionario_contrato"][data-field="horas_no_lectivas_cronologicas"]');
        const tdHtotalTxt = getTd('[data-table="funcionario_anexo"][data-field="htotal"]');
        const tdHorasTotalClasif = getTd('[data-table="clasificacion_docente"][data-field="horas_total"]');

        const hlTotal = numCell(tdHlTotal);
        const hlAsig1 = numCell(tdHlAsig1);
        const hlAsig2 = numCell(tdHlAsig2);
        const hlAsig3 = numCell(tdHlAsig3);
        const hlElectiva = numCell(tdHlElectiva);
        const hlAcompCoach = numCell(tdHlAcompCoach);
        const hlFormAsamblea = numCell(tdHlFormAsamblea);
        const planificacion = numCell(tdPlanificacion);
        const jefaturaCurso = numCell(tdJefaturaCurso);
        const tutoria = numCell(tdTutoria);
        const perfeccionamientoMartes = numCell(tdPerfMartes);
        const academiaContrato = numCell(tdAcademiaContrato);
        const extraProgramaticas = numCell(tdExtraProgramaticas);
        const laboratorio = numCell(tdLaboratorio);
        const encargadoEpc = numCell(tdEncargadoEpc);
        const turnoAlmuerzo = numCell(tdTurnoAlmuerzo);
        const turnoPatio = numCell(tdTurnoPatio);
        const turnoEntradaSalida = numCell(tdTurnoEntradaSalida);
        const otrasHorasHnl = numCell(tdOtrasHorasHnl);
        const htpCoordinacion = numCell(tdHtpCoordinacion);
        const htpJefeDepto = numCell(tdHtpJefeDepto);
        const htpEncargadoUtp = numCell(tdHtpEncargadoUtp);
        const htpOtrasHoras = numCell(tdHtpOtrasHoras);
        const noDocHoras = numCell(tdNoDocHoras);
        const turnoLectura = numCell(tdTurnoLect);
        const htpTotal = numCell(tdHtpTotal);
        const noDocTotal = numCell(tdNoDocTotal);
        const hlCrono = numCell(tdHlCrono);
        const htpCrono = numCell(tdHtpCrono);
        const noDocCrono = numCell(tdNoDocCrono);
        const hnlCrono = numCell(tdHnlCrono);
        const horasTotalClasif = numCell(tdHorasTotalClasif);
        const htotalRaw = (tdHtotalTxt?.textContent || '').trim();
        const hhmm = htotalRaw.match(/(\d{1,2})\s*:\s*(\d{2})/);
        const jornada = hhmm ? (parseInt(hhmm[1], 10) + (parseInt(hhmm[2], 10) / 60)) : numCell(tdHtotalTxt);
        const base = hlCrono + hnlCrono;

        let opts = null;
        if (table === 'horas_lectivas_docente' && field === 'hl_total') {
            const r = hlAsig1 + hlAsig2 + hlAsig3 + hlElectiva + hlAcompCoach + hlFormAsamblea + turnoLectura;
            opts = {
                campo: 'HL Total',
                desde: 'Asignaturas, Electiva, Acomp./Co-Teacher, Formación Asamblea y Turno Lectura',
                formula: 'HL Asig 1 + HL Asig 2 + HL Asig 3 + HL Electiva + HL Acomp./Co-Teacher + HL Formación Asamblea + Turno Lectura',
                detalleHtml: `<div style="font-size:12px;"><strong>HL Asig 1:</strong> ${fmt2(hlAsig1)}</div><div style="font-size:12px;"><strong>HL Asig 2:</strong> ${fmt2(hlAsig2)}</div><div style="font-size:12px;"><strong>HL Asig 3:</strong> ${fmt2(hlAsig3)}</div><div style="font-size:12px;"><strong>HL Electiva:</strong> ${fmt2(hlElectiva)}</div><div style="font-size:12px;"><strong>HL Acomp./Co-Teacher:</strong> ${fmt2(hlAcompCoach)}</div><div style="font-size:12px;"><strong>HL Formación Asamblea:</strong> ${fmt2(hlFormAsamblea)}</div><div style="font-size:12px;"><strong>Turno Lectura:</strong> ${fmt2(turnoLectura)}</div>`,
                resultado: fmt2(r),
                depElements: [
                    ...getTdsByField('horas_lectivas_docente', 'hl_asig1'),
                    ...getTdsByField('horas_lectivas_docente', 'hl_asig2'),
                    ...getTdsByField('horas_lectivas_docente', 'hl_asig3'),
                    ...getTdsByField('horas_lectivas_docente', 'hl_electiva'),
                    ...getTdsByField('horas_lectivas_docente', 'hl_acomp_coach'),
                    ...getTdsByField('horas_lectivas_docente', 'hl_form_asamblea'),
                    ...getTdsByField('horas_lectivas_docente', 'hl_turno_lectura')
                ],
                depLabels: ['HL Asig 1', 'HL Asig 2', 'HL Asig 3', 'HL Electiva', 'HL Acomp./Co-Teacher', 'HL Formación Asamblea', 'Turno Lectura'],
                highlightState: {
                    idFuncionario,
                    rowIndexInSection,
                    trClicked,
                    trReal,
                    depTargets: [
                        { table: 'horas_lectivas_docente', field: 'hl_asig1' },
                        { table: 'horas_lectivas_docente', field: 'hl_asig2' },
                        { table: 'horas_lectivas_docente', field: 'hl_asig3' },
                        { table: 'horas_lectivas_docente', field: 'hl_electiva' },
                        { table: 'horas_lectivas_docente', field: 'hl_acomp_coach' },
                        { table: 'horas_lectivas_docente', field: 'hl_form_asamblea' },
                        { table: 'horas_lectivas_docente', field: 'hl_turno_lectura' }
                    ]
                }
            };
        } else if (table === 'horas_no_lectivas_docente' && field === 'total') {
            const r = planificacion + jefaturaCurso + tutoria + perfeccionamientoMartes + academiaContrato + extraProgramaticas + laboratorio + encargadoEpc + turnoAlmuerzo + turnoPatio + turnoEntradaSalida + otrasHorasHnl;
            opts = {
                campo: 'HNL Total',
                desde: 'Planificación y componentes de horas no lectivas',
                formula: 'Planificación + Jefatura + Tutoría + Perfeccionamiento + Academia + Extra programáticas + Laboratorio + Encargado EPC + Turno almuerzo + Turno patio + Turno entrada/salida + Otras horas',
                detalleHtml: `<div style="font-size:12px;"><strong>Planificación:</strong> ${fmt2(planificacion)}</div><div style="font-size:12px;"><strong>Jefatura Curso:</strong> ${fmt2(jefaturaCurso)}</div><div style="font-size:12px;"><strong>Tutoría:</strong> ${fmt2(tutoria)}</div><div style="font-size:12px;"><strong>Perfeccionamiento Martes:</strong> ${fmt2(perfeccionamientoMartes)}</div><div style="font-size:12px;"><strong>Academia Contrato:</strong> ${fmt2(academiaContrato)}</div><div style="font-size:12px;"><strong>Extra Programáticas:</strong> ${fmt2(extraProgramaticas)}</div><div style="font-size:12px;"><strong>Laboratorio:</strong> ${fmt2(laboratorio)}</div><div style="font-size:12px;"><strong>Encargado EPC:</strong> ${fmt2(encargadoEpc)}</div><div style="font-size:12px;"><strong>Turno Almuerzo:</strong> ${fmt2(turnoAlmuerzo)}</div><div style="font-size:12px;"><strong>Turno Patio:</strong> ${fmt2(turnoPatio)}</div><div style="font-size:12px;"><strong>Turno Entrada/Salida:</strong> ${fmt2(turnoEntradaSalida)}</div><div style="font-size:12px;"><strong>Otras Horas:</strong> ${fmt2(otrasHorasHnl)}</div>`,
                resultado: fmt2(r),
                depElements: [
                    ...getTdsByField('horas_no_lectivas_docente', 'planificacion'),
                    ...getTdsByField('horas_no_lectivas_docente', 'jefatura_curso'),
                    ...getTdsByField('horas_no_lectivas_docente', 'tutoria'),
                    ...getTdsByField('horas_no_lectivas_docente', 'perfeccionamiento_martes'),
                    ...getTdsByField('horas_no_lectivas_docente', 'academia_contrato'),
                    ...getTdsByField('horas_no_lectivas_docente', 'extra_programaticas'),
                    ...getTdsByField('horas_no_lectivas_docente', 'laboratorio'),
                    ...getTdsByField('horas_no_lectivas_docente', 'encargado_epc'),
                    ...getTdsByField('horas_no_lectivas_docente', 'turno_almuerzo'),
                    ...getTdsByField('horas_no_lectivas_docente', 'turno_patio'),
                    ...getTdsByField('horas_no_lectivas_docente', 'turno_entrada_salida'),
                    ...getTdsByField('horas_no_lectivas_docente', 'otras_horas')
                ],
                depLabels: ['Planificación', 'Jefatura Curso', 'Tutoría', 'Perfeccionamiento', 'Academia', 'Extra programáticas', 'Laboratorio', 'Encargado EPC', 'Turno almuerzo', 'Turno patio', 'Turno entrada/salida', 'Otras horas'],
                highlightState: {
                    idFuncionario,
                    rowIndexInSection,
                    trClicked,
                    trReal,
                    depTargets: [
                        { table: 'horas_no_lectivas_docente', field: 'planificacion' },
                        { table: 'horas_no_lectivas_docente', field: 'jefatura_curso' },
                        { table: 'horas_no_lectivas_docente', field: 'tutoria' },
                        { table: 'horas_no_lectivas_docente', field: 'perfeccionamiento_martes' },
                        { table: 'horas_no_lectivas_docente', field: 'academia_contrato' },
                        { table: 'horas_no_lectivas_docente', field: 'extra_programaticas' },
                        { table: 'horas_no_lectivas_docente', field: 'laboratorio' },
                        { table: 'horas_no_lectivas_docente', field: 'encargado_epc' },
                        { table: 'horas_no_lectivas_docente', field: 'turno_almuerzo' },
                        { table: 'horas_no_lectivas_docente', field: 'turno_patio' },
                        { table: 'horas_no_lectivas_docente', field: 'turno_entrada_salida' },
                        { table: 'horas_no_lectivas_docente', field: 'otras_horas' }
                    ]
                }
            };
        } else if (table === 'horas_tecnico_pedagogicas_docente' && field === 'total') {
            const r = htpCoordinacion + htpJefeDepto + htpEncargadoUtp + htpOtrasHoras;
            opts = {
                campo: 'HTP Total',
                desde: 'Coordinación, Jefe Depto., Encargado UTP y Otras horas',
                formula: 'Coordinación + Jefe Depto. + Encargado UTP + Otras horas',
                detalleHtml: `<div style="font-size:12px;"><strong>Coordinación:</strong> ${fmt2(htpCoordinacion)}</div><div style="font-size:12px;"><strong>Jefe Depto.:</strong> ${fmt2(htpJefeDepto)}</div><div style="font-size:12px;"><strong>Encargado UTP:</strong> ${fmt2(htpEncargadoUtp)}</div><div style="font-size:12px;"><strong>Otras horas:</strong> ${fmt2(htpOtrasHoras)}</div>`,
                resultado: fmt2(r),
                depElements: [
                    ...getTdsByField('horas_tecnico_pedagogicas_docente', 'coordinacion'),
                    ...getTdsByField('horas_tecnico_pedagogicas_docente', 'jefe_departamento'),
                    ...getTdsByField('horas_tecnico_pedagogicas_docente', 'encargado_utp'),
                    ...getTdsByField('horas_tecnico_pedagogicas_docente', 'otras_horas')
                ],
                depLabels: ['Coordinación', 'Jefe Depto.', 'Encargado UTP', 'Otras horas'],
                highlightState: {
                    idFuncionario,
                    rowIndexInSection,
                    trClicked,
                    trReal,
                    depTargets: [
                        { table: 'horas_tecnico_pedagogicas_docente', field: 'coordinacion' },
                        { table: 'horas_tecnico_pedagogicas_docente', field: 'jefe_departamento' },
                        { table: 'horas_tecnico_pedagogicas_docente', field: 'encargado_utp' },
                        { table: 'horas_tecnico_pedagogicas_docente', field: 'otras_horas' }
                    ]
                }
            };
        } else if (table === 'horas_no_docentes_docente' && field === 'total_horas_no_docentes') {
            const r = noDocHoras;
            opts = {
                campo: 'Total Horas No Docentes',
                desde: 'Horas no docentes',
                formula: 'Total No Docentes = Horas no docentes',
                detalleHtml: `<div style="font-size:12px;"><strong>Horas No Docentes:</strong> ${fmt2(noDocHoras)}</div>`,
                resultado: fmt2(r),
                depElements: [
                    ...getTdsByField('horas_no_docentes_docente', 'horas')
                ],
                depLabels: ['Horas No Docentes'],
                highlightState: {
                    idFuncionario,
                    rowIndexInSection,
                    trClicked,
                    trReal,
                    depTargets: [
                        { table: 'horas_no_docentes_docente', field: 'horas' }
                    ]
                }
            };
        } else if (field === 'hl_cronologicas') {
            const tdHlTotalDeps = getTdsByField('horas_lectivas_docente', 'hl_total');
            const r = hlTotal * 40 / 60;
            opts = {
                campo: 'HL Cronológicas',
                desde: 'HL total',
                formula: 'HL Total x 40 / 60',
                detalleHtml: `<div style="font-size:12px;"><strong>HL Total:</strong> ${fmt2(hlTotal)}</div>`,
                resultado: fmt2(r),
                depElements: tdHlTotalDeps,
                depLabels: ['HL Total'],
                highlightState: {
                    idFuncionario,
                    rowIndexInSection,
                    trClicked,
                    trReal,
                    depTargets: [
                        { table: 'horas_lectivas_docente', field: 'hl_total' }
                    ]
                }
            };
        } else if (field === 'hora_tecnico_ped_cronologicas') {
            const r = htpTotal * 40 / 60;
            opts = {
                campo: 'HTP Cronológicas',
                desde: 'HTP total',
                formula: 'HTP Total x 40 / 60',
                detalleHtml: `<div style="font-size:12px;"><strong>HTP Total:</strong> ${fmt2(htpTotal)}</div>`,
                resultado: fmt2(r),
                depElements: getTdsByField('horas_tecnico_pedagogicas_docente', 'total'),
                depLabels: ['HTP Total'],
                highlightState: {
                    idFuncionario,
                    rowIndexInSection,
                    trClicked,
                    trReal,
                    depTargets: [
                        { table: 'horas_tecnico_pedagogicas_docente', field: 'total' }
                    ]
                }
            };
        } else if (field === 'horas_no_docentes_cronologicas') {
            const r = noDocTotal * 40 / 60;
            opts = {
                campo: 'No Docentes Cronológicas',
                desde: 'Total horas no docentes',
                formula: 'Total No Docentes x 40 / 60',
                detalleHtml: `<div style="font-size:12px;"><strong>Total No Docentes:</strong> ${fmt2(noDocTotal)}</div>`,
                resultado: fmt2(r),
                depElements: getTdsByField('horas_no_docentes_docente', 'total_horas_no_docentes'),
                depLabels: ['Total No Docentes'],
                highlightState: {
                    idFuncionario,
                    rowIndexInSection,
                    trClicked,
                    trReal,
                    depTargets: [
                        { table: 'horas_no_docentes_docente', field: 'total_horas_no_docentes' }
                    ]
                }
            };
        } else if (field === 'horas_no_lectivas_cronologicas') {
            const r = jornada - hlCrono - htpCrono - noDocCrono;
            opts = {
                campo: 'HNL Cronológicas',
                desde: 'Jornada, HL Crono, HTP Crono y No Doc Crono',
                formula: 'Jornada - HL Crono - HTP Crono - No Doc Crono',
                detalleHtml: `<div style="font-size:12px;"><strong>Jornada:</strong> ${fmt2(jornada)}</div><div style="font-size:12px;"><strong>HL Crono:</strong> ${fmt2(hlCrono)}</div><div style="font-size:12px;"><strong>HTP Crono:</strong> ${fmt2(htpCrono)}</div><div style="font-size:12px;"><strong>No Doc Crono:</strong> ${fmt2(noDocCrono)}</div>`,
                resultado: fmt2(r),
                depElements: [
                    ...getTdsByField('funcionario_anexo', 'htotal'),
                    ...getTdsByField('funcionario_contrato', 'hl_cronologicas'),
                    ...getTdsByField('funcionario_contrato', 'hora_tecnico_ped_cronologicas'),
                    ...getTdsByField('funcionario_contrato', 'horas_no_docentes_cronologicas')
                ],
                depLabels: ['Jornada', 'HL Crono', 'HTP Crono', 'No Doc Crono'],
                highlightState: {
                    idFuncionario,
                    rowIndexInSection,
                    trClicked,
                    trReal,
                    depTargets: [
                        { table: 'funcionario_anexo', field: 'htotal' },
                        { table: 'funcionario_contrato', field: 'hl_cronologicas' },
                        { table: 'funcionario_contrato', field: 'hora_tecnico_ped_cronologicas' },
                        { table: 'funcionario_contrato', field: 'horas_no_docentes_cronologicas' }
                    ]
                }
            };
        } else if (field === 'porcentaje_hl_ht') {
            const r = base > 0 ? (hlCrono / base) * 100 : 0;
            opts = {
                campo: '% HL / HT',
                desde: 'HL Crono y HNL Crono',
                formula: '(HL Crono / (HL Crono + HNL Crono)) x 100',
                detalleHtml: `<div style="font-size:12px;"><strong>HL Crono:</strong> ${fmt2(hlCrono)}</div><div style="font-size:12px;"><strong>HNL Crono:</strong> ${fmt2(hnlCrono)}</div><div style="font-size:12px;"><strong>Base:</strong> ${fmt2(base)}</div>`,
                resultado: `${fmt2(r)}%`,
                depElements: [
                    ...getTdsByField('funcionario_contrato', 'hl_cronologicas'),
                    ...getTdsByField('funcionario_contrato', 'horas_no_lectivas_cronologicas')
                ],
                depLabels: ['HL Crono', 'HNL Crono'],
                highlightState: {
                    idFuncionario,
                    rowIndexInSection,
                    trClicked,
                    trReal,
                    depTargets: [
                        { table: 'funcionario_contrato', field: 'hl_cronologicas' },
                        { table: 'funcionario_contrato', field: 'horas_no_lectivas_cronologicas' }
                    ]
                }
            };
        } else if (field === 'porcentaje_hnl_ht') {
            const denominador = hnlCrono + hlCrono;
            const r = denominador > 0 ? (hlCrono / denominador) * 100 : 0;
            opts = {
                campo: '% HNL / HT',
                desde: 'HL Crono (calc_hl_cronologicas) y HNL Crono (dtotal)',
                formula: '(HL Crono / (HNL Crono + HL Crono)) x 100',
                detalleHtml: `<div style="font-size:12px;"><strong>HL Crono (calc_hl_cronologicas):</strong> ${fmt2(hlCrono)}</div><div style="font-size:12px;"><strong>HNL Crono (dtotal):</strong> ${fmt2(hnlCrono)}</div><div style="font-size:12px;"><strong>Denominador:</strong> ${fmt2(denominador)}</div>`,
                resultado: `${fmt2(r)}%`,
                depElements: [
                    ...getTdsByField('funcionario_contrato', 'hl_cronologicas'),
                    ...getTdsByField('funcionario_contrato', 'horas_no_lectivas_cronologicas')
                ],
                depLabels: ['calc_hl_cronologicas', 'dtotal'],
                highlightState: {
                    idFuncionario,
                    rowIndexInSection,
                    trClicked,
                    trReal,
                    depTargets: [
                        { table: 'funcionario_contrato', field: 'hl_cronologicas' },
                        { table: 'funcionario_contrato', field: 'horas_no_lectivas_cronologicas' }
                    ]
                }
            };
        } else if (table === 'clasificacion_docente' && field === 'horas_total') {
            opts = {
                campo: 'Horas Totales',
                desde: 'Jornada contractual (HT)',
                formula: 'Horas Totales = HT (Jornada contractual)',
                detalleHtml: `<div style="font-size:12px;"><strong>HT (Jornada):</strong> ${fmt2(jornada)}</div><div style="font-size:12px;"><strong>Horas Totales:</strong> ${fmt2(horasTotalClasif)}</div>`,
                resultado: fmt2(horasTotalClasif),
                depElements: [
                    ...getTdsByField('funcionario_anexo', 'htotal')
                ],
                depLabels: ['HT (Jornada contractual)'],
                highlightState: {
                    idFuncionario,
                    rowIndexInSection,
                    trClicked,
                    trReal,
                    depTargets: [
                        { table: 'funcionario_anexo', field: 'htotal' }
                    ]
                },
                extraHtml: `<p style="font-size:12px;margin:10px 0 0;">Este valor se utiliza como base para validaciones de distribución y cálculo de remuneraciones.</p>`
            };
        }

        if (!opts) return;
        opts.anchorEl = td;
        ev.preventDefault();
        ev.stopPropagation();
        ev.stopImmediatePropagation();
        modalCalculoAuto(opts);
    });


    // ================== EDITOR INLINE ==================

    document.addEventListener('click', async function(ev) {
        const td = ev.target.closest('td.editable');
        if (!td) return;
        if (td.dataset.readonly === '1') return;
        if (td.dataset.asigEnabled === '0') return;
        if (td.classList.contains('editing')) return;
        td.classList.add('editing');

        const type = td.dataset.type || 'text';
        const id = td.dataset.id || '';
        const table = td.dataset.table || '';
        const field = td.dataset.field || '';
        const colegio = td.dataset.colegio || '';
        const ano = td.dataset.ano || '';
        const optsStr = td.dataset.options || '';
        const role = td.dataset.role || ''; // 'horas' activa validaciones especiales

        const currentValue = (td.dataset.value != null) ?
            td.dataset.value :
            td.textContent.trim();

        let editor, options = [];

        if (type === 'select') {
            options = parseOptions(optsStr);
            editor = document.createElement('select');
            editor.className = 'form-select form-select-sm inline-editor';

            const sinOpcionVacia =
                table === 'clasificacion_docente' &&
                ['prof_jefe', 'jefe_departamento', 'coordinador'].includes(field);

            if (!sinOpcionVacia) {
                const optEmpty = document.createElement('option');
                optEmpty.value = '';
                optEmpty.textContent = (table === 'clasificacion_docente' && ['asignatura_1', 'asignatura_2', 'asignatura_3', 'electivo_depto', 'id_tipo_coordinador', 'id_nivel_educativo'].includes(field))
                    ? 'No Aplica'
                    : '————';
                editor.appendChild(optEmpty);
            }

            options.forEach(o => {
                const op = document.createElement('option');
                op.value = o.v;
                op.textContent = o.t || o.v || '————'; // muestra "X" si value = X
                editor.appendChild(op);
            });

            editor.value = String(currentValue || '');
        } else {
            editor = document.createElement('input');
            editor.type = 'text';
            editor.className = 'form-control form-control-sm inline-editor';
            editor.value = currentValue;
            if (role === 'horas' && typeof attachHoursBehavior === 'function') {
                editor.value = String(editor.value || '').replace('.', ',');
                attachHoursBehavior(editor, td);
            }
        }

        const originalHTML = td.innerHTML;
        td.innerHTML = '';
        td.appendChild(editor);
        editor.focus();
        if (type !== 'select') {
            try {
                editor.select();
            } catch (e) {}
        } else {
            requestAnimationFrame(() => {
                if (!td.classList.contains('editing') || !editor.isConnected) return;
                try {
                    editor.focus({
                        preventScroll: true
                    });
                } catch (e) {
                    editor.focus();
                }
                try {
                    if (typeof editor.showPicker === 'function') {
                        editor.showPicker();
                    }
                } catch (e) {}
            });
        }

        function restore(html) {
            td.innerHTML = html;
            td.classList.remove('editing');
        }

        function setText(label, valueForDataset) {
            if (originalHTML.includes('badge-auto')) {
                renderAutoBadgeCell(td, label);
            } else {
                td.textContent = label;
            }
            td.dataset.value = (typeof valueForDataset !== 'undefined' ?
                valueForDataset :
                label);
            td.classList.remove('editing');
        }

        function renderAutoBadgeCell(cell, label, titleText = 'Este valor se calcula automáticamente') {
            if (!cell) return;
            cell.innerHTML = `
                <div class="badge bg-secondary-subtle text-dark w-100 py-2 badge-auto"
                    title="${titleText}">
                    <i class="bi bi-calculator me-1"></i>
                    ${String(label ?? '')}
                    <span class="badge-auto-unit"></span>
                </div>
            `;
        }

        function esValorSi(raw) {
            const v = String(raw || '').trim().toLowerCase();
            return v === '1' || v === 'x' || v === 'si' || v === 'sí';
        }

        function formatoHorasCL(value) {
            return Number(normalizarNumeroCelda(value || '0')).toLocaleString('es-CL', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
        }

        async function decidirTutoriaAlMarcarProfesorJefe(tr, id, colegio, ano) {
            const tdAsig1 = tr?.querySelector('[data-table="clasificacion_docente"][data-field="asignatura_1"]');
            const tdTutoria = tr?.querySelector('[data-table="horas_no_lectivas_docente"][data-field="tutoria"]');
            const idAsignatura = String(tdAsig1?.dataset?.value || tdTutoria?.dataset?.asignatura || tdTutoria?.dataset?.idAsignatura || '0').trim();

            if (!tr || !id || !colegio || !ano || !idAsignatura || idAsignatura === '0') {
                return { ok: true, mode: 'keep' };
            }

            try {
                const payloadTutoria = new URLSearchParams({
                    id_funcionario: String(id),
                    colegio: String(colegio),
                    ano: String(ano),
                    id_asignatura: idAsignatura,
                    prof_jefe: '1'
                });

                const resp = await fetch('ajax/obtener_valor_tutoria.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
                    },
                    body: payloadTutoria.toString()
                });
                const data = await resp.json().catch(() => null);
                if (!(data && data.ok)) {
                    return { ok: true, mode: 'keep' };
                }

                const valorInstitucional = normalizarNumeroCelda(data.valor_default ?? '0');
                const valorDocente = data.valor_guardado === null || typeof data.valor_guardado === 'undefined'
                    ? normalizarNumeroCelda(tdTutoria?.dataset?.value || '0')
                    : normalizarNumeroCelda(data.valor_guardado);

                if (Math.abs(valorDocente - valorInstitucional) < 0.0001) {
                    return {
                        ok: true,
                        mode: 'equal',
                        valorDocente: valorDocente.toFixed(2),
                        valorInstitucional: valorInstitucional.toFixed(2)
                    };
                }

                if (typeof Swal === 'undefined') {
                    return { ok: true, mode: 'keep' };
                }

                const result = await Swal.fire({
                    icon: 'warning',
                    title: 'Validación de Tutoría',
                    html: `
                        <div class="tutoria-validacion">
                            <p class="tutoria-validacion__intro">Este docente será marcado como Profesor Jefe. Revisa qué valor de Tutoría quieres dejar registrado.</p>
                            <div class="tutoria-validacion__grid">
                                <div class="tutoria-validacion__card">
                                    <span class="tutoria-validacion__label">Valor actual</span>
                                    <strong>${formatoHorasCL(valorDocente)}</strong>
                                </div>
                                <div class="tutoria-validacion__card tutoria-validacion__card--primary">
                                    <span class="tutoria-validacion__label">Valor Sugerido por Seduc</span>
                                    <strong>${formatoHorasCL(valorInstitucional)}</strong>
                                </div>
                            </div>
                            <p class="tutoria-validacion__hint">Puedes mantener el valor actual, usar el recomendado o ingresar un valor manual.</p>
                        </div>
                    `,
                    showCancelButton: true,
                    showDenyButton: true,
                    confirmButtonText: 'Usar valor recomendado',
                    denyButtonText: 'Ingresar nuevo valor',
                    cancelButtonText: 'Mantener valor actual',
                    reverseButtons: true,
                    allowOutsideClick: false,
                    allowEscapeKey: false,
                    buttonsStyling: false,
                    customClass: {
                        popup: 'modal-nice modal-tutoria-validacion',
                        title: 'modal-nice-title',
                        htmlContainer: 'modal-nice-body',
                        actions: 'modal-nice-actions',
                        confirmButton: 'btn-cc btn-ok',
                        denyButton: 'btn-cc btn-ok',
                        cancelButton: 'btn-cc btn-cancel'
                    },
                    didOpen: (popup) => {
                        popup.querySelectorAll('.swal2-input, .swal2-select, .swal2-textarea, .swal2-file')
                            .forEach(el => { el.style.display = 'none'; });
                    }
                });

                let valorManual = null;
                if (result.isDenied) {
                    const manual = await Swal.fire({
                        icon: 'question',
                        title: 'Ingresar nuevo valor',
                        html: `
                            <div class="text-start">
                                <p class="mb-1">Valor institucional de referencia: <b>${formatoHorasCL(valorInstitucional)}</b></p>
                            </div>
                        `,
                        input: 'number',
                        inputValue: valorInstitucional.toFixed(2),
                        inputAttributes: {
                            min: '0',
                            step: '0.25'
                        },
                        showCancelButton: true,
                        confirmButtonText: 'Guardar',
                        cancelButtonText: 'Cancelar',
                        reverseButtons: true,
                        allowOutsideClick: false,
                        allowEscapeKey: true,
                        buttonsStyling: false,
                        customClass: {
                            popup: 'modal-nice',
                            title: 'modal-nice-title',
                            htmlContainer: 'modal-nice-body',
                            actions: 'modal-nice-actions',
                            confirmButton: 'btn-cc btn-ok',
                            cancelButton: 'btn-cc btn-cancel'
                        },
                        inputValidator: (value) => {
                            const raw = String(value ?? '').trim().replace(',', '.');
                            const n = Number(raw);
                            if (raw === '') return 'Ingresa un valor.';
                            if (!Number.isFinite(n) || n < 0) return 'El valor debe ser mayor o igual a 0.';
                            return null;
                        },
                        preConfirm: (value) => Number(String(value).replace(',', '.')).toFixed(2)
                    });

                    if (!manual.isConfirmed) {
                        return { ok: true, mode: 'keep' };
                    }
                    valorManual = String(manual.value || '0.00');
                }

                return {
                    ok: true,
                    mode: result.isConfirmed ? 'recommended' : (result.isDenied ? 'custom' : 'keep'),
                    valorDocente: valorDocente.toFixed(2),
                    valorInstitucional: valorInstitucional.toFixed(2),
                    valorInstitucionalLabel: formatoHorasCL(valorInstitucional),
                    valorManual: valorManual,
                    valorManualLabel: valorManual === null ? '' : formatoHorasCL(valorManual)
                };
            } catch (e) {
                console.error('No se pudo validar Tutoría al marcar Profesor Jefe:', e);
                return { ok: true, mode: 'keep' };
            }
        }

        async function cargarValidacionProfesorJefe(id, colegio, ano, profJefeVal) {
            const payload = new URLSearchParams({
                id_funcionario: String(id),
                id_colegio: String(colegio),
                ano: String(ano),
                prof_jefe: esValorSi(profJefeVal) ? '1' : '0'
            });

            const resp = await fetch('ajax/validar_profesor_jefe.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
                },
                body: payload.toString()
            });
            return resp.json().catch(() => null);
        }

        function filaValidacionProfesorJefe(nombre, actual, sugerido) {
            return `
                <div class="tutoria-validacion__grid" style="margin-top:10px">
                    <div class="tutoria-validacion__card">
                        <span class="tutoria-validacion__label">${nombre} actual</span>
                        <strong>${formatoHorasCL(actual)}</strong>
                    </div>
                    <div class="tutoria-validacion__card tutoria-validacion__card--primary">
                        <span class="tutoria-validacion__label">${nombre} sugerido</span>
                        <strong>${formatoHorasCL(sugerido)}</strong>
                    </div>
                </div>
            `;
        }

        async function pedirValoresManualesProfesorJefe(validacion) {
            const tut = validacion?.tutoria || {};
            const jef = validacion?.jefatura_curso || {};
            const manual = await Swal.fire({
                icon: 'question',
                title: 'Ingresar valores manuales',
                html: `
                    <div class="text-start">
                        <label class="form-label mb-1" for="pjManualTutoria">Tutoría</label>
                        <input id="pjManualTutoria" class="swal2-input" type="number" min="0" step="0.25" value="${Number(tut.actual || 0).toFixed(2)}">
                        <label class="form-label mb-1" for="pjManualJefatura">Jefatura de Curso</label>
                        <input id="pjManualJefatura" class="swal2-input" type="number" min="0" step="0.25" value="${Number(jef.actual || 0).toFixed(2)}">
                    </div>
                `,
                showCancelButton: true,
                confirmButtonText: 'Guardar',
                cancelButtonText: 'Cancelar',
                reverseButtons: true,
                allowOutsideClick: false,
                allowEscapeKey: true,
                buttonsStyling: false,
                customClass: {
                    popup: 'modal-nice',
                    title: 'modal-nice-title',
                    htmlContainer: 'modal-nice-body',
                    actions: 'modal-nice-actions',
                    confirmButton: 'btn-cc btn-ok',
                    cancelButton: 'btn-cc btn-cancel'
                },
                preConfirm: () => {
                    const rawTut = String(document.getElementById('pjManualTutoria')?.value || '').trim().replace(',', '.');
                    const rawJef = String(document.getElementById('pjManualJefatura')?.value || '').trim().replace(',', '.');
                    const nTut = Number(rawTut);
                    const nJef = Number(rawJef);
                    if (rawTut === '' || rawJef === '') {
                        Swal.showValidationMessage('Ingresa ambos valores.');
                        return false;
                    }
                    if (!Number.isFinite(nTut) || !Number.isFinite(nJef) || nTut < 0 || nJef < 0) {
                        Swal.showValidationMessage('Los valores deben ser mayores o iguales a 0.');
                        return false;
                    }
                    return {
                        tutoria: nTut.toFixed(2),
                        jefatura_curso: nJef.toFixed(2)
                    };
                }
            });

            return manual.isConfirmed ? manual.value : null;
        }

        async function validarProfesorJefe(tr, id, colegio, ano, nuevoProfJefe) {
            if (!tr || !id || !colegio || !ano || typeof Swal === 'undefined') {
                return { ok: true, accion: 'mantener' };
            }

            let validacion = null;
            try {
                validacion = await cargarValidacionProfesorJefe(id, colegio, ano, nuevoProfJefe);
            } catch (e) {
                console.error('No se pudo cargar validación de Profesor Jefe:', e);
            }

            if (!(validacion && validacion.ok)) {
                return { ok: true, accion: 'mantener' };
            }

            const tut = validacion.tutoria || {};
            const jef = validacion.jefatura_curso || {};

            if (!esValorSi(nuevoProfJefe)) {
                const baja = await Swal.fire({
                    icon: 'warning',
                    title: 'Validación de Profesor Jefe',
                    html: `
                        <div class="tutoria-validacion">
                            <p class="tutoria-validacion__intro">El docente dejará de estar marcado como Profesor Jefe. Decide qué hacer con los valores actuales.</p>
                            ${filaValidacionProfesorJefe('Tutoría', tut.actual || 0, 0)}
                            ${filaValidacionProfesorJefe('Jefatura de Curso', jef.actual || 0, 0)}
                        </div>
                    `,
                    showCancelButton: true,
                    confirmButtonText: 'Dejar ambos en 0,00',
                    cancelButtonText: 'Mantener valores actuales',
                    reverseButtons: true,
                    allowOutsideClick: false,
                    allowEscapeKey: false,
                    buttonsStyling: false,
                    customClass: {
                        popup: 'modal-nice modal-tutoria-validacion',
                        title: 'modal-nice-title',
                        htmlContainer: 'modal-nice-body',
                        actions: 'modal-nice-actions',
                        confirmButton: 'btn-cc btn-ok',
                        cancelButton: 'btn-cc btn-cancel'
                    }
                });

                return {
                    ok: true,
                    accion: baja.isConfirmed ? 'dejar_cero' : 'mantener',
                    validacion,
                    tutoria: baja.isConfirmed ? '0.00' : Number(tut.actual || 0).toFixed(2),
                    jefatura_curso: baja.isConfirmed ? '0.00' : Number(jef.actual || 0).toFixed(2)
                };
            }

            const result = await Swal.fire({
                icon: 'warning',
                title: 'Validación de Profesor Jefe',
                html: `
                    <div class="tutoria-validacion">
                        <p class="tutoria-validacion__intro">Este docente será marcado como Profesor Jefe. Revisa juntos los valores de Tutoría y Jefatura de Curso.</p>
                        ${filaValidacionProfesorJefe('Tutoría', tut.actual || 0, tut.sugerido || 0)}
                        ${filaValidacionProfesorJefe('Jefatura de Curso', jef.actual || 0, jef.sugerido || 0)}
                        <p class="tutoria-validacion__hint">Puedes mantener los valores actuales, usar los recomendados o ingresar valores manuales.</p>
                    </div>
                `,
                showCancelButton: true,
                showDenyButton: true,
                confirmButtonText: 'Usar valores recomendados',
                denyButtonText: 'Ingresar valores manuales',
                cancelButtonText: 'Mantener valores actuales',
                reverseButtons: true,
                allowOutsideClick: false,
                allowEscapeKey: false,
                buttonsStyling: false,
                customClass: {
                    popup: 'modal-nice modal-tutoria-validacion',
                    title: 'modal-nice-title',
                    htmlContainer: 'modal-nice-body',
                    actions: 'modal-nice-actions',
                    confirmButton: 'btn-cc btn-ok',
                    denyButton: 'btn-cc btn-ok',
                    cancelButton: 'btn-cc btn-cancel'
                },
                didOpen: (popup) => {
                    popup.querySelectorAll('.swal2-input, .swal2-select, .swal2-textarea, .swal2-file')
                        .forEach(el => { el.style.display = 'none'; });
                }
            });

            if (result.isDenied) {
                const manual = await pedirValoresManualesProfesorJefe(validacion);
                if (manual === null) {
                    return {
                        ok: true,
                        accion: 'mantener',
                        validacion,
                        tutoria: Number(tut.actual || 0).toFixed(2),
                        jefatura_curso: Number(jef.actual || 0).toFixed(2)
                    };
                }
                return {
                    ok: true,
                    accion: 'manual',
                    validacion,
                    tutoria: manual.tutoria,
                    jefatura_curso: manual.jefatura_curso
                };
            }

            if (result.isConfirmed) {
                return {
                    ok: true,
                    accion: 'recomendado',
                    validacion,
                    tutoria: Number(tut.sugerido || 0).toFixed(2),
                    jefatura_curso: Number(jef.sugerido || 0).toFixed(2)
                };
            }

            return {
                ok: true,
                accion: 'mantener',
                validacion,
                tutoria: Number(tut.actual || 0).toFixed(2),
                jefatura_curso: Number(jef.actual || 0).toFixed(2)
            };
        }

        async function guardarDecisionProfesorJefe(id, colegio, ano, decision) {
            if (!decision || decision.accion === 'mantener') {
                return { ok: true, accion: 'mantener' };
            }

            const payload = new URLSearchParams({
                id_funcionario: String(id),
                id_colegio: String(colegio),
                ano: String(ano),
                accion: String(decision.accion),
                tutoria: String(decision.tutoria || '0.00'),
                jefatura_curso: String(decision.jefatura_curso || '0.00')
            });

            const resp = await fetch('ajax/guardar_validacion_profesor_jefe.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
                },
                body: payload.toString()
            });
            return resp.json().catch(() => null);
        }

        function actualizarCeldaValidacionProfesorJefe(td, valor, sugerido, label) {
            if (!td) return;
            const fixed = Number(normalizarNumeroCelda(valor || '0')).toFixed(2);
            const sugFixed = Number(normalizarNumeroCelda(sugerido || '0')).toFixed(2);
            td.dataset.value = fixed;
            if (td.dataset.field === 'tutoria') {
                td.dataset.defaultTutoriaValue = sugFixed;
                td.dataset.defaultTutoriaLabel = formatoHorasCL(sugFixed);
                td.dataset.source = normalizarNumeroCelda(fixed) > 0 ? 'manual' : 'zero';
            }
            if (td.dataset.field === 'jefatura_curso') {
                td.dataset.defaultJefaturaValue = sugFixed;
                td.dataset.defaultJefaturaLabel = formatoHorasCL(sugFixed);
                td.dataset.valor_jefatura = sugFixed;
            }
            renderAutoBadgeCell(td, label || formatoHorasCL(fixed));
        }

        async function aplicarDecisionProfesorJefe(tr, id, colegio, ano, decision) {
            if (!decision || !decision.ok) return false;

            const tdTut = tr.querySelector('[data-table="horas_no_lectivas_docente"][data-field="tutoria"]');
            const tdJef = tr.querySelector('[data-table="horas_no_lectivas_docente"][data-field="jefatura_curso"]');
            const validacion = decision.validacion || {};
            const tutSug = validacion?.tutoria?.sugerido ?? 0;
            const jefSug = validacion?.jefatura_curso?.sugerido ?? 0;

            if (tdTut) tdTut.innerHTML = '<span class="saving-label">Guardando Tutoría…</span>';
            if (tdJef) tdJef.innerHTML = '<span class="saving-label">Guardando Jefatura…</span>';

            const guardado = await guardarDecisionProfesorJefe(id, colegio, ano, decision);
            if (!(guardado && guardado.ok)) {
                if (tdTut) actualizarCeldaValidacionProfesorJefe(tdTut, validacion?.tutoria?.actual ?? 0, tutSug);
                if (tdJef) actualizarCeldaValidacionProfesorJefe(tdJef, validacion?.jefatura_curso?.actual ?? 0, jefSug);
                if (typeof Swal !== 'undefined') {
                    Swal.fire('No se pudo guardar', (guardado && guardado.error) ? guardado.error : 'Intenta nuevamente.', 'error');
                }
                return false;
            }

            const tutValor = decision.tutoria ?? validacion?.tutoria?.actual ?? 0;
            const jefValor = decision.jefatura_curso ?? validacion?.jefatura_curso?.actual ?? 0;
            actualizarCeldaValidacionProfesorJefe(tdTut, tutValor, tutSug);
            actualizarCeldaValidacionProfesorJefe(tdJef, jefValor, jefSug);

            recalcularTotalHorasNoLectivas(tr);
            recalcularResumenHorasFila(tr);
            if (typeof window.aplicarAlertasTutoria === 'function') {
                window.aplicarAlertasTutoria(document);
            }
            if (typeof window.aplicarAlertasJefaturaCurso === 'function') {
                window.aplicarAlertasJefaturaCurso(document);
            }
            if (typeof recalcularTotalesPieTabla === 'function') {
                recalcularTotalesPieTabla();
            }
            return true;
        }

        function recalcularPlanificacionFila(tr, id, colegio, ano, overrides = {}) {
            if (!tr || !id || !colegio || !ano) {
                return Promise.resolve(false);
            }

            const trPlan = (typeof obtenerFilaDocenteReal === 'function')
                ? (obtenerFilaDocenteReal(tr, id) || tr)
                : tr;

            const tdAsig1 = document.querySelector(
                `[data-id="${id}"][data-table="clasificacion_docente"][data-field="asignatura_1"]`
            );
            const tdAsig2 = document.querySelector(
                `[data-id="${id}"][data-table="clasificacion_docente"][data-field="asignatura_2"]`
            );
            const tdAsig3 = document.querySelector(
                `[data-id="${id}"][data-table="clasificacion_docente"][data-field="asignatura_3"]`
            );
            const tdProf = document.querySelector(
                `[data-id="${id}"][data-table="clasificacion_docente"][data-field="prof_jefe"]`
            );

            const rawProfJefe = String(
                overrides.profJefeRaw ?? tdProf?.dataset.value ?? '0'
            ).trim().toLowerCase();
            const profJefePlan = (rawProfJefe === '1' || rawProfJefe === 'x' || rawProfJefe === 'si' || rawProfJefe === 'sí')
                ? '1'
                : '0';

            const payloadPlan = new URLSearchParams({
                idFuncionario: id,
                idColegio: colegio,
                ano: ano,
                profJefeRaw: profJefePlan,
                idAsig1: String(overrides.idAsig1 ?? tdAsig1?.dataset.value ?? '0').trim(),
                idAsig2: String(overrides.idAsig2 ?? tdAsig2?.dataset.value ?? '0').trim(),
                idAsig3: String(overrides.idAsig3 ?? tdAsig3?.dataset.value ?? '0').trim(),
                hl1: String(overrides.hl1 ?? trPlan.querySelector('[data-table="horas_lectivas_docente"][data-field="hl_asig1"]')?.dataset.value ?? '0'),
                hl2: String(overrides.hl2 ?? trPlan.querySelector('[data-table="horas_lectivas_docente"][data-field="hl_asig2"]')?.dataset.value ?? '0'),
                hl3: String(overrides.hl3 ?? trPlan.querySelector('[data-table="horas_lectivas_docente"][data-field="hl_asig3"]')?.dataset.value ?? '0'),
                hl_form_asamblea: String(overrides.hlFormAsamblea ?? trPlan.querySelector('[data-table="horas_lectivas_docente"][data-field="hl_form_asamblea"]')?.dataset.value ?? '0')
            });

            const tdPlan =
                trPlan.querySelector('[data-table="horas_no_lectivas_docente"][data-field="planificacion"]') ||
                trPlan.querySelector('[data-field="planificacion"]');

            const prevPlanHTML = tdPlan ? tdPlan.innerHTML : '';
            if (tdPlan) {
                tdPlan.innerHTML = '<span class="saving-label">Recalculando…</span>';
            }

            return fetch('ajax/recalcular_planificacion.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
                },
                body: payloadPlan.toString()
            })
                .then(r => r.json().catch(() => null))
                .then(plan => {
                    if (!(plan && plan.ok)) {
                        if (tdPlan) tdPlan.innerHTML = prevPlanHTML;
                        return false;
                    }

                    const v = (typeof plan.planificacion !== 'undefined') ? plan.planificacion : 0;
                    const n = parseFloat(String(v).replace(',', '.'));
                    const finalV = (isNaN(n) ? 0 : n).toFixed(2);
                    const planLabel = Number(finalV).toLocaleString('es-CL', {
                        minimumFractionDigits: 2,
                        maximumFractionDigits: 2
                    });

                    const tdsPlan = Array.from(document.querySelectorAll(
                        `td[data-id="${id}"][data-table="horas_no_lectivas_docente"][data-field="planificacion"]`
                    ));
                    const targetPlanCells = tdsPlan.length ? tdsPlan : (tdPlan ? [tdPlan] : []);

                    if (targetPlanCells.length) {
                        targetPlanCells.forEach((cell) => {
                            cell.dataset.value = finalV;
                            renderAutoBadgeCell(cell, planLabel);
                        });
                        recalcularTotalHorasNoLectivas(trPlan);
                        recalcularResumenHorasFila(trPlan);
                        return true;
                    }

                    if (tdPlan) {
                        tdPlan.innerHTML = prevPlanHTML;
                    }
                    return false;
                })
                .catch(() => {
                    if (tdPlan) tdPlan.innerHTML = prevPlanHTML;
                    return false;
                });
        }

        async function save() {
            let newVal;
            let horasNuevaAsignatura = null;
            const camposAsignatura = ['asignatura_1', 'asignatura_2', 'asignatura_3', 'electivo_depto'];

            if (type === 'select') {
                newVal = editor.value;

            } else if (role === 'horas') {
                if (typeof esHoraValidaConDataset === 'function' &&
                    typeof formatearHoras === 'function') {

                    if (!esHoraValidaConDataset(editor)) {
                        formatearHoras(editor, true);
                        if (!esHoraValidaConDataset(editor)) {
                            if (typeof vibrar === 'function') {
                                vibrar(editor,
                                    (typeof getHoursValidationMessage === 'function') ?
                                    getHoursValidationMessage(editor) :
                                    `Máximo permitido ${(parseFloat(editor.dataset.max || '54.00')).toFixed(2)}`
                                );
                            }
                            return;
                        }
                    }
                    formatearHoras(editor);
                    newVal = editor.value;
                } else {
                    const n = parseFloat(String(editor.value).replace(',', '.'));
                    if (isNaN(n)) {
                        editor.value = '';
                        if (typeof vibrar === 'function') vibrar(editor, 'Valor de horas no válido');
                        return;
                    }
                    newVal = n.toFixed(2);
                    editor.value = newVal;
                }

            } else {
                newVal = editor.value;
            }

            const esPerfeccionamientoMartes =
                table === 'horas_no_lectivas_docente' &&
                field === 'perfeccionamiento_martes';
            const perfValorColegioNum = esPerfeccionamientoMartes
                ? normalizarNumeroCelda(td.dataset.defaultColegioValue || '0')
                : 0;
            const perfValorActualNum = esPerfeccionamientoMartes
                ? normalizarNumeroCelda(currentValue || '0')
                : 0;
            const perfValorNuevoNum = esPerfeccionamientoMartes
                ? normalizarNumeroCelda(newVal || '0')
                : 0;
            const requierePersistirPerfeccionamientoDefault =
                esPerfeccionamientoMartes &&
                (
                    td.dataset.source === 'default' ||
                    (
                        Math.abs(perfValorActualNum) < 0.0001 &&
                        Math.abs(perfValorNuevoNum - perfValorColegioNum) < 0.0001
                    )
                );
            const requiereDecisionTutoriaCero = false;

            if (String(newVal) === String(currentValue) && !requierePersistirPerfeccionamientoDefault && !requiereDecisionTutoriaCero) {
                restore(originalHTML);
                return;
            }

            const fieldLabelMap = {
                asignatura_1: 'ASIGNATURA 1',
                asignatura_2: 'ASIGNATURA 2',
                asignatura_3: 'ASIGNATURA 3',
                electivo_depto: 'ELECTIVO',
                prof_jefe: 'PROFESOR JEFE',
                jefe_departamento: 'JEFE DEPTO.',
                coordinador: 'COORDINADOR',
                id_tipo_coordinador: 'TIPO COORDINADOR',
                id_nivel_educativo: 'CICLO',
                horas_total: 'HORAS TOTALES',
                hl_asig1: 'HORAS LECTIVAS ASIGNATURA 1',
                hl_asig2: 'HORAS LECTIVAS ASIGNATURA 2',
                hl_asig3: 'HORAS LECTIVAS ASIGNATURA 3',
                hl_electiva: 'HORAS LECTIVAS ELECTIVOS',
                hl_acomp_coach: 'HORAS ACOMP. / CO-TEACHER',
                hl_form_asamblea: 'FORMACION ASAMBLEA',
                hl_turno_lectura: 'TURNO LECTURA',
                hl_total: 'TOTAL HORAS LECTIVAS',
                planificacion: 'PLANIFICACION',
                jefatura_curso: 'JEFATURA CURSO',
                tutoria: 'TUTORIA',
                perfeccionamiento_martes: 'PERFECCIONAMIENTO MARTES',
                academia_contrato: 'ACADEMIA CONTRATO',
                extra_programaticas: 'EXTRA PROGRAMATICAS',
                laboratorio: 'LABORATORIO',
                encargado_epc: 'ENCARGADO EPC',
                turno_almuerzo: 'TURNO ALMUERZO',
                turno_patio: 'TURNO PATIO',
                turno_entrada_salida: 'TURNO ENTRADA / SALIDA',
                otras_horas: 'OTRAS HORAS',
                total: 'TOTAL',
                coordinacion: 'COORDINACION',
                encargado_utp: 'ENCARGADO UTP',
                horas: 'HORAS',
                total_horas_no_docentes: 'TOTAL HORAS NO DOCENTES',
                descripcion: 'DESCRIPCION',
                descripcion_otras: 'DESCRIPCION OTRAS'
            };

            let headerTxt = String(td.dataset.label || '').trim();
            if (!headerTxt && fieldLabelMap[field]) {
                headerTxt = fieldLabelMap[field];
            }
            if (!headerTxt) {
                try {
                    const i = td.cellIndex;
                    headerTxt = td.closest('table')
                        ?.querySelector('thead')
                        ?.querySelectorAll('th')[i]
                        ?.textContent.trim() || '';
                } catch (e) {}
            }

            const tr = td.closest('tr');
            const func = await obtenerFuncionario(tr);

            const esCambioAsignaturaConHoras =
                table === 'clasificacion_docente' &&
                camposAsignatura.includes(field) &&
                !esCeroOVacio(newVal);

            const horasLabelByField = {
                asignatura_1: 'Horas Asignatura 1',
                asignatura_2: 'Horas Asignatura 2',
                asignatura_3: 'Horas Asignatura 3',
                electivo_depto: 'Horas Electivo'
            };

            const confirmPayload = {
                valor: String(newVal),
                campo: String(headerTxt || field),
                funcionario: func?.nombre || ''
            };

            if (table === 'clasificacion_docente' && camposAsignatura.includes(field)) {
                if (esCeroOVacio(newVal)) {
                    confirmPayload.valor = '—';
                } else {
                    const nombreDepto = await obtenerNombreDepartamentoPorId(newVal);
                    if (nombreDepto) confirmPayload.valor = nombreDepto;
                }
            }

            if (table === 'clasificacion_docente' && ['prof_jefe', 'jefe_departamento', 'coordinador'].includes(field)) {
                confirmPayload.valor = String(newVal) === '1' ? 'SI' : 'NO';
            }

            if (table === 'clasificacion_docente' && ['id_tipo_coordinador', 'id_nivel_educativo'].includes(field)) {
                if (esCeroOVacio(newVal)) {
                    confirmPayload.valor = 'No Aplica';
                } else {
                    const selectedOption = Array.isArray(options)
                        ? options.find(o => String(o?.v ?? '') === String(newVal))
                        : null;
                    if (selectedOption && String(selectedOption.t || '').trim()) {
                        confirmPayload.valor = String(selectedOption.t).trim();
                    }
                }
            }

            if (esPerfeccionamientoMartes) {
                const valorColegio = String(td.dataset.defaultColegioValue || '').trim();
                const valorColegioLabel = String(td.dataset.defaultColegioLabel || valorColegio || '').trim();
                const valorColegioNum = perfValorColegioNum;
                const valorNuevoNum = perfValorNuevoNum;
                const mostrarValorColegio = Math.abs(valorNuevoNum - valorColegioNum) > 0.0001;

                if (mostrarValorColegio) {
                    confirmPayload.extraRows = [];

                    confirmPayload.infoHtml = `<div class="alert alert-info mb-0" role="alert">
                        El valor institucional de este colegio es <b>${valorColegioLabel || '0,00'}</b>.
                      </div>`;
                    confirmPayload.perfeccionamientoMartesChoice = true;
                    confirmPayload.defaultValue = valorColegio || '0.00';
                    confirmPayload.defaultValueLabel = valorColegioLabel || '0,00';
                }
            }

            if (
                table === 'horas_no_lectivas_docente' &&
                field === 'tutoria' &&
                Number(td.dataset.profJefe || '0') === 1 &&
                Math.abs(normalizarNumeroCelda(newVal || '0')) < 0.0001 &&
                normalizarNumeroCelda(td.dataset.defaultTutoriaValue || '0') > 0
            ) {
                const valorInstitucional = String(td.dataset.defaultTutoriaValue || '0.00').trim();
                const valorInstitucionalLabel = String(td.dataset.defaultTutoriaLabel || valorInstitucional || '0,00').trim();

                confirmPayload.infoHtml = `<div class="alert alert-warning mb-0" role="alert">
                    Este docente es Profesor Jefe y tiene una tutoría institucional de <b>${valorInstitucionalLabel}</b>. Si confirma, se guardará <b>0,00</b> como valor manual.
                  </div>`;
            }

            if (esCambioAsignaturaConHoras) {
                const horasField = campoHorasDesdeAsignatura(field);
                const tdHorasActual = horasField ?
                    tr.querySelector(`[data-table="horas_lectivas_docente"][data-field="${horasField}"]`) :
                    null;
                const horasActuales = tdHorasActual ?
                    normalizarNumeroCelda(tdHorasActual.dataset.value || tdHorasActual.textContent || '0') :
                    0;
                confirmPayload.pedirHoras = true;
                confirmPayload.horasInicial = Number(horasActuales || 0).toFixed(2);
                confirmPayload.horasLabel = horasLabelByField[field] || 'Horas';
                confirmPayload.horasMax = 54.00;
            }

            const confirmResult = await confirmarCambio(confirmPayload, 'Confirmar modificación');

            let ok = false;
            if (esCambioAsignaturaConHoras) {
                ok = !!(confirmResult && typeof confirmResult === 'object' && confirmResult.confirmed);
                if (ok) {
                    horasNuevaAsignatura = String(confirmResult.horas || '0.00');
                }
            } else if (table === 'horas_no_lectivas_docente' && field === 'perfeccionamiento_martes') {
                ok = !!(confirmResult && typeof confirmResult === 'object' && confirmResult.confirmed);
                if (ok && String(confirmResult.mode || '') === 'default') {
                    const valorPorDefecto = String(confirmResult.value ?? td.dataset.defaultColegioValue ?? '0.00').trim();
                    newVal = valorPorDefecto || '0.00';
                }
            } else {
                ok = !!confirmResult;
            }

            if (!ok) {
                restore(originalHTML);
                return;
            }

            let decisionProfesorJefe = null;
            if (table === 'clasificacion_docente' && field === 'prof_jefe') {
                decisionProfesorJefe = await validarProfesorJefe(tr, id, colegio, ano, newVal);
                if (!(decisionProfesorJefe && decisionProfesorJefe.ok)) {
                    restore(originalHTML);
                    return;
                }
            }

            td.innerHTML = '<span style="font-size:12px">Guardando…</span>';


            /*ACA*/
            // 7) Guardar en backend
            const payload = new URLSearchParams({
                id,
                table,
                field,
                value: newVal,
                dtype: type,
                colegio,
                ano
            });

            let url = 'ajax/actualizar_celda.php';
            if (table === 'horas_lectivas_docente') {
                url = 'ajax/horas_lectivas_docentes.php';
            } else if (table === 'horas_no_lectivas_docente') {
                recalcularTotalHorasNoLectivas(tr);
                url = 'ajax/horas_no_lectivas_docente.php';
            } else if (table === 'horas_tecnico_pedagogicas_docente') {
                recalcularTotalHorasTecnicoPedagogicas(tr);
                url = 'ajax/horas_tecnico_pedagogicas_docente.php';
            } else if (table === 'horas_no_docentes_docente') {
                url = 'ajax/horas_no_docentes_docente.php';
            } else if (table === 'funcionario_contrato') {
                url = 'ajax/funcionario_contrato.php';
            } else if (table === 'funcionario_anexo') {
                url = 'ajax/funcionario_anexo.php';
            }

            fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
                    },
                    body: payload.toString()
                })
                .then(r => r.json().catch(() => null))
                .then(async json => {

                    if (json && json.ok) {
                        if (table === 'funcionario_contrato' && (field === 'sueldo' || field === 'valorHora') && json.meta) {
                            const meta = json.meta || {};
                            const tdSueldo = tr.querySelector('[data-table="funcionario_contrato"][data-field="sueldo"][data-role="money"]');
                            const tdVh = tr.querySelector('[data-table="funcionario_contrato"][data-field="valorHora"]');
                            const sueldoNum = Number(meta.sueldo || 0);
                            const vhNum = Number(meta.valorHora || 0);
                            const horasTotalMeta = String(meta.horas_total || '');

                            if (tdSueldo) {
                                tdSueldo.dataset.value = String(sueldoNum);
                                tdSueldo.innerHTML = `
                                    <div class="badge bg-secondary-subtle text-dark w-100 py-2 badge-auto"
                                        title="Este valor se usa para calcular Valor Hora">
                                        <i class="bi bi-calculator me-1"></i>
                                        <span class="sueldo-text">${meta.sueldo_label || ('$ ' + sueldoNum.toLocaleString('es-CL'))}</span>
                                    </div>
                                `;
                            }

                            if (tdVh) {
                                tdVh.dataset.value = String(vhNum);
                                tdVh.dataset.sueldo = String(sueldoNum);
                                if (horasTotalMeta) tdVh.dataset.totalhoras = horasTotalMeta;
                                const spanVh = tdVh.querySelector('.vh-text');
                                if (spanVh) {
                                    spanVh.textContent = meta.valorHora_label || ('$ ' + vhNum.toLocaleString('es-CL'));
                                } else {
                                    tdVh.innerHTML = `<span class="vh-text">${meta.valorHora_label || ('$ ' + vhNum.toLocaleString('es-CL'))}</span>`;
                                }
                            }
                        }

                        if (esCambioAsignaturaConHoras && horasNuevaAsignatura !== null) {
                            await guardarHorasAsignaturaInmediata(
                                tr,
                                field,
                                horasNuevaAsignatura,
                                id,
                                colegio,
                                ano
                            );
                        }

                        if (table === 'clasificacion_docente' && field === 'prof_jefe' && decisionProfesorJefe) {
                            await aplicarDecisionProfesorJefe(tr, id, colegio, ano, decisionProfesorJefe);
                        }

                        // ==========================================================
                        // A) Recalcular JEFATURA / TUTORÍA / ASAMBLEA (si corresponde)
                        // ==========================================================
                        if (field === 'asignatura_1' || field === 'prof_jefe') {

                            // Tomamos siempre los valores que necesitamos para ambos cálculos
                            let idAsignatura = (field === 'asignatura_1') ?
                                newVal :
                                (tr.querySelector('[data-field="asignatura_1"]')?.dataset.value ||
                                    '');

                            let profJefeVal = (field === 'prof_jefe') ?
                                newVal :
                                (tr.querySelector('[data-field="prof_jefe"]')?.dataset.value || '');

                            // NORMALIZAR (muy importante):
                            // - asignatura_1: si viene vacío, fuerza 0
                            // - prof_jefe: solo 0 o 1 (si viene "X", "—", "", etc.)
                            idAsignatura = String(idAsignatura || '0').trim();

                            const pjA = String(profJefeVal || '0').trim().toLowerCase();
                            profJefeVal = (pjA === '1' || pjA === 'x' || pjA === 'si' || pjA ===
                                'sí') ? '1' : '0';

                            if (field !== 'prof_jefe') {
                                // ===========================
                                // 1) Recalcular JEFATURA
                                // ===========================
                                const tdJef = tr.querySelector('[data-field="jefatura_curso"]');
                                if (tdJef) tdJef.innerHTML =
                                    '<span class="saving-label">Recalculando…</span>';

                                const payloadJef = new URLSearchParams({
                                    id_funcionario: id,
                                    colegio,
                                    ano,
                                    id_asignatura: idAsignatura,
                                    prof_jefe: profJefeVal
                                });

                                fetch('ajax/obtener_valor_jefatura.php', {
                                        method: 'POST',
                                        headers: {
                                            'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
                                        },
                                        body: payloadJef.toString()
                                    })
                                    .then(r => r.json())
                                    .then(jef => {
                                        if (jef && jef.ok && tdJef) {
                                            setTimeout(() => {
                                                tdJef.innerHTML =
                                                    '<span class="saved-label">Guardado ✓</span>';
                                                setTimeout(() => {
                                                    tdJef.innerHTML = `
                                                                        <div class="badge bg-secondary-subtle text-dark w-100 py-2 badge-auto">
                                                                        <i class="bi bi-calculator me-1"></i>
                                                                        ${jef.label}
                                                                        <span class="badge-auto-unit"></span>
                                                                        </div>
                                                                    `;
                                                    const jefNum = parseFloat(String(jef.valor ?? '0').replace(',', '.'));
                                                    const jefFixed = (isNaN(jefNum) ? 0 : jefNum).toFixed(2);
                                                    tdJef.dataset.value = jefFixed;
                                                    tdJef.dataset.defaultJefaturaValue = jefFixed;
                                                    tdJef.dataset.defaultJefaturaLabel = jef.label || formatoHorasCL(jefFixed);
                                                    guardarCampoHorasNoLectivas(tr, 'jefatura_curso', jefFixed);
                                                    recalcularTotalHorasNoLectivas(tr);
                                                    recalcularResumenHorasFila(tr);
                                                    if (typeof window.aplicarAlertasJefaturaCurso === 'function') {
                                                        window.aplicarAlertasJefaturaCurso(document);
                                                    }
                                                }, 1000);
                                            }, 1000);
                                        }
                                    });

                                // ===========================
                                // 2) Recalcular TUTORÍA
                                // ===========================
                                const tdTut = tr.querySelector('[data-field="tutoria"]');
                                if (tdTut) tdTut.innerHTML =
                                    '<span class="saving-label">Recalculando…</span>';

                                const payloadTut = new URLSearchParams({
                                    id_funcionario: id,
                                    colegio,
                                    ano,
                                    id_asignatura: idAsignatura,
                                    prof_jefe: profJefeVal
                                });

                                fetch('ajax/obtener_valor_tutoria.php', {
                                        method: 'POST',
                                        headers: {
                                            'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
                                        },
                                        body: payloadTut.toString()
                                    })
                                    .then(r => r.json())
                                    .then(tut => {
                                        if (tut && tut.ok && tdTut) {
                                            setTimeout(() => {
                                                tdTut.innerHTML =
                                                    '<span class="saved-label">Guardado ✓</span>';
                                                setTimeout(() => {
                                                    renderAutoBadgeCell(tdTut, tut.label);
                                                    const tutNum = parseFloat(String(tut.valor ?? '0').replace(',', '.'));
                                                    const tutFixed = (isNaN(tutNum) ? 0 : tutNum).toFixed(2);
                                                    tdTut.dataset.value = tutFixed;
                                                    tdTut.dataset.source = String(tut.fuente || 'default');
                                                    tdTut.dataset.defaultTutoriaValue = String(tut.valor_default ?? '0.00');
                                                    tdTut.dataset.defaultTutoriaLabel = String(tut.default_label || '0,00');
                                                    guardarCampoHorasNoLectivas(tr, 'tutoria', tutFixed);
                                                    recalcularTotalHorasNoLectivas(tr);
                                                    recalcularResumenHorasFila(tr);
                                                    if (typeof window.aplicarAlertasTutoria === 'function') {
                                                        window.aplicarAlertasTutoria(document);
                                                    }
                                                }, 1000);
                                            }, 1000);
                                        }
                                    });
                            } else {
                                const tdTut = tr.querySelector('[data-field="tutoria"]');
                                const tdJef = tr.querySelector('[data-field="jefatura_curso"]');
                                if (tdTut) tdTut.dataset.profJefe = profJefeVal;
                                if (tdJef && typeof window.aplicarAlertasJefaturaCurso === 'function') {
                                    window.aplicarAlertasJefaturaCurso(document);
                                }
                            }

                            // ===========================
                            // 2.5) Recalcular PERFECCIONAMIENTO MARTES
                            // ===========================
                            const tdPerf = tr.querySelector('[data-field="perfeccionamiento_martes"]');
                            if (tdPerf) tdPerf.innerHTML =
                                '<span class="saving-label">Recalculando…</span>';

                            const payloadPerf = new URLSearchParams({
                                id_funcionario: id,
                                colegio,
                                ano,
                                id_asignatura: idAsignatura
                            });

                            fetch('ajax/obtener_valor_perfeccionamiento_martes.php', {
                                    method: 'POST',
                                    headers: {
                                        'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
                                    },
                                    body: payloadPerf.toString()
                                })
                                .then(r => r.json())
                                .then(perf => {
                                    if (perf && perf.ok && tdPerf) {
                                        setTimeout(() => {
                                            tdPerf.innerHTML =
                                                '<span class="saved-label">Guardado ✓</span>';
                                            setTimeout(async () => {
                                                renderAutoBadgeCell(tdPerf, perf.label);
                                                const perfNum = parseFloat(String(perf.valor ?? '0').replace(',', '.'));
                                                const perfFixed = (isNaN(perfNum) ? 0 : perfNum).toFixed(2);
                                                tdPerf.dataset.value = perfFixed;
                                                await guardarCampoHorasNoLectivas(tr, 'perfeccionamiento_martes', perfFixed);
                                                recalcularTotalHorasNoLectivas(tr);
                                                recalcularResumenHorasFila(tr);
                                            }, 1000);
                                        }, 1000);
                                    }
                                });

                            // ===========================
                            // 3) Recalcular FORMACIÓN / ASAMBLEA
                            // ===========================
                            const tdAsm = tr.querySelector('[data-field="hl_form_asamblea"]');
                            if (tdAsm) {
                                tdAsm.innerHTML = '<span class="saving-label">Recalculando…</span>';

                                const payloadAsm = new URLSearchParams({
                                    colegio,
                                    ano,
                                    id_asignatura: idAsignatura,
                                    prof_jefe: profJefeVal
                                });

                                fetch('ajax/obtener_valor_asamblea.php', {
                                        method: 'POST',
                                        headers: {
                                            'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
                                        },
                                        body: payloadAsm.toString()
                                    })
                                    .then(r => r.json())
                                    .then(asm => {
                                        if (asm && asm.ok && tdAsm) {
                                            setTimeout(() => {
                                      tdAsm.innerHTML =
                                            '<span class="saved-label">Guardado ✓</span>';

                                        setTimeout(() => {
                                            renderAutoBadgeCell(tdAsm, asm.label);
                                                    tdAsm.dataset.value =
                                                        String(asm.valor ?? '');
                                                    recalcularTotalHorasLectivas
                                                        (tr);
                                                    recalcularTotalHorasNoLectivas
                                                        (tr);
                                                    recalcularTotalHorasTecnicoPedagogicas
                                                        (tr);
                                                    recalcularPlanificacionFila(tr, id, colegio, ano, {
                                                        idAsig1: (field === 'asignatura_1') ? String(newVal || '0').trim() : undefined,
                                                        idAsig2: (field === 'asignatura_2') ? String(newVal || '0').trim() : undefined,
                                                        idAsig3: (field === 'asignatura_3') ? String(newVal || '0').trim() : undefined,
                                                        profJefeRaw: (field === 'prof_jefe') ? String(newVal || '0').trim() : undefined,
                                                        hlFormAsamblea: String(asm.valor ?? '0')
                                                    });

                                                }, 1000);
                                            }, 1000);
                                        }
                                    });
                            }
                        }

                        // ==========================================================
                        // FIX: sincroniza dataset.value cuando se editan estos campos
                        //      (asegura que queden 0/1 y no "X/—")
                        // ==========================================================
                        if (field === 'prof_jefe') {
                            const pj = String(newVal || '0').trim().toLowerCase();
                            td.dataset.value = (pj === '1' || pj === 'x' || pj === 'si' || pj ===
                                'sí') ? '1' : '0';
                        }
                        if (field === 'asignatura_1') {
                            td.dataset.value = String(newVal || '0').trim();
                        }

                        // ==========================================================
                        // B) Recalcular PLANIFICACIÓN (si corresponde)
                        // ==========================================================
                        const afectaPlanificacion =
                            (table === 'horas_lectivas_docente' && ['hl_asig1', 'hl_asig2', 'hl_asig3', 'hl_total', 'hl_electiva', 'hl_form_asamblea'].includes(field)) ||
                            (table === 'clasificacion_docente' && ['asignatura_1', 'prof_jefe', 'asignatura_2', 'asignatura_3'].includes(field));

                        if (afectaPlanificacion) {
                            recalcularPlanificacionFila(tr, id, colegio, ano, {
                                idAsig1: (field === 'asignatura_1') ? String(newVal || '0').trim() : undefined,
                                idAsig2: (field === 'asignatura_2') ? String(newVal || '0').trim() : undefined,
                                idAsig3: (field === 'asignatura_3') ? String(newVal || '0').trim() : undefined,
                                profJefeRaw: (field === 'prof_jefe') ? String(newVal || '0').trim() : undefined,
                                hl1: (field === 'hl_asig1') ? newVal : undefined,
                                hl2: (field === 'hl_asig2') ? newVal : undefined,
                                hl3: (field === 'hl_asig3') ? newVal : undefined,
                                hlFormAsamblea: (field === 'hl_form_asamblea') ? newVal : undefined
                            });
                        }

                        // ==========================================================
                        // C) Pintar celda editada + recalcular totales según tabla
                        // ==========================================================
                        const label = (typeof json.label !== 'undefined') ? json.label : newVal;
                        const fallback = (role === 'horas') ? '0.00' : '——';
                        const finalLabel = (label !== null && label !== undefined && label !== '') ?
                            label : fallback;

                        setTimeout(() => {
                            td.innerHTML = '<span class="saved-label">Guardado ✓</span>';

                            setTimeout(async () => {
                                setText(finalLabel, newVal);
                                if (table === 'horas_no_lectivas_docente' && field === 'perfeccionamiento_martes') {
                                    td.dataset.source = 'saved';
                                    td.dataset.value = Number(normalizarNumeroCelda(newVal || '0')).toFixed(2);
                                }
                                if (table === 'horas_no_lectivas_docente' && field === 'tutoria') {
                                    td.dataset.source = 'saved';
                                }
                                if (table === 'clasificacion_docente' && field === 'prof_jefe') {
                                    const tdTutoriaFila = tr.querySelector('[data-table="horas_no_lectivas_docente"][data-field="tutoria"]');
                                    if (tdTutoriaFila) {
                                        const pj = String(newVal || '0').trim().toLowerCase();
                                        tdTutoriaFila.dataset.profJefe = (pj === '1' || pj === 'x' || pj === 'si' || pj === 'sí') ? '1' : '0';
                                    }
                                }
                                if ((table === 'horas_no_lectivas_docente' && field === 'tutoria') ||
                                    (table === 'clasificacion_docente' && field === 'prof_jefe')) {
                                    setTimeout(() => {
                                        if (typeof window.aplicarAlertasTutoria === 'function') {
                                            window.aplicarAlertasTutoria(document);
                                        }
                                    }, 0);
                                }

                                if (table === 'horas_lectivas_docente') {
                                    recalcularTotalHorasLectivas(tr);
                                    recalcularResumenHorasFila(tr);

                                } else if (table === 'horas_no_lectivas_docente') {
                                    recalcularTotalHorasNoLectivas(tr);
                                    recalcularResumenHorasFila(tr);

                                } else if (table ===
                                    'horas_tecnico_pedagogicas_docente') {
                                    recalcularTotalHorasTecnicoPedagogicas(tr);
                                    recalcularResumenHorasFila(tr);

                                } else if (table === 'horas_no_docentes_docente' &&
                                    field === 'horas') {
                                    recalcularTotalHorasNoDocentes(tr);
                                    recalcularResumenHorasFila(tr);

                                } else if (table === 'clasificacion_docente' &&
                                    field === 'horas_total') {
                                    recalcularResumenHorasFila(tr);
                                }

                                if (table === 'clasificacion_docente' &&
                                    ['asignatura_1', 'asignatura_2', 'asignatura_3', 'electivo_depto'].includes(field)) {
                                    syncHorasByAsignaturas(tr);
                                    if (esCeroOVacio(newVal)) {
                                        resetHorasAsignaturaSiCorresponde(tr, field);
                                    }
                                }

                                if (typeof recalcularTotalesPieTabla === 'function') {
                                    recalcularTotalesPieTabla();
                                }

                            }, 1000);

                        }, 1000);

                    } else {
                        restore(originalHTML);
                        alert((json && json.error) ? json.error : 'No se pudo guardar.');
                    }




                })
                .catch(() => {
                    restore(originalHTML);
                    alert('Error de red guardando el cambio.');
                });


            /*ACA*/



        }



        function cancel() {
            restore(originalHTML);
        }

        editor.addEventListener('keydown', e => {
            if (e.key === 'Enter') {
                e.preventDefault();
                save();
            }
            if (e.key === 'Escape') {
                e.preventDefault();
                cancel();
            }
        });

        if (type === 'select') {
            editor.addEventListener('change', save);
            editor.addEventListener('blur', save);
        } else {
            editor.addEventListener('blur', save);
        }
    });
    </script>










</body>

</html>

