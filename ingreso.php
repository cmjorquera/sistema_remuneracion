<?php
session_start();
require_once __DIR__ . "/class/mysql.php";
require_once __DIR__ . "/class/funciones.php";

/* 1) Solo POST */
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header("Location: index.php?error=metodo"); exit;
}

/* 2) Datos del form */
$id_colegio = isset($_POST['id_colegio']) ? (int)$_POST['id_colegio'] : 0;
$username   = isset($_POST['username'])   ? trim($_POST['username'])   : '';
$password   = isset($_POST['password'])   ? (string)$_POST['password'] : '';

if ($username === '' || !filter_var($username, FILTER_VALIDATE_EMAIL))
{ header("Location: index.php?error=usuario_vacio&u=".urlencode($username)."&c=".$id_colegio); exit; }
if ($password === '') { header("Location: index.php?error=clave_vacio&u=".urlencode($username)."&c=".$id_colegio); exit; }
if ($id_colegio <= 0) { header("Location: index.php?error=seleccione_colegio&u=".urlencode($username)."&c=".$id_colegio); exit; }

/* 3) Conexiones */
$dbPersonal = new MySQL("sistema_personal", "", "");
$dbComun    = new MySQL("sistema_personal", "", "");
$funcion    = new funciones();

/* 4) Buscar usuario SOLO por correo */
$u      = addslashes($username);
$sqlUser = "SELECT id_usuario, usuario, clave, nombre, id_usuario_tipo, id_funcionario FROM usuario WHERE usuario = '{$u}' LIMIT 1";
$rs     = $dbPersonal->consulta($sqlUser);
if (!$rs || $dbPersonal->num_rows($rs) === 0) {
    header("Location: index.php?error=usuario_no_existe&u=".urlencode($username)."&c=".$id_colegio); exit;
}
$row = $dbPersonal->fetch_array($rs);

/* 5) Validar contraseña */
$hashDB = (string)$row['clave'];

function plain_ok($a, $b) {
  $a = trim((string)$a); $b = trim((string)$b);
  if ($a === '' && $b === '') return true;
  return (strlen($a) === strlen($b)) ? hash_equals($a, $b) : ($a === $b);
}

$info = @password_get_info($hashDB);
$ok   = (!empty($info) && !empty($info['algo']))
          ? password_verify($password, $hashDB)
          : plain_ok($password, $hashDB);

if (!$ok) {
    header("Location: index.php?error=credenciales_incorrectas&u=".urlencode($username)."&c=".$id_colegio); exit;
}

/* 6) Actualizar ventana de acceso */
$fec_hor = $funcion->permiso_tiempo($funcion->min_espera);
$dbPersonal->guardar("
  UPDATE usuario SET
    fecha_ini = '".$fec_hor["f_actual"]."',
    hora_ini  = '".$fec_hor["h_actual"]."',
    fecha_fin = '".$fec_hor["f_final"]."',
    hora_fin  = '".$fec_hor["h_final"]."'
  WHERE id_usuario = ".(int)$row['id_usuario']."
  LIMIT 1
");

/* 7) Nombre del colegio */
$nomColegio = '';
$qc = $dbComun->consulta("SELECT nom_colegio FROM colegio WHERE id_colegio = {$id_colegio} LIMIT 1");
if ($qc && $dbComun->num_rows($qc) > 0) {
  $nomColegio = (string)$dbComun->fetch_array($qc)['nom_colegio'];
}

/* 8) Sesión */
session_regenerate_id(true);
$_SESSION["usuario"]        = (string)$row['usuario'];
$_SESSION["id_usuario"]     = (int)$row['id_usuario'];
$_SESSION["nom_usuario"]    = (string)$row['nombre'];
$_SESSION["tipo_usuario"]   = (int)$row['id_usuario_tipo'];
$_SESSION["id_colegio"]     = $id_colegio;
$_SESSION["nom_colegio"]    = $nomColegio;
$_SESSION["bd"]             = "sistema_personal";
$_SESSION["id_funcionario"] = (int)$row['id_funcionario'];

/* 9) Redirigir */
header("Location: principal.php");
exit;
