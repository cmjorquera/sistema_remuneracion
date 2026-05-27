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
    $pdo = calculoHoraPdo();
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

    $stmtEstado = $pdo->prepare("
        SELECT
            SUM(CASE WHEN ano = :ano_actual THEN 1 ELSE 0 END) AS total_actual,
            MAX(CASE WHEN ano < :ano_actual THEN ano ELSE 0 END) AS ultimo_ano_historico
        FROM funcionario_horario
        WHERE id_funcionario = :id_funcionario
          AND id_colegio = :id_colegio
    ");
    $stmtEstado->execute([
        'id_funcionario' => $idFuncionario,
        'id_colegio' => $idColegio,
        'ano_actual' => $anoActual,
    ]);
    $estadoRow = $stmtEstado->fetch();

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

    $stmtFuncionario = $pdo->prepare("
        SELECT
            f.id_funcionario,
            f.run,
            CONCAT_WS(' ', f.nombre, f.ape_paterno, f.ape_materno) AS nombre_completo,
            COALESCE(co.nom_colegio, '') AS colegio,
            COALESCE(car.nom_cargo, '') AS cargo,
            COALESCE(ctr.id, 0) AS id_contrato_rel,
            COALESCE(ctr.id_ccosto, 0) AS id_ccosto,
            COALESCE(ctr.id_cargo, 0) AS id_cargo,
            COALESCE(f.id_nacionalidad, 0) AS id_nacionalidad,
            COALESCE(f.id_sexo, 0) AS id_sexo,
            COALESCE((
                SELECT fh.observacion
                FROM funcionario_horario fh
                WHERE fh.id_funcionario = f.id_funcionario
                  AND fh.id_colegio = fco.id_colegio
                  AND fh.ano = :ano_cargado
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
                ctr_sub.id,
                ctr_sub.id_funcionario,
                ctr_sub.id_colegio,
                ctr_sub.id_ccosto,
                ctr_sub.id_cargo
            FROM (
                SELECT
                    fc.*,
                    ROW_NUMBER() OVER (
                        PARTITION BY fc.id_funcionario, fc.id_colegio
                        ORDER BY
                            CASE
                                WHEN fc.fec_fin_contrato = '0000-00-00' OR fc.fec_fin_contrato >= CURDATE() THEN 0
                                ELSE 1
                            END,
                            CASE
                                WHEN fc.fec_inicio_contrato = '0000-00-00' THEN '1000-01-01'
                                ELSE fc.fec_inicio_contrato
                            END DESC,
                            fc.id DESC
                    ) AS rn
                FROM funcionario_contrato fc
            ) ctr_sub
            WHERE ctr_sub.rn = 1
        ) ctr
            ON ctr.id_funcionario = f.id_funcionario
           AND ctr.id_colegio = fco.id_colegio
        LEFT JOIN colegio co
            ON co.id_colegio = fco.id_colegio
        LEFT JOIN cargo car
            ON car.id_cargo = ctr.id_cargo
        WHERE f.id_funcionario = :id_funcionario
          AND fco.id_colegio = :id_colegio
        LIMIT 1
    ");
    $stmtFuncionario->execute([
        'id_funcionario' => $idFuncionario,
        'id_colegio' => $idColegio,
        'ano_cargado' => $anoCargado,
    ]);
    $funcionario = $stmtFuncionario->fetch();

    if (!$funcionario) {
        calculoHoraJsonResponse(['ok' => false, 'msg' => 'No se encontró el funcionario solicitado.']);
    }

    $stmtResumen = $pdo->prepare("
        SELECT
            COALESCE(htotal, '00:00:00') AS htotal,
            COALESCE(hpl_num, 0) AS hpl_num,
            COALESCE(hpl_cro, '00:00:00') AS hpl_cro,
            COALESCE(hpnl_num, 0) AS hpnl_num,
            COALESCE(hpnl_cro, '00:00:00') AS hpnl_cro,
            COALESCE(colacion, 0) AS colacion
        FROM funcionario_anexo
        WHERE id_funcionario = :id_funcionario
          AND id_colegio = :id_colegio
          AND ano = :ano_cargado
        LIMIT 1
    ");
    $stmtResumen->execute([
        'id_funcionario' => $idFuncionario,
        'id_colegio' => $idColegio,
        'ano_cargado' => $anoCargado,
    ]);
    $resumen = $stmtResumen->fetch();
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

    $stmtDias = $pdo->prepare("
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
        WHERE id_funcionario = :id_funcionario
          AND id_colegio = :id_colegio
          AND ano = :ano_cargado
          AND dia BETWEEN 1 AND 5
        ORDER BY dia
    ");
    $stmtDias->execute([
        'id_funcionario' => $idFuncionario,
        'id_colegio' => $idColegio,
        'ano_cargado' => $anoCargado,
    ]);

    $diasMap = [];
    while ($row = $stmtDias->fetch()) {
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
