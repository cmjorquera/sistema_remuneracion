<?php
session_start();

require_once __DIR__ . '/../class/HistoricoHorasDocentes.php';
require_once __DIR__ . '/../../PDF/PDF/fpdf.php';

function hist_pdf_text($text)
{
    return utf8_decode((string)$text);
}

function historico_pdf_binary($historico, $filters)
{
    $export = $historico->getTabExportData($filters['tab'], $filters);
    $resumen = $historico->renderResumenTexto($filters, $historico->getResumen($filters));

    $pdf = new FPDF('L', 'mm', 'A4');
    $pdf->SetTitle(hist_pdf_text($export['title']));
    $pdf->SetAuthor(hist_pdf_text('Sistema de Personal'));
    $pdf->AddPage();

    $pdf->SetFillColor(0, 78, 140);
    $pdf->SetTextColor(255, 255, 255);
    $pdf->SetFont('Arial', 'B', 15);
    $pdf->Cell(277, 12, hist_pdf_text($export['title']), 0, 1, 'C', true);

    $pdf->Ln(3);
    $pdf->SetTextColor(60, 60, 60);
    $pdf->SetFont('Arial', '', 9);
    $pdf->MultiCell(277, 5, hist_pdf_text($resumen));
    $pdf->Cell(277, 5, hist_pdf_text('Generado: ' . date('d-m-Y H:i')), 0, 1, 'R');
    $pdf->Ln(2);

    $columnCount = max(count($export['columns']), 1);
    $cellWidth = 277 / $columnCount;
    if ($cellWidth > 38) {
        $cellWidth = 38;
    }
    if ($cellWidth < 18) {
        $cellWidth = 18;
    }

    $pdf->SetFillColor(230, 238, 247);
    $pdf->SetTextColor(0, 78, 140);
    $pdf->SetFont('Arial', 'B', 8);
    foreach ($export['columns'] as $column) {
        $pdf->Cell($cellWidth, 8, hist_pdf_text($column), 1, 0, 'C', true);
    }
    $pdf->Ln();

    $pdf->SetTextColor(30, 30, 30);
    $pdf->SetFont('Arial', '', 7);
    foreach ($export['rows'] as $row) {
        foreach ($row as $value) {
            $text = trim((string)$value);
            if (function_exists('mb_strimwidth')) {
                $text = mb_strimwidth($text, 0, 30, '...');
            } elseif (strlen($text) > 30) {
                $text = substr($text, 0, 27) . '...';
            }
            $pdf->Cell($cellWidth, 7, hist_pdf_text($text), 1, 0, 'L');
        }
        $pdf->Ln();
    }

    return $pdf->Output('S');
}

if (basename(__FILE__) === basename(isset($_SERVER['SCRIPT_FILENAME']) ? $_SERVER['SCRIPT_FILENAME'] : '')) {
    try {
        $historico = new HistoricoHorasDocentes();
        $filters = $historico->sanitizeFilters($_GET);
        $binary = historico_pdf_binary($historico, $filters);
        $filename = 'historico_' . $filters['tab'] . '_' . $filters['ano'] . '.pdf';

        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        echo $binary;
    } catch (Throwable $e) {
        http_response_code(500);
        header('Content-Type: text/plain; charset=UTF-8');
        echo 'Error generando PDF: ' . $e->getMessage();
    }
}
