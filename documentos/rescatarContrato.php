<?php
session_start();
require_once '../class/mysql.php';

$db = new MySQL('personal', '', '');

if (isset($_POST['id'])) {
    $id  = (int)$_POST['id'];
    $res = $db->consulta("SELECT id_contrato FROM contrato WHERE id_contrato = $id AND eliminado = 'no'");
    echo ($db->num_rows($res) > 0) ? 'ok' : 'Contrato no encontrado o eliminado.';
    exit;
}

if (isset($_POST['nombre'])) {
    $nombre = strtolower(trim((string)$_POST['nombre']));
    $res    = $db->consulta("SELECT nombre_contrato FROM contrato WHERE eliminado = 'no'");
    $lista  = [];
    while ($row = $db->fetch_array($res)) {
        $lista[] = strtolower(trim($row['nombre_contrato']));
    }
    echo in_array($nombre, $lista) ? 'duplicado' : 'disponible';
    exit;
}

echo 'Parámetros inválidos.';
