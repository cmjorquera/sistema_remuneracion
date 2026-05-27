<?php
header('Content-Type: application/json; charset=UTF-8');

session_start();
require_once __DIR__ . '/../../class/mysql.php';

$db = new MySQL("personal", "", "");

// -------- ENTRADA --------
$id      = isset($_POST['id'])      ? (int)$_POST['id']      : 0; // id_funcionario
$field   = isset($_POST['field'])   ? trim($_POST['field'])  : '';
$value   = isset($_POST['value'])   ? $_POST['value']        : null;
$colegio = isset($_POST['colegio']) ? (int)$_POST['colegio'] : 0;
$ano     = isset($_POST['ano'])     ? (int)$_POST['ano']     : (int)date('Y');

if (!$id || !$field || !$colegio) {
    echo json_encode(['ok' => false, 'error' => 'Parámetros incompletos']);
    exit;
}

// Solo vamos a permitir cambiar sueldo o valorHora (este último calcula sueldo)
if ($field !== 'sueldo' && $field !== 'valorHora') {
    echo json_encode(['ok' => false, 'error' => 'Campo no permitido']);
    exit;
}

// -------- NORMALIZAR ENTRADA MONTO --------
$raw = (string)$value;
$num = preg_replace('/[^0-9]/', '', $raw);
$monto = ($num === '') ? 0 : (int)$num;

$sueldo = 0;
$valorHora = 0;
$horasTotal = 0.0;

if ($field === 'sueldo') {
    $sueldo = $monto;
} else {
    // Edición inversa: valorHora => sueldo = valorHora * horas_total
    $valorHora = $monto;
    $qHoras = "
        SELECT horas_total
          FROM clasificacion_docente
         WHERE id_funcionario = $id
           AND id_colegio     = $colegio
           AND ano            = $ano
         LIMIT 1
    ";
    $rHoras = $db->consulta($qHoras);
    if ($rHoras && ($rowHoras = $db->fetch_array($rHoras))) {
        $horasTotal = (float)$rowHoras['horas_total'];
    }

    if ($horasTotal <= 0) {
        echo json_encode([
            'ok' => false,
            'error' => 'No se puede calcular sueldo: horas totales es 0.'
        ]);
        exit;
    }

    $sueldo = (int)round($valorHora * $horasTotal);
}

// -------- SOLO UPDATE (no insert) --------
$sql = "
    UPDATE funcionario_contrato
       SET sueldo = $sueldo
     WHERE id_funcionario = $id
       AND id_colegio     = $colegio
     LIMIT 1
";

$ok = $db->consulta($sql);

if (!$ok) {
    echo json_encode([
        'ok'    => false,
        'error' => 'Error SQL en funcionario_contrato'
    ]);
    exit;
}

// -------- LABEL PARA MOSTRAR EN LA CELDA --------
$label = '$ ' . number_format(($field === 'sueldo' ? $sueldo : $valorHora), 0, ',', '.');
$sueldoLabel = '$ ' . number_format($sueldo, 0, ',', '.');

if ($field === 'sueldo') {
    // Si editaron sueldo, derivamos valor hora para mantener sincronía visual
    $qHoras = "
        SELECT horas_total
          FROM clasificacion_docente
         WHERE id_funcionario = $id
           AND id_colegio     = $colegio
           AND ano            = $ano
         LIMIT 1
    ";
    $rHoras = $db->consulta($qHoras);
    if ($rHoras && ($rowHoras = $db->fetch_array($rHoras))) {
        $horasTotal = (float)$rowHoras['horas_total'];
    }
    $valorHora = ($horasTotal > 0) ? (int)round($sueldo / $horasTotal) : 0;
}

$valorHoraLabel = '$ ' . number_format($valorHora, 0, ',', '.');

echo json_encode([
    'ok'    => true,
    'label' => $label,
    'meta'  => [
        'sueldo'          => $sueldo,
        'sueldo_label'    => $sueldoLabel,
        'valorHora'       => $valorHora,
        'valorHora_label' => $valorHoraLabel,
        'horas_total'     => number_format($horasTotal, 2, '.', '')
    ]
]);
