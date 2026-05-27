<?php
session_start();
$_SESSION["bd"] = "personal";
require("class/mysql.php");

function getIP() {
    if (isset($_SERVER['HTTP_X_FORWARDED_FOR'])) return $_SERVER['HTTP_X_FORWARDED_FOR'];
    if (isset($_SERVER['HTTP_VIA'])) return $_SERVER['HTTP_VIA'];
    if (isset($_SERVER['REMOTE_ADDR'])) return $_SERVER['REMOTE_ADDR'];
    return "siae";
}
$ip  = getIP();
$ref = isset($_GET["ref"]) ? $_GET["ref"] : "";
$error = isset($_GET["error"]) ? $_GET["error"] : "";

if ($ref !== "") {
    $db  = new MySQL("personal", "", "");
    $sql = "SELECT identificador, num_recuperar, id_usuario, nombre FROM usuario WHERE identificador='$ref'";
    $consulta = $db->consulta($sql);
    if ($db->num_rows($consulta) === 0) $ref = "";
    $db->LimpiarConsulta();
    $db->CerrarConexion();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Restablecer contraseña — Seduc Personal</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="css/index.css">
<style>
body { min-height: 100vh; display: flex; align-items: center; justify-content: center; background: var(--bg, #f6f8fe); }

.reset-card {
  width: min(460px, calc(100% - 32px));
  background: #fff;
  border-radius: 24px;
  box-shadow: 0 24px 60px rgba(15,23,42,.14);
  border: 1px solid var(--border, #e5eaf6);
  overflow: hidden;
}
.reset-card__header {
  padding: 28px 32px 20px;
  background: linear-gradient(135deg, #0b3d63, #0f5f95);
  color: #fff;
}
.reset-card__header h1 { margin: 0; font-size: 22px; font-weight: 900; }
.reset-card__header p  { margin: 8px 0 0; opacity: .78; font-size: 14px; }

.reset-card__body { padding: 28px 32px 32px; }

.field { margin-bottom: 18px; }
.field label { display: block; margin-bottom: 8px; font-weight: 800; font-size: 14px; color: #0f172a; }
.field input {
  width: 100%;
  padding: 13px 14px;
  border: 1px solid #d7dee8;
  border-radius: 14px;
  font-size: 14px;
  outline: none;
  transition: border-color .15s ease, box-shadow .15s ease;
}
.field input:focus {
  border-color: var(--primary, #2f57b7);
  box-shadow: 0 0 0 4px rgba(47,87,183,.14);
}
.field__hint { margin-top: 6px; font-size: 12px; color: #64748b; font-weight: 700; }

.btn-reset {
  width: 100%;
  padding: 14px;
  border: none;
  border-radius: 14px;
  background: linear-gradient(135deg, var(--primary, #2f57b7), #23449a);
  color: #fff;
  font-size: 15px;
  font-weight: 900;
  cursor: pointer;
  box-shadow: 0 12px 28px rgba(47,87,183,.28);
  transition: .15s ease;
}
.btn-reset:hover { opacity: .92; transform: translateY(-1px); }

.alert-box {
  padding: 14px 16px;
  border-radius: 14px;
  font-weight: 800;
  font-size: 14px;
  margin-bottom: 20px;
}
.alert-box--danger  { background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; }
.alert-box--success { background: #ecfdf5; color: #166534; border: 1px solid #bbf7d0; }

.back-link { display: block; text-align: center; margin-top: 18px; font-size: 13px; font-weight: 800; color: var(--primary, #2f57b7); }
</style>
</head>
<body>

<div class="reset-card">
  <div class="reset-card__header">
    <h1><?= $ref !== "" ? "Restablecer contraseña" : "Enlace no válido" ?></h1>
    <p>Sistema de Administración de Personal — Seduc</p>
  </div>

  <div class="reset-card__body">

    <?php if ($error !== ""): ?>
      <div class="alert-box alert-box--danger">Ocurrió un error al guardar la contraseña. Intenta nuevamente.</div>
    <?php endif; ?>

    <?php if ($ref !== ""): ?>
      <form method="post" action="ingreso.php" id="formReset">
        <div class="field">
          <label for="contrasena00">Nueva contraseña</label>
          <input type="password" name="contrasena00" id="contrasena00" maxlength="10" placeholder="Mínimo 6 caracteres" required />
        </div>
        <div class="field">
          <label for="contrasena01">Repetir contraseña</label>
          <input type="password" name="contrasena01" id="contrasena01" maxlength="10" placeholder="Repite la contraseña" required />
          <p class="field__hint">Mínimo 6 caracteres, máximo 10. Debe incluir mayúscula, minúscula, número y carácter especial.</p>
        </div>
        <input type="hidden" name="ref" value="<?= htmlspecialchars($ref) ?>">
        <button type="button" class="btn-reset" onclick="guardar()">Guardar contraseña</button>
      </form>
    <?php else: ?>
      <div class="alert-box alert-box--danger">
        El enlace de recuperación no es válido o ya fue utilizado.
      </div>
    <?php endif; ?>

    <a href="index.php" class="back-link">← Volver al inicio de sesión</a>
    <p style="text-align:center; font-size:11px; color:#94a3b8; margin-top:16px;"><?= htmlspecialchars($ip) ?></p>
  </div>
</div>

<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
<script>
function guardar() {
  var c0 = document.getElementById('contrasena00').value;
  var c1 = document.getElementById('contrasena01').value;
  if (c0.length < 6) { alert('La contraseña debe tener al menos 6 caracteres.'); return; }
  if (c0 !== c1) { alert('Las contraseñas no coinciden.'); return; }
  $.ajax({
    type: 'POST',
    url: 'recuperar.php',
    data: { contrasena: c0, ref: '<?= htmlspecialchars($ref) ?>' },
    success: function(r) {
      if (r === '') {
        alert('Contraseña actualizada correctamente.');
        window.location.href = 'index.php';
      } else {
        alert(r);
      }
    }
  });
}
</script>
</body>
</html>
