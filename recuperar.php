<?php
session_start();

require_once __DIR__ . "/class/mysql.php";
require_once __DIR__ . "/class/funciones.php";

function volver_login($estado, $email = '')
{
    header("Location: index.php?recuperar=" . urlencode($estado) . "&ru=" . urlencode($email));
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    volver_login("metodo");
}

$_SESSION["bd"] = "personal";

$funcion = new funciones();
$email   = isset($_POST["email"]) ? strtolower(trim((string)$_POST["email"])) : "";

if ($email === "") { volver_login("vacio"); }
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { volver_login("formato", $email); }

$db        = new MySQL("personal", "", "");
$email_sql = $db->escape($email);
$sql       = "SELECT identificador, num_recuperar, id_usuario, nombre FROM usuario WHERE LOWER(TRIM(usuario)) = '$email_sql' LIMIT 1";
$consulta  = $db->consulta($sql);

if (!$consulta || $db->num_rows($consulta) !== 1) {
    volver_login("no_existe", $email);
}

$row           = $db->fetch_array($consulta);
$id_usuario    = (int)$row["id_usuario"];
$num_recuperar = (int)$row["num_recuperar"];
$nombre        = trim((string)$row["nombre"]);

if ($num_recuperar >= 3) { volver_login("limite", $email); }

$web_id              = $funcion->nuevo_ident("usuario", "personal", "identificador", 30);
$nuevo_num_recuperar = $num_recuperar + 1;

require_once __DIR__ . "/class/PHPMailer/PHPMailerAutoload.php";

$link_recuperacion = "https://qa.seduc.cl/jorquera/sistema_personal_8/nueva_clave.php?ref=" . rawurlencode($web_id);
$nombre_seguro     = htmlspecialchars($nombre !== "" ? $nombre : "usuario", ENT_QUOTES, "UTF-8");
$link_seguro       = htmlspecialchars($link_recuperacion, ENT_QUOTES, "UTF-8");

$mensaje = '<!DOCTYPE html>
<html lang="es">
<head><meta charset="UTF-8"><title>Recuperacion de contrasena</title></head>
<body style="margin:0;padding:0;background-color:#edf4fb;font-family:Segoe UI,Arial,sans-serif;color:#17324d;">
<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="background:linear-gradient(180deg,#0b3d63 0%,#0f5f95 45%,#edf4fb 45%,#edf4fb 100%);padding:32px 16px;">
  <tr><td align="center">
    <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="max-width:640px;">
      <tr><td style="background:#fff;border-radius:24px;overflow:hidden;box-shadow:0 18px 45px rgba(9,34,56,.18);">
        <div style="padding:32px 36px 26px;background:linear-gradient(135deg,rgba(8,49,84,.98),rgba(12,90,145,.95));">
          <h1 style="margin:0;color:#fff;font-size:28px;font-weight:700;">Restablece tu contrasena</h1>
          <p style="margin:14px 0 0;color:#d7e9f8;font-size:15px;">Recibimos una solicitud para cambiar la clave de acceso a tu cuenta.</p>
        </div>
        <div style="padding:34px 36px 18px;">
          <p style="font-size:16px;color:#35506b;">Hola <strong style="color:#17324d;">' . $nombre_seguro . '</strong>,</p>
          <p style="font-size:16px;color:#526277;">Presiona el botón para definir tu nueva contraseña.</p>
          <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="margin:28px 0;">
            <tr><td align="center">
              <a href="' . $link_seguro . '" style="display:inline-block;padding:15px 28px;border-radius:14px;background:linear-gradient(135deg,#0d6efd,#0b7cc1);color:#fff;font-size:16px;font-weight:700;text-decoration:none;">
                Cambiar contrasena
              </a>
            </td></tr>
          </table>
          <p style="font-size:14px;color:#6a7f93;">Si no solicitaste este cambio, ignora este mensaje.</p>
        </div>
      </td></tr>
    </table>
  </td></tr>
</table>
</body></html>';

$mail = new PHPMailer();
$mail->IsSMTP();
$mail->SMTPDebug  = 0;
$mail->Host       = "smtp.itdchile.cl";
$mail->Port       = 46500;
$mail->SMTPAuth   = true;
$mail->Username   = "m.gutierrez";
$mail->Password   = "Seduc2024.,";
$mail->SMTPSecure = "tcp";
$mail->Timeout    = 20;
$mail->CharSet    = "UTF-8";
$mail->isHTML(true);
$mail->setFrom("seduc.informa@seduc.cl", "SeducSPA");
$mail->Subject = "Recuperacion de contrasena";
$mail->Body    = $mensaje;
$mail->AltBody = "Recupera tu contrasena en: $link_recuperacion";
$mail->AddAddress($email, $nombre !== "" ? $nombre : $email);

if (!$mail->Send()) {
    error_log("Error envio recuperar.php [{$email}]: " . $mail->ErrorInfo);
    volver_login("envio_error", $email);
}

$web_id_sql = $db->escape($web_id);
$bl = $db->guardar("UPDATE usuario SET identificador='$web_id_sql', num_recuperar='$nuevo_num_recuperar' WHERE id_usuario='$id_usuario' LIMIT 1");

if ($bl !== 0) { volver_login("error", $email); }

$mail->ClearAddresses();
volver_login("enviado", $email);
