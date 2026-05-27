<?php
session_start();
require("class/pagina.php");
require("class/funciones.php");
require("class/mysql.php");

foreach($_POST as $nombre_campo => $valor) {
    $valor = str_replace("'","''",$valor);
    $asignacion = "\$".$nombre_campo."='".addslashes($valor)."';";
    eval($asignacion);
}
foreach($_GET as $nombre_campo => $valor) {
    $valor = str_replace("'","''",$valor);
    $asignacion = "\$".$nombre_campo."='".addslashes($valor)."';";
    eval($asignacion);
}

$menu = isset($menu) ? $menu : 1;
$_SESSION["menu"] = $menu;
$pagina = new pagina(0);
?>
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>menu</title>
<script src="js/jquery-3.6.0.min.js"></script>
<link rel="stylesheet" href="css/font-awesome.min.css">
<link rel="stylesheet" href="css/index.css">
<link rel="stylesheet" href="css/topbar.css">
<style>
body { margin: 0; padding: 0; background: transparent; }
.topbar-nav-h { display: flex; align-items: center; gap: 4px; flex-wrap: wrap; }
.topbar-nav-h a {
  padding: 7px 12px;
  border-radius: 10px;
  font-size: 13px;
  font-weight: 700;
  color: var(--muted, #64748b);
  text-decoration: none;
  transition: .15s ease;
}
.topbar-nav-h a:hover { background: #eef2ff; color: var(--text, #0f172a); }
.topbar-nav-h a.activo { background: #eef2ff; color: var(--primary, #2f57b7); }
</style>
</head>
<body>
<nav class="topbar-nav-h" id="menu_h">
  <?php $pagina->menu_h($menu); ?>
</nav>
<script>
function cambiopag(op) {
  if (parent && parent.cambiopag) parent.cambiopag(op);
}
</script>
</body>
</html>
