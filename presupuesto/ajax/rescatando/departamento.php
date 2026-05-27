<?php
header('Content-Type: application/json; charset=UTF-8');

session_start();
require_once __DIR__ . '/../../../class/mysql.php';

$db = new MySQL("personal", "", "");

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;

if ($id <= 0) {
    echo json_encode(array('ok' => false, 'error' => 'ID inválido'));
    exit;
}

$sql = "
    SELECT nombre
    FROM departamentos
    WHERE id = $id
    LIMIT 1
";

$rs = $db->consulta($sql);
if (!$rs || $db->num_rows($rs) === 0) {
    echo json_encode(array('ok' => false, 'error' => 'Departamento no encontrado'));
    exit;
}

$row = $db->fetch_array($rs);
$nombre = isset($row['nombre']) ? trim((string)$row['nombre']) : '';

echo json_encode(array(
    'ok' => true,
    'id' => $id,
    'nombre' => $nombre
));