<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (!isset($_SESSION['id_usuario'])) {
    header('Location: ../index.php');
    exit;
}

function renderTablaDemo()
{
    echo '
    <div class="table-responsive">
        <table class="table table-bordered table-hover align-middle mb-0 remu-table">
            <thead>
                <tr><th colspan="7" class="text-center">DATOS PERSONALES</th></tr>
                <tr>
                    <th>ID</th><th>Rut</th><th>Nombre</th>
                    <th>Apellido Paterno</th><th>Apellido Materno</th>
                    <th>Colegio</th><th>Año</th>
                </tr>
            </thead>
            <tbody>
                <tr><td colspan="7" class="text-center text-muted py-4">Tabla de ejemplo (sin datos cargados).</td></tr>
            </tbody>
        </table>
    </div>';
}

function renderTablaClasificacionDocente()
{
    echo '
    <div class="table-responsive">
        <table class="table table-bordered table-hover align-middle mb-0 remu-table">
            <thead>
                <tr><th colspan="10" class="text-center">CLASIFICACIÓN PROFESOR</th></tr>
                <tr>
                    <th>Asig. Depto 1</th><th>Asig. Depto 2</th><th>Asig. Depto 3</th>
                    <th>Electivo (Depto)</th><th>Profesor Jefe (x)</th><th>Jefe Depto. (x)</th>
                    <th>Coordinador (x)</th><th>Tipo Coordinador</th><th>Ciclo</th><th>Horas Totales</th>
                </tr>
            </thead>
            <tbody>
                <tr><td colspan="10" class="text-center text-muted py-4">Tabla de ejemplo (sin datos cargados).</td></tr>
            </tbody>
        </table>
    </div>';
}

function renderTablaHorasLectivas()
{
    echo '
    <div class="table-responsive">
        <table class="table table-bordered table-hover align-middle mb-0 remu-table">
            <thead>
                <tr><th colspan="8" class="text-center">HORAS LECTIVAS</th></tr>
                <tr>
                    <th>Horas Lectivas Asignatura 1</th><th>Horas Lectivas Asignatura 2</th>
                    <th>Horas Lectivas Asignatura 3</th><th>Horas Lectivas Electivos</th>
                    <th>Horas Acompa / Co-teacher</th><th>Hora Form. / asamblea</th>
                    <th>Turno de lectura</th><th>Total Horas Lectivas</th>
                </tr>
            </thead>
            <tbody>
                <tr><td colspan="8" class="text-center text-muted py-4">Tabla de ejemplo (sin datos cargados).</td></tr>
            </tbody>
        </table>
    </div>';
}

function renderTablaHorasNoLectivas()
{
    echo '
    <div class="table-responsive">
        <table class="table table-bordered table-hover align-middle mb-0 remu-table">
            <thead>
                <tr><th colspan="14" class="text-center">HORAS NO LECTIVAS</th></tr>
                <tr>
                    <th>Planificación</th><th>Jefatura de Curso</th><th>Tutoría</th>
                    <th>Perfecc. - Martes</th><th>Academia (sólo hrs. en contrato)</th>
                    <th>Extraprog. (Entrenam. / Coro, otros)</th><th>Laboratorio</th>
                    <th>Encargado(a) EPC</th><th>Turno de almuerzo</th><th>Turno de patio</th>
                    <th>T. entrada - salida</th><th>Otras HNL</th>
                    <th>Descripción de otras HNL</th><th>Total Horas No Lectivas</th>
                </tr>
            </thead>
            <tbody>
                <tr><td colspan="14" class="text-center text-muted py-4">Tabla de ejemplo (sin datos cargados).</td></tr>
            </tbody>
        </table>
    </div>';
}

function renderTablaTecnicoPedagogicas()
{
    echo '
    <div class="table-responsive">
        <table class="table table-bordered align-middle mb-0 remu-table">
            <thead>
                <tr><th colspan="6" class="text-center">HORAS TÉCNICO PEDAGÓGICAS</th></tr>
                <tr>
                    <th>Coordinacion</th><th>J. Depto.</th><th>Encargado UTP</th>
                    <th>Otras Horas Tecnico Pedagogicas</th><th>Descripción</th>
                    <th>Total Horas Técnico Pedagógicas</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>';
}

function renderTablaNoDocentes()
{
    echo '
    <div class="table-responsive">
        <table class="table table-bordered align-middle mb-0 remu-table">
            <thead>
                <tr><th colspan="3" class="text-center">OTRAS NO DOCENTES</th></tr>
                <tr>
                    <th>Otras No Docentes</th>
                    <th>Descripción horas no docentes</th>
                    <th>Total Horas No Docentes</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>';
}

function renderTablaTotalHoras()
{
    echo '
    <div class="table-responsive">
        <table class="table table-bordered align-middle mb-0 remu-table">
            <thead>
                <tr><th colspan="2" class="text-center">TOTAL HORAS</th></tr>
                <tr>
                    <th>Total horas Distribuidas</th>
                    <th>Diferencia</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>';
}

function renderTablaTurnolecturaenhoraslectivas()
{
    echo '
    <div class="table-responsive">
        <table class="table table-bordered align-middle mb-0 remu-table">
            <thead>
                <tr><th colspan="7" class="text-center">TURNO LECTURAS EN HORAS LECTIVAS</th></tr>
                <tr>
                    <th>Jornada Cronologica</th><th>HL Cronologica</th><th>HTP Cronologica</th>
                    <th>Otras no Doc Cronologica</th><th>HNL Cronologica</th>
                    <th>HL / HT</th><th>HNL / HT</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>';
}

function renderTablaRemuneraciones()
{
    echo '
    <div class="table-responsive">
        <table class="table table-bordered align-middle mb-0 remu-table">
            <thead>
                <tr><th colspan="2" class="text-center">REMUNERACIONES</th></tr>
                <tr>
                    <th>Sueldo Base</th>
                    <th>Valor Hora</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>';
}
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Carga Masiva | Presupuesto</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/presupuesto.css">
</head>
<body class="carga-body">

    <header class="top-header">
        Sistema Presupuesto | Carga Masiva
    </header>

    <main class="carga-wrap">
        <div class="card dashboard-card">
            <div class="card-body p-4 p-lg-5">
                <h1 class="dashboard-title mb-4">Carga Masiva — Distribución de Horas Docentes</h1>

                <section class="upload-zone mb-4">
                    <div class="row g-3 align-items-end">
                        <div class="col-12 col-lg-7">
                            <label for="archivo_excel" class="form-label upload-label">Archivo Excel (.xls / .xlsx)</label>
                            <input class="form-control" type="file" id="archivo_excel" accept=".xls,.xlsx">
                        </div>
                        <div class="col-12 col-sm-4 col-lg-2">
                            <label for="celda_inicio" class="form-label upload-label">Celda inicio lectura</label>
                            <input type="text" class="form-control" id="celda_inicio" placeholder="A4" value="A4">
                        </div>
                        <div class="col-12 col-sm-8 col-lg-3 d-grid">
                            <button type="button" class="btn btn-primary" onclick="procesarExcel()">Procesar Excel</button>
                        </div>
                    </div>
                </section>

                <ul class="nav nav-tabs flex-nowrap overflow-auto pb-1" id="tabsCargaMasiva" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab1" type="button" role="tab">Datos Personales</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab2" type="button" role="tab">Clasificación Profesor</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab3" type="button" role="tab">Horas Lectivas</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab4" type="button" role="tab">Horas No Lectivas</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab5" type="button" role="tab">Horas Técnico Pedagógicas</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab6" type="button" role="tab">Otras No Docentes</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab8" type="button" role="tab">Total Horas</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab7" type="button" role="tab">Turnos Lecturas en Horas Lectivas</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab10" type="button" role="tab">Remuneraciones</button>
                    </li>
                </ul>

                <div class="tab-content mb-4">
                    <div class="tab-pane fade show active" id="tab1" role="tabpanel">
                        <?php renderTablaDemo(); ?>
                    </div>
                    <div class="tab-pane fade" id="tab2" role="tabpanel">
                        <?php renderTablaClasificacionDocente(); ?>
                    </div>
                    <div class="tab-pane fade" id="tab3" role="tabpanel">
                        <?php renderTablaHorasLectivas(); ?>
                    </div>
                    <div class="tab-pane fade" id="tab4" role="tabpanel">
                        <?php renderTablaHorasNoLectivas(); ?>
                    </div>
                    <div class="tab-pane fade" id="tab5" role="tabpanel">
                        <?php renderTablaTecnicoPedagogicas(); ?>
                    </div>
                    <div class="tab-pane fade" id="tab6" role="tabpanel">
                        <?php renderTablaNoDocentes(); ?>
                    </div>
                    <div class="tab-pane fade" id="tab8" role="tabpanel">
                        <h5 class="section-title">Total Horas</h5>
                        <?php renderTablaTotalHoras(); ?>
                    </div>
                    <div class="tab-pane fade" id="tab7" role="tabpanel">
                        <?php renderTablaTurnolecturaenhoraslectivas(); ?>
                    </div>
                    <div class="tab-pane fade" id="tab10" role="tabpanel">
                        <?php renderTablaRemuneraciones(); ?>
                    </div>
                </div>

                <section>
                    <h5 class="section-title">Vista previa del archivo</h5>
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Rut</th><th>Nombre</th><th>Asignatura</th><th>Horas</th><th>Total</th>
                                </tr>
                            </thead>
                            <tbody id="tbody_preview_excel">
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-4">Sin datos cargados aún.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>

            </div>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function escaparHtml(valor) {
            return String(valor)
                .replaceAll("&", "&amp;")
                .replaceAll("<", "&lt;")
                .replaceAll(">", "&gt;")
                .replaceAll('"', "&quot;")
                .replaceAll("'", "&#39;");
        }

        async function procesarExcel() {
            const inputArchivo = document.getElementById("archivo_excel");
            const inputCelda   = document.getElementById("celda_inicio");
            const tbody        = document.getElementById("tbody_preview_excel");

            if (!inputArchivo.files || !inputArchivo.files[0]) {
                alert("Seleccione un archivo Excel.");
                return;
            }

            const formData = new FormData();
            formData.append("archivo_excel", inputArchivo.files[0]);
            formData.append("celda_inicio", inputCelda.value || "A1");

            tbody.innerHTML = '<tr><td colspan="5" class="text-center text-muted py-4">Procesando archivo...</td></tr>';

            try {
                const respuesta = await fetch("procesar_excel.php", { method: "POST", body: formData });
                const data      = await respuesta.json();

                if (!respuesta.ok) {
                    throw new Error(data && data.error ? data.error : "Error al leer el Excel.");
                }

                if (!Array.isArray(data) || data.length === 0) {
                    tbody.innerHTML = '<tr><td colspan="5" class="text-center text-muted py-4">No hay datos para mostrar.</td></tr>';
                    return;
                }

                tbody.innerHTML = data.map((fila) => {
                    const columnas = (Array.isArray(fila) ? fila : []).map(c => `<td>${escaparHtml(c)}</td>`).join("");
                    return `<tr>${columnas}</tr>`;
                }).join("");

            } catch (error) {
                const mensaje = error instanceof Error ? error.message : "Error inesperado.";
                tbody.innerHTML = `<tr><td colspan="5" class="text-center text-danger py-4">${escaparHtml(mensaje)}</td></tr>`;
            }
        }
    </script>
</body>
</html>
