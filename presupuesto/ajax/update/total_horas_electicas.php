<?php
header('Content-Type: application/json; charset=UTF-8');

session_start();
require_once __DIR__ . '/../../../class/mysql.php';

$dbName = "personal";
$db = new MySQL($dbName, "", "");
$db->consulta("SET NAMES 'utf8mb4'");



echo "LLEGO ACA ";
die();
// =======================
// 1) Leer POST
// =======================
$id_funcionario = isset($_POST['id']) ? (int)$_POST['id'] : 0;
$id_colegio     = isset($_POST['colegio']) ? (int)$_POST['colegio'] : 0;
$ano            = isset($_POST['ano']) ? (int)$_POST['ano'] : 0;

$hl_total = isset($_POST['value'])
    ? (float) str_replace(',', '.', $_POST['value'])
    : 0;


// =======================
// 2) Validaciones mínimas
// =======================
if ($id_funcionario <= 0 || $id_colegio <= 0 || $ano <= 0) {
    echo json_encode(["ok" => false, "error" => "Parámetros inválidos."]);
    exit;
}

// (opcional) límites
if ($hl_total < 0) $hl_total = 0;
if ($hl_total > 60) $hl_total = 60;

// =======================
// 3) UPDATE (solo hl_total)
// =======================
$sql = "
    UPDATE horas_lectivas_docente
    SET hl_total = '$hl_total'
    WHERE id_funcionario = '$id_funcionario'
      AND id_colegio     = '$id_colegio'
      AND ano            = '$ano'
    LIMIT 1
";

// echo $sql;
// die();

$ok = $db->consulta($sql);

if ($ok) {
    echo json_encode([
        "ok" => true,
        "hl_total" => $hl_total
    ]);
} else {
    echo json_encode([
        "ok" => false,
        "error" => "No se pudo actualizar hl_total."
    ]);
}

$db->LimpiarConsulta();
$db->CerrarConexion();
