<?php
session_start();

if (!isset($_SESSION['id_usuario'])) {
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode(['ok' => false, 'mensaje' => 'Sesión no iniciada.']);
    exit;
}

header('Content-Type: application/json; charset=UTF-8');
require_once '../../class/mysql.php';

function resp(bool $ok, string $msg, array $extra = []): void {
    echo json_encode(array_merge(['ok' => $ok, 'mensaje' => $msg], $extra), JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') resp(false, 'Método no permitido.');

$id_usuario = isset($_POST['id_usuario']) ? (int)$_POST['id_usuario'] : 0;
if ($id_usuario <= 0) resp(false, 'ID de usuario inválido.');

$db = new MySQL('personal', '', '');

$c = $db->consulta("SELECT id_usuario, nombre FROM usuario WHERE id_usuario = '$id_usuario' LIMIT 1");
if ($db->num_rows($c) === 0) { $db->CerrarConexion(); resp(false, 'Usuario no encontrado.'); }
$usuario = $db->fetch_array($c);
$db->LimpiarConsulta();

/* Permisos menu_h del usuario */
$mhu = [];
$c = $db->consulta("SELECT * FROM menu_h_usu WHERE id_usuario = '$id_usuario' LIMIT 1");
if ($db->num_rows($c) > 0) {
    $row = $db->fetch_array($c);
    for ($i = 1; $i <= 20; $i++) {
        $campo  = 'm' . str_pad((string)$i, 2, '0', STR_PAD_LEFT);
        $mhu[$i] = isset($row[$campo]) ? (int)$row[$campo] : 0;
    }
}
$db->LimpiarConsulta();

/* Permisos menu_v del usuario */
$mvu = [];
$c = $db->consulta("SELECT id_menu_v, permiso FROM menu_v_usu WHERE id_usuario = '$id_usuario'");
while ($row = $db->fetch_array($c)) {
    $mvu[(int)$row['id_menu_v']] = (int)$row['permiso'];
}
$db->LimpiarConsulta();

/* menu_h ordenados */
$mh_rows = [];
$c = $db->consulta("SELECT id_menu_h, menu, icono, carpeta, pagina, orden, final FROM menu_h ORDER BY orden, id_menu_h");
while ($row = $db->fetch_array($c)) $mh_rows[] = $row;
$db->LimpiarConsulta();

/* menu_v todos */
$mv_rows = [];
$c = $db->consulta("SELECT id_menu_v, id_menu_h, nivel_1, nivel_2, nivel_3, menu, icono, pagina FROM menu_v ORDER BY id_menu_h, nivel_1, nivel_2, nivel_3, id_menu_v");
while ($row = $db->fetch_array($c)) $mv_rows[] = $row;
$db->LimpiarConsulta();
$db->CerrarConexion();

function arbol_mv(int $id_menu_h, array $todos, array $permisos): array {
    $n1 = [];
    foreach ($todos as $r) {
        if ((int)$r['id_menu_h'] !== $id_menu_h) continue;
        $i1 = (int)$r['nivel_1'];
        $i2 = (int)$r['nivel_2'];
        $i3 = (int)$r['nivel_3'];
        $id = (int)$r['id_menu_v'];
        $perm = isset($permisos[$id]) ? $permisos[$id] : 1;
        $item = ['id_menu_v' => $id, 'menu' => $r['menu'], 'icono' => $r['icono'], 'pagina' => $r['pagina'], 'permiso' => $perm, 'children' => []];
        $blank = ['id_menu_v' => 0, 'menu' => '', 'icono' => '', 'pagina' => '', 'permiso' => 1, 'children' => []];
        if ($i2 === 0 && $i3 === 0) {
            if (!isset($n1[$i1])) $n1[$i1] = $blank;
            $n1[$i1] = array_merge($n1[$i1], $item);
        } elseif ($i3 === 0) {
            if (!isset($n1[$i1])) $n1[$i1] = $blank;
            if (!isset($n1[$i1]['children'][$i2])) $n1[$i1]['children'][$i2] = $blank;
            $n1[$i1]['children'][$i2] = array_merge($n1[$i1]['children'][$i2], $item);
        } else {
            if (!isset($n1[$i1])) $n1[$i1] = $blank;
            if (!isset($n1[$i1]['children'][$i2])) $n1[$i1]['children'][$i2] = $blank;
            $n1[$i1]['children'][$i2]['children'][] = $item;
        }
    }
    ksort($n1);
    $result = [];
    foreach ($n1 as $n1_item) {
        ksort($n1_item['children']);
        $n1_item['children'] = array_values($n1_item['children']);
        $result[] = $n1_item;
    }
    return $result;
}

$menus = [];
foreach ($mh_rows as $mh) {
    $id = (int)$mh['id_menu_h'];
    $menus[] = [
        'id_menu_h' => $id,
        'menu'      => $mh['menu'],
        'icono'     => $mh['icono'],
        'carpeta'   => $mh['carpeta'],
        'final'     => $mh['final'],
        'activo'    => isset($mhu[$id]) ? $mhu[$id] : 0,
        'menus_v'   => arbol_mv($id, $mv_rows, $mvu),
    ];
}

resp(true, 'OK', ['usuario' => $usuario, 'menus_h' => $menus]);
