<?php
session_start();
require("class/mysql.php");
require("class/funciones.php");

$usuario         = isset($_POST['usuario'])   ? $_POST['usuario']   : (isset($_POST['username']) ? $_POST['username'] : "");
$password        = isset($_POST['password'])  ? $_POST['password']  : "";
$id_colegio_post = isset($_POST['id_colegio']) ? (int)$_POST['id_colegio'] : 0;

// Protección básica contra inyección SQL clásica
if (strpos($usuario, "'") !== false || strpos($password, "'") !== false) {
    header('Location: index.php?error=credenciales_incorrectas');
    exit;
}

if (!filter_var($usuario, FILTER_VALIDATE_EMAIL)) {
    header('Location: index.php?error=usuario_vacio');
    exit;
}

$db           = new MySQL("sistema_personal", "", "");
$password_md5 = md5($password);

$sql      = "SELECT * FROM usuario WHERE usuario='$usuario' AND (clave='$password' OR clave='$password_md5') AND error<'3'";
$consulta = $db->consulta($sql);

if ($db->num_rows($consulta) == 1) {
    date_default_timezone_set("America/Santiago");
    $reg = $db->fetch_array($consulta);

    if ($reg["error"] < 3) {
        $fn     = new funciones();
        $salida = $fn->permiso_tiempo(30);

        $sql_upd = "UPDATE usuario SET ";
        $sql_upd .= "fecha_ini='".$salida["f_actual"]."', hora_ini='".$salida["h_actual"]."', ";
        $sql_upd .= "fecha_fin='".$salida["f_final"]."', hora_fin='".$salida["h_final"]."', ";
        $sql_upd .= "error='0', num_recuperar='0' ";
        $sql_upd .= "WHERE usuario='$usuario'";
        $db->guardar($sql_upd);

        $id_colegio_sesion = $id_colegio_post > 0 ? $id_colegio_post : (int)$reg["id_colegio"];
        $nom_colegio = "";

        if ($id_colegio_sesion > 0) {
            $sql_col = "SELECT nom_colegio, color_principal, color_secundario FROM colegio WHERE id_colegio='$id_colegio_sesion' LIMIT 1";
            $res_col = $db->consulta($sql_col);
            if ($db->num_rows($res_col) > 0) {
                $row_col = $db->fetch_array($res_col);
                $nom_colegio = $row_col["nom_colegio"];
                $_SESSION['color_principal']  = !empty($row_col['color_principal'])  ? $row_col['color_principal']  : '';
                $_SESSION['color_secundario'] = !empty($row_col['color_secundario']) ? $row_col['color_secundario'] : '';
            }
            $db->LimpiarConsulta();
        }

        $_SESSION['usuario']      = $usuario;
        $_SESSION['nomusu']       = $reg["nombre"];
        $_SESSION['nom_usuario']  = $reg["nombre"];
        $_SESSION['bd']           = "personal";
        $_SESSION['id_colegio']   = $id_colegio_sesion;
        $_SESSION['nom_colegio']  = $nom_colegio;
        $_SESSION['multicolegio'] = $reg["multicolegio"];
        $_SESSION['id_usuario']   = $reg["id_usuario"];
        $_SESSION['tipo_usuario'] = $reg["id_usuario_tipo"];

        header('Location: principal.php');
        exit;
    }
} else {
    // Incrementar contador de errores
    $sql_err = "SELECT * FROM usuario WHERE usuario='$usuario'";
    $res_err = $db->consulta($sql_err);
    if ($db->num_rows($res_err) == 1) {
        $reg_err   = $db->fetch_array($res_err);
        $num_error = $reg_err["error"] + 1;
        $sql_upd   = "UPDATE usuario SET error=$num_error ";
        if ($num_error >= 3) $sql_upd .= ", clave='No.,79' ";
        $sql_upd .= "WHERE usuario='$usuario'";
        $db->guardar($sql_upd);
    }
    header('Location: index.php?error=credenciales_incorrectas&u=' . urlencode($usuario));
    exit;
}
