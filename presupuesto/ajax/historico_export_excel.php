<?php
session_start();

require_once __DIR__ . '/../class/HistoricoHorasDocentes.php';
require_once __DIR__ . '/../../excel/Classes/PHPExcel.php';
require_once __DIR__ . '/../../excel/Classes/PHPExcel/IOFactory.php';
require_once __DIR__ . '/../../excel/Classes/PHPExcel/Style/Fill.php';
require_once __DIR__ . '/../../excel/Classes/PHPExcel/Style/Border.php';
require_once __DIR__ . '/../../excel/Classes/PHPExcel/Style/Alignment.php';

try {
    $historico = new HistoricoHorasDocentes();
    $filters = $historico->sanitizeFilters($_GET);
    $export = $historico->getTabExportData($filters['tab'], $filters);

    $excel = new PHPExcel();
    $excel->getProperties()
        ->setCreator('Sistema de Personal')
        ->setTitle($export['title'])
        ->setDescription('Exportación histórico horas docentes');

    $sheet = $excel->setActiveSheetIndex(0);
    $sheet->setTitle('Historico');
    $sheet->setCellValue('A1', $export['title']);
    $sheet->setCellValue('A2', $historico->renderResumenTexto($filters, $historico->getResumen($filters)));

    $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
    $sheet->getStyle('A2')->getFont()->setItalic(true);

    $headerRow = 4;
    $dataRow = 5;
    $colIndex = 0;
    foreach ($export['columns'] as $column) {
        $cell = PHPExcel_Cell::stringFromColumnIndex($colIndex) . $headerRow;
        $sheet->setCellValue($cell, $column);
        $sheet->getStyle($cell)->getFont()->setBold(true);
        $sheet->getStyle($cell)->getFill()
            ->setFillType(PHPExcel_Style_Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFD9EAF7');
        $sheet->getStyle($cell)->getBorders()->getAllBorders()->setBorderStyle(PHPExcel_Style_Border::BORDER_THIN);
        $sheet->getStyle($cell)->getAlignment()->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_CENTER);
        $sheet->getColumnDimension(PHPExcel_Cell::stringFromColumnIndex($colIndex))->setAutoSize(true);
        $colIndex++;
    }

    $rowNumber = $dataRow;
    foreach ($export['rows'] as $row) {
        $colIndex = 0;
        foreach ($row as $value) {
            $cell = PHPExcel_Cell::stringFromColumnIndex($colIndex) . $rowNumber;
            $sheet->setCellValueExplicit($cell, (string)$value, PHPExcel_Cell_DataType::TYPE_STRING);
            $sheet->getStyle($cell)->getBorders()->getAllBorders()->setBorderStyle(PHPExcel_Style_Border::BORDER_THIN);
            $colIndex++;
        }
        $rowNumber++;
    }

    $filename = 'historico_' . $filters['tab'] . '_' . $filters['ano'] . '.xlsx';
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment;filename="' . $filename . '"');
    header('Cache-Control: max-age=0');

    $writer = PHPExcel_IOFactory::createWriter($excel, 'Excel2007');
    $writer->save('php://output');
} catch (Throwable $e) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'Error generando Excel: ' . $e->getMessage();
}
