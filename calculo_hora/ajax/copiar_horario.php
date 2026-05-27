<?php

require_once __DIR__ . '/../config.php';

try {
    $db = calculoHoraDb();
    $isSuperAdmin = calculoHoraIsSuperAdmin();

    $raw = file_get_contents('php://input');
    $data = json_decode($raw ?: '', true);
    if (!is_array($data)) {
        $data = $_POST;
    }

    $idFuncionario = isset($data['id_funcionario']) ? (int)$data['id_funcionario'] : 0;
    $idColegio = isset($data['id_colegio']) ? (int)$data['id_colegio'] : 0;
    $anoOrigen = isset($data['ano_origen']) ? (int)$data['ano_origen'] : 0;
    $anoDestino = isset($data['ano_destino']) ? (int)$data['ano_destino'] : (int)date('Y');

    if (!$isSuperAdmin) {
        $defaultColegioId = calculoHoraDefaultColegioId();
        $idColegio = $defaultColegioId !== null ? $defaultColegioId : $idColegio;
    }

    if ($idFuncionario <= 0 || $idColegio <= 0 || $anoOrigen <= 0 || $anoDestino <= 0) {
        calculoHoraJsonResponse(['ok' => false, 'msg' => 'Parámetros inválidos.']);
    }

    $resSource = $db->consulta("
        SELECT id_funcionario, dia, m_inicio, m_fin, t_inicio, t_fin, observacion
        FROM funcionario_horario
        WHERE id_funcionario = $idFuncionario
          AND id_colegio = $idColegio
          AND ano = $anoOrigen
          AND dia BETWEEN 1 AND 5
        ORDER BY dia
    ");
    $horarios = [];
    while ($row = $db->fetch_array($resSource)) {
        $horarios[] = $row;
    }

    if (empty($horarios)) {
        calculoHoraJsonResponse(['ok' => false, 'msg' => 'No existe horario histórico para copiar.']);
    }

    $resAnexoSource = $db->consulta("
        SELECT htotal, hpl_num, hpl_cro, hpnl_num, hpnl_cro, colacion
        FROM funcionario_anexo
        WHERE id_funcionario = $idFuncionario
          AND id_colegio = $idColegio
          AND ano = $anoOrigen
        LIMIT 1
    ");
    $anexoOrigen = $db->fetch_array($resAnexoSource);

    if (!$anexoOrigen) {
        $totalMinutos = 0;
        foreach ($horarios as $row) {
            foreach ([['m_inicio', 'm_fin'], ['t_inicio', 't_fin']] as $bloque) {
                $inicio = trim((string)$row[$bloque[0]]);
                $fin = trim((string)$row[$bloque[1]]);
                if ($inicio !== '' && $fin !== '' && $inicio !== '00:00:00' && $fin !== '00:00:00') {
                    $iniMin = ((int)substr($inicio, 0, 2) * 60) + (int)substr($inicio, 3, 2);
                    $finMin = ((int)substr($fin, 0, 2) * 60) + (int)substr($fin, 3, 2);
                    if ($finMin > $iniMin) {
                        $totalMinutos += ($finMin - $iniMin);
                    }
                }
            }
        }
        $anexoOrigen = [
            'htotal' => sprintf('%02d:%02d:00', floor($totalMinutos / 60), $totalMinutos % 60),
            'hpl_num' => 0,
            'hpl_cro' => '00:00:00',
            'hpnl_num' => 0,
            'hpnl_cro' => '00:00:00',
            'colacion' => 0,
        ];
    }

    $db->consulta("START TRANSACTION");

    $db->consulta("
        DELETE FROM funcionario_horario
        WHERE id_funcionario = $idFuncionario
          AND id_colegio = $idColegio
          AND ano = $anoDestino
          AND dia BETWEEN 1 AND 5
    ");

    foreach ($horarios as $row) {
        $dia = (int)$row['dia'];
        $mIni = ($row['m_inicio'] !== null && $row['m_inicio'] !== '' && $row['m_inicio'] !== '00:00:00')
            ? "'" . $db->escape($row['m_inicio']) . "'" : 'NULL';
        $mFin = ($row['m_fin'] !== null && $row['m_fin'] !== '' && $row['m_fin'] !== '00:00:00')
            ? "'" . $db->escape($row['m_fin']) . "'" : 'NULL';
        $tIni = ($row['t_inicio'] !== null && $row['t_inicio'] !== '' && $row['t_inicio'] !== '00:00:00')
            ? "'" . $db->escape($row['t_inicio']) . "'" : 'NULL';
        $tFin = ($row['t_fin'] !== null && $row['t_fin'] !== '' && $row['t_fin'] !== '00:00:00')
            ? "'" . $db->escape($row['t_fin']) . "'" : 'NULL';
        $obsEsc = $db->escape((string)$row['observacion']);

        $db->consulta("
            INSERT INTO funcionario_horario (
                id_funcionario, dia, m_inicio, m_fin, t_inicio, t_fin, id_colegio, ano, observacion
            ) VALUES (
                $idFuncionario, $dia, $mIni, $mFin, $tIni, $tFin, $idColegio, $anoDestino, '$obsEsc'
            )
        ");
    }

    $resAnexoExists = $db->consulta("
        SELECT id_funcionario
        FROM funcionario_anexo
        WHERE id_funcionario = $idFuncionario
          AND id_colegio = $idColegio
          AND ano = $anoDestino
        LIMIT 1
    ");

    $htotalEsc = $db->escape($anexoOrigen['htotal']);
    $hplNum = (float)$anexoOrigen['hpl_num'];
    $hplCroEsc = $db->escape($anexoOrigen['hpl_cro']);
    $hpnlNum = (float)$anexoOrigen['hpnl_num'];
    $hpnlCroEsc = $db->escape($anexoOrigen['hpnl_cro']);
    $colacion = (int)$anexoOrigen['colacion'];

    if ($db->fetch_array($resAnexoExists)) {
        $db->consulta("
            UPDATE funcionario_anexo
            SET htotal = '$htotalEsc',
                hpl_num = $hplNum,
                hpl_cro = '$hplCroEsc',
                hpnl_num = $hpnlNum,
                hpnl_cro = '$hpnlCroEsc',
                colacion = $colacion
            WHERE id_funcionario = $idFuncionario
              AND id_colegio = $idColegio
              AND ano = $anoDestino
        ");
    } else {
        $db->consulta("
            INSERT INTO funcionario_anexo (
                id_funcionario, htotal, hpl_num, hpl_cro, hpnl_num, hpnl_cro, id_colegio, colacion, ano
            ) VALUES (
                $idFuncionario, '$htotalEsc', $hplNum, '$hplCroEsc', $hpnlNum, '$hpnlCroEsc', $idColegio, $colacion, $anoDestino
            )
        ");
    }

    $db->consulta("COMMIT");

    calculoHoraJsonResponse([
        'ok' => true,
        'msg' => 'Horario histórico copiado al año actual correctamente.',
        'ano_origen' => $anoOrigen,
        'ano_destino' => $anoDestino,
    ]);
} catch (Exception $e) {
    $db->consulta("ROLLBACK");
    calculoHoraJsonResponse(['ok' => false, 'msg' => $e->getMessage()]);
}
