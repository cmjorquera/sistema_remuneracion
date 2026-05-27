<?php

require_once __DIR__ . '/../config.php';

try {
    $db = calculoHoraDb();
    $run = strtoupper(trim((string)(isset($_POST['run']) ? $_POST['run'] : (isset($_GET['run']) ? $_GET['run'] : ''))));
    $runNormalized = preg_replace('/[^0-9K]/', '', $run);
    $runCompact = $runNormalized;
    if (strlen($runCompact) > 1) {
        $runCompact = substr($runCompact, 0, -1) . '-' . substr($runCompact, -1);
    }
    $idColegio = isset($_POST['id_colegio']) ? (int)$_POST['id_colegio'] : (isset($_GET['id_colegio']) ? (int)$_GET['id_colegio'] : 0);
    $ano = isset($_POST['ano']) ? (int)$_POST['ano'] : (isset($_GET['ano']) ? (int)$_GET['ano'] : (int)date('Y'));

    if ($runNormalized === '') {
        calculoHoraJsonResponse(['ok' => true, 'exists' => false]);
    }

    $runCompactEsc = $db->escape($runCompact);
    $runNormalizedEsc = $db->escape($runNormalized);

    $res = $db->consulta("
        SELECT id_funcionario, run, nombre, ape_paterno, ape_materno, id_nacionalidad, id_sexo
        FROM funcionario
        WHERE REPLACE(REPLACE(UPPER(TRIM(run)), '.', ''), ' ', '') IN ('$runCompactEsc', '$runNormalizedEsc')
        LIMIT 1
    ");
    $row = $db->fetch_array($res);

    if (!$row) {
        calculoHoraJsonResponse(['ok' => true, 'exists' => false]);
    }

    $tieneHorario = false;
    if ($idColegio > 0 && $ano > 0) {
        $idFun = (int)$row['id_funcionario'];
        $resHorario = $db->consulta("
            SELECT 1
            FROM funcionario_horario
            WHERE id_funcionario = $idFun
              AND id_colegio = $idColegio
              AND ano = $ano
            LIMIT 1
        ");
        $tieneHorario = (bool)$db->fetch_array($resHorario);
    }

    calculoHoraJsonResponse([
        'ok' => true,
        'exists' => true,
        'id_funcionario' => (int)$row['id_funcionario'],
        'run' => $row['run'],
        'nombre' => $row['nombre'],
        'ape_paterno' => $row['ape_paterno'],
        'ape_materno' => $row['ape_materno'],
        'id_nacionalidad' => isset($row['id_nacionalidad']) ? (int)$row['id_nacionalidad'] : 0,
        'id_sexo' => isset($row['id_sexo']) ? (int)$row['id_sexo'] : 0,
        'tiene_horario' => $tieneHorario,
    ]);
} catch (Exception $e) {
    calculoHoraJsonResponse(['ok' => false, 'msg' => $e->getMessage()]);
}
