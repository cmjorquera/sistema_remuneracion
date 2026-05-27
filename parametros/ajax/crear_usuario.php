<?php
session_start();

if (!isset($_SESSION['id_usuario'])) {
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode(['ok' => false, 'mensaje' => 'Sesión no iniciada.']);
    exit;
}

header('Content-Type: application/json; charset=UTF-8');
require_once '../../class/mysql.php';

function responder_creacion(bool $ok, string $msg): void {
    echo json_encode(['ok' => $ok, 'mensaje' => $msg]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responder_creacion(false, 'Método no permitido.');
}

$nombre          = isset($_POST['nombre'])          ? trim((string)$_POST['nombre'])          : '';
$usuario         = isset($_POST['usuario'])         ? trim((string)$_POST['usuario'])         : '';
$id_usuario_tipo = isset($_POST['id_usuario_tipo']) ? (int)$_POST['id_usuario_tipo']          : 0;
$id_colegio      = isset($_POST['id_colegio'])      ? (int)$_POST['id_colegio']               : 0;

if ($nombre === '' || $usuario === '' || $id_usuario_tipo <= 0 || $id_colegio <= 0) {
    responder_creacion(false, 'Debes completar nombre, correo, tipo de usuario y colegio.');
}

if (filter_var($usuario, FILTER_VALIDATE_EMAIL) === false) {
    responder_creacion(false, 'El usuario debe ser un correo válido.');
}

$db = new MySQL('personal', '', '');

$c = $db->consulta("SELECT id_usuario_tipo FROM usuario_tipo WHERE id_usuario_tipo = '$id_usuario_tipo' LIMIT 1");
if ($db->num_rows($c) !== 1) { $db->CerrarConexion(); responder_creacion(false, 'El tipo de usuario seleccionado no existe.'); }
$db->LimpiarConsulta();

$c = $db->consulta("SELECT id_colegio FROM colegio WHERE id_colegio = '$id_colegio' LIMIT 1");
if ($db->num_rows($c) !== 1) { $db->CerrarConexion(); responder_creacion(false, 'El colegio seleccionado no existe.'); }
$db->LimpiarConsulta();

$usuario_sql = $db->escape($usuario);
$c = $db->consulta("SELECT id_usuario FROM usuario WHERE usuario = '$usuario_sql' LIMIT 1");
if ($db->num_rows($c) > 0) { $db->CerrarConexion(); responder_creacion(false, 'Ya existe un usuario registrado con ese correo.'); }
$db->LimpiarConsulta();

$nombre_sql = $db->escape($nombre);
$sql = "INSERT INTO usuario (usuario, clave, nombre, id_colegio, id_usuario_tipo, identificador, num_recuperar) ";
$sql .= "VALUES ('$usuario_sql', '', '$nombre_sql', '$id_colegio', '$id_usuario_tipo', '', 0)";
$resultado = $db->guardar($sql);
$db->CerrarConexion();

if ($resultado !== 0) {
    responder_creacion(false, 'No fue posible crear el usuario.');
}

responder_creacion(true, 'El usuario fue creado correctamente. Ahora puedes enviar el correo de bienvenida.');
