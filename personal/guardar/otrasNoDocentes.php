<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
require("../../class/mysql.php");

// Verificar sesión activa y base de datos
if (!isset($_SESSION['bd'])) {
    die("Falta base de datos en sesión.");
}

$db = new MySQL("personal", "", "");

// Validar datos base
$id_funcionario = intval($_POST['id_funcionario'] ?? 0);
$id_colegio     = intval($_POST['id_colegio'] ?? 0);
$ano            = intval($_POST['ano'] ?? 0);

if ($id_funcionario === 0 || $id_colegio === 0 || $ano === 0) {
    die("Datos incompletos.");
}

$contador = 1;
$actualizados = 0;

while (isset($_POST["cargo$contador"]) && isset($_POST["horas$contador"])) {
    $id_cargo = intval($_POST["cargo$contador"]);
    $horas    = intval($_POST["horas$contador"]);

    // Solo actualiza si hay cargo seleccionado (puedes quitar esta validación si quieres permitir "vacío")
    if ($id_cargo > 0 || $horas >= 0) {
        $sql = "UPDATE funcionario_cargo_no_docente SET 
                    id_cargo = $id_cargo,
                    ht = $horas
                WHERE id_funcionario = $id_funcionario
                  AND id_colegio = $id_colegio
                  AND ano = $ano
                  AND orden = $contador";

        if (!$db->consulta($sql)) {
            echo "Error al actualizar fila $contador: " . $db->error();
            exit;
        }

        $actualizados++;
    }

    $contador++;
}

echo "OK";
