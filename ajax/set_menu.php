<?php
session_start();

if (!isset($_SESSION["id_usuario"])) {
    http_response_code(401);
    echo "no_auth";
    exit;
}

if (isset($_GET["menu"])) {
    $_SESSION["menu"] = (int)$_GET["menu"];
}

echo "ok";
