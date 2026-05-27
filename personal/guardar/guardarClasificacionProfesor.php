<?php
session_start();
require("../class/mysql.php");
require('../class/funciones.php');
require('../class/persona.php'); 

$db = new MySQL("personal", "", "");

// Mostrar errores en desarrollo
ini_set('display_errors', 1);
error_reporting(E_ALL);

header('Content-Type: application/json; charset=utf-8');

try {
    // ===== Recibir datos POST =====
    $id_funcionario     = intval($_POST['id_funcionario'] ?? 0);
    $id_colegio         = intval($_POST['id_colegio'] ?? 0);
    $ano                = intval($_POST['ano'] ?? 0);
    $horas_total        = floatval($_POST['horas_total'] ?? 0);

    $prof_jefe          = isset($_POST['prof_jefe']) ? intval($_POST['prof_jefe']) : 0;
    $jefe_departamento  = isset($_POST['jefe_departamento']) ? intval($_POST['jefe_departamento']) : 0;
    $coordinador        = isset($_POST['coordinador']) ? intval($_POST['coordinador']) : 0;

    // Manejo de NULL seguro
    $id_tipo_coordinador = (isset($_POST['id_tipo_coordinador']) && $_POST['id_tipo_coordinador'] !== '') 
        ? intval($_POST['id_tipo_coordinador']) 
        : "NULL";

    $id_nivel_educativo = (isset($_POST['id_nivel_educativo']) && $_POST['id_nivel_educativo'] !== '') 
        ? intval($_POST['id_nivel_educativo']) 
        : "NULL";

    if ($id_funcionario === 0 || $id_colegio === 0 || $ano === 0) {
        throw new Exception("Datos obligatorios incompletos (funcionario, colegio, año).");
    }

    // ===== Query SQL =====
    $sql = "
        INSERT INTO clasificacion_docente
          (id_funcionario, id_colegio, ano, horas_total, prof_jefe, jefe_departamento, coordinador, id_tipo_coordinador, id_nivel_educativo, updated_at)
        VALUES
          ($id_funcionario, $id_colegio, $ano, $horas_total, $prof_jefe, $jefe_departamento, $coordinador,
           $id_tipo_coordinador, $id_nivel_educativo, NOW())
        ON DUPLICATE KEY UPDATE
          horas_total         = VALUES(horas_total),
          prof_jefe           = VALUES(prof_jefe),
          jefe_departamento   = VALUES(jefe_departamento),
          coordinador         = VALUES(coordinador),
          id_tipo_coordinador = VALUES(id_tipo_coordinador),
          id_nivel_educativo  = VALUES(id_nivel_educativo),
          updated_at          = NOW()
    ";
 echo $sql;
    $res = $db->consulta($sql);

    if ($res) {
        echo json_encode([
            "status" => "ok",
            "msg" => "Clasificación Docente guardada correctamente"
        ]);
    } else {
        throw new Exception("Error en la consulta SQL: " . $db->error());
    }

} catch (Exception $e) {
    echo json_encode([
        "status" => "error",
        "msg" => $e->getMessage()
    ]);
}
?>
