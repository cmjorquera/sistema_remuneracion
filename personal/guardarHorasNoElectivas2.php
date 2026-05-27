<?php
session_start();

header('Content-Type: text/plain; charset=utf-8');
require("../class/mysql.php");
require('../class/funciones.php');
require('../class/persona.php');

try {
    if (empty($_SESSION['bd'])) throw new Exception('Sesion sin base de datos activa.');
    $db = new MySQL("personal", "", "");
    if (!$db) throw new Exception('No fue posible conectar a la base de datos.');

    $num = function ($k, $def = 0.0) {
        if (!isset($_POST[$k]) || $_POST[$k] === '') return (float)$def;
        $v = str_replace(',', '.', trim((string)$_POST[$k]));
        return is_numeric($v) ? (float)$v : (float)$def;
    };
    $int = function ($k, $def = 0) {
        return isset($_POST[$k]) ? (int)$_POST[$k] : (int)$def;
    };

    $id_funcionario = $int('id_funcionario');
    $id_colegio     = $int('id_colegio');
    $ano            = $int('ano');
    if ($id_funcionario === 0 || $id_colegio === 0 || $ano === 0) {
        throw new Exception('Faltan datos obligatorios (id_funcionario, id_colegio, ano).');
    }

    $planificacion            = $num('hnl_planificacion_1');
    $jefatura_curso           = $num('hnl_jefatura_1');
    $tutoria                  = $num('hnl_tutoria_1');
    $perfeccionamiento_martes = $num('hnl_perf_martes_1');
    $academia_contrato        = $num('hnl_academia_1');
    $extra_programaticas      = $num('hnl_extra_prog_1');
    $laboratorio              = $num('hnl_laboratorio_1');
    $encargado_epc            = $num('hnl_encargado_epc_1');
    $turno_almuerzo           = $num('hnl_turno_almuerzo_1');
    $turno_patio              = $num('hnl_turno_patio_1');
    $turno_entrada_salida     = $num('hnl_turno_entrada_salida_1');
    $otras_horas              = $num('hnl_otras_1');
    $total                    = $num('hnl_total_1');
    $descripcion_otras        = isset($_POST['hnl_descripcion_1']) ? trim((string)$_POST['hnl_descripcion_1']) : '';
    $descripcion_otras        = method_exists($db, 'escape') ? $db->escape($descripcion_otras) : addslashes($descripcion_otras);

    $rowId = 0;
    $rs = $db->consulta("
        SELECT id
        FROM horas_no_lectivas_docente
        WHERE id_funcionario = {$id_funcionario}
          AND id_colegio = {$id_colegio}
          AND ano = {$ano}
        LIMIT 1
    ");
    if ($rs && $db->num_rows($rs) > 0) {
        $r = $db->fetch_array($rs);
        $rowId = (int)$r['id'];
    }
    if (method_exists($db, 'LimpiarConsulta')) { $db->LimpiarConsulta(); }

    if ($rowId > 0) {
        $sql = "
            UPDATE horas_no_lectivas_docente
            SET
                planificacion            = {$planificacion},
                jefatura_curso           = {$jefatura_curso},
                tutoria                  = {$tutoria},
                perfeccionamiento_martes = {$perfeccionamiento_martes},
                academia_contrato        = {$academia_contrato},
                extra_programaticas      = {$extra_programaticas},
                laboratorio              = {$laboratorio},
                encargado_epc            = {$encargado_epc},
                turno_almuerzo           = {$turno_almuerzo},
                turno_patio              = {$turno_patio},
                turno_entrada_salida     = {$turno_entrada_salida},
                otras_horas              = {$otras_horas},
                descripcion_otras        = '{$descripcion_otras}',
                total                    = {$total},
                updated_at               = NOW()
            WHERE id = {$rowId}
            LIMIT 1
        ";
    } else {
        $sql = "
            INSERT INTO horas_no_lectivas_docente
                (id_funcionario, id_colegio, ano,
                 planificacion, jefatura_curso, tutoria, perfeccionamiento_martes,
                 academia_contrato, extra_programaticas, laboratorio, encargado_epc,
                 turno_almuerzo, turno_patio, turno_entrada_salida,
                 otras_horas, descripcion_otras, total, created_at, updated_at)
            VALUES
                ({$id_funcionario}, {$id_colegio}, {$ano},
                 {$planificacion}, {$jefatura_curso}, {$tutoria}, {$perfeccionamiento_martes},
                 {$academia_contrato}, {$extra_programaticas}, {$laboratorio}, {$encargado_epc},
                 {$turno_almuerzo}, {$turno_patio}, {$turno_entrada_salida},
                 {$otras_horas}, '{$descripcion_otras}', {$total}, NOW(), NOW())
        ";
    }

    $ok = $db->consulta($sql);
    if (!$ok) {
        $err = method_exists($db, 'error') ? $db->error() : 'Error SQL';
        throw new Exception($err);
    }

    echo "OK";
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage();
}
