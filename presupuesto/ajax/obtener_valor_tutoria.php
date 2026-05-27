<?php
require('../../class/mysql.php');
session_start();

$idColegio    = isset($_POST['colegio']) ? (int)$_POST['colegio'] : 0;
$ano          = isset($_POST['ano']) ? (int)$_POST['ano'] : 0;
$idAsignatura = isset($_POST['id_asignatura']) ? (int)$_POST['id_asignatura'] : 0;
$profJefe     = isset($_POST['prof_jefe']) ? (int)$_POST['prof_jefe'] : 0;
$idFuncionario = isset($_POST['id_funcionario']) ? (int)$_POST['id_funcionario'] : 0;

$db = new MySQL('personal', "", "");

$valor = 0.0;
$valorDefault = 0.0;
$valorGuardado = null;
$fuente = 'default';

if ($profJefe === 1 && $idAsignatura > 0) {

    $sql = "
        SELECT valor_tutoria
        FROM calculo_tutoria
        WHERE id_colegio   = $idColegio
          AND ano          = $ano
          AND id_asignatura = $idAsignatura
        LIMIT 1
    ";

    $res = $db->consulta($sql);
    if ($row = $db->fetch_array($res)) {
        $valorDefault = (float)$row['valor_tutoria'];
    }
}

$valor = $valorDefault;

if ($idFuncionario > 0 && $idColegio > 0 && $ano > 0) {
    $sqlGuardado = "
        SELECT tutoria
        FROM horas_no_lectivas_docente
        WHERE id_funcionario = $idFuncionario
          AND id_colegio     = $idColegio
          AND ano            = $ano
        LIMIT 1
    ";

    $resGuardado = $db->consulta($sqlGuardado);
    if ($rowGuardado = $db->fetch_array($resGuardado)) {
        $raw = $rowGuardado['tutoria'];
        if ($raw === null || trim((string)$raw) === '') {
            $fuente = 'default';
            $valor = $valorDefault;
        } else {
            $valorGuardado = (float)$raw;
            $fuente = 'saved';
            $valor = $valorGuardado;
        }
    }
}

echo json_encode([
    'ok'             => true,
    'valor'          => $valor,
    'label'          => number_format($valor, 2, ',', '.'),
    'fuente'         => $fuente,
    'valor_default'  => $valorDefault,
    'default_label'  => number_format($valorDefault, 2, ',', '.'),
    'valor_guardado' => $valorGuardado
]);
