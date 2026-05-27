<?php
header('Content-Type: application/json; charset=UTF-8');

session_start();
require_once __DIR__ . '/../../class/mysql.php';

$db = new MySQL("personal", "", "");

// -------- Entrada --------
$id      = isset($_POST['id'])      ? (int)$_POST['id']      : 0; // id_funcionario
$field   = isset($_POST['field'])   ? trim($_POST['field'])  : '';
$value   = isset($_POST['value'])   ? $_POST['value']        : null;
$colegio = isset($_POST['colegio']) ? (int)$_POST['colegio'] : 0;
$ano     = isset($_POST['ano'])     ? (int)$_POST['ano']     : 2025;

if (!$id || !$field) {
    echo json_encode(['ok' => false, 'error' => 'Parámetros incompletos']);
    exit;
}

// -------- Campos permitidos --------
$ALLOWED_FIELDS_NUM = [
    'coordinacion',
    'jefe_departamento',
    'encargado_utp',
    'otras_horas',
    'total',
];
$ALLOWED_FIELDS_TEXT = [
    'descripcion_otras',
];

if (!in_array($field, $ALLOWED_FIELDS_NUM, true) && !in_array($field, $ALLOWED_FIELDS_TEXT, true)) {
    echo json_encode(['ok' => false, 'error' => 'Campo no permitido']);
    exit;
}

$fieldEsc = '`' . $field . '`';

// -------- Normalizar valor --------
$rawVal = $value;
$valSQL = 'NULL';
$value  = null;

if (in_array($field, $ALLOWED_FIELDS_TEXT, true)) {
    // Texto (descripcion_otras)
    $value  = (string)$rawVal;
    $valSQL = "'" . addslashes($value) . "'";
} else {
    // Números (horas)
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

// -------- Ver si ya existe la fila (id_funcionario + colegio + año) --------
$existe = false;
$sqlCheck = "
    SELECT id
    FROM horas_tecnico_pedagogicas_docente
    WHERE id_funcionario = $id
      AND id_colegio     = $colegio
      AND ano            = $ano
    LIMIT 1
";
$rsCheck = $db->consulta($sqlCheck);
if ($rsCheck && $db->num_rows($rsCheck) > 0) {
    $existe = true;
}

// -------- INSERT o UPDATE --------
if ($existe) {
    $sql = "
        UPDATE horas_tecnico_pedagogicas_docente
           SET $fieldEsc = $valSQL
         WHERE id_funcionario = $id
           AND id_colegio     = $colegio
           AND ano            = $ano
         LIMIT 1
    ";
} else {
    $sql = "
        INSERT INTO horas_tecnico_pedagogicas_docente
            (id_funcionario, id_colegio, ano, $fieldEsc)
        VALUES
            ($id, $colegio, $ano, $valSQL)
    ";
}

$ok = $db->consulta($sql);

if (!$ok) {
    echo json_encode([
        'ok'    => false,
        'error' => 'Error SQL en horas_tecnico_pedagogicas_docente'
    ]);
    exit;
}

// -------- Label para el front --------
$label = '';

if (in_array($field, $ALLOWED_FIELDS_TEXT, true)) {
    $label = $value;
} else {
    if ($value !== null) {
        $label = number_format($value, 2, ',', '.');
    }
}

echo json_encode([
    'ok'    => true,
    'label' => $label
]);
