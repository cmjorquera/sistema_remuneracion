<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../class/conexion.php';
require_once __DIR__ . '/../class/Funciones.php'; // o DatoPresupuesto.php según tu caso

try {
    $idColegio   = (int)($_POST['idColegio'] ?? 0);
    $ano         = (int)($_POST['ano'] ?? 0);
    $profJefeRaw = (int)($_POST['profJefeRaw'] ?? 0);
    $idAsig1     = (int)($_POST['idAsig1'] ?? 0);

    $hl1     = (float)($_POST['hl1'] ?? 0);
    $hl2     = (float)($_POST['hl2'] ?? 0);
    $hl3     = (float)($_POST['hl3'] ?? 0);
    $hlTotal = (float)($_POST['hlTotal'] ?? 0);

    $fn = new Funciones(); // o new DatoPresupuesto()

    $valor = (float)$fn->calcular_planificacion_total(
        $idColegio, $ano, $profJefeRaw, $idAsig1, $hl1, $hl2, $hl3, $hlTotal
    );

    // etiqueta bonita para el badge
    $label = number_format($valor, 2, ',', '.');

    echo json_encode([
        'ok' => true,
        'valor' => round($valor, 2),
        'label' => $label
    ]);
} catch (Throwable $e) {
    echo json_encode([
        'ok' => false,
        'msg' => 'No se pudo recalcular Planificación'
    ]);
}
