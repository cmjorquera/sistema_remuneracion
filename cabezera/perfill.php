<?php
session_start();

if (!isset($_SESSION["id_usuario"])) {
    header("Location: ../index.php");
    exit;
}

require_once "../class/mysql.php";

$db = new MySQL("personal", "", "");

$id_usuario = (int)$_SESSION["id_usuario"];

$sql = "
    SELECT id_usuario, usuario, nombre, id_colegio,
           id_funcionario, id_usuario_tipo, identificador, multicolegio
    FROM usuario
    WHERE id_usuario = $id_usuario
    LIMIT 1
";

$res = $db->consulta($sql);
$row = $db->fetch_array($res);

$nombre     = $row ? trim($row['nombre'])  : '';
$correo     = $row ? trim($row['usuario']) : '';
$id_colegio = $row ? (int)$row['id_colegio'] : 0;

// Iniciales para el avatar
$partes    = array_filter(explode(' ', $nombre));
$iniciales = '';
foreach (array_slice($partes, 0, 2) as $p) {
    $iniciales .= mb_strtoupper(mb_substr($p, 0, 1));
}
if ($iniciales === '') $iniciales = 'UC';

// Nombre del colegio
$nom_colegio = '';
if ($id_colegio > 0) {
    $resCol = $db->consulta("SELECT nom_colegio FROM colegio WHERE id_colegio = $id_colegio LIMIT 1");
    if ($resCol) {
        $rowCol = $db->fetch_array($resCol);
        if ($rowCol) $nom_colegio = trim($rowCol['nom_colegio']);
    }
}
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Mi Perfil</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="../css/font-awesome.min.css">
    <link rel="stylesheet" href="../css/cabezera.css">
</head>
<body>

<div class="perfil-page">

    <section class="perfil-hero">
        <small><i class="fa fa-user-o"></i> Perfil de usuario</small>
        <h1>Mi Perfil</h1>
    </section>

    <section class="perfil-card">

        <div class="perfil-header">
            <div class="perfil-avatar">
                <?= htmlspecialchars($iniciales) ?>
            </div>
            <div>
                <h2 class="perfil-nombre"><?= htmlspecialchars($nombre) ?></h2>
                <p class="perfil-sub">Información general del usuario conectado</p>
            </div>
        </div>

        <div class="perfil-grid">
            <div class="perfil-item">
                <div class="perfil-label">ID Usuario</div>
                <div class="perfil-value"><?= htmlspecialchars($id_usuario) ?></div>
            </div>
            <div class="perfil-item">
                <div class="perfil-label">Nombre</div>
                <div class="perfil-value"><?= htmlspecialchars($nombre) ?></div>
            </div>
            <div class="perfil-item">
                <div class="perfil-label">Correo</div>
                <div class="perfil-value">
                    <?= $correo !== '' ? htmlspecialchars($correo) : 'No registrado' ?>
                </div>
            </div>
            <div class="perfil-item">
                <div class="perfil-label">Colegio</div>
                <div class="perfil-value">
                    <?= htmlspecialchars($nom_colegio) ?>
                    <?= $id_colegio > 0 ? ' (ID ' . $id_colegio . ')' : '' ?>
                </div>
            </div>
        </div>

    </section>

</div>

</body>
</html>
