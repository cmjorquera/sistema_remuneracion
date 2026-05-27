<?php

require_once __DIR__ . '/../config.php';

try {
    $pdo = calculoHoraPdo();
    $defaultColegioId = calculoHoraDefaultColegioId();
    $isSuperAdmin = calculoHoraIsSuperAdmin();
    $ano = (int)date('Y');

    $selectedCcosto = isset($_GET['id_ccosto']) ? (int)$_GET['id_ccosto'] : 0;
    $selectedColegio = isset($_GET['id_colegio']) ? (int)$_GET['id_colegio'] : 0;

    $effectiveColegioId = $defaultColegioId;
    if ($isSuperAdmin) {
        $effectiveColegioId = $selectedColegio > 0 ? $selectedColegio : null;
    }

    $sql = "
        SELECT
            f.id_funcionario,
            ctr.id_colegio,
            ctr.id_ccosto,
            f.run,
            f.nombre AS nombres,
            f.ape_paterno AS apellido_paterno,
            f.ape_materno AS apellido_materno,
            COALESCE(car.nom_cargo, '') AS nom_cargo,
            COALESCE(co.nom_colegio, '') AS nom_colegio,
            COALESCE(TIME_TO_SEC(fa.htotal) / 60, 0) AS horas_semanales_cron,
            COALESCE(TIME_TO_SEC(fa.hpl_cro) / 60, 0) AS horas_lectivas,
            COALESCE(TIME_TO_SEC(fa.hpnl_cro) / 60, 0) AS horas_no_lectivas,
            COALESCE(fa.colacion, 0) AS min_colacion_diaria
        FROM funcionario f
        INNER JOIN funcionario_colegio fco
            ON fco.id_funcionario = f.id_funcionario
        INNER JOIN (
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
            ON ctr.id_funcionario = fco.id_funcionario
           AND ctr.id_colegio = fco.id_colegio
        LEFT JOIN funcionario_anexo fa
            ON fa.id_funcionario = f.id_funcionario
           AND fa.id_colegio = ctr.id_colegio
           AND fa.ano = :ano
        LEFT JOIN cargo car
            ON car.id_cargo = ctr.id_cargo
        LEFT JOIN colegio co
            ON co.id_colegio = ctr.id_colegio
        WHERE (fco.vigente = 'si' OR fco.vigente IS NULL OR fco.vigente = '')
    ";
    $params = ['ano' => $ano];

    if ($effectiveColegioId !== null) {
        $sql .= " AND ctr.id_colegio = :id_colegio ";
        $params['id_colegio'] = $effectiveColegioId;
    }

    if ($selectedCcosto > 0) {
        $sql .= " AND ctr.id_ccosto = :id_ccosto ";
        $params['id_ccosto'] = $selectedCcosto;
    }

    $sql .= " ORDER BY f.ape_paterno, f.ape_materno, f.nombre ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="calculo_hora_funcionarios.csv"');

    $output = fopen('php://output', 'w');
    fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));

    fputcsv($output, [
        'RUN',
        'Nombres',
        'Apellido paterno',
        'Apellido materno',
        'Cargo',
        'Colegio',
        'Jornada ordinaria',
        'Colacion',
        'Horas no lectivas',
        'Horas lectivas',
    ], ';');

    foreach ($rows as $row) {
        $lectivas = (int)$row['id_ccosto'] === 2811
            ? calculoHoraHHMMFromMinutes((int)$row['horas_lectivas'])
            : 'No aplica';
        $noLectivas = (int)$row['id_ccosto'] === 2811
            ? calculoHoraHHMMFromMinutes((int)$row['horas_no_lectivas'])
            : 'No aplica';
        fputcsv($output, [
            $row['run'],
            $row['nombres'],
            $row['apellido_paterno'],
            $row['apellido_materno'],
            $row['nom_cargo'] !== '' ? $row['nom_cargo'] : 'Sin cargo',
            $row['nom_colegio'],
            calculoHoraHHMMFromMinutes((int)$row['horas_semanales_cron']),
            (int)$row['min_colacion_diaria'] . ' min',
            $noLectivas,
            $lectivas,
        ], ';');
    }

    fclose($output);
    exit;
} catch (Exception $e) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    echo $e->getMessage();
}
