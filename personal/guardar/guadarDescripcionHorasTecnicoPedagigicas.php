<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();	
require("../../class/mysql.php");
$db = new MySQL("personal", "", "");

$id_funcionario = isset($_POST['id_funcionario']) ? intval($_POST['id_funcionario']) : 0;
$descripcion    = isset($_POST['descripcion']) ? trim($_POST['descripcion']) : '';
$ano            = isset($_POST['ano']) ? intval($_POST['ano']) : 0;
$id_colegio     = isset($_POST['id_colegio']) ? intval($_POST['id_colegio']) : 9;

if ($id_funcionario > 0 && $ano > 0 && $id_colegio > 0 && $descripcion != "") {

    $sql = "UPDATE funcionario_tpedagogica 
            SET detalle = '$descripcion' 
            WHERE id_funcionario = '$id_funcionario' 
              AND id_colegio = '$id_colegio' 
              AND ano = '$ano'";

    if ($db->consulta($sql)) {
        echo "OK";
    } else {
        echo "Error al guardar la descripci��n.<br>SQL: $sql";
    }
} else {
    echo "Datos incompletos.<br>Verificar: 
          *************** = $sql, 
        ";
}
