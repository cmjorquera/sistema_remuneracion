<?php
header('Content-Type: application/json; charset=UTF-8');

session_start();

/* ============================
   LOG (Producción)
============================ */
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/presupuesto_error.log'); // ajax/update/

/* ============================
   Dependencias
============================ */
require_once __DIR__ . '/../../../class/mysql.php';

/* ============================
   Helpers
============================ */
if (!function_exists('f2')) {
    function f2($v) {
        $v = str_replace(',', '.', (string)$v);
        return number_format((float)$v, 2, '.', '');
    }
}

if (!function_exists('respond')) {
    function respond($ok, $arr = array()) {
        $out = array_merge(array('ok' => (bool)$ok), $arr);
        echo json_encode($out);
        exit;
    }
}

try {

    // DB
    $dbName = 'personal';
    $db = new MySQL($dbName, "", "");
    $db->consulta("SET NAMES 'utf8mb4'");

    // POST base (SIN ??)
    $id      = isset($_POST['id']) ? (int)$_POST['id'] : 0;        // id_funcionario
    $colegio = isset($_POST['colegio']) ? (int)$_POST['colegio'] : 0;
    $ano     = isset($_POST['ano']) ? (int)$_POST['ano'] : 0;

    if ($id <= 0 || $colegio <= 0 || $ano <= 0) {
        respond(false, array('error' => 'Parámetros inválidos'));
    }

    // total viene en "value"
    $total = isset($_POST['value']) ? f2($_POST['value']) : '0.00';

    // columnas adicionales (vienen por append en el payload)
    $coordinacion      = isset($_POST['coordinacion']) ? f2($_POST['coordinacion']) : '0.00';
    $jefe_departamento = isset($_POST['jefe_departamento']) ? f2($_POST['jefe_departamento']) : '0.00';
    $encargado_utp     = isset($_POST['encargado_utp']) ? f2($_POST['encargado_utp']) : '0.00';
    $otras_horas       = isset($_POST['otras_horas']) ? f2($_POST['otras_horas']) : '0.00';

    // (Opcional) límites suaves 0..60
    $cap = function ($n) {
        $x = (float)$n;
        if ($x < 0)  $x = 0;
        if ($x > 60) $x = 60;
        return number_format($x, 2, '.', '');
    };

    $coordinacion      = $cap($coordinacion);
    $jefe_departamento = $cap($jefe_departamento);
    $encargado_utp     = $cap($encargado_utp);
    $otras_horas       = $cap($otras_horas);
    $total             = $cap($total);

    // UPDATE
    // IMPORTANTE: aquí usamos id_funcionario (según tu corrección previa)
    $sql = "
        UPDATE horas_tecnico_pedagogicas_docente
        SET
            coordinacion        = '$coordinacion',
            jefe_departamento   =  '$jefe_departamento',
            encargado_utp       = '$encargado_utp',
            otras_horas         = '$otras_horas',
            total               = '$total',
            updated_at = NOW()
        WHERE id_funcionario = '$id'
          AND id_colegio = '$colegio'
          AND ano = '$ano'
        LIMIT 1
    ";


    $ok = $db->consulta($sql);

    $db->LimpiarConsulta();
    $db->CerrarConexion();

    if (!$ok) {
        error_log("HTP UPDATE FAIL | id_funcionario=$id colegio=$colegio ano=$ano | sql=" . preg_replace('/\s+/', ' ', $sql));
        respond(false, array('error' => 'No se pudo actualizar total HTP.'));
    }

    respond(true, array(
        'total' => $total
    ));

} catch (Throwable $e) {
    error_log("HTP EXCEPTION: " . $e->getMessage());
    respond(false, array('error' => 'Error interno (ver log).'));
}
