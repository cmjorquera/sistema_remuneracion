<?php
session_start();

if (!isset($_SESSION["id_usuario"])) {
    header("Location: ../index.php");
    exit;
}

require_once "../class/mysql.php";

$db = new MySQL("personal", "", "");

$id_usuario = (int)$_SESSION["id_usuario"];

$sql = "
    SELECT u.id_usuario, u.nombre,
           uc.tema, uc.menu_compacto, uc.perfil_default, uc.recibir_notificaciones
    FROM usuario u
    LEFT JOIN usuario_configuracion uc ON u.id_usuario = uc.id_usuario
    WHERE u.id_usuario = $id_usuario
    LIMIT 1
";

$res = $db->consulta($sql);
$row = $db->fetch_array($res);

$nombre                 = $row ? trim($row['nombre']) : '';
$tema                   = 'claro';
$menu_compacto          = 0;
$perfil_default         = '';
$recibir_notificaciones = 1;

// Iniciales para el avatar
$partes    = array_filter(explode(' ', $nombre));
$iniciales = '';
foreach (array_slice($partes, 0, 2) as $p) {
    $iniciales .= mb_strtoupper(mb_substr($p, 0, 1));
}
if ($iniciales === '') $iniciales = 'UC';
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Configuración</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="../css/font-awesome.min.css">
    <link rel="stylesheet" href="../css/cabezera.css">
</head>
<body>

<div class="perfil-page">

    <section class="perfil-hero">
        <small><i class="fa fa-sliders"></i> Preferencias del sistema</small>
        <h1>Configuración de Usuario</h1>
    </section>

    <section class="perfil-card">

        <div class="perfil-header">
            <div class="perfil-avatar">
                <?= htmlspecialchars($iniciales) ?>
            </div>
            <div>
                <h2 class="perfil-nombre"><?= htmlspecialchars($nombre) ?></h2>
                <p class="perfil-sub">Personaliza tu experiencia en el sistema</p>
            </div>
        </div>

        <form id="formConfig" novalidate>

            <div class="cfg-seccion">
                <div class="cfg-seccion-titulo">
                    <i class="fa fa-paint-brush"></i> Preferencias visuales
                </div>
                <div class="cfg-fila">
                    <div class="cfg-fila-info">
                        <div class="cfg-fila-label">Tema de color</div>
                        <div class="cfg-fila-desc">Apariencia general de la interfaz</div>
                    </div>
                    <div class="cfg-fila-control">
                        <select name="tema" id="tema" class="cfg-select">
                            <option value="claro"   <?= $tema === 'claro'   ? 'selected' : '' ?>>☀ Claro</option>
                            <option value="oscuro"  <?= $tema === 'oscuro'  ? 'selected' : '' ?>>🌙 Oscuro</option>
                            <option value="sistema" <?= $tema === 'sistema' ? 'selected' : '' ?>>⚙ Sistema</option>
                        </select>
                    </div>
                </div>
                <div class="cfg-fila">
                    <div class="cfg-fila-info">
                        <div class="cfg-fila-label">Menú compacto</div>
                        <div class="cfg-fila-desc">Reduce el tamaño del menú lateral</div>
                    </div>
                    <div class="cfg-fila-control">
                        <label class="cfg-toggle">
                            <input type="checkbox" name="menu_compacto" id="menu_compacto"
                                   value="1" <?= $menu_compacto ? 'checked' : '' ?>>
                            <span class="cfg-toggle-slider"></span>
                        </label>
                    </div>
                </div>
            </div>

            <div class="cfg-seccion">
                <div class="cfg-seccion-titulo">
                    <i class="fa fa-cog"></i> Preferencias del sistema
                </div>
                <div class="cfg-fila">
                    <div class="cfg-fila-info">
                        <div class="cfg-fila-label">Perfil por defecto</div>
                        <div class="cfg-fila-desc">Vista inicial al ingresar al sistema</div>
                    </div>
                    <div class="cfg-fila-control">
                        <select name="perfil_default" id="perfil_default" class="cfg-select">
                            <option value=""            <?= $perfil_default === ''           ? 'selected' : '' ?>>— Sin preferencia —</option>
                            <option value="resumen"     <?= $perfil_default === 'resumen'    ? 'selected' : '' ?>>Resumen</option>
                            <option value="personal"    <?= $perfil_default === 'personal'   ? 'selected' : '' ?>>Personal</option>
                            <option value="presupuesto" <?= $perfil_default === 'presupuesto'? 'selected' : '' ?>>Presupuesto</option>
                        </select>
                    </div>
                </div>
                <div class="cfg-fila">
                    <div class="cfg-fila-info">
                        <div class="cfg-fila-label">Recibir notificaciones</div>
                        <div class="cfg-fila-desc">Alertas y avisos del sistema</div>
                    </div>
                    <div class="cfg-fila-control">
                        <label class="cfg-toggle">
                            <input type="checkbox" name="recibir_notificaciones" id="recibir_notificaciones"
                                   value="1" <?= $recibir_notificaciones ? 'checked' : '' ?>>
                            <span class="cfg-toggle-slider"></span>
                        </label>
                    </div>
                </div>
            </div>

            <div class="cfg-seccion">
                <div class="cfg-seccion-titulo">
                    <i class="fa fa-lock"></i> Seguridad
                </div>
                <div class="cfg-fila">
                    <div class="cfg-fila-info">
                        <div class="cfg-fila-label">Contraseña</div>
                        <div class="cfg-fila-desc">Cambia tu clave de acceso al sistema</div>
                    </div>
                    <div class="cfg-fila-control">
                        <button type="button" class="btn-seguridad" id="btnCambiarClave">
                            <i class="fa fa-key"></i> Cambiar contraseña
                        </button>
                    </div>
                </div>
            </div>

            <button type="submit" class="btn-guardar" id="btnGuardar">
                <i class="fa fa-floppy-o"></i> Guardar configuración
            </button>

        </form>

    </section>

</div>

<script src="../js/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>
<script>
$(function () {

    $('#formConfig').on('submit', function (e) {
        e.preventDefault();
        var $btn = $('#btnGuardar');
        $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i>&nbsp; Guardando...');

        $.ajax({
            url:     'guardar_configuracion.php',
            method:  'POST',
            dataType:'json',
            data: {
                tema:                   $('#tema').val(),
                menu_compacto:          $('#menu_compacto').is(':checked')          ? 1 : 0,
                perfil_default:         $('#perfil_default').val(),
                recibir_notificaciones: $('#recibir_notificaciones').is(':checked') ? 1 : 0
            },
            success: function (resp) {
                if (resp && resp.ok) {
                    Swal.fire({ icon: 'success', title: 'Guardado correctamente', text: 'Tu configuración fue actualizada.', timer: 2000, showConfirmButton: false });
                } else {
                    Swal.fire('Error', (resp && resp.error) ? resp.error : 'No se pudo guardar.', 'error');
                }
            },
            error: function () {
                Swal.fire('Error de red', 'No se pudo contactar al servidor.', 'error');
            },
            complete: function () {
                $btn.prop('disabled', false).html('<i class="fa fa-floppy-o"></i>&nbsp; Guardar configuración');
            }
        });
    });

    $('#btnCambiarClave').on('click', function () {
        Swal.fire({ icon: 'info', title: 'Cambiar contraseña', text: 'Esta funcionalidad estará disponible próximamente.', confirmButtonText: 'Entendido' });
    });

});
</script>

</body>
</html>
