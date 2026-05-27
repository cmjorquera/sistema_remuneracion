<?php
declare(strict_types=1);
session_start();

header('Content-Type: application/json; charset=UTF-8');

require_once __DIR__ . '/../../class/conexion.php'; // ajusta si tu ruta real difiere

function respond(bool $ok, array $extra = []): void {
    echo json_encode(array_merge(['ok' => $ok], $extra));
    exit;
}

/**
 * Normaliza número tipo "1.234.567" o "1234567" o "1234,56" a float
 * (lo usamos aunque sueldo normalmente sea entero).
 */
function f2($v): float {
    if ($v === null) return 0.0;
    $s = trim((string)$v);
    if ($s === '') return 0.0;

    // quita símbolo $ y espacios
    $s = str_replace(['$', ' '], '', $s);

    // si viene "1.234.567" (miles) => quitamos puntos
    // si viene "1234,56" => cambiamos coma por punto
    // si viene "1.234,56" => primero quitamos puntos, luego coma a punto
    $s = str_replace('.', '', $s);
    $s = str_replace(',', '.', $s);

    $n = (float)$s;
    return $n;
}

// =========================
// 1) Conexión
// =========================
$dbName = 'personal';
$db = new MySQL($dbName, "", "");
$db->consulta("SET NAMES 'utf8mb4'");

// =========================
// 2) Parámetros esperados
// =========================
// id = id_funcionario
$id      = (int)($_POST['id'] ?? 0);
$colegio = (int)($_POST['colegio'] ?? 0);

// value = nuevo sueldo
$sueldo = f2($_POST['value'] ?? $_POST['sueldo'] ?? 0);

// Validación básica
if ($id <= 0 || $colegio <= 0) {
    respond(false, ['error' => 'Parámetros inválidos (id/colegio).']);
}

// sueldo normalmente entero
$sueldoInt = (int)round($sueldo);
if ($sueldoInt < 0) $sueldoInt = 0;

// =========================
// 3) UPDATE
// =========================
// Nota: tu tabla no muestra "ano", así que no filtramos por año.
$sql = "
    UPDATE funcionario_contrato
       SET sueldo = {$sueldoInt},
           updated_at = NOW()
     WHERE id_funcionario = {$id}
       AND id_colegio     = {$colegio}
     LIMIT 1
";

$ok = $db->consulta($sql);

if (!$ok) {
    respond(false, ['error' => 'No se pudo actualizar sueldo.']);
}

// opcional: devolver label formateado para UI
$label = '$ ' . number_format($sueldoInt, 0, ',', '.');

respond(true, [
    'label' => $label,
    'sueldo' => $sueldoInt
]);
