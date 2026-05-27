<?php
// ajax/horas_no_lectivas_docente.php
// Compatible PHP 5.x / 7.0 — Actualiza/Inserta un único campo en horas_no_lectivas_docente
// Incluye soporte explícito para la columna `descripcion_otras`.

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);
// Usamos /tmp para evitar problemas de permisos en public_html
ini_set('error_log', '/tmp/hnl_endpoint_error.log');

header('Content-Type: application/json; charset=UTF-8');

session_start();
require_once __DIR__ . '/../../class/mysql.php';

// ===== Helpers =====
function jexit($arr) { echo json_encode($arr, JSON_UNESCAPED_UNICODE); exit; }

// Escapado tolerante (usa real_escape_string si existe, sino addslashes)
function esc_val($db, $v) {
  if (is_null($v)) return 'NULL';
  if (method_exists($db, 'real_escape_string')) return "'" . $db->real_escape_string($v) . "'";
  return "'" . addslashes($v) . "'";
}

// Nombres de columna seguros con backticks
function esc_field($name) {
  return '`' . str_replace('`', '``', $name) . '`';
}

function normalizar_numero_decimal($value) {
  $v = trim((string)$value);
  if ($v === '') return null;
  $v = str_replace(',', '.', $v);
  return is_numeric($v) ? (float)$v : 0.0;
}

// ===== Conexión =====
$base = 'personal';
$db   = new MySQL($base, '', '');

// ===== Entrada =====
$id      = isset($_POST['id'])      ? (int)$_POST['id']      : 0;   // id_funcionario
$colegio = isset($_POST['colegio']) ? (int)$_POST['colegio'] : 0;
$ano     = isset($_POST['ano'])     ? (int)$_POST['ano']     : 0;

$field   = isset($_POST['field'])   ? (string)$_POST['field'] : '';
$value   = isset($_POST['value'])   ? $_POST['value']         : null;
$dtype   = isset($_POST['dtype'])   ? (string)$_POST['dtype'] : 'text';

// ===== Validaciones mínimas =====
if ($id <= 0 || $colegio <= 0 || $ano <= 0) {
  jexit(['ok' => false, 'error' => 'Parámetros inválidos (id_funcionario / id_colegio / ano).']);
}
if ($field === '') {
  jexit(['ok' => false, 'error' => 'Falta el nombre del campo (field).']);
}

// ===== Whitelist de columnas válidas en horas_no_lectivas_docente =====
// (de tu definición: planificacion, jefatura_curso, tutoria, perfeccionamiento_martes, academia_contrato,
//  extra_programaticas, laboratorio, encargado_epc, turno_lectura, turno_almuerzo, turno_patio,
//  turno_entrada_salida, otras_horas, descripcion_otras, total)
$allowedFields = array(
  'planificacion',
  'jefatura_curso',
  'tutoria',
  'perfeccionamiento_martes',
  'academia_contrato',
  'extra_programaticas',
  'laboratorio',
  'encargado_epc',
  'turno_almuerzo',
  'turno_patio',
  'turno_entrada_salida',
  'otras_horas',
  'descripcion_otras',
  'total'
);

$numericFields = array(
  'planificacion',
  'jefatura_curso',
  'tutoria',
  'perfeccionamiento_martes',
  'academia_contrato',
  'extra_programaticas',
  'laboratorio',
  'encargado_epc',
  'turno_almuerzo',
  'turno_patio',
  'turno_entrada_salida',
  'otras_horas',
  'total'
);

if (!in_array($field, $allowedFields, true)) {
  jexit(['ok' => false, 'error' => 'Campo no permitido: ' . $field]);
}

// ===== Normalización de valor y etiqueta =====
$label = '';
if ($dtype === 'number' || in_array($field, $numericFields, true)) {
  // Normaliza números (usa punto como decimal internamente)
  $num = normalizar_numero_decimal($value);
  $label = ($num === null) ? '0,00' : number_format($num, 2, ',', '.');
  $valueSql = ($num === null) ? '0.00' : number_format($num, 2, '.', '');
} else {
  // Texto (incluye descripcion_otras)
  $val = trim((string)$value);
  if (strlen($val) > 10000) $val = substr($val, 0, 10000);
  $label = ($val === '') ? '—' : $val;
  $valueSql = esc_val($db, $val);
}

// ===== Verifica si existe fila para (id_funcionario, id_colegio, ano) =====
$sqlCheck = "
  SELECT id
  FROM horas_no_lectivas_docente
  WHERE id_funcionario = " . (int)$id . "
    AND id_colegio     = " . (int)$colegio . "
    AND ano            = " . (int)$ano . "
  LIMIT 1
";
$rsCheck = null;
if (method_exists($db, 'consulta')) {
  $rsCheck = $db->consulta($sqlCheck);
} else if (method_exists($db, 'query')) {
  $rsCheck = $db->query($sqlCheck);
} else {
  jexit(['ok' => false, 'error' => 'Clase MySQL sin método consulta/query.']);
}

$exists = false;
if ($rsCheck && method_exists($db, 'fetch_array')) {
  $row = $db->fetch_array($rsCheck);
  if ($row) $exists = true;
}

// ===== Arma SQL (UPDATE si existe; INSERT si no) =====
$fieldEsc = esc_field($field);
if ($exists) {
  $sql = "
    UPDATE horas_no_lectivas_docente
       SET {$fieldEsc} = {$valueSql}
     WHERE id_funcionario = " . (int)$id . "
       AND id_colegio     = " . (int)$colegio . "
       AND ano            = " . (int)$ano . "
     LIMIT 1
  ";
} else {
  // INSERT mínimo con PK lógica + el campo solicitado
  $sql = "
    INSERT INTO horas_no_lectivas_docente (id_funcionario, id_colegio, ano, {$fieldEsc})
    VALUES (" . (int)$id . ", " . (int)$colegio . ", " . (int)$ano . ", {$valueSql})
  ";
}

// ===== Ejecuta =====
$ok = false;
if (method_exists($db, 'consulta')) {
  $ok = $db->consulta($sql);
} else if (method_exists($db, 'query')) {
  $ok = $db->query($sql);
}

if ($ok) {
  jexit(['ok' => true, 'label' => $label]);
}

// Si falla, intenta devolver el error del wrapper si existe
$err = '';
if (property_exists($db, 'error') && $db->error) {
  $err = (string)$db->error;
} else if (method_exists($db, 'error')) {
  $err = (string)$db->error();
}
jexit(['ok' => false, 'error' => 'No se pudo guardar', 'sql' => $sql, 'sql_error' => $err]);
