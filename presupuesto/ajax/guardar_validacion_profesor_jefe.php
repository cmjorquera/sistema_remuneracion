<?php
header('Content-Type: application/json; charset=UTF-8');
session_start();
require_once __DIR__ . '/../../class/mysql.php';

function jexit_guardar_prof_jefe($arr) {
    echo json_encode($arr, JSON_UNESCAPED_UNICODE);
    exit;
}

function f2_guardar_prof_jefe($v) {
    $v = trim((string)$v);
    $v = str_replace(array(' ', ','), array('', '.'), $v);
    if ($v === '' || $v === '.') return 0.0;
    $n = (float)$v;
    return $n < 0 ? 0.0 : $n;
}

$idFuncionario = isset($_POST['id_funcionario']) ? (int)$_POST['id_funcionario'] : 0;
$idColegio = isset($_POST['id_colegio']) ? (int)$_POST['id_colegio'] : (isset($_POST['colegio']) ? (int)$_POST['colegio'] : 0);
$ano = isset($_POST['ano']) ? (int)$_POST['ano'] : 0;
$accion = isset($_POST['accion']) ? trim((string)$_POST['accion']) : 'mantener';
$tutoria = isset($_POST['tutoria']) ? f2_guardar_prof_jefe($_POST['tutoria']) : 0.0;
$jefatura = isset($_POST['jefatura_curso']) ? f2_guardar_prof_jefe($_POST['jefatura_curso']) : 0.0;

if ($idFuncionario <= 0 || $idColegio <= 0 || $ano <= 0) {
    jexit_guardar_prof_jefe(array('ok' => false, 'error' => 'Parámetros incompletos'));
}

if (!in_array($accion, array('mantener', 'recomendado', 'manual', 'dejar_cero'), true)) {
    jexit_guardar_prof_jefe(array('ok' => false, 'error' => 'Acción no permitida'));
}

if ($accion === 'mantener') {
    jexit_guardar_prof_jefe(array('ok' => true, 'accion' => 'mantener'));
}

if (empty('personal')) {
    jexit_guardar_prof_jefe(array('ok' => false, 'error' => 'Sesión sin BD'));
}

$db = new MySQL('personal', '', '');
$db->consulta("SET NAMES 'utf8mb4'");

$tutSql = number_format($tutoria, 2, '.', '');
$jefSql = number_format($jefatura, 2, '.', '');

$resCheck = $db->consulta("
    SELECT id
    FROM horas_no_lectivas_docente
    WHERE id_funcionario = $idFuncionario
      AND id_colegio = $idColegio
      AND ano = $ano
    LIMIT 1
");
$exists = ($resCheck && $db->num_rows($resCheck) > 0);

if ($exists) {
    $sql = "
        UPDATE horas_no_lectivas_docente
        SET tutoria = $tutSql,
            jefatura_curso = $jefSql
        WHERE id_funcionario = $idFuncionario
          AND id_colegio = $idColegio
          AND ano = $ano
        LIMIT 1
    ";
} else {
    $sql = "
        INSERT INTO horas_no_lectivas_docente
            (id_funcionario, id_colegio, ano, tutoria, jefatura_curso)
        VALUES
            ($idFuncionario, $idColegio, $ano, $tutSql, $jefSql)
    ";
}

$ok = $db->consulta($sql);
$db->CerrarConexion();

if (!$ok) {
    jexit_guardar_prof_jefe(array('ok' => false, 'error' => 'No se pudo guardar la validación'));
}

jexit_guardar_prof_jefe(array(
    'ok' => true,
    'accion' => $accion,
    'tutoria' => array(
        'valor' => (float)$tutSql,
        'label' => number_format($tutoria, 2, ',', '.')
    ),
    'jefatura_curso' => array(
        'valor' => (float)$jefSql,
        'label' => number_format($jefatura, 2, ',', '.')
    )
));
