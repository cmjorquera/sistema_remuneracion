<?php
session_start();

if (!isset($_SESSION['id_usuario'])) {
    echo '<script>top.location.replace("../login.php");</script>';
    exit;
}

require_once '../class/mysql.php';

function h(string $valor): string {
    return htmlspecialchars($valor, ENT_QUOTES, 'UTF-8');
}

$db = new MySQL('personal', '', '');

$tipos_usuario = [];
$res_tipos = $db->consulta("SELECT id_usuario_tipo, nombre FROM usuario_tipo ORDER BY nombre");
while ($row = $db->fetch_array($res_tipos)) {
    $tipos_usuario[] = $row;
}
$db->LimpiarConsulta();

$colegios = [];
$res_colegios = $db->consulta("SELECT id_colegio, nom_colegio FROM colegio ORDER BY nom_colegio");
while ($row = $db->fetch_array($res_colegios)) {
    $colegios[] = $row;
}
$db->LimpiarConsulta();

$sql  = "SELECT u.id_usuario, u.nombre, u.usuario, u.clave, u.id_colegio, u.id_usuario_tipo, ";
$sql .= "u.identificador, u.num_recuperar, COALESCE(ut.nombre,'Sin tipo') AS tipo_usuario ";
$sql .= "FROM usuario u ";
$sql .= "LEFT JOIN usuario_tipo ut ON ut.id_usuario_tipo = u.id_usuario_tipo ";
$sql .= "ORDER BY u.nombre ASC, u.usuario ASC";
$res_usuarios = $db->consulta($sql);

$usuarios             = [];
$total_activos        = 0;
$total_no_activos     = 0;
$total_correos_pendientes = 0;
$total_correos_enviados   = 0;

while ($row = $db->fetch_array($res_usuarios)) {
    $row['estado']        = trim((string)$row['clave']) !== '' ? 'ACTIVO' : 'NO ACTIVO';
    $row['correo_valido'] = filter_var(trim((string)$row['usuario']), FILTER_VALIDATE_EMAIL) !== false;
    $row['correo_enviado'] = ((int)$row['num_recuperar'] > 0 || trim((string)$row['identificador']) !== '');
    if ($row['estado'] === 'ACTIVO') { $total_activos++; } else { $total_no_activos++; }
    if ($row['correo_enviado']) { $total_correos_enviados++; } else { $total_correos_pendientes++; }
    $usuarios[] = $row;
}
$db->LimpiarConsulta();
$db->CerrarConexion();
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Administrador de usuarios</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css">
<link rel="stylesheet" href="../css/tabla_dt.css?v=<?= filemtime(__DIR__ . '/../css/tabla_dt.css') ?>">
<link rel="stylesheet" href="../css/parametros.css?v=<?= filemtime(__DIR__ . '/../css/parametros.css') ?>">
<link rel="stylesheet" href="../css/cargandoDatos.css?v=<?= filemtime(__DIR__ . '/../css/cargandoDatos.css') ?>">
</head>
<body>
<?php include __DIR__ . '/../include/pantallaCargando.php'; ?>

<div class="tl-wrap">

    <!-- Header -->
    <div class="tl-header">
        <div>
            <div class="tl-header__eyebrow"><i class="bi bi-people-fill"></i> Parámetros</div>
            <h1 class="tl-header__title">Administrador de usuarios</h1>
            <p class="tl-header__sub">Listado general de usuarios con estado de activación y envío de correo de bienvenida.</p>
        </div>
        <div class="tl-header__actions">
            <button type="button" class="tl-btn tl-btn--primary" data-bs-toggle="modal" data-bs-target="#modalAgregarUsuario">
                <i class="bi bi-person-plus-fill"></i> Agregar usuario
            </button>
        </div>
    </div>

    <!-- KPI cards -->
    <div class="par-kpi-grid">
        <div class="par-kpi-card">
            <div class="par-kpi-label">Total usuarios</div>
            <div class="par-kpi-value"><?= count($usuarios) ?></div>
            <div class="par-kpi-detail">Registros en tabla usuario</div>
        </div>
        <div class="par-kpi-card">
            <div class="par-kpi-label">Activos</div>
            <div class="par-kpi-value"><?= $total_activos ?></div>
            <div class="par-kpi-detail">Con clave registrada</div>
        </div>
        <div class="par-kpi-card">
            <div class="par-kpi-label">No activos</div>
            <div class="par-kpi-value"><?= $total_no_activos ?></div>
            <div class="par-kpi-detail">Pendientes de activación</div>
        </div>
        <div class="par-kpi-card">
            <div class="par-kpi-label">Correos enviados</div>
            <div class="par-kpi-value"><?= $total_correos_enviados ?></div>
            <div class="par-kpi-detail">Invitaciones generadas</div>
        </div>
    </div>

    <!-- Tabla -->
    <div class="tl-card">
        <div class="tl-toolbar">
            <div class="tl-fpills-wrap" id="pills-estado">
                <button class="tl-fpill tl-fpill--active" data-estado="">Todos</button>
                <button class="tl-fpill" data-estado="ACTIVO">Activo</button>
                <button class="tl-fpill" data-estado="NO ACTIVO">No activo</button>
            </div>
            <div class="tl-toolbar__right">
                <input type="search" class="form-control form-control-sm" id="busqueda-usuario" placeholder="Buscar..." style="min-width:180px;">
            </div>
        </div>

        <div class="table-responsive">
            <table id="tblUsuarios" class="table table-hover mb-0" style="width:100%">
                <thead>
                    <tr>
                        <th style="width:44px">#</th>
                        <th>Nombre</th>
                        <th>Usuario</th>
                        <th>Tipo</th>
                        <th>Estado</th>
                        <th>Correo</th>
                        <th style="width:155px">Acción</th>
                        <th style="width:110px">Permisos</th>
                    </tr>
                </thead>
                <tbody>
<?php
$rowNum = 0;
foreach ($usuarios as $u):
    $rowNum++;
    $esActivo = $u['estado'] === 'ACTIVO';

    if ($esActivo) {
        $badgeEstado = '<span class="par-badge par-badge--activo"><i class="bi bi-check-circle-fill"></i> Activo</span>';
    } else {
        $badgeEstado = '<span class="par-badge par-badge--inactivo"><i class="bi bi-x-circle-fill"></i> No activo</span>';
    }

    if (!$u['correo_valido']) {
        $badgeCorreo = '<span class="par-badge par-badge--nocorreo"><i class="bi bi-slash-circle"></i> No es correo</span>';
        $labelBoton  = 'Sin correo';
        $btnDisabled = 'disabled';
    } elseif ($u['correo_enviado']) {
        $badgeCorreo = '<span class="par-badge par-badge--enviado"><i class="bi bi-envelope-check-fill"></i> Enviado</span>';
        $labelBoton  = 'Reenviar';
        $btnDisabled = '';
    } else {
        $badgeCorreo = '<span class="par-badge par-badge--pendiente"><i class="bi bi-envelope-exclamation-fill"></i> Pendiente</span>';
        $labelBoton  = 'Enviar bienvenida';
        $btnDisabled = '';
    }
?>
                    <tr data-estado="<?= h($u['estado']) ?>">
                        <td>
                            <div class="tl-avatar tl-avatar--num"><?= $rowNum ?></div>
                        </td>
                        <td>
                            <strong><?= h($u['nombre']) ?></strong><br>
                            <small class="text-muted">ID <?= (int)$u['id_usuario'] ?> · Colegio <?= (int)$u['id_colegio'] ?></small>
                        </td>
                        <td><?= h($u['usuario']) ?></td>
                        <td><?= h($u['tipo_usuario']) ?></td>
                        <td><?= $badgeEstado ?></td>
                        <td><?= $badgeCorreo ?></td>
                        <td>
                            <button type="button"
                                class="par-action-btn js-enviar-bienvenida"
                                data-id-usuario="<?= (int)$u['id_usuario'] ?>"
                                data-nombre="<?= h($u['nombre']) ?>"
                                data-email="<?= h($u['usuario']) ?>"
                                <?= $btnDisabled ?>
                            >
                                <i class="bi bi-envelope-arrow-up-fill"></i>
                                <?= h($labelBoton) ?>
                            </button>
                        </td>
                        <td>
                            <button type="button"
                                class="par-action-btn js-abrir-permisos"
                                data-id-usuario="<?= (int)$u['id_usuario'] ?>"
                                data-nombre="<?= h($u['nombre']) ?>"
                                title="Permisos de <?= h($u['nombre']) ?>"
                            >
                                <i class="bi bi-shield-lock-fill"></i>
                                Permisos
                            </button>
                        </td>
                    </tr>
<?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- ============================================================
     MODAL: Agregar usuario
     ============================================================ -->
<div class="modal fade" id="modalAgregarUsuario" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-person-plus-fill me-2"></i>Agregar usuario</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <form id="form_agregar_usuario">
                    <p class="text-muted mb-3" style="font-size:.85rem">Completa la información del usuario. Antes de guardar, el sistema mostrará un resumen de confirmación.</p>
                    <div class="row g-3">
                        <div class="col-12">
                            <div class="par-field-block">
                                <label for="nuevo_nombre">Nombre completo</label>
                                <input type="text" class="form-control" id="nuevo_nombre" name="nombre" maxlength="150" required>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="par-field-block">
                                <label for="nuevo_usuario">Correo o usuario de acceso</label>
                                <input type="email" class="form-control" id="nuevo_usuario" name="usuario" maxlength="150" required>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="par-field-block">
                                <label for="nuevo_tipo_usuario">Perfil</label>
                                <select class="form-select" id="nuevo_tipo_usuario" name="id_usuario_tipo" required>
                                    <option value="">Seleccione...</option>
                                    <?php foreach ($tipos_usuario as $t): ?>
                                    <option value="<?= (int)$t['id_usuario_tipo'] ?>"><?= h($t['nombre']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="par-field-block">
                                <label for="nuevo_id_colegio">Colegio</label>
                                <select class="form-select" id="nuevo_id_colegio" name="id_colegio" required>
                                    <option value="">Seleccione...</option>
                                    <?php foreach ($colegios as $c): ?>
                                    <option value="<?= (int)$c['id_colegio'] ?>"<?= (isset($_SESSION['id_colegio']) && (int)$_SESSION['id_colegio'] === (int)$c['id_colegio']) ? ' selected' : '' ?>>
                                        <?= h($c['nom_colegio']) ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="par-modal-note mt-3">
                        El usuario se crea sin clave inicial. Luego usa <strong>Enviar bienvenida</strong> para generar el token y permitir que defina su clave.
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="pm-btn-cancelar" data-bs-dismiss="modal">
                    <i class="bi bi-x-lg"></i> Cancelar
                </button>
                <button type="button" class="pm-btn-guardar" id="btn_guardar_usuario">
                    <i class="bi bi-floppy-fill"></i> Guardar usuario
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ============================================================
     MODAL: Permisos de usuario
     ============================================================ -->
<div class="modal fade" id="modalPermisos" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <div class="modal-title"><i class="bi bi-shield-lock-fill me-2"></i>Permisos de usuario</div>
                    <div class="modal-subtitle" id="pm-modal-subtitle">Cargando...</div>
                </div>
                <button type="button" class="btn-close ms-auto" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body" id="pm-modal-body">
                <div class="pm-loading">
                    <div class="spinner-border text-primary" role="status"></div>
                    <span>Cargando configuración de permisos...</span>
                </div>
            </div>
            <div class="modal-footer">
                <span class="pm-footer-info" id="pm-footer-info"></span>
                <div class="d-flex gap-2">
                    <button type="button" class="pm-btn-cancelar" data-bs-dismiss="modal">
                        <i class="bi bi-x-lg"></i> Cancelar
                    </button>
                    <button type="button" class="pm-btn-guardar" id="btn-guardar-permisos" disabled>
                        <i class="bi bi-floppy-fill"></i> Guardar permisos
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
$(function () {

    /* ── DataTable ───────────────────────────────────────────── */
    var activeEstado = '';

    $.fn.dataTable.ext.search.push(function (settings, data, dataIndex) {
        if (settings.nTable.id !== 'tblUsuarios') return true;
        if (activeEstado === '') return true;
        var estado = $(dt.row(dataIndex).node()).data('estado') || '';
        return estado === activeEstado;
    });

    var dt = $('#tblUsuarios').DataTable({
        orderCellsTop: true,
        pagingType:    'simple_numbers',
        order:         [[1, 'asc']],
        columnDefs: [
            { orderable: false, searchable: false, targets: [0, 6, 7] }
        ],
        language: {
            decimal:     ',',
            thousands:   '.',
            info:        'Mostrando _START_ a _END_ de _TOTAL_ usuarios',
            infoEmpty:   'Sin resultados',
            infoFiltered:'(filtrado de _MAX_ total)',
            lengthMenu:  'Mostrar _MENU_ registros',
            zeroRecords: 'No se encontraron usuarios',
            emptyTable:  'No hay usuarios registrados',
            paginate:    { first: '«', last: '»', next: '›', previous: '‹' }
        },
        drawCallback: function () {
            var info  = this.api().page.info();
            var start = info.start;
            $(this.api().column(0).nodes()).each(function (i) {
                $(this).find('.tl-avatar--num').text(start + i + 1);
            });
            if (window.__ocultarCargando) window.__ocultarCargando();
        },
        initComplete: function () {
            if (window.__ocultarCargando) window.__ocultarCargando();
            $('#pantalla-cargando').fadeOut(200);
        }
    });

    /* búsqueda manual */
    $('#busqueda-usuario').on('input', function () {
        dt.search($(this).val()).draw();
    });

    /* pills estado */
    $('#pills-estado').on('click', '.tl-fpill', function () {
        $('#pills-estado .tl-fpill').removeClass('tl-fpill--active');
        $(this).addClass('tl-fpill--active');
        activeEstado = $(this).data('estado');
        dt.draw();
    });

    /* ── Modal agregar usuario ───────────────────────────────── */
    var instanciaModalAgregar = bootstrap.Modal.getOrCreateInstance(document.getElementById('modalAgregarUsuario'));

    function selTexto(sel) {
        return $(sel + ' option:selected').text() || '';
    }

    function alertValidacion(msg) {
        Swal.fire({
            title: 'Validación de información',
            html: '<div class="pm-swal-html"><p>' + msg + '</p><div class="pm-swal-panel"><strong>Campos obligatorios</strong><br>Nombre, correo, perfil y colegio.</div></div>',
            icon: 'warning',
            confirmButtonText: 'Entendido',
            confirmButtonColor: '#2d3748',
            customClass: { popup: 'pm-swal-popup', title: 'pm-swal-title' }
        });
    }

    $('#btn_guardar_usuario').on('click', function () {
        var datos = {
            nombre:          $.trim($('#nuevo_nombre').val()),
            usuario:         $.trim($('#nuevo_usuario').val()),
            id_usuario_tipo: $('#nuevo_tipo_usuario').val(),
            id_colegio:      $('#nuevo_id_colegio').val()
        };
        if (!datos.nombre || !datos.usuario || !datos.id_usuario_tipo || !datos.id_colegio) {
            alertValidacion('Debes completar la información del nuevo usuario antes de continuar.');
            return;
        }
        var tipoTexto    = selTexto('#nuevo_tipo_usuario');
        var colegioTexto = selTexto('#nuevo_id_colegio');

        Swal.fire({
            title: 'Confirmar creación',
            html: '<div class="pm-swal-html"><p>Revisa los datos antes de crear el usuario.</p>' +
                '<div class="pm-swal-panel"><table class="pm-swal-table">' +
                '<tr><th>Nombre</th><td>' + $('<div>').text(datos.nombre).html() + '</td></tr>' +
                '<tr><th>Usuario</th><td>' + $('<div>').text(datos.usuario).html() + '</td></tr>' +
                '<tr><th>Perfil</th><td>' + $('<div>').text(tipoTexto).html() + '</td></tr>' +
                '<tr><th>Colegio</th><td>' + $('<div>').text(colegioTexto).html() + '</td></tr>' +
                '</table></div></div>',
            icon: 'question',
            showCancelButton:   true,
            confirmButtonText:  'Sí, guardar',
            cancelButtonText:   'Cancelar',
            confirmButtonColor: '#2d3748',
            cancelButtonColor:  '#64748b',
            customClass: { popup: 'pm-swal-popup', title: 'pm-swal-title' }
        }).then(function (r) {
            if (!r.isConfirmed) return;
            $.ajax({ url: 'ajax/crear_usuario.php', type: 'POST', dataType: 'json', data: datos })
                .done(function (res) {
                    if (!res || !res.ok) {
                        Swal.fire({ title: 'No fue posible crear', text: res && res.mensaje ? res.mensaje : 'Problema al crear el usuario.', icon: 'error', confirmButtonColor: '#2d3748', customClass: { popup: 'pm-swal-popup', title: 'pm-swal-title' } });
                        return;
                    }
                    instanciaModalAgregar.hide();
                    $('#form_agregar_usuario')[0].reset();
                    Swal.fire({
                        title: 'Usuario creado',
                        html: '<div class="pm-swal-html"><p>' + $('<div>').text(res.mensaje).html() + '</p><div class="pm-swal-panel">Ahora puedes usar <strong>Enviar bienvenida</strong> para generar el acceso inicial.</div></div>',
                        icon: 'success',
                        confirmButtonColor: '#2d3748',
                        customClass: { popup: 'pm-swal-popup', title: 'pm-swal-title' }
                    }).then(function () { window.location.reload(); });
                })
                .fail(function (xhr) {
                    Swal.fire({ title: 'Error de conexión', text: String(xhr.responseText || '').substring(0, 250), icon: 'error', confirmButtonColor: '#2d3748', customClass: { popup: 'pm-swal-popup', title: 'pm-swal-title' } });
                });
        });
    });

    /* ── Enviar bienvenida ───────────────────────────────────── */
    $(document).on('click', '.js-enviar-bienvenida', function () {
        var $btn     = $(this);
        var idUsuario = $btn.data('id-usuario');
        var nombre   = $btn.data('nombre');
        var email    = $btn.data('email');

        Swal.fire({
            title: 'Enviar bienvenida',
            text:  'Se enviará un correo de bienvenida a ' + nombre + ' (' + email + ').',
            icon:  'question',
            showCancelButton: true,
            confirmButtonText: 'Enviar',
            cancelButtonText:  'Cancelar',
            confirmButtonColor: '#2d3748'
        }).then(function (r) {
            if (!r.isConfirmed) return;
            $btn.prop('disabled', true);
            $.ajax({ url: 'ajax/enviar_bienvenida.php', type: 'POST', dataType: 'json', data: { id_usuario: idUsuario } })
                .done(function (res) {
                    if (res && res.ok) {
                        Swal.fire({ title: 'Correo enviado', text: res.mensaje, icon: 'success', confirmButtonColor: '#2d3748' })
                            .then(function () { window.location.reload(); });
                        return;
                    }
                    Swal.fire({ title: 'No fue posible enviar', text: res && res.mensaje ? res.mensaje : 'Problema al enviar el correo.', icon: 'error', confirmButtonColor: '#2d3748' });
                    $btn.prop('disabled', false);
                })
                .fail(function (xhr) {
                    Swal.fire({ title: 'Error de conexión', text: String(xhr.responseText || '').substring(0, 250), icon: 'error', confirmButtonColor: '#2d3748' });
                    $btn.prop('disabled', false);
                });
        });
    });

    /* ── Modal permisos ─────────────────────────────────────── */
    var pmIdUsuarioActual = 0;
    var pmNombreActual    = '';
    var pmMenuVTodos      = [];
    var instanciaModalPermisos = bootstrap.Modal.getOrCreateInstance(document.getElementById('modalPermisos'));

    function escH(str) { return $('<div>').text(String(str || '')).html(); }

    function pmInt(v) { return parseInt(v, 10) || 0; }

    function contarMV(items) {
        var total = 0, activos = 0;
        function walk(arr) {
            if (!arr) return;
            for (var i = 0; i < arr.length; i++) {
                total++;
                if (arr[i].permiso) activos++;
                walk(arr[i].children);
            }
        }
        walk(items);
        return { total: total, activos: activos };
    }

    function renderItem(item, nivel) {
        var cls  = 'pm-mv-item pm-n' + nivel;
        var icon = item.icono ? item.icono : 'bi bi-circle';
        var pag  = item.pagina ? item.pagina : '';
        var chk  = item.permiso ? ' checked' : '';
        var html =
            '<div class="' + cls + '">' +
                '<div class="pm-mv-info">' +
                    '<i class="' + escH(icon) + '"></i>' +
                    '<div class="pm-mv-texts">' +
                        '<span>' + escH(item.menu) + '</span>' +
                        (pag ? '<small>' + escH(pag) + '</small>' : '') +
                    '</div>' +
                '</div>' +
                '<label class="pm-switch">' +
                    '<input type="checkbox" class="pm-sw-mv" value="' + pmInt(item.id_menu_v) + '"' + chk + '>' +
                    '<span class="pm-sw-track"><span class="pm-sw-thumb"></span></span>' +
                '</label>' +
            '</div>';
        if (item.children && item.children.length) {
            for (var j = 0; j < item.children.length; j++) {
                html += renderItem(item.children[j], nivel + 1);
            }
        }
        return html;
    }

    function collectIds(items) {
        if (!items) return;
        for (var k = 0; k < items.length; k++) {
            pmMenuVTodos.push(pmInt(items[k].id_menu_v));
            collectIds(items[k].children);
        }
    }

    function renderPanel(data) {
        pmMenuVTodos = [];
        var menus = data.menus_h || [];
        var totalH = menus.length, activosH = 0;
        var totalV = 0, activosV = 0;

        for (var i = 0; i < menus.length; i++) {
            if (menus[i].activo) activosH++;
            var cv = contarMV(menus[i].menus_v);
            totalV  += cv.total;
            activosV += cv.activos;
        }

        var html =
            '<div class="pm-stats">' +
                '<span class="pm-stat-pill pm-stat-pill-blue"><i class="bi bi-layout-sidebar-inset"></i> ' + activosH + ' / ' + totalH + ' menús activos</span>' +
                '<span class="pm-stat-pill pm-stat-pill-gray"><i class="bi bi-list-ul"></i> ' + activosV + ' / ' + totalV + ' opciones visibles</span>' +
            '</div>';

        for (var i = 0; i < menus.length; i++) {
            var mh     = menus[i];
            var activo = mh.activo ? 1 : 0;
            var chkMH  = activo ? ' checked' : '';
            var inact  = activo ? '' : ' pm-inactive';
            var icon   = mh.icono ? mh.icono : 'bi bi-folder';
            var cv2    = contarMV(mh.menus_v);

            collectIds(mh.menus_v);

            html += '<div class="pm-mh-block' + inact + '" data-id-mh="' + pmInt(mh.id_menu_h) + '">';
            html +=
                '<div class="pm-mh-head">' +
                    '<div class="pm-mh-title">' +
                        '<div class="pm-mh-icon"><i class="' + escH(icon) + '"></i></div>' +
                        '<div>' +
                            '<strong>' + escH(mh.menu) + '</strong>' +
                            '<small>' + cv2.activos + ' / ' + cv2.total + ' opciones</small>' +
                        '</div>' +
                    '</div>' +
                    '<div class="pm-mh-right">' +
                        '<label class="pm-switch pm-switch-lg" title="Activar / desactivar menú">' +
                            '<input type="checkbox" class="pm-sw-mh" value="' + pmInt(mh.id_menu_h) + '"' + chkMH + '>' +
                            '<span class="pm-sw-track"><span class="pm-sw-thumb"></span></span>' +
                        '</label>' +
                        '<i class="bi bi-chevron-down pm-chevron"></i>' +
                    '</div>' +
                '</div>';

            html += '<div class="pm-mv-tree">';
            if (!mh.menus_v || mh.menus_v.length === 0) {
                html += '<div class="pm-mv-empty">Este menú no tiene opciones verticales.</div>';
            } else {
                for (var j = 0; j < mh.menus_v.length; j++) {
                    html += renderItem(mh.menus_v[j], 1);
                }
            }
            html += '</div></div>';
        }

        $('#pm-modal-body').html(html);
        $('#pm-footer-info').text('Usuario ID ' + pmIdUsuarioActual + '  ·  ' + totalH + ' menús  ·  ' + totalV + ' opciones');
        $('#btn-guardar-permisos').prop('disabled', false);

        $('#pm-modal-body').off('click', '.pm-mh-head').on('click', '.pm-mh-head', function (e) {
            if ($(e.target).closest('.pm-switch').length) return;
            $(this).closest('.pm-mh-block').toggleClass('pm-open');
        });
        $('#pm-modal-body').off('change', '.pm-sw-mh').on('change', '.pm-sw-mh', function () {
            var $block = $(this).closest('.pm-mh-block');
            $block.toggleClass('pm-inactive', !$(this).is(':checked'));
        });
    }

    $(document.getElementById('modalPermisos')).on('hidden.bs.modal', function () {
        pmIdUsuarioActual = 0;
        pmNombreActual    = '';
        pmMenuVTodos      = [];
        $('#pm-modal-subtitle').text('Cargando...');
        $('#pm-modal-body').html('<div class="pm-loading"><div class="spinner-border text-primary" role="status"></div><span>Cargando configuración de permisos...</span></div>');
        $('#pm-footer-info').text('');
        $('#btn-guardar-permisos').prop('disabled', true).html('<i class="bi bi-floppy-fill"></i> Guardar permisos');
    });

    $(document).on('click', '.js-abrir-permisos', function () {
        var $btn = $(this);
        pmIdUsuarioActual = parseInt($btn.data('id-usuario'), 10);
        pmNombreActual    = $btn.data('nombre') || 'Usuario';

        $('#pm-modal-subtitle').text(pmNombreActual + '  ·  ID ' + pmIdUsuarioActual);
        $('#btn-guardar-permisos').prop('disabled', true);
        $('#pm-modal-body').html('<div class="pm-loading"><div class="spinner-border text-primary" role="status"></div><span>Cargando configuración de permisos...</span></div>');

        instanciaModalPermisos.show();

        $.ajax({ url: 'ajax/permisos_cargar.php', type: 'POST', dataType: 'json', data: { id_usuario: pmIdUsuarioActual } })
            .done(function (res) {
                if (!res || !res.ok) {
                    $('#pm-modal-body').html('<div class="alert alert-danger m-3">' + escH(res && res.mensaje ? res.mensaje : 'No fue posible cargar los permisos.') + '</div>');
                    return;
                }
                renderPanel(res);
            })
            .fail(function (xhr) {
                $('#pm-modal-body').html('<div class="alert alert-danger m-3" style="white-space:pre-wrap;font-size:12px;">' + escH('HTTP ' + xhr.status + ' — ' + String(xhr.responseText || '').substring(0, 600)) + '</div>');
            });
    });

    $(document).on('click', '#btn-guardar-permisos', function () {
        if (!pmIdUsuarioActual) return;

        var menuH = [];
        $('#pm-modal-body .pm-sw-mh:checked').each(function () { menuH.push(pmInt($(this).val())); });
        var menuV = [];
        $('#pm-modal-body .pm-sw-mv:checked').each(function () { menuV.push(pmInt($(this).val())); });

        $('#btn-guardar-permisos').prop('disabled', true).html('<i class="bi bi-arrow-repeat spin"></i> Guardando...');

        $.ajax({
            url:  'ajax/permisos_guardar.php',
            type: 'POST',
            dataType: 'json',
            data: { id_usuario: pmIdUsuarioActual, 'menu_h[]': menuH, 'menu_v[]': menuV, 'menu_v_todos[]': pmMenuVTodos }
        }).done(function (res) {
            $('#btn-guardar-permisos').prop('disabled', false).html('<i class="bi bi-floppy-fill"></i> Guardar permisos');
            if (!res || !res.ok) {
                Swal.fire({ title: 'No fue posible guardar', text: res && res.mensaje ? res.mensaje : 'Ocurrió un problema.', icon: 'error', confirmButtonColor: '#2d3748', customClass: { popup: 'pm-swal-popup', title: 'pm-swal-title' } });
                return;
            }
            Swal.fire({
                title: 'Permisos guardados',
                text:  'Los permisos de ' + pmNombreActual + ' fueron actualizados correctamente.',
                icon:  'success',
                confirmButtonColor: '#2d3748',
                customClass: { popup: 'pm-swal-popup', title: 'pm-swal-title' }
            }).then(function () { instanciaModalPermisos.hide(); });
        }).fail(function (xhr) {
            $('#btn-guardar-permisos').prop('disabled', false).html('<i class="bi bi-floppy-fill"></i> Guardar permisos');
            Swal.fire({ title: 'Error de conexión', text: String(xhr.responseText || '').substring(0, 250), icon: 'error', confirmButtonColor: '#2d3748', customClass: { popup: 'pm-swal-popup', title: 'pm-swal-title' } });
        });
    });

});
</script>
</body>
</html>
