<?php
require_once '../class/mysql.php';

header('Content-Type: application/json; charset=utf-8');

if (!isset($_POST['id_colegio']) || !is_numeric($_POST['id_colegio'])) {
    echo json_encode(['error' => 'ID inválido']);
    exit;
}

$id_colegio = (int)$_POST['id_colegio'];
$db  = new MySQL('base', '', '');
$db->consulta("SET NAMES 'utf8mb4'");
$res = $db->fetch_array($db->consulta("SELECT correo_contrato FROM colegio WHERE id_colegio = $id_colegio LIMIT 1"));

echo $res
    ? json_encode(['correo_contrato' => $res['correo_contrato']])
    : json_encode(['error' => 'No se encontró el colegio']);

$db->CerrarConexion();
