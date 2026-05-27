<?php
session_start();
require("../class/mysql.php");
require('../class/funciones.php');
require('../class/persona.php');

$funcion = new funciones();
$db = new MySQL("personal", "", "");

// Sanitizar todas las variables del POST
foreach ($_POST as $nombre_campo => $valor) {
    $valor = str_replace("'", "''", $valor);
    $asignacion = "\$" . $nombre_campo . "='" . addslashes($valor) . "';";
    eval($asignacion);
}

// Validaciones mínimas de seguridad
if (!isset($id) || !isset($ccosto) || !isset($sueldo_cole) || !isset($sueldo) || !isset($obtenerContrato)) {
    echo "Error: Faltan datos obligatorios.";
    exit;
}

// Convertir valores numéricos y sanitizar
$id               = (int)$id;
$ccosto           = (int)$ccosto;
$cargo            = isset($cargo) ? (int)$cargo : 0;
$tcontrato        = isset($tcontrato) ? (int)$tcontrato : 0;
$fcontrato        = isset($fcontrato) ? (int)$fcontrato : 0;
$obtenerContrato  = (int)$obtenerContrato;
$sueldo_cole      = (int)str_replace(",", "", $sueldo_cole);
$sueldo           = (int)str_replace(",", "", $sueldo);
$art22            = isset($art22) ? $art22 : "no"; // Checkbox puede venir o no

// Manejar fechas nulas
$finicio   = !empty($finicio) ? $finicio : '0000-00-00';
$ffin      = !empty($ffin) ? $ffin : '0000-00-00';
$fingreso  = !empty($fingreso) ? $fingreso : '0000-00-00';
$ffirma    = !empty($ffirma) ? $ffirma : '0000-00-00';

// Buscar si el funcionario ya tiene un contrato
$sql_check = "SELECT 1 FROM funcionario_contrato WHERE id_funcionario = '$id' AND id_colegio = '".$_SESSION["id_colegio"]."'";
$consulta_check = $db->consulta($sql_check);

if ($db->num_rows($consulta_check) == 0) {
    // Insertar nuevo contrato
    $sql = "INSERT INTO funcionario_contrato 
        (id_funcionario, id_colegio, id_ccosto, id_cargo, fec_ingreso, fec_firma_contrato, fec_inicio_contrato, sueldo, articulo_22, bh_planta, id_contrato_tipo, fec_fin_contrato, id_contrato_formato, id_contrato, id_contrato_reemplazo, reemplazo) 
        VALUES 
        ('$id', '".$_SESSION["id_colegio"]."', '$ccosto', '$cargo', '$fingreso', '$ffirma', '$finicio', '$sueldo', '$art22', 'no', '$tcontrato', '$ffin', '$fcontrato', '$obtenerContrato', '0', '')";
} else {
    // Actualizar contrato existente
    $sql = "UPDATE funcionario_contrato SET 
        id_ccosto           = '$ccosto',
        id_cargo            = '$cargo',
        fec_ingreso         = '$fingreso',
        fec_firma_contrato  = '$ffirma',
        fec_inicio_contrato = '$finicio',
        sueldo              = '$sueldo',
        articulo_22         = '$art22',
        id_contrato_tipo    = '$tcontrato',
        fec_fin_contrato    = '$ffin',
        id_contrato_formato = '$fcontrato',
        id_contrato         = '$obtenerContrato'
        WHERE id_funcionario = '$id' AND id_colegio = '".$_SESSION["id_colegio"]."'";
}

// Ejecutar consulta
$bl = $db->consulta($sql);

// Responder
if ($bl) {
    echo "ok"; // muy importante para que JS entienda que fue exitoso
} else {
    echo "Error: No se pudo guardar el contrato.";
}

$db->LimpiarConsulta();
$db->CerrarConexion();
?>
