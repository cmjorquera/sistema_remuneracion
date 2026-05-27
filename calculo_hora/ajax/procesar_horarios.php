<?php

require_once __DIR__ . '/../config.php';

try {
    $raw  = file_get_contents('php://input');
    $data = json_decode($raw ?: '', true);
    if (!is_array($data)) {
        calculoHoraJsonResponse(['ok' => false, 'msg' => 'Payload inválido.']);
    }

    $idColegio = isset($data['id_colegio']) ? (int)$data['id_colegio'] : 0;
    $ano       = isset($data['ano']) ? (int)$data['ano'] : 0;
    $rows      = isset($data['rows']) && is_array($data['rows']) ? $data['rows'] : [];

    if ($idColegio <= 0 || $ano <= 0) {
        calculoHoraJsonResponse(['ok' => false, 'msg' => 'Colegio o año inválido.']);
    }
    if (empty($rows)) {
        calculoHoraJsonResponse(['ok' => false, 'msg' => 'No hay filas para procesar.']);
    }

    $db = calculoHoraDb();
    $mapDias = ['lun' => 1, 'mar' => 2, 'mie' => 3, 'jue' => 4, 'vie' => 5];
    $idUsuario = isset($_SESSION['id_usuario']) ? (int)$_SESSION['id_usuario'] : 0;
    $ip = $db->escape(isset($_SERVER['REMOTE_ADDR']) ? (string)$_SERVER['REMOTE_ADDR'] : '');

    $procesadas = 0;
    $encontrados = 0;
    $creados = 0;
    $insertados = 0;
    $actualizados = 0;
    $errores = [];

    foreach ($rows as $row) {
        $fila = isset($row['_fila']) ? (int)$row['_fila'] : 0;
        $run = '';

        try {
            $run = strtoupper(trim((string)(isset($row['run']) ? $row['run'] : '')));
            $nombre = trim((string)(isset($row['nombre']) ? $row['nombre'] : ''));
            $apePaterno = trim((string)(isset($row['ape_paterno']) ? $row['ape_paterno'] : ''));
            $apeMaterno = trim((string)(isset($row['ape_materno']) ? $row['ape_materno'] : ''));
            $idCcosto = isset($row['id_ccosto']) ? (int)$row['id_ccosto'] : 0;
            $idCargo = isset($row['id_cargo']) ? (int)$row['id_cargo'] : 0;
            $observacion = trim((string)(isset($row['observacion']) ? $row['observacion'] : ''));

            if ($run === '' || !preg_match('/^\d{7,8}-[\dkK]$/', $run)) {
                throw new Exception("RUN inválido: \"$run\"");
            }
            if ($nombre === '' || $apePaterno === '') {
                throw new Exception('Nombre o apellido paterno vacío.');
            }

            $runEsc = $db->escape($run);
            $nombreEsc = $db->escape($nombre);
            $apePaternoEsc = $db->escape($apePaterno);
            $apeMaternoEsc = $db->escape($apeMaterno);
            $observacionEsc = $db->escape($observacion);

            $db->consulta("START TRANSACTION");

            $rowFun = $db->fetch_array($db->consulta("SELECT id_funcionario FROM funcionario WHERE run = '$runEsc' LIMIT 1"));
            if ($rowFun) {
                $idFuncionario = (int)$rowFun['id_funcionario'];
                $db->consulta("
                    UPDATE funcionario
                    SET nombre = '$nombreEsc',
                        ape_paterno = '$apePaternoEsc',
                        ape_materno = '$apeMaternoEsc'
                    WHERE id_funcionario = $idFuncionario
                ");
                $encontrados++;
            } else {
                $db->consulta("
                    INSERT INTO funcionario (run, nombre, ape_paterno, ape_materno, id_nacionalidad, id_sexo)
                    VALUES ('$runEsc', '$nombreEsc', '$apePaternoEsc', '$apeMaternoEsc', 0, 0)
                ");
                $idFuncionario = (int)$db->getInsertId();
                $creados++;
            }

            if ($idCcosto > 0) {
                $rowRel = $db->fetch_array($db->consulta("
                    SELECT id_funcionario_ccosto
                    FROM funcionario_ccosto_
                    WHERE id_funcionario = $idFuncionario
                      AND id_colegio = $idColegio
                      AND id_ccosto = $idCcosto
                    ORDER BY id_funcionario_ccosto DESC
                    LIMIT 1
                "));
                if ($rowRel) {
                    $idRel = (int)$rowRel['id_funcionario_ccosto'];
                    $db->consulta("
                        UPDATE funcionario_ccosto_
                        SET id_cargo = $idCargo,
                            estado_registro = 'activo',
                            updated_at = NOW()
                        WHERE id_funcionario_ccosto = $idRel
                    ");
                } else {
                    $db->consulta("
                        INSERT INTO funcionario_ccosto_ (
                            id_funcionario, id_colegio, id_ccosto, id_cargo,
                            id_contrato_origen, id_usuario_creacion,
                            fecha_creacion, hora_creacion, ip_creacion,
                            estado_registro, created_at, updated_at
                        ) VALUES (
                            $idFuncionario, $idColegio, $idCcosto, $idCargo,
                            0, $idUsuario,
                            CURDATE(), CURTIME(), '$ip',
                            'activo', NOW(), NOW()
                        )
                    ");
                }
            }

            $db->consulta("
                DELETE FROM funcionario_horario
                WHERE id_funcionario = $idFuncionario
                  AND id_colegio = $idColegio
                  AND ano = $ano
                  AND dia BETWEEN 1 AND 5
            ");

            $totalMinutos = 0;
            foreach ($mapDias as $prefix => $diaNum) {
                $mIni = normalizeTime(isset($row["{$prefix}_m_ini"]) ? $row["{$prefix}_m_ini"] : '');
                $mFin = normalizeTime(isset($row["{$prefix}_m_fin"]) ? $row["{$prefix}_m_fin"] : '');
                $tIni = normalizeTime(isset($row["{$prefix}_t_ini"]) ? $row["{$prefix}_t_ini"] : '');
                $tFin = normalizeTime(isset($row["{$prefix}_t_fin"]) ? $row["{$prefix}_t_fin"] : '');

                $mIniSql = $mIni === null ? 'NULL' : "'" . $db->escape($mIni) . "'";
                $mFinSql = $mFin === null ? 'NULL' : "'" . $db->escape($mFin) . "'";
                $tIniSql = $tIni === null ? 'NULL' : "'" . $db->escape($tIni) . "'";
                $tFinSql = $tFin === null ? 'NULL' : "'" . $db->escape($tFin) . "'";

                $db->consulta("
                    INSERT INTO funcionario_horario (
                        id_funcionario, dia, m_inicio, m_fin, t_inicio, t_fin,
                        id_colegio, ano, observacion
                    ) VALUES (
                        $idFuncionario, $diaNum, $mIniSql, $mFinSql, $tIniSql, $tFinSql,
                        $idColegio, $ano, '$observacionEsc'
                    )
                ");

                $totalMinutos += blockMinutes($mIni, $mFin) + blockMinutes($tIni, $tFin);
            }

            $htotal = $db->escape(minutesToHHMMSS($totalMinutos));
            $colacion = 0;
            $anexo = $db->fetch_array($db->consulta("
                SELECT id_funcionario
                FROM funcionario_anexo
                WHERE id_funcionario = $idFuncionario
                  AND id_colegio = $idColegio
                  AND ano = $ano
                LIMIT 1
            "));

            if ($anexo) {
                $db->consulta("
                    UPDATE funcionario_anexo
                    SET htotal = '$htotal',
                        hpl_num = 0,
                        hpl_cro = '00:00:00',
                        hpnl_num = 0,
                        hpnl_cro = '00:00:00',
                        colacion = $colacion
                    WHERE id_funcionario = $idFuncionario
                      AND id_colegio = $idColegio
                      AND ano = $ano
                ");
                $actualizados++;
            } else {
                $db->consulta("
                    INSERT INTO funcionario_anexo (
                        id_funcionario, id_colegio, ano,
                        htotal, hpl_num, hpl_cro, hpnl_num, hpnl_cro, colacion
                    ) VALUES (
                        $idFuncionario, $idColegio, $ano,
                        '$htotal', 0, '00:00:00', 0, '00:00:00', $colacion
                    )
                ");
                $insertados++;
            }

            $db->consulta("COMMIT");
            $procesadas++;
        } catch (Exception $e) {
            $db->consulta("ROLLBACK");
            $errores[] = [
                'fila' => $fila,
                'run' => $run,
                'msg' => $e->getMessage(),
            ];
        }
    }

    calculoHoraJsonResponse([
        'ok' => true,
        'procesadas' => $procesadas,
        'encontrados' => $encontrados,
        'creados' => $creados,
        'insertados' => $insertados,
        'actualizados' => $actualizados,
        'errores_count' => count($errores),
        'errores' => $errores,
    ]);
} catch (Exception $e) {
    if (isset($db)) {
        $db->consulta("ROLLBACK");
    }
    calculoHoraJsonResponse(['ok' => false, 'msg' => $e->getMessage()]);
}

function normalizeTime($val): ?string
{
    if ($val === null || $val === '' || $val === '00:00' || $val === '00:00:00') {
        return null;
    }
    $s = trim((string)$val);
    if (preg_match('/^\d{1,2}:\d{2}(:\d{2})?$/', $s)) {
        [$h, $m] = explode(':', $s);
        return sprintf('%02d:%02d:00', (int)$h, (int)$m);
    }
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
