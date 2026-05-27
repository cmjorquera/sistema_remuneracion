<?php
header('Content-Type: application/json; charset=UTF-8');

session_start();
require_once __DIR__ . '/../../class/mysql.php';

$db = new MySQL("personal", "", "");

$id      = isset($_POST['id'])      ? (int)$_POST['id']      : 0; // id_funcionario
$colegio = isset($_POST['colegio']) ? (int)$_POST['colegio'] : 0;
$ano     = isset($_POST['ano'])     ? (int)$_POST['ano']     : 0;
$field   = isset($_POST['field'])   ? trim((string)$_POST['field']) : '';

$ALLOWED_FIELDS = array('hl_asig1', 'hl_asig2', 'hl_asig3', 'hl_electiva');

if ($id <= 0 || $colegio <= 0 || $ano <= 0 || $field === '') {
    echo json_encode(array('ok' => false, 'error' => 'Parámetros incompletos'));
    exit;
}

if (!in_array($field, $ALLOWED_FIELDS, true)) {
    echo json_encode(array('ok' => false, 'error' => 'Campo no permitido'));
    exit;
}

$fieldEsc = '`' . $field . '`';

$sql = "
    UPDATE horas_lectivas_docente
       SET $fieldEsc = 0.00
     WHERE id_funcionario = $id
       AND id_colegio     = $colegio
       AND ano            = $ano
     LIMIT 1
";

$ok = $db->consulta($sql);

if (!$ok) {
    echo json_encode(array(
        'ok' => false,
        'error' => 'No se pudo resetear la hora lectiva'
    ));
    exit;
}

echo json_encode(array(
    'ok' => true,
    'field' => $field,
    'value' => '0.00',
    'label' => '0,00'
));

