<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();

if (!isset($_SESSION['bd'])) {
    die("Falta base de datos en sesión.");
}

require("../../class/mysql.php");
$db = new MySQL("personal", "", "");

$id_funcionario = intval($_POST['id_funcionario'] ?? 0);
$id_colegio     = intval($_POST['id_colegio'] ?? 0);
$ano            = intval($_POST['ano'] ?? 0);
$tp1            = intval($_POST['tpedagogica01'] ?? 0);
$tp2            = intval($_POST['tpedagogica02'] ?? 0);
$tp3            = intval($_POST['tpedagogica03'] ?? 0);

if ($id_funcionario && $id_colegio && $ano) {
    $sql = "UPDATE funcionario_tpedagogica SET 
              tpedagogica01 = $tp1,
              tpedagogica02 = $tp2,
              tpedagogica03 = $tp3
            WHERE id_funcionario = $id_funcionario
              AND id_colegio = $id_colegio
              AND ano = $ano";

    //  Mostrar la consulta para depurar
    echo "<strong>SQL:</strong> " . $sql . "<br>";

    if ($db->consulta($sql)) {
        echo "OK";
    } else {
        echo "Error al actualizar las horas: " . $db->error();
    }
} else {
    echo "Faltan datos obligatorios.<br>";
    echo "id_funcionario: $id_funcionario<br>";
    echo "id_colegio: $id_colegio<br>";
    echo "ano: $ano<br>";
    echo "tp1: $tp1 | tp2: $tp2 | tp3: $tp3<br>";
}