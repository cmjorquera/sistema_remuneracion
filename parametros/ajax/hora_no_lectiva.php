<?php
session_start();

if (!isset($_SESSION['id_usuario'])) {
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode(['ok' => false, 'mensaje' => 'Sesión no iniciada.']);
    exit;
}

header('Content-Type: application/json; charset=UTF-8');
require_once '../../class/mysql.php';

function resp(bool $ok, string $msg): void {
    echo json_encode(['ok' => $ok, 'mensaje' => $msg]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') resp(false, 'Método no permitido.');

$accion = isset($_POST['accion']) ? trim($_POST['accion']) : '';
$id     = isset($_POST['id'])     ? (int)$_POST['id']     : 0;
$nombre = isset($_POST['nombre']) ? trim((string)$_POST['nombre']) : '';

$db = new MySQL('personal', '', '');

switch ($accion) {
    case 'agregar':
        if ($nombre === '') resp(false, 'El nombre es obligatorio.');
        $nombre_sql = $db->escape($nombre);
        $c = $db->consulta("SELECT id_hora_no_lectiva FROM hora_no_lectiva WHERE nom_hora_no_lectiva = '$nombre_sql' LIMIT 1");
        if ($db->num_rows($c) > 0) { $db->CerrarConexion(); resp(false, 'Ya existe un registro con ese nombre.'); }
        $db->LimpiarConsulta();
        $db->guardar("INSERT INTO hora_no_lectiva (nom_hora_no_lectiva) VALUES ('$nombre_sql')");
        $db->CerrarConexion();
        resp(true, 'Registro agregado correctamente.');
        break;

    case 'editar':
        if ($id <= 0) resp(false, 'ID inválido.');
        if ($nombre === '') resp(false, 'El nombre es obligatorio.');
        $nombre_sql = $db->escape($nombre);
        $db->guardar("UPDATE hora_no_lectiva SET nom_hora_no_lectiva = '$nombre_sql' WHERE id_hora_no_lectiva = '$id' LIMIT 1");
        $db->CerrarConexion();
        resp(true, 'Registro actualizado correctamente.');
        break;

    case 'borrar':
        if ($id <= 0) resp(false, 'ID inválido.');
        $db->guardar("DELETE FROM hora_no_lectiva WHERE id_hora_no_lectiva = '$id' LIMIT 1");
        $db->CerrarConexion();
        resp(true, 'Registro eliminado correctamente.');
        break;

    default:
        $db->CerrarConexion();
        resp(false, 'Acción desconocida.');
}
