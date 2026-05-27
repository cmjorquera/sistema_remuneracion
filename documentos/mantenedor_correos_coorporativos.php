<?php
session_start();

if (!isset($_SESSION['id_usuario'])) {
    echo '<script>top.location.replace("../login.php");</script>';
    exit;
}

require_once '../class/mysql.php';

function h(mixed $v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

$db_base     = new MySQL('base', '', '');
$db_personal = new MySQL('personal', '', '');
$db_base->consulta("SET NAMES 'utf8mb4'");
$db_personal->consulta("SET NAMES 'utf8mb4'");

$registros = [];
$res = $db_base->consulta(
    "SELECT c.id_colegio, c.nom_colegio, c.correo_contrato
     FROM colegio AS c
     WHERE c.id_colegio NOT IN (22, 23, 24, 25, 14)
     ORDER BY c.id_colegio"
);
while ($row = $db_base->fetch_array($res)) {
    $id_col = $row['id_colegio'];
    $res_log = $db_personal->consulta("SELECT fecha_hora FROM log_email_entrevista WHERE id_colegio = $id_col ORDER BY fecha_hora DESC LIMIT 1");
    $log_row = $db_personal->fetch_array($res_log);

    $imagen = 'img/default-avatar.png';
    foreach (['png', 'jpg', 'jpeg'] as $ext) {
        if (file_exists(__DIR__ . "/img/colegios/{$id_col}.{$ext}")) {
            $imagen = "img/colegios/{$id_col}.{$ext}";
            break;
        }
    }

    $registros[] = [
        'id_colegio'          => $id_col,
        'nom_colegio'         => $row['nom_colegio'],
        'correo_contrato'     => $row['correo_contrato'],
        'ultima_modificacion' => $log_row ? $log_row['fecha_hora'] : '-',
        'imagen'              => $imagen,
    ];
}

$db_base->LimpiarConsulta();
$db_base->CerrarConexion();
$db_personal->LimpiarConsulta();
$db_personal->CerrarConexion();
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Correos Corporativos</title>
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
            <div class="tl-header__eyebrow"><i class="bi bi-envelope-at"></i> Documentos</div>
            <h1 class="tl-header__title">Correos Corporativos</h1>
            <p class="tl-header__sub">Administra los correos de contrato por establecimiento.</p>
        </div>
    </div>

    <div class="tl-card">
        <div class="px-3 pb-3 pt-2">
            <div class="table-responsive">
                <table id="tblCorreos" class="table table-sm table-hover align-middle w-100">
                    <thead style="background:#2d3748;color:#fff">
                        <tr>
                            <th style="width:52px" class="text-center">#</th>
                            <th style="width:52px" class="text-center"></th>
                            <th>Establecimiento</th>
                            <th>Email de contrato</th>
                            <th style="width:160px">Última modificación</th>
                            <th style="width:70px" class="text-center">Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($registros as $r): ?>
                    <tr>
                        <td class="text-center">
                            <span class="tl-avatar tl-avatar--num">?</span>
                        </td>
                        <td class="text-center">
                            <img src="<?= h($r['imagen']) ?>" alt="<?= h($r['nom_colegio']) ?>"
                                 style="width:32px;height:32px;border-radius:50%;object-fit:cover;border:1px solid #cfd8e4">
                        </td>
                        <td><?= h($r['nom_colegio']) ?></td>
                        <td><?= h($r['correo_contrato'] ?? '') ?></td>
                        <td class="text-muted small"><?= h($r['ultima_modificacion']) ?></td>
                        <td class="text-center">
                            <button type="button" class="par-action-btn"
                                    onclick="editarCorreo(<?= (int)$r['id_colegio'] ?>)" title="Editar correo">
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

$('#tblCorreos').DataTable({
    language: idioma, pageLength: 10,
    drawCallback: function () {
        let n = 1;
        this.api().rows({ page: 'current' }).nodes().each(function (row) {
            $(row).find('.tl-avatar--num').text(n++);
        });
    }
});

function editarCorreo(idColegio) {
    const fd = new FormData();
    fd.append('id_colegio', idColegio);
    fetch('rescatarCorreoContratoColegio.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (data.error) {
                Swal.fire({ icon: 'error', title: 'Error', text: data.error, confirmButtonColor: '#2d3748' });
                return;
            }
            Swal.fire({
                title: 'Editar correo de contrato',
                html: `
                    <div class="text-start">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Correo</label>
                            <input type="email" id="swal_correo" class="form-control"
                                   placeholder="ejemplo@correo.cl" value="${data.correo_contrato || ''}">
                        </div>
                        <div class="mb-1">
                            <label class="form-label fw-semibold">Observación</label>
                            <textarea id="swal_obs" class="form-control" rows="4"
                                      placeholder="Escriba la observación..."></textarea>
                        </div>
                    </div>`,
                showCancelButton: true,
                confirmButtonText: 'Guardar', cancelButtonText: 'Cancelar',
                confirmButtonColor: '#2d3748', cancelButtonColor: '#64748b',
                width: '600px',
                didOpen: () => {
                    document.getElementById('swal_correo').addEventListener('input', function() {
                        this.classList.remove('is-invalid');
                        Swal.resetValidationMessage();
                    });
                },
                preConfirm: () => {
                    const correoEl = document.getElementById('swal_correo');
                    const correo   = correoEl.value.trim();
                    const correoOk = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(correo);
                    if (!correo || !correoOk) {
                        correoEl.classList.add('is-invalid');
                        Swal.showValidationMessage('Ingresa un correo electrónico válido.');
                        return false;
                    }
                    return { correo, observacion: document.getElementById('swal_obs').value.trim() };
                }
            }).then(result => {
                if (!result.isConfirmed) return;
                const { correo, observacion } = result.value;
                const fd2 = new FormData();
                fd2.append('id_colegio', idColegio);
                fd2.append('email_entrevista', correo);
                fd2.append('observacion', observacion);
                fetch('GuardarCorreoContrato.php', { method: 'POST', body: fd2 })
                    .then(r => r.text()).then(resp => {
                        if (resp.trim() === 'OK') {
                            Swal.fire({ title: 'Guardado', text: 'Correo actualizado correctamente.', icon: 'success',
                                        timer: 1400, timerProgressBar: true, showConfirmButton: false })
                                .then(() => location.reload());
                        } else {
                            Swal.fire({ icon: 'error', title: 'Error', text: resp, confirmButtonColor: '#2d3748' });
                        }
                    }).catch(() => {
                        Swal.fire({ icon: 'error', title: 'Error de conexión', confirmButtonColor: '#2d3748' });
                    });
            });
        })
        .catch(() => {
            Swal.fire({ icon: 'error', title: 'Error de conexión', confirmButtonColor: '#2d3748' });
        });
}
</script>
</body>
</html>
