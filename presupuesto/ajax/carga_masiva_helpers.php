<?php

require_once __DIR__ . '/../../class/mysql.php';
require_once __DIR__ . '/../class/CargaMasivaFuncionarios.php';

function cargaMasivaResponderJson($payload, $status = 200)
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function cargaMasivaConectar()
{
    $bd = 'personal';
    $conexion = mysqli_connect('localhost', 'personasseduc_seduc', 'Seduc00.,', 'personasseduc_' . $bd);
    if (!$conexion) {
        cargaMasivaResponderJson(array('ok' => false, 'error' => 'No se pudo conectar a la base de datos.'), 500);
    }

    mysqli_set_charset($conexion, 'utf8mb4');
    return $conexion;
}

function cargaMasivaNormalizarRun($run)
{
    $raw = strtoupper(trim((string)$run));
    $raw = preg_replace('/[^0-9K]/', '', $raw);

    if ($raw === '' || strlen($raw) < 2) {
        return '';
    }

    $dv = substr($raw, -1);
    $num = ltrim(substr($raw, 0, -1), '0');
    if ($num === '') {
        $num = '0';
    }

    return $num . '-' . $dv;
}

function cargaMasivaObtenerPayloadSesion()
{
    $payload = isset($_SESSION['carga_masiva_presupuesto']) && is_array($_SESSION['carga_masiva_presupuesto'])
        ? $_SESSION['carga_masiva_presupuesto']
        : null;

    if ($payload === null) {
        cargaMasivaResponderJson(array('ok' => false, 'error' => 'No hay una carga masiva procesada en la sesion.'), 400);
    }

    return $payload;
}

function cargaMasivaBuscarFilaPorRut($coleccion, $rut)
{
    if (!is_array($coleccion)) {
        return array();
    }

    foreach ($coleccion as $fila) {
        if (cargaMasivaNormalizarRun(isset($fila['rut']) ? $fila['rut'] : '') === $rut) {
            return is_array($fila) ? $fila : array();
        }
    }

    return array();
}

function cargaMasivaConstruirFilaExcelDesdeSesion($payload, $rut)
{
    $datosPersonales = cargaMasivaBuscarFilaPorRut(isset($payload['datos_personales']) ? $payload['datos_personales'] : array(), $rut);

    if (empty($datosPersonales)) {
        return array();
    }

    return array_merge(
        $datosPersonales,
        cargaMasivaBuscarFilaPorRut(isset($payload['clasificacion_profesor']) ? $payload['clasificacion_profesor'] : array(), $rut),
        cargaMasivaBuscarFilaPorRut(isset($payload['horas_lectivas']) ? $payload['horas_lectivas'] : array(), $rut),
        cargaMasivaBuscarFilaPorRut(isset($payload['horas_no_lectivas']) ? $payload['horas_no_lectivas'] : array(), $rut),
        cargaMasivaBuscarFilaPorRut(isset($payload['horas_tecnico_pedagogicas']) ? $payload['horas_tecnico_pedagogicas'] : array(), $rut),
        cargaMasivaBuscarFilaPorRut(isset($payload['otras_no_docentes']) ? $payload['otras_no_docentes'] : array(), $rut),
        cargaMasivaBuscarFilaPorRut(isset($payload['turnos_lecturas_horas_lectivas']) ? $payload['turnos_lecturas_horas_lectivas'] : array(), $rut),
        cargaMasivaBuscarFilaPorRut(isset($payload['total_horas']) ? $payload['total_horas'] : array(), $rut),
        cargaMasivaBuscarFilaPorRut(isset($payload['remuneraciones']) ? $payload['remuneraciones'] : array(), $rut)
    );
}

function cargaMasivaActualizarEstadoSesion($rut, $estado, $accion, $resultado = array())
{
    if (empty($_SESSION['carga_masiva_presupuesto']) || !is_array($_SESSION['carga_masiva_presupuesto'])) {
        return;
    }

    if (!isset($_SESSION['carga_masiva_presupuesto']['datos_personales']) || !is_array($_SESSION['carga_masiva_presupuesto']['datos_personales'])) {
        return;
    }

    foreach ($_SESSION['carga_masiva_presupuesto']['datos_personales'] as &$fila) {
        if (cargaMasivaNormalizarRun(isset($fila['rut']) ? $fila['rut'] : '') !== $rut) {
            continue;
        }

        $fila['estado_insercion'] = $estado;
        $fila['accion_sugerida'] = $accion;
        if (!empty($resultado)) {
            $fila['resultado_carga_masiva'] = $resultado;
        }
        break;
    }
    unset($fila);
}
