<?php
session_start();

if (!isset($_SESSION['id_usuario'])) {
    echo '<script>top.location.replace("../login.php");</script>';
    exit;
}

require_once '../class/mysql.php';

function h(string $v): string {
    return htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
}

$db     = new MySQL('personal', '', '');
$items  = [];
$c = $db->consulta("SELECT id_hora_no_lectiva, nom_hora_no_lectiva FROM hora_no_lectiva ORDER BY nom_hora_no_lectiva");
while ($row = $db->fetch_array($c)) {
    $items[] = $row;
}
$db->LimpiarConsulta();
$db->CerrarConexion();
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Horas no lectivas</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css">
<link rel="stylesheet" href="../css/tabla_dt.css?v=<?= filemtime(__DIR__ . '/../css/tabla_dt.css') ?>">
<link rel="stylesheet" href="../css/parametros.css?v=<?= filemtime(__DIR__ . '/../css/parametros.css') ?>">
<link rel="stylesheet" href="../css/cargandoDatos.css?v=<?= filemtime(__DIR__ . '/../css/cargandoDatos.css') ?>">
</head>
<body>
<?php include __DIR__ . '/../include/pantallaCargando.php'; ?>

<div class="tl-wrap">
    <div class="tl-header">
        <div>
            <div class="tl-header__eyebrow"><i class="bi bi-clock-fill"></i> Parámetros</div>
            <h1 class="tl-header__title">Horas no lectivas</h1>
            <p class="tl-header__sub">Tipos de hora no lectiva disponibles en el sistema.</p>
        </div>
        <div class="tl-header__actions">
            <button type="button" class="tl-btn tl-btn--primary" data-bs-toggle="modal" data-bs-target="#modalAgregarItem">
                <i class="bi bi-plus-lg"></i> Agregar
            </button>
        </div>
    </div>

    <div class="tl-card">
        <div class="table-responsive">
            <table id="tblHorasNL" class="table table-hover mb-0" style="width:100%">
                <thead>
                    <tr>
                        <th style="width:44px">#</th>
                        <th>Nombre hora no lectiva</th>
                        <th style="width:100px">Acción</th>
                    </tr>
                </thead>
                <tbody>
<?php foreach ($items as $i => $item): ?>
                    <tr data-id="<?= (int)$item['id_hora_no_lectiva'] ?>">
                        <td><div class="tl-avatar tl-avatar--num"><?= $i + 1 ?></div></td>
                        <td><?= h($item['nom_hora_no_lectiva']) ?></td>
                        <td>
                            <button type="button" class="par-action-btn js-editar-item"
                                data-id="<?= (int)$item['id_hora_no_lectiva'] ?>"
                                data-nombre="<?= h($item['nom_hora_no_lectiva']) ?>">
                                <i class="bi bi-pencil-fill"></i>
                            </button>
                            <button type="button" class="par-action-btn par-action-btn--danger js-borrar-item"
                                data-id="<?= (int)$item['id_hora_no_lectiva'] ?>"
                                data-nombre="<?= h($item['nom_hora_no_lectiva']) ?>">
                                <i class="bi bi-trash-fill"></i>
                            </button>
                        </td>
                    </tr>
<?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal agregar/editar -->
<div class="modal fade" id="modalAgregarItem" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-sm">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalItemTitulo">Agregar hora no lectiva</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="item_id" value="0">
                <div class="par-field-block">
                    <label for="item_nombre">Nombre</label>
                    <input type="text" class="form-control" id="item_nombre" maxlength="120" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="pm-btn-cancelar" data-bs-dismiss="modal"><i class="bi bi-x-lg"></i> Cancelar</button>
                <button type="button" class="pm-btn-guardar" id="btn_guardar_item"><i class="bi bi-floppy-fill"></i> Guardar</button>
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
    var dt = $('#tblHorasNL').DataTable({
        pagingType: 'simple_numbers',
        order: [[1, 'asc']],
        columnDefs: [{ orderable: false, targets: [0, 2] }],
        language: { decimal: ',', thousands: '.', info: 'Mostrando _START_ a _END_ de _TOTAL_', infoEmpty: 'Sin resultados', lengthMenu: 'Mostrar _MENU_', zeroRecords: 'No se encontraron registros', emptyTable: 'Sin datos', paginate: { first: '«', last: '»', next: '›', previous: '‹' } },
        drawCallback: function () {
            var start = this.api().page.info().start;
            $(this.api().column(0).nodes()).each(function (i) { $(this).find('.tl-avatar--num').text(start + i + 1); });
            if (window.__ocultarCargando) window.__ocultarCargando();
        },
        initComplete: function () { if (window.__ocultarCargando) window.__ocultarCargando(); }
    });

    var modal = bootstrap.Modal.getOrCreateInstance(document.getElementById('modalAgregarItem'));

    /* abrir para agregar */
    $('[data-bs-target="#modalAgregarItem"]').on('click', function () {
        $('#modalItemTitulo').text('Agregar hora no lectiva');
        $('#item_id').val('0');
        $('#item_nombre').val('');
    });

    /* abrir para editar */
    $(document).on('click', '.js-editar-item', function () {
        $('#modalItemTitulo').text('Editar hora no lectiva');
        $('#item_id').val($(this).data('id'));
        $('#item_nombre').val($(this).data('nombre'));
        modal.show();
    });

    /* guardar */
    $('#btn_guardar_item').on('click', function () {
        var id     = parseInt($('#item_id').val(), 10) || 0;
        var nombre = $.trim($('#item_nombre').val());
        if (!nombre) { Swal.fire({ title: 'Atención', text: 'El nombre es obligatorio.', icon: 'warning', confirmButtonColor: '#2d3748' }); return; }
        $.post('ajax/hora_no_lectiva.php', { accion: id > 0 ? 'editar' : 'agregar', id: id, nombre: nombre }, function (res) {
            if (!res || !res.ok) { Swal.fire({ title: 'Error', text: res && res.mensaje ? res.mensaje : 'No fue posible guardar.', icon: 'error', confirmButtonColor: '#2d3748' }); return; }
            modal.hide();
            Swal.fire({ title: 'Guardado', text: res.mensaje, icon: 'success', timer: 1400, showConfirmButton: false }).then(function () { location.reload(); });
        }, 'json').fail(function () { Swal.fire({ title: 'Error', text: 'Error de conexión.', icon: 'error', confirmButtonColor: '#2d3748' }); });
    });

    /* borrar */
    $(document).on('click', '.js-borrar-item', function () {
        var id = $(this).data('id'), nombre = $(this).data('nombre');
        Swal.fire({ title: '¿Eliminar?', text: 'Se eliminará "' + nombre + '".', icon: 'warning', showCancelButton: true, confirmButtonColor: '#991b1b', cancelButtonColor: '#64748b', confirmButtonText: 'Sí, eliminar', cancelButtonText: 'Cancelar' })
            .then(function (r) {
                if (!r.isConfirmed) return;
                $.post('ajax/hora_no_lectiva.php', { accion: 'borrar', id: id }, function (res) {
                    if (!res || !res.ok) { Swal.fire({ title: 'Error', text: res && res.mensaje ? res.mensaje : 'No fue posible eliminar.', icon: 'error', confirmButtonColor: '#2d3748' }); return; }
                    Swal.fire({ title: 'Eliminado', text: res.mensaje, icon: 'success', timer: 1400, showConfirmButton: false }).then(function () { location.reload(); });
                }, 'json');
            });
    });
});
</script>
</body>
</html>
