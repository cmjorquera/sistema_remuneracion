<?php
header('Content-Type: application/json; charset=UTF-8');

session_start();

/* ============================
   LOG (Producción)
============================ */
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/presupuesto_error.log'); // queda en ajax/update/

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

/* ============================
   MAIN
============================ */
try {

    // DB
    $dbName = 'personal';
    $db = new MySQL($dbName, "", "");
    $db->consulta("SET NAMES 'utf8mb4'");

    // POST base (SIN ?? para compatibilidad)
    $id      = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    $colegio = isset($_POST['colegio']) ? (int)$_POST['colegio'] : 0;
    $ano     = isset($_POST['ano']) ? (int)$_POST['ano'] : 0;

    if ($id <= 0 || $colegio <= 0 || $ano <= 0) {
        respond(false, array('error' => 'Parámetros inválidos'));
    }

    // total viene en "value"
    $total = isset($_POST['value']) ? f2($_POST['value']) : '0.00';

    // columnas adicionales (vienen por append en el payload)
    $jefatura_curso           = isset($_POST['jefatura_curso']) ? f2($_POST['jefatura_curso']) : '0.00';
    $tutoria                  = isset($_POST['tutoria']) ? f2($_POST['tutoria']) : '0.00';
    $perfeccionamiento_martes = isset($_POST['perfeccionamiento_martes']) ? f2($_POST['perfeccionamiento_martes']) : '0.00';
    $academia_contrato        = isset($_POST['academia_contrato']) ? f2($_POST['academia_contrato']) : '0.00';
    $extra_programaticas      = isset($_POST['extra_programaticas']) ? f2($_POST['extra_programaticas']) : '0.00';
    $laboratorio              = isset($_POST['laboratorio']) ? f2($_POST['laboratorio']) : '0.00';
    $encargado_epc            = isset($_POST['encargado_epc']) ? f2($_POST['encargado_epc']) : '0.00';
    $turno_lectura            = isset($_POST['turno_lectura']) ? f2($_POST['turno_lectura']) : '0.00';
    $turno_almuerzo           = isset($_POST['turno_almuerzo']) ? f2($_POST['turno_almuerzo']) : '0.00';
    $turno_patio              = isset($_POST['turno_patio']) ? f2($_POST['turno_patio']) : '0.00';
    $turno_entrada_salida     = isset($_POST['turno_entrada_salida']) ? f2($_POST['turno_entrada_salida']) : '0.00';
    $otras_horas              = isset($_POST['otras_horas']) ? f2($_POST['otras_horas']) : '0.00';

    // (Opcional) límites suaves (0..60) como tu lógica general
    $cap = function ($n) {
        $x = (float)$n;
        if ($x < 0)  $x = 0;
        if ($x > 60) $x = 60;
        return number_format($x, 2, '.', '');
    };

    $jefatura_curso           = $cap($jefatura_curso);
    $tutoria                  = $cap($tutoria);
    $perfeccionamiento_martes = $cap($perfeccionamiento_martes);
    $academia_contrato        = $cap($academia_contrato);
    $extra_programaticas      = $cap($extra_programaticas);
    $laboratorio              = $cap($laboratorio);
    $encargado_epc            = $cap($encargado_epc);
    $turno_almuerzo           = $cap($turno_almuerzo);
    $turno_patio              = $cap($turno_patio);
    $turno_entrada_salida     = $cap($turno_entrada_salida);
    $otras_horas              = $cap($otras_horas);
    // El total HNL puede superar 60 (es la suma de múltiples columnas), no se recorta.
    if ((float)$total < 0) $total = '0.00';

    // UPDATE (estilo similar a lectivas)
    $sql = "
        UPDATE horas_no_lectivas_docente
        SET
            jefatura_curso = '$jefatura_curso',
            tutoria = '$tutoria',
            perfeccionamiento_martes = '$perfeccionamiento_martes',
            academia_contrato = '$academia_contrato',
            extra_programaticas = '$extra_programaticas',
            laboratorio = '$laboratorio',
            encargado_epc = '$encargado_epc',
            turno_almuerzo = '$turno_almuerzo',
            turno_patio = '$turno_patio',
            turno_entrada_salida = '$turno_entrada_salida',
            otras_horas = '$otras_horas',
            total = '$total',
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
        error_log("HNL UPDATE FAIL | id=$id colegio=$colegio ano=$ano | sql=" . preg_replace('/\s+/', ' ', $sql));
        respond(false, array('error' => 'No se pudo actualizar total HNL.'));
    }

    respond(true, array(
        'total' => $total
    ));

} catch (Throwable $e) {
    error_log("HNL EXCEPTION: " . $e->getMessage());
    respond(false, array('error' => 'Error interno (ver log).'));
}
