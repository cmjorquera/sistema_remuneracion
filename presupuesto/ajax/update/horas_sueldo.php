<?php
/**
 * ajax/update/horas_sueldo.php
 * Actualiza SOLO la columna `sueldo` en `funcionario_contrato`
 * usando (id_funcionario, id_colegio).
 *
 * Espera POST:
 * - id       => id_funcionario
 * - colegio  => id_colegio
 * - value    => sueldo (puede venir con $ y puntos; se normaliza a entero)
 *
 * Respuesta JSON:
 * - { ok: true, value: <int>, label: "$ 1.234.567" }
 * - { ok: false, error: "..." }
 */

header('Content-Type: application/json; charset=utf-8');
session_start();

// Ajusta esta ruta a tu proyecto real (tu clase MySQL/Conexion)
require_once __DIR__ . '/../../class/conexion.php';

function fail($msg, $code = 400) {
    http_response_code($code);
    echo json_encode(['ok' => false, 'error' => $msg], JSON_UNESCAPED_UNICODE);
    exit;
}

$id_funcionario = isset($_POST['id']) ? (int)$_POST['id'] : 0;
$id_colegio     = isset($_POST['colegio']) ? (int)$_POST['colegio'] : 0;

// Normaliza sueldo a entero (CLP)
$raw = isset($_POST['value']) ? (string)$_POST['value'] : '';
$clean = preg_replace('/[^\d]/', '', $raw);
$sueldo = ($clean === '') ? null : (int)$clean;

if ($id_funcionario <= 0) fail('Parámetro "id" inválido.');
if ($id_colegio <= 0) fail('Parámetro "colegio" inválido.');
if ($sueldo === null) fail('Parámetro "value" (sueldo) inválido.');

try {
    // Tu proyecto usa una BD por sesión en varios módulos; respeta eso.
    $bd = 'personal';

    $db = new MySQL($bd, '', '');
    $db->consulta("SET NAMES 'utf8mb4'");

    // Importante: SOLO actualiza sueldo
    $sql = "
        UPDATE funcionario_contrato
        SET sueldo = $sueldo
        WHERE id_funcionario = $id_funcionario
          AND id_colegio = $id_colegio
        LIMIT 1
    ";

    $ok = $db->consulta($sql);
    if (!$ok) {
        fail('No se pudo actualizar el sueldo (consulta falló).', 500);
    }

    echo json_encode([
        'ok'    => true,
        'value' => $sueldo,
        'label' => '$ ' . number_format($sueldo, 0, ',', '.')
    ], JSON_UNESCAPED_UNICODE);
    exit;

} catch (Throwable $e) {
    fail('Error interno al actualizar sueldo.', 500);
}
