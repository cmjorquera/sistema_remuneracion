<?php
require_once __DIR__ . '/../config.php';

function chgmTime($value)
{
    $text = trim((string)$value);
    if ($text === '' || $text === '00:00' || $text === '00:00:00') {
        return null;
    }
    if (preg_match('/^(\d{1,2}):(\d{2})(:\d{2})?$/', $text, $m)) {
        return sprintf('%02d:%02d:00', (int)$m[1], (int)$m[2]);
    }
    return null;
}

function chgmBlockMinutes($ini, $fin)
{
    if ($ini === null || $fin === null) {
        return 0;
    }
    $a = explode(':', $ini);
    $b = explode(':', $fin);
    $diff = ((int)$b[0] * 60 + (int)$b[1]) - ((int)$a[0] * 60 + (int)$a[1]);
    return $diff > 0 ? $diff : 0;
}

function chgmMinutesToTime($minutes)
{
    return sprintf('%02d:%02d:00', floor($minutes / 60), $minutes % 60);
}

try {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw ? $raw : '', true);
    if (!is_array($data)) {
        calculoHoraJsonResponse(array('ok' => false, 'msg' => 'Payload inválido.'));
    }

    $row = isset($data['row']) && is_array($data['row']) ? $data['row'] : array();
    $idColegio = isset($_SESSION['id_colegio']) ? (int)$_SESSION['id_colegio'] : 0;
    $ano = (int)date('Y');
    $run = strtoupper(trim((string)(isset($row['run']) ? $row['run'] : '')));

    if ($idColegio <= 0 || $run === '') {
        calculoHoraJsonResponse(array('ok' => false, 'msg' => 'Datos inválidos.'));
    }

    $db = calculoHoraDb();
    $runEsc = $db->escape($run);
    $resFun = $db->consulta("SELECT id_funcionario FROM funcionario WHERE run = '$runEsc' LIMIT 1");
    $fun = $db->fetch_array($resFun);
    if (!$fun) {
        calculoHoraJsonResponse(array('ok' => false, 'msg' => 'Primero debes agregar el funcionario.'));
    }

    $idFuncionario = (int)$fun['id_funcionario'];
    $observacion = trim((string)(isset($row['observacion']) ? $row['observacion'] : ''));
    $observacionEsc = $db->escape($observacion);
    $map = array('lun' => 1, 'mar' => 2, 'mie' => 3, 'jue' => 4, 'vie' => 5);

    $db->consulta("START TRANSACTION");

    $db->consulta("
        INSERT INTO funcionario_colegio (id_funcionario, id_colegio, vigente)
        VALUES ($idFuncionario, $idColegio, 'si')
        ON DUPLICATE KEY UPDATE vigente = 'si'
    ");

    $db->consulta("
        DELETE FROM funcionario_horario
        WHERE id_funcionario = $idFuncionario AND id_colegio = $idColegio AND ano = $ano AND dia BETWEEN 1 AND 5
    ");

    $total = 0;
    foreach ($map as $prefix => $dia) {
        $mIni = chgmTime(isset($row[$prefix . '_m_ini']) ? $row[$prefix . '_m_ini'] : '');
        $mFin = chgmTime(isset($row[$prefix . '_m_fin']) ? $row[$prefix . '_m_fin'] : '');
        $tIni = chgmTime(isset($row[$prefix . '_t_ini']) ? $row[$prefix . '_t_ini'] : '');
        $tFin = chgmTime(isset($row[$prefix . '_t_fin']) ? $row[$prefix . '_t_fin'] : '');

        $mIniSql = ($mIni !== null) ? "'" . $db->escape($mIni) . "'" : 'NULL';
        $mFinSql = ($mFin !== null) ? "'" . $db->escape($mFin) . "'" : 'NULL';
        $tIniSql = ($tIni !== null) ? "'" . $db->escape($tIni) . "'" : 'NULL';
        $tFinSql = ($tFin !== null) ? "'" . $db->escape($tFin) . "'" : 'NULL';

        $db->consulta("
            INSERT INTO funcionario_horario (id_funcionario, dia, m_inicio, m_fin, t_inicio, t_fin, id_colegio, ano, observacion)
            VALUES ($idFuncionario, $dia, $mIniSql, $mFinSql, $tIniSql, $tFinSql, $idColegio, $ano, '$observacionEsc')
        ");
        $total += chgmBlockMinutes($mIni, $mFin) + chgmBlockMinutes($tIni, $tFin);
    }

    $resAnexoExists = $db->consulta("
        SELECT id_funcionario FROM funcionario_anexo
        WHERE id_funcionario = $idFuncionario AND id_colegio = $idColegio AND ano = $ano
        LIMIT 1
    ");
    $htotal = $db->escape(chgmMinutesToTime($total));
    if ($db->fetch_array($resAnexoExists)) {
        $db->consulta("
            UPDATE funcionario_anexo
            SET htotal = '$htotal'
            WHERE id_funcionario = $idFuncionario AND id_colegio = $idColegio AND ano = $ano
        ");
    } else {
        $db->consulta("
            INSERT INTO funcionario_anexo (id_funcionario, id_colegio, ano, htotal, hpl_num, hpl_cro, hpnl_num, hpnl_cro, colacion)
            VALUES ($idFuncionario, $idColegio, $ano, '$htotal', 0, '00:00:00', 0, '00:00:00', 0)
        ");
    }

    $db->consulta("COMMIT");
    calculoHoraJsonResponse(array('ok' => true, 'msg' => 'Horario guardado.'));
} catch (Exception $e) {
    $db->consulta("ROLLBACK");
    calculoHoraJsonResponse(array('ok' => false, 'msg' => $e->getMessage()));
}
