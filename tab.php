<?php
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
if (!isset($_SESSION['id_usuario'])) { header('Location: index.php'); exit; }

require_once __DIR__ . '/class/mysql.php';
require_once __DIR__ . '/class/funciones.php';
require_once __DIR__ . '/class/persona.php';

$funcion = new funciones();

$id     = isset($_GET['id'])     ? (int)$_GET['id']     : 0;
$activo = isset($_GET['activo']) ? (int)$_GET['activo'] : 1;
$grupo  = isset($_GET['grupo'])  ? preg_replace('/[^a-zA-Z_]/', '', $_GET['grupo']) : 'funcionario';

/* ---- Leer pestañas desde la tabla tab ---- */
$db = new MySQL('personal', '', '');
$tabs = [];
$qTabs = $db->consulta("SELECT * FROM tab WHERE grupo = '" . $db->escape($grupo) . "' ORDER BY orden");
if ($db->num_rows($qTabs) > 0) {
    while ($row = $db->fetch_array($qTabs)) {
        $tabs[] = $row;
    }
}
$db->LimpiarConsulta();
$db->CerrarConexion();

/* ---- Determinar página activa ---- */
$pag_activa = '';
$tab_activo_nombre = '';
foreach ($tabs as $t) {
    if ((int)$t['id_tab'] === $activo) {
        $pag_activa         = $t['pagina'];
        $tab_activo_nombre  = $t['tab'];
        break;
    }
}
if ($pag_activa === '' && !empty($tabs)) {
    $activo             = (int)$tabs[0]['id_tab'];
    $pag_activa         = $tabs[0]['pagina'];
    $tab_activo_nombre  = $tabs[0]['tab'];
}

/* Normalize legacy paths stored relative to tab/tab.php (strip leading ../) */
$pag_activa = ltrim(preg_replace('#^(\.\./)+#', '', $pag_activa), '/');

/* ---- Nombre del funcionario para el título ---- */
$nombreFuncionario = '';
if ($id > 0) {
    $dbP = new MySQL('personal', '', '');
    $qP  = $dbP->consulta("SELECT nombre, ape_paterno, ape_materno FROM funcionario WHERE id_funcionario = $id LIMIT 1");
    if ($dbP->num_rows($qP) > 0) {
        $rowP = $dbP->fetch_array($qP);
        $nombreFuncionario = trim(
            ($rowP['nombre'] ?? '') . ' ' .
            ($rowP['ape_paterno'] ?? '') . ' ' .
            ($rowP['ape_materno'] ?? '')
        );
    }
    $dbP->LimpiarConsulta();
    $dbP->CerrarConexion();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($nombreFuncionario ?: 'Ficha Funcionario', ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="css/personal.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <script src="js/jquery-3.6.0.min.js"></script>
    <script src="js/validar.js"></script>
    <script src="js/comun.js"></script>
    <script src="js/select03.js"></script>
</head>
<body class="personal-body">
<div class="personal-wrap">

    <!-- ===== Tab navigation ===== -->
    <nav class="personal-tabs">
        <?php foreach ($tabs as $t):
            $isActive = (int)$t['id_tab'] === $activo;
            $href = 'tab.php?grupo=' . urlencode($grupo) . '&activo=' . (int)$t['id_tab'] . '&id=' . $id;
        ?>
        <a href="<?= htmlspecialchars($href, ENT_QUOTES, 'UTF-8') ?>"
           class="personal-tab-link<?= $isActive ? ' active' : '' ?>">
            <?= !empty($t['icono']) ? '<i class="bi ' . htmlspecialchars($t['icono'], ENT_QUOTES, 'UTF-8') . '"></i>' : '' ?>
            <?= htmlspecialchars($t['tab'], ENT_QUOTES, 'UTF-8') ?>
        </a>
        <?php endforeach; ?>
    </nav>

    <!-- ===== Tab content ===== -->
    <div class="personal-content">
        <?php
        if ($pag_activa !== '') {
            $ruta = __DIR__ . '/' . ltrim($pag_activa, '/');
            if (file_exists($ruta)) {
                include $ruta;
            } else {
                echo '<div class="tab-stub"><i class="bi bi-file-earmark-x"></i><p>Página no encontrada: ' . htmlspecialchars($pag_activa, ENT_QUOTES, 'UTF-8') . '</p></div>';
            }
        } else {
            echo '<div class="tab-stub"><i class="bi bi-layout-tabs"></i><p>No hay pestañas configuradas para este grupo.</p></div>';
        }
        ?>
    </div>

</div>
</body>
</html>
