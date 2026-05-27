<?php
session_start();
require_once '../class/mysql.php';

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;

if ($id <= 0) {
    echo 'ID inválido.';
    exit;
}

$db  = new MySQL('personal', '', '');
$res = $db->consulta("UPDATE contrato SET eliminado = 'si' WHERE id_contrato = $id");

echo $res ? 'ok' : 'Error al eliminar el contrato.';
