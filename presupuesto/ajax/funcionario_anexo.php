<?php
// ajax/funcionario_anexo.php
// Compatible con PHP 5.x / 7.0 (sin strict_types ni ??)

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/funcionario_anexo_error.log');

header('Content-Type: application/json; charset=UTF-8');

session_start();
require_once __DIR__ . '/../../class/mysql.php';

// =============================
// Helper para salida JSON
// =============================
function responder($r) {
    echo json_encode($r, JSON_UNESCAPED_UNICODE);
    exit;
}

// =============================
// Función para normalizar HH:MM
// - Retorna HH:MM:00
// - Tope 45:00
// =============================
function normalizarHtotal($str) {
    $str = trim((string)$str);
    $h = 0;
    $m = 0;

    // Acepta "40:00", "40:00:00", "40"
    $parts = explode(':', $str);

    if (count($parts) >= 2) {
        $h = (int)$parts[0];
        $m = (int)$parts[1];
    } else {
        $h = (int)$str;
        $m = 0;
    }

    if ($h < 0) $h = 0;
    if ($m < 0) $m = 0;
    if ($h > 45) $h = 45;
    if ($m > 59) $m = 59;

    // Tope exacto 45:00
    if ($h === 45) $m = 0;

    return sprintf('%02d:%02d:00', $h, $m);
}

// =============================
// Lectura de parámetros (sin ??)
// =============================
$id       = isset($_POST['id'])       ? (int)$_POST['id']       : 0; // id_funcionario
$table    = isset($_POST['table'])    ? (string)$_POST['table'] : '';
$field    = isset($_POST['field'])    ? (string)$_POST['field'] : '';
$valueRaw = isset($_POST['value'])    ? (string)$_POST['value'] : '';
$dtype    = isset($_POST['dtype'])    ? (string)$_POST['dtype'] : '';
$colegio  = isset($_POST['colegio'])  ? (int)$_POST['colegio']  : 0;
$ano      = isset($_POST['ano'])      ? (int)$_POST['ano']      : 0;

// =============================
// Validaciones
// =============================
if ($id <= 0 || $colegio <= 0 || $ano <= 0) {
    responder(array('ok' => false, 'error' => 'Parámetros inválidos (id/colegio/año).'));
}

if ($table !== 'funcionario_anexo' || $field !== 'htotal') {
    responder(array('ok' => false, 'error' => 'Tabla o campo no permitidos.'));
}

// =============================
// Conexión
// =============================
$base = 'personal';
$db   = new MySQL($base, '', '');

// =============================
// Normalización
// =============================
$htotal = normalizarHtotal($valueRaw);

// Si tu clase MySQL tiene real_escape_string, úsalo. Si no, queda igual.
// (Como htotal es generado por sprintf y solo tiene dígitos y ":", es seguro igual.)
$htotal_sql = $htotal;
if (method_exists($db, 'real_escape_string')) {
    $htotal_sql = $db->real_escape_string($htotal);
}

// =============================
// Helpers para ejecutar SELECT
// =============================
// Muchas clases custom tienen:
// - consulta($sql) para ejecutar
// - fetch_array / fetch_assoc para leer
// Como no tenemos tu clase exacta, probamos lo más común.

function ejecutar($db, $sql) {
    if (method_exists($db, 'consulta')) return $db->consulta($sql);
    if (method_exists($db, 'query'))    return $db->query($sql);
    return false;
}

function obtenerFila($res, $db) {
    // Intentos comunes según implementaciones
    if (is_object($res) && method_exists($res, 'fetch_assoc')) {
        return $res->fetch_assoc();
    }
    if (is_object($res) && method_exists($res, 'fetch_array')) {
        return $res->fetch_array();
    }
    if (method_exists($db, 'fetch_assoc')) {
        return $db->fetch_assoc($res);
    }
    if (method_exists($db, 'fetch_array')) {
        return $db->fetch_array($res);
    }
    return null;
}

// =============================
// 1) Verificar si existe registro
// =============================
$sqlExiste = "
    SELECT id_funcionario
      FROM funcionario_anexo
     WHERE id_funcionario = ".(int)$id."
       AND id_colegio = ".(int)$colegio."
       AND ano = ".(int)$ano."
     LIMIT 1
";

$resExiste = ejecutar($db, $sqlExiste);
$existe = false;

if ($resExiste) {
    $fila = obtenerFila($resExiste, $db);
    if (is_array($fila) && isset($fila['id_funcionario'])) {
        $existe = true;
    }
}

// =============================
// 2) UPDATE si existe, INSERT si no existe
// =============================
$ok = false;

if ($existe) {

    $sqlUpdate = "
        UPDATE funcionario_anexo
           SET htotal = '".$htotal_sql."'
         WHERE id_funcionario = ".(int)$id."
           AND id_colegio = ".(int)$colegio."
           AND ano = ".(int)$ano."
         LIMIT 1
    ";

    $ok = ejecutar($db, $sqlUpdate);

} else {

    // Inserta con defaults razonables para el resto de columnas
    // Ajusta estos defaults si tu BD exige NOT NULL distinto
    $hpl_num   = 0;
    $hpl_cro   = '00:00:00';
    $hpnl_num  = 0;
    $hpnl_cro  = '00:00:00';
    $colacion  = '00:00:00';

    if (method_exists($db, 'real_escape_string')) {
        $hpl_cro  = $db->real_escape_string($hpl_cro);
        $hpnl_cro = $db->real_escape_string($hpnl_cro);
        $colacion = $db->real_escape_string($colacion);
    }

    $sqlInsert = "
        INSERT INTO funcionario_anexo
            (id_funcionario, htotal, hpl_num, hpl_cro, hpnl_num, hpnl_cro, id_colegio, colacion, ano)
        VALUES
            (".(int)$id.", '".$htotal_sql."', ".(int)$hpl_num.", '".$hpl_cro."', ".(int)$hpnl_num.", '".$hpnl_cro."', ".(int)$colegio.", '".$colacion."', ".(int)$ano.")
    ";

    $ok = ejecutar($db, $sqlInsert);
}

// =============================
// Respuesta
// =============================
if ($ok) {
    responder(array(
        'ok'    => true,
        'label' => substr($htotal, 0, 5), // HH:MM
        'time'  => $htotal                // HH:MM:00
    ));
} else {
    responder(array(
        'ok' => false,
        'error' => 'No se pudo guardar (UPDATE/INSERT falló). Revisa el log funcionario_anexo_error.log'
    ));
}