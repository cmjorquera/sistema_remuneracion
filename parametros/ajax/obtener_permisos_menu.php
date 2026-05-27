<?php
session_start();

if (!isset($_SESSION['id_usuario'])) {
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode(['ok' => false, 'mensaje' => 'Sesión no iniciada.', 'html' => '']);
    exit;
}

header('Content-Type: application/json; charset=UTF-8');
require_once '../../class/mysql.php';
require_once '../menu_permiso_helper.php';

function pm_responder(bool $ok, string $msg, string $html = ''): void {
    echo json_encode(['ok' => $ok, 'mensaje' => $msg, 'html' => $html]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') pm_responder(false, 'Método no permitido.');

$id_usuario = isset($_POST['id_usuario']) ? (int)$_POST['id_usuario'] : 0;

$db            = new MySQL('personal', '', '');
$menu_h_rows   = pm_obtener_menu_h($db);
$menu_v_arbol  = pm_obtener_menu_v_arbol($db);
$menu_v_rows   = pm_flatten_menu_v_rows($menu_v_arbol);
$permiso_ids   = pm_obtener_mapa_permiso_ids($db, $menu_v_rows);

$usuario = pm_obtener_usuario_por_id($db, $id_usuario);
if (!$usuario) { $db->CerrarConexion(); pm_responder(false, 'El usuario seleccionado no existe.'); }

$menu_h_sel    = pm_obtener_ids_menu_h_usuario($db, $id_usuario);
$estados_mv    = pm_obtener_estados_menu_v_usuario($db, $id_usuario, (int)$usuario['id_colegio'], $menu_v_rows, $permiso_ids);
$html          = pm_render_panel_permisos($menu_h_rows, $menu_v_arbol, $menu_h_sel, $estados_mv, 'usuario', ['alcance' => 'Usuario: ' . $usuario['nombre'], 'usuarios_afectados' => 1]);
$db->CerrarConexion();
pm_responder(true, 'Configuración cargada.', $html);
