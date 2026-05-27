<?php

require_once __DIR__ . '/../config.php';

try {
    $db = calculoHoraDb();
    $isSuperAdmin = calculoHoraIsSuperAdmin();
    $ano = (int)date('Y');
    $selectedCcosto = isset($_REQUEST['id_ccosto']) ? (int)$_REQUEST['id_ccosto'] : 0;
    $selectedColegio = isset($_REQUEST['id_colegio']) ? (int)$_REQUEST['id_colegio'] : 0;
    $selectedFiltro = isset($_REQUEST['filtro']) ? trim((string)$_REQUEST['filtro']) : '';

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $idFuncionario = isset($_POST['id_funcionario']) ? (int)$_POST['id_funcionario'] : 0;
        $idColegio = isset($_POST['id_colegio']) ? (int)$_POST['id_colegio'] : 0;
        $defaultColegioId = calculoHoraDefaultColegioId();
        if (!$isSuperAdmin) {
            $idColegio = $defaultColegioId !== null ? (int)$defaultColegioId : $idColegio;
        }
        if ($idFuncionario <= 0 || $idColegio <= 0) {
            calculoHoraJsonResponse(['ok' => false, 'msg' => 'Funcionario inválido.']);
        }

        $resContratoSql = "
            SELECT
                ctr.id,
                ctr.id_funcionario,
                ctr.id_colegio,
                ctr.id_ccosto,
                ctr.id_cargo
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
                WHERE fc.id_funcionario = $idFuncionario
                  AND fc.id_colegio = $idColegio
            ) ctr
            WHERE ctr.rn = 1
            LIMIT 1
        ";
        $resContrato = $db->consulta($resContratoSql);
        $contrato = $db->fetch_array($resContrato);
        if (!$contrato) {
            calculoHoraJsonResponse(['ok' => false, 'msg' => 'No se encontró contrato vigente para el funcionario solicitado.']);
        }

        $idContratoRel = (int)$contrato['id'];
        $idCcosto = (int)$contrato['id_ccosto'];
        $idCargo = (int)$contrato['id_cargo'];

        $resumenSql = "
            SELECT
                f.id_funcionario,
                $idColegio AS id_colegio,
                $idContratoRel AS id_contrato_rel,
                $idCcosto AS id_ccosto,
                $idCargo AS id_cargo,
                f.run,
                f.nombre AS nombres,
                f.ape_paterno AS apellido_paterno,
                f.ape_materno AS apellido_materno,
                COALESCE(f.id_nacionalidad, 0) AS id_nacionalidad,
                COALESCE(f.id_sexo, 0) AS id_sexo,
                COALESCE(co.nom_colegio, '') AS nom_colegio,
                COALESCE(co.logo_institucion, '') AS logo_institucion,
                COALESCE(TIME_TO_SEC(fa.htotal) / 60, 0) AS horas_semanales_cron,
                COALESCE(TIME_TO_SEC(fa.hpl_cro) / 60, 0) AS horas_lectivas,
                COALESCE(TIME_TO_SEC(fa.hpnl_cro) / 60, 0) AS horas_no_lectivas,
                COALESCE(fa.colacion, 0) AS min_colacion_diaria,
                COALESCE((
                    SELECT fh.observacion
                    FROM funcionario_horario fh
                    WHERE fh.id_funcionario = f.id_funcionario
                      AND fh.id_colegio = $idColegio
                      AND fh.ano = $ano
                      AND fh.observacion IS NOT NULL
                      AND fh.observacion <> ''
                    ORDER BY fh.dia
                    LIMIT 1
                ), '') AS observacion
            FROM funcionario f
            LEFT JOIN funcionario_anexo fa
                ON fa.id_funcionario = f.id_funcionario
               AND fa.id_colegio = $idColegio
               AND fa.ano = $ano
            LEFT JOIN colegio co
                ON co.id_colegio = $idColegio
            WHERE f.id_funcionario = $idFuncionario
            LIMIT 1
        ";
        $resResumen = $db->consulta($resumenSql);
        $resumen = $db->fetch_array($resResumen);
        if (!$resumen) {
            calculoHoraJsonResponse(['ok' => false, 'msg' => 'No se encontró el funcionario solicitado.']);
        }

        $diasSql = "
            SELECT
                CASE dia
                    WHEN 1 THEN 'lun'
                    WHEN 2 THEN 'mar'
                    WHEN 3 THEN 'mie'
                    WHEN 4 THEN 'jue'
                    WHEN 5 THEN 'vie'
                    ELSE ''
                END AS dia_code,
                TIME_FORMAT(m_inicio, '%H:%i') AS man_ini,
                TIME_FORMAT(m_fin, '%H:%i') AS man_fin,
                TIME_FORMAT(t_inicio, '%H:%i') AS tar_ini,
                TIME_FORMAT(t_fin, '%H:%i') AS tar_fin,
                COALESCE(observacion, '') AS observacion
            FROM funcionario_horario
            WHERE id_funcionario = $idFuncionario
              AND id_colegio = $idColegio
              AND ano = $ano
              AND dia BETWEEN 1 AND 5
            ORDER BY dia
        ";
        $resDias = $db->consulta($diasSql);
        $dias = [];
        while ($row = $db->fetch_array($resDias)) {
            $dias[] = $row;
        }
        calculoHoraJsonResponse(['ok' => true, 'dias' => $dias, 'resumen' => $resumen]);
    }

    $defaultColegioId = calculoHoraDefaultColegioId();
    $effectiveColegioId = $defaultColegioId;
    if ($isSuperAdmin) {
        $effectiveColegioId = $selectedColegio > 0 ? $selectedColegio : null;
    }

    $sql = "
        SELECT
            f.id_funcionario,
            ctr.id AS id_contrato_rel,
            ctr.id_contrato,
            ctr.id_colegio,
            ctr.id_ccosto,
            ctr.id_cargo,
            $ano AS ano_actual,
            f.run,
            f.nombre AS nombres,
            f.ape_paterno AS apellido_paterno,
            f.ape_materno AS apellido_materno,
            COALESCE(f.id_nacionalidad, 0) AS id_nacionalidad,
            COALESCE(f.id_sexo, 0) AS id_sexo,
            COALESCE(TIME_TO_SEC(fa.htotal) / 60, 0) AS horas_semanales_cron,
            COALESCE(TIME_TO_SEC(fa.hpl_cro) / 60, 0) AS horas_lectivas_min,
            COALESCE(TIME_TO_SEC(fa.hpnl_cro) / 60, 0) AS horas_no_lectivas_min,
            COALESCE(fa.colacion, 0) AS min_colacion_diaria,
            COALESCE(fa.hpl_num, 0) AS horas_lectivas_ped,
            COALESCE(fa.hpnl_num, 0) AS horas_no_lectivas_ped,
            COALESCE(fh_obs.observacion, '') AS observacion,
            COALESCE(cco.nom_corto, cco.nom_ccosto, '') AS nom_ccosto,
            COALESCE(fh_estado.tiene_actual, 0) AS tiene_horario_actual,
            COALESCE(fh_estado.ultimo_ano_historico, 0) AS ultimo_ano_historico,
            CASE
                WHEN COALESCE(fh_estado.tiene_actual, 0) > 0 THEN 'actual'
                WHEN COALESCE(fh_estado.ultimo_ano_historico, 0) > 0 THEN 'historico'
                ELSE 'sin_horario'
            END AS estado_horario,
            COALESCE(car.nom_cargo, '') AS nom_cargo,
            COALESCE(co.nom_colegio, '') AS nom_colegio,
            COALESCE(co.logo_institucion, '') AS logo_institucion
        FROM funcionario f
        INNER JOIN funcionario_colegio fco
            ON fco.id_funcionario = f.id_funcionario
        INNER JOIN (
            SELECT
                ctr_sub.id,
                ctr_sub.id_funcionario,
                ctr_sub.id_colegio,
                ctr_sub.id_ccosto,
                ctr_sub.id_cargo,
                ctr_sub.id_contrato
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
            ON ctr.id_funcionario = fco.id_funcionario
           AND ctr.id_colegio = fco.id_colegio
        LEFT JOIN funcionario_anexo fa
            ON fa.id_funcionario = f.id_funcionario
           AND fa.id_colegio = ctr.id_colegio
           AND fa.ano = $ano
        LEFT JOIN (
            SELECT
                id_funcionario,
                id_colegio,
                ano,
                MAX(observacion) AS observacion
            FROM funcionario_horario
            GROUP BY id_funcionario, id_colegio, ano
        ) fh_obs
            ON fh_obs.id_funcionario = f.id_funcionario
           AND fh_obs.id_colegio = ctr.id_colegio
           AND fh_obs.ano = $ano
        LEFT JOIN cargo car
            ON car.id_cargo = ctr.id_cargo
        LEFT JOIN ccosto cco
            ON cco.id_ccosto = ctr.id_ccosto
        LEFT JOIN colegio co
            ON co.id_colegio = ctr.id_colegio
        LEFT JOIN (
            SELECT
                id_funcionario,
                id_colegio,
                SUM(CASE WHEN ano = $ano THEN 1 ELSE 0 END) AS tiene_actual,
                MAX(CASE WHEN ano < $ano THEN ano ELSE 0 END) AS ultimo_ano_historico
            FROM funcionario_horario
            GROUP BY id_funcionario, id_colegio
        ) fh_estado
            ON fh_estado.id_funcionario = f.id_funcionario
           AND fh_estado.id_colegio = ctr.id_colegio
        WHERE (fco.vigente = 'si' OR fco.vigente IS NULL OR fco.vigente = '')
    ";

    if ($effectiveColegioId !== null) {
        $sql .= " AND ctr.id_colegio = " . (int)$effectiveColegioId . " ";
    }

    if ($selectedCcosto > 0) {
        $sql .= " AND ctr.id_ccosto = $selectedCcosto ";
    }

    if ($selectedFiltro === 'sin_horario') {
        $sql .= " AND COALESCE(fh_estado.tiene_actual, 0) = 0 ";
    }

    $sql .= " ORDER BY f.ape_paterno, f.ape_materno, f.nombre ";

    $res = $db->consulta($sql);
    $rows = [];
    while ($row = $db->fetch_array($res)) {
        $rows[] = $row;
    }
    calculoHoraJsonResponse($rows);
} catch (Exception $e) {
    calculoHoraJsonResponse(['ok' => false, 'msg' => $e->getMessage()]);
}
