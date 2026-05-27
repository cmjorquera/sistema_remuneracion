<?php
header('Content-Type: application/json; charset=UTF-8');
session_start();
require_once __DIR__ . '/../../class/mysql.php';

function jexit_prof_jefe($arr) {
    echo json_encode($arr, JSON_UNESCAPED_UNICODE);
    exit;
}

function f2_prof_jefe($v) {
    if ($v === null || $v === '') return 0.0;
    return (float)str_replace(',', '.', (string)$v);
}

$idFuncionario = isset($_POST['id_funcionario']) ? (int)$_POST['id_funcionario'] : 0;
$idColegio = isset($_POST['id_colegio']) ? (int)$_POST['id_colegio'] : (isset($_POST['colegio']) ? (int)$_POST['colegio'] : 0);
$ano = isset($_POST['ano']) ? (int)$_POST['ano'] : 0;
$profJefe = isset($_POST['prof_jefe']) ? (int)$_POST['prof_jefe'] : 0;

if ($idFuncionario <= 0 || $idColegio <= 0 || $ano <= 0) {
    jexit_prof_jefe(array('ok' => false, 'error' => 'Parámetros incompletos'));
}

if (empty('personal')) {
    jexit_prof_jefe(array('ok' => false, 'error' => 'Sesión sin BD'));
}

$db = new MySQL('personal', '', '');
$db->consulta("SET NAMES 'utf8mb4'");

$asignatura1 = 0;
$resClas = $db->consulta("
    SELECT asignatura_1
    FROM clasificacion_docente
    WHERE id_funcionario = $idFuncionario
      AND id_colegio = $idColegio
      AND ano = $ano
    LIMIT 1
");
if ($resClas && $db->num_rows($resClas) > 0) {
    $rowClas = $db->fetch_array($resClas);
    $asignatura1 = (int)$rowClas['asignatura_1'];
}

$actualTutoria = 0.0;
$actualJefatura = 0.0;
$resActual = $db->consulta("
    SELECT tutoria, jefatura_curso
    FROM horas_no_lectivas_docente
    WHERE id_funcionario = $idFuncionario
      AND id_colegio = $idColegio
      AND ano = $ano
    LIMIT 1
");
if ($resActual && $db->num_rows($resActual) > 0) {
    $rowActual = $db->fetch_array($resActual);
    $actualTutoria = f2_prof_jefe($rowActual['tutoria']);
    $actualJefatura = f2_prof_jefe($rowActual['jefatura_curso']);
}

$sugeridoTutoria = 0.0;
$sugeridoJefatura = 0.0;

if ($profJefe === 1 && $asignatura1 > 0) {
    $resTut = $db->consulta("
        SELECT valor_tutoria
        FROM calculo_tutoria
        WHERE id_colegio = $idColegio
          AND ano = $ano
          AND id_asignatura = $asignatura1
        LIMIT 1
    ");
    if ($resTut && $db->num_rows($resTut) > 0) {
        $rowTut = $db->fetch_array($resTut);
        $sugeridoTutoria = f2_prof_jefe($rowTut['valor_tutoria']);
    }

    $resJef = $db->consulta("
        SELECT valor_jefatura
        FROM calculo_jefatura
        WHERE id_colegio = $idColegio
          AND ano = $ano
          AND id_asignatura = $asignatura1
        LIMIT 1
    ");
    if ($resJef && $db->num_rows($resJef) > 0) {
        $rowJef = $db->fetch_array($resJef);
        $sugeridoJefatura = f2_prof_jefe($rowJef['valor_jefatura']);
    }
}

$db->CerrarConexion();

jexit_prof_jefe(array(
    'ok' => true,
    'prof_jefe' => $profJefe,
    'asignatura_1' => $asignatura1,
    'tutoria' => array(
        'actual' => (float)number_format($actualTutoria, 2, '.', ''),
        'actual_label' => number_format($actualTutoria, 2, ',', '.'),
        'sugerido' => (float)number_format($sugeridoTutoria, 2, '.', ''),
        'sugerido_label' => number_format($sugeridoTutoria, 2, ',', '.'),
        'requiere_sync' => abs($actualTutoria - $sugeridoTutoria) > 0.0001
    ),
    'jefatura_curso' => array(
        'actual' => (float)number_format($actualJefatura, 2, '.', ''),
        'actual_label' => number_format($actualJefatura, 2, ',', '.'),
        'sugerido' => (float)number_format($sugeridoJefatura, 2, '.', ''),
        'sugerido_label' => number_format($sugeridoJefatura, 2, ',', '.'),
        'requiere_sync' => abs($actualJefatura - $sugeridoJefatura) > 0.0001
    )
));
