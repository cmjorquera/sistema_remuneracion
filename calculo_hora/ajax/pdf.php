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

    $db = calculoHoraDb();

    $stmt = $db->consulta("
        SELECT
            f.id_funcionario,
            f.run,
            f.nombre AS nombres,
            f.ape_paterno AS apellido_paterno,
            f.ape_materno AS apellido_materno,
            COALESCE(co.nom_colegio, '') AS nom_colegio,
            ctr.id_funcionario_ccosto AS id_contrato_rel,
            ctr.id_ccosto,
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
                  AND fh.observacion <> ''
                ORDER BY fh.dia
                LIMIT 1
            ), '') AS observacion
        FROM funcionario f
        INNER JOIN (
            SELECT
                ctr_sub.id_funcionario_ccosto,
                ctr_sub.id_funcionario,
                ctr_sub.id_colegio,
                ctr_sub.id_ccosto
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
                WHERE fcc.id_funcionario = $idFuncionario
                  AND fcc.id_colegio = $idColegio
            ) ctr_sub
            WHERE ctr_sub.rn = 1
        ) ctr
            ON ctr.id_funcionario = f.id_funcionario
        LEFT JOIN colegio co
            ON co.id_colegio = ctr.id_colegio
        LEFT JOIN funcionario_anexo fa
            ON fa.id_funcionario = f.id_funcionario
           AND fa.id_colegio = ctr.id_colegio
           AND fa.ano = $ano
        WHERE f.id_funcionario = $idFuncionario
        LIMIT 1
    ");
    $contrato = $db->fetch_array($stmt);

    if (!$contrato) {
        throw new Exception('No se encontró el horario solicitado.');
    }

    $stmtDias = $db->consulta("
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
        WHERE id_funcionario = $idFuncionario
          AND id_colegio = $idColegio
          AND ano = $ano
          AND dia BETWEEN 1 AND 5
        ORDER BY dia
    ");
    $dias = calculoHoraFetchAll($stmtDias);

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
