<?php
// ===== Mostrar errores mientras desarrollas =====
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);

// ===== Conexión a la BD =====
session_start();
require(__DIR__ . "/../class/mysql.php");
require(__DIR__ . '/../class/funciones.php');
require(__DIR__ . '/../class/persona.php');

$funcion = new funciones();
$db  = new MySQL("personal", "", "");
if (!$db) { die("ERROR: No se pudo crear conexión a BD 'personal'."); }

// ===== PHPExcel =====
require_once __DIR__ . '/../excel/Classes/PHPExcel.php';
require_once __DIR__ . '/../excel/Classes/PHPExcel/Cell.php';
require_once __DIR__ . '/../excel/Classes/PHPExcel/Cell/DataValidation.php';
require_once __DIR__ . '/../excel/Classes/PHPExcel/NamedRange.php';
require_once __DIR__ . '/../excel/Classes/PHPExcel/Style/Alignment.php';
require_once __DIR__ . '/../excel/Classes/PHPExcel/Style/Fill.php';
require_once __DIR__ . '/../excel/Classes/PHPExcel/Style/Border.php';
require_once __DIR__ . '/../excel/Classes/PHPExcel/Shared/Date.php';
require_once __DIR__ . '/../excel/Classes/PHPExcel/Worksheet.php';
require_once __DIR__ . '/../excel/Classes/PHPExcel/Worksheet/Drawing.php';


// ===== Parámetros =====
$id_colegio = isset($_SESSION['id_colegio']) ? (int)$_SESSION['id_colegio'] : 0;
$vigente    = 'si';
$id_ccosto  = isset($_GET['id_ccosto'])   ? (int)$_GET['id_ccosto'] : 0;
$ano        = (int) date('Y');

$flt_run         = isset($_GET['run'])         ? trim($_GET['run'])         : '';
$flt_ape_pat     = isset($_GET['ape_paterno']) ? trim($_GET['ape_paterno']) : '';
$flt_ape_mat     = isset($_GET['ape_materno']) ? trim($_GET['ape_materno']) : '';
$flt_nombre      = isset($_GET['nombre'])      ? trim($_GET['nombre'])      : '';

// Convierte una hora en formato HH:MM:SS a horas decimales.
function toDecimalHours($time) {
  if ($time === null || $time === '') return 0.0;
  if (is_numeric($time)) return (float)$time;
  $parts = explode(':', trim($time));
  $h = isset($parts[0]) ? (int)$parts[0] : 0;
  $m = isset($parts[1]) ? (int)$parts[1] : 0;
  $s = isset($parts[2]) ? (int)$parts[2] : 0;
  return $h + ($m/60.0) + ($s/3600.0);
}

// Divide dos valores evitando errores cuando el denominador es cero.
function safe_div($num, $den, $default = 0.0) {
  $den = (float)$den;
  if (abs($den) < 1e-9) return $default;
  return (float)$num / $den;
}

// Normaliza valores numericos que pueden venir con coma decimal desde la BD o Excel.
function excel_num($value) {
  if ($value === null || $value === '') return 0.0;
  return (float)str_replace(',', '.', (string)$value);
}

// Escribe una celda numerica; si corresponde, muestra cero como "--" en rojo.
function setNumCell($sheet, $coord, $value, $zeroAsDash = true) {
  if ($zeroAsDash && abs((float)$value) < 1e-9) {
    $sheet->setCellValueExplicit($coord, '--', PHPExcel_Cell_DataType::TYPE_STRING);
    $sheet->getStyle($coord)->getFont()->getColor()->setARGB('FFFF0000');
  } else {
    $sheet->setCellValue($coord, (float)$value);
  }
}

// Decide el valor de perfeccionamiento martes: prioriza lo guardado, si existe, y si no usa la base del colegio.
function resolvePerfeccionamientoMartesExport($valorGuardado, $valorBase) {
  if ($valorGuardado !== null && trim((string)$valorGuardado) !== '') {
    return excel_num($valorGuardado);
  }

  return (float)$valorBase;
}

// Obtiene desde la BD el valor base de perfeccionamiento martes para el colegio y ano indicados.
function getPerfeccionamientoMartesBase($db, $idColegio, $ano) {
  $idColegio = (int)$idColegio;
  $ano = (int)$ano;
  if ($idColegio <= 0 || $ano <= 0) return 0.0;
  $sql = "
    SELECT valor_perfeccionamiento_martes
    FROM calculo_perfeccionamiento_martes
    WHERE id_colegio = $idColegio
      AND ano = $ano
    LIMIT 1
  ";
  $rs = $db->consulta($sql);
  if ($rs && $db->num_rows($rs) > 0) {
    $row = $db->fetch_array($rs);
    return excel_num(isset($row['valor_perfeccionamiento_martes']) ? $row['valor_perfeccionamiento_martes'] : 0);
  }
  return 0.0;
}

// Convierte un valor tipo booleano/entero a la etiqueta SI o NO usada en el Excel.
function boolToSiNo($value) {
  return ((int)$value === 1) ? 'SI' : 'NO';
}

// Agrega validacion de lista SI/NO a una columna del rango de datos.
function applyYesNoValidation($sheet, $column, $startRow, $endRow) {
  for ($row = $startRow; $row <= $endRow; $row++) {
    $validation = $sheet->getCell("{$column}{$row}")->getDataValidation();
    $validation->setType(PHPExcel_Cell_DataValidation::TYPE_LIST);
    $validation->setErrorStyle(PHPExcel_Cell_DataValidation::STYLE_STOP);
    $validation->setAllowBlank(false);
    $validation->setShowInputMessage(true);
    $validation->setShowErrorMessage(true);
    $validation->setShowDropDown(true);
    $validation->setErrorTitle('Valor invalido');
    $validation->setError('Selecciona SI o NO.');
    $validation->setPromptTitle('Seleccion');
    $validation->setPrompt('Elige SI o NO de la lista.');
    $validation->setFormula1('"SI,NO"');
  }
}

// Lee el catalogo de departamentos para alimentar las listas desplegables del Excel.
function getDepartmentNames($db) {
  $items = [];
  $sql = "SELECT nombre_corto FROM departamentos WHERE nombre_corto IS NOT NULL AND nombre_corto <> '' ORDER BY nombre_corto ASC";
  $rs = $db->consulta($sql);
  if ($rs) {
    while ($row = $db->fetch_array($rs)) {
      $items[] = $row['nombre_corto'];
    }
  }
  return array_values(array_unique($items));
}

// Ejecuta una consulta simple de catalogo y devuelve valores unicos de un campo.
function getSimpleCatalogValues($db, $sql, $field) {
  $items = [];
  $rs = $db->consulta($sql);
  if ($rs) {
    while ($row = $db->fetch_array($rs)) {
      if (!empty($row[$field])) {
        $items[] = $row[$field];
      }
    }
  }
  return array_values(array_unique($items));
}


// obtiene las cabezetras de cada tabla 
function obtenerCabecerasDistribucion($mysql) {

    $cabeceras = [];

    $sql = "
        SELECT 
            id,
            nombre,
            titulo,
            descripcion,
            orden,
            CASE 
                WHEN grupo IS NULL OR TRIM(grupo) = '' OR TRIM(grupo) = '.' THEN ''
                WHEN TRIM(grupo) = 'CLASIFICACION_PROFESOR' THEN 'CLASIFICACION_DOCENTE'
                ELSE TRIM(grupo)
            END AS grupo
        FROM cabeceras_distribucion
        WHERE 
            grupo IS NULL
            OR TRIM(grupo) IN (
                '',
                '.',
                'CLASIFICACION_PROFESOR',
                'CLASIFICACION_DOCENTE',
                'HORAS_LECTIVAS',
                'HORAS_NO_LECTIVAS',
                'HORAS_TECNICO_PEDAGOGICAS',
                'OTRAS_NO_DOCENTES',
                'TOTAL_HORAS'
            )
        ORDER BY 
            CASE 
                WHEN grupo IS NULL OR TRIM(grupo) = '' OR TRIM(grupo) = '.' THEN 1
                WHEN TRIM(grupo) IN ('CLASIFICACION_PROFESOR', 'CLASIFICACION_DOCENTE') THEN 2
                WHEN TRIM(grupo) = 'HORAS_LECTIVAS' THEN 3
                WHEN TRIM(grupo) = 'HORAS_NO_LECTIVAS' THEN 4
                WHEN TRIM(grupo) = 'HORAS_TECNICO_PEDAGOGICAS' THEN 5
                WHEN TRIM(grupo) = 'OTRAS_NO_DOCENTES' THEN 6
                WHEN TRIM(grupo) = 'TOTAL_HORAS' THEN 7
                ELSE 99
            END,
            orden ASC,
            id ASC
    ";

    $res = $mysql->consulta($sql);

    while ($row = $mysql->fetch_array($res)) {

        $grupo = trim((string)$row['grupo']);

        $cabeceras[] = [
            'id'          => (int)$row['id'],
            'nombre'      => $row['nombre'],
            'titulo'      => $row['titulo'],
            'descripcion' => $row['descripcion'],
            'orden'       => (int)$row['orden'],
            'grupo'       => $grupo,
            'grupo_nombre'=> nombreGrupoCabecera($grupo)
        ];
    }

    return $cabeceras;
}
function nombreGrupoCabecera($grupo) {

    $grupo = trim((string)$grupo);

    // grupo vacío = identificación
    if ($grupo == '') return 'IDENTIFICACIÓN';

    $map = [
        'CLASIFICACION_DOCENTE'      => 'CLASIFICACIÓN DOCENTE',
        'HORAS_LECTIVAS'             => 'HORAS LECTIVAS',
        'HORAS_NO_LECTIVAS'          => 'HORAS NO LECTIVAS',
        'HORAS_TECNICO_PEDAGOGICAS'  => 'HORAS TÉCNICO PEDAGÓGICAS',
        'OTRAS_NO_DOCENTES'          => 'OTRAS NO DOCENTES',
        'TOTAL_HORAS'                => 'TOTAL HORAS'
    ];

    return isset($map[$grupo])
        ? $map[$grupo]
        : str_replace('_',' ',$grupo);
}


function colorGrupoCabecera($grupo){

    $grupo = trim((string)$grupo);

    $map = [

        '' => [
            'bg'=>'FF404040',
            'fg'=>'FFFFFFFF'
        ],

        'CLASIFICACION_DOCENTE' => [
            'bg'=>'FF004E8C',
            'fg'=>'FFFFFFFF'
        ],

        'HORAS_LECTIVAS' => [
            'bg'=>'FF2E75B6',
            'fg'=>'FFFFFFFF'
        ],

        'HORAS_NO_LECTIVAS' => [
            'bg'=>'FF70AD47',
            'fg'=>'FFFFFFFF'
        ],

        'HORAS_TECNICO_PEDAGOGICAS' => [
            'bg'=>'FF8064A2',
            'fg'=>'FFFFFFFF'
        ],

        'OTRAS_NO_DOCENTES' => [
            'bg'=>'FF7F7F7F',
            'fg'=>'FFFFFFFF'
        ],

        'TOTAL_HORAS' => [
            'bg'=>'FFF1B864',
            'fg'=>'FFFFFFFF'
        ]
    ];

    return isset($map[$grupo])
        ? $map[$grupo]
        : ['bg'=>'FF004E8C','fg'=>'FFFFFFFF'];
}

// Agrega validacion de lista usando un rango nombrado de la hoja oculta "listas".
function applyNamedListValidation($sheet, $column, $startRow, $endRow, $namedRange) {
  for ($row = $startRow; $row <= $endRow; $row++) {
    $validation = $sheet->getCell("{$column}{$row}")->getDataValidation();
    $validation->setType(PHPExcel_Cell_DataValidation::TYPE_LIST);
    $validation->setErrorStyle(PHPExcel_Cell_DataValidation::STYLE_STOP);
    $validation->setAllowBlank(true);
    $validation->setShowInputMessage(true);
    $validation->setShowErrorMessage(true);
    $validation->setShowDropDown(true);
    $validation->setErrorTitle('Valor invalido');
    $validation->setError('Selecciona un valor de la lista.');
    $validation->setPromptTitle('Seleccion');
    $validation->setPrompt('Elige un valor desde el catalogo.');
    $validation->setFormula1('=' . $namedRange);
  }
}

// Aplica color de fondo y negrita opcional a una columna completa dentro del rango de datos.
function aplicarColorColumnaCompleta($sheet, $columna, $filaInicio, $filaFin, $argbColor, $bold = true) {
  if ($filaFin < $filaInicio) return;
  $sheet->getStyle("{$columna}{$filaInicio}:{$columna}{$filaFin}")->applyFromArray([
    'fill' => [
      'type'  => PHPExcel_Style_Fill::FILL_SOLID,
      'color' => ['argb' => $argbColor]
    ],
    'font' => [
      'bold' => $bold
    ]
  ]);
}

// Helper para letras de columna
function col($i){ return PHPExcel_Cell::stringFromColumnIndex($i); }

if ($id_colegio <= 0) { die("ERROR: Falta parámetro id_colegio válido."); }

// ===== Obtener nombre del colegio =====
$nom_colegio = 'SIN NOMBRE';
$db2 = new MySQL("personal", "", "");
if ($db2) {
    $sqlColegio = "SELECT nom_colegio FROM colegio WHERE id_colegio = {$id_colegio} LIMIT 1";
    if ($resCol = $db2->consulta($sqlColegio)) {
        if ($datCol = $db2->fetch_array($resCol)) {
            if (!empty($datCol['nom_colegio'])) { $nom_colegio = $datCol['nom_colegio']; }
        }
    }
}

// ===== Consulta principal =====
$sql = "
SELECT 
    f.run,
    f.nombre,
    f.ape_paterno,
    f.ape_materno,
    COALESCE(f.es_provisorio, 0) AS es_provisorio_funcionario,

    cd.asignatura_1,
    cd.asignatura_2,
    cd.asignatura_3,
    cd.electivo_depto,
    cd.prof_jefe,
    cd.jefe_departamento,
    cd.coordinador,
    tc.nombre AS tipo_coordinador,
    ne.nom_nivel_educativo AS ciclo,
    cd.horas_total,

    d1.nombre_corto AS nom_asig1,
    d2.nombre_corto AS nom_asig2,
    d3.nombre_corto AS nom_asig3,
    d4.nombre_corto AS nom_electivo,

    hld.hl_asig1,
    hld.hl_asig2,
    hld.hl_asig3,
    hld.hl_electiva,
    hld.hl_acomp_coach,
    hld.hl_form_asamblea,
    hld.hl_turno_lectura AS hl_turno_lectura,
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
    hnl.descripcion_otras,
    hnl.total AS hnl_total,
    
    htp.coordinacion,
    htp.jefe_departamento   AS htp_jefe_departamento,
    htp.encargado_utp,
    htp.otras_horas         AS htp_otras_horas,
    htp.descripcion_otras   AS htp_desc_otras,
    htp.total               AS htp_total,

    ond.horas           AS ond_horas,
    ond.descripcion     AS ond_desc,

    bfa.htotal,
    
    cct.sueldo

FROM funcionario f
INNER JOIN funcionario_colegio fc 
    ON f.id_funcionario = fc.id_funcionario
LEFT JOIN funcionario_contrato cct
      ON cct.id_funcionario = f.id_funcionario
    AND cct.id_colegio     = fc.id_colegio   
LEFT JOIN ccosto cc
      ON cc.id_ccosto = cct.id_ccosto
LEFT JOIN clasificacion_docente cd 
    ON cd.id_funcionario = f.id_funcionario 
   AND cd.id_colegio    = fc.id_colegio
   AND cd.ano           = {$ano}
LEFT JOIN horas_lectivas_docente hld
    ON hld.id_funcionario = f.id_funcionario
   AND hld.id_colegio     = fc.id_colegio
   AND hld.ano            = {$ano}
LEFT JOIN horas_no_lectivas_docente hnl
  ON hnl.id_funcionario = f.id_funcionario
 AND hnl.id_colegio    = fc.id_colegio
 AND hnl.ano           = {$ano}
LEFT JOIN horas_tecnico_pedagogicas_docente htp
  ON htp.id_funcionario = f.id_funcionario
 AND htp.id_colegio     = fc.id_colegio
 AND htp.ano            = {$ano}
LEFT JOIN horas_no_docentes_docente ond
  ON ond.id_funcionario = f.id_funcionario
 AND ond.id_colegio    = fc.id_colegio
 AND ond.ano           = {$ano}
LEFT JOIN funcionario_anexo bfa
    ON bfa.id_funcionario = f.id_funcionario
   AND bfa.id_colegio     = fc.id_colegio
   AND bfa.ano            = {$ano}
LEFT JOIN departamentos     d1 ON cd.asignatura_1   = d1.id
LEFT JOIN departamentos     d2 ON cd.asignatura_2   = d2.id
LEFT JOIN departamentos     d3 ON cd.asignatura_3   = d3.id
LEFT JOIN departamentos     d4 ON cd.electivo_depto = d4.id
LEFT JOIN tipo_coordinador  tc ON cd.id_tipo_coordinador = tc.id
LEFT JOIN nivel_educativo   ne ON cd.id_nivel_educativo  = ne.id_nivel_educativo

WHERE fc.id_colegio = {$id_colegio}
  AND (fc.vigente = '{$vigente}' OR COALESCE(fc.es_provisorio, 0) = 1)
  AND cd.id_funcionario IS NOT NULL
";
if ($id_ccosto > 0) {
    $sql .= " AND cct.id_ccosto = {$id_ccosto}";
}
$sql .= "
ORDER BY
    CASE
        WHEN COALESCE(f.es_provisorio, 0) = 1
          OR f.run LIKE 'PRO_%'
          OR f.run REGEXP '^P[0-9]'
          OR UPPER(TRIM(f.ape_paterno)) = 'NN'
          OR UPPER(TRIM(f.nombre)) = 'DOCENTE NN'
        THEN 1 ELSE 0
    END ASC,
    TRIM(f.ape_paterno) ASC,
    TRIM(f.ape_materno) ASC,
    TRIM(f.nombre) ASC
";

$rs = $db->consulta($sql);

// ===== Crear Excel =====
$excel = new PHPExcel();
$excel->getProperties()
    ->setCreator("Sistema de Personal SEDUC")
    ->setLastModifiedBy("Sistema de Personal SEDUC")
    ->setTitle("Distribución de Horas - " . $nom_colegio)
    ->setSubject("Exportación Distribución de Horas")
    ->setCategory("Exportaciones");

$sheet = $excel->setActiveSheetIndex(0);
$sheet->setTitle('funcionarios');

// ===== Listas para validaciones =====
$departmentNames = getDepartmentNames($db);
$tipoCoordinadorNames = getSimpleCatalogValues(
    $db,
    "SELECT nombre FROM tipo_coordinador WHERE nombre IS NOT NULL AND nombre <> '' ORDER BY orden ASC, nombre ASC",
    'nombre'
);
$nivelEducativoNames = getSimpleCatalogValues(
    $db,
    "SELECT nom_nivel_educativo FROM nivel_educativo WHERE nom_nivel_educativo IS NOT NULL AND nom_nivel_educativo <> '' ORDER BY nom_nivel_educativo ASC",
    'nom_nivel_educativo'
);

if (!empty($departmentNames) || !empty($tipoCoordinadorNames) || !empty($nivelEducativoNames)) {
    $listSheet = $excel->createSheet();
    $listSheet->setTitle('listas');

    foreach ($departmentNames as $index => $departmentName) {
        $listSheet->setCellValue('A' . ($index + 1), $departmentName);
    }
    foreach ($tipoCoordinadorNames as $index => $tipoCoordinadorName) {
        $listSheet->setCellValue('B' . ($index + 1), $tipoCoordinadorName);
    }
    foreach ($nivelEducativoNames as $index => $nivelEducativoName) {
        $listSheet->setCellValue('C' . ($index + 1), $nivelEducativoName);
    }

    if (!empty($departmentNames)) {
        $lastDepartmentRow = count($departmentNames);
        $excel->addNamedRange(new PHPExcel_NamedRange('DepartamentosLista', $listSheet, '$A$1:$A$' . $lastDepartmentRow));
    }
    if (!empty($tipoCoordinadorNames)) {
        $lastTipoCoordinadorRow = count($tipoCoordinadorNames);
        $excel->addNamedRange(new PHPExcel_NamedRange('TipoCoordinadorLista', $listSheet, '$B$1:$B$' . $lastTipoCoordinadorRow));
    }
    if (!empty($nivelEducativoNames)) {
        $lastNivelEducativoRow = count($nivelEducativoNames);
        $excel->addNamedRange(new PHPExcel_NamedRange('NivelEducativoLista', $listSheet, '$C$1:$C$' . $lastNivelEducativoRow));
    }
    $listSheet->setSheetState(PHPExcel_Worksheet::SHEETSTATE_HIDDEN);
    $excel->setActiveSheetIndex(0);
}

// ===== Usuario que descarga =====
$usuarioDescarga = isset($_SESSION['nombre']) ? $_SESSION['nombre'] :
    (isset($_SESSION['nombre_usuario']) ? $_SESSION['nombre_usuario'] :
    (isset($_SESSION['usuario']) ? $_SESSION['usuario'] :
    ('Usuario ID ' . (isset($_SESSION['id_usuario']) ? (int)$_SESSION['id_usuario'] : 0))));

// ============================================================
// ENCABEZADO — solo texto, sin colores, sin logo, sin sello de agua
// Encabezado superior visible en el bloque izquierdo del reporte
// ============================================================

// Mantiene el título junto a la metadata de generación, no centrado en toda la tabla.
$lastColHeader = 'C';

// Fila 1 — título del sistema
$sheet->getRowDimension(1)->setRowHeight(22);
$sheet->getColumnDimension('A')->setWidth(14);
$sheet->mergeCells("A1:{$lastColHeader}1");
$sheet->setCellValue('A1', 'SISTEMA SEDUC  ·  DISTRIBUCIÓN DE HORAS  ' . $ano);
$sheet->getStyle('A1')->applyFromArray([
    'font'      => ['bold' => true, 'size' => 11, 'name' => 'Calibri', 'color' => ['argb' => 'FF000000']],
    'alignment' => ['horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_CENTER,
                    'vertical'   => PHPExcel_Style_Alignment::VERTICAL_CENTER],
    'borders'   => ['outline' => ['style' => PHPExcel_Style_Border::BORDER_THIN, 'color' => ['argb' => 'FFAAAAAA']]],
]);

// Fila 2 — nombre del colegio
$sheet->getRowDimension(2)->setRowHeight(20);
$sheet->mergeCells("A2:{$lastColHeader}2");
$sheet->setCellValue('A2', mb_strtoupper($nom_colegio, 'UTF-8'));
$sheet->getStyle('A2')->applyFromArray([
    'font'      => ['bold' => true, 'size' => 11, 'name' => 'Calibri', 'color' => ['argb' => 'FF000000']],
    'alignment' => ['horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_CENTER,
                    'vertical'   => PHPExcel_Style_Alignment::VERTICAL_CENTER],
    'borders'   => ['outline' => ['style' => PHPExcel_Style_Border::BORDER_THIN, 'color' => ['argb' => 'FFAAAAAA']]],
]);

// Fila 3 — fecha de generación
$sheet->getRowDimension(3)->setRowHeight(18);
$sheet->mergeCells("A3:{$lastColHeader}3");
$sheet->setCellValue('A3', 'Generado: ' . date('d-m-Y H:i'));
$sheet->getStyle('A3')->applyFromArray([
    'font'      => ['bold' => true, 'size' => 11, 'name' => 'Calibri', 'color' => ['argb' => 'FF000000']],
    'alignment' => ['horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_LEFT,
                    'vertical'   => PHPExcel_Style_Alignment::VERTICAL_CENTER],
    'borders'   => ['outline' => ['style' => PHPExcel_Style_Border::BORDER_THIN, 'color' => ['argb' => 'FFAAAAAA']]],
]);

// Fila 4 — usuario que descarga
$sheet->getRowDimension(4)->setRowHeight(14);
$sheet->mergeCells("A4:{$lastColHeader}4");
$sheet->setCellValue('A4', 'Descargado por: ' . $usuarioDescarga);
$sheet->getStyle('A4')->applyFromArray([
    'font'      => ['bold' => true, 'size' => 11, 'name' => 'Calibri', 'color' => ['argb' => 'FF000000']],
    'alignment' => ['horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_LEFT,
                    'vertical'   => PHPExcel_Style_Alignment::VERTICAL_CENTER],
    'borders'   => ['outline' => ['style' => PHPExcel_Style_Border::BORDER_THIN, 'color' => ['argb' => 'FFAAAAAA']]],
]);

// Fila 5: fila vacía separadora (mínima)
$sheet->getRowDimension(5)->setRowHeight(4);



// ============================================================
// CABECERAS DE COLUMNAS DINÁMICAS DESDE cabeceras_distribucion
// Fila 6: Grupo de origen
// Fila 7: Título de columna
// ============================================================

$headers = obtenerCabecerasDistribucion($db);

// Mapa título => columna. Esto permite que el origen sea dinámico sin romper la carga de datos.
$colTitulo = [];
foreach ($headers as $i => $header) {
    $colTitulo[$header['titulo']] = col($i);
}

// Helper local para obtener columna por título de cabecera.
$getCol = function($titulo) use ($colTitulo) {
    return isset($colTitulo[$titulo]) ? $colTitulo[$titulo] : null;
};

$setTextByTitle = function($sheet, $titulo, $fila, $valor, $explicit = false) use ($getCol) {
    $c = $getCol($titulo);
    if ($c === null) return;
    if ($explicit) {
        $sheet->setCellValueExplicit("{$c}{$fila}", $valor, PHPExcel_Cell_DataType::TYPE_STRING);
    } else {
        $sheet->setCellValue("{$c}{$fila}", $valor);
    }
};

$setNumByTitle = function($sheet, $titulo, $fila, $valor, $zeroAsDash = true) use ($getCol) {
    $c = $getCol($titulo);
    if ($c === null) return;
    setNumCell($sheet, "{$c}{$fila}", $valor, $zeroAsDash);
};

// Mapa de colores por nombre de columna.
$colorMapHeaders = [
    'Horas Totales'                              => ['bg' => 'FFF4C7A1', 'fg' => 'FF7B3F00'],
    'Total Horas Lectivas'                       => ['bg' => 'FFB7E1CD', 'fg' => 'FF1A4D2E'],
    'Planificación'                              => ['bg' => 'FFEAD7A4', 'fg' => 'FF5A3E00'],
    'Jefatura de Curso'                          => ['bg' => 'FFEAD7A4', 'fg' => 'FF5A3E00'],
    'Tutoría'                                    => ['bg' => 'FFEAD7A4', 'fg' => 'FF5A3E00'],
    'Hra. Form. / asamblea'                      => ['bg' => 'FFEAD7A4', 'fg' => 'FF5A3E00'],
    'Perfecc. - Martes'                          => ['bg' => 'FFEAD7A4', 'fg' => 'FF5A3E00'],
    'Total Horas No Lectivas'                    => ['bg' => 'FFD9E1F2', 'fg' => 'FF1F3864'],
    'Total Hrs. téc. pedagógicas'                => ['bg' => 'FFFFE699', 'fg' => 'FF7F6000'],
    'Total Horas No docentes'                    => ['bg' => 'FFD9D9D9', 'fg' => 'FF404040'],
    'Total hrs. distribuidas'                    => ['bg' => 'FFB4C6E7', 'fg' => 'FF1F3864'],
    'Diferencia con HT'                          => ['bg' => 'FFB4C6E7', 'fg' => 'FF1F3864'],
];

$filaGrupo = 6;
$filaEnc   = 7;
$filaDatos = 8;
$lastColTabla = col(count($headers) - 1);

// --- Fila de grupos: une columnas consecutivas del mismo origen ---
$inicioGrupo = 0;
$grupoActual = isset($headers[0]['grupo']) ? $headers[0]['grupo'] : '';
for ($i = 0; $i <= count($headers); $i++) {
    $grupoEval = ($i < count($headers) && isset($headers[$i]['grupo'])) ? $headers[$i]['grupo'] : '__FIN__';
    if ($grupoEval !== $grupoActual) {
        $cIni = col($inicioGrupo);
        $cFin = col($i - 1);
        if ($cIni !== $cFin) {
            $sheet->mergeCells("{$cIni}{$filaGrupo}:{$cFin}{$filaGrupo}");
        }
        $sheet->setCellValue("{$cIni}{$filaGrupo}", nombreGrupoCabecera($grupoActual));
        $sheet->getStyle("{$cIni}{$filaGrupo}:{$cFin}{$filaGrupo}")->applyFromArray([
            'font'      => ['bold' => true, 'size' => 11, 'color' => ['argb' => 'FF000000'], 'name' => 'Calibri'],
            'alignment' => ['horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_CENTER,
                            'vertical'   => PHPExcel_Style_Alignment::VERTICAL_CENTER,
                            'wrap'       => true],
            'borders'   => [
                'bottom' => ['style' => PHPExcel_Style_Border::BORDER_MEDIUM, 'color' => ['argb' => 'FF1F3864']]
            ],
        ]);
        $inicioGrupo = $i;
        $grupoActual = $grupoEval;
    }
}
$sheet->getRowDimension($filaGrupo)->setRowHeight(20);

// --- Dibujar cabeceras de columnas ---
for ($i = 0; $i < count($headers); $i++) {
    $c      = col($i);
    $titulo = $headers[$i]['titulo'];

    $sheet->setCellValue("{$c}{$filaEnc}", $titulo);

    if (isset($colorMapHeaders[$titulo])) {
        $bgColor = $colorMapHeaders[$titulo]['bg'];
        $fgColor = $colorMapHeaders[$titulo]['fg'];
    } else {
        $bgColor = 'FFFFFFFF';
        $fgColor = 'FF1A1A1A';
    }

    $rotacion = ($titulo === 'Rut' || $titulo === 'Nombre') ? 0 : 90;

    $sheet->getStyle("{$c}{$filaEnc}")->applyFromArray([
        'font'      => ['bold' => true, 'size' => 11, 'color' => ['argb' => $fgColor], 'name' => 'Calibri'],
        'fill'      => ['type' => PHPExcel_Style_Fill::FILL_SOLID, 'color' => ['argb' => $bgColor]],
        'alignment' => ['horizontal'  => PHPExcel_Style_Alignment::HORIZONTAL_CENTER,
                        'vertical'    => PHPExcel_Style_Alignment::VERTICAL_CENTER,
                        'wrap'        => true,
                        'rotation'    => $rotacion],
        'borders'   => ['allborders' => ['style' => PHPExcel_Style_Border::BORDER_THIN,
                                         'color' => ['argb' => 'FFCCCCCC']]],
    ]);

    if ($titulo === 'Rut')                            { $sheet->getColumnDimension($c)->setWidth(14); }
    elseif ($titulo === 'Nombre')                     { $sheet->getColumnDimension($c)->setWidth(30); }
    elseif (strpos($titulo, 'Descripción') !== false) { $sheet->getColumnDimension($c)->setWidth(38); }
    else                                              { $sheet->getColumnDimension($c)->setWidth(6.5); }
}
$sheet->getRowDimension($filaEnc)->setRowHeight(150);

// Autofiltro y freeze en cabecera de columnas
$lastCol = $lastColTabla;
$sheet->setAutoFilter("A{$filaEnc}:{$lastColTabla}{$filaEnc}");
$sheet->freezePane("C{$filaDatos}");

// ============================================================
// DATOS
// ============================================================
$fila = $filaDatos;
$perfeccionamientoMartesBase = getPerfeccionamientoMartesBase($db, $id_colegio, $ano);
$filasProvisorias = [];

while ($row = $db->fetch_array($rs)) {
    $runFuncionario = isset($row['run']) ? trim((string)$row['run']) : '';
    $apePaternoFuncionario = isset($row['ape_paterno']) ? trim((string)$row['ape_paterno']) : '';
    $nombreFuncionario = isset($row['nombre']) ? trim((string)$row['nombre']) : '';
    $esProvisorioFuncionario = !empty($row['es_provisorio_funcionario'])
        || preg_match('/^(PRO_|P[0-9])/i', $runFuncionario)
        || strtoupper($apePaternoFuncionario) === 'NN'
        || strtoupper($nombreFuncionario) === 'DOCENTE NN';
    if ($esProvisorioFuncionario) {
        $filasProvisorias[] = $fila;
    }

    $perfeccionamientoMartes = resolvePerfeccionamientoMartesExport(
        isset($row['perfeccionamiento_martes']) ? $row['perfeccionamiento_martes'] : null,
        $perfeccionamientoMartesBase
    );

    $hnlTotal = excel_num($row['planificacion'])
        + excel_num($row['jefatura_curso'])
        + excel_num($row['tutoria'])
        + $perfeccionamientoMartes
        + excel_num($row['academia_contrato'])
        + excel_num($row['extra_programaticas'])
        + excel_num($row['laboratorio'])
        + excel_num($row['encargado_epc'])
        + excel_num($row['turno_almuerzo'])
        + excel_num($row['turno_patio'])
        + excel_num($row['turno_entrada_salida'])
        + excel_num($row['otras_horas']);

    // Identificación
    $setNumByTitle($sheet, 'N°', $fila, $fila - $filaDatos + 1, false);
    $setTextByTitle($sheet, 'Rut', $fila, $row['run'], true);
    $nombre = strtoupper(trim($row['ape_paterno'] . " " . $row['ape_materno'] . " " . $row['nombre']));
    $setTextByTitle($sheet, 'Nombre', $fila, $nombre);

    // Clasificación
    $setTextByTitle($sheet, 'Asignatura / Depto 1', $fila, $row['nom_asig1']);
    $setTextByTitle($sheet, 'Asignatura / Depto 2', $fila, $row['nom_asig2']);
    $setTextByTitle($sheet, 'Asignatura / Depto 3', $fila, $row['nom_asig3']);
    $setTextByTitle($sheet, 'Electivo (Depto)', $fila, $row['nom_electivo']);
    $setTextByTitle($sheet, 'Profesor Jefe', $fila, boolToSiNo($row['prof_jefe']));
    $setTextByTitle($sheet, 'Jefe Depto.', $fila, boolToSiNo($row['jefe_departamento']));
    $setTextByTitle($sheet, 'Coordinador', $fila, boolToSiNo($row['coordinador']));
    $setTextByTitle($sheet, 'Tipo Coordinador', $fila, $row['tipo_coordinador']);
    $setTextByTitle($sheet, 'Ciclo', $fila, $row['ciclo']);

    // Contrato / total clasificación
    $setNumByTitle($sheet, 'Horas Totales', $fila, (float)$row['horas_total']);

    // Horas Lectivas
    $setNumByTitle($sheet, 'Horas Lectivas asigna 1', $fila, (float)$row['hl_asig1']);
    $setNumByTitle($sheet, 'Horas Lectivas asigna 2', $fila, (float)$row['hl_asig2']);
    $setNumByTitle($sheet, 'Horas Lectivas asigna 3', $fila, (float)$row['hl_asig3']);
    $setNumByTitle($sheet, 'Horas Lectivas Electivos', $fila, (float)$row['hl_electiva']);
    $setNumByTitle($sheet, 'Hra. Form. / asamblea', $fila, (float)$row['hl_form_asamblea']);
    $setNumByTitle($sheet, 'Horas Acompañamiento / Co-teacher', $fila, (float)$row['hl_acomp_coach']);
    $setNumByTitle($sheet, 'Turno de Lectura', $fila, (float)$row['hl_turno_lectura']);
    $setNumByTitle($sheet, 'Total Horas Lectivas', $fila, (float)$row['hl_total']);

    // Horas No Lectivas
    $setNumByTitle($sheet, 'Planificación', $fila, (float)$row['planificacion']);
    $setNumByTitle($sheet, 'Jefatura de Curso', $fila, (float)$row['jefatura_curso']);
    $setNumByTitle($sheet, 'Tutoría', $fila, (float)$row['tutoria']);
    $setNumByTitle($sheet, 'Perfecc. - Martes', $fila, (float)$perfeccionamientoMartes, false);
    $setNumByTitle($sheet, 'Academia (sólo hrs. en contrato)', $fila, (float)$row['academia_contrato']);
    $setNumByTitle($sheet, 'Extraprogramáticas (Entrenam./Coro, otros)', $fila, (float)$row['extra_programaticas']);
    $setNumByTitle($sheet, 'Laboratorio', $fila, (float)$row['laboratorio']);
    $setNumByTitle($sheet, 'Encargado(a) EPC', $fila, (float)$row['encargado_epc']);
    $setNumByTitle($sheet, 'Turno de almuerzo', $fila, (float)$row['turno_almuerzo']);
    $setNumByTitle($sheet, 'Turno de patio', $fila, (float)$row['turno_patio']);
    $setNumByTitle($sheet, 'T. entrada - salida', $fila, (float)$row['turno_entrada_salida']);
    $setNumByTitle($sheet, 'Otras HNL', $fila, (float)$row['otras_horas']);
    $setTextByTitle($sheet, 'Descripción de otras HNL', $fila, $row['descripcion_otras']);
    $setNumByTitle($sheet, 'Total Horas No Lectivas', $fila, (float)$hnlTotal);

    // Horas Técnico Pedagógicas
    $setNumByTitle($sheet, 'Coordinación', $fila, (float)$row['coordinacion']);
    $setNumByTitle($sheet, 'J. Depto.', $fila, (float)$row['htp_jefe_departamento']);
    $setNumByTitle($sheet, 'Encargado(a) UTP', $fila, (float)$row['encargado_utp']);
    $setNumByTitle($sheet, 'Otras Hrs. técnico pedagógicas', $fila, (float)$row['htp_otras_horas']);
    $setTextByTitle($sheet, 'Descripción de otras HTP', $fila, $row['htp_desc_otras']);
    $setNumByTitle($sheet, 'Total Hrs. téc. pedagógicas', $fila, (float)$row['htp_total']);

    // Horas No Docentes
    $setNumByTitle($sheet, 'Otras No docentes', $fila, (float)$row['ond_horas']);
    $setTextByTitle($sheet, 'Descripción Hrs. no docentes', $fila, $row['ond_desc']);
    $setNumByTitle($sheet, 'Total Horas No docentes', $fila, (float)$row['ond_horas']);

    // Resumen
    $hl  = (float)$row['hl_total'];
    $hnl = (float)$hnlTotal;
    $htp = (float)$row['htp_total'];
    $ond = (float)$row['ond_horas'];
    $sumaTodasHoras = $hl + $hnl + $htp + $ond;
    $setNumByTitle($sheet, 'Total hrs. distribuidas', $fila, $sumaTodasHoras);

    $horasDistribuidas = (float)$row['horas_total'];
    $diferencia = $horasDistribuidas - $sumaTodasHoras;
    $setNumByTitle($sheet, 'Diferencia con HT', $fila, (float)$diferencia);

    // Cronológicas — comentadas, no se muestran datos (columnas AT:AZ ocultas)
    /*
    setNumCell($sheet, "AT{$fila}", (float)$row['htotal']);

    $atotall = $hl * 40 / 60;
    setNumCell($sheet, "AU{$fila}", (float)$atotall);

    $btotall = $htp * 40 / 60;
    setNumCell($sheet, "AV{$fila}", (float)$btotall);

    $ctota = $ond * 0.666666666666667;
    setNumCell($sheet, "AW{$fila}", (float)$ctota);

    $dtotal = (float)$row['htotal'] - $atotall - $btotall - $ctota;
    setNumCell($sheet, "AX{$fila}", (float)$dtotal);

    $denominador = $atotall + $dtotal;
    $resultadoHL  = ($denominador > 0) ? $atotall / $denominador : 0;
    $resultadoHNL = ($denominador > 0) ? $dtotal  / $denominador : 0;
    setNumCell($sheet, "AY{$fila}", $resultadoHL);
    setNumCell($sheet, "AZ{$fila}", $resultadoHNL);
    */

    // Formatos numéricos
    $sheet->getStyle("L{$fila}:T{$fila}")->getNumberFormat()->setFormatCode('#,##0.00');
    $sheet->getStyle("U{$fila}:AH{$fila}")->getNumberFormat()->setFormatCode('#,##0.00');
    $sheet->getStyle("AI{$fila}:AN{$fila}")->getNumberFormat()->setFormatCode('#,##0.00');
    $sheet->getStyle("AO{$fila}")->getNumberFormat()->setFormatCode('#,##0.00');
    $sheet->getStyle("AQ{$fila}:AS{$fila}")->getNumberFormat()->setFormatCode('#,##0.00');

    // Wrap text en descripciones
    $sheet->getStyle("AG{$fila}")->getAlignment()->setWrapText(true);
    $sheet->getStyle("AM{$fila}")->getAlignment()->setWrapText(true);
    $sheet->getStyle("AP{$fila}")->getAlignment()->setWrapText(true);

    // Alineación datos
    $sheet->getStyle("A{$fila}:B{$fila}")->getAlignment()
          ->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_LEFT)
          ->setVertical(PHPExcel_Style_Alignment::VERTICAL_CENTER);
    $sheet->getStyle("C{$fila}:{$lastColTabla}{$fila}")->getAlignment()
          ->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_CENTER)
          ->setVertical(PHPExcel_Style_Alignment::VERTICAL_CENTER);

    // Fila de altura uniforme
    $sheet->getRowDimension($fila)->setRowHeight(18);

    // Color alternado por fila (zebra)
    $bgFila = ($fila % 2 === 0) ? 'FFF2F7FB' : 'FFFFFFFF';
    $sheet->getStyle("A{$fila}:{$lastColTabla}{$fila}")->applyFromArray([
        'fill' => ['type' => PHPExcel_Style_Fill::FILL_SOLID, 'color' => ['argb' => $bgFila]],
    ]);

    $fila++;
}

// ============================================================
// COLORES DE COLUMNAS CALCULADAS (desde encabezado hasta último dato)
// ============================================================
$coloresColumnasPorTitulo = [
    'Horas Totales'                              => ['bg' => 'FFF4C7A1', 'bold' => true],
    'Total Horas Lectivas'                       => ['bg' => 'FFB7E1CD', 'bold' => true],
    'Hra. Form. / asamblea'                      => ['bg' => 'FFEAD7A4', 'bold' => false],
    'Planificación'                              => ['bg' => 'FFEAD7A4', 'bold' => false],
    'Jefatura de Curso'                          => ['bg' => 'FFEAD7A4', 'bold' => false],
    'Tutoría'                                    => ['bg' => 'FFEAD7A4', 'bold' => false],
    'Perfecc. - Martes'                          => ['bg' => 'FFEAD7A4', 'bold' => false],
    'Total Horas No Lectivas'                    => ['bg' => 'FFD9E1F2', 'bold' => true],
    'Total Hrs. téc. pedagógicas'                => ['bg' => 'FFFFE699', 'bold' => true],
    'Total Horas No docentes'                    => ['bg' => 'FFD9D9D9', 'bold' => true],
    'Total hrs. distribuidas'                    => ['bg' => 'FFB4C6E7', 'bold' => true],
    'Diferencia con HT'                          => ['bg' => 'FFB4C6E7', 'bold' => true],
];

$coloresColumnas = [];
foreach ($coloresColumnasPorTitulo as $tituloColumna => $cfg) {
    $columna = $getCol($tituloColumna);
    if ($columna !== null) {
        $coloresColumnas[$columna] = $cfg;
    }
}

$lastRow = $fila - 1;
if ($lastRow >= $filaDatos) {
    foreach ($coloresColumnas as $columna => $cfg) {
        $sheet->getStyle("{$columna}{$filaDatos}:{$columna}{$lastRow}")->applyFromArray([
            'fill' => ['type' => PHPExcel_Style_Fill::FILL_SOLID, 'color' => ['argb' => $cfg['bg']]],
            'font' => ['bold' => $cfg['bold']],
        ]);
    }

    foreach ($filasProvisorias as $filaProvisoria) {
        $sheet->getStyle("A{$filaProvisoria}:{$lastColTabla}{$filaProvisoria}")->applyFromArray([
            'fill' => [
                'type' => PHPExcel_Style_Fill::FILL_SOLID,
                'color' => ['argb' => 'FFFFF3E4']
            ],
            'borders' => [
                'top' => ['style' => PHPExcel_Style_Border::BORDER_THIN, 'color' => ['argb' => 'FFEFB373']],
                'bottom' => ['style' => PHPExcel_Style_Border::BORDER_THIN, 'color' => ['argb' => 'FFEFB373']]
            ]
        ]);

        $sheet->getStyle("A{$filaProvisoria}")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['argb' => 'FF8A4B10']],
            'borders' => [
                'left' => ['style' => PHPExcel_Style_Border::BORDER_THICK, 'color' => ['argb' => 'FFDE7F22']]
            ]
        ]);
        $sheet->getStyle("B{$filaProvisoria}")->getFont()->setBold(true);
        $colHorasTotales = $getCol('Horas Totales');
        if ($colHorasTotales !== null) {
        $sheet->getStyle("{$colHorasTotales}{$filaProvisoria}")->applyFromArray([
            'fill' => ['type' => PHPExcel_Style_Fill::FILL_SOLID, 'color' => ['argb' => 'FFE89B6A']],
            'font' => ['bold' => true, 'color' => ['argb' => 'FF1F2937']]
        ]);
        }

        foreach (['Total Horas Lectivas', 'Total Horas No Lectivas', 'Total Hrs. téc. pedagógicas', 'Total Horas No docentes'] as $tituloTotalProvisoria) {
            $columnaTotalProvisoria = $getCol($tituloTotalProvisoria);
            if ($columnaTotalProvisoria === null) continue;
            $sheet->getStyle("{$columnaTotalProvisoria}{$filaProvisoria}")->applyFromArray([
                'fill' => ['type' => PHPExcel_Style_Fill::FILL_SOLID, 'color' => ['argb' => 'FF004E8C']],
                'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']]
            ]);
        }
    }
}

// ============================================================
// BORDES GENERALES DE LA TABLA
// ============================================================
if ($lastRow >= $filaDatos) {
    $sheet->getStyle("A{$filaEnc}:{$lastColTabla}{$lastRow}")->applyFromArray([
        'borders' => [
            'allborders' => ['style' => PHPExcel_Style_Border::BORDER_THIN,   'color' => ['argb' => 'FFCCCCCC']],
            'outline'    => ['style' => PHPExcel_Style_Border::BORDER_MEDIUM, 'color' => ['argb' => 'FF1F3864']],
        ]
    ]);
}

// ============================================================
// VALIDACIONES DE LISTA
// ============================================================
if ($lastRow >= $filaDatos) {
    if (!empty($departmentNames)) {
        foreach (['Asignatura / Depto 1', 'Asignatura / Depto 2', 'Asignatura / Depto 3', 'Electivo (Depto)'] as $tituloDepto) {
            $colDepto = $getCol($tituloDepto);
            if ($colDepto !== null) {
                applyNamedListValidation($sheet, $colDepto, $filaDatos, $lastRow, 'DepartamentosLista');
            }
        }
    }

    if (!empty($tipoCoordinadorNames)) {
        $colTipoCoordinador = $getCol('Tipo Coordinador');
        if ($colTipoCoordinador !== null) {
            applyNamedListValidation($sheet, $colTipoCoordinador, $filaDatos, $lastRow, 'TipoCoordinadorLista');
        }
    }

    if (!empty($nivelEducativoNames)) {
        $colCiclo = $getCol('Ciclo');
        if ($colCiclo !== null) {
            applyNamedListValidation($sheet, $colCiclo, $filaDatos, $lastRow, 'NivelEducativoLista');
        }
    }

    foreach (['Profesor Jefe', 'Jefe Depto.', 'Coordinador'] as $tituloSiNo) {
        $colSiNo = $getCol($tituloSiNo);
        if ($colSiNo !== null) {
            applyYesNoValidation($sheet, $colSiNo, $filaDatos, $lastRow);
        }
    }
}

// ============================================================
// PIE DE PÁGINA
// ============================================================
$sheet->getHeaderFooter()->setOddHeader(
    '&C&"Calibri,Bold"&12SEDUC — Distribución de Horas ' . $ano
);
$sheet->getHeaderFooter()->setOddFooter(
    '&L&"Calibri,Italic"&8Documento generado por Sistema Personal SEDUC' .
    '&C&"Calibri"&8Página &P de &N' .
    '&R&"Calibri,Italic"&8' . date('d-m-Y H:i')
);

// Configuración de página para impresión
$sheet->getPageSetup()->setOrientation(PHPExcel_Worksheet_PageSetup::ORIENTATION_LANDSCAPE);
$sheet->getPageSetup()->setPaperSize(PHPExcel_Worksheet_PageSetup::PAPERSIZE_A3);
$sheet->getPageSetup()->setFitToWidth(1);
$sheet->getPageSetup()->setFitToHeight(0);
$sheet->getPageSetup()->setRowsToRepeatAtTopByStartAndEnd(1, $filaEnc);

// ============================================================
// DESCARGAR ARCHIVO
// ============================================================
$fecha        = date('d-m-Y');
$vigentes     = "Vigentes";
$nombreLimpio = preg_replace('/[^A-Za-z0-9]/', '', $nom_colegio);
$filename     = "DistribucionHoras_{$nombreLimpio}_{$ano}_{$vigentes}_{$fecha}.xlsx";

header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: max-age=0');

if (ob_get_length()) {
    ob_end_clean();
}

$writer = PHPExcel_IOFactory::createWriter($excel, 'Excel2007');
$writer->save('php://output');
exit;
