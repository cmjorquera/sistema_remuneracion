<?php
session_start();

if (!isset($_SESSION['id_usuario'])) {
    echo '<script>top.location.replace("../login.php");</script>';
    exit;
}

require_once '../class/mysql.php';

function h(mixed $v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

$db = new MySQL('personal', '', '');
$db->consulta("SET NAMES 'utf8mb4'");

$lista_cc = [];
$res_cc = $db->consulta("SELECT id_articulo, id_ccosto FROM articulo_ccosto");
while ($row = $db->fetch_array($res_cc)) {
    $id_a = $row['id_articulo'];
    if (!isset($lista_cc[$id_a])) $lista_cc[$id_a] = [];
    $lista_cc[$id_a][] = $row['id_ccosto'];
}
$db->LimpiarConsulta();

$registros = [];
$res = $db->consulta("SELECT id_articulo, nom_articulo, fecha FROM articulo ORDER BY nom_articulo");
while ($row = $db->fetch_array($res)) {
    $registros[] = $row;
}
$db->LimpiarConsulta();
$db->CerrarConexion();
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Listado Artículos</title>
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
            <div class="tl-header__eyebrow"><i class="bi bi-file-earmark-text"></i> Documentos</div>
            <h1 class="tl-header__title">Artículos</h1>
            <p class="tl-header__sub">Gestiona los artículos disponibles para contratos.</p>
        </div>
        <div>
            <button type="button" class="par-action-btn" onclick="abrirArticulo(0)">
                <i class="bi bi-plus-lg"></i> Nuevo artículo
            </button>
        </div>
    </div>

    <div class="tl-card">
        <div class="px-3 pb-3 pt-2">
            <div class="table-responsive">
                <table id="tblArticulos" class="table table-sm table-hover align-middle w-100">
                    <thead style="background:#2d3748;color:#fff">
                        <tr>
                            <th style="width:52px" class="text-center">#</th>
                            <th>Nombre</th>
                            <th>Centros de Costo</th>
                            <th style="width:90px" class="text-center">Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($registros as $r): ?>
                    <tr>
                        <td class="text-center">
                            <span class="tl-avatar tl-avatar--num">?</span>
                        </td>
                        <td><?= h($r['nom_articulo']) ?></td>
                        <td class="text-muted small">
                            <?= h(isset($lista_cc[$r['id_articulo']]) ? implode(', ', $lista_cc[$r['id_articulo']]) : '') ?>
                        </td>
                        <td class="text-center">
                            <button type="button" class="par-action-btn me-1"
                                    onclick="abrirArticulo(<?= (int)$r['id_articulo'] ?>)" title="Editar">
                                <i class="bi bi-pencil-fill"></i>
                            </button>
                            <button type="button" class="par-action-btn par-action-btn--danger"
                                    onclick="eliminarArticulo(<?= (int)$r['id_articulo'] ?>)" title="Eliminar">
                                <i class="bi bi-trash3-fill"></i>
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

<!-- Modal artículo -->
<div class="modal fade" id="modalArticulo" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content" id="modalArticuloContenido">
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

const dt = $('#tblArticulos').DataTable({
    language: idioma, pageLength: 10,
    drawCallback: function () {
        let n = 1;
        this.api().rows({ page: 'current' }).nodes().each(function (row) {
            $(row).find('.tl-avatar--num').text(n++);
        });
    }
});

function abrirArticulo(id) {
    fetch('documento.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'id=' + id
    }).then(r => r.text()).then(html => {
        document.getElementById('modalArticuloContenido').innerHTML = html;
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalArticulo')).show();
        setTimeout(() => {
            const inp = document.getElementById('nombre');
            if (inp) inp.focus();
        }, 350);
    }).catch(() => {
        Swal.fire({ title: 'Error de conexión', icon: 'error', confirmButtonColor: '#2d3748' });
    });
}

function guardar_articulo(event) {
    if (event) event.preventDefault();
    const nombreInput     = document.getElementById('nombre');
    const editorInput     = document.getElementById('editor');
    const ccostoContainer = document.getElementById('ccosto-container');
    const bloqueContainer = document.getElementById('bloque-container');
    const bloqueSeleccionado = document.querySelector('input[name="orden"]:checked');
    const idArticulo      = document.getElementById('id').value.trim();
    const nombre          = nombreInput.value.trim();

    nombreInput.classList.remove('is-invalid');
    editorInput.classList.remove('is-invalid');
    ccostoContainer.classList.remove('border-danger');
    bloqueContainer.classList.remove('border-danger');

    if (!nombre) {
        nombreInput.classList.add('is-invalid');
        Swal.fire({ icon: 'warning', title: 'Nombre requerido', text: 'Debes ingresar un nombre para el artículo.', confirmButtonColor: '#2d3748' });
        return;
    }

    fetch('rescatarArticulo.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'nombre=' + encodeURIComponent(nombre) + '&id=' + encodeURIComponent(idArticulo)
    }).then(r => r.text()).then(resp => {
        if (resp.trim() === 'existe') {
            nombreInput.classList.add('is-invalid');
            Swal.fire({ icon: 'warning', title: 'Nombre duplicado', html: `Ya existe otro artículo con el nombre:<br><strong>${nombre}</strong>.`, confirmButtonColor: '#2d3748' });
            return;
        }
        continuarGuardado();
    }).catch(() => {
        Swal.fire({ icon: 'error', title: 'Error de red', confirmButtonColor: '#2d3748' });
    });

    function continuarGuardado() {
        if (!bloqueSeleccionado) {
            Swal.fire({ icon: 'warning', title: 'Ubicación requerida', text: 'Debes seleccionar Cabecera, Cuerpo o Pie.', confirmButtonColor: '#2d3748' });
            return;
        }
        const ccostosMarcados = Array.from(document.querySelectorAll('#ccosto-container input[type="checkbox"][name^="ccosto"]')).some(cb => cb.checked);
        if (!ccostosMarcados) {
            Swal.fire({ icon: 'warning', title: 'Centro de costo requerido', text: 'Debes seleccionar al menos un centro de costo.', confirmButtonColor: '#2d3748' });
            return;
        }
        if (!editorInput.value.trim()) {
            editorInput.classList.add('is-invalid');
            Swal.fire({ icon: 'warning', title: 'Contenido requerido', text: 'Debes escribir el contenido del artículo.', confirmButtonColor: '#2d3748' });
            return;
        }

        const formData = new FormData(document.getElementById('formulario'));
        fetch('grabar_articulos.php', { method: 'POST', body: formData })
            .then(r => r.text()).then(resp => {
                if (resp.trim() === 'ok') {
                    bootstrap.Modal.getInstance(document.getElementById('modalArticulo')).hide();
                    Swal.fire({ title: 'Guardado', icon: 'success', timer: 1400, timerProgressBar: true, showConfirmButton: false })
                        .then(() => location.reload());
                } else {
                    Swal.fire({ icon: 'error', title: 'Error al guardar', text: resp, confirmButtonColor: '#2d3748' });
                }
            }).catch(() => {
                Swal.fire({ icon: 'error', title: 'Error inesperado', confirmButtonColor: '#2d3748' });
            });
    }
}

function eliminarArticulo(id) {
    Swal.fire({
        icon: 'warning', title: '¿Eliminar este artículo?',
        html: '<strong>Esta acción es permanente.</strong> No podrás recuperarlo.',
        showCancelButton: true,
        confirmButtonText: 'Sí, eliminar', cancelButtonText: 'Cancelar',
        confirmButtonColor: '#dc3545', cancelButtonColor: '#64748b', reverseButtons: true
    }).then(r => {
        if (!r.isConfirmed) return;
        const fd = new FormData();
        fd.append('id', id);
        fetch('eliminarArticulo.php', { method: 'POST', body: fd })
            .then(r => r.text()).then(resp => {
                if (resp.trim() === 'ok') {
                    Swal.fire({ title: 'Eliminado', icon: 'success', timer: 1400, timerProgressBar: true, showConfirmButton: false })
                        .then(() => location.reload());
                } else {
                    Swal.fire({ icon: 'error', title: 'Error', text: resp, confirmButtonColor: '#2d3748' });
                }
            });
    });
}
</script>
</body>
</html>
