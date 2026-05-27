<?php
session_start();

if (!isset($_SESSION['id_usuario'])) {
    echo '<script>top.location.replace("../login.php");</script>';
    exit;
}

require_once '../class/mysql.php';
require_once '../class/funciones.php';

$funcion   = new funciones();
$cabeceras = $funcion->cabeceras_distribucion();
if (!is_array($cabeceras)) $cabeceras = [];

$rowsPorGrupo = [];
foreach ($cabeceras as $r) {
    $g = isset($r['grupo']) ? trim((string)$r['grupo']) : '';
    if ($g === '') $g = 'SIN_GRUPO';
    $rowsPorGrupo[$g][] = $r;
}
ksort($rowsPorGrupo);

function labelGrupo(string $g): string {
    return $g === 'SIN_GRUPO' ? 'Sin grupo' : str_replace('_', ' ', $g);
}
function safeId(string $g): string {
    $g = preg_replace('/[^a-zA-Z0-9\-_]/', '_', $g);
    return $g === '' ? 'X' : $g;
}
function h(string $v): string {
    return htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Cabeceras distribución</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="../css/tabla_dt.css?v=<?= filemtime(__DIR__ . '/../css/tabla_dt.css') ?>">
<link rel="stylesheet" href="../css/parametros.css?v=<?= filemtime(__DIR__ . '/../css/parametros.css') ?>">
</head>
<body>
<div class="tl-wrap">

    <div class="tl-header">
        <div>
            <div class="tl-header__eyebrow"><i class="bi bi-table"></i> Parámetros</div>
            <h1 class="tl-header__title">Cabeceras de distribución</h1>
            <p class="tl-header__sub">Administra los títulos y descripciones de las columnas del presupuesto.</p>
        </div>
    </div>

    <?php if (empty($rowsPorGrupo)): ?>
    <div class="alert alert-warning">No hay registros en cabeceras_distribucion.</div>
    <?php else: ?>

    <div class="tl-card">
        <div class="px-3 pt-3">
            <!-- nav tabs -->
            <ul class="nav nav-tabs" role="tablist">
            <?php $t = 0; foreach ($rowsPorGrupo as $grupo => $lista): $t++; $gid = safeId($grupo); $active = $t === 1 ? 'active' : ''; ?>
                <li class="nav-item" role="presentation">
                    <button class="nav-link <?= $active ?>" data-bs-toggle="tab" data-bs-target="#tab-<?= $gid ?>" type="button" role="tab">
                        <?= h(labelGrupo($grupo)) ?>
                        <span class="badge ms-1 rounded-pill" style="background:#64748b;font-size:.68rem"><?= count($lista) ?></span>
                    </button>
                </li>
            <?php endforeach; ?>
            </ul>
        </div>

        <div class="tab-content px-3 pb-3">
        <?php $t = 0; foreach ($rowsPorGrupo as $grupo => $lista): $t++; $gid = safeId($grupo); $show = $t === 1 ? 'show active' : ''; ?>
            <div class="tab-pane fade <?= $show ?>" id="tab-<?= $gid ?>" role="tabpanel">
                <div class="d-flex justify-content-between align-items-center py-2 mb-2">
                    <span class="fw-semibold text-secondary" style="font-size:.82rem"><?= h(labelGrupo($grupo)) ?></span>
                    <button type="button" class="par-action-btn" onclick="agregarFilaGrupo('<?= $gid ?>', '<?= h($grupo) ?>')">
                        <i class="bi bi-plus-lg"></i> Agregar cabecera
                    </button>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm table-hover mb-0">
                        <thead style="background:#2d3748;color:#fff">
                            <tr>
                                <th style="width:60px" class="text-center">ID</th>
                                <th style="min-width:200px">Nombre</th>
                                <th style="min-width:200px">Título</th>
                                <th style="min-width:280px">Descripción</th>
                                <th style="width:80px" class="text-center">Orden</th>
                                <th style="width:70px" class="text-center">Acción</th>
                            </tr>
                        </thead>
                        <tbody id="tbody-<?= $gid ?>">
                        <?php foreach ($lista as $c): ?>
                            <tr data-id="<?= (int)$c['id'] ?>" data-grupo="<?= h($grupo) ?>">
                                <td class="text-center fw-semibold text-muted"><?= (int)$c['id'] ?></td>
                                <td><input type="text" class="form-control form-control-sm" data-field="nombre" value="<?= h($c['nombre']) ?>"></td>
                                <td><input type="text" class="form-control form-control-sm" data-field="titulo" value="<?= h($c['titulo']) ?>"></td>
                                <td><textarea class="form-control form-control-sm" rows="1" data-field="descripcion"><?= h($c['descripcion']) ?></textarea></td>
                                <td class="text-center"><input type="number" class="form-control form-control-sm text-end" data-field="orden" min="1" step="1" value="<?= isset($c['orden']) ? (int)$c['orden'] : 1 ?>"></td>
                                <td class="text-center">
                                    <button type="button" class="par-action-btn par-action-btn--danger" onclick="eliminarFila(this)">
                                        <i class="bi bi-trash-fill"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endforeach; ?>
        </div>

        <div class="px-3 pb-3">
            <small class="text-muted d-block mb-2">Los cambios no se guardan automáticamente.</small>
            <button type="button" class="btn btn-dark w-100 fw-bold" onclick="guardarCambios()">
                <i class="bi bi-floppy-fill me-1"></i> Guardar cambios
            </button>
        </div>
    </div>

    <?php endif; ?>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
function agregarFilaGrupo(gid, grupoReal) {
    var tbody = document.getElementById('tbody-' + gid);
    if (!tbody) return;
    var tr = document.createElement('tr');
    tr.setAttribute('data-id', '0');
    tr.setAttribute('data-grupo', grupoReal);
    tr.innerHTML =
        '<td class="text-center text-muted">0</td>' +
        '<td><input type="text" class="form-control form-control-sm" data-field="nombre" value=""></td>' +
        '<td><input type="text" class="form-control form-control-sm" data-field="titulo" value=""></td>' +
        '<td><textarea class="form-control form-control-sm" rows="1" data-field="descripcion"></textarea></td>' +
        '<td class="text-center"><input type="number" class="form-control form-control-sm text-end" data-field="orden" min="1" step="1" value="1"></td>' +
        '<td class="text-center"><button type="button" class="par-action-btn par-action-btn--danger" onclick="eliminarFila(this)"><i class="bi bi-trash-fill"></i></button></td>';
    tbody.prepend(tr);
}

function eliminarFila(btn) {
    var tr = btn.closest('tr');
    if (tr) tr.remove();
}

function recolectarCambios() {
    var data = [];
    document.querySelectorAll('tbody[id^="tbody-"] tr').forEach(function (tr) {
        var obj = { id: tr.getAttribute('data-id') || '0', grupo: tr.getAttribute('data-grupo') || '' };
        tr.querySelectorAll('[data-field]').forEach(function (el) { obj[el.getAttribute('data-field')] = el.value; });
        data.push(obj);
    });
    return data;
}

function guardarCambios() {
    var payload = recolectarCambios();
    fetch('grabarTitulosPresupuesto.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ data: payload })
    }).then(function (r) { return r.json(); }).then(function (res) {
        Swal.fire({ title: res.ok ? 'Guardado' : 'Error', text: res.mensaje, icon: res.ok ? 'success' : 'error', confirmButtonColor: '#2d3748' });
    }).catch(function () {
        Swal.fire({ title: 'Error', text: 'No fue posible conectar con el servidor.', icon: 'error', confirmButtonColor: '#2d3748' });
    });
}
</script>
</body>
</html>
