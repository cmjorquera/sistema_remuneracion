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

    $pdo = calculoHoraPdo();
    $stmtFun = $pdo->prepare("SELECT id_funcionario FROM funcionario WHERE run = :run LIMIT 1");
    $stmtFun->execute(array('run' => $run));
    $fun = $stmtFun->fetch();
    if (!$fun) {
        calculoHoraJsonResponse(array('ok' => false, 'msg' => 'Funcionario no encontrado.'));
    }
    $idFuncionario = (int)$fun['id_funcionario'];

    if ($anoOrigen <= 0) {
        $stmtAno = $pdo->prepare("
            SELECT MAX(ano) AS ano_origen
            FROM funcionario_horario
            WHERE id_funcionario = :id_funcionario AND id_colegio = :id_colegio AND ano < :ano_destino
        ");
        $stmtAno->execute(array('id_funcionario' => $idFuncionario, 'id_colegio' => $idColegio, 'ano_destino' => $anoDestino));
        $rowAno = $stmtAno->fetch();
        $anoOrigen = isset($rowAno['ano_origen']) ? (int)$rowAno['ano_origen'] : 0;
    }

    if ($anoOrigen <= 0) {
        calculoHoraJsonResponse(array('ok' => false, 'msg' => 'No existe horario anterior para replicar.'));
    }

    $stmtSrc = $pdo->prepare("
        SELECT dia, m_inicio, m_fin, t_inicio, t_fin, observacion
        FROM funcionario_horario
        WHERE id_funcionario = :id_funcionario AND id_colegio = :id_colegio AND ano = :ano_origen AND dia BETWEEN 1 AND 5
        ORDER BY dia
    ");
    $stmtSrc->execute(array('id_funcionario' => $idFuncionario, 'id_colegio' => $idColegio, 'ano_origen' => $anoOrigen));
    $rows = $stmtSrc->fetchAll();
    if (empty($rows)) {
        calculoHoraJsonResponse(array('ok' => false, 'msg' => 'No hay horario anterior para replicar.'));
    }

    $pdo->beginTransaction();
    $stmtDel = $pdo->prepare("
        DELETE FROM funcionario_horario
        WHERE id_funcionario = :id_funcionario AND id_colegio = :id_colegio AND ano = :ano_destino AND dia BETWEEN 1 AND 5
    ");
    $stmtDel->execute(array('id_funcionario' => $idFuncionario, 'id_colegio' => $idColegio, 'ano_destino' => $anoDestino));

    $stmtIns = $pdo->prepare("
        INSERT INTO funcionario_horario (id_funcionario, dia, m_inicio, m_fin, t_inicio, t_fin, id_colegio, ano, observacion)
        VALUES (:id_funcionario, :dia, :m_inicio, :m_fin, :t_inicio, :t_fin, :id_colegio, :ano_destino, :observacion)
    ");
    foreach ($rows as $row) {
        $stmtIns->execute(array(
            'id_funcionario' => $idFuncionario,
            'dia' => (int)$row['dia'],
            'm_inicio' => $row['m_inicio'],
            'm_fin' => $row['m_fin'],
            't_inicio' => $row['t_inicio'],
            't_fin' => $row['t_fin'],
            'id_colegio' => $idColegio,
            'ano_destino' => $anoDestino,
            'observacion' => $row['observacion'],
        ));
    }

    $pdo->commit();
    calculoHoraJsonResponse(array('ok' => true, 'msg' => 'Horario replicado desde ' . $anoOrigen . '.'));
} catch (Exception $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    calculoHoraJsonResponse(array('ok' => false, 'msg' => $e->getMessage()));
}
