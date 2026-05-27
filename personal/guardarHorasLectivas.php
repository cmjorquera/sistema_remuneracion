<?php
session_start();

header('Content-Type: application/json; charset=utf-8');

// Conexión (igual estilo que usas en personal/)
require("../class/mysql.php");
require('../class/funciones.php');
require('../class/persona.php');

$db = new MySQL("personal", "", "");

// Para debug local (puedes comentar en prod)
ini_set('display_errors', 0);
error_reporting(E_ALL);

try {
    // ======= Entradas obligatorias =======
    $id_funcionario = isset($_POST['id_funcionario']) ? (int)$_POST['id_funcionario'] : 0;
    $id_colegio     = isset($_POST['id_colegio'])     ? (int)$_POST['id_colegio']     : 0;
    $ano            = isset($_POST['ano'])            ? (int)$_POST['ano']            : 0;

    if ($id_funcionario === 0 || $id_colegio === 0 || $ano === 0) {
        throw new Exception("Faltan datos obligatorios (funcionario/colegio/a�0�9o).");
    }

    // Normaliza decimales (coma=>punto) y castea a float
    $f = function($k) {
        $v = isset($_POST[$k]) ? str_replace(',', '.', trim($_POST[$k])) : '0';
        return (float)$v;
    };

    // ======= Campos can��nicos recibidos del formulario =======
    $hl_asig1         = $f('hl_asig1');
    $hl_asig2         = $f('hl_asig2');
    $hl_asig3         = $f('hl_asig3');
    $hl_electiva      = $f('hl_electiva');       // <�� este s�� se guarda
    $hl_acomp_coach   = $f('hl_acomp_coach');
    $hl_form_asamblea = $f('hl_form_asamblea');
    $hl_total         = $f('hl_total');          // puede venir calculado en el front







    // ======= Recalcular total en servidor (sin hl_turno_lectura) =======
    $hl_total_srv = $hl_asig1 + $hl_asig2 + $hl_asig3 + $hl_electiva + $hl_acomp_coach + $hl_form_asamblea;

    // Si difiere m��s de 0.01, usamos el del servidor
    if (abs($hl_total_srv - $hl_total) > 0.01) {
        $hl_total = $hl_total_srv;
    }

    // (Opcional) l��mites: m��ximo 54.99
    $cap = function($x) { return min(max($x, 0.0), 54.99); };
    $hl_asig1         = $cap($hl_asig1);
    $hl_asig2         = $cap($hl_asig2);
    $hl_asig3         = $cap($hl_asig3);
    $hl_electiva      = $cap($hl_electiva);
    $hl_acomp_coach   = $cap($hl_acomp_coach);
    $hl_form_asamblea = $cap($hl_form_asamblea);
    $hl_total         = $cap($hl_total);

    // ======= UPSERT (sin hl_turno_lectura) =======
    $sql = "
      INSERT INTO horas_lectivas_docente
        (id_funcionario, id_colegio, ano,
         hl_asig1, hl_asig2, hl_asig3, hl_electiva, hl_acomp_coach, hl_form_asamblea, hl_total, updated_at)
      VALUES
        ($id_funcionario, $id_colegio, $ano,
         $hl_asig1, $hl_asig2, $hl_asig3, $hl_electiva, $hl_acomp_coach, $hl_form_asamblea, $hl_total, NOW())
      ON DUPLICATE KEY UPDATE
        hl_asig1         = VALUES(hl_asig1),
        hl_asig2         = VALUES(hl_asig2),
        hl_asig3         = VALUES(hl_asig3),
        hl_electiva      = VALUES(hl_electiva),
        hl_acomp_coach   = VALUES(hl_acomp_coach),
        hl_form_asamblea = VALUES(hl_form_asamblea),
        hl_total         = VALUES(hl_total),
        updated_at       = NOW()
    ";

    $ok = $db->consulta($sql);
    if (!$ok) {
        throw new Exception("Error SQL: " . $db->error());
    }

    echo json_encode(['status' => 'ok']);
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'msg' => $e->getMessage()]);
}
