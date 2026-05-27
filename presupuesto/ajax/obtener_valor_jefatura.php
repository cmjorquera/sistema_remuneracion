<?php
header('Content-Type: application/json; charset=UTF-8');
require('../../class/mysql.php');
session_start();

$idColegio = isset($_POST['colegio']) ? (int)$_POST['colegio'] : 0;
$ano = isset($_POST['ano']) ? (int)$_POST['ano'] : 0;
$idAsignatura = isset($_POST['id_asignatura']) ? (int)$_POST['id_asignatura'] : 0;
$profJefe = isset($_POST['prof_jefe']) ? (int)$_POST['prof_jefe'] : 0;
$idFuncionario = isset($_POST['id_funcionario']) ? (int)$_POST['id_funcionario'] : 0;

if ($idColegio <= 0 || $ano <= 0) {
    echo json_encode(array("ok" => false, "error" => "Parámetros incompletos"));
    exit;
}

if (empty('personal')) {
    echo json_encode(array("ok" => false, "error" => "Sesión sin BD"));
    exit;
}

$db = new MySQL('personal', "", "");
$db->consulta("SET NAMES 'utf8mb4'");

$valor = 0.00;

if ($profJefe === 1 && $idAsignatura > 0) {
    $sql = "
        SELECT valor_jefatura
        FROM calculo_jefatura
        WHERE id_colegio = $idColegio
          AND ano = $ano
          AND id_asignatura = $idAsignatura
        LIMIT 1
    ";
    $res = $db->consulta($sql);
    if ($res && $db->num_rows($res) > 0) {
        $row = $db->fetch_array($res);
        $valor = (float)$row['valor_jefatura'];
    }
}

$valorSql = number_format((float)$valor, 2, '.', '');

if ($idFuncionario > 0) {
    $sqlCheck = "
        SELECT id
        FROM horas_no_lectivas_docente
        WHERE id_funcionario = $idFuncionario
          AND id_colegio = $idColegio
          AND ano = $ano
        LIMIT 1
    ";
    $resCheck = $db->consulta($sqlCheck);
    $exists = ($resCheck && $db->num_rows($resCheck) > 0);

    if ($exists) {
        $sqlSave = "
            UPDATE horas_no_lectivas_docente
            SET jefatura_curso = $valorSql
            WHERE id_funcionario = $idFuncionario
              AND id_colegio = $idColegio
              AND ano = $ano
            LIMIT 1
        ";
    } else {
        $sqlSave = "
            INSERT INTO horas_no_lectivas_docente (id_funcionario, id_colegio, ano, jefatura_curso)
            VALUES ($idFuncionario, $idColegio, $ano, $valorSql)
        ";
    }
    $db->consulta($sqlSave);
}

$db->CerrarConexion();

echo json_encode(array(
    "ok" => true,
    "valor" => (float)$valorSql,
    "label" => number_format((float)$valorSql, 2, ',', '.')
));
