<?php
session_start();
if (!isset($_SESSION['id_usuario'])) {
    echo '<!DOCTYPE html><html><head><meta charset="utf-8">'
       . '<script>top.location.replace("../index.php");</script>'
       . '</head><body></body></html>';
    exit;
}
require('../class/mysql.php');
require('../class/funciones.php');
require('../class/pagina.php');
$funcion = new funciones();

/* ── Parámetros de entrada ── */
$vig        = isset($_GET['vig'])        ? strtolower(trim($_GET['vig']))   : 'si';
$provisorio = isset($_GET['provisorio']) ? (int)$_GET['provisorio']        : 0;
if ($provisorio === 1) $vig = 'si';

$txt_vigente     = $vig === 'si' ? 'Vigentes' : 'NO Vigentes';
$titulo_lista    = $provisorio === 1 ? 'Funcionarios NN' : 'Funcionarios ' . $txt_vigente;
$subtitulo_lista = $provisorio === 1
    ? 'Funcionarios vigentes marcados como provisorios.'
    : 'Listado de funcionarios registrados en el sistema.';

$id_usuario_tipo   = isset($_SESSION['id_usuario_tipo'])
    ? (int)$_SESSION['id_usuario_tipo']
    : (isset($_SESSION['tipo_usuario']) ? (int)$_SESSION['tipo_usuario'] : 0);
$id_colegio_sesion = isset($_SESSION['id_colegio']) ? (int)$_SESSION['id_colegio'] : 0;
$filtra_colegio    = ($id_usuario_tipo === 3 && $id_colegio_sesion > 0);

/* ── Centros de costo ── */
$db      = new MySQL('personal', '', '');
$ccostos = [];
$sqlCc   = 'SELECT id_ccosto, nom_ccosto FROM ccosto WHERE id_ccosto NOT IN (9900,9901) ORDER BY id_ccosto';
if ($filtra_colegio) {
    $sqlCc = 'SELECT DISTINCT c.id_ccosto, c.nom_ccosto '
           . 'FROM ccosto c '
           . 'INNER JOIN funcionario_contrato ct ON ct.id_ccosto = c.id_ccosto '
           . 'INNER JOIN funcionario_colegio fc  ON fc.id_funcionario = ct.id_funcionario AND fc.id_colegio = ct.id_colegio '
           . "WHERE c.id_ccosto NOT IN (9900,9901) AND fc.vigente = '" . $db->escape($vig) . "' "
           . ($provisorio === 1 ? 'AND fc.es_provisorio = 1 ' : '')
           . "AND fc.id_colegio = {$id_colegio_sesion} ORDER BY c.id_ccosto";
}
$resCc = $db->consulta($sqlCc);
while ($r = $db->fetch_array($resCc)) {
    $ccostos[] = ['id' => (int)$r['id_ccosto'], 'nom' => (string)$r['nom_ccosto']];
}
$db->LimpiarConsulta();

/* ── Datos ── */
$sql = 'SELECT f.id_funcionario, f.nombre, f.ape_paterno, f.ape_materno, f.run, '
     . '       fc.id_colegio, c.nom_ccosto AS nombre_ccosto, c.id_ccosto '
     . 'FROM funcionario f '
     . 'INNER JOIN funcionario_colegio fc ON f.id_funcionario = fc.id_funcionario '
     . 'LEFT JOIN funcionario_contrato ct ON f.id_funcionario = ct.id_funcionario AND ct.id_colegio = fc.id_colegio '
     . 'LEFT JOIN ccosto c ON ct.id_ccosto = c.id_ccosto '
     . "WHERE fc.vigente = '" . $db->escape($vig) . "' ";
if ($provisorio === 1) $sql .= 'AND fc.es_provisorio = 1 ';
if ($filtra_colegio)   $sql .= "AND fc.id_colegio = {$id_colegio_sesion} ";
$sql .= 'ORDER BY f.ape_paterno, f.ape_materno, f.nombre';

$consulta = $db->consulta($sql);
$filas    = [];
while ($row = $db->fetch_array($consulta)) {
    $filas[] = $row;
}
$db->LimpiarConsulta();
$db->CerrarConexion();

$pagina = new pagina(0);
$pagina->cabeza();

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

/* ── Avatar helper ── */
$avColors = ['av-blue','av-teal','av-green','av-violet','av-orange','av-pink','av-slate'];
function avatarClass($nombre, $apePat, $avColors) {
    $key = mb_strtolower(trim($nombre) . trim($apePat), 'UTF-8');
    return $avColors[abs(crc32($key)) % count($avColors)];
}

/* Centro de costo badge helper */
$ccBadgeMap = [
    2811 => ['class' => 'cc-docente',     'icon' => 'bi-mortarboard-fill'],
    2812 => ['class' => 'cc-paradocente', 'icon' => 'bi-person-hearts'],
    2813 => ['class' => 'cc-admin',       'icon' => 'bi-briefcase-fill'],
    2814 => ['class' => 'cc-auxiliar',    'icon' => 'bi-tools'],
    2815 => ['class' => 'cc-directivo',   'icon' => 'bi-star-fill'],
];
function ccostoBadge($idCcosto, $nomCcosto, $ccBadgeMap) {
    $id = (int)$idCcosto;
    if (isset($ccBadgeMap[$id])) {
        $cls  = $ccBadgeMap[$id]['class'];
        $icon = $ccBadgeMap[$id]['icon'];
    } else {
        $cls  = 'cc-other';
        $icon = 'bi-building';
    }
    $nom = htmlspecialchars((string)$nomCcosto, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    return '<span class="tl-cc-badge ' . $cls . '"><i class="bi ' . $icon . '"></i> ' . $nom . '</span>';
}
?>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css">
<link rel="stylesheet" href="../css/tabla_dt.css">
<link rel="stylesheet" href="../css/cargandoDatos.css">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<?php include(__DIR__ . '/../include/pantallaCargando.php'); ?>

<script>
function no_vigente(id, nombre, idColegio) {
    Swal.fire({
        title: 'Pasar a No Vigente',
        text: '¿Confirma pasar a no vigente a ' + nombre + '?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Sí, confirmar',
        cancelButtonText: 'Cancelar',
        confirmButtonColor: '#b42318',
        cancelButtonColor: '#6f7787'
    }).then(function(r) {
        if (r.isConfirmed) {
            var f = document.createElement('form');
            f.method = 'post'; f.action = 'no_vigente.php';
            var h = function(n,v){ var i=document.createElement('input'); i.type='hidden'; i.name=n; i.value=v; f.appendChild(i); };
            h('no_vigente', id);
            h('no_vigente_colegio', idColegio || '');
            document.body.appendChild(f); f.submit();
        }
    });
}
function exportarFuncionarios() {
    var URL_DOCENTE    = '../personal/exportar_funcionarios_excell_.php';
    var URL_NO_DOCENTE = '../personal/exportar_no_docentes_excel.php';
    /* Leer el único ccosto activo desde los botones */
    var activos = [];
    document.querySelectorAll('.tl-fpill.tl-fpill--active[data-ccosto-id]').forEach(function(b) {
        var id = parseInt(b.dataset.ccostoId, 10);
        if (id > 0) activos.push(id);
    });
    if (activos.length !== 1) {
        Swal.fire({ title: 'Selecciona exactamente un centro de costo para exportar', icon: 'warning', confirmButtonText: 'Entendido' });
        return;
    }
    var idCcosto = activos[0];
    var params = 'id_colegio=<?= urlencode($_SESSION['id_colegio'] ?? '') ?>&vigente=si&id_ccosto=' + idCcosto;
    window.location = (idCcosto === 2811 ? URL_DOCENTE : URL_NO_DOCENTE) + '?' + params;
}
</script>

<div class="tl-wrap">

    <div class="tl-header">
        <div>
            <div class="tl-header__eyebrow">
                <i class="bi bi-people-fill"></i> Personal
            </div>
            <h1 class="tl-header__title"><?= e($titulo_lista) ?></h1>
            <p  class="tl-header__sub"><?= e($subtitulo_lista) ?></p>
        </div>
        <div class="tl-header__actions">
<?php if ($vig === 'si' && $provisorio !== 1): ?>
            <button type="button" class="tl-btn tl-btn--ghost" onclick="exportarFuncionarios()">
                <i class="bi bi-file-earmark-excel"></i> Excel
            </button>
<?php endif; ?>
            <a href="../personal/nuevo_personal.php" class="tl-btn tl-btn--primary">
                <i class="bi bi-person-plus-fill"></i> Nuevo
            </a>
        </div>
    </div>

    <div class="tl-card">

        <div class="tl-toolbar">
            <div class="tl-toolbar__left" id="dt-length-placeholder"></div>
            <div class="tl-toolbar__right">
                <select id="dt-ccosto-filter" class="tl-select">
                    <option value="">Todos los centros de costo</option>
<?php foreach ($ccostos as $c): ?>
                    <option value="<?= $c['id'] ?>"><?= e($c['nom']) ?></option>
<?php endforeach; ?>
                </select>
                <div id="dt-search-placeholder"></div>
            </div>
        </div>
        <!-- Botones de filtro por centro de costo -->
        <div class="tl-fpills-wrap">
            <button class="tl-fpill tl-fpill--active" data-ccosto-id="0">Todos</button>
<?php foreach ($ccostos as $c): ?>
            <button class="tl-fpill" data-ccosto-id="<?= $c['id'] ?>"><?= e($c['nom']) ?></button>
<?php endforeach; ?>
        </div>

        <div class="tl-table-wrap">
            <table id="tblFuncionarios" class="table table-hover align-middle mb-0">
                <thead>
                    <!-- Fila de títulos de columnas -->
                    <tr>
                        <th style="width:44px">#</th>
                        <th>R.U.N</th>
                        <th>Ape. Paterno</th>
                        <th>Ape. Materno</th>
                        <th>Nombres</th>
                        <th>Centro Costo</th>
                        <th style="width:80px">Acciones</th>
                    </tr>
                    <!-- Fila de filtros por columna -->
                    <tr class="tl-filter-row">
                        <th></th>
                        <th><input class="tl-col-search" type="text" placeholder="RUN…"></th>
                        <th><input class="tl-col-search" type="text" placeholder="Paterno…"></th>
                        <th><input class="tl-col-search" type="text" placeholder="Materno…"></th>
                        <th><input class="tl-col-search" type="text" placeholder="Nombre…"></th>
                        <th></th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
<?php foreach ($filas as $i => $row):
    $av_class = avatarClass($row['nombre'], $row['ape_paterno'], $avColors);
    $rowNum   = $i + 1;
?>
                    <tr data-ccosto="<?= (int)$row['id_ccosto'] ?>">
                        <td class="tl-avatar-cell" style="width:44px">
                            <div class="tl-avatar tl-avatar--num"><?= $rowNum ?></div>
                        </td>
                        <td class="tl-run">
                            <a href="../tab.php?grupo=funcionario&id=<?= (int)$row['id_funcionario'] ?>" class="tl-run-link"><?= e($row['run']) ?></a>
                        </td>
                        <td><?= e($row['ape_paterno']) ?></td>
                        <td class="tl-muted"><?= e($row['ape_materno']) ?></td>
                        <td><strong><?= e($row['nombre']) ?></strong></td>
                        <td><?= ccostoBadge($row['id_ccosto'], $row['nombre_ccosto'], $ccBadgeMap) ?></td>
                        <td class="tl-actions tl-actions--right">
                            <a href="../tab.php?grupo=funcionario&id=<?= (int)$row['id_funcionario'] ?>"
                               class="tl-icon-btn" title="Abrir ficha">
                                <i class="bi bi-pencil-square"></i>
                            </a>
<?php if ($vig === 'si'): ?>
                            <a href="#" class="tl-icon-btn tl-icon-btn--danger" title="Pasar a No Vigente"
                               onclick="no_vigente(<?= (int)$row['id_funcionario'] ?>, '<?= addslashes(e($row['nombre'] . ' ' . $row['ape_paterno'] . ' ' . $row['ape_materno'])) ?>', <?= (int)$row['id_colegio'] ?>); return false;">
                                <i class="bi bi-person-dash"></i>
                            </a>
<?php endif; ?>
                        </td>
                    </tr>
<?php endforeach; ?>
<?php if (empty($filas)): ?>
                    <tr>
                        <td colspan="7" class="tl-empty">
                            <i class="bi bi-inbox"></i> No hay funcionarios para mostrar.
                        </td>
                    </tr>
<?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="tl-footer" id="dt-info-placeholder"></div>

    </div>

</div>

<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
<script>
$(function() {
    var dt = $('#tblFuncionarios').DataTable({
        orderCellsTop: true,
        language: {
            decimal:           ',',
            thousands:         '.',
            lengthMenu:        'Mostrar _MENU_ registros',
            search:            '',
            searchPlaceholder: 'Buscar…',
            info:              'Mostrando _START_–_END_ de _TOTAL_ funcionarios',
            infoEmpty:         'Sin funcionarios',
            infoFiltered:      '(filtrado de _MAX_ total)',
            zeroRecords:       'No se encontraron resultados',
            paginate: { first:'«', last:'»', next:'›', previous:'‹' }
        },
        pageLength: 20,
        lengthMenu: [[10, 20, 50, 100, -1], [10, 20, 50, 100, 'Todos']],
        order: [[2, 'asc']],
        pagingType: 'simple_numbers',
        dom: 'rt<"tl-dt-footer"ip>',
        columnDefs: [
            { orderable: false,  targets: [0, 6] },
            { searchable: false, targets: [0, 6] }
        ],
        initComplete: function() {
            if (window.__ocultarCargando) window.__ocultarCargando();
            $('#pantalla-cargando').fadeOut(200);
        },
        drawCallback: function() {
            var api  = this.api();
            var start = api.page.info().start;
            api.column(0, { page: 'current' }).nodes().each(function(cell, i) {
                $(cell).find('.tl-avatar--num').text(start + i + 1);
            });
        }
    });

    /* Mover controles DT a placeholders */
    $('#dt-length-placeholder').append($('#tblFuncionarios_length'));
    $('#dt-search-placeholder').append($('#tblFuncionarios_filter'));

    /* Filtros por columna */
    $('#tblFuncionarios thead .tl-col-search').on('keyup change clear', function() {
        var colIdx = $(this).closest('th').index();
        if (dt.column(colIdx).search() !== this.value) {
            dt.column(colIdx).search(this.value).draw();
        }
    });

    /* ── Filtro pills (multi-selección) + select (single) ── */
    var activeCcostos = new Set();

    $.fn.dataTable.ext.search.push(function(settings, data, dataIndex) {
        if (settings.nTable.id !== 'tblFuncionarios') return true;
        if (activeCcostos.size === 0) return true;
        var id = parseInt($(dt.row(dataIndex).node()).data('ccosto'), 10);
        return activeCcostos.has(id);
    });

    /* Pills */
    $(document).on('click', '.tl-fpill', function() {
        var id = parseInt($(this).data('ccosto-id'), 10);
        /* Limpiar select */
        $('#dt-ccosto-filter').val('');

        if (id === 0) {
            activeCcostos.clear();
            $('.tl-fpill').removeClass('tl-fpill--active');
            $(this).addClass('tl-fpill--active');
        } else {
            if (activeCcostos.has(id)) {
                activeCcostos.delete(id);
                $(this).removeClass('tl-fpill--active');
            } else {
                activeCcostos.add(id);
                $(this).addClass('tl-fpill--active');
            }
            if (activeCcostos.size === 0) {
                $('.tl-fpill[data-ccosto-id="0"]').addClass('tl-fpill--active');
            } else {
                $('.tl-fpill[data-ccosto-id="0"]').removeClass('tl-fpill--active');
            }
        }
        dt.draw();
    });

    /* Select */
    $('#dt-ccosto-filter').on('change', function() {
        var id = parseInt($(this).val(), 10) || 0;
        /* Limpiar pills */
        activeCcostos.clear();
        $('.tl-fpill').removeClass('tl-fpill--active');
        if (id === 0) {
            $('.tl-fpill[data-ccosto-id="0"]').addClass('tl-fpill--active');
        } else {
            $('.tl-fpill[data-ccosto-id="' + id + '"]').addClass('tl-fpill--active');
            activeCcostos.add(id);
        }
        dt.draw();
    });
});
</script>
</body>
</html>
