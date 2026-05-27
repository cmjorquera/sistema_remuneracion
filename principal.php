<?php
session_start();

if (!isset($_SESSION["id_usuario"])) {
    header('Location: index.php');
    exit;
}

require("class/pagina.php");
require("class/funciones.php");
require("class/mysql.php");

$menu = isset($_SESSION["menu"]) ? (int)$_SESSION["menu"] : 1;
$pagina = new pagina(0);

$nom_raw     = isset($_SESSION["nom_usuario"]) ? $_SESSION["nom_usuario"] : "U";
$palabras    = preg_split('/\s+/', trim($nom_raw));
$iniciales   = "";
foreach (array_slice($palabras, 0, 2) as $p)
    $iniciales .= mb_strtoupper(mb_substr($p, 0, 1, "UTF-8"), "UTF-8");
$nom_display = htmlentities($nom_raw, ENT_HTML5, "UTF-8");
$id_colegio  = (int)$_SESSION["id_colegio"];
$nom_colegio = htmlentities($_SESSION["nom_colegio"], ENT_HTML5, "UTF-8");
$id_usuario  = (int)$_SESSION["id_usuario"];
?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="icon" type="image/png" href="imagen/favicon.png">
<title>Seduc Personal</title>
<script src="js/jquery-3.6.0.min.js"></script>
<link rel="stylesheet" href="css/font-awesome.min.css">
<link rel="stylesheet" href="css/principal.css">
</head>

<body class="sp-shell">

<!-- ============================================================
     SIDEBAR
     ============================================================ -->
<aside class="sp-sidebar" id="spSidebar">

    <!-- Brand -->
    <div class="sp-sidebar__brand">
        <img src="imagen/escudo/<?= $id_colegio ?>.png"
             onerror="this.onerror=null;this.src='imagen/escudo/<?= $id_colegio ?>.jpg';"
             class="sp-sidebar__escudo" alt="">
        <div class="sp-sidebar__brand-text">
            <span class="sp-sidebar__title"><?= $nom_colegio ?></span>
            <span class="sp-sidebar__subtitle">Seduc Personal</span>
        </div>
    </div>

    <!-- Navigation -->
    <nav class="sp-sidebar__nav" id="spNav">
        <?php $pagina->menu_all_seduc($menu); ?>
    </nav>

    <!-- User footer -->
    <div class="sp-sidebar__footer">
        <div class="sp-user">
            <div class="sp-user__avatar"><?= htmlspecialchars($iniciales) ?></div>
            <div class="sp-user__info">
                <span class="sp-user__name"><?= $nom_display ?></span>
                <span class="sp-user__sub">ID <?= $id_usuario ?></span>
            </div>
        </div>
    </div>

</aside>

<!-- ============================================================
     MAIN AREA
     ============================================================ -->
<div class="sp-main">

    <!-- TOPBAR -->
    <header class="sp-topbar">

        <button class="sp-topbar__toggle" id="spToggle" title="Colapsar menú">
            <i class="fa fa-bars"></i>
        </button>

        <div class="sp-topbar__actions">

            <!-- Notificaciones -->
            <div class="sp-drop-wrap" id="wrapNotif">
                <button class="sp-topbar__icon-btn" title="Notificaciones"
                        onclick="tbToggle('dropNotif',event)">
                    <i class="fa fa-bell-o"></i>
                    <span class="sp-badge sp-badge--orange" id="cntNotif" style="display:none">0</span>
                </button>
                <div class="sp-dropdown" id="dropNotif">
                    <div class="sp-drop-header">NOTIFICACIONES</div>
                    <div class="sp-drop-empty">Sin notificaciones nuevas</div>
                </div>
            </div>

            <!-- Mensajes -->
            <div class="sp-drop-wrap" id="wrapMsj">
                <button class="sp-topbar__icon-btn" title="Mensajes"
                        onclick="tbToggle('dropMsj',event)">
                    <i class="fa fa-envelope-o"></i>
                    <span class="sp-badge sp-badge--red" id="cntMsj" style="display:none">0</span>
                </button>
                <div class="sp-dropdown" id="dropMsj">
                    <div class="sp-drop-header">MENSAJES</div>
                    <div class="sp-drop-empty">No hay mensajes</div>
                </div>
            </div>

            <div class="sp-topbar__divider"></div>

            <!-- Menú usuario -->
            <div class="sp-drop-wrap" id="wrapUser">
                <button class="sp-topbar__user-btn" onclick="tbToggle('dropUser',event)">
                    <div class="sp-avatar"><?= htmlspecialchars($iniciales) ?></div>
                    <span class="sp-topbar__uname"><?= $nom_display ?></span>
                    <i class="fa fa-chevron-down sp-chevron"></i>
                </button>
                <div class="sp-dropdown sp-dropdown--right" id="dropUser">
                    <?php
                    $dbMenuUser  = new MySQL('sistema_personal', '', '');
                    $sqlMenuUser = "SELECT nombre, url, icono, tipo FROM menu_cabecera
                                    WHERE visible = 'si' ORDER BY orden ASC";
                    $resMenuUser = $dbMenuUser->consultaSafe($sqlMenuUser);
                    while ($resMenuUser && ($rowMenuUser = $dbMenuUser->fetch_array($resMenuUser))) {
                        $tipoMenu   = $rowMenuUser['tipo'];
                        $claseMenu  = ($tipoMenu === 'danger') ? 'sp-drop-item sp-drop-item--danger' : 'sp-drop-item';
                        $targetMenu = ($tipoMenu === 'danger') ? '_top' : 'trabajo';
                        if ($tipoMenu === 'danger') echo '<div class="sp-drop-divider"></div>';
                        echo '<a class="' . $claseMenu . '" href="' . htmlspecialchars($rowMenuUser['url']) . '" target="' . $targetMenu . '">';
                        echo '<i class="' . htmlspecialchars($rowMenuUser['icono']) . '"></i> ';
                        echo htmlspecialchars($rowMenuUser['nombre']);
                        echo '</a>';
                    }
                    ?>
                </div>
            </div>

        </div>
    </header>

    <!-- CONTENIDO (iframe) -->
    <main class="sp-content">
        <iframe id="contenido"
                name="trabajo"
                src="personal/personal_lista.php"
                frameborder="0"
                scrolling="auto"></iframe>
    </main>

</div>

<!-- ============================================================
     SCRIPTS
     ============================================================ -->
<script>
/* ── spNavegar(): carga página en iframe, marca activo y abre el grupo padre ── */
function spNavegar(pag) {
    if (!pag || pag === '' || pag === 'undefined') return;
    var frame = document.getElementById('contenido');
    if (frame) frame.src = pag;
    document.querySelectorAll('#spNav .sp-link').forEach(function(a) { a.classList.remove('is-active'); });
    document.querySelectorAll('#spNav .sp-link').forEach(function(a) {
        var oc = a.getAttribute('onclick') || '';
        if (oc.indexOf("'" + pag + "'") !== -1) {
            a.classList.add('is-active');
            spAbrirGrupoDe(a);
        }
    });
}

/* Abre el sp-group que contiene el elemento dado */
function spAbrirGrupoDe(el) {
    var node = el;
    while (node && !node.classList.contains('sp-sidebar__nav')) {
        if (node.classList.contains('sp-group') && !node.classList.contains('sp-group--salir')) {
            spAbrirGrupo(node);
            return;
        }
        node = node.parentElement;
    }
}

/* Accordion: cierra todos, abre sólo el indicado */
function spAbrirGrupo(grupo) {
    document.querySelectorAll('#spNav .sp-group:not(.sp-group--salir)').forEach(function(g) {
        g.classList.add('is-closed');
    });
    grupo.classList.remove('is-closed');
}

/* ── cambiopag(): compatibilidad con páginas internas del iframe ── */
function cambiopag(p1, p2, p3, p4) {
    if (arguments.length >= 4) {
        var pag = p3, np = p4;
        if (np === 0 && pag && pag !== '' && pag !== 'undefined')
            spNavegar(pag);
    }
}

/* ── Estado compartido del sidebar ── */
var spSidebar   = document.getElementById('spSidebar');
var spToggleBtn = document.getElementById('spToggle');
var spCollapsed = localStorage.getItem('sp_sidebar_collapsed') === '1';

function spAplicarColapso() {
    spSidebar.classList.toggle('is-collapsed', spCollapsed);
    spToggleBtn.title = spCollapsed ? 'Expandir menú' : 'Colapsar menú';
}
function spExpandir() {
    spCollapsed = false;
    localStorage.setItem('sp_sidebar_collapsed', '0');
    spAplicarColapso();
}
spAplicarColapso();
spToggleBtn.addEventListener('click', function () {
    spCollapsed = !spCollapsed;
    localStorage.setItem('sp_sidebar_collapsed', spCollapsed ? '1' : '0');
    spAplicarColapso();
});

/* ── Accordion de grupos y submenús ── */
document.getElementById('spNav').addEventListener('click', function (e) {
    /* Clic en label del grupo */
    var label = e.target.closest && e.target.closest('.sp-group__label');
    if (label) {
        var grupo = label.parentElement;
        if (grupo.classList.contains('sp-group--salir')) return;
        if (spCollapsed) spExpandir();
        var cerrado = grupo.classList.contains('is-closed');
        document.querySelectorAll('#spNav .sp-group:not(.sp-group--salir)').forEach(function(g) {
            g.classList.add('is-closed');
        });
        if (cerrado) grupo.classList.remove('is-closed');
        return;
    }
    /* Clic en link con sub-items → toggle submenu interno */
    var toggle = e.target.closest('.sp-has-sub > .sp-link');
    if (!toggle) return;
    e.preventDefault();
    toggle.parentElement.classList.toggle('is-open');
});

/* ── Dropdowns topbar ── */
function tbToggle(id, e) {
    e.stopPropagation();
    var el      = document.getElementById(id);
    var abierto = el.classList.contains('tb-open');
    document.querySelectorAll('.sp-dropdown').forEach(function (d) { d.classList.remove('tb-open'); });
    if (!abierto) el.classList.add('tb-open');
}
document.addEventListener('click', function () {
    document.querySelectorAll('.sp-dropdown').forEach(function (d) { d.classList.remove('tb-open'); });
});

/* ── Estado inicial: abrir el grupo del item activo (primera página) ── */
(function () {
    var inicial = 'personal/personal_lista.php';
    var encontrado = false;
    document.querySelectorAll('#spNav .sp-link').forEach(function (a) {
        var oc = a.getAttribute('onclick') || '';
        if (oc.indexOf("'" + inicial + "'") !== -1 && !encontrado) {
            encontrado = true;
            a.classList.add('is-active');
            /* Abrir sub-items si está dentro de un sp-has-sub */
            var li = a.parentElement;
            while (li && !li.classList.contains('sp-sidebar__nav')) {
                if (li.classList.contains('sp-has-sub')) li.classList.add('is-open');
                li = li.parentElement;
            }
            /* Abrir el grupo (accordion) */
            spAbrirGrupoDe(a);
        }
    });
    /* Si no encontró ningún activo, abrir el primer grupo */
    if (!encontrado) {
        var primero = document.querySelector('#spNav .sp-group:not(.sp-group--salir)');
        if (primero) primero.classList.remove('is-closed');
    }
}());
</script>

</body>
</html>
