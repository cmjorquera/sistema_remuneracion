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

$registros = [];
$res = $db->consulta(
    "SELECT c.id_contrato, c.nombre_contrato, c.fecha, COUNT(ca.id_articulo) AS total_articulos
     FROM contrato c
     LEFT JOIN contrato_articulo ca ON c.id_contrato = ca.id_contrato
     WHERE c.eliminado = 'no'
     GROUP BY c.id_contrato, c.nombre_contrato, c.fecha
     ORDER BY c.nombre_contrato"
);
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
<title>Listado Contratos</title>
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
            <div class="tl-header__eyebrow"><i class="bi bi-file-earmark-ruled"></i> Documentos</div>
            <h1 class="tl-header__title">Contratos</h1>
            <p class="tl-header__sub">Administra los contratos y sus artículos asociados.</p>
        </div>
        <div>
            <button type="button" class="par-action-btn" onclick="abrirContrato(0)">
                <i class="bi bi-plus-lg"></i> Nuevo contrato
            </button>
        </div>
    </div>

    <div class="tl-card">
        <div class="px-3 pb-3 pt-2">
            <div class="table-responsive">
                <table id="tblContratos" class="table table-sm table-hover align-middle w-100">
                    <thead style="background:#2d3748;color:#fff">
                        <tr>
                            <th style="width:52px" class="text-center">#</th>
                            <th>Nombre contrato</th>
                            <th style="width:120px">Fecha</th>
                            <th style="width:90px" class="text-center">Artículos</th>
                            <th style="width:90px" class="text-center">Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($registros as $r): ?>
                    <tr>
                        <td class="text-center">
                            <span class="tl-avatar tl-avatar--num">?</span>
                        </td>
                        <td><?= h($r['nombre_contrato']) ?></td>
                        <td><?= h($r['fecha']) ?></td>
                        <td class="text-center">
                            <span class="badge bg-secondary"><?= (int)$r['total_articulos'] ?></span>
                        </td>
                        <td class="text-center">
                            <button type="button" class="par-action-btn me-1"
                                    onclick="abrirContrato(<?= (int)$r['id_contrato'] ?>)" title="Editar">
                                <i class="bi bi-pencil-fill"></i>
                            </button>
                            <button type="button" class="par-action-btn par-action-btn--danger"
                                    onclick="eliminarContrato(<?= (int)$r['id_contrato'] ?>)" title="Eliminar">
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

<!-- Modal contrato -->
<div class="modal fade" id="modalContrato" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content" id="modalContratoContenido">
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

$('#tblContratos').DataTable({
    language: idioma, pageLength: 10,
    drawCallback: function () {
        let n = 1;
        this.api().rows({ page: 'current' }).nodes().each(function (row) {
            $(row).find('.tl-avatar--num').text(n++);
        });
    }
});

function abrirContrato(id) {
    const url = id > 0 ? 'modal_editar_contrato.php' : 'modal_crear_contrato.php';

    if (id > 0) {
        fetch('rescatarContrato.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'id=' + id
        }).then(r => r.text()).then(resp => {
            if (resp.trim() !== 'ok') {
                Swal.fire({ icon: 'warning', title: 'Contrato no encontrado', text: resp, confirmButtonColor: '#2d3748' });
                return;
            }
            cargarModal(url, id);
        }).catch(() => {
            Swal.fire({ icon: 'error', title: 'Error de conexión', confirmButtonColor: '#2d3748' });
        });
    } else {
        cargarModal(url, 0);
    }
}

function cargarModal(url, id) {
    fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'id=' + id
    }).then(r => r.text()).then(html => {
        document.getElementById('modalContratoContenido').innerHTML = html;
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalContrato')).show();
    }).catch(() => {
        Swal.fire({ icon: 'error', title: 'Error al cargar', confirmButtonColor: '#2d3748' });
    });
}

function eliminarContrato(id) {
    Swal.fire({
        icon: 'warning', title: '¿Eliminar este contrato?',
        html: '<strong>Esta acción es permanente.</strong> No podrás recuperarlo.',
        showCancelButton: true,
        confirmButtonText: 'Sí, eliminar', cancelButtonText: 'Cancelar',
        confirmButtonColor: '#dc3545', cancelButtonColor: '#64748b', reverseButtons: true
    }).then(r => {
        if (!r.isConfirmed) return;
        const fd = new FormData();
        fd.append('id', id);
        fetch('eliminarContrato.php', { method: 'POST', body: fd })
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
