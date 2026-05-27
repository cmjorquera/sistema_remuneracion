<?php
// ===== Mostrar errores mientras desarrollas =====
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

// ===== Conexión a la BD =====
session_start();
require("../class/mysql.php");
require('../class/funciones.php');
require('../class/persona.php');

$funcion = new funciones();

$db  = new MySQL("personal", "", "");
if (!$db) { die("ERROR: No se pudo crear conexión a BD 'personal'."); }

$dbComun = new MySQL("comun", "", "");
if (!$dbComun) { die("ERROR: No se pudo crear conexión a BD 'comun'."); }

// ===== PHPExcel =====
require_once __DIR__ . '/../excel/Classes/PHPExcel.php';
require_once __DIR__ . '/../excel/Classes/PHPExcel/Style/Alignment.php';
require_once __DIR__ . '/../excel/Classes/PHPExcel/Style/Fill.php';
require_once __DIR__ . '/../excel/Classes/PHPExcel/Style/Border.php';

// ===== Parámetros =====
$id_colegio = isset($_GET['id_colegio']) ? (int)$_GET['id_colegio'] : 0;
$vigente    = isset($_GET['vigente']) ? strtoupper(trim($_GET['vigente'])) : 'SI';
$id_ccosto  = isset($_GET['id_ccosto']) ? (int)$_GET['id_ccosto'] : 0;

// Filtros de texto opcionales
$flt_run         = isset($_GET['run'])         ? trim($_GET['run'])         : '';
$flt_ape_pat     = isset($_GET['ape_paterno']) ? trim($_GET['ape_paterno']) : '';
$flt_ape_mat     = isset($_GET['ape_materno']) ? trim($_GET['ape_materno']) : '';
$flt_nombre      = isset($_GET['nombre'])      ? trim($_GET['nombre'])      : '';

if ($id_colegio <= 0) { die("ERROR: Falta parámetro id_colegio válido."); }
if ($id_ccosto <= 0) { die("Debes elegir un Centro de Costo válido para exportar no-docentes."); }

// ===== Nombre del colegio (Empresa) =====
$empresa = 'SIN NOMBRE';
$qEmp = "SELECT nom_colegio FROM colegio WHERE id_colegio = {$id_colegio} LIMIT 1";
if ($rsEmp = $dbComun->consulta($qEmp)) {
    if ($rwEmp = $dbComun->fetch_array($rsEmp)) {
        if (!empty($rwEmp['nom_colegio'])) $empresa = $rwEmp['nom_colegio'];
    }
}

// Helper simple para LIKE (usa el identificador mysqli de tu clase MySQL)
$esc_like = function($s) use ($db) {
    return mysqli_real_escape_string($db->id_con, $s);
};

// ===== Consulta: No Docentes =====
// Necesitamos datos de: funcionario, funcionario_colegio, funcionario_contrato, ccosto, cargo, contrato_tipo
$where = [];
$where[] = "fc.id_colegio = {$id_colegio}";
$where[] = "fc.vigente    = '{$vigente}'";
$where[] = "ct.id_ccosto  = {$id_ccosto}"; // obligatorio en este export

if ($flt_run !== '')     { $like = $esc_like($flt_run);     $where[] = "f.run LIKE '%{$like}%'"; }
if ($flt_ape_pat !== '') { $like = $esc_like($flt_ape_pat); $where[] = "f.ape_paterno LIKE '%{$like}%'"; }
if ($flt_ape_mat !== '') { $like = $esc_like($flt_ape_mat); $where[] = "f.ape_materno LIKE '%{$like}%'"; }
if ($flt_nombre !== '')  { $like = $esc_like($flt_nombre);  $where[] = "f.nombre LIKE '%{$like}%'"; }

$whereSql = 'WHERE '.implode(' AND ', $where);

$sql = "
SELECT
    f.run,
    f.nombre,
    f.ape_paterno,
    f.ape_materno,
    c.nom_ccosto                 AS centro_costo,
    c.id_ccosto,
    ct.sueldo                    AS sueldo_base,
    ct.fec_inicio_contrato       AS fec_inicio,
    ct.fec_fin_contrato          AS fec_termino,
    ct.causal_ter_contrato       AS causal_termino,
    ct.id_contrato_tipo,
    ctipo.nom_contrato_tipo                 AS tipo_contrato,
    cg.nom_cargo                 AS cargo
    /* Si tienes horas semanales en otra tabla/campo, tráelo aquí y dale alias horas_sem */
FROM funcionario f
JOIN funcionario_colegio fc
      ON fc.id_funcionario = f.id_funcionario
LEFT JOIN funcionario_contrato ct
      ON ct.id_funcionario = f.id_funcionario
     AND ct.id_colegio     = fc.id_colegio
LEFT JOIN ccosto c
      ON c.id_ccosto = ct.id_ccosto
LEFT JOIN cargo cg
      ON cg.id_cargo = ct.id_cargo
LEFT JOIN contrato_tipo ctipo
      ON ctipo.id_contrato_tipo = ct.id_contrato_tipo
{$whereSql}
ORDER BY f.ape_paterno, f.ape_materno, f.nombre
";



$rs = $db->consulta($sql);

// ===== Crear Excel =====
$excel = new PHPExcel();
$excel->getProperties()
      ->setCreator("Sistema de Personal SEDUC")
      ->setTitle("No Docentes");

// Hoja
$sheet = $excel->setActiveSheetIndex(0);
$sheet->setTitle('no_docentes');

// Encabezado superior
$sheet->setCellValue('A1', "COLEGIO: {$empresa}");
$sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
$sheet->setCellValue('A2', 'Generado: '.date('d-m-Y H:i'));
$sheet->getStyle('A2')->getFont()->setSize(9);

// ===== Encabezados de columnas =====
$headers = [
    'A' => 'Empresa',
    'B' => 'Centro Costo',
    'C' => 'Rut',
    'D' => 'Nombre',
    'E' => 'Sueldo Base',
    'F' => 'Horas Semanales',      // actualmente sin fuente -> se deja en blanco (o 0)
    'G' => 'Tipo contr.',
    'H' => 'Cambio a Indefin.',
    'I' => 'Fecha Inicio contrato',
    'J' => 'Fecha término contrato',
    'K' => 'Causal de término',
    'L' => 'Cargo',
];

$rowHeader = 3;
foreach ($headers as $col => $title) {
    $sheet->setCellValue("{$col}{$rowHeader}", $title);
    $sheet->getStyle("{$col}{$rowHeader}")->getFont()->setBold(true);
    $sheet->getColumnDimension($col)->setAutoSize(true);
}

// Estilos de color (verde primero, azul después)
$styleHeaderGreen = [
    'fill' => [
        'type'  => PHPExcel_Style_Fill::FILL_SOLID,
        'color' => ['rgb' => '8CC63E']
    ],
    'font' => ['color' => ['rgb' => 'FFFFFF'], 'bold' => true],
    'alignment' => ['horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_CENTER]
];
$styleHeaderBlue = [
    'fill' => [
        'type'  => PHPExcel_Style_Fill::FILL_SOLID,
        'color' => ['rgb' => '4F81BD']
    ],
    'font' => ['color' => ['rgb' => 'FFFFFF'], 'bold' => true],
    'alignment' => ['horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_CENTER]
];

// Rango verde: A..F, rango azul: G..L
$sheet->getStyle("A{$rowHeader}:F{$rowHeader}")->applyFromArray($styleHeaderGreen);
$sheet->getStyle("G{$rowHeader}:L{$rowHeader}")->applyFromArray($styleHeaderBlue);

// Borde del header
$headerBorder = [
    'borders' => [
        'allborders' => [
            'style' => PHPExcel_Style_Border::BORDER_THIN,
            'color' => ['rgb' => '000000']
        ]
    ]
];
$sheet->getStyle("A{$rowHeader}:L{$rowHeader}")->applyFromArray($headerBorder);

// Autofiltro y freeze
$sheet->setAutoFilter("A{$rowHeader}:L{$rowHeader}");
$sheet->freezePane("A4");

// ===== Escribir filas =====
$row = $rowHeader + 1;
while ($r = $db->fetch_array($rs)) {
    // Empresa (mismo colegio para todas las filas)
    $sheet->setCellValue("A{$row}", $empresa);

    // Centro Costo
    $sheet->setCellValue("B{$row}", $r['centro_costo']);

    // Rut (como texto)
    $sheet->setCellValueExplicit("C{$row}", $r['run'], PHPExcel_Cell_DataType::TYPE_STRING);

    // Nombre (AP PATERNO + AP MATERNO + NOMBRE)
    $nombre = strtoupper(trim($r['ape_paterno'].' '.$r['ape_materno'].' '.$r['nombre']));
    $sheet->setCellValue("D{$row}", $nombre);

    // Sueldo Base (numérico)
    $sueldo = is_numeric($r['sueldo_base']) ? (float)$r['sueldo_base'] : 0;
    $sheet->setCellValue("E{$row}", $sueldo);

    // Horas Semanales: si no tienes el dato, deja 0 o vacío
    $sheet->setCellValue("F{$row}", ""); // << Coloca aquí tu campo real si lo tienes

    // Tipo contrato
    $tipoContrato = $r['tipo_contrato'];
    $sheet->setCellValue("G{$row}", $tipoContrato);

    // Cambio a Indefin. (marca 'Sí' si el tipo contiene 'INDEF', ajusta a tu lógica real)
    $cambioIndef = (stripos($tipoContrato, 'indef') !== false) ? 'Sí' : '';
    $sheet->setCellValue("H{$row}", $cambioIndef);

    // Fechas
    $sheet->setCellValue("I{$row}", $r['fec_inicio']);
    $sheet->setCellValue("J{$row}", $r['fec_termino']);

    // Causal de término
    $sheet->setCellValue("K{$row}", $r['causal_termino']);

    // Cargo
    $sheet->setCellValue("L{$row}", $r['cargo']);

    // Formatos
    $sheet->getStyle("E{$row}")->getNumberFormat()->setFormatCode('#,##0.00'); // sueldo
    // Fechas si vienen como YYYY-MM-DD: puedes dejar texto o aplicar formato de fecha si conviertes a serial Excel

    // Bordes fila (opcional)
    $sheet->getStyle("A{$row}:L{$row}")->applyFromArray($headerBorder);

    $row++;
}

// ===== Nombre del archivo =====
$fecha   = date('Ymd_His');
$nombreF = "NoDocentes_{$empresa}_CC{$id_ccosto}_{$fecha}.xlsx";

// ===== Descargar =====
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="'.$nombreF.'"');
header('Cache-Control: max-age=0');

$writer = PHPExcel_IOFactory::createWriter($excel, 'Excel2007');
$writer->save('php://output');
exit;
