<?php
session_start();
require_once '../class/mysql.php';

if (!isset($_SESSION['id_usuario'])) {
    http_response_code(403);
    echo 'Sin sesión.';
    exit;
}

$id     = isset($_POST['id'])     ? (int)$_POST['id']              : 0;
$nombre = isset($_POST['nombre']) ? trim((string)$_POST['nombre']) : '';
$editor = isset($_POST['editor']) ? trim((string)$_POST['editor']) : '';
$bloque = isset($_POST['orden'])  ? (int)$_POST['orden']           : 0;

$num_cc = 0;
$d_cc   = [];
foreach ($_POST as $campo => $valor) {
    if (str_starts_with($campo, 'ccosto')) {
        $num_cc++;
        $d_cc[$num_cc] = (int)$valor;
    }
}

$db     = new MySQL('personal', '', '');
$db->consulta("SET NAMES 'utf8mb4'");

$nom_sql = $db->escape($nombre);
$txt_sql = $db->escape($editor);
$id_usr  = (int)$_SESSION['id_usuario'];
$fecha   = date('Y-m-d');
$hora    = date('H:i:s');
$hoy     = date('Y-m-d H:i:s');

$existe = $db->consulta("SELECT id_articulo FROM articulo WHERE id_articulo = $id");

if ($db->num_rows($existe) > 0) {
    $db->guardar("INSERT INTO log_articulo (id_articulo, nom_articulo, texto, fecha, id_usuario, fecha_log, hora_log)
                  SELECT id_articulo, nom_articulo, texto, fecha, id_usuario, '$fecha', '$hora'
                  FROM articulo WHERE id_articulo = $id");

    $bl = $db->guardar("UPDATE articulo
                        SET nom_articulo = '$nom_sql', texto = '$txt_sql', bloque = $bloque,
                            fecha = '$fecha', id_usuario = $id_usr
                        WHERE id_articulo = $id");
} else {
    $bl = $db->guardar("INSERT INTO articulo (id_articulo, nom_articulo, texto, fecha, id_usuario, bloque)
                        VALUES (NULL, '$nom_sql', '$txt_sql', '$hoy', $id_usr, $bloque)");
}

$db->LimpiarConsulta();

if ($id === 0) {
    $res = $db->consulta("SELECT id_articulo FROM articulo WHERE fecha = '$hoy' ORDER BY id_articulo DESC LIMIT 1");
    if ($row = $db->fetch_array($res)) {
        $id = (int)$row['id_articulo'];
    }
    $db->LimpiarConsulta();
}

$db->borrar("DELETE FROM articulo_ccosto WHERE id_articulo = $id");
for ($i = 1; $i <= $num_cc; $i++) {
    $db->guardar("INSERT INTO articulo_ccosto (id_articulo, id_ccosto) VALUES ($id, {$d_cc[$i]})");
}

$db->CerrarConexion();
echo ($bl == 0) ? 'ok' : 'Error al guardar.';
