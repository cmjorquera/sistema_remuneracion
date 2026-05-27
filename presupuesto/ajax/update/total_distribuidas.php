<?php
header('Content-Type: application/json; charset=UTF-8');

session_start();
require_once __DIR__ . '/../../../class/mysql.php';

// ----------------------
// Helpers
// ----------------------
function f2($v) {
    // normaliza número recibido: "12,5" -> "12.50"
    $v = str_replace(',', '.', (string)$v);
    return number_format((float)$v, 2, '.', '');
}

function respond($ok, $arr = array()) {
    echo json_encode(array_merge(array('ok' => (bool)$ok), $arr));
    exit;
}

// ----------------------
// 1) Conexión DB
// ----------------------
$dbName = 'personal';
$db = new MySQL($dbName, "", "");
$db->consulta("SET NAMES 'utf8mb4'");

// ----------------------
// 2) Leer POST base
// ----------------------
$id      = isset($_POST['id']) ? (int)$_POST['id'] : 0;           // id_funcionario
$colegio = isset($_POST['colegio']) ? (int)$_POST['colegio'] : 0;
$ano     = isset($_POST['ano']) ? (int)$_POST['ano'] : 0;

if ($id <= 0 || $colegio <= 0 || $ano <= 0) {
    respond(false, array('error' => 'Parámetros inválidos'));
}

// total viene en "value" (por tu payload base)
$total = isset($_POST['value']) ? f2($_POST['value']) : '0.00';

// (Opcional) si mandas desglose, lo leemos para debug o para futuro
$hl_total  = isset($_POST['hl_total'])  ? f2($_POST['hl_total'])  : null;
$hnl_total = isset($_POST['hnl_total']) ? f2($_POST['hnl_total']) : null;
$htp_total = isset($_POST['htp_total']) ? f2($_POST['htp_total']) : null;
$ond_total = isset($_POST['ond_total']) ? f2($_POST['ond_total']) : null;

// ----------------------
// 3) UPDATE
// ----------------------
// Guardamos solo el total_distribuidas
$sql = "
    UPDATE funcionario_contrato
    SET total_distribuidas = '$total',
        updated_at = NOW()
    WHERE id_funcionario = '$id'
      AND id_colegio = '$colegio'
      AND id_ccosto = 2811
    LIMIT 1
";
// echo $sql;
// die();

// Si quieres (opcional) guardar el desglose en columnas futuras,
// aquí podrías extender el SET cuando existan esas columnas.

$ok = $db->consulta($sql);

$db->LimpiarConsulta();
$db->CerrarConexion();

if (!$ok) {
    respond(false, array('error' => 'No se pudo actualizar total_distribuidas'));
}

// ----------------------
// 4) Respuesta OK
// ----------------------
respond(true, array(
    'total' => $total,
    // devuelvo también el desglose si venía (opcional)
    'hl_total'  => $hl_total,
    'hnl_total' => $hnl_total,
    'htp_total' => $htp_total,
    'ond_total' => $ond_total
));