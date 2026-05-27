<?php
require_once __DIR__ . '/../config.php';

try {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw ? $raw : '', true);
    if (!is_array($data)) {
        $data = $_POST;
    }

    $idColegio = isset($_SESSION['id_colegio']) ? (int)$_SESSION['id_colegio'] : 0;
    $run = strtoupper(trim((string)(isset($data['run']) ? $data['run'] : '')));
    $nombre = trim((string)(isset($data['nombre']) ? $data['nombre'] : ''));
    $apePaterno = trim((string)(isset($data['ape_paterno']) ? $data['ape_paterno'] : ''));
    $apeMaterno = trim((string)(isset($data['ape_materno']) ? $data['ape_materno'] : ''));

    if ($idColegio <= 0) {
        calculoHoraJsonResponse(array('ok' => false, 'msg' => 'No existe colegio en sesión.'));
    }
    if ($run === '' || $nombre === '' || $apePaterno === '') {
        calculoHoraJsonResponse(array('ok' => false, 'msg' => 'RUN, nombres y apellido paterno son obligatorios.'));
    }

    $db = calculoHoraDb();
    $runEsc = $db->escape($run);
    $resCheck = $db->consulta("SELECT id_funcionario FROM funcionario WHERE run = '$runEsc' LIMIT 1");
    $exists = $db->fetch_array($resCheck);
    if ($exists) {
        calculoHoraJsonResponse(array('ok' => true, 'msg' => 'El funcionario ya existía.', 'id_funcionario' => (int)$exists['id_funcionario']));
    }

    $db->consulta("START TRANSACTION");

    $nombreEsc = $db->escape($nombre);
    $apePaternoEsc = $db->escape($apePaterno);
    $apeMaternoEsc = $db->escape($apeMaterno);

    $db->consulta("
        INSERT INTO funcionario (run, nombre, ape_paterno, ape_materno, id_nacionalidad, id_sexo)
        VALUES ('$runEsc', '$nombreEsc', '$apePaternoEsc', '$apeMaternoEsc', 0, 0)
    ");
    $idFuncionario = (int)$db->getInsertId();

    $db->consulta("
        INSERT INTO funcionario_colegio (id_funcionario, id_colegio, vigente)
        VALUES ($idFuncionario, $idColegio, 'si')
        ON DUPLICATE KEY UPDATE vigente = 'si'
    ");

    $db->consulta("COMMIT");

    calculoHoraJsonResponse(array('ok' => true, 'msg' => 'Funcionario agregado.', 'id_funcionario' => $idFuncionario));
} catch (Exception $e) {
    $db->consulta("ROLLBACK");
    calculoHoraJsonResponse(array('ok' => false, 'msg' => $e->getMessage()));
}
