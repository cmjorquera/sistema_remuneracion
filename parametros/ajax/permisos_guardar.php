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
    echo json_encode(['ok' => $ok, 'mensaje' => $msg], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') resp(false, 'Método no permitido.');

$id_usuario   = isset($_POST['id_usuario'])   ? (int)$_POST['id_usuario']                         : 0;
$menu_h_act   = isset($_POST['menu_h'])       ? array_map('intval', (array)$_POST['menu_h'])       : [];
$menu_v_act   = isset($_POST['menu_v'])       ? array_map('intval', (array)$_POST['menu_v'])       : [];
$menu_v_todos = isset($_POST['menu_v_todos']) ? array_map('intval', (array)$_POST['menu_v_todos']) : [];

if ($id_usuario <= 0) resp(false, 'ID de usuario inválido.');

$db = new MySQL('personal', '', '');

$c = $db->consulta("SELECT id_usuario FROM usuario WHERE id_usuario = '$id_usuario' LIMIT 1");
if ($db->num_rows($c) === 0) { $db->LimpiarConsulta(); $db->CerrarConexion(); resp(false, 'Usuario no encontrado.'); }
$db->LimpiarConsulta();

/* 1. Guardar menu_h_usu (m01…m20) */
$set_parts = [];
$col_names = 'id_usuario';
$col_vals  = "'$id_usuario'";

for ($i = 1; $i <= 20; $i++) {
    $campo  = 'm' . str_pad((string)$i, 2, '0', STR_PAD_LEFT);
    $val    = in_array($i, $menu_h_act) ? 1 : 0;
    $set_parts[] = "$campo = $val";
    $col_names  .= ", $campo";
    $col_vals   .= ", $val";
}

$c2 = $db->consulta("SELECT id_usuario FROM menu_h_usu WHERE id_usuario = '$id_usuario' LIMIT 1");
$existe_mhu = $db->num_rows($c2) > 0;
$db->LimpiarConsulta();

if ($existe_mhu) {
    $db->guardar("UPDATE menu_h_usu SET " . implode(', ', $set_parts) . " WHERE id_usuario = '$id_usuario' LIMIT 1");
} else {
    $db->guardar("INSERT INTO menu_h_usu ($col_names) VALUES ($col_vals)");
}

/* 2. Guardar menu_v_usu */
if (count($menu_v_todos) > 0) {
    $ids_sql    = implode(',', $menu_v_todos);
    $existentes = [];
    $c3 = $db->consulta(
        "SELECT id_menu_v_usu, id_menu_v FROM menu_v_usu " .
        "WHERE id_usuario = '$id_usuario' AND id_menu_v IN ($ids_sql)"
    );
    while ($row = $db->fetch_array($c3)) {
        $existentes[(int)$row['id_menu_v']] = (int)$row['id_menu_v_usu'];
    }
    $db->LimpiarConsulta();

    foreach ($menu_v_todos as $id_mv) {
        $perm = in_array($id_mv, $menu_v_act) ? 1 : 0;
        if (isset($existentes[$id_mv])) {
            $pk = $existentes[$id_mv];
            $db->guardar("UPDATE menu_v_usu SET permiso = $perm WHERE id_menu_v_usu = '$pk' LIMIT 1");
        } else {
            $db->guardar("INSERT INTO menu_v_usu (id_usuario, id_menu_v, permiso) VALUES ('$id_usuario', '$id_mv', $perm)");
        }
    }
}

$db->CerrarConexion();
resp(true, 'Permisos guardados correctamente.');
