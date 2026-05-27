<?php
session_start();

if (!isset($_SESSION['id_usuario'])) {
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode(['ok' => false, 'mensaje' => 'Sesión no iniciada.']);
    exit;
}

require_once '../../class/mysql.php';
require_once '../../class/funciones.php';

header('Content-Type: application/json; charset=utf-8');

function responderFactor(bool $ok, string $msg, array $extra = []): void {
    echo json_encode(array_merge(['ok' => $ok, 'mensaje' => $msg], $extra));
    exit;
}

try {
    $idUsuario       = (int)$_SESSION['id_usuario'];
    $idUsuarioTipo   = isset($_SESSION['id_usuario_tipo']) ? (int)$_SESSION['id_usuario_tipo'] : 0;
    $idColegioSesion = isset($_SESSION['id_colegio'])      ? (int)$_SESSION['id_colegio']      : 0;

    $ano = isset($_POST['anio']) ? (int)$_POST['anio'] : 0;
    if ($ano < 2000 || $ano > 2100) responderFactor(false, 'El año recibido no es válido.');

    $idColegioPost = isset($_POST['id_colegio']) ? (int)$_POST['id_colegio'] : 0;
    $idColegio     = $idColegioPost > 0 ? $idColegioPost : $idColegioSesion;
    if ($idColegio <= 0) responderFactor(false, 'No se pudo determinar el colegio asociado al cambio.');

    $factorRaw = isset($_POST['factor_planificacion_asamblea']) ? str_replace(',', '.', trim((string)$_POST['factor_planificacion_asamblea'])) : '';
    if ($factorRaw === '' || !is_numeric($factorRaw)) responderFactor(false, 'El factor debe ser numérico.');
    $factorNuevo = round((float)$factorRaw, 2);
    if ($factorNuevo < 0) responderFactor(false, 'El factor no puede ser negativo.');

    $db = new MySQL('personal', '', '');
    $db->consulta("SET NAMES 'utf8mb4'");

    $resSel = $db->consulta("SELECT id, valor FROM calculo_factor_planificacion WHERE ano = $ano LIMIT 1");
    $idFactor = 0; $valorAnterior = null;
    if ($resSel && $db->num_rows($resSel) > 0) {
        $row = $db->fetch_array($resSel);
        $idFactor      = (int)$row['id'];
        $valorAnterior = is_numeric($row['valor']) ? round((float)$row['valor'], 2) : null;
    }

    if ($valorAnterior !== null && number_format($valorAnterior, 2, '.', '') === number_format($factorNuevo, 2, '.', '')) {
        responderFactor(true, 'El valor no presenta cambios.', ['valor_nuevo' => number_format($factorNuevo, 2, '.', ''), 'sin_cambios' => true]);
    }

    if ($idFactor > 0) {
        $db->consulta("UPDATE calculo_factor_planificacion SET valor = $factorNuevo WHERE id = $idFactor");
        $accion = 'UPDATE';
    } else {
        $db->consulta("INSERT INTO calculo_factor_planificacion (ano, valor) VALUES ($ano, $factorNuevo)");
        $accion = 'INSERT';
    }

    $funcion = new funciones();
    $funcion->registrarLogParametroCalculo($idUsuario, $idUsuarioTipo, $idColegio, $ano, 'calculo_factor_planificacion', 'valor', null, $valorAnterior === null ? null : number_format($valorAnterior, 2, '.', ''), number_format($factorNuevo, 2, '.', ''), $accion);

    responderFactor(true, 'Factor actualizado correctamente.', ['valor_anterior' => $valorAnterior === null ? null : number_format($valorAnterior, 2, '.', ''), 'valor_nuevo' => number_format($factorNuevo, 2, '.', ''), 'accion' => $accion]);
} catch (\Exception $e) {
    responderFactor(false, 'Error inesperado: ' . $e->getMessage());
}
