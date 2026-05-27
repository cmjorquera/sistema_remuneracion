<?php
require_once __DIR__ . '/../class/mysql.php';
header('Content-Type: application/json');

$email = isset($_POST['email']) ? trim($_POST['email']) : '';
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['found' => false]);
    exit;
}

$db  = new MySQL('sistema_personal', '', '');
$e   = addslashes($email);

$rsU = $db->consulta("SELECT id_colegio, id_usuario_tipo FROM usuario WHERE usuario = '{$e}' LIMIT 1");
if (!$rsU || $db->num_rows($rsU) === 0) {
    echo json_encode(['found' => false]);
    exit;
}
$u          = $db->fetch_array($rsU);
$id_colegio = (int)$u['id_colegio'];
$tipo       = (int)$u['id_usuario_tipo'];

$color_principal  = '';
$color_secundario = '';
$nom_colegio      = '';

if ($id_colegio > 0) {
    $rsC = $db->consulta("SELECT nom_colegio, color_principal, color_secundario FROM colegio WHERE id_colegio = {$id_colegio} LIMIT 1");
    if ($rsC && $db->num_rows($rsC) > 0) {
        $c               = $db->fetch_array($rsC);
        $nom_colegio     = (string)$c['nom_colegio'];
        $color_principal = (string)$c['color_principal'];
        $color_secundario= (string)$c['color_secundario'];
    }
}

echo json_encode([
    'found'           => true,
    'id_colegio'      => $id_colegio,
    'is_admin'        => $tipo === 1,
    'color_principal' => $color_principal,
    'color_secundario'=> $color_secundario,
    'nom_colegio'     => $nom_colegio,
]);
