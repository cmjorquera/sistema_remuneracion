<?php
session_start();
require_once '../class/mysql.php';

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;

if ($id <= 0) {
    echo 'ID inválido.';
    exit;
}

$db = new MySQL('personal', '', '');

$chk = $db->consulta("SELECT id_articulo FROM articulo WHERE id_articulo = $id");
if ($db->num_rows($chk) === 0) {
    echo 'El artículo no existe.';
    exit;
}

$db->borrar("DELETE FROM articulo_ccosto WHERE id_articulo = $id");
$resultado = $db->borrar("DELETE FROM articulo WHERE id_articulo = $id");

echo ($resultado == 0) ? 'ok' : 'Error al eliminar.';
