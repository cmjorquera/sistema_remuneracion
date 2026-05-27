<?php
session_start();
require_once("../class/mysql.php");

if (isset($_POST['id_ccosto'])) {
    $id_ccosto = (int)$_POST['id_ccosto'];

    $db = new MySQL("personal", "", "");

    $sql = "SELECT c.id_contrato, c.nombre_contrato 
            FROM contrato c
            INNER JOIN contrato_ccosto cc ON c.id_contrato = cc.id_contrato
            WHERE cc.id_ccosto = '$id_ccosto' AND c.eliminado = 0
            ORDER BY c.nombre_contrato ASC";

    $resultado = $db->consulta($sql);

    if ($db->num_rows($resultado) > 0) {
        echo '<option value="">-- Selecciona un contrato --</option>';
        while ($row = $db->fetch_array($resultado)) {
            $id_contrato = (int)$row['id_contrato'];
            $nombre_contrato = htmlspecialchars($row['nombre_contrato'], ENT_QUOTES | ENT_HTML5, 'ISO-8859-1');
            echo "<option value=\"$id_contrato\">$nombre_contrato</option>";
        }
    } else {
        echo '<option value="">No hay contratos disponibles</option>';
    }

    $db->LimpiarConsulta();
    $db->CerrarConexion();
} else {
    echo '<option value="">Centro de costo no v��lido</option>';
}
?>
