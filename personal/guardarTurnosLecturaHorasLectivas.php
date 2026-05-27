<?php
session_start();

header('Content-Type: application/json; charset=utf-8');

require("../class/mysql.php");

$db = new MySQL("personal", "", "");

ini_set('display_errors', 0);
error_reporting(E_ALL);

try {
    $id_funcionario = isset($_POST['id_funcionario']) ? (int)$_POST['id_funcionario'] : 0;
    $id_colegio     = isset($_POST['id_colegio']) ? (int)$_POST['id_colegio'] : 0;
    $ano            = isset($_POST['ano']) ? (int)$_POST['ano'] : 0;

    if ($id_funcionario <= 0 || $id_colegio <= 0 || $ano <= 0) {
        throw new Exception("Faltan datos obligatorios (id_funcionario, id_colegio, ano).");
    }

    $f = function ($k) {
        $v = isset($_POST[$k]) ? str_replace(',', '.', trim($_POST[$k])) : '0';
        return (float)$v;
    };

    $hl_cronologica            = $f('hl_cronologica');
    $htp_cronologica           = $f('htp_cronologica');
    $otras_no_doc_cronologica  = $f('otras_no_doc_cronologica');
    $hnl_cronologica           = $f('hnl_cronologica');
    $hl_ht_pct                 = $f('hl_ht_pct');
    $hnl_ht_pct                = $f('hnl_ht_pct');

    $capHoras = function ($x) {
        if ($x < 0) return 0.0;
        return min($x, 999.99);
    };
    $capPct = function ($x) {
        if ($x < 0) return 0.0;
        return min($x, 999.99);
    };

    $hl_cronologica            = $capHoras($hl_cronologica);
    $htp_cronologica           = $capHoras($htp_cronologica);
    $otras_no_doc_cronologica  = $capHoras($otras_no_doc_cronologica);
    $hnl_cronologica           = $capHoras($hnl_cronologica);
    $hl_ht_pct                 = $capPct($hl_ht_pct);
    $hnl_ht_pct                = $capPct($hnl_ht_pct);

    $sql = "
      INSERT INTO turnos_lectura_en_horas_lectivas
      (
        id_funcionario, id_colegio, ano,
        hl_cronologica, htp_cronologica, otras_no_doc_cronologica, hnl_cronologica,
        hl_ht_pct, hnl_ht_pct, updated_at
      )
      VALUES
      (
        $id_funcionario, $id_colegio, $ano,
        $hl_cronologica, $htp_cronologica, $otras_no_doc_cronologica, $hnl_cronologica,
        $hl_ht_pct, $hnl_ht_pct, NOW()
      )
      ON DUPLICATE KEY UPDATE
        hl_cronologica           = VALUES(hl_cronologica),
        htp_cronologica          = VALUES(htp_cronologica),
        otras_no_doc_cronologica = VALUES(otras_no_doc_cronologica),
        hnl_cronologica          = VALUES(hnl_cronologica),
        hl_ht_pct                = VALUES(hl_ht_pct),
        hnl_ht_pct               = VALUES(hnl_ht_pct),
        updated_at               = NOW()
    ";

    $ok = $db->consulta($sql);
    if (!$ok) {
        throw new Exception("Error SQL: " . $db->error());
    }

    echo json_encode(array('status' => 'ok'));
} catch (Exception $e) {
    echo json_encode(array('status' => 'error', 'msg' => $e->getMessage()));
}

