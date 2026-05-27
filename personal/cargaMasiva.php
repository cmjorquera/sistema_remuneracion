<?php
require 'vendor/autoload.php';
use PhpOffice\PhpSpreadsheet\IOFactory;

include 'mysql.php'; // tu clase MySQL

$inputFileName = 'Resumen colegios para Carga Masiva.xlsx';
$spreadsheet = IOFactory::load($inputFileName);
$sheet = $spreadsheet->getSheetByName('CLA'); 
$data = $sheet->toArray(null, true, true, true);

$db = new MySQL();

foreach ($data as $rowIndex => $row) {
    if ($rowIndex == 1) continue; // encabezados

    $rut     = trim($row['A']); // Rut
    $nombre  = trim($row['B']); // Nombre
    $asig1   = trim($row['C']); // Depto 1
    $asig2   = trim($row['D']); // Depto 2
    $asig3   = trim($row['E']); // Depto 3
    $profJ   = trim($row['F']); // Profesor Jefe (x)
    $jefeD   = trim($row['G']); // Jefe Depto (x)
    $coord   = trim($row['H']); // Coordinador (x)
    $tipoC   = trim($row['I']); // Tipo Coordinador
    $ciclo   = trim($row['J']); // Ciclo

    // buscar funcionario
    $sql = "SELECT id_funcionario FROM funcionario WHERE run = '$rut'";
    $res = $db->consulta($sql);

    if ($db->num_rows($res) > 0) {
        $id_funcionario = $db->fetch_array($res)['id_funcionario'];
    } else {
        $db->consulta("INSERT INTO funcionario (run, nombre, ape_paterno, ape_materno) 
                       VALUES ('$rut', '$nombre', '', '')");
        $id_funcionario = $db->insert_id();
    }

    // traducir asignaturas
    function getDeptoId($sigla, $db) {
        if (empty($sigla)) return "NULL";
        $sql = "SELECT id FROM departamentos WHERE nombre_corto LIKE '$sigla%'";
        $res = $db->consulta($sql);
        return ($db->num_rows($res) > 0) ? $db->fetch_array($res)['id'] : "NULL";
    }
    $id_asig1 = getDeptoId($asig1, $db);
    $id_asig2 = getDeptoId($asig2, $db);
    $id_asig3 = getDeptoId($asig3, $db);

    // mapeo de SI/NO
    $profJefeVal = ($profJ == "x" || $profJ == "X") ? 1 : 0;
    $jefeDeptoVal = ($jefeD == "x" || $jefeD == "X") ? 1 : 0;
    $coordVal = ($coord == "x" || $coord == "X") ? 1 : 0;

    // tipo coordinador
    if (strcasecmp($tipoC, "Académico") == 0) $tipoCoordVal = 1;
    elseif (strcasecmp($tipoC, "Formación") == 0) $tipoCoordVal = 2;
    else $tipoCoordVal = "NULL";

    // ciclo
    if ($ciclo == "1er C") $cicloVal = 2;
    elseif ($ciclo == "2do C") $cicloVal = 3;
    elseif ($ciclo == "3er C") $cicloVal = 4;
    else $cicloVal = "NULL";

    // insertar en clasificacion_docente
    $sqlInsert = "
        INSERT INTO clasificacion_docente 
        (id_funcionario, id_colegio, ano, prof_jefe, jefe_departamento, coordinador, id_tipo_coordinador, id_nivel_educativo, asignatura_1, asignatura_2, asignatura_3) 
        VALUES ($id_funcionario, 9, 2025, $profJefeVal, $jefeDeptoVal, $coordVal, $tipoCoordVal, $cicloVal, $id_asig1, $id_asig2, $id_asig3)
        ON DUPLICATE KEY UPDATE 
          prof_jefe = VALUES(prof_jefe),
          jefe_departamento = VALUES(jefe_departamento),
          coordinador = VALUES(coordinador),
          id_tipo_coordinador = VALUES(id_tipo_coordinador),
          id_nivel_educativo = VALUES(id_nivel_educativo),
          asignatura_1 = VALUES(asignatura_1),
          asignatura_2 = VALUES(asignatura_2),
          asignatura_3 = VALUES(asignatura_3)";
    $db->consulta($sqlInsert);
}

echo "✅ Carga de pestaña CLA completada";
