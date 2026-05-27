<?php

require_once __DIR__ . '/../config.php';

function chHorarioValor($value)
{
    if ($value === null) {
        return '—';
    }

    $text = trim((string)$value);
    if ($text === '' || $text === '00:00:00' || $text === '00:00') {
        return '—';
    }

    return substr($text, 0, 5);
}

try {
    $db = calculoHoraDb();
    $isSuperAdmin = calculoHoraIsSuperAdmin();

    $idFuncionario = isset($_REQUEST['id_funcionario']) ? (int)$_REQUEST['id_funcionario'] : 0;
    $idColegio = isset($_REQUEST['id_colegio']) ? (int)$_REQUEST['id_colegio'] : 0;
    $anoActual = isset($_REQUEST['ano']) ? (int)$_REQUEST['ano'] : (int)date('Y');

    if (!$isSuperAdmin) {
        $defaultColegioId = calculoHoraDefaultColegioId();
        $idColegio = $defaultColegioId !== null ? $defaultColegioId : $idColegio;
    }

    if ($idFuncionario <= 0 || $idColegio <= 0 || $anoActual <= 0) {
        calculoHoraJsonResponse(['ok' => false, 'msg' => 'Parámetros inválidos.']);
    }

    $stmtEstado = $db->consulta("
        SELECT
            SUM(CASE WHEN ano = $anoActual THEN 1 ELSE 0 END) AS total_actual,
            MAX(CASE WHEN ano < $anoActual THEN ano ELSE 0 END) AS ultimo_ano_historico
        FROM funcionario_horario
        WHERE id_funcionario = $idFuncionario
          AND id_colegio = $idColegio
    ");
    $estadoRow = $db->fetch_array($stmtEstado);

    $estado = 'sin_horario';
    $anoCargado = $anoActual;
    if (!empty($estadoRow['total_actual'])) {
        $estado = 'actual';
        $anoCargado = $anoActual;
    } elseif (!empty($estadoRow['ultimo_ano_historico'])) {
        $estado = 'historico';
        $anoCargado = (int)$estadoRow['ultimo_ano_historico'];
    }

    if ($estado === 'sin_horario') {
        calculoHoraJsonResponse([
            'ok' => true,
            'estado' => 'sin_horario',
            'ano_actual' => $anoActual,
            'ano_cargado' => 0,
            'funcionario' => null,
            'resumen' => null,
            'dias' => [],
        ]);
    }

    $stmtFuncionario = $db->consulta("
        SELECT
            f.id_funcionario,
            f.run,
            CONCAT_WS(' ', f.nombre, f.ape_paterno, f.ape_materno) AS nombre_completo,
            COALESCE(co.nom_colegio, '') AS colegio,
            COALESCE(car.nom_cargo, '') AS cargo,
            COALESCE(ctr.id_funcionario_ccosto, 0) AS id_contrato_rel,
            COALESCE(ctr.id_ccosto, 0) AS id_ccosto,
            COALESCE(ctr.id_cargo, 0) AS id_cargo,
            COALESCE(f.id_nacionalidad, 0) AS id_nacionalidad,
            COALESCE(f.id_sexo, 0) AS id_sexo,
            COALESCE((
                SELECT fh.observacion
                FROM funcionario_horario fh
                WHERE fh.id_funcionario = f.id_funcionario
                  AND fh.id_colegio = fco.id_colegio
                  AND fh.ano = $anoCargado
                  AND fh.observacion IS NOT NULL
                  AND fh.observacion <> ''
                ORDER BY fh.dia
                LIMIT 1
            ), '') AS observacion
        FROM funcionario f
        INNER JOIN funcionario_colegio fco
            ON fco.id_funcionario = f.id_funcionario
        LEFT JOIN (
            SELECT
                ctr_sub.id_funcionario_ccosto,
                ctr_sub.id_funcionario,
                ctr_sub.id_colegio,
                ctr_sub.id_ccosto,
                ctr_sub.id_cargo
            FROM (
                SELECT
                    fcc.*,
                    ROW_NUMBER() OVER (
                        PARTITION BY fcc.id_funcionario, fcc.id_colegio
                        ORDER BY
                            CASE WHEN fcc.estado_registro = 'activo' THEN 0 ELSE 1 END,
                            fcc.updated_at DESC,
                            fcc.id_funcionario_ccosto DESC
                    ) AS rn
                FROM funcionario_ccosto_ fcc
            ) ctr_sub
            WHERE ctr_sub.rn = 1
        ) ctr
            ON ctr.id_funcionario = f.id_funcionario
           AND ctr.id_colegio = fco.id_colegio
        LEFT JOIN colegio co
            ON co.id_colegio = fco.id_colegio
        LEFT JOIN cargo car
            ON car.id_cargo = ctr.id_cargo
        WHERE f.id_funcionario = $idFuncionario
          AND fco.id_colegio = $idColegio
        LIMIT 1
    ");
    $funcionario = $db->fetch_array($stmtFuncionario);

    if (!$funcionario) {
        calculoHoraJsonResponse(['ok' => false, 'msg' => 'No se encontró el funcionario solicitado.']);
    }

    $stmtResumen = $db->consulta("
        SELECT
            COALESCE(htotal, '00:00:00') AS htotal,
            COALESCE(hpl_num, 0) AS hpl_num,
            COALESCE(hpl_cro, '00:00:00') AS hpl_cro,
            COALESCE(hpnl_num, 0) AS hpnl_num,
            COALESCE(hpnl_cro, '00:00:00') AS hpnl_cro,
            COALESCE(colacion, 0) AS colacion
        FROM funcionario_anexo
        WHERE id_funcionario = $idFuncionario
          AND id_colegio = $idColegio
          AND ano = $anoCargado
        LIMIT 1
    ");
    $resumen = $db->fetch_array($stmtResumen);
    if (!$resumen) {
        $resumen = [
            'htotal' => '00:00:00',
            'hpl_num' => 0,
            'hpl_cro' => '00:00:00',
            'hpnl_num' => 0,
            'hpnl_cro' => '00:00:00',
            'colacion' => 0,
        ];
    }

    $stmtDias = $db->consulta("
        SELECT
            dia,
            CASE dia
                WHEN 1 THEN 'Lunes'
                WHEN 2 THEN 'Martes'
                WHEN 3 THEN 'Miércoles'
                WHEN 4 THEN 'Jueves'
                WHEN 5 THEN 'Viernes'
                ELSE ''
            END AS nombre,
            m_inicio,
            m_fin,
            t_inicio,
            t_fin
        FROM funcionario_horario
        WHERE id_funcionario = $idFuncionario
          AND id_colegio = $idColegio
          AND ano = $anoCargado
          AND dia BETWEEN 1 AND 5
        ORDER BY dia
    ");

    $diasMap = [];
    while ($row = $db->fetch_array($stmtDias)) {
        $diasMap[(int)$row['dia']] = [
            'dia' => (int)$row['dia'],
            'nombre' => $row['nombre'],
            'm_inicio' => chHorarioValor($row['m_inicio']),
            'm_fin' => chHorarioValor($row['m_fin']),
            't_inicio' => chHorarioValor($row['t_inicio']),
            't_fin' => chHorarioValor($row['t_fin']),
        ];
    }

    $dias = [];
    $nombresDias = [
        1 => 'Lunes',
        2 => 'Martes',
        3 => 'Miércoles',
        4 => 'Jueves',
        5 => 'Viernes',
    ];
    foreach ($nombresDias as $diaNum => $nombreDia) {
        $dias[] = isset($diasMap[$diaNum]) ? $diasMap[$diaNum] : [
            'dia' => $diaNum,
            'nombre' => $nombreDia,
            'm_inicio' => '—',
            'm_fin' => '—',
            't_inicio' => '—',
            't_fin' => '—',
        ];
    }

    calculoHoraJsonResponse([
        'ok' => true,
        'estado' => $estado,
        'ano_actual' => $anoActual,
        'ano_cargado' => $anoCargado,
        'funcionario' => [
            'id_funcionario' => (int)$funcionario['id_funcionario'],
            'run' => $funcionario['run'],
            'nombre_completo' => $funcionario['nombre_completo'],
            'colegio' => $funcionario['colegio'],
            'cargo' => $funcionario['cargo'],
            'id_contrato_rel' => (int)$funcionario['id_contrato_rel'],
            'id_ccosto' => (int)$funcionario['id_ccosto'],
            'id_cargo' => (int)$funcionario['id_cargo'],
            'id_nacionalidad' => (int)$funcionario['id_nacionalidad'],
            'id_sexo' => (int)$funcionario['id_sexo'],
            'observacion' => $funcionario['observacion'],
        ],
        'resumen' => [
            'htotal' => chHorarioValor($resumen['htotal']),
            'hpl_num' => (string)$resumen['hpl_num'],
            'hpl_cro' => chHorarioValor($resumen['hpl_cro']),
            'hpnl_num' => (string)$resumen['hpnl_num'],
            'hpnl_cro' => chHorarioValor($resumen['hpnl_cro']),
            'colacion' => (string)$resumen['colacion'],
        ],
        'dias' => $dias,
    ]);
} catch (Exception $e) {
    calculoHoraJsonResponse(['ok' => false, 'msg' => $e->getMessage()]);
}
