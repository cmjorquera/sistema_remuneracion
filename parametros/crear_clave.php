<?php
session_start();
require_once '../class/mysql.php';
require_once '../PHPMailer/src/Exception.php';
require_once '../PHPMailer/src/PHPMailer.php';
require_once '../PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\PHPMailer;

function h(string $valor): string {
    return htmlspecialchars($valor, ENT_QUOTES, 'UTF-8');
}

function construir_url_base(): string {
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host  = !empty($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'personas.seduc.cl';
    return $https . '://' . $host;
}

function enviar_notificacion_admin(string $usuario, string $nombre): void {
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
        $mail->addAddress('cm.jorquerag@gmail.com', 'Administrador');
        $mail->Subject = 'Activación de cuenta de usuario';
        $mail->Body = '<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="font-family:Arial,sans-serif;background:#f5f7fb;padding:24px;"><tr><td align="center"><table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="max-width:620px;background:#fff;border-radius:16px;overflow:hidden;"><tr><td style="background:#2d3748;color:#fff;padding:24px 28px;"><h2 style="margin:0;font-size:22px;">Cuenta activada correctamente</h2></td></tr><tr><td style="padding:28px;"><p style="margin:0 0 12px 0;color:#203040;font-size:15px;">Un usuario ha activado su cuenta en el sistema.</p><table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="border-collapse:collapse;"><tr><td style="padding:10px 12px;border:1px solid #dbe4ef;background:#f8fbff;width:160px;"><strong>Usuario</strong></td><td style="padding:10px 12px;border:1px solid #dbe4ef;">' . h($usuario) . '</td></tr><tr><td style="padding:10px 12px;border:1px solid #dbe4ef;background:#f8fbff;"><strong>Nombre</strong></td><td style="padding:10px 12px;border:1px solid #dbe4ef;">' . h($nombre) . '</td></tr></table></td></tr></table></td></tr></table>';
        $mail->AltBody = "Usuario: $usuario | Nombre: $nombre | Ha activado su cuenta.";
        $mail->send();
    } catch (Exception $e) {
        error_log('No fue posible enviar notificación al administrador: ' . $mail->ErrorInfo);
    }
}

$token          = isset($_REQUEST['token']) ? trim((string)$_REQUEST['token']) : '';
$errores        = [];
$mensaje_exito  = '';
$usuario_actual = null;

if ($token !== '') {
    $db        = new MySQL('personal', '', '');
    $token_sql = $db->escape($token);
    $c = $db->consulta("SELECT id_usuario, usuario, nombre, identificador, num_recuperar FROM usuario WHERE identificador = '$token_sql' LIMIT 1");
    if ($db->num_rows($c) === 1) {
        $usuario_actual = $db->fetch_array($c);
    }
    $db->LimpiarConsulta();
    $db->CerrarConexion();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nueva_clave   = isset($_POST['nueva_clave'])   ? trim((string)$_POST['nueva_clave'])   : '';
    $repetir_clave = isset($_POST['repetir_clave']) ? trim((string)$_POST['repetir_clave']) : '';

    if ($token === '' || !$usuario_actual) {
        $errores[] = 'El enlace de activación no es válido o ya fue utilizado.';
    }
    if (strlen($nueva_clave) < 6) {
        $errores[] = 'La nueva contraseña debe tener al menos 6 caracteres.';
    }
    if ($nueva_clave !== $repetir_clave) {
        $errores[] = 'Las contraseñas ingresadas no coinciden.';
    }

    if (count($errores) === 0 && $usuario_actual) {
        $db         = new MySQL('personal', '', '');
        $id_usuario = (int)$usuario_actual['id_usuario'];
        $clave_sql  = $db->escape(md5($nueva_clave));
        $db->guardar("UPDATE usuario SET clave = '$clave_sql', identificador = '', num_recuperar = 0 WHERE id_usuario = '$id_usuario' LIMIT 1");
        $db->CerrarConexion();
        enviar_notificacion_admin($usuario_actual['usuario'], $usuario_actual['nombre']);
        $mensaje_exito  = 'Tu cuenta fue activada correctamente. Ya puedes ingresar al sistema.';
        $usuario_actual = null;
    }
}

$url_login = construir_url_base() . '/login.php';
?>
<!doctype html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Crear contraseña</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="../css/tabla_dt.css?v=<?= filemtime(__DIR__ . '/../css/tabla_dt.css') ?>">
<link rel="stylesheet" href="../css/parametros.css?v=<?= filemtime(__DIR__ . '/../css/parametros.css') ?>">
</head>
<body>
<div class="cc-card-wrap">
    <div class="cc-card-head">
        <h1>Crear contraseña</h1>
        <p>Define tu clave para activar el acceso al sistema.</p>
    </div>
    <div class="cc-card-body">
<?php if ($mensaje_exito !== ''): ?>
        <div class="alert alert-success"><?= h($mensaje_exito) ?></div>
        <div class="d-grid">
            <a href="<?= h($url_login) ?>" class="btn btn-success">Ir al login</a>
        </div>
<?php elseif (!$usuario_actual): ?>
        <div class="alert alert-danger mb-0">
            El token recibido no es válido o ya fue utilizado.
        </div>
<?php else: ?>
<?php if (count($errores) > 0): ?>
        <div class="alert alert-danger">
<?php foreach ($errores as $e): ?>
            <div><?= h($e) ?></div>
<?php endforeach; ?>
        </div>
<?php endif; ?>
        <div class="cc-user-info">
            <strong>Usuario:</strong> <?= h($usuario_actual['usuario']) ?><br>
            <strong>Nombre:</strong> <?= h($usuario_actual['nombre']) ?>
        </div>
        <form method="post" action="crear_clave.php">
            <input type="hidden" name="token" value="<?= h($token) ?>">
            <div class="mb-3">
                <label for="nueva_clave" class="form-label fw-semibold">Nueva contraseña</label>
                <input type="password" class="form-control" id="nueva_clave" name="nueva_clave" minlength="6" required>
                <div class="form-text">Mínimo 6 caracteres.</div>
            </div>
            <div class="mb-4">
                <label for="repetir_clave" class="form-label fw-semibold">Repetir contraseña</label>
                <input type="password" class="form-control" id="repetir_clave" name="repetir_clave" minlength="6" required>
            </div>
            <div class="d-grid">
                <button type="submit" class="btn btn-dark fw-bold">Guardar contraseña</button>
            </div>
        </form>
<?php endif; ?>
    </div>
</div>
</body>
</html>
