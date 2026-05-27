<?php
session_start();

require_once __DIR__ . '/../../class/mysql.php';
require_once __DIR__ . '/../../PDF/PDF/fpdf.php';

$db = new MySQL('personal', '', '');

$idFuncionario = isset($_GET['id_funcionario']) ? (int)$_GET['id_funcionario'] : 0;
$idColegio = isset($_GET['id_colegio']) ? (int)$_GET['id_colegio'] : 0;
$ano = isset($_GET['ano']) ? (int)$_GET['ano'] : (int)date('Y');

if ($idFuncionario <= 0 || $idColegio <= 0 || $ano <= 0) {
    http_response_code(400);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'Parámetros incompletos.';
    exit;
}

$sql = "
SELECT
    f.run,
    CONCAT(TRIM(f.nombre), ' ', TRIM(f.ape_paterno), ' ', TRIM(f.ape_materno)) AS nombre_completo,
    cd.horas_total,
    COALESCE(NULLIF(TRIM(d1.nombre_corto), ''), d1.nombre, '') AS asignatura_1_nombre,
    COALESCE(NULLIF(TRIM(d2.nombre_corto), ''), d2.nombre, '') AS asignatura_2_nombre,
    COALESCE(NULLIF(TRIM(d3.nombre_corto), ''), d3.nombre, '') AS asignatura_3_nombre,
    COALESCE(NULLIF(TRIM(de.nombre_corto), ''), de.nombre, '') AS electivo_nombre,
    hld.hl_asig1,
    hld.hl_asig2,
    hld.hl_asig3,
    hld.hl_electiva,
    hld.hl_acomp_coach,
    hld.hl_form_asamblea,
    hld.hl_turno_lectura,
    hld.hl_total,
    hnl.planificacion,
    hnl.jefatura_curso,
    hnl.tutoria,
    hnl.perfeccionamiento_martes,
    hnl.academia_contrato,
    hnl.extra_programaticas,
    hnl.laboratorio,
    hnl.encargado_epc,
    hnl.turno_almuerzo,
    hnl.turno_patio,
    hnl.turno_entrada_salida,
    hnl.otras_horas,
    hnl.total AS hnl_total,
    htp.coordinacion,
    htp.jefe_departamento AS htp_jefe_departamento,
    htp.encargado_utp,
    htp.otras_horas AS htp_otras_horas,
    htp.total AS htp_total,
    ond.horas AS ond_horas,
    ond.descripcion AS ond_descripcion,
    ond.total_horas_no_docentes AS ond_total
FROM funcionario f
INNER JOIN funcionario_colegio fc
    ON fc.id_funcionario = f.id_funcionario
LEFT JOIN clasificacion_docente cd
    ON cd.id_funcionario = f.id_funcionario
   AND cd.id_colegio = fc.id_colegio
   AND cd.ano = $ano
LEFT JOIN departamentos d1
    ON d1.id = cd.asignatura_1
LEFT JOIN departamentos d2
    ON d2.id = cd.asignatura_2
LEFT JOIN departamentos d3
    ON d3.id = cd.asignatura_3
LEFT JOIN departamentos de
    ON de.id = cd.electivo_depto
LEFT JOIN horas_lectivas_docente hld
    ON hld.id_funcionario = f.id_funcionario
   AND hld.id_colegio = fc.id_colegio
   AND hld.ano = $ano
LEFT JOIN horas_no_lectivas_docente hnl
    ON hnl.id_funcionario = f.id_funcionario
   AND hnl.id_colegio = fc.id_colegio
   AND hnl.ano = $ano
LEFT JOIN horas_tecnico_pedagogicas_docente htp
    ON htp.id_funcionario = f.id_funcionario
   AND htp.id_colegio = fc.id_colegio
   AND htp.ano = $ano
LEFT JOIN horas_no_docentes_docente ond
    ON ond.id_funcionario = f.id_funcionario
   AND ond.id_colegio = fc.id_colegio
   AND ond.ano = $ano
WHERE f.id_funcionario = $idFuncionario
  AND fc.id_colegio = $idColegio
LIMIT 1
";

$rs = $db->consulta($sql);
$row = $rs ? $db->fetch_array($rs) : null;

if (!$row) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'No se encontró información del funcionario.';
    exit;
}

$nombre = trim((string)$row['nombre_completo']);
$rut = trim((string)$row['run']);
$nombreColegio = '';
$dbBase = new MySQL('base', '', '');
$rsColegio = $dbBase->consulta("SELECT nom_colegio FROM colegio WHERE id_colegio = $idColegio LIMIT 1");
$rowColegio = $rsColegio ? $dbBase->fetch_array($rsColegio) : null;
if ($rowColegio && isset($rowColegio['nom_colegio'])) {
    $nombreColegio = trim((string)$rowColegio['nom_colegio']);
}
$fechaDescarga = date('d-m-Y');
$ht = isset($row['horas_total']) ? (float)$row['horas_total'] : 0.0;
$hl = isset($row['hl_total']) ? (float)$row['hl_total'] : 0.0;
$hnl = isset($row['hnl_total']) ? (float)$row['hnl_total'] : 0.0;
$htp = isset($row['htp_total']) ? (float)$row['htp_total'] : 0.0;
$ond = isset($row['ond_total']) ? (float)$row['ond_total'] : 0.0;
$distribuidas = $hl + $hnl + $htp + $ond;
$diferencia = $ht - $distribuidas;
$estado = abs($diferencia) < 0.01
    ? 'Carga cuadrada'
    : ($diferencia > 0 ? 'Faltan horas por distribuir' : 'Sobran horas distribuidas');

function pdf_label_con_depto($base, $nombreDepto, $fallback)
{
    $nombreDepto = trim((string)$nombreDepto);
    if ($nombreDepto === '' || $nombreDepto === '---') {
        return $fallback;
    }

    return $base . ' - ' . $nombreDepto;
}

$detalleLectivas = array(
    array(pdf_label_con_depto('Horas Lectivas asigna 1', isset($row['asignatura_1_nombre']) ? $row['asignatura_1_nombre'] : '', 'Horas Lectivas asigna 1'), isset($row['hl_asig1']) ? $row['hl_asig1'] : 0),
    array(pdf_label_con_depto('Horas Lectivas asigna 2', isset($row['asignatura_2_nombre']) ? $row['asignatura_2_nombre'] : '', 'Horas Lectivas asigna 2'), isset($row['hl_asig2']) ? $row['hl_asig2'] : 0),
    array(pdf_label_con_depto('Horas Lectivas asigna 3', isset($row['asignatura_3_nombre']) ? $row['asignatura_3_nombre'] : '', 'Horas Lectivas asigna 3'), isset($row['hl_asig3']) ? $row['hl_asig3'] : 0),
    array(pdf_label_con_depto('Horas Lectivas Electivo', isset($row['electivo_nombre']) ? $row['electivo_nombre'] : '', 'Horas Lectivas Electivos'), isset($row['hl_electiva']) ? $row['hl_electiva'] : 0),
    array('Horas Acompañamiento / Co-teacher', isset($row['hl_acomp_coach']) ? $row['hl_acomp_coach'] : 0),
    array('Hra. Form. / asamblea', isset($row['hl_form_asamblea']) ? $row['hl_form_asamblea'] : 0),
    array('Turno lectura', isset($row['hl_turno_lectura']) ? $row['hl_turno_lectura'] : 0),
);

$detalleNoLectivas = array(
    array('Planificación', isset($row['planificacion']) ? $row['planificacion'] : 0),
    array('Jefatura curso', isset($row['jefatura_curso']) ? $row['jefatura_curso'] : 0),
    array('Tutoría', isset($row['tutoria']) ? $row['tutoria'] : 0),
    array('Perfeccionamiento martes', isset($row['perfeccionamiento_martes']) ? $row['perfeccionamiento_martes'] : 0),
    array('Academia contrato', isset($row['academia_contrato']) ? $row['academia_contrato'] : 0),
    array('Extra programáticas', isset($row['extra_programaticas']) ? $row['extra_programaticas'] : 0),
    array('Laboratorio', isset($row['laboratorio']) ? $row['laboratorio'] : 0),
    array('Encargado EPC', isset($row['encargado_epc']) ? $row['encargado_epc'] : 0),
    array('Turno almuerzo', isset($row['turno_almuerzo']) ? $row['turno_almuerzo'] : 0),
    array('Turno patio', isset($row['turno_patio']) ? $row['turno_patio'] : 0),
    array('Turno entrada/salida', isset($row['turno_entrada_salida']) ? $row['turno_entrada_salida'] : 0),
    array('Otras horas', isset($row['otras_horas']) ? $row['otras_horas'] : 0),
);

$detalleTecnico = array(
    array('Coordinación', isset($row['coordinacion']) ? $row['coordinacion'] : 0),
    array('Jefe departamento', isset($row['htp_jefe_departamento']) ? $row['htp_jefe_departamento'] : 0),
    array('Encargado UTP', isset($row['encargado_utp']) ? $row['encargado_utp'] : 0),
    array('Otras horas técnico-pedagógicas', isset($row['htp_otras_horas']) ? $row['htp_otras_horas'] : 0),
);

$descNoDocente = trim(isset($row['ond_descripcion']) ? (string)$row['ond_descripcion'] : '');
$detalleNoDocentes = array(
    array($descNoDocente !== '' ? $descNoDocente : 'Horas No Docentes', isset($row['ond_horas']) ? $row['ond_horas'] : $ond),
);

function pdf_text($txt)
{
    return utf8_decode((string)$txt);
}

function pdf_num($num)
{
    return number_format((float)$num, 2, ',', '.');
}

function pdf_float($value)
{
    if ($value === null || $value === '') {
        return 0.0;
    }
    return (float)$value;
}

function pdf_summary_row($pdf, $label, $value, $bold = false, $fill = false)
{
    $pdf->SetDrawColor(210, 222, 235);
    $pdf->SetFillColor($fill ? 247 : 255, $fill ? 251 : 255, $fill ? 255 : 255);
    $pdf->SetTextColor(0, 78, 140);
    $pdf->SetFont('Arial', $bold ? 'B' : '', $bold ? 10 : 9);
    $pdf->Cell(130, 7, pdf_text($label), 1, 0, 'L', $fill);
    $pdf->SetTextColor(25, 25, 25);
    $pdf->SetFont('Arial', $bold ? 'B' : '', $bold ? 10 : 9);
    $pdf->Cell(60, 7, pdf_text(pdf_num($value)), 1, 1, 'R', $fill);
}

function pdf_summary_section($pdf, $title, $items, $total)
{
    pdf_summary_row($pdf, $title, $total, true, true);

    foreach ($items as $item) {
        $value = pdf_float($item[1]);
        pdf_summary_row($pdf, '   ' . $item[0], $value, false, false);
    }

    if (count($items) === 0) {
        $pdf->SetDrawColor(210, 222, 235);
        $pdf->SetTextColor(90, 90, 90);
        $pdf->SetFont('Arial', '', 9);
        $pdf->Cell(190, 7, pdf_text('   Sin horas registradas en este bloque.'), 1, 1, 'L');
    }
}

function pdf_compact_row($pdf, $x, $w, $label, $value, $bold = false, $fill = false, $fillColor = null)
{
    $labelW = $w - 22;
    $pdf->SetX($x);
    $pdf->SetDrawColor(210, 222, 235);
    if ($fill && is_array($fillColor)) {
        $pdf->SetFillColor($fillColor[0], $fillColor[1], $fillColor[2]);
    } else {
        $pdf->SetFillColor($fill ? 247 : 255, $fill ? 251 : 255, $fill ? 255 : 255);
    }
    $pdf->SetTextColor(0, 78, 140);
    $pdf->SetFont('Arial', $bold ? 'B' : '', $bold ? 8.5 : 7.5);
    $pdf->Cell($labelW, 5.2, pdf_text($label), 1, 0, 'L', $fill);
    $pdf->SetTextColor(25, 25, 25);
    $pdf->SetFont('Arial', $bold ? 'B' : '', $bold ? 8.5 : 7.5);
    $pdf->Cell(22, 5.2, pdf_text(pdf_num($value)), 1, 1, 'R', $fill);
}

function pdf_compact_section($pdf, $x, $w, $title, $items, $total, $spaceAfter = 2.2, $headerColor = null)
{
    pdf_compact_row($pdf, $x, $w, $title, $total, true, true, $headerColor);

    foreach ($items as $item) {
        pdf_compact_row($pdf, $x, $w, '  ' . $item[0], $item[1], false, false);
    }

    if ($spaceAfter > 0) {
        $pdf->Ln($spaceAfter);
    }
}

class PiePDF extends FPDF
{
    public function Sector($xc, $yc, $r, $a, $b, $style = 'FD')
    {
        if ($a > $b) {
            $tmp = $a;
            $a = $b;
            $b = $tmp;
        }

        if ($a == $b) {
            return;
        }

        $op = ($style == 'F') ? 'f' : (($style == 'FD' || $style == 'DF') ? 'B' : 'S');
        $this->_out(sprintf('%.2F %.2F m', $xc * $this->k, ($this->h - $yc) * $this->k));

        $segmentStart = $a;
        $first = true;
        while ($segmentStart < $b) {
            $segmentEnd = min($segmentStart + 90, $b);
            $aRad = deg2rad($segmentStart);
            $bRad = deg2rad($segmentEnd);
            $d = $bRad - $aRad;
            $myArc = 4 / 3 * (1 - cos($d / 2)) / sin($d / 2) * $r;

            $x1 = $xc + $r * cos($aRad);
            $y1 = $yc - $r * sin($aRad);
            $x2 = $xc + $r * cos($bRad);
            $y2 = $yc - $r * sin($bRad);
            $x3 = $x1 - $myArc * sin($aRad);
            $y3 = $y1 - $myArc * cos($aRad);
            $x4 = $x2 + $myArc * sin($bRad);
            $y4 = $y2 + $myArc * cos($bRad);

            if ($first) {
                $this->_out(sprintf('%.2F %.2F l', $x1 * $this->k, ($this->h - $y1) * $this->k));
                $first = false;
            }
            $this->_out(sprintf(
                '%.2F %.2F %.2F %.2F %.2F %.2F c',
                $x3 * $this->k,
                ($this->h - $y3) * $this->k,
                $x4 * $this->k,
                ($this->h - $y4) * $this->k,
                $x2 * $this->k,
                ($this->h - $y2) * $this->k
            ));

            $segmentStart = $segmentEnd;
        }

        $this->_out(sprintf('%.2F %.2F l %s', $xc * $this->k, ($this->h - $yc) * $this->k, $op));
    }
}

function pdf_pie_chart($pdf, $xc, $yc, $r, $items)
{
    $total = 0.0;
    foreach ($items as $item) {
        $total += max(0, pdf_float($item['value']));
    }
    $zeroSliceAngle = 6;
    $positiveCount = 0;
    foreach ($items as $item) {
        if (pdf_float($item['value']) > 0) {
            $positiveCount++;
        }
    }
    $availableAngle = 360 - (($positiveCount < count($items)) ? ((count($items) - $positiveCount) * $zeroSliceAngle) : 0);

    $angle = 90;
    foreach ($items as $item) {
        $value = max(0, pdf_float($item['value']));
        $slice = ($value > 0 && $total > 0)
            ? (($value / $total) * $availableAngle)
            : $zeroSliceAngle;
        $start = $angle;
        $end = $angle - $slice;
        $mid = deg2rad(($start + $end) / 2);
        $color = $item['color'];

        $pdf->SetFillColor($color[0], $color[1], $color[2]);
        $pdf->SetDrawColor(255, 255, 255);
        $pdf->Sector($xc, $yc, $r, $end, $start, 'FD');

        $insideX = $xc + cos($mid) * ($r * 0.58);
        $insideY = $yc - sin($mid) * ($r * 0.58);
        $pdf->SetTextColor(255, 255, 255);
        $pdf->SetFont('Arial', 'B', 8);
        $valueText = pdf_text(pdf_num($value));
        $pdf->Text($insideX - ($pdf->GetStringWidth($valueText) / 2), $insideY + 1.5, $valueText);

        $lineX = $xc + cos($mid) * ($r + 2);
        $lineY = $yc - sin($mid) * ($r + 2);
        $labelX = $xc + cos($mid) * ($r + 12);
        $labelY = $yc - sin($mid) * ($r + 12);
        $pdf->SetDrawColor($color[0], $color[1], $color[2]);
        $pdf->Line($lineX, $lineY, $labelX, $labelY);
        $pdf->SetTextColor(30, 45, 60);
        $pdf->SetFont('Arial', '', 7.5);
        $labelText = pdf_text($item['label']);
        $labelWidth = $pdf->GetStringWidth($labelText);
        $pdf->Text($labelX + (cos($mid) >= 0 ? 1 : -$labelWidth - 2), $labelY + 1.5, $labelText);

        $angle = $end;
    }
}

$pdf = new PiePDF('P', 'mm', 'A4');
$pdf->SetTitle(pdf_text('Distribucion Horas Docentes'));
$pdf->SetAuthor(pdf_text('Sistema Presupuesto'));
$pdf->AddPage();

$pdf->SetFillColor(0, 78, 140);
$pdf->SetTextColor(255, 255, 255);
$pdf->SetFont('Arial', 'B', 16);
$pdf->Cell(190, 14, pdf_text('Distribucion Horas Docentes'), 0, 1, 'C', true);

$pdf->Ln(5);
$pdf->SetTextColor(65, 65, 65);
$pdf->SetFont('Arial', 'B', 15);
$pdf->Cell(190, 8, pdf_text($nombre), 0, 1, 'L');

$pdf->SetFont('Arial', '', 11);
$pdf->Cell(190, 6, pdf_text("RUT: {$rut}    Ano: {$ano}"), 0, 1, 'L');
$pdf->Cell(190, 6, pdf_text("Colegio: {$nombreColegio}"), 0, 1, 'L');
$pdf->Cell(190, 6, pdf_text("Fecha descarga: {$fechaDescarga}"), 0, 1, 'L');
$pdf->Ln(6);

$pdf->SetDrawColor(210, 222, 235);
$pdf->SetFillColor(247, 251, 255);
$pdf->SetTextColor(0, 78, 140);
$pdf->SetFont('Arial', 'B', 12);
$pdf->Cell(190, 10, pdf_text('Detalle resumen'), 1, 1, 'L', true);

pdf_compact_row($pdf, 10, 190, 'Horas Totales (HT)', $ht, true, false);

$topY = $pdf->GetY();
$leftX = 10;
$rightX = 106;
$colW = 94;
$colorLectivas = array(218, 232, 252);
$colorNoLectivas = array(226, 239, 230);
$colorNoDocentes = array(244, 226, 226);
$colorTecnico = array(239, 231, 250);

$pdf->SetY($topY);
pdf_compact_section($pdf, $leftX, $colW, 'Total Horas Lectivas', $detalleLectivas, $hl, 2.2, $colorLectivas);
pdf_compact_section($pdf, $leftX, $colW, 'Total Horas No Lectivas', $detalleNoLectivas, $hnl, 0, $colorNoLectivas);
$leftBottomY = $pdf->GetY();

$pdf->SetY($topY);
pdf_compact_section($pdf, $rightX, $colW, 'Total Horas No Docentes', $detalleNoDocentes, $ond, 2.2, $colorNoDocentes);
pdf_compact_section($pdf, $rightX, $colW, 'Total Hrs. Tec. Pedagogicas', $detalleTecnico, $htp, 0, $colorTecnico);
$rightBottomY = $pdf->GetY();

pdf_pie_chart($pdf, 159, max($rightBottomY + 25, 155), 24, array(
    array('label' => 'Lectivas', 'value' => $hl, 'color' => array(111, 168, 220)),
    array('label' => 'No Lectivas', 'value' => $hnl, 'color' => array(143, 188, 143)),
    array('label' => 'No Docentes', 'value' => $ond, 'color' => array(214, 148, 148)),
    array('label' => 'Tec. Pedagogicas', 'value' => $htp, 'color' => array(179, 157, 219)),
));

$pdf->SetY(max($leftBottomY, $rightBottomY) + 4);
pdf_compact_row($pdf, 10, 190, 'Total Hrs Distribuidas', $distribuidas, true, false);

$pdf->Ln(6);
$diffColor = array(185, 28, 28);
if (abs($diferencia) < 0.01) {
    $diffColor = array(22, 163, 74);
}

$pdf->SetFillColor($diffColor[0], $diffColor[1], $diffColor[2]);
$pdf->SetTextColor(255, 255, 255);
$pdf->SetFont('Arial', 'B', 12);
$pdf->Cell(130, 12, pdf_text('Diferencia con HT'), 0, 0, 'L', true);
$pdf->Cell(60, 12, pdf_text(pdf_num($diferencia)), 0, 1, 'R', true);

$pdf->Ln(4);
$pdf->SetTextColor(90, 90, 90);
$pdf->SetFont('Arial', '', 9);
$pdf->MultiCell(190, 5, pdf_text('Distribuidas = Lectivas + No Lectivas + Tecnico Pedagogicas + No Docentes'));
$pdf->Ln(2);

$pdf->SetTextColor(65, 65, 65);
$pdf->SetFont('Arial', 'B', 10);
$pdf->Cell(190, 7, pdf_text('Estado: ' . $estado), 0, 1, 'L');

$safeNombre = preg_replace('/[^A-Za-z0-9_-]+/', '_', $nombre);
if ($safeNombre === '') {
    $safeNombre = 'funcionario';
}

$pdf->Output('I', "resumen_horas_version3_{$safeNombre}_{$ano}.pdf");
exit;
