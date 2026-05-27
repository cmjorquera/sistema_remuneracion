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
$pagina = new pagina(0);
?>
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>menu vertical</title>
<script src="js/jquery-3.6.0.min.js"></script>
<link rel="stylesheet" href="css/font-awesome.min.css">
<link rel="stylesheet" href="css/index.css">
<link rel="stylesheet" href="css/topbar.css">
<style>
html, body { margin: 0; padding: 0; height: 100%; background: #3f424a; }
/* Estilos sidebar vertical */
#sidebar-menu a {
  position: relative;
  min-height: 38px;
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 9px 12px;
  border-radius: 7px;
  color: rgba(238,242,247,.86);
  font-size: 14px;
  font-weight: 700;
  text-decoration: none;
  transition: background .16s ease, color .16s ease;
}
#sidebar-menu a:hover { background: rgba(255,255,255,.08); color: #fff; }
#sidebar-menu a.activo {
  background: rgba(0,91,150,.38);
  color: #fff;
  border-left: 2px solid #f4b000;
  padding-left: 10px;
}
.grupo-label {
  padding: 0 12px 6px;
  color: rgba(238,242,247,.46);
  font-size: 10px;
  font-weight: 900;
  letter-spacing: .08em;
  text-transform: uppercase;
  margin-top: 14px;
}
</style>
</head>
<body>
<div id="sidebar-menu" style="padding: 12px 8px;">
  <?php $pagina->menu_v($menu); ?>
</div>
<script>
function cambiopag(p1, p2, pagina, np) {
  if (parent && parent.cambiopag) parent.cambiopag(p1, p2, pagina, np);
}
</script>
</body>
</html>
