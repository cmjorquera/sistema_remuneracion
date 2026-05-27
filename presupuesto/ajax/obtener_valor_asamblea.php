<?php
require('../../class/mysql.php');
session_start();

$idColegio    = isset($_POST['colegio']) ? (int)$_POST['colegio'] : 0;
$ano          = isset($_POST['ano']) ? (int)$_POST['ano'] : 0;
$idAsignatura = isset($_POST['id_asignatura']) ? (int)$_POST['id_asignatura'] : 0;
$profJefe     = isset($_POST['prof_jefe']) ? (int)$_POST['prof_jefe'] : 0;

$db = new MySQL('personal', "", "");

// valor por defecto
$valorAsamblea = 0.0;

// Solo si es profesor jefe y tiene asignatura
if ($profJefe === 1 && $idAsignatura > 0) {

    $sql = "
        SELECT valor_asamblea
        FROM calculo_asamblea
        WHERE id_colegio   = $idColegio
          AND ano          = $ano
          AND id_asignatura = $idAsignatura
        LIMIT 1
    ";

    $res = $db->consulta($sql);
    if ($row = $db->fetch_array($res)) {
        $valorAsamblea = (float)$row['valor_asamblea'];
    }
}

echo json_encode([
    'ok'    => true,
    'valor' => $valorAsamblea,
    'label' => number_format($valorAsamblea, 2, ',', '.')
]);
