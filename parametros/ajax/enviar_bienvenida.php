<?php
session_start();

if (!isset($_SESSION['id_usuario'])) {
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode(['ok' => false, 'mensaje' => 'Sesión no iniciada.']);
    exit;
}

header('Content-Type: application/json; charset=UTF-8');
require_once '../../class/mysql.php';
require_once '../../PHPMailer/src/Exception.php';
require_once '../../PHPMailer/src/PHPMailer.php';
require_once '../../PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\PHPMailer;

function responder(bool $ok, string $msg): void {
    echo json_encode(['ok' => $ok, 'mensaje' => $msg]);
    exit;
}

function h_mail(string $valor): string {
    return htmlspecialchars($valor, ENT_QUOTES, 'UTF-8');
}

function generar_token(int $largo = 30): string {
    try {
        return substr(bin2hex(random_bytes(20)), 0, $largo);
    } catch (\Throwable $e) {
        return substr(md5(uniqid((string)mt_rand(), true)), 0, $largo);
    }
}

function construir_dominio(): string {
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host  = !empty($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'personas.seduc.cl';
    return $https . '://' . $host;
}

function enviar_correo_bienvenida(string $correo_destino, string $nombre_usuario, string $link): array {
    $logo = construir_dominio() . '/images/seduc.png';
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->SMTPDebug  = 0;
        $mail->Host       = 'smtp.itdchile.cl';
        $mail->Port       = 46500;
        $mail->SMTPAuth   = true;
        $mail->Username   = 'm.gutierrez';
        $mail->Password   = 'Seduc2024.,';
        $mail->SMTPSecure = 'tcp';
        $mail->Timeout    = 20;
        $mail->CharSet    = 'UTF-8';
        $mail->isHTML(true);
        $mail->setFrom('seduc.informa@seduc.cl', 'SeducSPA');
        $mail->addAddress($correo_destino, $nombre_usuario);
        $mail->Subject = 'Bienvenido al sistema';
        $mail->Body = '
<!doctype html>
<html lang="es">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1.0"><title>Bienvenido al sistema</title></head>
<body style="margin:0;padding:0;background-color:#eef3f9;font-family:Arial,sans-serif;color:#1f3247;">
<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="background-color:#eef3f9;padding:28px 14px;">
<tr><td align="center">
<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="max-width:640px;background:#fff;border-radius:20px;overflow:hidden;box-shadow:0 18px 40px rgba(16,44,74,.14);">
<tr><td style="background:linear-gradient(135deg,#2d3748 0%,#4a5568 100%);padding:28px 34px;">
<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%">
<tr>
<td style="vertical-align:middle;"><img src="' . h_mail($logo) . '" alt="Logo" style="max-height:54px;display:block;"/></td>
<td style="text-align:right;color:#d1d9e6;font-size:12px;font-weight:bold;letter-spacing:1px;">BIENVENIDA</td>
</tr></table>
<h1 style="margin:18px 0 8px 0;color:#fff;font-size:30px;line-height:1.2;">Bienvenido al sistema</h1>
<p style="margin:0;color:#cbd5e1;font-size:15px;line-height:1.6;">Tu cuenta ya fue creada y solo falta definir tu contraseña para comenzar.</p>
</td></tr>
<tr><td style="padding:32px 34px;">
<p style="margin:0 0 14px 0;font-size:16px;color:#395168;">Hola <strong style="color:#16324d;">' . h_mail($nombre_usuario) . '</strong>,</p>
<p style="margin:0 0 16px 0;font-size:15px;line-height:1.7;color:#516579;">Has sido registrado en el sistema. Para activar tu cuenta y establecer tu acceso, presiona el siguiente botón.</p>
<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="margin:28px 0;">
<tr><td align="center"><a href="' . h_mail($link) . '" style="display:inline-block;background:linear-gradient(135deg,#2d3748 0%,#4a5568 100%);color:#fff;text-decoration:none;padding:15px 28px;border-radius:14px;font-weight:bold;font-size:16px;">Crear contraseña</a></td></tr>
</table>
<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="border-collapse:collapse;margin:0 0 18px 0;">
<tr>
<td style="padding:12px 14px;border:1px solid #dbe6f0;background:#f8fbff;width:160px;"><strong>Acceso directo</strong></td>
<td style="padding:12px 14px;border:1px solid #dbe6f0;word-break:break-all;"><a href="' . h_mail($link) . '" style="color:#2d3748;text-decoration:none;">' . h_mail($link) . '</a></td>
</tr></table>
<p style="margin:0;color:#72859a;font-size:13px;line-height:1.7;">Este es un correo automático. Si no reconoces este registro, comunícate con la administración del sistema.</p>
</td></tr>
<tr><td style="padding:18px 34px 24px 34px;background:#f7f9fc;color:#70859a;font-size:12px;line-height:1.7;border-top:1px solid #e5edf5;">
Seduc Personas — Plataforma de administración de usuarios
</td></tr>
</table>
</td></tr></table>
</body></html>';
        $mail->AltBody = "Has sido registrado en el sistema. Crea tu contraseña aquí: $link";
        $mail->send();
        return [true, ''];
    } catch (Exception $e) {
        return [false, $mail->ErrorInfo];
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responder(false, 'Método no permitido.');
}

$id_usuario = isset($_POST['id_usuario']) ? (int)$_POST['id_usuario'] : 0;
if ($id_usuario <= 0) {
    responder(false, 'No se recibió un usuario válido.');
}

$db  = new MySQL('personal', '', '');
$sql = "SELECT id_usuario, usuario, nombre FROM usuario WHERE id_usuario = '$id_usuario' LIMIT 1";
$c   = $db->consulta($sql);

if ($db->num_rows($c) !== 1) {
    $db->CerrarConexion();
    responder(false, 'El usuario seleccionado no existe.');
}

$usuario = $db->fetch_array($c);
$correo  = trim((string)$usuario['usuario']);

if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
    $db->CerrarConexion();
    responder(false, 'El campo usuario no contiene un correo electrónico válido.');
}

$token     = generar_token(30);
$token_sql = $db->escape($token);
$db->guardar("UPDATE usuario SET identificador = '$token_sql', num_recuperar = 1 WHERE id_usuario = '$id_usuario' LIMIT 1");

$link  = construir_dominio() . '/parametros/crear_clave.php?token=' . rawurlencode($token);
$envio = enviar_correo_bienvenida($correo, $usuario['nombre'], $link);

if (!$envio[0]) {
    $db->guardar("UPDATE usuario SET identificador = '', num_recuperar = 0 WHERE id_usuario = '$id_usuario' LIMIT 1");
    $db->CerrarConexion();
    error_log('Error envio bienvenida usuario ' . $id_usuario . ': ' . $envio[1]);
    responder(false, 'No fue posible enviar el correo de bienvenida.');
}

$db->CerrarConexion();
responder(true, 'El correo de bienvenida fue enviado correctamente a ' . $correo . '.');
