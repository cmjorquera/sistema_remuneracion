<?php
require_once __DIR__ . '/../config.php';

try {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw ? $raw : '', true);
    if (!is_array($data)) {
        calculoHoraJsonResponse(array('ok' => false, 'msg' => 'Payload inválido.'));
    }

    $idColegio = isset($_SESSION['id_colegio']) ? (int)$_SESSION['id_colegio'] : 0;
    $anoDestino = (int)date('Y');
    $run = strtoupper(trim((string)(isset($data['run']) ? $data['run'] : '')));
    $anoOrigen = isset($data['ano_origen']) ? (int)$data['ano_origen'] : 0;

    if ($idColegio <= 0 || $run === '') {
        calculoHoraJsonResponse(array('ok' => false, 'msg' => 'Datos inválidos.'));
    }

    $db = calculoHoraDb();
    $runEsc = $db->escape($run);
    $stmtFun = $db->consulta("SELECT id_funcionario FROM funcionario WHERE run = '$runEsc' LIMIT 1");
    $fun = $db->fetch_array($stmtFun);
    if (!$fun) {
        calculoHoraJsonResponse(array('ok' => false, 'msg' => 'Funcionario no encontrado.'));
    }
    $idFuncionario = (int)$fun['id_funcionario'];

    if ($anoOrigen <= 0) {
        $stmtAno = $db->consulta("
            SELECT MAX(ano) AS ano_origen
            FROM funcionario_horario
            WHERE id_funcionario = $idFuncionario AND id_colegio = $idColegio AND ano < $anoDestino
        ");
        $rowAno = $db->fetch_array($stmtAno);
        $anoOrigen = isset($rowAno['ano_origen']) ? (int)$rowAno['ano_origen'] : 0;
    }

    if ($anoOrigen <= 0) {
        calculoHoraJsonResponse(array('ok' => false, 'msg' => 'No existe horario anterior para replicar.'));
    }

    $stmtSrc = $db->consulta("
        SELECT dia, m_inicio, m_fin, t_inicio, t_fin, observacion
        FROM funcionario_horario
        WHERE id_funcionario = $idFuncionario AND id_colegio = $idColegio AND ano = $anoOrigen AND dia BETWEEN 1 AND 5
        ORDER BY dia
    ");
    $rows = calculoHoraFetchAll($stmtSrc);
    if (empty($rows)) {
        calculoHoraJsonResponse(array('ok' => false, 'msg' => 'No hay horario anterior para replicar.'));
    }

    $db->consulta("START TRANSACTION");
    $db->consulta("
        DELETE FROM funcionario_horario
        WHERE id_funcionario = $idFuncionario AND id_colegio = $idColegio AND ano = $anoDestino AND dia BETWEEN 1 AND 5
    ");
    foreach ($rows as $row) {
        $dia = (int)$row['dia'];
        $mInicio = $row['m_inicio'] !== null ? "'" . $db->escape($row['m_inicio']) . "'" : 'NULL';
        $mFin = $row['m_fin'] !== null ? "'" . $db->escape($row['m_fin']) . "'" : 'NULL';
        $tInicio = $row['t_inicio'] !== null ? "'" . $db->escape($row['t_inicio']) . "'" : 'NULL';
        $tFin = $row['t_fin'] !== null ? "'" . $db->escape($row['t_fin']) . "'" : 'NULL';
        $observacion = $db->escape($row['observacion']);
        $db->consulta("
            INSERT INTO funcionario_horario (id_funcionario, dia, m_inicio, m_fin, t_inicio, t_fin, id_colegio, ano, observacion)
            VALUES ($idFuncionario, $dia, $mInicio, $mFin, $tInicio, $tFin, $idColegio, $anoDestino, '$observacion')
        ");
    }

    $db->consulta("COMMIT");
    calculoHoraJsonResponse(array('ok' => true, 'msg' => 'Horario replicado desde ' . $anoOrigen . '.'));
} catch (Exception $e) {
    if (isset($db)) {
        $db->consulta("ROLLBACK");
    }
    calculoHoraJsonResponse(array('ok' => false, 'msg' => $e->getMessage()));
}
