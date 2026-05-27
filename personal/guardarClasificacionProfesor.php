<?php
session_start();

// Muestra errores en pantalla (��til mientras depuras)
ini_set('display_errors', 1);
error_reporting(E_ALL);
header('Content-Type: text/plain; charset=utf-8');

// --- includes (ruta relativa a /personal/guardarClasificacionProfesor.php) ---
$base = __DIR__ . '/../class';
$reqs = [$base.'/mysql.php', $base.'/funciones.php', $base.'/persona.php'];
foreach ($reqs as $f) {
  if (!file_exists($f)) {
    http_response_code(500);
    echo "ERROR include: no existe $f";
    exit;
  }
  require $f;
}

// // --- conexi��n ---
// if (empty($_SESSION['bd'])) {
//   http_response_code(500);
//   echo "ERROR: $_SESSION['bd'] no definida";
//   exit;
// }
$db = new MySQL("personal", "", "");

// --- datos POST ---
$id_funcionario     = isset($_POST['id_funcionario'])       ? (int)$_POST['id_funcionario'] : 0;
$id_colegio         = isset($_POST['id_colegio'])           ? (int)$_POST['id_colegio']     : 0;
$ano                = isset($_POST['ano'])                  ? (int)$_POST['ano']            : 0;
$horas_total        = isset($_POST['horas_total'])          ? (float)$_POST['horas_total']  : 0.0;

$prof_jefe          = isset($_POST['prof_jefe'])            ? (int)$_POST['prof_jefe']         : 0;
$jefe_departamento  = isset($_POST['jefe_departamento'])    ? (int)$_POST['jefe_departamento'] : 0;
$coordinador        = isset($_POST['coordinador'])          ? (int)$_POST['coordinador']       : 0;

$asignatura01        = isset($_POST['asignatura01'])        ? (int)$_POST['asignatura01']       : 0;
$asignatura02        = isset($_POST['asignatura02'])        ? (int)$_POST['asignatura02']       : 0;
$asignatura03        = isset($_POST['asignatura03'])        ? (int)$_POST['asignatura03']       : 0;
$electivoDepto       = isset($_POST['electivoDepartamento'])        ? (int)$_POST['electivoDepartamento']       : 0;


// echo $electivoDepto."</br>".$electivoDepto."<br>".$electivoDepto."**************";



// Nullables (si no vienen o vienen "": NULL; si vienen "0" los consideramos NULL tambi��n)
$id_tipo_coordinador = (isset($_POST['id_tipo_coordinador']) && $_POST['id_tipo_coordinador'] !== '' && $_POST['id_tipo_coordinador'] !== '0')
    ? (int)$_POST['id_tipo_coordinador'] : "NULL";
$id_nivel_educativo  = (isset($_POST['id_nivel_educativo'])  && $_POST['id_nivel_educativo']  !== '' && $_POST['id_nivel_educativo']  !== '0')
    ? (int)$_POST['id_nivel_educativo']  : "NULL";

// obligatorios
if ($id_funcionario === 0 || $id_colegio === 0 || $ano === 0) {
  http_response_code(400);
  echo "ERROR: faltan funcionario/colegio/a�0�9o";
  exit;
}

// --- SQL ---
// Tabla: clasificacion_docente
// Columnas (seg��n tu captura): id, id_funcionario, id_colegio, ano, horas_total, prof_jefe,
// jefe_departamento, coordinador, id_tipo_coordinador (NULL), id_nivel_educativo (NULL),
// created_at, updated_at
$sql = "
INSERT INTO clasificacion_docente
  (id_funcionario, id_colegio, ano, horas_total, prof_jefe, jefe_departamento, coordinador,
   id_tipo_coordinador, id_nivel_educativo,
   asignatura_1, asignatura_2, asignatura_3,electivo_depto,
   updated_at)
VALUES
  ($id_funcionario, $id_colegio, $ano, $horas_total, $prof_jefe, $jefe_departamento, $coordinador,
   $id_tipo_coordinador, $id_nivel_educativo,
   $asignatura01, $asignatura02, $asignatura03,$electivoDepto,
   NOW())
ON DUPLICATE KEY UPDATE
  horas_total         = VALUES(horas_total),
  prof_jefe           = VALUES(prof_jefe),
  jefe_departamento   = VALUES(jefe_departamento),
  coordinador         = VALUES(coordinador),
  id_tipo_coordinador = VALUES(id_tipo_coordinador),
  id_nivel_educativo  = VALUES(id_nivel_educativo),
  asignatura_1        = VALUES(asignatura_1),
  asignatura_2        = VALUES(asignatura_2),
  asignatura_3        = VALUES(asignatura_3),
  electivo_depto        = VALUES(electivo_depto),
  updated_at          = NOW();

";

// Ejecutar y reportar claramente cualquier error SQL
$res = $db->consulta($sql);
if (!$res) {
  http_response_code(500);
  echo "SQL ERROR: " . $db->error() . "\nSQL: " . $sql;
  exit;
}

echo "ok";
