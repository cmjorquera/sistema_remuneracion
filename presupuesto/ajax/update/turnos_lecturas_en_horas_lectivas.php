<?php
header('Content-Type: application/json; charset=UTF-8');

session_start();

error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/presupuesto_error.log');

require_once __DIR__ . '/../../../class/mysql.php';

if (!function_exists('f2')) {
    function f2($v) {
        $v = str_replace(',', '.', (string)$v);
        return number_format((float)$v, 2, '.', '');
    }
}

if (!function_exists('respond')) {
    function respond($ok, $arr = array()) {
        echo json_encode(array_merge(array('ok' => (bool)$ok), $arr));
        exit;
    }
}

try {
    $dbName = 'personal';
    $db = new MySQL($dbName, "", "");
    $db->consulta("SET NAMES 'utf8mb4'");

    $id      = isset($_POST['id']) ? (int)$_POST['id'] : 0; // id_funcionario
    $colegio = isset($_POST['colegio']) ? (int)$_POST['colegio'] : 0; // id_colegio
    $ano     = isset($_POST['ano']) ? (int)$_POST['ano'] : 0;

    if ($id <= 0 || $colegio <= 0 || $ano <= 0) {
        respond(false, array('error' => 'Parámetros inválidos'));
    }

    // Mantiene la lógica ya usada en presupuesto.php:
    // hl_total ya incluye turno lectura cuando ese turno está en horas lectivas.
    // hl_cronologica = hl_total * 40 / 60
    // htp_cronologica = htp_total * 40 / 60
    // otras_no_doc_cronologica = total_horas_no_docentes * 40 / 60
    // hnl_cronologica = jornada - hl_cronologica - htp_cronologica - otras_no_doc_cronologica
    // hl_ht_pct = (hl_cronologica / (hl_cronologica + hnl_cronologica)) * 100
    // hnl_ht_pct = (hl_cronologica / (hnl_cronologica + hl_cronologica)) * 100
    $hl_cronologica            = isset($_POST['hl_cronologica']) ? f2($_POST['hl_cronologica']) : '0.00';
    $htp_cronologica           = isset($_POST['htp_cronologica']) ? f2($_POST['htp_cronologica']) : '0.00';
    $otras_no_doc_cronologica  = isset($_POST['otras_no_doc_cronologica']) ? f2($_POST['otras_no_doc_cronologica']) : '0.00';
    $hnl_cronologica           = isset($_POST['hnl_cronologica']) ? f2($_POST['hnl_cronologica']) : '0.00';
    $hl_ht_pct                 = isset($_POST['hl_ht_pct']) ? f2($_POST['hl_ht_pct']) : '0.00';
    $hnl_ht_pct                = isset($_POST['hnl_ht_pct']) ? f2($_POST['hnl_ht_pct']) : '0.00';

    $sqlCheck = "
        SELECT id
        FROM turnos_lectura_en_horas_lectivas
        WHERE id_funcionario = '$id'
          AND id_colegio = '$colegio'
          AND ano = '$ano'
        LIMIT 1
    ";
    $rsCheck = $db->consulta($sqlCheck);
    $exists = ($rsCheck && $db->num_rows($rsCheck) > 0);

    if ($exists) {
        $sql = "
            UPDATE turnos_lectura_en_horas_lectivas
            SET
                hl_cronologica = '$hl_cronologica',
                htp_cronologica = '$htp_cronologica',
                otras_no_doc_cronologica = '$otras_no_doc_cronologica',
                hnl_cronologica = '$hnl_cronologica',
                hl_ht_pct = '$hl_ht_pct',
                hnl_ht_pct = '$hnl_ht_pct',
                updated_at = NOW()
            WHERE id_funcionario = '$id'
              AND id_colegio = '$colegio'
              AND ano = '$ano'
            LIMIT 1
        ";
    } else {
        $sql = "
            INSERT INTO turnos_lectura_en_horas_lectivas (
                id_funcionario,
                id_colegio,
                ano,
                hl_cronologica,
                htp_cronologica,
                otras_no_doc_cronologica,
                hnl_cronologica,
                hl_ht_pct,
                hnl_ht_pct,
                created_at,
                updated_at
            ) VALUES (
                '$id',
                '$colegio',
                '$ano',
                '$hl_cronologica',
                '$htp_cronologica',
                '$otras_no_doc_cronologica',
                '$hnl_cronologica',
                '$hl_ht_pct',
                '$hnl_ht_pct',
                NOW(),
                NOW()
            )
        ";
    }

    $ok = $db->consulta($sql);

    $db->LimpiarConsulta();
    $db->CerrarConexion();

    if (!$ok) {
        error_log("TURNOS LECTURA HL UPSERT FAIL | id_funcionario=$id colegio=$colegio ano=$ano | sql=" . preg_replace('/\s+/', ' ', $sql));
        respond(false, array('error' => 'No se pudo guardar turnos lectura en horas lectivas.'));
    }

    respond(true, array(
        'hl_cronologica' => $hl_cronologica,
        'htp_cronologica' => $htp_cronologica,
        'otras_no_doc_cronologica' => $otras_no_doc_cronologica,
        'hnl_cronologica' => $hnl_cronologica,
        'hl_ht_pct' => $hl_ht_pct,
        'hnl_ht_pct' => $hnl_ht_pct,
        'mode' => $exists ? 'update' : 'insert'
    ));
} catch (Throwable $e) {
    error_log("TURNOS LECTURA HL EXCEPTION: " . $e->getMessage());
    respond(false, array('error' => 'Error interno (ver log).'));
}
