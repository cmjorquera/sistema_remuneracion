<?php
header('Content-Type: application/json; charset=UTF-8');

error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ob_start();

session_start();
require_once __DIR__ . '/../../class/mysql.php';

function respond_json($arr) {
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    echo json_encode($arr, JSON_UNESCAPED_UNICODE);
    exit;
}

$db = new MySQL("personal", "", "");

// -------- Entrada --------
$id      = isset($_POST['id'])      ? (int)$_POST['id']      : 0; // id_funcionario
$field   = isset($_POST['field'])   ? trim($_POST['field'])  : '';
$value   = isset($_POST['value'])   ? $_POST['value']        : null;
$colegio = isset($_POST['colegio']) ? (int)$_POST['colegio'] : 0;
$ano     = isset($_POST['ano'])     ? (int)$_POST['ano']     : 0;

if (!$id || !$field || !$colegio || !$ano) {
    respond_json(['ok' => false, 'error' => 'Parámetros incompletos']);
}

// -------- Campos permitidos --------
$ALLOWED_FIELDS_NUM  = ['horas', 'total_horas_no_docentes'];
$ALLOWED_FIELDS_TEXT = ['descripcion'];

if (!in_array($field, $ALLOWED_FIELDS_NUM, true) && !in_array($field, $ALLOWED_FIELDS_TEXT, true)) {
    respond_json(['ok' => false, 'error' => 'Campo no permitido']);
}

$fieldEsc = '`' . $field . '`';

// -------- Normalizar valor --------
$rawVal = $value;
$valSQL = 'NULL';
$value  = null;

if (in_array($field, $ALLOWED_FIELDS_TEXT, true)) {
    // Texto
    $value  = (string)$rawVal;
    $valSQL = "'" . addslashes($value) . "'";
} else {
    // Número (horas)
    $v = trim((string)$rawVal);
    if ($v === '') {
        $value  = null;
        $valSQL = 'NULL';
    } else {
        $v      = str_replace(',', '.', $v);
        $value  = (float)$v;
        $valSQL = str_replace(',', '.', (string)$value);
    }
}

// -------- INSERT o UPDATE según exista fila --------
$exists = false;
$sqlCheck = "
    SELECT id
    FROM horas_no_docentes_docente
    WHERE id_funcionario = $id
      AND id_colegio     = $colegio
      AND ano            = $ano
    LIMIT 1
";
$rsCheck = $db->consulta($sqlCheck);
if ($rsCheck && $db->num_rows($rsCheck) > 0) {
    $exists = true;
}

if ($exists) {
    $sql = "
        UPDATE horas_no_docentes_docente
           SET $fieldEsc = $valSQL
         WHERE id_funcionario = $id
           AND id_colegio     = $colegio
           AND ano            = $ano
         LIMIT 1
    ";
} else {
    $sql = "
        INSERT INTO horas_no_docentes_docente (id_funcionario, id_colegio, ano, $fieldEsc)
        VALUES ($id, $colegio, $ano, $valSQL)
    ";
}

$ok = $db->consulta($sql);

if (!$ok) {
    respond_json([
        'ok'    => false,
        'error' => 'Error SQL en horas_no_docentes_docente',
        'sql'   => $sql
    ]);
}

// -------- Label para devolver al front --------
$label = '';

if (in_array($field, $ALLOWED_FIELDS_TEXT, true)) {
    $label = $value;
} else {
    if ($value !== null) {
        $label = number_format($value, 2, ',', '.'); // 3.33 -> "3,33"
    }
}

respond_json([
    'ok'    => true,
    'label' => $label
]);
