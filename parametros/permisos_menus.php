<?php
session_start();

if (!isset($_SESSION['id_usuario'])) {
    echo '<script>top.location.replace("../login.php");</script>';
    exit;
}

require_once '../class/mysql.php';
require_once 'menu_permiso_helper.php';

function pm_menu_h_campos(): array {
    $campos = [];
    for ($i = 1; $i <= 20; $i++) {
        $campos[$i] = 'm' . str_pad((string)$i, 2, '0', STR_PAD_LEFT);
    }
    return $campos;
}

$db = new MySQL('personal', '', '');

$tipos = [];
$c = $db->consulta('SELECT id_usuario_tipo, nombre FROM usuario_tipo ORDER BY id_usuario_tipo');
while ($row = $db->fetch_array($c)) { $tipos[(int)$row['id_usuario_tipo']] = $row['nombre']; }
$db->LimpiarConsulta();

$colegios = [];
$c = $db->consulta('SELECT id_colegio, nom_colegio FROM colegio ORDER BY nom_colegio');
while ($row = $db->fetch_array($c)) { $colegios[(int)$row['id_colegio']] = $row['nom_colegio']; }
$db->LimpiarConsulta();

$menu_h = [];
$c = $db->consulta("SELECT * FROM menu_h WHERE final <> 'si' ORDER BY orden, id_menu_h");
while ($row = $db->fetch_array($c)) { $menu_h[(int)$row['id_menu_h']] = $row; }
$db->LimpiarConsulta();

$menu_v_rows = [];
$c = $db->consulta('SELECT * FROM menu_v ORDER BY id_menu_h, nivel_1, nivel_2, nivel_3, id_menu_v');
while ($row = $db->fetch_array($c)) {
    $id_mh = (int)$row['id_menu_h'];
    if (!isset($menu_h[$id_mh])) continue;
    $menu_v_rows[(int)$row['id_menu_v']] = $row;
}
$db->LimpiarConsulta();

$menu_v_arbol  = pm_obtener_menu_v_arbol($db);
$permiso_ids   = pm_obtener_mapa_permiso_ids($db, $menu_v_rows);

$menu_h_campos   = pm_menu_h_campos();
$menu_h_usuario  = [];
$c = $db->consulta('SELECT * FROM menu_h_usu ORDER BY id_usuario');
while ($row = $db->fetch_array($c)) {
    $id_u = (int)$row['id_usuario'];
    $menu_h_usuario[$id_u] = [];
    foreach ($menu_h_campos as $id_mh => $campo) {
        if (!isset($menu_h[$id_mh])) continue;
        $menu_h_usuario[$id_u][$id_mh] = (isset($row[$campo]) && trim((string)$row[$campo]) === 'si') ? 'si' : 'no';
    }
}
$db->LimpiarConsulta();

function pm_construir_arbol_local(array $rows): array {
    $arbol = [];
    foreach ($rows as $row) {
        $id_mh = (int)$row['id_menu_h'];
        $n1    = (int)$row['nivel_1'];
        $n2    = (int)$row['nivel_2'];
        $n3    = (int)$row['nivel_3'];
        if (!isset($arbol[$id_mh])) $arbol[$id_mh] = [];
        if (!isset($arbol[$id_mh][$n1])) $arbol[$id_mh][$n1] = ['row' => null, 'children' => []];
        if ($n2 === 0 && $n3 === 0) { $arbol[$id_mh][$n1]['row'] = $row; continue; }
        if (!isset($arbol[$id_mh][$n1]['children'][$n2])) $arbol[$id_mh][$n1]['children'][$n2] = ['row' => null, 'children' => []];
        if ($n3 === 0) { $arbol[$id_mh][$n1]['children'][$n2]['row'] = $row; continue; }
        $arbol[$id_mh][$n1]['children'][$n2]['children'][] = $row;
    }
    return $arbol;
}
$menu_v_arbol_local = pm_construir_arbol_local($menu_v_rows);

$usuarios = [];
$c = $db->consulta('SELECT id_usuario, nombre, usuario, id_usuario_tipo, id_colegio FROM usuario ORDER BY nombre, usuario');
while ($row = $db->fetch_array($c)) {
    $id_u     = (int)$row['id_usuario'];
    $id_tipo  = (int)$row['id_usuario_tipo'];
    $id_col   = (int)$row['id_colegio'];
    $estados  = pm_obtener_estados_menu_v_usuario($db, $id_u, $id_col, $menu_v_rows, $permiso_ids);

    $mh_detalle = [];
    $total_h    = 0;
    $total_v    = 0;

    foreach ($menu_h as $id_mh => $row_mh) {
        $activo_base = isset($menu_h_usuario[$id_u][$id_mh]) && $menu_h_usuario[$id_u][$id_mh] === 'si';
        $items = []; $tiene_v_activo = false;

        if (isset($menu_v_arbol_local[$id_mh])) {
            foreach ($menu_v_arbol_local[$id_mh] as $grupo) {
                if ($grupo['row']) {
                    $id_mv = (int)$grupo['row']['id_menu_v'];
                    $grupo['row']['_activo'] = isset($estados[$id_mv]) ? $estados[$id_mv] === 'yes' : true;
                    if ($grupo['row']['_activo']) { $total_v++; $tiene_v_activo = true; }
                }
                foreach ($grupo['children'] as $k => $sub) {
                    if ($sub['row']) {
                        $id_mv = (int)$sub['row']['id_menu_v'];
                        $sub['row']['_activo'] = isset($estados[$id_mv]) ? $estados[$id_mv] === 'yes' : true;
                        if ($sub['row']['_activo']) { $total_v++; $tiene_v_activo = true; }
                    }
                    foreach ($sub['children'] as $idx => $n3) {
                        $id_mv = (int)$n3['id_menu_v'];
                        $n3['_activo'] = isset($estados[$id_mv]) ? $estados[$id_mv] === 'yes' : true;
                        if ($n3['_activo']) { $total_v++; $tiene_v_activo = true; }
                        $sub['children'][$idx] = $n3;
                    }
                    $grupo['children'][$k] = $sub;
                }
                $items[] = $grupo;
            }
        }

        $activo_h = $activo_base && $tiene_v_activo;
        if ($activo_h) $total_h++;
        $mh_detalle[$id_mh] = ['activo' => $activo_h, 'activo_base' => $activo_base, 'tiene_v_activo' => $tiene_v_activo, 'items' => $items];
    }

    $usuarios[] = [
        'id_usuario'        => $id_u,
        'nombre'            => $row['nombre'],
        'usuario'           => $row['usuario'],
        'id_usuario_tipo'   => $id_tipo,
        'tipo_nombre'       => isset($tipos[$id_tipo]) ? $tipos[$id_tipo] : 'Tipo ' . $id_tipo,
        'id_colegio'        => $id_col,
        'nom_colegio'       => isset($colegios[$id_col]) ? $colegios[$id_col] : 'Colegio ' . $id_col,
        'menu_h_detalle'    => $mh_detalle,
        'total_h'           => $total_h,
        'total_v'           => $total_v,
    ];
}
$db->LimpiarConsulta();
$db->CerrarConexion();
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Radar de permisos</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="../css/tabla_dt.css?v=<?= filemtime(__DIR__ . '/../css/tabla_dt.css') ?>">
<link rel="stylesheet" href="../css/parametros.css?v=<?= filemtime(__DIR__ . '/../css/parametros.css') ?>">
</head>
<body>
<div class="tl-wrap">

    <div class="tl-header">
        <div>
            <div class="tl-header__eyebrow"><i class="bi bi-shield-check"></i> Parámetros</div>
            <h1 class="tl-header__title">Radar de permisos por usuario</h1>
            <p class="tl-header__sub">Selecciona un usuario para revisar y ajustar sus menús y accesos.</p>
        </div>
    </div>

    <!-- Filtros -->
    <div class="tl-card mb-3 p-3">
        <div class="pm-filter-grid">
            <input type="text" id="pmSearch" class="pm-field" placeholder="Buscar por nombre, login o ID...">
            <select id="pmTypeFilter" class="pm-field">
                <option value="">Todos los perfiles</option>
                <?php foreach ($tipos as $id_t => $nom_t): ?>
                <option value="<?= (int)$id_t ?>"><?= pm_h($nom_t) ?></option>
                <?php endforeach; ?>
            </select>
            <input type="text" id="pmSchoolFilter" class="pm-field" placeholder="Filtrar por colegio...">
        </div>
    </div>

    <!-- Layout -->
    <div class="pm-layout">

        <!-- Lista usuarios -->
        <div class="pm-list">
            <div class="pm-list-title">Usuarios (<?= count($usuarios) ?>)</div>
            <div class="pm-user-list" id="pmUserList">
            <?php foreach ($usuarios as $idx => $u): ?>
                <button type="button"
                    class="pm-user-item<?= $idx === 0 ? ' active' : '' ?>"
                    data-user-id="<?= (int)$u['id_usuario'] ?>"
                    data-search="<?= pm_h(strtolower($u['nombre'] . ' ' . $u['usuario'] . ' ' . $u['id_usuario'])) ?>"
                    data-type="<?= (int)$u['id_usuario_tipo'] ?>"
                    data-school="<?= pm_h(strtolower($u['nom_colegio'])) ?>">
                    <div class="pm-user-item-name"><?= pm_h($u['nombre']) ?></div>
                    <div class="pm-user-item-meta">ID <?= (int)$u['id_usuario'] ?> · <?= pm_h($u['usuario']) ?></div>
                    <div class="pm-user-item-badges">
                        <span class="pm-user-item-chip"><?= pm_h($u['tipo_nombre']) ?></span>
                        <span class="pm-user-item-chip"><?= pm_h($u['nom_colegio']) ?></span>
                    </div>
                </button>
            <?php endforeach; ?>
            </div>
        </div>

        <!-- Detalle -->
        <div class="pm-detail" id="pmDetail">
        <?php if (count($usuarios) === 0): ?>
            <div class="pm-empty-detail">No hay usuarios para mostrar.</div>
        <?php else: ?>
        <?php foreach ($usuarios as $idx => $u): ?>
            <div class="pm-user-panel<?= $idx === 0 ? ' active' : '' ?>" data-panel-user-id="<?= (int)$u['id_usuario'] ?>">
                <div class="pm-detail-head">
                    <div class="pm-detail-top">
                        <div>
                            <h3 class="pm-detail-name"><?= pm_h($u['nombre']) ?></h3>
                            <div class="pm-detail-sub">ID <?= (int)$u['id_usuario'] ?> · <?= pm_h($u['usuario']) ?> · <?= pm_h($u['tipo_nombre']) ?></div>
                        </div>
                        <div class="pm-badges">
                            <span class="pm-badge pm-badge-blue"><?= pm_h($u['nom_colegio']) ?></span>
                            <span class="pm-badge pm-badge-gold">Tipo <?= (int)$u['id_usuario_tipo'] ?></span>
                        </div>
                    </div>
                </div>

                <div class="pm-detail-body" data-id-usuario="<?= (int)$u['id_usuario'] ?>" data-id-colegio="<?= (int)$u['id_colegio'] ?>">
                    <?php $primera_mh = true; ?>
                    <div class="pm-perm-layout">
                        <div class="pm-menuh-list-col">
                        <?php foreach ($u['menu_h_detalle'] as $id_mh => $det):
                            $activo_h = $det['activo'];
                            $row_mh   = $menu_h[$id_mh];
                            $selected = $primera_mh;
                            $primera_mh = false;
                        ?>
                            <button type="button"
                                class="pm-menuh-card <?= $activo_h ? 'is-active' : 'is-inactive' ?><?= $selected ? ' is-selected' : '' ?>"
                                data-menu-h="<?= (int)$id_mh ?>"
                                data-base-active="<?= $det['activo_base'] ? '1' : '0' ?>">
                                <div class="pm-menuh-head">
                                    <div>
                                        <strong><?= (int)$id_mh ?>. <?= pm_h($row_mh['menu']) ?></strong>
                                        <small><?= pm_h($row_mh['carpeta']) ?></small>
                                    </div>
                                    <div class="pm-menuh-actions">
                                        <span role="button" tabindex="0" class="pm-state pm-toggle-h <?= $activo_h ? 'pm-state-on' : 'pm-state-off' ?>">
                                            <?= $activo_h ? 'Activo' : 'Desactivado' ?>
                                        </span>
                                    </div>
                                </div>
                                <div class="pm-menuh-hint">Clic para revisar este módulo</div>
                            </button>
                        <?php endforeach; ?>
                        </div>

                        <div class="pm-menuh-detail-col">
                        <?php $primera_mh2 = true;
                        foreach ($u['menu_h_detalle'] as $id_mh => $det):
                            $activo_h = $det['activo'];
                            $row_mh   = $menu_h[$id_mh];
                            $selected = $primera_mh2;
                            $primera_mh2 = false;
                        ?>
                            <div class="pm-menuh-detail<?= $selected ? ' active' : '' ?>"
                                data-menu-h-detail="<?= (int)$id_mh ?>"
                                data-base-active="<?= $det['activo_base'] ? '1' : '0' ?>">
                                <div class="pm-menuh-detail-head">
                                    <div>
                                        <strong><?= (int)$id_mh ?>. <?= pm_h($row_mh['menu']) ?></strong>
                                        <small><?= pm_h($row_mh['carpeta']) ?></small>
                                    </div>
                                    <span class="pm-state <?= $activo_h ? 'pm-state-on' : 'pm-state-off' ?>">
                                        <?= $activo_h ? 'Activo' : 'Desactivado' ?>
                                    </span>
                                </div>
                                <div class="pm-message <?= $activo_h ? 'pm-message-on' : 'pm-message-off' ?>">
                                    <?= $activo_h
                                        ? 'Módulo activo para este usuario. Ajusta los submenús según corresponda.'
                                        : 'Módulo desactivado para este usuario. Al activarlo se encenderán sus submenús.' ?>
                                </div>
                                <?php if (count($det['items']) === 0): ?>
                                <div class="pm-empty">Este menú horizontal no tiene submenús catalogados.</div>
                                <?php else: ?>
                                <div class="pm-tree">
                                <?php foreach ($det['items'] as $grupo):
                                    if ($grupo['row']): ?>
                                    <button type="button" class="pm-menuv-row <?= !empty($grupo['row']['_activo']) ? 'is-on' : 'is-off' ?>" data-menu-v="<?= (int)$grupo['row']['id_menu_v'] ?>">
                                        <span><strong><?= pm_h($grupo['row']['menu']) ?></strong><small><?= pm_h($grupo['row']['pagina']) ?></small></span>
                                        <span class="pm-mini"><?= !empty($grupo['row']['_activo']) ? 'Activo' : 'Desactivado' ?></span>
                                    </button>
                                    <?php endif;
                                    foreach ($grupo['children'] as $sub):
                                        if ($sub['row']): ?>
                                        <button type="button" class="pm-menuv-row pm-depth-2 <?= !empty($sub['row']['_activo']) ? 'is-on' : 'is-off' ?>" data-menu-v="<?= (int)$sub['row']['id_menu_v'] ?>">
                                            <span><strong><?= pm_h($sub['row']['menu']) ?></strong><small><?= pm_h($sub['row']['pagina']) ?></small></span>
                                            <span class="pm-mini"><?= !empty($sub['row']['_activo']) ? 'Activo' : 'Desactivado' ?></span>
                                        </button>
                                        <?php endif;
                                        foreach ($sub['children'] as $n3): ?>
                                        <button type="button" class="pm-menuv-row pm-depth-3 <?= !empty($n3['_activo']) ? 'is-on' : 'is-off' ?>" data-menu-v="<?= (int)$n3['id_menu_v'] ?>">
                                            <span><strong><?= pm_h($n3['menu']) ?></strong><small><?= pm_h($n3['pagina']) ?></small></span>
                                            <span class="pm-mini"><?= !empty($n3['_activo']) ? 'Activo' : 'Desactivado' ?></span>
                                        </button>
                                        <?php endforeach;
                                    endforeach;
                                endforeach; ?>
                                </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="pm-save-row">
                        <button type="button" class="pm-save js-save-user">
                            <i class="bi bi-floppy-fill me-1"></i> Guardar permisos de <?= pm_h($u['nombre']) ?>
                        </button>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
        <?php endif; ?>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
(function () {
    var userBtns = [].slice.call(document.querySelectorAll('.pm-user-item'));
    var panels   = [].slice.call(document.querySelectorAll('.pm-user-panel'));

    function activateUser(uid) {
        userBtns.forEach(function (b) { b.classList.toggle('active', b.getAttribute('data-user-id') === uid); });
        panels.forEach(function (p) { p.classList.toggle('active', p.getAttribute('data-panel-user-id') === uid); });
    }

    function selectMenuH(panel, mh) {
        panel.querySelectorAll('.pm-menuh-card').forEach(function (c) { c.classList.toggle('is-selected', c.getAttribute('data-menu-h') === mh); });
        panel.querySelectorAll('.pm-menuh-detail').forEach(function (d) { d.classList.toggle('active', d.getAttribute('data-menu-h-detail') === mh); });
    }

    function refreshCard(card, active) {
        card.classList.toggle('is-active', active);
        card.classList.toggle('is-inactive', !active);
        var t = card.querySelector('.pm-toggle-h');
        t.className = 'pm-state pm-toggle-h ' + (active ? 'pm-state-on' : 'pm-state-off');
        t.textContent = active ? 'Activo' : 'Desactivado';
    }

    function syncCardFromRows(panel, mh) {
        var card   = panel.querySelector('.pm-menuh-card[data-menu-h="' + mh + '"]');
        var detail = panel.querySelector('.pm-menuh-detail[data-menu-h-detail="' + mh + '"]');
        if (!card || !detail) return;
        var active = [].some.call(detail.querySelectorAll('.pm-menuv-row'), function (r) { return r.classList.contains('is-on'); });
        refreshCard(card, active);
        var s = detail.querySelector('.pm-state');
        s.className = 'pm-state ' + (active ? 'pm-state-on' : 'pm-state-off');
        s.textContent = active ? 'Activo' : 'Desactivado';
        var m = detail.querySelector('.pm-message');
        m.className = 'pm-message ' + (active ? 'pm-message-on' : 'pm-message-off');
        m.textContent = active ? 'Módulo activo para este usuario.' : 'Módulo desactivado para este usuario.';
    }

    userBtns.forEach(function (b) {
        b.addEventListener('click', function () { activateUser(b.getAttribute('data-user-id')); });
    });

    document.querySelectorAll('.pm-menuh-card').forEach(function (card) {
        card.addEventListener('click', function (e) {
            var panel = card.closest('.pm-user-panel');
            var mh    = card.getAttribute('data-menu-h');
            selectMenuH(panel, mh);
            if (!e.target.closest('.pm-toggle-h')) return;
            var detail = panel.querySelector('.pm-menuh-detail[data-menu-h-detail="' + mh + '"]');
            var next   = !card.classList.contains('is-active');
            if (detail) detail.querySelectorAll('.pm-menuv-row').forEach(function (r) {
                r.classList.toggle('is-on', next);
                r.classList.toggle('is-off', !next);
                r.querySelector('.pm-mini').textContent = next ? 'Activo' : 'Desactivado';
            });
            syncCardFromRows(panel, mh);
        });
    });

    document.querySelectorAll('.pm-menuv-row').forEach(function (row) {
        row.addEventListener('click', function () {
            var panel  = row.closest('.pm-user-panel');
            var detail = row.closest('.pm-menuh-detail');
            row.classList.toggle('is-on');
            row.classList.toggle('is-off');
            row.querySelector('.pm-mini').textContent = row.classList.contains('is-on') ? 'Activo' : 'Desactivado';
            if (detail) syncCardFromRows(panel, detail.getAttribute('data-menu-h-detail'));
        });
    });

    document.querySelectorAll('.js-save-user').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var panel    = btn.closest('.pm-user-panel');
            var body     = panel.querySelector('.pm-detail-body');
            var name     = panel.querySelector('.pm-detail-name').textContent;
            var idU      = body.getAttribute('data-id-usuario');
            var menuH    = []; panel.querySelectorAll('.pm-menuh-card.is-active').forEach(function (c) { menuH.push(c.getAttribute('data-menu-h')); });
            var menuV    = []; panel.querySelectorAll('.pm-menuv-row.is-on').forEach(function (r) { menuV.push(r.getAttribute('data-menu-v')); });
            Swal.fire({
                title: 'Confirmar actualización',
                html: 'Se guardarán los permisos de <strong>' + name + '</strong>.<br><br>Menús activos: <strong>' + menuH.length + '</strong> · Submenús: <strong>' + menuV.length + '</strong>',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Sí, guardar',
                cancelButtonText: 'Cancelar',
                confirmButtonColor: '#2d3748',
                cancelButtonColor: '#64748b'
            }).then(function (r) {
                if (!r.isConfirmed) return;
                $.ajax({ url: 'ajax/guardar_permisos_menu.php', type: 'POST', dataType: 'json', traditional: true,
                    data: { modo: 'usuario', id_usuario: idU, 'menu_h': menuH, 'menu_v': menuV, 'menu_v_preservar': [] }
                }).done(function (res) {
                    if (!res || !res.ok) { Swal.fire({ title: 'Error', text: res && res.mensaje ? res.mensaje : 'No fue posible guardar.', icon: 'error', confirmButtonColor: '#2d3748' }); return; }
                    Swal.fire({ title: 'Permisos actualizados', text: 'Los cambios fueron guardados correctamente.', icon: 'success', confirmButtonColor: '#2d3748' }).then(function () { location.reload(); });
                }).fail(function (xhr) {
                    Swal.fire({ title: 'Error de conexión', text: String(xhr.responseText || '').substring(0, 250), icon: 'error', confirmButtonColor: '#2d3748' });
                });
            });
        });
    });

    /* filtros */
    function applyFilters() {
        var term   = (document.getElementById('pmSearch').value || '').toLowerCase();
        var type   = document.getElementById('pmTypeFilter').value;
        var school = (document.getElementById('pmSchoolFilter').value || '').toLowerCase();
        var first  = null;
        userBtns.forEach(function (b) {
            var ok = b.getAttribute('data-search').indexOf(term) !== -1 &&
                     (!type   || b.getAttribute('data-type')   === type) &&
                     (!school || b.getAttribute('data-school').indexOf(school) !== -1);
            b.style.display = ok ? '' : 'none';
            if (ok && !first) first = b.getAttribute('data-user-id');
        });
        var hasActive = userBtns.some(function (b) { return b.style.display !== 'none' && b.classList.contains('active'); });
        if (!hasActive && first) activateUser(first);
    }
    document.getElementById('pmSearch').addEventListener('input', applyFilters);
    document.getElementById('pmTypeFilter').addEventListener('change', applyFilters);
    document.getElementById('pmSchoolFilter').addEventListener('input', applyFilters);
    applyFilters();
})();
</script>
</body>
</html>
