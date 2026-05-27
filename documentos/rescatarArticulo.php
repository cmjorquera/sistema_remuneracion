<?php
require_once '../class/mysql.php';

$nombre = isset($_POST['nombre']) ? trim((string)$_POST['nombre']) : '';
$id     = isset($_POST['id'])     ? (int)$_POST['id']              : 0;

$db  = new MySQL('personal', '', '');
$nom = $db->escape($nombre);
$res = $db->consulta("SELECT id_articulo FROM articulo WHERE nom_articulo = '$nom' LIMIT 1");

if ($row = $db->fetch_array($res)) {
    if ((int)$row['id_articulo'] !== $id) {
        echo 'existe';
    }
}
