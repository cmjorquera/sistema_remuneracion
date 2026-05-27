<?php

require_once __DIR__ . '/../config.php';

try {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw ?: '', true);
    if (!is_array($data)) {
        $data = $_POST;
    }

    $db = calculoHoraDb();

    $idFuncionario = isset($data['id_funcionario']) ? (int)$data['id_funcionario'] : 0;
    $idColegio = isset($data['id_colegio']) && $data['id_colegio'] !== null
        ? (int)$data['id_colegio']
        : (calculoHoraDefaultColegioId() !== null ? calculoHoraDefaultColegioId() : 0);
    $ano = isset($data['ano']) ? (int)$data['ano'] : (int)date('Y');

    $colacion = isset($data['id_colacion_sel']) && $data['id_colacion_sel'] !== ''
        ? (int)$data['id_colacion_sel']
        : (isset($data['min_colacion_diaria']) ? (int)$data['min_colacion_diaria'] : 0);
    $idContratoRel = isset($data['id_contrato_rel']) ? (int)$data['id_contrato_rel'] : 0;
    $lectivasCro = trim((string)(isset($data['lectivas_cro']) ? $data['lectivas_cro'] : '00:00'));
    $noLectivasCro = trim((string)(isset($data['no_lectivas_cro']) ? $data['no_lectivas_cro'] : '00:00'));
    $jornadaCro = trim((string)(isset($data['jornada_cro']) ? $data['jornada_cro'] : '00:00'));
    $horario = isset($data['horario']) ? $data['horario'] : [];
    $funcionarioData = isset($data['funcionario']) && is_array($data['funcionario']) ? $data['funcionario'] : [];
    $observacion = trim((string)(isset($data['observacion']) ? $data['observacion'] : ''));

    if ($idColegio <= 0 || $ano <= 0) {
        calculoHoraJsonResponse(['ok' => false, 'msg' => 'Debes indicar un colegio válido.']);
    }
    if (!calculoHoraIsSuperAdmin()) {
        $defaultColegioId = calculoHoraDefaultColegioId();
        $idColegio = $defaultColegioId !== null ? $defaultColegioId : $idColegio;
    }

    if (!is_array($horario)) {
        $horario = [];
    }

    $db->consulta("START TRANSACTION");

    if ($idFuncionario <= 0) {
        $run = strtoupper(trim((string)(isset($funcionarioData['run']) ? $funcionarioData['run'] : '')));
        $nombre = trim((string)(isset($funcionarioData['nombre']) ? $funcionarioData['nombre'] : ''));
        $apePaterno = trim((string)(isset($funcionarioData['ape_paterno']) ? $funcionarioData['ape_paterno'] : ''));
        $apeMaterno = trim((string)(isset($funcionarioData['ape_materno']) ? $funcionarioData['ape_materno'] : ''));
        $idCargo = isset($funcionarioData['id_cargo']) ? (int)$funcionarioData['id_cargo'] : 0;
        $idCcosto = isset($funcionarioData['id_ccosto']) ? (int)$funcionarioData['id_ccosto'] : 0;
        $idNacionalidad = isset($funcionarioData['id_nacionalidad']) ? (int)$funcionarioData['id_nacionalidad'] : 0;
        $idSexo = isset($funcionarioData['id_sexo']) ? (int)$funcionarioData['id_sexo'] : 0;

        if ($run === '' || $nombre === '' || $apePaterno === '' || $apeMaterno === '' || $idCcosto <= 0) {
            throw new Exception('Faltan datos del funcionario para crear el horario.');
        }

        $runEsc = $db->escape($run);
        $resExistente = $db->consulta("SELECT id_funcionario FROM funcionario WHERE run = '$runEsc' LIMIT 1");
        $rowExistente = $db->fetch_array($resExistente);

        if ($rowExistente) {
            $idFuncionario = (int)$rowExistente['id_funcionario'];
            $nombreEsc = $db->escape($nombre);
            $apePaternoEsc = $db->escape($apePaterno);
            $apeMaternoEsc = $db->escape($apeMaterno);
            $db->consulta("
                UPDATE funcionario
                SET nombre = '$nombreEsc',
                    ape_paterno = '$apePaternoEsc',
                    ape_materno = '$apeMaternoEsc',
                    id_nacionalidad = $idNacionalidad,
                    id_sexo = $idSexo
                WHERE id_funcionario = $idFuncionario
            ");
        } else {
            $nombreEsc = $db->escape($nombre);
            $apePaternoEsc = $db->escape($apePaterno);
            $apeMaternoEsc = $db->escape($apeMaterno);
            $db->consulta("
                INSERT INTO funcionario (run, nombre, ape_paterno, ape_materno, id_nacionalidad, id_sexo)
                VALUES ('$runEsc', '$nombreEsc', '$apePaternoEsc', '$apeMaternoEsc', $idNacionalidad, $idSexo)
            ");
            $idFuncionario = (int)$db->getInsertId();
        }

        $db->consulta("
            INSERT INTO funcionario_colegio (id_funcionario, id_colegio, vigente)
            VALUES ($idFuncionario, $idColegio, 'si')
            ON DUPLICATE KEY UPDATE vigente = 'si'
        ");

        $resContrato = $db->consulta("
            SELECT id_funcionario_ccosto
            FROM funcionario_ccosto_
            WHERE id_funcionario = $idFuncionario
              AND id_colegio = $idColegio
              AND id_ccosto = $idCcosto
            ORDER BY id_funcionario_ccosto DESC
            LIMIT 1
        ");
        $contratoExistente = $db->fetch_array($resContrato);

        if ($contratoExistente) {
            $contratoId = (int)$contratoExistente['id_funcionario_ccosto'];
            $db->consulta("
                UPDATE funcionario_ccosto_
                SET id_cargo = $idCargo,
                    estado_registro = 'activo',
                    updated_at = NOW()
                WHERE id_funcionario_ccosto = $contratoId
            ");
        } else {
            $idUsuarioCreacion = isset($_SESSION['id_usuario']) ? (int)$_SESSION['id_usuario'] : 0;
            $ipCreacion = $db->escape(isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '');
            $db->consulta("
                INSERT INTO funcionario_ccosto_ (
                    id_funcionario,
                    id_colegio,
                    id_ccosto,
                    id_cargo,
                    id_contrato_origen,
                    id_usuario_creacion,
                    fecha_creacion,
                    hora_creacion,
                    ip_creacion,
                    estado_registro
                ) VALUES (
                    $idFuncionario,
                    $idColegio,
                    $idCcosto,
                    $idCargo,
                    0,
                    $idUsuarioCreacion,
                    CURDATE(),
                    CURTIME(),
                    '$ipCreacion',
                    'activo'
                )
            ");
            $idContratoRel = (int)$db->getInsertId();
        }
    } else {
        $resFuncionario = $db->consulta("SELECT id_funcionario FROM funcionario WHERE id_funcionario = $idFuncionario LIMIT 1");
        if (!$db->fetch_array($resFuncionario)) {
            throw new Exception('El funcionario seleccionado no existe.');
        }

        $idCcosto = isset($funcionarioData['id_ccosto']) ? (int)$funcionarioData['id_ccosto'] : (isset($data['id_ccosto']) ? (int)$data['id_ccosto'] : 0);
        $idCargo = isset($funcionarioData['id_cargo']) ? (int)$funcionarioData['id_cargo'] : (isset($data['id_cargo']) ? (int)$data['id_cargo'] : 0);

        $db->consulta("
            INSERT INTO funcionario_colegio (id_funcionario, id_colegio, vigente)
            VALUES ($idFuncionario, $idColegio, 'si')
            ON DUPLICATE KEY UPDATE vigente = 'si'
        ");

        if ($idCcosto > 0) {
            if ($idContratoRel > 0) {
                $resContrato = $db->consulta("
                    SELECT id_funcionario_ccosto
                    FROM funcionario_ccosto_
                    WHERE id_funcionario_ccosto = $idContratoRel
                      AND id_funcionario = $idFuncionario
                      AND id_colegio = $idColegio
                    LIMIT 1
                ");
                $contratoExistente = $db->fetch_array($resContrato);
            } else {
                $resContrato = $db->consulta("
                    SELECT id_funcionario_ccosto
                    FROM funcionario_ccosto_
                    WHERE id_funcionario = $idFuncionario
                      AND id_colegio = $idColegio
                      AND id_ccosto = $idCcosto
                    ORDER BY id_funcionario_ccosto DESC
                    LIMIT 1
                ");
                $contratoExistente = $db->fetch_array($resContrato);
            }

            if ($contratoExistente) {
                $contratoId = (int)$contratoExistente['id_funcionario_ccosto'];
                $db->consulta("
                    UPDATE funcionario_ccosto_
                    SET id_ccosto = $idCcosto,
                        id_cargo = $idCargo,
                        estado_registro = 'activo',
                        updated_at = NOW()
                    WHERE id_funcionario_ccosto = $contratoId
                ");
            } else {
                $idUsuarioCreacion = isset($_SESSION['id_usuario']) ? (int)$_SESSION['id_usuario'] : 0;
                $ipCreacion = $db->escape(isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '');
                $db->consulta("
                    INSERT INTO funcionario_ccosto_ (
                        id_funcionario,
                        id_colegio,
                        id_ccosto,
                        id_cargo,
                        id_contrato_origen,
                        id_usuario_creacion,
                        fecha_creacion,
                        hora_creacion,
                        ip_creacion,
                        estado_registro
                    ) VALUES (
                        $idFuncionario,
                        $idColegio,
                        $idCcosto,
                        $idCargo,
                        0,
                        $idUsuarioCreacion,
                        CURDATE(),
                        CURTIME(),
                        '$ipCreacion',
                        'activo'
                    )
                ");
                $idContratoRel = (int)$db->getInsertId();
            }
        }
    }

    $db->consulta("
        DELETE FROM funcionario_horario
        WHERE id_funcionario = $idFuncionario
          AND id_colegio = $idColegio
          AND ano = $ano
          AND dia BETWEEN 1 AND 5
    ");

    $resAnexoExists = $db->consulta("
        SELECT id_funcionario
        FROM funcionario_anexo
        WHERE id_funcionario = $idFuncionario
          AND id_colegio = $idColegio
          AND ano = $ano
        LIMIT 1
    ");
    $anexoExists = (bool)$db->fetch_array($resAnexoExists);

    $lectivasPed = round(calculoHoraMinutesFromHHMM($lectivasCro) / 40, 2);
    $noLectivasPed = round(calculoHoraMinutesFromHHMM($noLectivasCro) / 40, 2);
    $htotalEsc = $db->escape($jornadaCro . ':00');
    $hplCroEsc = $db->escape($lectivasCro . ':00');
    $hpnlCroEsc = $db->escape($noLectivasCro . ':00');

    if ($anexoExists) {
        $db->consulta("
            UPDATE funcionario_anexo
            SET htotal = '$htotalEsc',
                hpl_num = $lectivasPed,
                hpl_cro = '$hplCroEsc',
                hpnl_num = $noLectivasPed,
                hpnl_cro = '$hpnlCroEsc',
                colacion = $colacion
            WHERE id_funcionario = $idFuncionario
              AND id_colegio = $idColegio
              AND ano = $ano
        ");
    } else {
        $db->consulta("
            INSERT INTO funcionario_anexo (
                id_funcionario, htotal, hpl_num, hpl_cro, hpnl_num, hpnl_cro, id_colegio, colacion, ano
            ) VALUES (
                $idFuncionario, '$htotalEsc', $lectivasPed, '$hplCroEsc', $noLectivasPed, '$hpnlCroEsc', $idColegio, $colacion, $ano
            )
        ");
    }

    $mapDias = [
        'lun' => 1,
        'mar' => 2,
        'mie' => 3,
        'jue' => 4,
        'vie' => 5,
    ];

    $observacionEsc = $db->escape($observacion);

    foreach ($mapDias as $dayKey => $dayDb) {
        $detalle = isset($horario[$dayKey]) && is_array($horario[$dayKey]) ? $horario[$dayKey] : [];
        $locked = !empty($detalle['locked']);
        if ($locked) {
            $detalle = [];
        }

        $manIni = trim((string)(isset($detalle['man_ini']) ? $detalle['man_ini'] : '00:00'));
        $manFin = trim((string)(isset($detalle['man_fin']) ? $detalle['man_fin'] : '00:00'));
        $tarIni = trim((string)(isset($detalle['tar_ini']) ? $detalle['tar_ini'] : '00:00'));
        $tarFin = trim((string)(isset($detalle['tar_fin']) ? $detalle['tar_fin'] : '00:00'));

        $mIni = ($manIni !== '00:00') ? "'" . $db->escape($manIni . ':00') . "'" : 'NULL';
        $mFin = ($manFin !== '00:00') ? "'" . $db->escape($manFin . ':00') . "'" : 'NULL';
        $tIni = ($tarIni !== '00:00') ? "'" . $db->escape($tarIni . ':00') . "'" : 'NULL';
        $tFin = ($tarFin !== '00:00') ? "'" . $db->escape($tarFin . ':00') . "'" : 'NULL';

        $db->consulta("
            INSERT INTO funcionario_horario (
                id_funcionario, dia, m_inicio, m_fin, t_inicio, t_fin, id_colegio, ano, observacion
            ) VALUES (
                $idFuncionario, $dayDb, $mIni, $mFin, $tIni, $tFin, $idColegio, $ano, '$observacionEsc'
            )
        ");
    }

    $db->consulta("COMMIT");

    calculoHoraJsonResponse([
        'ok' => true,
        'msg' => 'Horario guardado correctamente.',
        'id_funcionario' => $idFuncionario,
        'id_colegio' => $idColegio,
        'id_contrato_rel' => $idContratoRel,
        'ano' => $ano,
    ]);
} catch (Exception $e) {
    $db->consulta("ROLLBACK");
    calculoHoraJsonResponse(['ok' => false, 'msg' => $e->getMessage()]);
}
