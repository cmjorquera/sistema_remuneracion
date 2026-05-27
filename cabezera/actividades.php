<?php
session_start();

if (!isset($_SESSION["id_usuario"])) {
    header("Location: ../index.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Actividades del Usuario</title>
    <link rel="stylesheet" href="../css/font-awesome.min.css">
    <link rel="stylesheet" href="../css/cabezera.css">
</head>
<body>

<div class="act-page">

    <section class="act-hero">
        <small><i class="fa fa-list-ul"></i> Historial</small>
        <h2>Actividades del Usuario</h2>
    </section>

    <section class="act-grid">
        <div class="act-card">
            <small>Actividades hoy</small>
            <h3>12</h3>
        </div>
        <div class="act-card">
            <small>Horarios modificados</small>
            <h3>5</h3>
        </div>
        <div class="act-card">
            <small>Funcionarios revisados</small>
            <h3>18</h3>
        </div>
        <div class="act-card">
            <small>Último acceso</small>
            <h3 style="font-size:18px;"><?= date('d-m-Y') ?></h3>
        </div>
    </section>

    <section class="act-filters">
        <input class="act-input" type="date" placeholder="Desde">
        <input class="act-input" type="date" placeholder="Hasta">
        <select class="act-input">
            <option>Todos los módulos</option>
            <option>Horario funcionarios</option>
            <option>Funcionarios</option>
            <option>Sistema</option>
            <option>Presupuesto</option>
        </select>
        <select class="act-input">
            <option>Todas las acciones</option>
            <option>Crear</option>
            <option>Editar</option>
            <option>Eliminar</option>
            <option>Login</option>
            <option>Descargar</option>
        </select>
        <button class="act-btn">
            <i class="fa fa-search"></i> Filtrar
        </button>
    </section>

    <section class="act-content">

        <div class="act-panel">
            <h3><i class="fa fa-clock-o"></i> Últimas actividades</h3>
            <table class="act-table">
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Módulo</th>
                        <th>Acción</th>
                        <th>Descripción</th>
                        <th>IP</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><?= date('d-m-Y') ?> 10:22</td>
                        <td><span class="badge b-horario">Horario</span></td>
                        <td>Editar</td>
                        <td>Modificó horario del funcionario ID 255</td>
                        <td>192.168.1.10</td>
                    </tr>
                    <tr>
                        <td><?= date('d-m-Y') ?> 09:50</td>
                        <td><span class="badge b-horario">Horario</span></td>
                        <td>Crear</td>
                        <td>Agregó horario para el año en curso</td>
                        <td>192.168.1.10</td>
                    </tr>
                    <tr>
                        <td><?= date('d-m-Y', strtotime('-1 day')) ?> 18:10</td>
                        <td><span class="badge b-sistema">Sistema</span></td>
                        <td>Login</td>
                        <td>Inicio de sesión correcto</td>
                        <td>192.168.1.10</td>
                    </tr>
                    <tr>
                        <td><?= date('d-m-Y', strtotime('-1 day')) ?> 16:45</td>
                        <td><span class="badge b-presupuesto">Presupuesto</span></td>
                        <td>Descargar</td>
                        <td>Descargó reporte Excel de distribución docente</td>
                        <td>192.168.1.10</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="act-panel">
            <h3><i class="fa fa-bar-chart"></i> Actividad semanal</h3>
            <div class="chart-box">
                <div class="bar" style="height:50px;"><span>Lun</span></div>
                <div class="bar" style="height:90px;"><span>Mar</span></div>
                <div class="bar" style="height:140px;"><span>Mié</span></div>
                <div class="bar" style="height:110px;"><span>Jue</span></div>
                <div class="bar" style="height:70px;"><span>Vie</span></div>
            </div>

            <hr style="margin:32px 0 16px; border:0; border-top:1px solid var(--cb-border)">

            <h3><i class="fa fa-history"></i> Línea rápida</h3>
            <div class="timeline-item">
                <div class="timeline-icon"><i class="fa fa-sign-in"></i></div>
                <div>
                    <strong>Inicio de sesión</strong><br>
                    <small style="color:#64748b">Hoy <?= date('H:i') ?></small>
                </div>
            </div>
            <div class="timeline-item">
                <div class="timeline-icon"><i class="fa fa-pencil"></i></div>
                <div>
                    <strong>Editó horario</strong><br>
                    <small style="color:#64748b">Funcionario ID 255</small>
                </div>
            </div>
            <div class="timeline-item">
                <div class="timeline-icon"><i class="fa fa-download"></i></div>
                <div>
                    <strong>Descargó reporte</strong><br>
                    <small style="color:#64748b">Excel de horarios</small>
                </div>
            </div>
        </div>

    </section>

</div>

</body>
</html>
