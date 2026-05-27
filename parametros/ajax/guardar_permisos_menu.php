<?php
session_start();

if (!isset($_SESSION['id_usuario'])) {
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode(['ok' => false, 'mensaje' => 'Sesión no iniciada.']);
    exit;
}

header('Content-Type: application/json; charset=UTF-8');
require_once '../../class/mysql.php';
require_once '../menu_permiso_helper.php';

function pm_responder_guardado(bool $ok, string $msg): void {
    echo json_encode(['ok' => $ok, 'mensaje' => $msg]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') pm_responder_guardado(false, 'Método no permitido.');

$id_usuario        = isset($_POST['id_usuario'])        ? (int)$_POST['id_usuario']              : 0;
$menu_h            = isset($_POST['menu_h'])            ? (array)$_POST['menu_h']                : [];
$menu_v            = isset($_POST['menu_v'])            ? (array)$_POST['menu_v']                : [];
$menu_v_preservar  = isset($_POST['menu_v_preservar'])  ? (array)$_POST['menu_v_preservar']      : [];

$db           = new MySQL('personal', '', '');
$menu_v_arbol = pm_obtener_menu_v_arbol($db);
$menu_v_rows  = pm_flatten_menu_v_rows($menu_v_arbol);

$usuario = pm_obtener_usuario_por_id($db, $id_usuario);
if (!$usuario) { $db->CerrarConexion(); pm_responder_guardado(false, 'El usuario seleccionado no existe.'); }

pm_guardar_menu_h_usuario($db, $id_usuario, $menu_h);
pm_guardar_menu_v_usuario($db, $id_usuario, $menu_v, $menu_v_rows);
$db->CerrarConexion();
pm_responder_guardado(true, 'Los menús y permisos del usuario fueron actualizados correctamente.');
