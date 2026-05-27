<?php
session_start();
require_once '../class/mysql.php';

$id_colegio  = isset($_POST['id_colegio'])       ? (int)$_POST['id_colegio']              : 0;
$correo_nuevo = isset($_POST['email_entrevista']) ? trim((string)$_POST['email_entrevista']) : '';
$observacion  = isset($_POST['observacion'])      ? trim((string)$_POST['observacion'])      : '';

if ($id_colegio <= 0) {
    echo 'ID inválido.';
    exit;
}

$db_base     = new MySQL('base', '', '');
$db_personal = new MySQL('personal', '', '');
$db_base->consulta("SET NAMES 'utf8mb4'");
$db_personal->consulta("SET NAMES 'utf8mb4'");

$correo_sql = $db_base->escape($correo_nuevo);
$obs_sql    = $db_personal->escape($observacion);
$fecha_hora = date('Y-m-d H:i:s');
$usuario    = isset($_SESSION['usuario']) ? $db_personal->escape((string)$_SESSION['usuario']) : 'desconocido';

$actualizar = $db_base->consulta("UPDATE colegio SET correo_contrato = '$correo_sql' WHERE id_colegio = $id_colegio");

if ($actualizar) {
    $db_personal->consulta("INSERT INTO log_email_entrevista (id_colegio, fecha_hora, usuario_modifica, observacion)
                            VALUES ($id_colegio, '$fecha_hora', '$usuario', '$obs_sql')");
    echo 'OK';
} else {
    echo 'Error al actualizar el correo.';
}
