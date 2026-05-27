<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
session_start();
require("../../class/mysql.php");

$db = new MySQL("personal", "", "");

$id         = intval($_POST['id'] ?? 0);
$ano        = intval($_POST['ano'] ?? 0);
$id_colegio = intval($_POST['id_colegio'] ?? 0);
$descripcion = trim($_POST['descripcion'] ?? '');

if ($id > 0 && $ano > 0 && $id_colegio > 0 && $descripcion !== '') {
    $descripcion = $db->real_escape_string($descripcion);

    $sql = "UPDATE funcionario_cargo_no_docente 
            SET descripcion = '$descripcion'
            WHERE id = '$id' AND id_colegio = '$id_colegio' AND ano = '$ano'";

    if ($db->consulta($sql)) {
        echo "OK";
    } else {
        echo "Error al guardar: " . $db->error();
    }
} else {
    echo "Faltan datos obligatorios.";
}
?>
