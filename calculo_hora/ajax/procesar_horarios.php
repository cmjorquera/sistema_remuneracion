<?php

require_once __DIR__ . '/../config.php';

try {
    $raw  = file_get_contents('php://input');
    $data = json_decode($raw ?: '', true);
    if (!is_array($data)) {
        calculoHoraJsonResponse(['ok' => false, 'msg' => 'Payload inválido.']);
    }

    $idColegio = isset($data['id_colegio']) ? (int)$data['id_colegio'] : 0;
    $ano       = isset($data['ano'])        ? (int)$data['ano']        : 0;
    $rows      = isset($data['rows']) && is_array($data['rows']) ? $data['rows'] : [];

    if ($idColegio <= 0 || $ano <= 0) {
        calculoHoraJsonResponse(['ok' => false, 'msg' => 'Colegio o año inválido.']);
    }
    if (empty($rows)) {
        calculoHoraJsonResponse(['ok' => false, 'msg' => 'No hay filas para procesar.']);
    }

    $pdo = calculoHoraPdo();

    $mapDias = ['lun' => 1, 'mar' => 2, 'mie' => 3, 'jue' => 4, 'vie' => 5];

    $stmtBuscarFun  = $pdo->prepare("SELECT id_funcionario FROM funcionario WHERE run = :run LIMIT 1");
    $stmtUpdateFun  = $pdo->prepare("
        UPDATE funcionario
        SET nombre = :nombre, ape_paterno = :ape_paterno, ape_materno = :ape_materno
        WHERE id_funcionario = :id_funcionario
    ");
    $stmtInsertFun  = $pdo->prepare("
        INSERT INTO funcionario (run, nombre, ape_paterno, ape_materno, id_nacionalidad, id_sexo)
        VALUES (:run, :nombre, :ape_paterno, :ape_materno, 0, 0)
    ");
    $stmtBuscarRel  = $pdo->prepare("
        SELECT id_funcionario_ccosto
        FROM funcionario_ccosto_
        WHERE id_funcionario = :id_funcionario
          AND id_colegio = :id_colegio
          AND id_ccosto = :id_ccosto
        ORDER BY id_funcionario_ccosto DESC
        LIMIT 1
    ");
    $stmtUpdateRel  = $pdo->prepare("
        UPDATE funcionario_ccosto_
        SET id_cargo = :id_cargo, estado_registro = 1, updated_at = NOW()
        WHERE id_funcionario_ccosto = :id_funcionario_ccosto
    ");
    $stmtInsertRel  = $pdo->prepare("
        INSERT INTO funcionario_ccosto_ (
            id_funcionario, id_colegio, id_ccosto, id_cargo,
            id_contrato_origen, id_usuario_creacion,
            fecha_creacion, hora_creacion, ip_creacion,
            estado_registro, created_at, updated_at
        ) VALUES (
            :id_funcionario, :id_colegio, :id_ccosto, :id_cargo,
            0, :id_usuario,
            CURDATE(), CURTIME(), :ip,
            1, NOW(), NOW()
        )
    ");
    $stmtDelHorario = $pdo->prepare("
        DELETE FROM funcionario_horario
        WHERE id_funcionario = :id_funcionario
          AND id_colegio = :id_colegio
          AND ano = :ano
          AND dia BETWEEN 1 AND 5
    ");
    $stmtInsHorario = $pdo->prepare("
        INSERT INTO funcionario_horario (
            id_funcionario, dia, m_inicio, m_fin, t_inicio, t_fin,
            id_colegio, ano, observacion
        ) VALUES (
            :id_funcionario, :dia, :m_inicio, :m_fin, :t_inicio, :t_fin,
            :id_colegio, :ano, :observacion
        )
    ");
    $stmtAnexoCheck = $pdo->prepare("
        SELECT id_funcionario FROM funcionario_anexo
        WHERE id_funcionario = :id_funcionario
          AND id_colegio = :id_colegio
          AND ano = :ano
        LIMIT 1
    ");
    $stmtAnexoUpd   = $pdo->prepare("
        UPDATE funcionario_anexo
        SET htotal = :htotal, hpl_num = 0, hpl_cro = '00:00:00',
            hpnl_num = 0, hpnl_cro = '00:00:00', colacion = :colacion
        WHERE id_funcionario = :id_funcionario
          AND id_colegio = :id_colegio
          AND ano = :ano
    ");
    $stmtAnexoIns   = $pdo->prepare("
        INSERT INTO funcionario_anexo (
            id_funcionario, id_colegio, ano,
            htotal, hpl_num, hpl_cro, hpnl_num, hpnl_cro, colacion
        ) VALUES (
            :id_funcionario, :id_colegio, :ano,
            :htotal, 0, '00:00:00', 0, '00:00:00', :colacion
        )
    ");

    $idUsuario = isset($_SESSION['id_usuario']) ? (int)$_SESSION['id_usuario'] : 0;
    $ip        = isset($_SERVER['REMOTE_ADDR']) ? (string)$_SERVER['REMOTE_ADDR'] : '';

    $procesadas   = 0;
    $encontrados  = 0;
    $creados      = 0;
    $insertados   = 0;
    $actualizados = 0;
    $errores      = [];

    foreach ($rows as $row) {
        $fila = isset($row['_fila']) ? (int)$row['_fila'] : 0;

        try {
            $run        = strtoupper(trim((string)(isset($row['run']) ? $row['run'] : '')));
            $nombre     = trim((string)(isset($row['nombre']) ? $row['nombre'] : ''));
            $apePaterno = trim((string)(isset($row['ape_paterno']) ? $row['ape_paterno'] : ''));
            $apeMaterno = trim((string)(isset($row['ape_materno']) ? $row['ape_materno'] : ''));
            $idCcosto   = isset($row['id_ccosto']) ? (int)$row['id_ccosto'] : 0;
            $idCargo    = isset($row['id_cargo'])  ? (int)$row['id_cargo']  : 0;
            $observacion = trim((string)(isset($row['observacion']) ? $row['observacion'] : ''));

            // Validate RUN (digits-digit or digits-K)
            if ($run === '' || !preg_match('/^\d{7,8}-[\dkK]$/', $run)) {
                throw new Exception("RUN inválido: \"$run\"");
            }
            if ($nombre === '' || $apePaterno === '') {
                throw new Exception('Nombre o apellido paterno vacío.');
            }

            $pdo->beginTransaction();

            // 1. Funcionario upsert
            $stmtBuscarFun->execute(['run' => $run]);
            $rowFun = $stmtBuscarFun->fetch();

            if ($rowFun) {
                $idFuncionario = (int)$rowFun['id_funcionario'];
                $stmtUpdateFun->execute([
                    'nombre'      => $nombre,
                    'ape_paterno' => $apePaterno,
                    'ape_materno' => $apeMaterno,
                    'id_funcionario' => $idFuncionario,
                ]);
                $encontrados++;
            } else {
                $stmtInsertFun->execute([
                    'run'         => $run,
                    'nombre'      => $nombre,
                    'ape_paterno' => $apePaterno,
                    'ape_materno' => $apeMaterno,
                ]);
                $idFuncionario = (int)$pdo->lastInsertId();
                $creados++;
            }

            // 2. funcionario_ccosto_ upsert
            if ($idCcosto > 0) {
                $stmtBuscarRel->execute([
                    'id_funcionario' => $idFuncionario,
                    'id_colegio'     => $idColegio,
                    'id_ccosto'      => $idCcosto,
                ]);
                $rowRel = $stmtBuscarRel->fetch();
                if ($rowRel) {
                    $stmtUpdateRel->execute([
                        'id_cargo'               => $idCargo,
                        'id_funcionario_ccosto'  => (int)$rowRel['id_funcionario_ccosto'],
                    ]);
                } else {
                    $stmtInsertRel->execute([
                        'id_funcionario' => $idFuncionario,
                        'id_colegio'     => $idColegio,
                        'id_ccosto'      => $idCcosto,
                        'id_cargo'       => $idCargo,
                        'id_usuario'     => $idUsuario,
                        'ip'             => $ip,
                    ]);
                }
            }

            // 3. Delete existing horario days 1-5 and re-insert
            $stmtDelHorario->execute([
                'id_funcionario' => $idFuncionario,
                'id_colegio'     => $idColegio,
                'ano'            => $ano,
            ]);

            $totalMinutos = 0;
            foreach ($mapDias as $prefix => $diaNum) {
                $mIni = normalizeTime(isset($row["{$prefix}_m_ini"]) ? $row["{$prefix}_m_ini"] : '');
                $mFin = normalizeTime(isset($row["{$prefix}_m_fin"]) ? $row["{$prefix}_m_fin"] : '');
                $tIni = normalizeTime(isset($row["{$prefix}_t_ini"]) ? $row["{$prefix}_t_ini"] : '');
                $tFin = normalizeTime(isset($row["{$prefix}_t_fin"]) ? $row["{$prefix}_t_fin"] : '');

                $stmtInsHorario->execute([
                    'id_funcionario' => $idFuncionario,
                    'dia'            => $diaNum,
                    'm_inicio'       => $mIni,
                    'm_fin'          => $mFin,
                    't_inicio'       => $tIni,
                    't_fin'          => $tFin,
                    'id_colegio'     => $idColegio,
                    'ano'            => $ano,
                    'observacion'    => $observacion,
                ]);

                $totalMinutos += blockMinutes($mIni, $mFin) + blockMinutes($tIni, $tFin);
            }

            // 4. funcionario_anexo upsert
            $htotal  = minutesToHHMMSS($totalMinutos);
            $colacion = 0; // template doesn't carry colacion; default to 0

            $stmtAnexoCheck->execute([
                'id_funcionario' => $idFuncionario,
                'id_colegio'     => $idColegio,
                'ano'            => $ano,
            ]);
            if ($stmtAnexoCheck->fetch()) {
                $stmtAnexoUpd->execute([
                    'htotal'         => $htotal,
                    'colacion'       => $colacion,
                    'id_funcionario' => $idFuncionario,
                    'id_colegio'     => $idColegio,
                    'ano'            => $ano,
                ]);
                $actualizados++;
            } else {
                $stmtAnexoIns->execute([
                    'id_funcionario' => $idFuncionario,
                    'id_colegio'     => $idColegio,
                    'ano'            => $ano,
                    'htotal'         => $htotal,
                    'colacion'       => $colacion,
                ]);
                $insertados++;
            }

            $pdo->commit();
            $procesadas++;

        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errores[] = [
                'fila' => $fila,
                'run'  => isset($run) ? $run : '',
                'msg'  => $e->getMessage(),
            ];
        }
    }

    calculoHoraJsonResponse([
        'ok'            => true,
        'procesadas'    => $procesadas,
        'encontrados'   => $encontrados,
        'creados'       => $creados,
        'insertados'    => $insertados,
        'actualizados'  => $actualizados,
        'errores_count' => count($errores),
        'errores'       => $errores,
    ]);

} catch (Exception $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    calculoHoraJsonResponse(['ok' => false, 'msg' => $e->getMessage()]);
}

// ---------------------------------------------------------------------------
// Helpers
// ---------------------------------------------------------------------------

function normalizeTime($val): ?string
{
    if ($val === null || $val === '' || $val === '00:00' || $val === '00:00:00') {
        return null;
    }
    $s = trim((string)$val);
    // Already HH:MM or HH:MM:SS
    if (preg_match('/^\d{1,2}:\d{2}(:\d{2})?$/', $s)) {
        [$h, $m] = explode(':', $s);
        return sprintf('%02d:%02d:00', (int)$h, (int)$m);
    }
    // Excel serial fraction (0 < n < 1)
    if (is_numeric($s)) {
        $frac = (float)$s;
        if ($frac > 0 && $frac < 1) {
            $totalSec = (int)round($frac * 86400);
            $h = (int)($totalSec / 3600);
            $m = (int)(($totalSec % 3600) / 60);
            return sprintf('%02d:%02d:00', $h, $m);
        }
    }
    return null;
}

function blockMinutes(?string $ini, ?string $fin): int
{
    if ($ini === null || $fin === null) {
        return 0;
    }
    $toMin = function (string $t): int {
        [$h, $m] = explode(':', $t);
        return (int)$h * 60 + (int)$m;
    };
    $diff = $toMin($fin) - $toMin($ini);
    return $diff > 0 ? $diff : 0;
}

function minutesToHHMMSS(int $totalMin): string
{
    $h = (int)($totalMin / 60);
    $m = $totalMin % 60;
    return sprintf('%02d:%02d:00', $h, $m);
}
