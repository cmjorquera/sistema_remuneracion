<?php

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../../PDF/fpdf.php';

function chPdfText($value)
{
    return iconv('UTF-8', 'windows-1252//TRANSLIT', (string)$value);
}

try {
    $idFuncionario = isset($_GET['id_funcionario']) ? (int)$_GET['id_funcionario'] : 0;
    $idColegio = isset($_GET['id_colegio']) ? (int)$_GET['id_colegio'] : 0;
    $ano = isset($_GET['ano']) ? (int)$_GET['ano'] : (int)date('Y');
    if (!calculoHoraIsSuperAdmin()) {
        $defaultColegioId = calculoHoraDefaultColegioId();
        $idColegio = $defaultColegioId !== null ? $defaultColegioId : $idColegio;
    }

    if ($idFuncionario <= 0 || $idColegio <= 0 || $ano <= 0) {
        throw new Exception('Parámetros inválidos.');
    }

    $pdo = calculoHoraPdo();

    $stmt = $pdo->prepare("
        SELECT
            f.id_funcionario,
            f.run,
            f.nombre AS nombres,
            f.ape_paterno AS apellido_paterno,
            f.ape_materno AS apellido_materno,
            COALESCE(co.nom_colegio, '') AS nom_colegio,
            ctr.id AS id_contrato_rel,
            ctr.id_ccosto,
            COALESCE(TIME_TO_SEC(fa.htotal) / 60, 0) AS horas_semanales_cron,
            COALESCE(TIME_TO_SEC(fa.hpl_cro) / 60, 0) AS horas_lectivas,
            COALESCE(TIME_TO_SEC(fa.hpnl_cro) / 60, 0) AS horas_no_lectivas,
            COALESCE(fa.colacion, 0) AS min_colacion_diaria,
            COALESCE((
                SELECT fh.observacion
                FROM funcionario_horario fh
                WHERE fh.id_funcionario = f.id_funcionario
                  AND fh.id_colegio = :id_colegio
                  AND fh.ano = :ano
                  AND fh.observacion <> ''
                ORDER BY fh.dia
                LIMIT 1
            ), '') AS observacion
        FROM funcionario f
        INNER JOIN (
            SELECT
                ctr_sub.id,
                ctr_sub.id_funcionario,
                ctr_sub.id_colegio,
                ctr_sub.id_ccosto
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
                WHERE fc.id_funcionario = :id_funcionario
                  AND fc.id_colegio = :id_colegio
            ) ctr_sub
            WHERE ctr_sub.rn = 1
        ) ctr
            ON ctr.id_funcionario = f.id_funcionario
        LEFT JOIN colegio co
            ON co.id_colegio = ctr.id_colegio
        LEFT JOIN funcionario_anexo fa
            ON fa.id_funcionario = f.id_funcionario
           AND fa.id_colegio = ctr.id_colegio
           AND fa.ano = :ano
        WHERE f.id_funcionario = :id_funcionario
        LIMIT 1
    ");
    $stmt->execute([
        'id_funcionario' => $idFuncionario,
        'id_colegio' => $idColegio,
        'ano' => $ano,
    ]);
    $contrato = $stmt->fetch();

    if (!$contrato) {
        throw new Exception('No se encontró el horario solicitado.');
    }

    $stmtDias = $pdo->prepare("
        SELECT
            CASE dia
                WHEN 1 THEN 'LUN'
                WHEN 2 THEN 'MAR'
                WHEN 3 THEN 'MIE'
                WHEN 4 THEN 'JUE'
                WHEN 5 THEN 'VIE'
                ELSE ''
            END AS dia,
            TIME_FORMAT(m_inicio, '%H:%i') AS man_ini,
            TIME_FORMAT(m_fin, '%H:%i') AS man_fin,
            TIME_FORMAT(t_inicio, '%H:%i') AS tar_ini,
            TIME_FORMAT(t_fin, '%H:%i') AS tar_fin
        FROM funcionario_horario
        WHERE id_funcionario = :id_funcionario
          AND id_colegio = :id_colegio
          AND ano = :ano
          AND dia BETWEEN 1 AND 5
        ORDER BY dia
    ");
    $stmtDias->execute([
        'id_funcionario' => $idFuncionario,
        'id_colegio' => $idColegio,
        'ano' => $ano,
    ]);
    $dias = $stmtDias->fetchAll();

    $labels = [
        'LUN' => 'Lunes',
        'MAR' => 'Martes',
        'MIE' => 'Miércoles',
        'JUE' => 'Jueves',
        'VIE' => 'Viernes',
    ];

    $mapaDias = [];
    foreach ($dias as $dia) {
        $mapaDias[strtoupper((string)$dia['dia'])] = $dia;
    }

    $pdf = new FPDF('P', 'mm', 'Letter');
    $pdf->SetAutoPageBreak(true, 15);
    $pdf->AddPage();

    $pdf->SetFont('Arial', 'B', 16);
    $pdf->Cell(0, 10, chPdfText('Detalle de horario'), 0, 1, 'C');

    $pdf->SetFont('Arial', '', 11);
    $nombreCompleto = trim($contrato['nombres'] . ' ' . $contrato['apellido_paterno'] . ' ' . $contrato['apellido_materno']);
    $pdf->Cell(0, 7, chPdfText($nombreCompleto), 0, 1);
    $pdf->Cell(0, 7, chPdfText('RUN: ' . $contrato['run']), 0, 1);
    $pdf->Cell(0, 7, chPdfText('Colegio: ' . ($contrato['nom_colegio'] ?: 'Sin asignación')), 0, 1);
    $pdf->Cell(0, 7, chPdfText('Año: ' . $ano), 0, 1);
    $pdf->Ln(2);

    $pdf->SetFont('Arial', 'B', 12);
    $pdf->Cell(0, 8, chPdfText('Resumen contractual'), 0, 1);

    $pdf->SetFont('Arial', '', 10);
    $pdf->Cell(63, 7, chPdfText('Jornada cronológica: ' . calculoHoraHHMMFromMinutes((int)$contrato['horas_semanales_cron'])), 0, 0);
    if ((int)$contrato['id_ccosto'] === 2811) {
        $pdf->Cell(63, 7, chPdfText('Horas lectivas: ' . calculoHoraHHMMFromMinutes((int)$contrato['horas_lectivas'])), 0, 0);
        $pdf->Cell(63, 7, chPdfText('Horas no lectivas: ' . calculoHoraHHMMFromMinutes((int)$contrato['horas_no_lectivas'])), 0, 1);
    } else {
        $pdf->Cell(63, 7, chPdfText('Horas cronológicas: ' . calculoHoraHHMMFromMinutes((int)$contrato['horas_semanales_cron'])), 0, 0);
        $pdf->Cell(63, 7, chPdfText('Tipo: No docente'), 0, 1);
    }
    $pdf->Cell(63, 7, chPdfText('Colación: ' . (int)$contrato['min_colacion_diaria'] . ' min'), 0, 1);
    $pdf->Ln(3);

    $pdf->SetFont('Arial', 'B', 12);
    $pdf->Cell(0, 8, chPdfText('Horario semanal'), 0, 1);

    $pdf->SetFont('Arial', 'B', 10);
    $pdf->SetFillColor(235, 242, 250);
    $pdf->Cell(34, 8, chPdfText('Día'), 1, 0, 'L', true);
    $pdf->Cell(38, 8, chPdfText('Mañana inicio'), 1, 0, 'C', true);
    $pdf->Cell(38, 8, chPdfText('Mañana fin'), 1, 0, 'C', true);
    $pdf->Cell(38, 8, chPdfText('Tarde inicio'), 1, 0, 'C', true);
    $pdf->Cell(38, 8, chPdfText('Tarde fin'), 1, 1, 'C', true);

    $pdf->SetFont('Arial', '', 10);
    foreach ($labels as $codigo => $label) {
        $dia = isset($mapaDias[$codigo]) ? $mapaDias[$codigo] : null;
        $pdf->Cell(34, 8, chPdfText($label), 1);
        $pdf->Cell(38, 8, chPdfText($dia && $dia['man_ini'] ? $dia['man_ini'] : '-'), 1, 0, 'C');
        $pdf->Cell(38, 8, chPdfText($dia && $dia['man_fin'] ? $dia['man_fin'] : '-'), 1, 0, 'C');
        $pdf->Cell(38, 8, chPdfText($dia && $dia['tar_ini'] ? $dia['tar_ini'] : '-'), 1, 0, 'C');
        $pdf->Cell(38, 8, chPdfText($dia && $dia['tar_fin'] ? $dia['tar_fin'] : '-'), 1, 1, 'C');
    }

    $pdf->Ln(4);
    $pdf->SetFont('Arial', 'B', 12);
    $pdf->Cell(0, 8, chPdfText('Observación'), 0, 1);
    $pdf->SetFont('Arial', '', 10);
    $pdf->MultiCell(0, 6, chPdfText($contrato['observacion'] !== '' ? $contrato['observacion'] : 'Sin observaciones.'));

    header('Content-Type: application/pdf');
    header('Content-Disposition: inline; filename="horario_' . $idFuncionario . '_' . $idColegio . '_' . $ano . '.pdf"');
    $pdf->Output('I', 'horario_' . $idFuncionario . '_' . $idColegio . '_' . $ano . '.pdf');
    exit;
} catch (Exception $e) {
    http_response_code(400);
    header('Content-Type: text/plain; charset=utf-8');
    echo $e->getMessage();
}
