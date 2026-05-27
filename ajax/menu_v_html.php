<?php
session_start();

if (!isset($_SESSION["id_usuario"])) {
    http_response_code(401);
    echo "";
    exit;
}

require("../class/pagina.php");
require("../class/funciones.php");
require("../class/mysql.php");

$menu = isset($_GET["menu"]) ? (int)$_GET["menu"] : (isset($_SESSION["menu"]) ? (int)$_SESSION["menu"] : 1);
$_SESSION["menu"] = $menu;

$pagina = new pagina(0);

// Devuelve el <div id="cssmenu">...</div> para inyectar via AJAX
$pagina->menu_v($menu);
