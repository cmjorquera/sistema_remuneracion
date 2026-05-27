<?php
session_start();

if (!isset($_SESSION['id_usuario'])) {
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode(['ok' => false, 'mensaje' => 'Sesión no iniciada.']);
    exit;
}

require_once '../class/mysql.php';
require_once '../class/funciones.php';

header('Content-Type: application/json; charset=utf-8');

function responderCalculos(bool $ok, string $mensaje, array $extra = []): void {
    echo json_encode(array_merge(['ok' => $ok, 'mensaje' => $mensaje], $extra));
    exit;
}

function normalizarNumeroCalculo($valor) {
    $valor = trim((string)$valor);
    if ($valor === '') return null;
    $valor = str_replace(',', '.', $valor);
    if (!is_numeric($valor)) return false;
    $numero = round((float)$valor, 2);
    return $numero < 0 ? false : $numero;
}

function formatoNumeroCalculo($valor) {
    return $valor === null ? null : number_format((float)$valor, 2, '.', '');
}

function guardarSerieCalculo($db, $funcion, $datos, array $config, array $ctx): int {
    $cambios = 0;
    if (!is_array($datos)) return $cambios;
    foreach ($datos as $idAsignatura => $valor) {
        $idAsignatura = (int)$idAsignatura;
        $valorNuevo   = normalizarNumeroCalculo($valor);
        if ($idAsignatura <= 0 || $valorNuevo === null) continue;
        if ($valorNuevo === false) responderCalculos(false, 'Uno de los valores recibidos no es numérico o es negativo.');
        $tabla    = $config['tabla'];
        $campo    = $config['campo'];
        $idColegio = (int)$ctx['id_colegio'];
        $ano       = (int)$ctx['ano'];
        $resSel   = $db->consulta("SELECT id, $campo FROM $tabla WHERE id_colegio = $idColegio AND id_asignatura = $idAsignatura AND ano = $ano LIMIT 1");
        $idRow = 0; $valorAnterior = null;
        if ($resSel && $db->num_rows($resSel) > 0) {
            $rowSel = $db->fetch_array($resSel);
            $idRow  = (int)$rowSel['id'];
            $valorAnterior = is_numeric($rowSel[$campo]) ? round((float)$rowSel[$campo], 2) : null;
        }
        if ($idRow > 0) {
            if (formatoNumeroCalculo($valorAnterior) === formatoNumeroCalculo($valorNuevo)) continue;
            $db->consulta("UPDATE $tabla SET $campo = $valorNuevo WHERE id = $idRow LIMIT 1");
            $accion = 'UPDATE';
        } else {
            $db->consulta("INSERT INTO $tabla (id_colegio, id_asignatura, ano, $campo) VALUES ($idColegio, $idAsignatura, $ano, $valorNuevo)");
            $idRow  = (int)$db->getInsertId();
            $accion = 'INSERT';
        }
        $funcion->registrarLogParametroCalculo((int)$ctx['id_usuario'], (int)$ctx['id_usuario_tipo'], $idColegio, $ano, $tabla, $campo, $idRow, formatoNumeroCalculo($valorAnterior), formatoNumeroCalculo($valorNuevo), $accion);
        $cambios++;
    }
    return $cambios;
}

function guardarPerfeccionamientoMartes($db, $funcion, $datos, array $ctx): int {
    if (!is_array($datos) || empty($datos)) return 0;
    $valorNuevo = null;
    foreach ($datos as $valor) {
        $v = normalizarNumeroCalculo($valor);
        if ($v === null) continue;
        if ($v === false) responderCalculos(false, 'El valor de perfeccionamiento martes no es válido.');
        $valorNuevo = $v;
        break;
    }
    if ($valorNuevo === null) return 0;
    $idColegio = (int)$ctx['id_colegio'];
    $ano       = (int)$ctx['ano'];
    $tabla     = 'calculo_perfeccionamiento_martes';
    $campo     = 'valor_perfeccionamiento_martes';
    $resSel    = $db->consulta("SELECT id, $campo FROM $tabla WHERE id_colegio = $idColegio AND ano = $ano LIMIT 1");
    $idRow = 0; $valorAnterior = null;
    if ($resSel && $db->num_rows($resSel) > 0) {
        $rowSel = $db->fetch_array($resSel);
        $idRow  = (int)$rowSel['id'];
        $valorAnterior = is_numeric($rowSel[$campo]) ? round((float)$rowSel[$campo], 2) : null;
    }
    if ($idRow > 0) {
        if (formatoNumeroCalculo($valorAnterior) === formatoNumeroCalculo($valorNuevo)) return 0;
        $db->consulta("UPDATE $tabla SET $campo = $valorNuevo WHERE id = $idRow LIMIT 1");
        $accion = 'UPDATE';
    } else {
        $db->consulta("INSERT INTO $tabla (ano, id_colegio, $campo) VALUES ($ano, $idColegio, $valorNuevo)");
        $idRow  = (int)$db->getInsertId();
        $accion = 'INSERT';
    }
    $funcion->registrarLogParametroCalculo((int)$ctx['id_usuario'], (int)$ctx['id_usuario_tipo'], $idColegio, $ano, $tabla, $campo, $idRow, formatoNumeroCalculo($valorAnterior), formatoNumeroCalculo($valorNuevo), $accion);
    return 1;
}

try {
    $idUsuario = (int)$_SESSION['id_usuario'];
    $ano = isset($_POST['anio']) ? (int)$_POST['anio'] : (int)date('Y');
    if ($ano < 2000 || $ano > 2100) responderCalculos(false, 'El año recibido no es válido.');
    $idColegioSesion = isset($_SESSION['id_colegio']) ? (int)$_SESSION['id_colegio'] : 0;
    $idColegioPost   = isset($_POST['id_colegio']) ? (int)$_POST['id_colegio'] : 0;
    $idColegio = $idColegioPost > 0 ? $idColegioPost : $idColegioSesion;
    if ($idColegio <= 0) responderCalculos(false, 'No se pudo determinar el colegio asociado al cambio.');
    $jefatura       = isset($_POST['jefatura'])               ? $_POST['jefatura']               : [];
    $tutoria        = isset($_POST['tutoria'])                 ? $_POST['tutoria']                : [];
    $asamblea       = isset($_POST['asamblea'])               ? $_POST['asamblea']               : [];
    $planificacion  = isset($_POST['planificacion'])           ? $_POST['planificacion']          : [];
    $perfMartes     = isset($_POST['perfeccionamiento_martes']) ? $_POST['perfeccionamiento_martes'] : [];
    if (empty($jefatura) && empty($tutoria) && empty($asamblea) && empty($planificacion) && empty($perfMartes)) {
        responderCalculos(false, 'No se recibieron datos para guardar.');
    }
    $db      = new MySQL('personal', '', '');
    $db->consulta("SET NAMES 'utf8mb4'");
    $funcion = new funciones();
    $ctx = [
        'id_usuario'      => $idUsuario,
        'id_usuario_tipo' => isset($_SESSION['id_usuario_tipo']) ? (int)$_SESSION['id_usuario_tipo'] : 0,
        'id_colegio'      => $idColegio,
        'ano'             => $ano,
    ];
    $cambios  = 0;
    $cambios += guardarSerieCalculo($db, $funcion, $planificacion, ['tabla' => 'calculo_planificacion', 'campo' => 'h_planificacion'], $ctx);
    $cambios += guardarSerieCalculo($db, $funcion, $jefatura,      ['tabla' => 'calculo_jefatura',      'campo' => 'valor_jefatura'],    $ctx);
    $cambios += guardarSerieCalculo($db, $funcion, $tutoria,       ['tabla' => 'calculo_tutoria',       'campo' => 'valor_tutoria'],     $ctx);
    $cambios += guardarSerieCalculo($db, $funcion, $asamblea,      ['tabla' => 'calculo_asamblea',      'campo' => 'valor_asamblea'],    $ctx);
    $cambios += guardarPerfeccionamientoMartes($db, $funcion, $perfMartes, $ctx);
    responderCalculos(true, 'Cálculos guardados correctamente para el año ' . $ano . '.', ['cambios' => $cambios]);
} catch (\Throwable $e) {
    responderCalculos(false, 'Error inesperado: ' . $e->getMessage());
}
