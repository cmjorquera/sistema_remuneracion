<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/carga_masiva_helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    cargaMasivaResponderJson(array('ok' => false, 'error' => 'Metodo no permitido.'), 405);
}

$rut = cargaMasivaNormalizarRun(isset($_POST['rut']) ? $_POST['rut'] : '');
if ($rut === '') {
    cargaMasivaResponderJson(array('ok' => false, 'error' => 'Debes enviar el RUT del funcionario.'), 400);
}

$payload = cargaMasivaObtenerPayloadSesion();
$filaExcel = cargaMasivaConstruirFilaExcelDesdeSesion($payload, $rut);
if (empty($filaExcel)) {
    cargaMasivaResponderJson(array('ok' => false, 'error' => 'No se encontro ese funcionario dentro de la carga procesada.'), 404);
}

$conexion = cargaMasivaConectar();
$idColegio = isset($_SESSION['id_colegio']) ? (int)$_SESSION['id_colegio'] : (isset($filaExcel['id_colegio']) ? (int)$filaExcel['id_colegio'] : 0);
$ano = isset($payload['meta']['ano']) ? (int)$payload['meta']['ano'] : (int)date('Y');

try {
    $servicio = new CargaMasivaFuncionarios($conexion, $idColegio, $ano);
    $resultado = $servicio->aplicarActualizacionDesdeExcel($filaExcel);

    cargaMasivaActualizarEstadoSesion($rut, 'Actualizado desde Excel', 'omitir', $resultado);

    cargaMasivaResponderJson(array(
        'ok' => true,
        'mensaje' => 'Los datos del funcionario fueron actualizados correctamente.',
        'resultado' => $resultado
    ));
} catch (Throwable $error) {
    cargaMasivaResponderJson(array(
        'ok' => false,
        'error' => $error->getMessage()
    ), 500);
}
