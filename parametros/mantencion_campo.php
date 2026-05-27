<?php
session_start();

if (!isset($_SESSION['id_usuario'])) {
    echo '<script>top.location.replace("../login.php");</script>';
    exit;
}

require_once '../class/mysql.php';

$op = isset($_GET['op']) ? (int)$_GET['op'] : 1;

$configs = [
    1 => [
        'titulo'  => 'Horas no lectivas',
        'tabla'   => 'hora_no_lectiva',
        'idCampo' => 'id_hora_no_lectiva',
        'nomCampo'=> 'nom_hora_no_lectiva',
        'label'   => 'Hora no lectiva',
    ],
];

$cfg = $configs[$op] ?? $configs[1];

$db = new MySQL('personal', '', '');
$db->consulta("SET NAMES 'utf8mb4'");
$registros = [];
$res = $db->consulta("SELECT `{$cfg['idCampo']}`, `{$cfg['nomCampo']}` FROM `{$cfg['tabla']}` ORDER BY `{$cfg['nomCampo']}`");
while ($res && ($row = $db->fetch_array($res))) $registros[] = $row;

function h(mixed $v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($cfg['titulo']) ?></title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css">
<link rel="stylesheet" href="../css/tabla_dt.css?v=<?= filemtime(__DIR__ . '/../css/tabla_dt.css') ?>">
<link rel="stylesheet" href="../css/parametros.css?v=<?= filemtime(__DIR__ . '/../css/parametros.css') ?>">
</head>
<body>
<div class="tl-wrap">

    <div class="tl-header">
        <div>
            <div class="tl-header__eyebrow"><i class="bi bi-list-ul"></i> Parámetros</div>
            <h1 class="tl-header__title"><?= h($cfg['titulo']) ?></h1>
            <p class="tl-header__sub">Administra los valores base del campo <em><?= h($cfg['label']) ?></em>.</p>
        </div>
        <div>
            <button type="button" class="par-action-btn" onclick="abrirModal(0,'')">
                <i class="bi bi-plus-lg"></i> Nuevo registro
            </button>
        </div>
    </div>

    <div class="tl-card">
        <div class="px-3 pb-3 pt-2">
            <div class="table-responsive">
                <table id="tblCampo" class="table table-sm table-hover align-middle w-100">
                    <thead style="background:#2d3748;color:#fff">
                        <tr>
                            <th style="width:52px" class="text-center">#</th>
                            <th><?= h($cfg['label']) ?></th>
                            <th style="width:70px" class="text-center">Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($registros as $r): ?>
                        <tr>
                            <td class="text-center">
                                <span class="tl-avatar tl-avatar--num">?</span>
                            </td>
                            <td><?= h($r[$cfg['nomCampo']]) ?></td>
                            <td class="text-center">
                                <button type="button" class="par-action-btn"
                                        onclick="abrirModal(<?= (int)$r[$cfg['idCampo']] ?>, '<?= h(addslashes($r[$cfg['nomCampo']])) ?>')">
                                    <i class="bi bi-pencil-fill"></i>
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>

<!-- Modal agregar/editar -->
<div class="modal fade" id="modalCampo" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header" style="background:linear-gradient(135deg,#2d3748,#4a5568);color:#fff">
                <h5 class="modal-title fw-bold" id="modalCampoTitulo">Nuevo registro</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="mc_id" value="0">
                <div class="mb-3">
                    <label for="mc_nombre" class="form-label fw-semibold"><?= h($cfg['label']) ?></label>
                    <input type="text" id="mc_nombre" class="form-control" maxlength="120" autofocus>
                </div>
            </div>
            <div class="modal-footer d-flex justify-content-between align-items-center">
                <button type="button" class="btn btn-outline-danger btn-sm" id="btnEliminar" onclick="eliminarRegistro()" style="display:none!important">
                    <i class="bi bi-trash-fill me-1"></i> Eliminar
                </button>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn-calc-primary" onclick="guardarRegistro()">
                        <i class="bi bi-floppy-fill"></i> Guardar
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
const idioma = {
    sProcessing:"Procesando...", sLengthMenu:"Mostrar _MENU_ registros", sZeroRecords:"Sin resultados",
    sEmptyTable:"Sin datos", sInfo:"_START_–_END_ de _TOTAL_", sInfoEmpty:"0 registros",
    sInfoFiltered:"(filtrado de _MAX_)", sSearch:"Buscar:", oPaginate:{sFirst:"«",sLast:"»",sNext:"›",sPrevious:"‹"}
};

const dt = $('#tblCampo').DataTable({
    language: idioma, pageLength: 10,
    drawCallback: function () {
        let n = 1;
        this.api().rows({ page: 'current' }).nodes().each(function (row) {
            $(row).find('.tl-avatar--num').text(n++);
        });
    }
});

function abrirModal(id, nombre) {
    $('#mc_id').val(id);
    $('#mc_nombre').val(nombre);
    $('#modalCampoTitulo').text(id > 0 ? 'Editar registro' : 'Nuevo registro');
    const btnElim = document.getElementById('btnEliminar');
    if (id > 0) { btnElim.style.removeProperty('display'); }
    else        { btnElim.style.display = 'none'; }
    bootstrap.Modal.getOrCreateInstance(document.getElementById('modalCampo')).show();
    setTimeout(() => document.getElementById('mc_nombre').focus(), 300);
}

function guardarRegistro() {
    const id     = parseInt($('#mc_id').val()) || 0;
    const nombre = $('#mc_nombre').val().trim();
    if (!nombre) {
        $('#mc_nombre').addClass('is-invalid');
        return;
    }
    $('#mc_nombre').removeClass('is-invalid');
    const accion = id > 0 ? 'editar' : 'agregar';
    const data   = { accion, nombre };
    if (id > 0) data.id = id;

    fetch('ajax/hora_no_lectiva.php', {
        method: 'POST', headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(data)
    }).then(r => r.json()).then(res => {
        if (res.ok) {
            bootstrap.Modal.getInstance(document.getElementById('modalCampo')).hide();
            Swal.fire({ title: 'Guardado', icon: 'success', timer: 1400, timerProgressBar: true, showConfirmButton: false })
                .then(() => location.reload());
        } else {
            Swal.fire({ title: 'Error', html: res.mensaje, icon: 'error', confirmButtonColor: '#2d3748' });
        }
    }).catch(() => {
        Swal.fire({ title: 'Error de conexión', icon: 'error', confirmButtonColor: '#2d3748' });
    });
}

function eliminarRegistro() {
    const id = parseInt($('#mc_id').val()) || 0;
    if (!id) return;
    Swal.fire({
        title: '¿Eliminar este registro?', icon: 'warning', showCancelButton: true,
        confirmButtonText: 'Sí, eliminar', cancelButtonText: 'Cancelar',
        confirmButtonColor: '#dc3545', cancelButtonColor: '#64748b', reverseButtons: true
    }).then(r => {
        if (!r.isConfirmed) return;
        fetch('ajax/hora_no_lectiva.php', {
            method: 'POST', headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ accion: 'borrar', id })
        }).then(r => r.json()).then(res => {
            if (res.ok) {
                bootstrap.Modal.getInstance(document.getElementById('modalCampo')).hide();
                Swal.fire({ title: 'Eliminado', icon: 'success', timer: 1400, timerProgressBar: true, showConfirmButton: false })
                    .then(() => location.reload());
            } else {
                Swal.fire({ title: 'No se puede eliminar', html: res.mensaje, icon: 'warning', confirmButtonColor: '#2d3748' });
            }
        });
    });
}

document.getElementById('mc_nombre').addEventListener('keydown', function (e) {
    if (e.key === 'Enter') guardarRegistro();
});
</script>
</body>
</html>
