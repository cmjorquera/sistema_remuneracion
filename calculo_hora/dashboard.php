<?php

if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }
if (!isset($_SESSION['id_usuario'])) {
    echo '<script>top.location.replace("../login.php");</script>';
    exit;
}

require_once __DIR__ . '/config.php';

$id_colegio = isset($_SESSION['id_colegio']) ? (int)$_SESSION['id_colegio'] : 0;
$anoActual  = (int)date('Y');
$nomColegio = '';

if ($id_colegio > 0) {
    $db  = calculoHoraDb();
    $res = $db->consulta("SELECT nom_colegio FROM colegio WHERE id_colegio = $id_colegio LIMIT 1");
    $row = $db->fetch_array($res);
    $nomColegio = $row ? $row['nom_colegio'] : '';
}

function h(mixed $v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard – Horas <?= $anoActual ?></title>
    <link rel="stylesheet" href="../css/bootstrap.min.css?v=<?= filemtime(__DIR__ . '/../css/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="../css/font-awesome.min.css?v=<?= filemtime(__DIR__ . '/../css/font-awesome.min.css') ?>">
    <link rel="stylesheet" href="../css/tabla.css?v=<?= filemtime(__DIR__ . '/../css/tabla.css') ?>">
    <link rel="stylesheet" href="../css/calculo_hora.css?v=<?= filemtime(__DIR__ . '/../css/calculo_hora.css') ?>">
    <link rel="stylesheet" href="../css/dashboard_calculo.css?v=<?= filemtime(__DIR__ . '/../css/dashboard_calculo.css') ?>">
</head>
<body>
<div class="ch-page">
    <main class="ch-layout">

        <!-- Hero -->
        <section class="ch-hero">
            <div class="ch-hero__eyebrow">
                <i class="bi bi-bar-chart-fill"></i>
                Dashboard · Calculadora docente1111
            </div>
            <h1 class="ch-hero__title">Resumen de Horarios <?= $anoActual ?></h1>
            <div class="ch-hero__chips">
                <?php if ($nomColegio): ?>
                <span class="ch-chip"><i class="bi bi-building"></i> <?= h($nomColegio) ?></span>
                <?php endif; ?>
                <a href="index.php" class="ch-chip ch-chip--action">
                    <i class="bi bi-arrow-left"></i> Volver al módulo
                </a>
            </div>
        </section>

        <!-- KPIs -->
        <div class="dsh-kpi-grid" id="kpiGrid">
            <div class="dsh-kpi-skeleton"></div>
            <div class="dsh-kpi-skeleton"></div>
            <div class="dsh-kpi-skeleton"></div>
            <div class="dsh-kpi-skeleton"></div>
            <div class="dsh-kpi-skeleton"></div>
            <div class="dsh-kpi-skeleton"></div>
        </div>

        <!-- Gráficos -->
        <div class="dsh-charts-row">
            <div class="ch-card">
                <div class="ch-card__header">
                    <div>
                        <h2>Estado de horarios</h2>
                        <p>Distribución por estado · año <?= $anoActual ?></p>
                    </div>
                </div>
                <div class="ch-card__body dsh-donut-body">
                    <canvas id="chartEstados"></canvas>
                </div>
            </div>
            <div class="ch-card">
                <div class="ch-card__header">
                    <div>
                        <h2>Top 10 – Más horas</h2>
                        <p>Funcionarios con mayor jornada cronológica · <?= $anoActual ?></p>
                    </div>
                </div>
                <div class="ch-card__body dsh-bar-body">
                    <canvas id="chartTop10"></canvas>
                </div>
            </div>
        </div>

        <!-- Tabla alertas -->
        <section class="ch-card">
            <div class="ch-card__header">
                <div>
                    <h2>Alertas</h2>
                    <p>Funcionarios sin horario o fuera del rango permitido</p>
                </div>
                <div class="ch-toolbar">
                    <span class="dsh-badge-count" id="alertasBadge" hidden></span>
                </div>
            </div>
            <div class="ch-card__body ch-card__body--no-pad">
                <div class="ch-table-responsive">
                    <table class="ch-employee-table">
                        <thead>
                            <tr>
                                <th>RUN</th>
                                <th>Nombre</th>
                                <th>Jornada total</th>
                                <th>H. Lectivas (ped.)</th>
                                <th>H. No lectivas (ped.)</th>
                                <th>Colación (min)</th>
                                <th>Estado</th>
                            </tr>
                        </thead>
                        <tbody id="alertasBody">
                            <tr><td colspan="7" class="ch-empty-table">Cargando...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

    </main>
</div>

<script>
window.DSH_CONFIG = {
    ajaxUrl: 'ajax/dashboard_data.php',
    ano: <?= $anoActual ?>
};
</script>
<script src="../sistema_version_5/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="../sistema_version_5/vendor/chart.js/Chart.bundle.min.js"></script>
<script src="js/dashboard.js"></script>
</body>
</html>
