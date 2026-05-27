<?php
// Pantalla base para carga masiva de distribución de horas docentes.
// Solo estructura visual (sin lectura de Excel ni persistencia en BD).

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$idColegioSesion = isset($_SESSION['id_colegio']) ? (int)$_SESSION['id_colegio'] : 0;

require_once __DIR__ . '/../class/mysql.php';
require_once __DIR__ . '/../class/funciones.php';
require_once __DIR__ . '/class/datosPresupuesto.php';

$fn = new DatoPresupuesto();
$funcion = new funciones();
$cabecerasDistribucion = $fn->get_cabeceras_distribucion();
$nombresCabecerasDistribucion = array();
$sexosCarga = $funcion->obtenerSexos();
$nacionalidadesCarga = $funcion->obtenerNacionalidades();
$estadosCivilesCarga = $funcion->obtenerEstadosCiviles();
$nombreColegioSesion = isset($_SESSION['nom_colegio']) ? (string)$_SESSION['nom_colegio'] : '';
$escudoColegioRelativo = '';
$totalFuncionariosConDatos = 0;
$totalDocentesPendientesPresupuesto = 0;

if ($idColegioSesion > 0) {
    $rutaEscudoPng = __DIR__ . '/../imagen/escudo/' . $idColegioSesion . '.png';
    $rutaEscudoJpg = __DIR__ . '/../imagen/escudo/' . $idColegioSesion . '.jpg';

    if (file_exists($rutaEscudoPng)) {
        $escudoColegioRelativo = '../imagen/escudo/' . $idColegioSesion . '.png';
    } elseif (file_exists($rutaEscudoJpg)) {
        $escudoColegioRelativo = '../imagen/escudo/' . $idColegioSesion . '.jpg';
    }

    $dbFuncionariosVigentes = new MySQL('personal', '', '');

    $anoCargaActual = (int)date('Y');
    $sqlFuncionariosConDatos = "
        SELECT COUNT(DISTINCT base.id_funcionario) AS total
        FROM (
            SELECT id_funcionario
            FROM clasificacion_docente
            WHERE id_colegio = " . (int)$idColegioSesion . "
              AND ano = {$anoCargaActual}

            UNION

            SELECT id_funcionario
            FROM horas_lectivas_docente
            WHERE id_colegio = " . (int)$idColegioSesion . "
              AND ano = {$anoCargaActual}

            UNION

            SELECT id_funcionario
            FROM horas_no_lectivas_docente
            WHERE id_colegio = " . (int)$idColegioSesion . "
              AND ano = {$anoCargaActual}

            UNION

            SELECT id_funcionario
            FROM horas_tecnico_pedagogicas_docente
            WHERE id_colegio = " . (int)$idColegioSesion . "
              AND ano = {$anoCargaActual}

            UNION

            SELECT id_funcionario
            FROM horas_no_docentes_docente
            WHERE id_colegio = " . (int)$idColegioSesion . "
              AND ano = {$anoCargaActual}

            UNION

            SELECT id_funcionario
            FROM resumen_distribucion_docente
            WHERE id_colegio = " . (int)$idColegioSesion . "
              AND ano = {$anoCargaActual}
        ) base
    ";
    $rsFuncionariosConDatos = $dbFuncionariosVigentes->consulta($sqlFuncionariosConDatos);
    $rowFuncionariosConDatos = $rsFuncionariosConDatos ? $dbFuncionariosVigentes->fetch_array($rsFuncionariosConDatos) : null;
    $totalFuncionariosConDatos = isset($rowFuncionariosConDatos['total']) ? (int)$rowFuncionariosConDatos['total'] : 0;

    $sqlDocentesPendientesPresupuesto = "
        SELECT COUNT(DISTINCT base.id_funcionario) AS total
        FROM (
            SELECT DISTINCT fc.id_funcionario, fc.id_colegio
            FROM funcionario_colegio fc
            INNER JOIN funcionario f
                ON f.id_funcionario = fc.id_funcionario
            INNER JOIN funcionario_contrato fct
                ON fct.id_funcionario = fc.id_funcionario
               AND fct.id_colegio = fc.id_colegio
            WHERE fc.id_colegio = " . (int)$idColegioSesion . "
              AND fct.id_ccosto = 2811
              AND (
                    LOWER(TRIM(fc.vigente)) = 'si'
                 OR TRIM(fc.vigente) = '1'
                 OR COALESCE(fc.es_provisorio, 0) = 1
              )
        ) base
        LEFT JOIN clasificacion_docente cd
            ON cd.id_funcionario = base.id_funcionario
           AND cd.id_colegio = base.id_colegio
        LEFT JOIN horas_lectivas_docente hld
            ON hld.id_funcionario = base.id_funcionario
           AND hld.id_colegio = base.id_colegio
           AND hld.ano = {$anoCargaActual}
        LEFT JOIN horas_no_lectivas_docente hnld
            ON hnld.id_funcionario = base.id_funcionario
           AND hnld.id_colegio = base.id_colegio
           AND hnld.ano = {$anoCargaActual}
        LEFT JOIN horas_tecnico_pedagogicas_docente htpd
            ON htpd.id_funcionario = base.id_funcionario
           AND htpd.id_colegio = base.id_colegio
           AND htpd.ano = {$anoCargaActual}
        LEFT JOIN horas_no_docentes_docente hndd
            ON hndd.id_funcionario = base.id_funcionario
           AND hndd.id_colegio = base.id_colegio
           AND hndd.ano = {$anoCargaActual}
        LEFT JOIN resumen_distribucion_docente rdd
            ON rdd.id_funcionario = base.id_funcionario
           AND rdd.id_colegio = base.id_colegio
           AND rdd.ano = {$anoCargaActual}
        WHERE cd.id_funcionario IS NULL
    ";
    $rsDocentesPendientesPresupuesto = $dbFuncionariosVigentes->consulta($sqlDocentesPendientesPresupuesto);
    $rowDocentesPendientesPresupuesto = $rsDocentesPendientesPresupuesto ? $dbFuncionariosVigentes->fetch_array($rsDocentesPendientesPresupuesto) : null;
    $totalDocentesPendientesPresupuesto = isset($rowDocentesPendientesPresupuesto['total']) ? (int)$rowDocentesPendientesPresupuesto['total'] : 0;
}

foreach ($cabecerasDistribucion as $cabecera) {
    $nombresCabecerasDistribucion[] = isset($cabecera['nombre']) ? (string)$cabecera['nombre'] : '';
}

function renderTablaDemo()
{
    echo '
    <div class="table-responsive">
        <table id="tabla_datos_personales" class="table table-bordered table-hover align-middle mb-0 remu-table js-datatable">
            <thead>
                <tr>
                    <th colspan="8" class="text-center">DATOS PERSONALES</th>
                </tr>
                <tr>
                    <th>ID</th>
                    <th>Rut</th>
                    <th>Nombre</th>
                    <th>Apellido Paterno </th>
                    <th>Apellido Materno </th>           
                    <th>Colegio</th>
                    <th>Funcionario</th>
                    <th>Año</th>
                    <th>Carga horaria</th>
                </tr>
            </thead>
            <tbody id="tbody_datos_personales">
                <tr>
                    <td colspan="9" class="text-center text-muted py-4">Sin datos cargados aún.</td>
                </tr>
            </tbody>
        </table>
    </div>';
}

function renderTablaClasificacionDocente()
{
    echo '
    <div id="alerta_clasificacion_profesor" class="mb-3"></div>
    <div class="table-responsive">
        <table id="tabla_clasificacion_profesor" class="table table-bordered table-hover align-middle mb-0 remu-table js-datatable">
            <thead>
                <tr>
                    <th colspan="13" class="text-center">CLASIFICACIÓN PROFESOR</th>
                </tr>
                <tr>
                    <th>ID</th>
                    <th>Rut</th>
                    <th>Asig. Depto 1</th>
                    <th>Asig. Depto 2</th>
                    <th>Asig. Depto 3</th>
                    <th>Electivo (Depto)</th>
                    <th>Profesor Jefe (x)</th>
                    <th>Jefe Depto. (x)</th>
                    <th>Coordinador (x)</th>
                    <th>Tipo Coordinador</th>
                    <th>Ciclo</th>
                    <th>Horas Totales</th>
                    <th>Información</th>
                </tr>
            </thead>
            <tbody id="tbody_clasificacion_profesor">
                <tr>
                    <td colspan="13" class="text-center text-muted py-4">Tabla de ejemplo (sin datos cargados).</td>
                </tr>
            </tbody>
        </table>
    </div>';
}

function renderTablaHorasLectivas()
{
    echo '
    <div id="alerta_horas_lectivas" class="mb-3"></div>
    <div class="table-responsive">
        <table id="tabla_horas_lectivas" class="table table-bordered table-hover align-middle mb-0 remu-table js-datatable">
            <thead>
                <tr>
                    <th colspan="11" class="text-center">HORAS LECTIVAS</th>
                </tr>
                <tr>
                    <th>ID</th>
                    <th>Rut</th>
                    <th>Horas Lectivas Asignatura 1</th>
                    <th>Horas Lectivas Asignatura 2</th>
                    <th>Horas Lectivas Asignatura 3</th>
                    <th>Horas Lectivas Electivos</th>
                    <th>Hora Form. / asamblea</th>
                    <th>Horas Acompa / Co-teacher</th>
                    <th>Turno de lectura</th>
                    <th>Total Horas Lectivas</th>
                    <th>Información</th>
                </tr>
            </thead>
            <tbody id="tbody_horas_lectivas">
                <tr>
                    <td colspan="11" class="text-center text-muted py-4">Tabla de ejemplo (sin datos cargados).</td>
                </tr>
            </tbody>
        </table>
    </div>';
}

function renderTablaHorasNoLectivas()
{
    echo '
    <div id="alerta_horas_no_lectivas" class="mb-3"></div>
    <div class="table-responsive">
        <table id="tabla_horas_no_lectivas" class="table table-bordered table-hover align-middle mb-0 remu-table js-datatable">
            <thead>
                <tr>
                    <th colspan="17" class="text-center">HORAS NO LECTIVAS</th>
                </tr>
                <tr>
                    <th>ID</th>
                    <th>Rut</th>
                    <th>Planificación</th>
                    <th>Jefatura de Curso</th>
                    <th>Tutoría</th>
                    <th>Perfecc. - Martes</th>
                    <th>Academia (sólo hrs. en contrato)</th>
                    <th>Extraprog. (Entrenam. / Coro, otros)</th>
                    <th>Laboratorio</th>
                    <th>Encargado(a) EPC</th>
                    <th>Turno de almuerzo</th>
                    <th>Turno de patio</th>
                    <th>T. entrada - salida</th>
                    <th>Otras HNL</th>
                    <th>Descripción de otras HNL</th>
                    <th>Total Horas No Lectivas</th>
                    <th>Información</th>
                </tr>
            </thead>
            <tbody id="tbody_horas_no_lectivas">
                <tr>
                    <td colspan="17" class="text-center text-muted py-4">Tabla de ejemplo (sin datos cargados).</td>
                </tr>
            </tbody>
        </table>
    </div>';
}

function renderTablaTecnicoPedagogicas()
{
    echo '
    <div id="alerta_horas_tecnico_pedagogicas" class="mb-3"></div>
    <div class="table-responsive">
        <table id="tabla_horas_tecnico_pedagogicas" class="table table-bordered align-middle mb-0 remu-table js-datatable">
            <thead>           
                <tr>
                    <th colspan="9" class="text-center">HORAS TÉCNICO PEDAGÓGICAS</th>
                </tr>
                <tr>
                    <th>ID</th>
                    <th>Rut</th>
                    <th>Coordinacion </th>
                    <th>J. Depto.</th>
                    <th>Encargado UTP</th>
                    <th>Otras Horas Tecnico Pedagogicas</th>
                    <th>Descripción</th>
                    <th>Total Horas Técnico Pedagógicas</th>
                    <th>Información</th>
                </tr>
            </thead>
            <tbody id="tbody_horas_tecnico_pedagogicas">
                <tr>
                    <td colspan="9" class="text-center text-muted py-4">Tabla de ejemplo (sin datos cargados).</td>
                </tr>
            </tbody>
        </table>
    </div>';
}

function renderTablaNoDocentes()
{
    echo '
    <div id="alerta_otras_no_docentes" class="mb-3"></div>
    <div class="table-responsive">
        <table id="tabla_otras_no_docentes" class="table table-bordered align-middle mb-0 remu-table js-datatable">
            <thead>           
                <tr>
                    <th colspan="6" class="text-center">OTRAS NO DOCENTES</th>
                </tr>
                <tr>
                    <th>ID</th>
                    <th>Rut</th>
                    <th>Otras No Docentes</th>              
                    <th>Descripción horas no docentes</th>
                    <th>Total Horas No Docentes</th>
                    <th>Información</th>
                </tr>
            </thead>
            <tbody id="tbody_otras_no_docentes">
                <tr>
                    <td colspan="6" class="text-center text-muted py-4">Tabla de ejemplo (sin datos cargados).</td>
                </tr>
            </tbody>
        </table>
    </div>';
}

function renderTablaTotalHoras()
{
    echo '
    <div class="table-responsive">
        <table id="tabla_total_horas" class="table table-bordered align-middle mb-0 remu-table js-datatable">
            <thead>           
                <tr>
                    <th colspan="2" class="text-center">TOTAL HORAS</th>
                </tr>
                <tr>
                    <th>Total horas Distribuidas</th>              
                    <th>Diferencia</th>
                </tr>
            </thead>
            <tbody id="tbody_total_horas">
                <tr>
                    <td colspan="2" class="text-center text-muted py-4">Tabla de ejemplo (sin datos cargados).</td>
                </tr>
            </tbody>
        </table>
    </div>';
}

function renderTablaTurnolecturaenhoraslectivas()
{
    echo '
    <div class="table-responsive">
        <table id="tabla_turnos_lecturas" class="table table-bordered align-middle mb-0 remu-table js-datatable">
            <thead>           
                <tr>
                    <th colspan="6" class="text-center">TURNO LECTURAS EN HORAS LECTIVAS</th>
                </tr>
                <tr>
                    <th>HL Cronológica</th>
                    <th>HTP Cronológica</th>
                    <th>Otras No Doc. Cronológica</th>
                    <th>HNL Cronológica</th>
                    <th>HL / HT %</th>
                    <th>HNL / HT %</th>
                </tr>
            </thead>
            <tbody id="tbody_turnos_lecturas">
                <tr>
                    <td colspan="6" class="text-center text-muted py-4">Tabla de ejemplo (sin datos cargados).</td>
                </tr>
            </tbody>
        </table>
    </div>';
}


function renderTablaRemuneraciones()
{
    echo '
    <div class="table-responsive">
        <table id="tabla_remuneraciones" class="table table-bordered align-middle mb-0 remu-table js-datatable">
            <thead>
                <tr>
                    <th colspan="2" class="text-center">REMUNERACIONES</th>
                </tr>
                <tr>
                    <th>Sueldo Base</th>
                    <th>Valor Hora</th>
                </tr>
            </thead>
            <tbody id="tbody_remuneraciones">
                <tr>
                    <td colspan="2" class="text-center text-muted py-4">Tabla de ejemplo (sin datos cargados).</td>
                </tr>
            </tbody>
        </table>
    </div>';
}

function renderTablaConsolidadaCarga()
{
    echo '
    <div class="single-table-shell">
        <div id="alertas_tabla_consolidada" class="mb-3"></div>
        <div class="table-responsive table-responsive--single">
            <table id="tabla_consolidada_carga" class="table table-bordered table-hover align-middle mb-0 remu-table remu-table--single js-datatable">
                <thead>
                    <tr>
                        <th colspan="8" class="text-center">DATOS PERSONALES</th>
                        <th colspan="1" class="text-center">ACCION</th>
                    </tr>
                    <tr>
                        <th>Sel.</th>
                        <th>Rut</th>
                        <th>Nombre</th>
                        <th>Apellido Paterno</th>
                        <th>Apellido Materno</th>
                        <th>Colegio</th>
                        <th>Funcionario</th>
                        <th>Carga horaria</th>
                        <th>Accion</th>
                    </tr>
                </thead>
                <tbody id="tbody_tabla_consolidada">
                    <tr>
                        <td colspan="9" class="text-center text-muted py-4">Sin datos cargados aun.</td>
                    </tr>
                </tbody>
            </table>
        </div>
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
    <link href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="../css/modulo_layout.css" rel="stylesheet">
    <link href="../css/modales.css" rel="stylesheet">
    <link href="../css/cargandoDatos.css" rel="stylesheet">
    <link href="../css/subir_datos.css" rel="stylesheet">
</head>
<body class="modulo-presupuesto-body">
    <main class="page-wrap modulo-page-wrap">
        <div class="card dashboard-card modulo-shell">
            <div class="card-body modulo-shell-inner">
                <section class="upload-hero mb-4">
                    <div class="upload-hero__content">
                            <div class="upload-hero__headline">
                                <div>
                                    <div class="upload-hero__eyebrow">Presupuesto Docente</div>
                                    <h1 class="dashboard-title">Carga Masiva Distribución de Horas Docentes </h1>
                                </div>
                                <button
                                    type="button"
                                    class="upload-hero__info-btn"
                                    data-bs-toggle="modal"
                                    data-bs-target="#modalInfoCargaMasiva"
                                    aria-label="Ver explicación del módulo"
                                    title="Cómo funciona este módulo"
                                >
                                    i
                                </button>
                            </div>
                            <!-- <div class="upload-hero__text">
                                Procesa el Excel, valida funcionarios y revisa la vista previa antes de insertar la información en presupuesto.
                            </div> -->
                            <div class="upload-hero__status" id="estado_guardado_carga">Primero procesa y valida el archivo.</div>
                    </div>

                    <div class="upload-hero__stats">
                        <div class="summary-card summary-card--escudo">
                            <div class="summary-label">Colegio activo</div>
                            <div class="summary-crest">
                                <?php if ($escudoColegioRelativo !== '') { ?>
                                    <img
                                        src="<?php echo htmlspecialchars($escudoColegioRelativo, ENT_QUOTES, 'UTF-8'); ?>"
                                        alt="<?php echo htmlspecialchars($nombreColegioSesion !== '' ? $nombreColegioSesion : ('Colegio ' . $idColegioSesion), ENT_QUOTES, 'UTF-8'); ?>"
                                        class="summary-crest__img"
                                    >
                                <?php } else { ?>
                                    <div class="summary-crest__fallback"><?php echo (int)$idColegioSesion; ?></div>
                                <?php } ?>
                            </div>
                            <div class="summary-crest__name">
                                <?php echo htmlspecialchars($nombreColegioSesion !== '' ? $nombreColegioSesion : ('Colegio ' . $idColegioSesion), ENT_QUOTES, 'UTF-8'); ?>
                            </div>
                        </div>
                        <div class="summary-card">
                            <div class="summary-label">Funcionarios con datos</div>
                            <div class="summary-value"><?php echo (int)$totalFuncionariosConDatos; ?></div>
                        </div>
                        <div
                            class="summary-card is-clickable is-disabled"
                            id="card_resumen_faltan_ingresar"
                            role="button"
                            tabindex="0"
                            aria-controls="offcanvas_faltan_ingresar"
                            aria-disabled="true"
                        >
                            <div class="summary-label">Faltan ingresar</div>
                            <div class="summary-value" id="resumen_faltan_ingresar">0</div>
                            <div class="small mt-2" id="resumen_faltan_ingresar_help">Procesa el Excel para comparar los RUN.</div>
                        </div>
                        <div class="summary-card">
                            <div class="summary-label">Filas leídas</div>
                            <div class="summary-value" id="resumen_filas_leidas">0</div>
                        </div>
                        <div class="summary-card">
                            <div class="summary-label">Filas con RUT</div>
                            <div class="summary-value" id="resumen_filas_con_run">0</div>
                        </div>
                        <div class="summary-card">
                            <div class="summary-label">Funcionarios encontrados</div>
                            <div class="summary-value text-success" id="resumen_encontrados">0</div>
                        </div>
                        <div
                            class="summary-card is-clickable is-disabled"
                            id="card_resumen_no_encontrados"
                            role="button"
                            tabindex="0"
                            aria-controls="offcanvas_no_encontrados"
                            aria-disabled="true"
                        >
                            <div class="summary-label">No encontrados</div>
                            <div class="summary-value text-danger" id="resumen_no_encontrados">0</div>
                            <div class="small mt-2" id="resumen_no_encontrados_help">Sin pendientes por crear.</div>
                        </div>
                    </div>
                </section>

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
                        <div class="col-12">
                            <a class="template-download" href="../ejemplo_carga_masiva_horas_docentes.xlsx" download="ejemplo_llenado_datos.xlsx">
                                <span class="template-download__icon" aria-hidden="true">
                                    <i class="fas fa-download" aria-hidden="true"></i>
                                </span>
                                <span class="template-download__text">
                                    <strong>Descargar plantilla Excel de Ejemplo</strong>
                                    <!-- <small>Baja `ejemplo_llenado_datos.xlsx` para usarla como base de carga.</small> -->
                                </span>
                            </a>
                        </div>
                    </div>
                </section>

                <section class="global-search">
                    <label for="buscador_global_tablas" class="mb-0">Buscar en resultados</label>
                    <input
                        type="search"
                        id="buscador_global_tablas"
                        class="form-control"
                        placeholder="Rut, nombre, colegio, asignatura..."
                        autocomplete="off"
                    >
                </section>

                <section class="single-section mb-4" id="panelesCargaMasiva">
                    <?php include("include/pantallaCargando.php"); ?>
                    <h5 class="section-title">Resultados procesados</h5>
                    <div class="single-section__hint">Se muestra una sola tabla. Usa comparar para revisar diferencias y agregar para funcionarios sin registro vigente.</div>
                    <div class="resultados-toolbar">
                        <label class="resultados-toolbar__check" id="label_marcar_todos" style="display:none;">
                            <input type="checkbox" id="check_marcar_todos_accion">
                            <span>Marcar todos</span>
                        </label>
                        <button type="button" class="btn btn-sm resultados-toolbar__btn resultados-toolbar__btn--primary" id="btn_agregar_todos" disabled>
                            Agregar todos
                        </button>
                        <button type="button" class="btn btn-sm resultados-toolbar__btn resultados-toolbar__btn--primary" id="btn_modificar_todos" disabled>
                            Cargar todos
                        </button>
                    </div>

                    <div class="mb-0">
                        <?php renderTablaConsolidadaCarga(); ?>
                    </div>
                </section>

                <section class="d-flex align-items-center justify-content-between flex-wrap gap-3">
                    <div>
                        <h5 class="section-title mb-0">Vista previa del archivo</h5>
                    </div>
                    <div>
                        <button
                            type="button"
                            class="btn btn-outline-primary"
                            id="btn_ver_preview"
                            data-bs-toggle="modal"
                            data-bs-target="#modalPreviewExcel"
                            disabled
                        >
                            Vista previa
                        </button>
                    </div>
                </section>

                <?php
                /*
                 * FUTURA INTEGRACIÓN (PhpSpreadsheet + guardado BD):
                 * - clasificacion_docente
                 * - horas_lectivas
                 * - horas_no_lectivas
                 * - horas_tecnico_pedagogicas
                 * - otras_no_docentes
                 * - turnos_lecturas_horas_lectivas
                 */
                ?>
            </div>
        </div>
    </main>

    <div class="modal fade" id="modalInfoCargaMasiva" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content modal-info-carga">
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title mb-1">Como funciona este modulo</h5>
                        <div class="small opacity-75">Guia rapida para cargar, validar y guardar la distribucion docente.</div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <div class="info-carga-grid">
                        <section class="info-carga-card">
                            <div class="info-carga-card__eyebrow">Flujo</div>
                            <h6>Pasos para cargar la informacion</h6>
                            <ol class="info-carga-list">
                                <li>Sube el Excel y confirma la celda de inicio sugerida.</li>
                                <li>Procesa el archivo para leer filas, RUT y coincidencias de funcionarios.</li>
                                <li>Revisa diferencias con el boton Comparar y corrige los funcionarios sin registro vigente.</li>
                                <li>Si un funcionario no existe, crealo desde esta pantalla.</li>
                                <li>Cuando no queden pendientes, confirma la insercion para guardar la carga.</li>
                            </ol>
                        </section>

                        <section class="info-carga-card">
                            <div class="info-carga-card__eyebrow">Logica</div>
                            <h6>Como se relacionan las tablas</h6>
                            <p class="mb-2">La clave operativa del modulo es la combinacion <strong>id_funcionario + id_colegio + ano</strong>.</p>
                            <ul class="info-carga-list info-carga-list--unordered">
                                <li><strong>funcionario</strong>: tabla base de la persona.</li>
                                <li><strong>funcionario_colegio</strong>: relacion entre el funcionario y el colegio activo.</li>
                                <li><strong>clasificacion_docente</strong>, <strong>horas_lectivas_docente</strong>, <strong>horas_no_lectivas_docente</strong>, <strong>horas_tecnico_pedagogicas_docente</strong>, <strong>horas_no_docentes_docente</strong> y <strong>turnos_lectura_en_horas_lectivas</strong>: guardan la distribucion anual para esa misma combinacion.</li>
                            </ul>
                        </section>

                        <section class="info-carga-card info-carga-card--full">
                            <div class="info-carga-card__eyebrow">Importante</div>
                            <h6>Que pasa cuando agregas un funcionario nuevo</h6>
                            <p class="mb-0">
                                Al crear un funcionario desde esta carga, primero se inserta en <strong>funcionario</strong> y luego se asocia al
                                <strong>id_colegio</strong> activo mediante <strong>funcionario_colegio</strong>. Despues, todas las tablas operativas del
                                presupuesto se guardan usando esa relacion y el ano procesado.
                            </p>
                        </section>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalPreviewExcel" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-fullscreen-xl-down preview-modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Vista previa completa del archivo</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <div class="table-responsive">
                        <table id="tabla_preview_excel" class="table table-bordered table-hover align-middle mb-0">
                            <thead id="thead_preview_excel">
                                <tr><th>Vista previa</th></tr>
                            </thead>
                            <tbody id="tbody_preview_excel">
                                <tr>
                                    <td class="text-center text-muted py-4">Sin datos cargados aún.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer justify-content-between">
                    <div class="small text-muted" id="estado_guardado_modal">
                        Revisa la vista previa completa antes de insertar.
                    </div>
                    <button type="button" class="btn btn-success" id="btn_guardar_carga" onclick="abrirConfirmacionGuardado()" disabled>
                        Confirmar e insertar
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div class="offcanvas offcanvas-end offcanvas-pendientes" tabindex="-1" id="offcanvas_no_encontrados" aria-labelledby="offcanvas_no_encontrados_label">
        <div class="offcanvas-header">
            <div>
                <h5 class="offcanvas-title mb-1" id="offcanvas_no_encontrados_label">Funcionarios pendientes</h5>
                <div class="small opacity-75">Crea el funcionario y queda listo para guardar la carga.</div>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Cerrar"></button>
        </div>
        <div class="offcanvas-body">
            <div id="resumen_pendientes_contenido" class="text-muted">
                No hay funcionarios pendientes.
            </div>
        </div>
    </div>

    <div class="offcanvas offcanvas-end offcanvas-pendientes" tabindex="-1" id="offcanvas_faltan_ingresar" aria-labelledby="offcanvas_faltan_ingresar_label">
        <div class="offcanvas-header">
            <div>
                <h5 class="offcanvas-title mb-1" id="offcanvas_faltan_ingresar_label">RUN que faltan ingresar</h5>
                <div class="small opacity-75">Comparacion entre los RUN del Excel y los funcionarios con datos del colegio activo.</div>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Cerrar"></button>
        </div>
        <div class="offcanvas-body">
            <div id="resumen_faltan_ingresar_contenido" class="text-muted">
                Procesa el Excel para ver los RUN pendientes.
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        const cabecerasPreview = <?php echo json_encode($nombresCabecerasDistribucion, JSON_UNESCAPED_UNICODE); ?>;
        const OPCIONES_SEXO = <?php echo json_encode($sexosCarga, JSON_UNESCAPED_UNICODE); ?>;
        const OPCIONES_NACIONALIDAD = <?php echo json_encode($nacionalidadesCarga, JSON_UNESCAPED_UNICODE); ?>;
        const OPCIONES_ESTADO_CIVIL = <?php echo json_encode($estadosCivilesCarga, JSON_UNESCAPED_UNICODE); ?>;
        const NOMBRE_COLEGIO_ACTIVO = <?php echo json_encode($nombreColegioSesion !== '' ? $nombreColegioSesion : ('Colegio ' . $idColegioSesion), JSON_UNESCAPED_UNICODE); ?>;
        let busquedaGlobalActual = "";
        let datosPersonalesActuales = [];
        let clasificacionProfesorActual = [];
        let horasLectivasActual = [];
        let horasNoLectivasActual = [];
        let horasTecnicoPedagogicasActual = [];
        let otrasNoDocentesActual = [];
        let totalHorasActual = [];
        let turnosLecturasActual = [];
        let remuneracionesActual = [];
        let faltantesIngresoDocenteActual = [];
        let filasSeleccionadasAccion = new Set();
        let offcanvasNoEncontrados = null;
        let offcanvasFaltanIngresar = null;
        let procesamientoExcelEnCurso = false;
        const tablasPaginadas = ["tabla_consolidada_carga"];

        function getSwalBaseOptions(extra = {}) {
            const baseOptions = {
                buttonsStyling: false,
                customClass: {
                    popup: "modal-nice",
                    title: "modal-nice-title",
                    htmlContainer: "modal-nice-body",
                    actions: "modal-nice-actions",
                    confirmButton: "btn-cc btn-ok",
                    cancelButton: "btn-cc btn-cancel"
                }
            };
            const finalOptions = Object.assign({}, baseOptions, extra || {});

            finalOptions.customClass = Object.assign(
                {},
                baseOptions.customClass,
                (extra && extra.customClass) || {}
            );

            return finalOptions;
        }

        function fireSwal(options = {}) {
            return Swal.fire(getSwalBaseOptions(options));
        }

        function mostrarConfirmacionAsociacionFuncionario(fila) {
            if (!window.Swal || !fila) {
                return;
            }

            const nombreCompleto = [
                fila.nombre || "",
                fila.apellido_paterno || "",
                fila.apellido_materno || ""
            ].map((parte) => String(parte || "").trim()).filter(Boolean).join(" ");
            const rut = String(fila.rut || "").trim();
            const colegio = String(NOMBRE_COLEGIO_ACTIVO || fila.colegio || "").trim();

            Swal.fire({
                toast: true,
                position: "top-end",
                icon: "success",
                iconColor: "#1f9d55",
                title: "Funcionario asociado",
                html: `
                    <div class="toast-asociacion-body">
                        <div class="toast-asociacion-name">${escaparHtml(nombreCompleto || "Funcionario")}</div>
                        <div class="toast-asociacion-meta">RUN ${escaparHtml(rut)}</div>
                        <div class="toast-asociacion-school">${escaparHtml(colegio)}</div>
                    </div>
                `,
                showConfirmButton: false,
                timer: 4800,
                timerProgressBar: true,
                customClass: {
                    popup: "toast-asociacion-funcionario",
                    title: "toast-asociacion-title",
                    htmlContainer: "toast-asociacion-html",
                    timerProgressBar: "toast-asociacion-progress"
                }
            });
        }

        function mostrarPantallaCargando() {
            const pantalla = document.getElementById("pantalla-cargando");
            if (pantalla) {
                pantalla.style.display = "flex";
            }
        }

        function ocultarPantallaCargando() {
            const pantalla = document.getElementById("pantalla-cargando");
            if (pantalla) {
                pantalla.style.display = "none";
            }
        }

        function destruirDataTable(idTabla) {
            if (!window.jQuery || !jQuery.fn.DataTable) {
                return;
            }

            if (jQuery.fn.DataTable.isDataTable(`#${idTabla}`)) {
                jQuery(`#${idTabla}`).DataTable().destroy();
            }
        }

        function inicializarDataTable(idTabla) {
            if (!window.jQuery || !jQuery.fn.DataTable) {
                return;
            }

            const $tabla = jQuery(`#${idTabla}`);
            if ($tabla.length === 0) {
                return;
            }

            if ($tabla.find("tbody td[colspan]").length > 0) {
                return;
            }

            $tabla.DataTable({
                destroy: true,
                paging: true,
                searching: true,
                ordering: false,
                info: false,
                lengthChange: true,
                pageLength: 10,
                lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]],
                autoWidth: false,
                scrollX: idTabla === "tabla_consolidada_carga",
                language: {
                    lengthMenu: "Mostrar _MENU_ registros",
                    search: "Buscar",
                    paginate: {
                        previous: "Anterior",
                        next: "Siguiente"
                    },
                    emptyTable: "Sin datos disponibles."
                },
                dom: "ltp",
                drawCallback: function() {
                    const wrapper = this.api().table().container();
                    jQuery(wrapper).find(".paginate_button").each(function() {
                        const $btn = jQuery(this);
                        if ($btn.children(".page-link").length === 0) {
                            $btn.wrapInner('<span class="page-link"></span>');
                        }
                    });
                }
            });

            if (busquedaGlobalActual !== "") {
                $tabla.DataTable().search(busquedaGlobalActual).draw();
            }
        }

        function refrescarDataTable(idTabla) {
            destruirDataTable(idTabla);
            inicializarDataTable(idTabla);
        }

        function refrescarTodasLasTablas() {
            tablasPaginadas.forEach(refrescarDataTable);
        }

        function destruirDataTablePreview() {
            if (!window.jQuery || !jQuery.fn.DataTable) {
                return;
            }

            if (jQuery.fn.DataTable.isDataTable("#tabla_preview_excel")) {
                jQuery("#tabla_preview_excel").DataTable().destroy();
            }
        }

        function inicializarDataTablePreview() {
            if (!window.jQuery || !jQuery.fn.DataTable) {
                return;
            }

            const $tabla = jQuery("#tabla_preview_excel");
            if ($tabla.length === 0 || $tabla.find("tbody td[colspan]").length > 0) {
                return;
            }

            $tabla.DataTable({
                destroy: true,
                paging: true,
                searching: false,
                ordering: false,
                info: false,
                lengthChange: true,
                pageLength: 10,
                lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]],
                autoWidth: false,
                scrollX: true,
                language: {
                    lengthMenu: "Mostrar _MENU_ registros",
                    paginate: {
                        previous: "Anterior",
                        next: "Siguiente"
                    },
                    emptyTable: "Sin datos disponibles."
                },
                dom: "ltp",
                drawCallback: function() {
                    const wrapper = this.api().table().container();
                    jQuery(wrapper).find(".paginate_button").each(function() {
                        const $btn = jQuery(this);
                        if ($btn.children(".page-link").length === 0) {
                            $btn.wrapInner('<span class="page-link"></span>');
                        }
                    });
                }
            });
        }

        function refrescarDataTablePreview() {
            destruirDataTablePreview();
            inicializarDataTablePreview();
        }

        function aplicarBusquedaGlobal(valor) {
            busquedaGlobalActual = valor || "";

            if (!window.jQuery || !jQuery.fn.DataTable) {
                return;
            }

            tablasPaginadas.forEach((idTabla) => {
                if (jQuery.fn.DataTable.isDataTable(`#${idTabla}`)) {
                    jQuery(`#${idTabla}`).DataTable().search(busquedaGlobalActual).draw();
                }
            });
        }

        function escaparHtml(valor) {
            return String(valor)
                .replaceAll("&", "&amp;")
                .replaceAll("<", "&lt;")
                .replaceAll(">", "&gt;")
                .replaceAll('"', "&quot;")
                .replaceAll("'", "&#39;");
        }

        function formatearCabeceraPreview(valor) {
            return escaparHtml(valor).replace(/&lt;br\s*\/?&gt;/gi, "<br>");
        }

        function actualizarEstadoBotonPreview(tieneDatos) {
            const boton = document.getElementById("btn_ver_preview");
            if (!boton) {
                return;
            }

            boton.disabled = !tieneDatos;
        }

        function actualizarEstadoGuardado(meta, resumen) {
            const boton = document.getElementById("btn_guardar_carga");
            const estado = document.getElementById("estado_guardado_carga");
            const estadoModal = document.getElementById("estado_guardado_modal");

            if (boton) {
                boton.disabled = true;
            }

            if (!estado && !estadoModal) {
                return;
            }

            const setEstado = (mensaje) => {
                if (estado) {
                    estado.textContent = mensaje;
                }
                if (estadoModal) {
                    estadoModal.textContent = mensaje;
                }
            };

            if (!meta) {
                setEstado("Primero procesa y valida el archivo.");
                return;
            }

            if (resumen && Number(resumen.funcionarios_no_encontrados || 0) > 0) {
                setEstado("La carga ahora se hace por funcionario. Revisa diferencias y resuelve los casos sin registro vigente si corresponde.");
                return;
            }

            setEstado("Se listan funcionarios sin registro vigente o sin datos vigentes de carga horaria.");
        }

        function obtenerDatasetsComparacionActuales() {
            return {
                mapaClasificacion: construirMapaFilas(clasificacionProfesorActual),
                mapaHorasLectivas: construirMapaFilas(horasLectivasActual),
                mapaHorasNoLectivas: construirMapaFilas(horasNoLectivasActual),
                mapaHorasTP: construirMapaFilas(horasTecnicoPedagogicasActual),
                mapaNoDoc: construirMapaFilas(otrasNoDocentesActual)
            };
        }

        function personaRequiereAccion(persona, datasets) {
            if (!persona || persona.estado !== "Encontrado") {
                return false;
            }

            return !personaTieneCargaBase(persona);
        }

        function obtenerClavesSeleccionablesAccion(datasets) {
            if (!Array.isArray(datosPersonalesActuales) || datosPersonalesActuales.length === 0) {
                return [];
            }

            return datosPersonalesActuales
                .map((fila, indice) => Object.assign({}, fila || {}, { __indice_original: indice }))
                .filter((persona) => personaRequiereAccion(persona, datasets))
                .map((persona) => obtenerClaveSeleccionAccion(persona))
                .filter((clave) => clave !== "");
        }

        function sincronizarSeleccionAccion(datasets) {
            const clavesValidas = new Set(obtenerClavesSeleccionablesAccion(datasets));
            filasSeleccionadasAccion.forEach((clave) => {
                if (!clavesValidas.has(clave)) {
                    filasSeleccionadasAccion.delete(clave);
                }
            });
        }

        function actualizarAccionesMasivas() {
            const btnAgregarTodos = document.getElementById("btn_agregar_todos");
            const btnModificarTodos = document.getElementById("btn_modificar_todos");
            const labelMarcarTodos = document.getElementById("label_marcar_todos");
            const checkMarcarTodos = document.getElementById("check_marcar_todos_accion");

            const totalPendientesAgregar = obtenerFuncionariosNoEncontrados().length;
            const datasets = obtenerDatasetsComparacionActuales();
            sincronizarSeleccionAccion(datasets);
            const totalSeleccionables = obtenerClavesSeleccionablesAccion(datasets).length;
            const totalSeleccionados = filasSeleccionadasAccion.size;
            const totalPrimeraCargaSeleccionada = contarSeleccionadosPrimeraCarga(datasets);
            const totalConAccion = obtenerFuncionariosConAccionPendiente(datasets).length;

            if (btnAgregarTodos) {
                btnAgregarTodos.disabled = totalPendientesAgregar === 0;
                btnAgregarTodos.style.display = totalPendientesAgregar > 0 ? "" : "none";
                btnAgregarTodos.textContent = totalPendientesAgregar > 0
                    ? `Agregar todos (${totalPendientesAgregar})`
                    : "Agregar todos";
            }

            if (labelMarcarTodos) {
                labelMarcarTodos.style.display = totalSeleccionables > 0 ? "" : "none";
            }

            if (checkMarcarTodos) {
                checkMarcarTodos.checked = totalSeleccionables > 0 && totalSeleccionados === totalSeleccionables;
                checkMarcarTodos.indeterminate = totalSeleccionados > 0 && totalSeleccionados < totalSeleccionables;
                checkMarcarTodos.disabled = totalSeleccionables === 0;
            }

            if (btnModificarTodos) {
                btnModificarTodos.disabled = totalSeleccionados === 0;
                btnModificarTodos.style.display = totalSeleccionados > 0 ? "" : "none";
                btnModificarTodos.textContent = totalSeleccionados > 0
                    ? (totalPrimeraCargaSeleccionada > 0 ? `Cargar seleccionados (${totalSeleccionados})` : `Modificar seleccionados (${totalSeleccionados})`)
                    : "Cargar seleccionados";
            }
        }

        function actualizarResumen(resumen) {
            const data = resumen || {};
            document.getElementById("resumen_faltan_ingresar").textContent = data.faltan_ingresar ?? 0;
            document.getElementById("resumen_filas_leidas").textContent = data.filas_leidas ?? 0;
            document.getElementById("resumen_filas_con_run").textContent = data.filas_con_run ?? 0;
            document.getElementById("resumen_encontrados").textContent = data.funcionarios_encontrados ?? 0;
            document.getElementById("resumen_no_encontrados").textContent = data.funcionarios_no_encontrados ?? 0;
            actualizarAccionesFaltanIngresar();
            actualizarAccionesMasivas();
        }

        function ordenarDatosPersonales(datos) {
            if (!Array.isArray(datos)) {
                return [];
            }

            return [...datos].sort((a, b) => {
                const aPendiente = a && a.estado !== "Encontrado" ? 0 : 1;
                const bPendiente = b && b.estado !== "Encontrado" ? 0 : 1;
                if (aPendiente !== bPendiente) {
                    return aPendiente - bPendiente;
                }

                const filaA = Number(a && a.fila_excel ? a.fila_excel : 0);
                const filaB = Number(b && b.fila_excel ? b.fila_excel : 0);
                if (filaA !== filaB) {
                    return filaA - filaB;
                }

                return String(a && a.rut ? a.rut : "").localeCompare(String(b && b.rut ? b.rut : ""), "es");
            });
        }

        function obtenerFuncionariosNoEncontrados() {
            const mapa = new Map();

            datosPersonalesActuales.forEach((fila) => {
                if (!fila || fila.estado === "Encontrado") {
                    return;
                }

                const rut = String(fila.rut || "").trim();
                if (!rut || mapa.has(rut)) {
                    return;
                }

                mapa.set(rut, fila);
            });

            return Array.from(mapa.values());
        }

        function obtenerFuncionariosSinRegistroGlobal() {
            return obtenerFuncionariosNoEncontrados().filter((fila) => !Boolean(fila?.requiere_asociacion_colegio));
        }

        function obtenerFuncionariosPendientesAsociacion() {
            return obtenerFuncionariosNoEncontrados().filter((fila) => Boolean(fila?.requiere_asociacion_colegio));
        }

        function actualizarAccionesNoEncontrados() {
            const card = document.getElementById("card_resumen_no_encontrados");
            const help = document.getElementById("resumen_no_encontrados_help");
            const pendientes = obtenerFuncionariosNoEncontrados();
            const habilitado = pendientes.length > 0;

            if (card) {
                card.classList.toggle("is-disabled", !habilitado);
                card.setAttribute("aria-disabled", habilitado ? "false" : "true");
            }

            if (help) {
                help.textContent = habilitado
                    ? "Haz clic para ver y crear los pendientes."
                    : "Sin pendientes por crear.";
            }

            actualizarAccionesMasivas();
        }

        function actualizarAccionesFaltanIngresar() {
            const card = document.getElementById("card_resumen_faltan_ingresar");
            const help = document.getElementById("resumen_faltan_ingresar_help");
            const total = Array.isArray(faltantesIngresoDocenteActual) ? faltantesIngresoDocenteActual.length : 0;
            const habilitado = total > 0;

            if (card) {
                card.classList.toggle("is-disabled", !habilitado);
                card.setAttribute("aria-disabled", habilitado ? "false" : "true");
            }

            if (help) {
                help.textContent = habilitado
                    ? "Haz clic para ver los RUN que faltan ingresar."
                    : "Sin RUN pendientes en esta carga.";
            }
        }

        function renderOffcanvasNoEncontrados() {
            const contenedor = document.getElementById("resumen_pendientes_contenido");
            if (!contenedor) {
                return;
            }

            const pendientes = obtenerFuncionariosNoEncontrados();
            actualizarAccionesNoEncontrados();

            if (pendientes.length === 0) {
                contenedor.innerHTML = '<div class="text-muted">No hay funcionarios pendientes.</div>';
                return;
            }

            contenedor.innerHTML = pendientes.map((fila) => `
                <div class="pendiente-card">
                    <div class="d-flex justify-content-between align-items-start gap-3">
                        <div>
                            <div class="pendiente-rut">${escaparHtml(fila.rut || "")}</div>
                            <div class="pendiente-nombre">${escaparHtml(fila.nombre || fila.nombre_excel || "Sin nombre")}</div>
                            <div class="pendiente-meta mt-1">
                                Colegio: ${escaparHtml(fila.colegio || "-")} | Año: ${escaparHtml(fila.ano || "")}
                            </div>
                            <div class="pendiente-meta">Estado: ${escaparHtml(fila.estado_bd || "Funcionario no existe")}</div>
                        </div>
                        <div class="text-end">
                            <button type="button" class="btn btn-sm btn-insertar-funcionario btn-comparar-consolidado btn-comparar-carga--modal" data-rut="${escaparHtml(fila.rut || "")}">
                                Agregar
                            </button>
                        </div>
                    </div>
                </div>
            `).join("");
        }

        function renderOffcanvasFaltanIngresar() {
            const contenedor = document.getElementById("resumen_faltan_ingresar_contenido");
            if (!contenedor) {
                return;
            }

            actualizarAccionesFaltanIngresar();

            if (!Array.isArray(faltantesIngresoDocenteActual) || faltantesIngresoDocenteActual.length === 0) {
                contenedor.innerHTML = '<div class="text-muted">No hay RUN pendientes por ingresar.</div>';
                return;
            }

            contenedor.innerHTML = faltantesIngresoDocenteActual.map((fila) => `
                <div class="pendiente-card">
                    <div class="pendiente-rut">${escaparHtml(fila.rut || "")}</div>
                    <div class="pendiente-nombre">${escaparHtml(fila.nombre || "Sin nombre")}</div>
                    <div class="pendiente-meta mt-1">${escaparHtml(fila.motivo || "")}</div>
                </div>
            `).join("");
        }

        function abrirOffcanvasNoEncontrados() {
            if (!offcanvasNoEncontrados) {
                return;
            }

            const pendientes = obtenerFuncionariosNoEncontrados();
            if (pendientes.length === 0) {
                return;
            }

            renderOffcanvasNoEncontrados();
            offcanvasNoEncontrados.show();
        }

        function abrirOffcanvasFaltanIngresar() {
            if (!offcanvasFaltanIngresar) {
                return;
            }

            if (!Array.isArray(faltantesIngresoDocenteActual) || faltantesIngresoDocenteActual.length === 0) {
                return;
            }

            renderOffcanvasFaltanIngresar();
            offcanvasFaltanIngresar.show();
        }

        function obtenerClaveFilaCarga(fila, indice) {
            const filaExcel = fila && fila.fila_excel ? fila.fila_excel : indice;
            const rut = fila && fila.rut ? fila.rut : "";
            return `${filaExcel}__${rut}`;
        }

        function obtenerClaveSeleccionAccion(fila) {
            const claveCarga = String(fila?.clave_carga || "").trim();
            if (claveCarga) {
                return claveCarga;
            }

            const id = Number(fila?.id || fila?.id_funcionario || 0);
            const rut = String(fila?.rut || "").trim();

            if (id > 0) {
                return `id_${id}`;
            }

            if (rut) {
                return `rut_${rut}`;
            }

            return "";
        }

        function construirMapaFilas(datos) {
            const mapa = new Map();
            (Array.isArray(datos) ? datos : []).forEach((fila, indice) => {
                const registro = Object.assign({}, fila || {}, { __indice_original: indice });
                mapa.set(obtenerClaveFilaCarga(fila, indice), registro);
            });
            return mapa;
        }

        function buscarFilaComparacion(dataset, persona) {
            const filas = Array.isArray(dataset) ? dataset : [];
            if (!persona || filas.length === 0) {
                return null;
            }

            const clave = obtenerClaveFilaCarga(persona, persona?.__indice_original ?? persona?.fila_excel ?? 0);
            const mapa = construirMapaFilas(filas);
            const porClave = mapa.get(clave);
            if (porClave) {
                return porClave;
            }

            const rutPersona = String(persona?.rut || "").trim();
            const idPersona = Number(persona?.id || 0);
            const idColegioPersona = Number(persona?.id_colegio || 0);

            return filas.find((fila, indice) => {
                const rutFila = String(fila?.rut || "").trim();
                const idFila = Number(fila?.id_funcionario || fila?.id || 0);
                const idColegioFila = Number(fila?.id_colegio || 0);

                if (rutPersona && rutFila && rutPersona === rutFila) {
                    if (idPersona > 0 && idFila > 0 && idPersona !== idFila) {
                        return false;
                    }
                    if (idColegioPersona > 0 && idColegioFila > 0 && idColegioPersona !== idColegioFila) {
                        return false;
                    }
                    return true;
                }

                if (idPersona > 0 && idFila > 0 && idPersona === idFila) {
                    if (idColegioPersona > 0 && idColegioFila > 0 && idColegioPersona !== idColegioFila) {
                        return false;
                    }
                    return true;
                }

                return false;
            }) || null;
        }

        function filaTieneDiferencias(fila) {
            if (!fila || !fila.ya_existe_en_tabla) {
                return false;
            }

            return Array.isArray(fila.comparacion?.campos)
                ? fila.comparacion.campos.some((campo) => campo && campo.igual === false)
                : false;
        }

        function obtenerComparacionesBasePersona(persona) {
            if (!persona || persona.estado !== "Encontrado") {
                return [];
            }

            return [
                {
                    tabla: "clasificacion_profesor",
                    label: "Clasificacion profesor",
                    fila: buscarFilaComparacion(clasificacionProfesorActual, persona)
                },
                {
                    tabla: "horas_lectivas",
                    label: "Horas lectivas",
                    fila: buscarFilaComparacion(horasLectivasActual, persona)
                },
                {
                    tabla: "horas_no_lectivas",
                    label: "Horas no lectivas",
                    fila: buscarFilaComparacion(horasNoLectivasActual, persona)
                },
                {
                    tabla: "horas_tecnico_pedagogicas",
                    label: "Horas tecnico pedagogicas",
                    fila: buscarFilaComparacion(horasTecnicoPedagogicasActual, persona)
                },
                {
                    tabla: "otras_no_docentes",
                    label: "Otras no docentes",
                    fila: buscarFilaComparacion(otrasNoDocentesActual, persona)
                }
            ];
        }

        function obtenerRegistroClasificacionPersona(persona) {
            return buscarFilaComparacion(clasificacionProfesorActual, persona);
        }

        function personaTieneRegistrosVigentes(persona) {
            if (!persona || persona.estado !== "Encontrado") {
                return false;
            }

            if (typeof persona.tiene_registros_vigentes !== "undefined") {
                return Boolean(persona.tiene_registros_vigentes);
            }

            return obtenerComparacionesBasePersona(persona).some((item) => item && item.fila && item.fila.ya_existe_en_tabla);
        }

        function obtenerTablasComplementariasPendientes(persona) {
            return obtenerComparacionesBasePersona(persona)
                .filter((item) => item && item.tabla !== "clasificacion_profesor")
                .filter((item) => !item.fila || !item.fila.ya_existe_en_tabla);
        }

        function obtenerComparacionesPersona(persona, datasets) {
            const comparaciones = obtenerComparacionesBasePersona(persona);

            return comparaciones
                .map((item) => {
                    const fila = item.fila || null;
                    const diferencias = Array.isArray(fila?.comparacion?.campos)
                        ? fila.comparacion.campos.filter((campo) => campo && campo.igual === false).length
                        : 0;

                    return Object.assign({}, item, { diferencias });
                })
                .filter((item) => item.fila && item.fila.ya_existe_en_tabla && item.diferencias > 0);
        }

        function personaTieneCargaBase(persona) {
            if (!persona || persona.estado !== "Encontrado") {
                return false;
            }

            return personaTieneRegistrosVigentes(persona);
        }

        function personaTieneCambios(persona, datasets) {
            if (!persona || persona.estado !== "Encontrado") {
                return false;
            }

            return obtenerComparacionesPersona(persona, datasets).length > 0;
        }

        function obtenerFuncionariosConDatosIncompletos() {
            if (!Array.isArray(datosPersonalesActuales) || datosPersonalesActuales.length === 0) {
                return [];
            }

            return datosPersonalesActuales
                .map((fila, indice) => Object.assign({}, fila || {}, { __indice_original: indice }))
                .filter((persona) => persona.estado === "Encontrado" && personaTieneDatosIncompletos(persona));
        }

        function personaTieneDatosIncompletos(persona) {
            if (!persona || persona.estado !== "Encontrado" || persona.requiere_asociacion_colegio) {
                return false;
            }

            const estados = [
                Boolean(persona?.tiene_clasificacion_docente),
                Boolean(persona?.tiene_horas_lectivas_docente),
                Boolean(persona?.tiene_horas_no_lectivas_docente),
                Boolean(persona?.tiene_horas_tecnico_pedagogicas_docente),
                Boolean(persona?.tiene_horas_no_docentes_docente),
                Boolean(persona?.tiene_resumen_distribucion_docente)
            ];
            const totalPresentes = estados.filter(Boolean).length;
            return totalPresentes > 0 && totalPresentes < estados.length;
        }

        function personaTieneDatosCompletos(persona) {
            if (!persona || persona.estado !== "Encontrado" || persona.requiere_asociacion_colegio) {
                return false;
            }

            const estados = [
                Boolean(persona?.tiene_clasificacion_docente),
                Boolean(persona?.tiene_horas_lectivas_docente),
                Boolean(persona?.tiene_horas_no_lectivas_docente),
                Boolean(persona?.tiene_horas_tecnico_pedagogicas_docente),
                Boolean(persona?.tiene_horas_no_docentes_docente),
                Boolean(persona?.tiene_resumen_distribucion_docente)
            ];

            return estados.every(Boolean);
        }

        function personaTieneDatosCargaHoraria(persona) {
            if (!persona || persona.estado !== "Encontrado" || persona.requiere_asociacion_colegio) {
                return false;
            }

            const estados = [
                Boolean(persona?.tiene_clasificacion_docente),
                Boolean(persona?.tiene_horas_lectivas_docente),
                Boolean(persona?.tiene_horas_no_lectivas_docente),
                Boolean(persona?.tiene_horas_tecnico_pedagogicas_docente),
                Boolean(persona?.tiene_horas_no_docentes_docente),
                Boolean(persona?.tiene_resumen_distribucion_docente)
            ];
            return estados.some(Boolean);
        }

        function obtenerFuncionariosConCargaInicialPendiente(datasets) {
            if (!Array.isArray(datosPersonalesActuales) || datosPersonalesActuales.length === 0) {
                return [];
            }

            return datosPersonalesActuales.filter((fila, indice) => {
                const personaConIndice = Object.assign({}, fila || {}, { __indice_original: indice });
                return personaConIndice.estado === "Encontrado" && !personaTieneCargaBase(personaConIndice);
            });
        }

        function obtenerFuncionariosConAccionPendiente(datasets) {
            if (!Array.isArray(datosPersonalesActuales) || datosPersonalesActuales.length === 0) {
                return [];
            }

            return datosPersonalesActuales.filter((fila, indice) => {
                const personaConIndice = Object.assign({}, fila || {}, { __indice_original: indice });
                if (personaConIndice.estado !== "Encontrado") {
                    return false;
                }

                return !personaTieneCargaBase(personaConIndice);
            });
        }

        function contarSeleccionadosPrimeraCarga(datasets) {
            if (!Array.isArray(datosPersonalesActuales) || filasSeleccionadasAccion.size === 0) {
                return 0;
            }

            return datosPersonalesActuales.filter((fila, indice) => {
                const personaConIndice = Object.assign({}, fila || {}, { __indice_original: indice });
                const clave = obtenerClaveSeleccionAccion(personaConIndice);
                return filasSeleccionadasAccion.has(clave) && !personaTieneCargaBase(personaConIndice);
            }).length;
        }

        function obtenerNombreCompletoPersona(persona) {
            return [
                persona?.nombre || "",
                persona?.apellido_paterno || "",
                persona?.apellido_materno || ""
            ].join(" ").replace(/\s+/g, " ").trim();
        }

        function obtenerIdFuncionarioPersona(persona, comparaciones = []) {
            const candidatos = [
                persona?.id_funcionario,
                persona?.id
            ];

            if (Array.isArray(comparaciones)) {
                comparaciones.forEach((item) => {
                    candidatos.push(item?.fila?.id_funcionario);
                    candidatos.push(item?.fila?.id);
                });
            }

            for (const candidato of candidatos) {
                const numero = Number(candidato || 0);
                if (Number.isFinite(numero) && numero > 0) {
                    return numero;
                }
            }

            return 0;
        }

        function obtenerAyudaFuncionarioPersona(persona) {
            if (persona && persona.es_provisorio_nn) {
                return {
                    tipo: "funcionario_provisorio_nn",
                    etiqueta: "Funcionario NN / Provisorio",
                    claseBadge: "text-bg-info text-dark",
                    titulo: "Funcionario NN / Provisorio",
                    texto: "Esta fila no trae RUN. Se creara un funcionario provisorio para cargar sus horas y regularizarlo despues."
                };
            }

            if (persona && persona.requiere_asociacion_colegio) {
                return {
                    tipo: "funcionario_otro_colegio",
                    etiqueta: "Sin registros vigente",
                    claseBadge: "text-bg-warning text-dark",
                    titulo: "Sin registros vigente",
                    texto: "El funcionario no tiene registro vigente disponible para esta carga."
                };
            }

            if (!persona || persona.estado !== "Encontrado") {
                return {
                    tipo: "funcionario_no_existe",
                    etiqueta: "Funcionario no existe",
                    claseBadge: "text-bg-danger",
                    titulo: "Funcionario no existe",
                    texto: "El funcionario no existe en la tabla funcionario. Primero debes agregarlo con sus datos basicos."
                };
            }

            return {
                tipo: "funcionario_vigente",
                etiqueta: "Funcionario vigente",
                claseBadge: "text-bg-success",
                titulo: "Funcionario vigente",
                texto: "El funcionario existe y esta vigente para el colegio activo."
            };
        }

        function obtenerAyudaCargaHorariaPersona(persona) {
            if (persona && persona.es_provisorio_nn) {
                return {
                    tipo: "pendiente_contratacion",
                    etiqueta: "Pendiente contratación",
                    claseBadge: "text-bg-info text-dark",
                    titulo: "Pendiente contratación",
                    texto: "Se cargaran las horas contra un funcionario provisorio hasta regularizar sus datos reales."
                };
            }

            if (persona && persona.requiere_asociacion_colegio) {
                return {
                    tipo: "pendiente_asociacion",
                    etiqueta: "Sin datos registrados",
                    claseBadge: "text-bg-warning text-dark",
                    titulo: "Sin datos registrados",
                    texto: "No hay datos registrados para este funcionario en la carga horaria vigente."
                };
            }

            if (!persona || persona.estado !== "Encontrado" || !personaTieneDatosCargaHoraria(persona)) {
                return {
                    tipo: "sin_datos_registrados",
                    etiqueta: "Sin datos registrados",
                    claseBadge: "text-bg-warning text-dark",
                    titulo: "Sin datos registrados",
                    texto: "No hay datos registrados para este funcionario en las tablas de carga horaria vigentes."
                };
            }

            if (personaTieneDatosIncompletos(persona)) {
                return {
                    tipo: "datos_incompletos",
                    etiqueta: "Datos incompletos",
                    claseBadge: "text-bg-warning text-dark",
                    titulo: "Datos incompletos",
                    texto: "El funcionario tiene carga horaria registrada, pero faltan datos en una o mas tablas requeridas."
                };
            }

            return {
                tipo: "con_datos_registrados",
                etiqueta: "Con datos registrados",
                claseBadge: "text-bg-success",
                titulo: "Con datos registrados",
                texto: "Este funcionario ya cuenta con datos registrados en las tablas de carga horaria vigentes."
            };
        }

        function renderBadgeConAyuda(ayuda) {
            if (!ayuda) {
                return '<span class="text-muted small">Sin informacion</span>';
            }

            return `
                <div class="estado-ayuda">
                    <span class="badge ${ayuda.claseBadge}">${escaparHtml(ayuda.etiqueta)}</span>
                    <button
                        type="button"
                        class="estado-ayuda__btn js-info-estado"
                        data-titulo="${escaparHtml(ayuda.titulo)}"
                        data-texto="${escaparHtml(ayuda.texto)}"
                        aria-label="Ver ayuda del estado ${escaparHtml(ayuda.etiqueta)}"
                        title="Ver ayuda"
                    >
                        i
                    </button>
                </div>
            `;
        }

        function renderFuncionarioConAyuda(persona) {
            return renderBadgeConAyuda(obtenerAyudaFuncionarioPersona(persona));
        }

        function renderCargaHorariaConAyuda(persona) {
            return renderBadgeConAyuda(obtenerAyudaCargaHorariaPersona(persona));
        }

        function renderBotonComparacionConsolidada(persona, datasets) {
            if (!persona || persona.estado !== "Encontrado") {
                return '<span class="text-muted small">Sin acción</span>';
            }

            const tieneCargaBase = personaTieneCargaBase(persona);
            if (!tieneCargaBase) {
                const textoBoton = persona && persona.es_provisorio_nn ? "Crear NN y cargar datos" : "Cargar datos";
                const claveSeleccion = obtenerClaveSeleccionAccion(persona);
                return `
                    <button
                        type="button"
                        class="btn btn-sm btn-comparar-consolidado btn-comparar-carga--modal"
                        data-accion="insertar"
                        data-id="${escaparHtml(String(persona.id || 0))}"
                        data-rut="${escaparHtml(persona.rut || "")}"
                        data-seleccion="${escaparHtml(claveSeleccion)}"
                    >
                        ${escaparHtml(textoBoton)}
                    </button>
                `;
            }

            const comparaciones = obtenerComparacionesPersona(persona, datasets);
            if (comparaciones.length > 0) {
                const totalDiferencias = comparaciones.reduce((total, item) => total + item.diferencias, 0);
                const texto = totalDiferencias > 0
                    ? `Comparar (${totalDiferencias})`
                    : "Comparar";
                const clave = obtenerClaveFilaCarga(persona, persona?.__indice_original ?? persona?.fila_excel ?? 0);

                return `
                    <button
                        type="button"
                        class="btn btn-sm btn-comparar-consolidado btn-comparar-carga--modal"
                        data-clave="${escaparHtml(clave)}"
                    >
                        ${escaparHtml(texto)}
                    </button>
                `;
            }

            return '<span class="text-muted small">Sin diferencias</span>';
        }

        function renderAccionConsolidada(persona, datasets) {
            if (!persona) {
                return '<span class="text-muted small">Sin acción</span>';
            }

            if (persona.estado !== "Encontrado") {
                return `
                    <button
                        type="button"
                        class="btn btn-sm btn-insertar-funcionario btn-comparar-consolidado btn-comparar-carga--modal"
                        data-rut="${escaparHtml(persona.rut || "")}"
                    >
                        Agregar
                    </button>
                `;
            }

            const tieneCargaBase = personaTieneCargaBase(persona);
            if (!tieneCargaBase) {
                return renderBotonComparacionConsolidada(persona, datasets);
            }

            if (personaTieneDatosIncompletos(persona)) {
                return '<a href="./presupuesto.php" class="btn btn-sm btn-comparar-consolidado btn-comparar-carga--modal">Ir a ficha</a>';
            }

            if (personaTieneDatosCompletos(persona)) {
                return '<a href="./presupuesto.php" class="btn btn-sm btn-comparar-consolidado btn-comparar-carga--modal">Ir a registro</a>';
            }

            const comparaciones = obtenerComparacionesPersona(persona, datasets);
            if (comparaciones.length > 0) {
                return renderBotonComparacionConsolidada(persona, datasets);
            }

            return '<span class="text-muted small">Sin cambios</span>';
        }

        function obtenerFuncionariosConCambiosPendientes() {
            if (!Array.isArray(datosPersonalesActuales) || datosPersonalesActuales.length === 0) {
                return [];
            }

            const datasets = {
                mapaClasificacion: construirMapaFilas(clasificacionProfesorActual),
                mapaHorasLectivas: construirMapaFilas(horasLectivasActual),
                mapaHorasNoLectivas: construirMapaFilas(horasNoLectivasActual),
                mapaHorasTP: construirMapaFilas(horasTecnicoPedagogicasActual),
                mapaNoDoc: construirMapaFilas(otrasNoDocentesActual)
            };

            return datosPersonalesActuales
                .map((persona, indice) => {
                    const personaConIndice = Object.assign({}, persona || {}, { __indice_original: indice });
                    const comparaciones = obtenerComparacionesPersona(personaConIndice, datasets);
                    const totalDiferencias = comparaciones.reduce((total, item) => total + (item.diferencias || 0), 0);

                    return {
                        persona: personaConIndice,
                        comparaciones,
                        totalDiferencias,
                        clave: obtenerClaveFilaCarga(personaConIndice, indice)
                    };
                })
                .filter((item) => item.comparaciones.length > 0);
        }

        async function abrirModalFuncionariosCambiar(claveActual) {
            if (!window.Swal) {
                return;
            }

            const funcionariosConCambios = obtenerFuncionariosConCambiosPendientes();
            if (funcionariosConCambios.length === 0) {
                await fireSwal({
                    title: "Sin cambios pendientes",
                    text: "No hay funcionarios con diferencias para actualizar desde el Excel.",
                    icon: "info",
                    confirmButtonText: "Cerrar"
                });
                return;
            }

            const filas = funcionariosConCambios.map((item) => {
                const nombre = obtenerNombreCompletoPersona(item.persona) || String(item.persona?.rut || "").trim() || "Funcionario";
                const secciones = item.comparaciones.map((comparacion) => comparacion.label).join(", ");
                const badgeActual = claveActual && claveActual === item.clave
                    ? '<span class="badge text-bg-primary ms-2">Actual</span>'
                    : '';

                return `
                    <tr>
                        <td>${escaparHtml(nombre)} ${badgeActual}</td>
                        <td>${escaparHtml(item.persona?.rut || "")}</td>
                        <td>${escaparHtml(secciones)}</td>
                        <td>${escaparHtml(String(item.totalDiferencias))}</td>
                    </tr>
                `;
            }).join("");

            await fireSwal({
                title: "",
                width: 1080,
                showCloseButton: false,
                confirmButtonText: "Cerrar",
                customClass: {
                    popup: "modal-nice modal-comparacion-registro",
                    htmlContainer: "modal-nice-body modal-comparacion-registro-body",
                    actions: "modal-nice-actions modal-comparacion-registro-actions",
                    confirmButton: "btn-cc btn-ok modal-comparacion-registro-confirm"
                },
                html: `
                    <div class="modal-comparacion-shell text-start">
                        <div class="modal-comparacion-header">
                            <div class="modal-comparacion-header-title">Funcionarios a cambiar</div>
                            <button type="button" class="modal-comparacion-close" aria-label="Cerrar" onclick="if(window.Swal){window.Swal.close();}">×</button>
                        </div>
                        <div class="modal-comparacion-content">
                            <div class="mb-3">
                                Se actualizarán los datos de estos funcionarios usando la información que viene en el Excel.
                            </div>
                            <div class="table-responsive">
                                <table class="table table-bordered align-middle mb-0">
                                    <thead>
                                        <tr>
                                            <th>Funcionario</th>
                                            <th>Rut</th>
                                            <th>Secciones con cambios</th>
                                            <th>Diferencias</th>
                                        </tr>
                                    </thead>
                                    <tbody>${filas}</tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                `
            });
        }

        function actualizarAlertasTablaConsolidada() {
            const contenedor = document.getElementById("alertas_tabla_consolidada");
            if (!contenedor) {
                return;
            }

            const datasets = obtenerDatasetsComparacionActuales();
            const totalSinCarga = obtenerFuncionariosConCargaInicialPendiente(datasets).length;
            const totalNoEncontrados = obtenerFuncionariosSinRegistroGlobal().length;
            const totalPendientesAsociacion = obtenerFuncionariosPendientesAsociacion().length;
            const totalSinRegistroVigente = totalNoEncontrados + totalPendientesAsociacion;
            const totalConDatosIncompletos = obtenerFuncionariosConDatosIncompletos().length;
            const totalConDatosPrevios = Array.isArray(datosPersonalesActuales)
                ? datosPersonalesActuales.filter((persona, indice) => {
                    const personaConIndice = Object.assign({}, persona || {}, { __indice_original: indice });
                    return personaConIndice.estado === "Encontrado"
                        && personaTieneCargaBase(personaConIndice)
                        && !personaTieneDatosIncompletos(personaConIndice);
                }).length
                : 0;

            if (totalSinRegistroVigente <= 0 && totalSinCarga <= 0 && totalConDatosIncompletos <= 0 && totalConDatosPrevios <= 0) {
                contenedor.innerHTML = "";
                return;
            }

            contenedor.innerHTML = `
                <div class="alert alert-warning mb-0" role="alert">
                    <div>Se encontraron ${escaparHtml(totalSinRegistroVigente)} funcionario(s) sin registro vigente y ${escaparHtml(totalSinCarga)} funcionario(s) sin datos vigentes de carga horaria.</div>
                    <div class="small mt-1">Hay ${escaparHtml(totalConDatosIncompletos)} funcionario(s) con datos incompletos que deben revisarse en la ficha.</div>
                    <div class="small mt-1">Hay ${escaparHtml(totalConDatosPrevios)} funcionario(s) con datos registrados que no se muestran en este listado.</div>
                    <div class="small mt-1">Marca las filas que quieras procesar para agregarlas o cargar sus datos iniciales.</div>
                </div>
            `;
        }

        function renderTablaConsolidada() {
            const tbody = document.getElementById("tbody_tabla_consolidada");
            if (!tbody) {
                return;
            }

            destruirDataTable("tabla_consolidada_carga");

            const baseOriginal = Array.isArray(datosPersonalesActuales) ? datosPersonalesActuales : [];
            const base = baseOriginal
                .map((persona, indice) => Object.assign({}, persona || {}, { __indice_original: indice }));
            if (base.length === 0) {
                tbody.innerHTML = '<tr><td colspan="9" class="text-center text-muted py-4">No se encontraron funcionarios para mostrar.</td></tr>';
                actualizarAlertasTablaConsolidada();
                return;
            }

            const mapaClasificacion = construirMapaFilas(clasificacionProfesorActual);
            const mapaHorasLectivas = construirMapaFilas(horasLectivasActual);
            const mapaHorasNoLectivas = construirMapaFilas(horasNoLectivasActual);
            const mapaHorasTP = construirMapaFilas(horasTecnicoPedagogicasActual);
            const mapaNoDoc = construirMapaFilas(otrasNoDocentesActual);
            const datasets = {
                mapaClasificacion,
                mapaHorasLectivas,
                mapaHorasNoLectivas,
                mapaHorasTP,
                mapaNoDoc
            };
            sincronizarSeleccionAccion(datasets);

            base.sort((a, b) => {
                const personaA = Object.assign({}, a || {});
                const personaB = Object.assign({}, b || {});
                const grupoA = personaA.estado !== "Encontrado"
                    ? 0
                    : (personaRequiereAccion(personaA, datasets) ? 1 : 2);
                const grupoB = personaB.estado !== "Encontrado"
                    ? 0
                    : (personaRequiereAccion(personaB, datasets) ? 1 : 2);

                if (grupoA !== grupoB) {
                    return grupoA - grupoB;
                }

                const filaA = Number(personaA?.fila_excel || 0);
                const filaB = Number(personaB?.fila_excel || 0);
                if (filaA !== filaB) {
                    return filaA - filaB;
                }

                return String(personaA?.rut || "").localeCompare(String(personaB?.rut || ""), "es");
            });

            const filasHtml = base.map((persona) => {
                const personaConIndice = Object.assign({}, persona || {});
                const encontrado = persona.estado === "Encontrado";
                const requiereAccion = personaRequiereAccion(personaConIndice, datasets);
                const claveFila = obtenerClaveSeleccionAccion(personaConIndice);
                const checked = filasSeleccionadasAccion.has(claveFila) ? "checked" : "";
                const funcionarioHtml = renderFuncionarioConAyuda(personaConIndice);
                const cargaHorariaHtml = renderCargaHorariaConAyuda(personaConIndice);

                const clasesFila = [
                    !encontrado ? "table-danger-subtle" : "",
                    (encontrado && !personaTieneCargaBase(personaConIndice)) ? "table-warning-subtle" : ""
                ].filter(Boolean).join(" ");

                return `
                    <tr class="${clasesFila}">
                        <td class="text-center">
                            ${requiereAccion ? `<input type="checkbox" class="form-check-input js-check-fila-accion" data-clave="${escaparHtml(claveFila)}" ${checked}>` : '<span class="text-muted">-</span>'}
                        </td>
                        <td>${escaparHtml(persona.rut ?? "")}</td>
                        <td>${escaparHtml(persona.nombre ?? "")}</td>
                        <td>${escaparHtml(persona.apellido_paterno ?? "")}</td>
                        <td>${escaparHtml(persona.apellido_materno ?? "")}</td>
                        <td>${escaparHtml(persona.colegio ?? "")}</td>
                        <td>${funcionarioHtml}</td>
                        <td>${cargaHorariaHtml}</td>
                        <td>${renderAccionConsolidada(personaConIndice, datasets)}</td>
                    </tr>
                `;
            }).join("");

            if (!filasHtml) {
                tbody.innerHTML = '<tr><td colspan="9" class="text-center text-muted py-4">No se encontraron funcionarios para mostrar.</td></tr>';
                actualizarAlertasTablaConsolidada();
                refrescarDataTable("tabla_consolidada_carga");
                return;
            }

            tbody.innerHTML = filasHtml;

            actualizarAlertasTablaConsolidada();
            actualizarAccionesMasivas();
            refrescarDataTable("tabla_consolidada_carga");
        }

        function renderDatosPersonales(datos) {
            const tbody = document.getElementById("tbody_datos_personales");
            datosPersonalesActuales = ordenarDatosPersonales(Array.isArray(datos) ? datos : []);

            if (!Array.isArray(datos) || datos.length === 0) {
                if (tbody) {
                    tbody.innerHTML = '<tr><td colspan="9" class="text-center text-muted py-4">No se encontraron funcionarios para mostrar.</td></tr>';
                }
                renderOffcanvasNoEncontrados();
                renderTablaConsolidada();
                return;
            }

            if (tbody) {
                tbody.innerHTML = datosPersonalesActuales.map((fila) => {
                    const funcionarioHtml = renderFuncionarioConAyuda(fila);
                    const cargaHorariaHtml = renderCargaHorariaConAyuda(fila);
                    return `
                        <tr data-rut="${escaparHtml(fila.rut ?? "")}">
                            <td>${escaparHtml(fila.id ?? "")}</td>
                            <td>${escaparHtml(fila.rut ?? "")}</td>
                            <td>${escaparHtml(fila.nombre ?? "")}</td>
                            <td>${escaparHtml(fila.apellido_paterno ?? "")}</td>
                            <td>${escaparHtml(fila.apellido_materno ?? "")}</td>
                            <td>${escaparHtml(fila.colegio ?? "")}</td>
                            <td>${funcionarioHtml}</td>
                            <td>${escaparHtml(fila.ano ?? "")}</td>
                            <td>${cargaHorariaHtml}</td>
                        </tr>
                    `;
                }).join("");
            }

            renderOffcanvasNoEncontrados();
            renderTablaConsolidada();
        }

        function obtenerTextoBotonComparar(tabla, cantidadDiferencias) {
            if (cantidadDiferencias > 0) {
                return `Comparar (${cantidadDiferencias})`;
            }

            return "Comparar";
        }

        function renderBotonComparar(tabla, index, fila) {
            if (!fila || Object.keys(fila).length === 0) {
                return "";
            }

            if (!fila.ya_existe_en_tabla) {
                return '<span class="badge text-bg-success">Nuevo</span>';
            }

            const cantidadDiferencias = Array.isArray(fila.comparacion?.campos)
                ? fila.comparacion.campos.filter((campo) => !campo.igual).length
                : 0;

            return `
                <button
                    type="button"
                    class="btn btn-sm btn-comparar-carga btn-comparar-carga--modal"
                    data-tabla="${escaparHtml(tabla)}"
                    data-index="${index}"
                >
                    ${escaparHtml(obtenerTextoBotonComparar(tabla, cantidadDiferencias))}
                </button>
            `;
        }

        function renderAlertaExistentes(contenedorId, datos, nombreTabla) {
            const contenedor = document.getElementById(contenedorId);
            if (!contenedor) {
                return;
            }

            const existentes = Array.isArray(datos)
                ? datos.filter((fila) => fila && fila.ya_existe_en_tabla).length
                : 0;

            if (existentes <= 0) {
                contenedor.innerHTML = "";
                return;
            }

            const texto = existentes === 1
                ? `1 funcionario del Excel ya existe en ${nombreTabla} para este colegio.`
                : `${existentes} funcionarios del Excel ya existen en ${nombreTabla} para este colegio.`;

            contenedor.innerHTML = `
                <div class="alert alert-warning d-flex align-items-center justify-content-between flex-wrap gap-2 mb-0" role="alert">
                    <div>${escaparHtml(texto)}</div>
                    <div class="small text-dark-emphasis">Puedes usar "Comparar" para revisar diferencias antes de guardar.</div>
                </div>
            `;
        }

        function obtenerDatasetComparacion(tabla) {
            const datasets = {
                clasificacion_profesor: clasificacionProfesorActual,
                horas_lectivas: horasLectivasActual,
                horas_no_lectivas: horasNoLectivasActual,
                horas_tecnico_pedagogicas: horasTecnicoPedagogicasActual,
                otras_no_docentes: otrasNoDocentesActual
            };

            return Array.isArray(datasets[tabla]) ? datasets[tabla] : [];
        }

        async function abrirComparacionRegistro(tabla, index) {
            if (!window.Swal) {
                return;
            }

            const dataset = obtenerDatasetComparacion(tabla);
            const fila = dataset[index];
            if (!fila || !fila.comparacion || !Array.isArray(fila.comparacion.campos)) {
                return;
            }

            const filas = fila.comparacion.campos.map((campo) => `
                <tr class="${campo.igual ? '' : 'table-warning'}">
                    <td>${escaparHtml(campo.label || "")}</td>
                    <td>${escaparHtml(campo.excel || "") || '<span class="text-muted">Vacío</span>'}</td>
                    <td>${escaparHtml(campo.bd || "") || '<span class="text-muted">Vacío</span>'}</td>
                    <td>${campo.igual ? '<span class="badge text-bg-success">Igual</span>' : '<span class="badge text-bg-warning text-dark">Distinto</span>'}</td>
                </tr>
            `).join("");

            const diferencias = fila.comparacion.campos.filter((campo) => !campo.igual).length;
            const subtitulo = diferencias > 0
                ? `Se encontraron ${diferencias} diferencia(s) entre el Excel y la base actual.`
                : "Los datos del Excel coinciden con la base actual.";

            await fireSwal({
                title: "",
                width: 900,
                showCloseButton: false,
                customClass: {
                    popup: "modal-nice modal-comparacion-registro",
                    htmlContainer: "modal-nice-body modal-comparacion-registro-body",
                    actions: "modal-nice-actions modal-comparacion-registro-actions",
                    confirmButton: "btn-cc btn-ok modal-comparacion-registro-confirm"
                },
                html: `
                    <div class="modal-comparacion-shell text-start">
                        <div class="modal-comparacion-header">
                            <div class="modal-comparacion-header-title">${escaparHtml(fila.comparacion.titulo || "Comparar registro")}</div>
                            <button type="button" class="modal-comparacion-close" aria-label="Cerrar" onclick="if(window.Swal){window.Swal.close();}">×</button>
                        </div>
                        <div class="modal-comparacion-content">
                            <div class="mb-3">
                            <strong>ID:</strong> ${escaparHtml(fila.id || "")}
                            <span class="mx-2">|</span>
                            <strong>Rut:</strong> ${escaparHtml(fila.rut || "")}
                            <span class="mx-2">|</span>
                            <strong>Registro BD:</strong> ${escaparHtml(fila.id_registro_tabla || "")}
                            <span class="mx-2">|</span>
                            <strong>Año registro BD:</strong> ${escaparHtml(fila.ano_registro_tabla || "")}
                        </div>
                            <div class="mb-3">${escaparHtml(subtitulo)}</div>
                            <div class="table-responsive">
                                <table class="table table-sm table-bordered align-middle mb-0">
                                    <thead>
                                        <tr>
                                            <th>Campo</th>
                                            <th>Excel</th>
                                            <th>Base actual</th>
                                            <th>Estado</th>
                                        </tr>
                                    </thead>
                                    <tbody>${filas}</tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                `,
                confirmButtonText: "Cerrar"
            });
        }

        async function abrirComparacionConsolidada(clave) {
            if (!window.Swal || !clave) {
                return;
            }

            const personaIndex = Array.isArray(datosPersonalesActuales)
                ? datosPersonalesActuales.findIndex((persona, indice) => obtenerClaveFilaCarga(persona, indice) === clave)
                : -1;

            if (personaIndex < 0) {
                return;
            }

            const persona = Object.assign({}, datosPersonalesActuales[personaIndex] || {}, { __indice_original: personaIndex });
            const datasets = {
                mapaClasificacion: construirMapaFilas(clasificacionProfesorActual),
                mapaHorasLectivas: construirMapaFilas(horasLectivasActual),
                mapaHorasNoLectivas: construirMapaFilas(horasNoLectivasActual),
                mapaHorasTP: construirMapaFilas(horasTecnicoPedagogicasActual),
                mapaNoDoc: construirMapaFilas(otrasNoDocentesActual)
            };
            const comparaciones = obtenerComparacionesPersona(persona, datasets);

            if (comparaciones.length === 0) {
                return;
            }

            const nombre = obtenerNombreCompletoPersona(persona) || String(persona.rut || "").trim() || "Funcionario";
            const filas = comparaciones.map((item) => {
                const campos = Array.isArray(item.fila?.comparacion?.campos) ? item.fila.comparacion.campos : [];
                return campos
                    .filter((campo) => campo && campo.igual === false)
                    .map((campo) => `
                        <tr class="table-warning">
                            <td>${escaparHtml(item.label)}</td>
                            <td>${escaparHtml(campo.label || "")}</td>
                            <td>${escaparHtml(campo.excel || "") || '<span class="text-muted">Vacío</span>'}</td>
                            <td>${escaparHtml(campo.bd || "") || '<span class="text-muted">Vacío</span>'}</td>
                            <td><span class="badge text-bg-warning text-dark">Distinto</span></td>
                        </tr>
                    `).join("");
            }).join("");

            const resultado = await fireSwal({
                title: "",
                width: 1120,
                showCloseButton: false,
                confirmButtonText: "Cerrar",
                showCancelButton: true,
                cancelButtonText: "Cambiar",
                customClass: {
                    popup: "modal-nice modal-comparacion-registro",
                    htmlContainer: "modal-nice-body modal-comparacion-registro-body",
                    actions: "modal-nice-actions modal-comparacion-registro-actions",
                    confirmButton: "btn-cc btn-ok modal-comparacion-registro-confirm",
                    cancelButton: "btn-cc btn-cancel"
                },
                html: `
                    <div class="modal-comparacion-shell text-start">
                        <div class="modal-comparacion-header">
                            <div class="modal-comparacion-header-title">Comparacion de ${escaparHtml(nombre)}</div>
                            <button type="button" class="modal-comparacion-close" aria-label="Cerrar" onclick="if(window.Swal){window.Swal.close();}">×</button>
                        </div>
                        <div class="modal-comparacion-content">
                            <div class="table-responsive">
                                <table class="table table-bordered align-middle mb-0">
                                    <thead>
                                        <tr>
                                            <th>Seccion</th>
                                            <th>Campo</th>
                                            <th>Excel</th>
                                            <th>Base actual</th>
                                            <th>Estado</th>
                                        </tr>
                                    </thead>
                                    <tbody>${filas}</tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                `
            });

            if (resultado && resultado.dismiss === Swal.DismissReason.cancel) {
                const idFuncionario = obtenerIdFuncionarioPersona(persona, comparaciones);
                const rutFuncionario = String(persona?.rut || "").trim();

                if (idFuncionario <= 0 && !rutFuncionario) {
                    await fireSwal({
                        title: "No se pudo identificar al funcionario",
                        text: "No encontramos el id_funcionario ni el RUT para aplicar el cambio.",
                        icon: "error",
                        confirmButtonText: "Cerrar"
                    });
                    return;
                }

                await confirmarCargaFuncionario(idFuncionario, rutFuncionario, nombre);
            }
        }

        function actualizarEstadosDatosPersonales(datos) {
            if (!Array.isArray(datos)) {
                return;
            }
            datosPersonalesActuales = ordenarDatosPersonales(datos);

            const tbody = document.getElementById("tbody_datos_personales");
            if (!tbody) {
                return;
            }

            datosPersonalesActuales.forEach((fila) => {
                const rut = String(fila.rut || "").replace(/"/g, "&quot;");
                if (!rut) {
                    return;
                }

                const tr = tbody.querySelector(`tr[data-rut="${rut}"]`);
                if (!tr) {
                    return;
                }

                const tdBd = tr.querySelector(".estado-bd");
                const tdInsercion = tr.querySelector(".estado-insercion");

                if (tdBd) {
                    tdBd.textContent = fila.estado_bd || "";
                }
                if (tdInsercion) {
                    if (fila.estado === "Encontrado") {
                        tdInsercion.textContent = fila.estado_insercion || "";
                    } else {
                        tdInsercion.innerHTML = `<button type="button" class="btn btn-sm btn-insertar-funcionario btn-comparar-consolidado btn-comparar-carga--modal" data-rut="${escaparHtml(fila.rut || "")}">Insertar nuevo funcionario</button>`;
                    }
                }
            });

            renderOffcanvasNoEncontrados();
        }

        function construirOpcionesSelect(opciones, selectedValue) {
            const valueSeleccionado = String(selectedValue || "");
            return ['<option value="">Seleccione...</option>']
                .concat(Object.entries(opciones || {}).map(([value, label]) => {
                    const selected = String(value) === valueSeleccionado ? ' selected' : '';
                    return `<option value="${escaparHtml(value)}"${selected}>${escaparHtml(label)}</option>`;
                }))
                .join("");
        }

        function normalizarFechaInput(valor) {
            const fecha = String(valor || "").trim();
            return /^\d{4}-\d{2}-\d{2}$/.test(fecha) && fecha !== "0000-00-00" ? fecha : "";
        }

        function obtenerIdSelectFila(fila, campo, valorDefault = "") {
            const valor = fila && fila[campo] !== undefined && fila[campo] !== null ? String(fila[campo]) : "";
            return valor && valor !== "0" ? valor : String(valorDefault || "");
        }

        function obtenerFilaDatosPersonales(rut) {
            return datosPersonalesActuales.find((fila) => String(fila.rut || "") === String(rut || "")) || null;
        }

        function separarNombreCompleto(texto) {
            const limpio = String(texto || "").trim().replace(/\s+/g, " ");
            if (!limpio) {
                return {
                    nombre: "",
                    apellido_paterno: "",
                    apellido_materno: "",
                    nombre_pila: ""
                };
            }

            const partes = limpio.split(" ");
            let apellidoPaterno = partes[0] || "";
            let apellidoMaterno = partes[1] || "";
            let nombre = partes.slice(2).join(" ").trim();

            if (!nombre && partes.length === 1) {
                nombre = apellidoPaterno;
                apellidoPaterno = "";
            } else if (!nombre && partes.length === 2) {
                nombre = apellidoMaterno;
                apellidoMaterno = "";
            }

            return {
                nombre,
                apellido_paterno: apellidoPaterno,
                apellido_materno: apellidoMaterno,
                nombre_pila: nombre ? nombre.split(" ")[0] : ""
            };
        }

        async function abrirModalNuevoFuncionario(rut) {
            const fila = obtenerFilaDatosPersonales(rut);
            if (!fila) {
                return false;
            }

            const nombreCompletoBase = String(fila.nombre_excel || fila.nombre || "").trim();
            const nombreSeparadoBase = separarNombreCompleto(nombreCompletoBase);
            const requiereAsociacionColegio = Boolean(fila.requiere_asociacion_colegio);
            const tituloModal = requiereAsociacionColegio ? "Asociar funcionario al colegio" : "Insertar nuevo funcionario";
            const textoBotonConfirmar = requiereAsociacionColegio ? "Asociar funcionario" : "Insertar funcionario";
            const ayudaModal = requiereAsociacionColegio
                ? '<div class="alert alert-info py-2 mb-3">El RUN ya existe en la base de datos, pero no esta asociado al colegio activo. Solo se creara la asociacion con este colegio.</div>'
                : '';
            const fechaNacimiento = normalizarFechaInput(fila.fnacimiento);
            const idSexoSeleccionado = obtenerIdSelectFila(fila, "id_sexo");
            const idEstadoCivilSeleccionado = obtenerIdSelectFila(fila, "id_ecivil");
            const idNacionalidadSeleccionada = obtenerIdSelectFila(fila, "id_nacionalidad", "19");

            const html = `
                <div class="modal-comparacion-shell text-start">
                    <div class="modal-comparacion-header">
                        <div class="modal-comparacion-header-title">${escaparHtml(tituloModal)}</div>
                        <button type="button" class="modal-comparacion-close" aria-label="Cerrar" onclick="if(window.Swal){window.Swal.close();}">×</button>
                    </div>
                    <div class="modal-comparacion-content">
                    ${ayudaModal}
                    <div class="row g-2">
                        <div class="col-12">
                            <label class="form-label">RUT</label>
                            <input id="swal_rut_funcionario" class="form-control" value="${escaparHtml(rut)}" readonly>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Nombre</label>
                            <input id="swal_nombre_funcionario" class="form-control" value="${escaparHtml(nombreCompletoBase)}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Apellido paterno</label>
                            <input id="swal_ape_paterno_funcionario" class="form-control" value="${escaparHtml(fila.apellido_paterno || nombreSeparadoBase.apellido_paterno || "")}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Apellido materno</label>
                            <input id="swal_ape_materno_funcionario" class="form-control" value="${escaparHtml(fila.apellido_materno || nombreSeparadoBase.apellido_materno || "")}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Fecha nacimiento</label>
                            <input id="swal_fnacimiento_funcionario" type="date" class="form-control" value="${escaparHtml(fechaNacimiento)}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Sexo</label>
                            <select id="swal_sexo_funcionario" class="form-select">${construirOpcionesSelect(OPCIONES_SEXO, idSexoSeleccionado)}</select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Estado civil</label>
                            <select id="swal_ecivil_funcionario" class="form-select">${construirOpcionesSelect(OPCIONES_ESTADO_CIVIL, idEstadoCivilSeleccionado)}</select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Nacionalidad</label>
                    <select id="swal_nacionalidad_funcionario" class="form-select">${construirOpcionesSelect(OPCIONES_NACIONALIDAD, idNacionalidadSeleccionada)}</select>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label">Imagen JPG</label>
                            <input id="swal_foto_funcionario" type="file" class="form-control" accept=".jpg,.jpeg,image/jpeg">
                            <div class="form-text">Opcional. Si subes una imagen, se guarda como foto del funcionario.</div>
                        </div>
                        <div class="col-md-4">
                            <div id="swal_preview_foto_wrap" class="border rounded-3 bg-light h-100 d-flex flex-column align-items-center justify-content-center p-2" style="min-height: 132px;">
                                <img
                                    id="swal_preview_foto_funcionario"
                                    src="../imagen/funcionario/avatar_hombre.png"
                                    alt="Vista previa foto funcionario"
                                    style="display:block; width:96px; height:96px; object-fit:cover; border-radius:14px; box-shadow:0 6px 18px rgba(0,0,0,.12);"
                                >
                                <div id="swal_preview_foto_placeholder" class="text-muted small text-center px-2 mt-2">
                                </div>
                            </div>
                        </div>
                    </div>
                    </div>
                </div>
            `;

            const resultado = await fireSwal({
                title: "",
                html,
                width: 820,
                focusConfirm: false,
                showCancelButton: true,
                confirmButtonText: textoBotonConfirmar,
                cancelButtonText: "Cancelar",
                customClass: {
                    popup: "modal-nice modal-comparacion-registro",
                    htmlContainer: "modal-nice-body modal-comparacion-registro-body",
                    actions: "modal-nice-actions modal-comparacion-registro-actions",
                    confirmButton: "btn-cc btn-ok modal-comparacion-registro-confirm",
                    cancelButton: "btn-cc btn-cancel"
                },
                didOpen: () => {
                    const inputNombre = document.getElementById("swal_nombre_funcionario");
                    const inputApePaterno = document.getElementById("swal_ape_paterno_funcionario");
                    const inputApeMaterno = document.getElementById("swal_ape_materno_funcionario");
                    const inputFoto = document.getElementById("swal_foto_funcionario");
                    const previewImg = document.getElementById("swal_preview_foto_funcionario");
                    const previewPlaceholder = document.getElementById("swal_preview_foto_placeholder");

                    const sincronizarPartesNombre = () => {
                        const partes = separarNombreCompleto(inputNombre?.value || "");
                        if (inputNombre) {
                            inputNombre.value = partes.nombre || inputNombre.value;
                        }
                        if (inputApePaterno) {
                            inputApePaterno.value = partes.apellido_paterno || "";
                        }
                        if (inputApeMaterno) {
                            inputApeMaterno.value = partes.apellido_materno || "";
                        }
                    };

                    const actualizarPreviewFoto = () => {
                        const archivo = inputFoto?.files?.[0] || null;
                        if (!previewImg || !previewPlaceholder) {
                            return;
                        }

                        if (!archivo) {
                            previewImg.src = "../imagen/funcionario/avatar_hombre.png";
                            previewImg.style.display = "block";
                            previewPlaceholder.textContent = "Imagen por defecto del funcionario.";
                            previewPlaceholder.style.display = "block";
                            return;
                        }

                        const lector = new FileReader();
                        lector.onload = (evento) => {
                            previewImg.src = String(evento?.target?.result || "");
                            previewImg.style.display = "block";
                            previewPlaceholder.textContent = "Vista previa de la imagen seleccionada.";
                            previewPlaceholder.style.display = "block";
                        };
                        lector.readAsDataURL(archivo);
                    };

                    sincronizarPartesNombre();
                    inputNombre?.addEventListener("change", sincronizarPartesNombre);
                    inputNombre?.addEventListener("blur", sincronizarPartesNombre);
                    inputFoto?.addEventListener("change", actualizarPreviewFoto);
                },
                preConfirm: async () => {
                    const partesNombre = separarNombreCompleto(document.getElementById("swal_nombre_funcionario")?.value || "");
                    const payload = {
                        rut,
                        nombre: partesNombre.nombre || "",
                        apellido_paterno: document.getElementById("swal_ape_paterno_funcionario")?.value || partesNombre.apellido_paterno || "",
                        apellido_materno: document.getElementById("swal_ape_materno_funcionario")?.value || partesNombre.apellido_materno || "",
                        fnacimiento: document.getElementById("swal_fnacimiento_funcionario")?.value || "",
                        id_sexo: document.getElementById("swal_sexo_funcionario")?.value || "",
                        id_ecivil: document.getElementById("swal_ecivil_funcionario")?.value || "",
                        id_nacionalidad: document.getElementById("swal_nacionalidad_funcionario")?.value || "",
                        id_colegio: ID_COLEGIO_ACTIVO
                    };
                    const archivoFoto = document.getElementById("swal_foto_funcionario")?.files?.[0] || null;

                    if (!requiereAsociacionColegio && (!payload.nombre.trim() || !payload.fnacimiento || !payload.id_sexo || !payload.id_ecivil || !payload.id_nacionalidad)) {
                        Swal.showValidationMessage("Completa nombre, fecha de nacimiento, sexo, nacionalidad y estado civil.");
                        return false;
                    }

                    if (archivoFoto && !/image\/jpeg/i.test(archivoFoto.type) && !/\.jpe?g$/i.test(archivoFoto.name || "")) {
                        Swal.showValidationMessage("La imagen debe ser JPG o JPEG.");
                        return false;
                    }

                    try {
                        const formData = new FormData();
                        Object.entries(payload).forEach(([key, value]) => formData.append(key, value));
                        if (archivoFoto) {
                            formData.append("foto", archivoFoto);
                        }

                        const respuesta = await fetch("./insertar_funcionario_carga.php", {
                            method: "POST",
                            body: formData
                        });
                        const data = await respuesta.json();
                        if (!respuesta.ok || !data || !data.ok) {
                            throw new Error(data && data.error ? data.error : "No se pudo guardar la asociacion del funcionario.");
                        }
                        return data;
                    } catch (error) {
                        Swal.showValidationMessage(error instanceof Error ? error.message : "No se pudo guardar la asociacion del funcionario.");
                        return false;
                    }
                }
            });

            if (!resultado.isConfirmed || !resultado.value) {
                return false;
            }

            const data = resultado.value;
            renderDatosPersonales(data.datos_personales || []);
            actualizarResumen(data.resumen || {});
            actualizarEstadoGuardado(data.meta || null, data.resumen || null);
            renderOffcanvasNoEncontrados();

            if (requiereAsociacionColegio) {
                const filaAsociada = (Array.isArray(data.datos_personales) ? data.datos_personales : [])
                    .find((filaActualizada) => String(filaActualizada?.rut || "") === String(rut || ""));
                mostrarConfirmacionAsociacionFuncionario(filaAsociada || {
                    rut,
                    nombre: nombreCompletoBase,
                    apellido_paterno: fila.apellido_paterno || "",
                    apellido_materno: fila.apellido_materno || "",
                    colegio: NOMBRE_COLEGIO_ACTIVO
                });
            }

            return true;
        }

        function renderClasificacionProfesor(datos) {
            const tbody = document.getElementById("tbody_clasificacion_profesor");
            clasificacionProfesorActual = Array.isArray(datos) ? datos : [];

            if (!Array.isArray(datos) || datos.length === 0) {
                if (tbody) {
                    tbody.innerHTML = '<tr><td colspan="13" class="text-center text-muted py-4">No hay datos de clasificación para mostrar.</td></tr>';
                }
                renderTablaConsolidada();
                return;
            }

            if (tbody) {
                tbody.innerHTML = datos.map((fila, index) => `
                <tr class="${fila.ya_existe_en_tabla ? 'table-warning' : ''}">
                    <td>${escaparHtml(fila.id || fila.id_funcionario || "")}</td>
                    <td>${escaparHtml(fila.rut || "")}</td>
                    <td>${escaparHtml(fila.asignatura_1 || "")}</td>
                    <td>${escaparHtml(fila.asignatura_2 || "")}</td>
                    <td>${escaparHtml(fila.asignatura_3 || "")}</td>
                    <td>${escaparHtml(fila.electivo_depto || "")}</td>
                    <td>${escaparHtml(fila.prof_jefe || "")}</td>
                    <td>${escaparHtml(fila.jefe_depto || "")}</td>
                    <td>${escaparHtml(fila.coordinador || "")}</td>
                    <td>${escaparHtml(fila.tipo_coordinador || "")}</td>
                    <td>${escaparHtml(fila.ciclo || "")}</td>
                    <td>${escaparHtml(fila.horas_totales || "")}</td>
                    <td>${renderBotonComparar("clasificacion_profesor", index, fila)}</td>
                </tr>
                `).join("");
            }

            renderTablaConsolidada();
        }

        function renderHorasLectivas(datos) {
            const tbody = document.getElementById("tbody_horas_lectivas");
            horasLectivasActual = Array.isArray(datos) ? datos : [];

            if (!Array.isArray(datos) || datos.length === 0) {
                if (tbody) {
                    tbody.innerHTML = '<tr><td colspan="11" class="text-center text-muted py-4">No hay datos de horas lectivas para mostrar.</td></tr>';
                }
                renderTablaConsolidada();
                return;
            }

            if (tbody) {
                tbody.innerHTML = datos.map((fila, index) => `
                <tr class="${fila.ya_existe_en_tabla ? 'table-warning' : ''}">
                    <td>${escaparHtml(fila.id || fila.id_funcionario || "")}</td>
                    <td>${escaparHtml(fila.rut || "")}</td>
                    <td>${escaparHtml(fila.hl_asig1 || "")}</td>
                    <td>${escaparHtml(fila.hl_asig2 || "")}</td>
                    <td>${escaparHtml(fila.hl_asig3 || "")}</td>
                    <td>${escaparHtml(fila.hl_electivos || "")}</td>
                    <td>${escaparHtml(fila.hl_formacion_asamblea || "")}<span class="badge text-bg-info ms-1">Calculado</span></td>
                    <td>${escaparHtml(fila.hl_acompa_coteacher || "")}<span class="badge text-bg-secondary ms-1">Importado</span></td>
                    <td>${escaparHtml(fila.turno_lectura || "")}</td>
                    <td>${escaparHtml(fila.total_horas_lectivas || "")}</td>
                    <td>${renderBotonComparar("horas_lectivas", index, fila)}</td>
                </tr>
                `).join("");
            }

            renderTablaConsolidada();
        }

        function renderHorasNoLectivas(datos) {
            const tbody = document.getElementById("tbody_horas_no_lectivas");
            horasNoLectivasActual = Array.isArray(datos) ? datos : [];

            if (!Array.isArray(datos) || datos.length === 0) {
                if (tbody) {
                    tbody.innerHTML = '<tr><td colspan="17" class="text-center text-muted py-4">No hay datos de horas no lectivas para mostrar.</td></tr>';
                }
                renderTablaConsolidada();
                return;
            }

            if (tbody) {
                tbody.innerHTML = datos.map((fila, index) => `
                <tr class="${fila.ya_existe_en_tabla ? 'table-warning' : ''}">
                    <td>${escaparHtml(fila.id || fila.id_funcionario || "")}</td>
                    <td>${escaparHtml(fila.rut || "")}</td>
                    <td>${escaparHtml(fila.planificacion || "")}</td>
                    <td>${escaparHtml(fila.jefatura_curso || "")}</td>
                    <td>${escaparHtml(fila.tutoria || "")}</td>
                    <td>${escaparHtml(fila.perfeccionamiento_martes || "")}</td>
                    <td>${escaparHtml(fila.academia || "")}</td>
                    <td>${escaparHtml(fila.extraprogramaticas || "")}</td>
                    <td>${escaparHtml(fila.laboratorio || "")}</td>
                    <td>${escaparHtml(fila.encargado_epc || "")}</td>
                    <td>${escaparHtml(fila.turno_almuerzo || "")}</td>
                    <td>${escaparHtml(fila.turno_patio || "")}</td>
                    <td>${escaparHtml(fila.entrada_salida || "")}</td>
                    <td>${escaparHtml(fila.otras_hnl || "")}</td>
                    <td>${escaparHtml(fila.descripcion_otras_hnl || "")}</td>
                    <td>${escaparHtml(fila.total_horas_no_lectivas || "")}</td>
                    <td>${renderBotonComparar("horas_no_lectivas", index, fila)}</td>
                </tr>
                `).join("");
            }

            renderTablaConsolidada();
        }

        function renderHorasTecnicoPedagogicas(datos) {
            const tbody = document.getElementById("tbody_horas_tecnico_pedagogicas");
            horasTecnicoPedagogicasActual = Array.isArray(datos) ? datos : [];

            if (!Array.isArray(datos) || datos.length === 0) {
                if (tbody) {
                    tbody.innerHTML = '<tr><td colspan="9" class="text-center text-muted py-4">No hay datos de horas técnico pedagógicas para mostrar.</td></tr>';
                }
                renderTablaConsolidada();
                return;
            }

            if (tbody) {
                tbody.innerHTML = datos.map((fila, index) => `
                <tr class="${fila.ya_existe_en_tabla ? 'table-warning' : ''}">
                    <td>${escaparHtml(fila.id || fila.id_funcionario || "")}</td>
                    <td>${escaparHtml(fila.rut || "")}</td>
                    <td>${escaparHtml(fila.coordinacion || "")}</td>
                    <td>${escaparHtml(fila.jefe_depto || "")}</td>
                    <td>${escaparHtml(fila.encargado_utp || "")}</td>
                    <td>${escaparHtml(fila.otras_horas_tecnico_pedagogicas || "")}</td>
                    <td>${escaparHtml(fila.descripcion || "")}</td>
                    <td>${escaparHtml(fila.total_horas_tecnico_pedagogicas || "")}</td>
                    <td>${renderBotonComparar("horas_tecnico_pedagogicas", index, fila)}</td>
                </tr>
                `).join("");
            }

            renderTablaConsolidada();
        }

        function renderOtrasNoDocentes(datos) {
            const tbody = document.getElementById("tbody_otras_no_docentes");
            otrasNoDocentesActual = Array.isArray(datos) ? datos : [];

            if (!Array.isArray(datos) || datos.length === 0) {
                if (tbody) {
                    tbody.innerHTML = '<tr><td colspan="6" class="text-center text-muted py-4">No hay datos de otras no docentes para mostrar.</td></tr>';
                }
                renderTablaConsolidada();
                return;
            }

            if (tbody) {
                tbody.innerHTML = datos.map((fila, index) => `
                <tr class="${fila.ya_existe_en_tabla ? 'table-warning' : ''}">
                    <td>${escaparHtml(fila.id || fila.id_funcionario || "")}</td>
                    <td>${escaparHtml(fila.rut || "")}</td>
                    <td>${escaparHtml(fila.otras_no_docentes || "")}</td>
                    <td>${escaparHtml(fila.descripcion_horas_no_docentes || "")}</td>
                    <td>${escaparHtml(fila.total_horas_no_docentes || "")}</td>
                    <td>${renderBotonComparar("otras_no_docentes", index, fila)}</td>
                </tr>
                `).join("");
            }

            renderTablaConsolidada();
        }

        function renderTotalHoras(datos) {
            const tbody = document.getElementById("tbody_total_horas");
            totalHorasActual = Array.isArray(datos) ? datos : [];

            if (!Array.isArray(datos) || datos.length === 0) {
                if (tbody) {
                    tbody.innerHTML = '<tr><td colspan="2" class="text-center text-muted py-4">No hay datos de total horas para mostrar.</td></tr>';
                }
                renderTablaConsolidada();
                return;
            }

            if (tbody) {
                tbody.innerHTML = datos.map((fila) => `
                <tr>
                    <td>${escaparHtml(fila.total_horas_distribuidas || "")}</td>
                    <td>${escaparHtml(fila.diferencia || "")}</td>
                </tr>
                `).join("");
            }

            renderTablaConsolidada();
        }

        function renderTurnosLecturas(datos) {
            const tbody = document.getElementById("tbody_turnos_lecturas");
            turnosLecturasActual = Array.isArray(datos) ? datos : [];

            if (!Array.isArray(datos) || datos.length === 0) {
                if (tbody) {
                    tbody.innerHTML = '<tr><td colspan="6" class="text-center text-muted py-4">No hay datos de turnos lecturas para mostrar.</td></tr>';
                }
                renderTablaConsolidada();
                return;
            }

            if (tbody) {
                tbody.innerHTML = datos.map((fila) => `
                <tr>
                    <td>${escaparHtml(fila.hl_cronologica || "")}</td>
                    <td>${escaparHtml(fila.htp_cronologica || "")}</td>
                    <td>${escaparHtml(fila.otras_no_doc_cronologica || "")}</td>
                    <td>${escaparHtml(fila.hnl_cronologica || "")}</td>
                    <td>${escaparHtml(fila.hl_ht_pct || fila.hl_ht || "")}</td>
                    <td>${escaparHtml(fila.hnl_ht_pct || fila.hnl_ht || "")}</td>
                </tr>
                `).join("");
            }

            renderTablaConsolidada();
        }

        function renderRemuneraciones(datos) {
            const tbody = document.getElementById("tbody_remuneraciones");
            remuneracionesActual = Array.isArray(datos) ? datos : [];

            if (!Array.isArray(datos) || datos.length === 0) {
                if (tbody) {
                    tbody.innerHTML = '<tr><td colspan="2" class="text-center text-muted py-4">No hay datos de remuneraciones para mostrar.</td></tr>';
                }
                renderTablaConsolidada();
                return;
            }

            if (tbody) {
                tbody.innerHTML = datos.map((fila) => `
                <tr>
                    <td>${escaparHtml(fila.sueldo_base || "")}</td>
                    <td>${escaparHtml(fila.valor_hora || "")}</td>
                </tr>
                `).join("");
            }

            renderTablaConsolidada();
        }

        function renderPreview(filas) {
            const thead = document.getElementById("thead_preview_excel");
            const tbody = document.getElementById("tbody_preview_excel");

            if (!Array.isArray(filas) || filas.length === 0) {
                thead.innerHTML = "<tr><th>Vista previa</th></tr>";
                tbody.innerHTML = '<tr><td class="text-center text-muted py-4">No hay datos para mostrar.</td></tr>';
                actualizarEstadoBotonPreview(false);
                destruirDataTablePreview();
                return;
            }

            const totalColumnas = Array.isArray(filas[0]) ? filas[0].length : 0;
            thead.innerHTML = `
                <tr>
                    <th>ID</th>
                    ${Array.from({ length: totalColumnas }, (_, indice) => {
                        const label = cabecerasPreview[indice] || `Columna ${indice + 1}`;
                        return `<th>${formatearCabeceraPreview(label)}</th>`;
                    }).join("")}
                </tr>
            `;

            tbody.innerHTML = filas.map((fila, indiceFila) => {
                const columnas = Array.isArray(fila)
                    ? fila.map((celda) => `<td>${escaparHtml(celda)}</td>`).join("")
                    : "<td></td>";
                return `<tr><td>${indiceFila + 1}</td>${columnas}</tr>`;
            }).join("");

            actualizarEstadoBotonPreview(true);
            refrescarDataTablePreview();
        }

        const ID_COLEGIO_ACTIVO = <?= $idColegioSesion ?>;

        async function guardarCargaMasiva() {
            const boton = document.getElementById("btn_guardar_carga");
            const estado = document.getElementById("estado_guardado_carga");

            if (boton && boton.disabled) {
                return;
            }

            if (boton) {
                boton.disabled = true;
            }
            if (estado) {
                estado.textContent = "Guardando información...";
            }
            mostrarModalGuardando();

            try {
                const formData = new FormData();
                formData.append("id_colegio", String(ID_COLEGIO_ACTIVO));

                const respuesta = await fetch("./guardar_carga_masiva.php", {
                    method: "POST",
                    body: formData
                });

                const data = await respuesta.json();
                if (!respuesta.ok || !data || !data.ok) {
                    const mensajeBase = data && data.error ? data.error : "No se pudo guardar la carga.";
                    const detalle = data && data.detalle ? ` Detalle: ${data.detalle}` : "";
                    throw new Error(mensajeBase + detalle);
                }

                const resumen = data.resumen || {};
                actualizarEstadosDatosPersonales(data.datos_personales || []);
                const resumenTablas = resumen.tablas || {};
                const detalleTablas = [
                    `Clasificación: ${(resumenTablas.clasificacion_docente?.insertados || 0) + (resumenTablas.clasificacion_docente?.actualizados || 0)}`,
                    `HL: ${(resumenTablas.horas_lectivas_docente?.insertados || 0) + (resumenTablas.horas_lectivas_docente?.actualizados || 0)}`,
                    `HNL: ${(resumenTablas.horas_no_lectivas_docente?.insertados || 0) + (resumenTablas.horas_no_lectivas_docente?.actualizados || 0)}`,
                    `HTP: ${(resumenTablas.horas_tecnico_pedagogicas_docente?.insertados || 0) + (resumenTablas.horas_tecnico_pedagogicas_docente?.actualizados || 0)}`,
                    `No docentes: ${(resumenTablas.horas_no_docentes_docente?.insertados || 0) + (resumenTablas.horas_no_docentes_docente?.actualizados || 0)}`
                ].join(" | ");
                const mensaje = [
                    data.mensaje || "Carga guardada.",
                    "Columnas calculadas: recalculadas automáticamente al finalizar",
                    `Funcionarios insertados: ${resumen.funcionarios_insertados || 0}`,
                    `Funcionarios actualizados: ${resumen.funcionarios_actualizados || 0}`,
                    `Omitidos: ${resumen.omitidos || 0}`,
                    detalleTablas
                ].join(" | ");

                if (estado) {
                    estado.textContent = mensaje;
                }

                ocultarModalGuardando();
                if (window.Swal) {
                    await fireSwal({
                        title: "Carga completada",
                        text: mensaje,
                        icon: "success",
                        confirmButtonText: "Aceptar"
                    });
                } else {
                    alert(mensaje);
                }
            } catch (error) {
                ocultarModalGuardando();
                const mensajeError = error instanceof Error ? error.message : "Error al guardar la carga.";
                if (estado) {
                    estado.textContent = mensajeError;
                }
                if (boton) {
                    boton.disabled = false;
                }
                if (window.Swal) {
                    await fireSwal({
                        title: "Error",
                        text: mensajeError,
                        icon: "error",
                        confirmButtonText: "Aceptar"
                    });
                }
            }
        }

        async function guardarFuncionarioSeleccionado(idFuncionario, rutFuncionario, opciones = {}) {
            const estado = document.getElementById("estado_guardado_carga");
            const esPrimeraCarga = Boolean(opciones?.esPrimeraCarga);
            const claveSeleccion = String(opciones?.claveSeleccion || "").trim();
            mostrarModalGuardando();

            try {
                const formData = new FormData();
                formData.append("id_colegio", String(ID_COLEGIO_ACTIVO));
                formData.append("id_funcionario", String(idFuncionario || 0));
                formData.append("rut", String(rutFuncionario || ""));
                if (claveSeleccion) {
                    formData.append("seleccionados", JSON.stringify([claveSeleccion]));
                }

                const respuesta = await fetch("./guardar_carga_masiva.php", {
                    method: "POST",
                    body: formData
                });

                const data = await respuesta.json();
                if (!respuesta.ok || !data || !data.ok) {
                    const mensajeBase = data && data.error ? data.error : "No se pudo guardar el funcionario seleccionado.";
                    const detalle = data && data.detalle ? ` Detalle: ${data.detalle}` : "";
                    throw new Error(mensajeBase + detalle);
                }

                if (estado) {
                    estado.textContent = data.mensaje || "Funcionario actualizado correctamente.";
                }

                ocultarModalGuardando();

                const registrosActualizados = Array.isArray(data.datos_personales) ? data.datos_personales : [];
                registrosActualizados.forEach((registroActualizado) => {
                    const rutActualizado = String(registroActualizado?.rut || "");
                    const claveActualizada = String(registroActualizado?.clave_carga || "").trim();
                    if (!rutActualizado && !claveActualizada) {
                        return;
                    }

                    datosPersonalesActuales = datosPersonalesActuales.map((fila) =>
                        (rutActualizado && String(fila?.rut || "") === rutActualizado) ||
                        (claveActualizada && String(fila?.clave_carga || "") === claveActualizada)
                            ? Object.assign({}, fila, registroActualizado)
                            : fila
                    );
                });

                const eliminarRegistroGuardado = (lista) => {
                    if (!Array.isArray(lista)) {
                        return [];
                    }

                    return lista.filter((fila) => {
                        if (claveSeleccion) {
                            return String(fila?.clave_carga || "") !== claveSeleccion;
                        }
                        return String(fila?.rut || "") !== String(rutFuncionario || "");
                    });
                };

                clasificacionProfesorActual = eliminarRegistroGuardado(clasificacionProfesorActual);
                horasLectivasActual = eliminarRegistroGuardado(horasLectivasActual);
                horasNoLectivasActual = eliminarRegistroGuardado(horasNoLectivasActual);
                horasTecnicoPedagogicasActual = eliminarRegistroGuardado(horasTecnicoPedagogicasActual);
                otrasNoDocentesActual = eliminarRegistroGuardado(otrasNoDocentesActual);
                totalHorasActual = eliminarRegistroGuardado(totalHorasActual);
                turnosLecturasActual = eliminarRegistroGuardado(turnosLecturasActual);
                remuneracionesActual = eliminarRegistroGuardado(remuneracionesActual);
                datosPersonalesActuales = datosPersonalesActuales.filter((fila) => {
                    if (claveSeleccion) {
                        return String(fila?.clave_carga || "") !== claveSeleccion;
                    }
                    return String(fila?.rut || "") !== String(rutFuncionario || "");
                });

                renderDatosPersonales(datosPersonalesActuales);
                renderClasificacionProfesor(clasificacionProfesorActual);
                renderHorasLectivas(horasLectivasActual);
                renderHorasNoLectivas(horasNoLectivasActual);
                renderHorasTecnicoPedagogicas(horasTecnicoPedagogicasActual);
                renderOtrasNoDocentes(otrasNoDocentesActual);
                renderTotalHoras(totalHorasActual);
                renderTurnosLecturas(turnosLecturasActual);
                renderRemuneraciones(remuneracionesActual);
                actualizarResumen({
                    filas_leidas: datosPersonalesActuales.length,
                    filas_con_run: datosPersonalesActuales.length,
                    funcionarios_encontrados: datosPersonalesActuales.length,
                    funcionarios_no_encontrados: obtenerFuncionariosNoEncontrados().length
                });

                if (window.Swal) {
                    await fireSwal({
                        title: esPrimeraCarga ? "Primera carga completada" : "Actualizacion completada",
                        text: esPrimeraCarga
                            ? "Este funcionario cargo sus datos por primera vez correctamente."
                            : (data.mensaje || "Los datos del funcionario fueron actualizados correctamente."),
                        icon: "success",
                        confirmButtonText: "Aceptar"
                    });
                }
            } catch (error) {
                ocultarModalGuardando();
                const mensajeError = error instanceof Error ? error.message : "Error al guardar el funcionario.";
                if (estado) {
                    estado.textContent = mensajeError;
                }
                if (window.Swal) {
                    await fireSwal({
                        title: "Error",
                        text: mensajeError,
                        icon: "error",
                        confirmButtonText: "Aceptar"
                    });
                }
            }
        }

        async function modificarTodosLosEncontrados() {
            const estado = document.getElementById("estado_guardado_carga");
            const funcionariosEncontrados = Array.isArray(datosPersonalesActuales)
                ? datosPersonalesActuales.filter((fila) => fila && fila.estado === "Encontrado")
                : [];
            const datasets = {
                mapaClasificacion: construirMapaFilas(clasificacionProfesorActual),
                mapaHorasLectivas: construirMapaFilas(horasLectivasActual),
                mapaHorasNoLectivas: construirMapaFilas(horasNoLectivasActual),
                mapaHorasTP: construirMapaFilas(horasTecnicoPedagogicasActual),
                mapaNoDoc: construirMapaFilas(otrasNoDocentesActual)
            };
            const totalPrimeraCarga = contarSeleccionadosPrimeraCarga(datasets);
            const seleccionados = Array.from(filasSeleccionadasAccion);
            const totalSeleccionados = seleccionados.length;

            if (funcionariosEncontrados.length === 0 || totalSeleccionados === 0) {
                return;
            }

            mostrarModalGuardando();

            try {
                const formData = new FormData();
                formData.append("id_colegio", String(ID_COLEGIO_ACTIVO));
                formData.append("seleccionados", JSON.stringify(seleccionados));

                const respuesta = await fetch("./guardar_carga_masiva.php", {
                    method: "POST",
                    body: formData
                });

                const data = await respuesta.json();
                if (!respuesta.ok || !data || !data.ok) {
                    const mensajeBase = data && data.error ? data.error : "No se pudieron modificar todos los funcionarios.";
                    const detalle = data && data.detalle ? ` Detalle: ${data.detalle}` : "";
                    throw new Error(mensajeBase + detalle);
                }

                const mapaProcesados = new Set(
                    (Array.isArray(data.datos_personales) ? data.datos_personales : []).map((fila) => {
                        const id = Number(fila?.id || 0);
                        const rut = String(fila?.rut || "").trim();
                        return id > 0 ? `id_${id}` : `rut_${rut}`;
                    })
                );

                const excluirProcesados = (lista) => {
                    if (!Array.isArray(lista)) {
                        return [];
                    }

                    return lista.filter((fila) => {
                        const id = Number(fila?.id || fila?.id_funcionario || 0);
                        const rut = String(fila?.rut || "").trim();
                        const clave = id > 0 ? `id_${id}` : `rut_${rut}`;
                        return !mapaProcesados.has(clave);
                    });
                };

                datosPersonalesActuales = excluirProcesados(datosPersonalesActuales);
                clasificacionProfesorActual = excluirProcesados(clasificacionProfesorActual);
                horasLectivasActual = excluirProcesados(horasLectivasActual);
                horasNoLectivasActual = excluirProcesados(horasNoLectivasActual);
                horasTecnicoPedagogicasActual = excluirProcesados(horasTecnicoPedagogicasActual);
                otrasNoDocentesActual = excluirProcesados(otrasNoDocentesActual);
                totalHorasActual = excluirProcesados(totalHorasActual);
                turnosLecturasActual = excluirProcesados(turnosLecturasActual);
                remuneracionesActual = excluirProcesados(remuneracionesActual);
                filasSeleccionadasAccion.clear();

                renderDatosPersonales(datosPersonalesActuales);
                renderClasificacionProfesor(clasificacionProfesorActual);
                renderHorasLectivas(horasLectivasActual);
                renderHorasNoLectivas(horasNoLectivasActual);
                renderHorasTecnicoPedagogicas(horasTecnicoPedagogicasActual);
                renderOtrasNoDocentes(otrasNoDocentesActual);
                renderTotalHoras(totalHorasActual);
                renderTurnosLecturas(turnosLecturasActual);
                renderRemuneraciones(remuneracionesActual);
                actualizarResumen({
                    filas_leidas: datosPersonalesActuales.length,
                    filas_con_run: datosPersonalesActuales.length,
                    funcionarios_encontrados: Array.isArray(datosPersonalesActuales) ? datosPersonalesActuales.filter((fila) => fila && fila.estado === "Encontrado").length : 0,
                    funcionarios_no_encontrados: obtenerFuncionariosNoEncontrados().length
                });
                actualizarEstadoGuardado({ puede_guardar: false }, {
                    funcionarios_no_encontrados: obtenerFuncionariosNoEncontrados().length
                });

                if (estado) {
                    estado.textContent = data.mensaje || "Todos los funcionarios encontrados fueron modificados correctamente.";
                }

                ocultarModalGuardando();

                if (window.Swal) {
                    await fireSwal({
                        title: totalPrimeraCarga > 0 ? "Carga masiva completada" : "Modificacion completada",
                        text: totalPrimeraCarga > 0
                            ? `Se cargaron o actualizaron ${mapaProcesados.size} funcionarios seleccionados. ${totalPrimeraCarga} quedaron cargados por primera vez.`
                            : (data.mensaje || "Se modificaron todos los funcionarios encontrados."),
                        icon: "success",
                        confirmButtonText: "Aceptar"
                    });
                }
            } catch (error) {
                ocultarModalGuardando();
                const mensajeError = error instanceof Error ? error.message : "Error al modificar todos los funcionarios.";
                if (estado) {
                    estado.textContent = mensajeError;
                }
                if (window.Swal) {
                    await fireSwal({
                        title: "Error",
                        text: mensajeError,
                        icon: "error",
                        confirmButtonText: "Aceptar"
                    });
                }
            }
        }

        async function agregarTodosLosPendientes() {
            const pendientes = obtenerFuncionariosNoEncontrados();
            if (pendientes.length === 0) {
                return;
            }

            for (const fila of pendientes) {
                const rut = String(fila?.rut || "").trim();
                if (!rut) {
                    continue;
                }

                const creado = await abrirModalNuevoFuncionario(rut);
                if (!creado) {
                    break;
                }
            }
        }

        async function confirmarCargaFuncionario(idFuncionario, rutFuncionario, nombreFuncionario) {
            const claveSeleccion = String(arguments.length > 3 ? arguments[3] : "").trim();
            const persona = Array.isArray(datosPersonalesActuales)
                ? datosPersonalesActuales.find((item) =>
                    (claveSeleccion && String(item?.clave_carga || "") === claveSeleccion) ||
                    Number(item?.id || 0) === Number(idFuncionario || 0) ||
                    String(item?.rut || "") === String(rutFuncionario || "")
                )
                : null;
            const esPrimeraCarga = persona ? !personaTieneCargaBase(persona) : false;

            if (!window.Swal) {
                guardarFuncionarioSeleccionado(idFuncionario, rutFuncionario, { esPrimeraCarga, claveSeleccion });
                return;
            }

            const textoNombre = String(nombreFuncionario || "").trim() || String(rutFuncionario || "").trim();
            const resultado = await fireSwal({
                title: esPrimeraCarga ? "Primera carga" : "Actualizar datos",
                text: esPrimeraCarga
                    ? `Este funcionario cargara sus datos por primera vez: ${textoNombre}.`
                    : `Este funcionario ya tiene datos en presupuesto y se actualizara: ${textoNombre}.`,
                icon: "question",
                showCancelButton: true,
                confirmButtonText: esPrimeraCarga ? "Si, cargar por primera vez" : "Si, actualizar datos",
                cancelButtonText: "Cancelar"
            });

            if (resultado.isConfirmed) {
                guardarFuncionarioSeleccionado(idFuncionario, rutFuncionario, { esPrimeraCarga, claveSeleccion });
            }
        }

        async function confirmarModificarTodos() {
            const datasets = {
                mapaClasificacion: construirMapaFilas(clasificacionProfesorActual),
                mapaHorasLectivas: construirMapaFilas(horasLectivasActual),
                mapaHorasNoLectivas: construirMapaFilas(horasNoLectivasActual),
                mapaHorasTP: construirMapaFilas(horasTecnicoPedagogicasActual),
                mapaNoDoc: construirMapaFilas(otrasNoDocentesActual)
            };
            const totalEncontrados = filasSeleccionadasAccion.size;
            const totalPrimeraCarga = contarSeleccionadosPrimeraCarga(datasets);

            if (totalEncontrados === 0) {
                return;
            }

            if (!window.Swal) {
                modificarTodosLosEncontrados();
                return;
            }

            const resultado = await fireSwal({
                title: totalPrimeraCarga > 0 ? "Confirmar carga masiva" : "Confirmar modificacion masiva",
                text: totalPrimeraCarga > 0
                    ? `Se cargaran o actualizaran ${totalEncontrados} funcionarios seleccionados.`
                    : `¿Deseas modificar los ${totalEncontrados} funcionarios seleccionados?`,
                icon: "question",
                showCancelButton: true,
                confirmButtonText: totalPrimeraCarga > 0 ? "Si, cargar seleccionados" : "Si, modificar seleccionados",
                cancelButtonText: "Cancelar"
            });

            if (resultado.isConfirmed) {
                await modificarTodosLosEncontrados();
            }
        }

        async function confirmarAgregarTodos() {
            const totalPendientes = obtenerFuncionariosNoEncontrados().length;
            if (totalPendientes === 0) {
                return;
            }

            if (!window.Swal) {
                agregarTodosLosPendientes();
                return;
            }

            const resultado = await fireSwal({
                title: "Agregar todos",
                text: `Se abrirá el formulario de creación para cada funcionario pendiente (${totalPendientes}), uno tras otro.`,
                icon: "question",
                showCancelButton: true,
                confirmButtonText: "Continuar",
                cancelButtonText: "Cancelar"
            });

            if (resultado.isConfirmed) {
                await agregarTodosLosPendientes();
            }
        }

        async function abrirConfirmacionGuardado() {
            const boton = document.getElementById("btn_guardar_carga");

            if (!boton || boton.disabled) {
                return;
            }

            if (!window.Swal) {
                guardarCargaMasiva();
                return;
            }

            const resultado = await fireSwal({
                title: "Confirmar inserción",
                html: `
                    <div class="text-start">
                        <p class="mb-3">Confirma que ya revisaste las pestañas y que deseas insertar o actualizar la información procesada.</p>
                        <div class="form-check text-start">
                            <input class="form-check-input" type="checkbox" id="swal_check_confirmar_guardado">
                            <label class="form-check-label" for="swal_check_confirmar_guardado">
                                Sí, ya revisé los datos y deseo continuar con el guardado.
                            </label>
                        </div>
                    </div>
                `,
                icon: "question",
                showCancelButton: true,
                confirmButtonText: "Sí, guardar ahora",
                cancelButtonText: "Cancelar",
                focusConfirm: false,
                preConfirm: function() {
                    const checkbox = document.getElementById("swal_check_confirmar_guardado");
                    if (!checkbox || !checkbox.checked) {
                        Swal.showValidationMessage("Debes confirmar que revisaste los datos antes de continuar.");
                        return false;
                    }

                    return true;
                }
            });

            if (resultado.isConfirmed) {
                guardarCargaMasiva();
            }
        }

        function mostrarModalGuardando() {
            if (window.Swal) {
                fireSwal({
                    title: "Cargando información",
                    html: "Espere un momento. No cierre esta ventana.",
                    allowOutsideClick: false,
                    allowEscapeKey: false,
                    showConfirmButton: false,
                    didOpen: function() {
                        Swal.showLoading();
                    }
                });
            }
        }

        function ocultarModalGuardando() {
            if (window.Swal) {
                Swal.close();
            }
        }

        async function procesarExcel() {
            const inputArchivo = document.getElementById("archivo_excel");
            const inputCelda = document.getElementById("celda_inicio");
            const tbodyPreview = document.getElementById("tbody_preview_excel");
            const tbodyDatos = document.getElementById("tbody_datos_personales");
            const tbodyConsolidado = document.getElementById("tbody_tabla_consolidada");
            const botonProcesar = document.querySelector('button[onclick="procesarExcel()"]');

            if (!inputArchivo.files || !inputArchivo.files[0]) {
                alert("Seleccione un archivo Excel.");
                return;
            }

            if (procesamientoExcelEnCurso) {
                return;
            }

            const formData = new FormData();
            formData.append("archivo_excel", inputArchivo.files[0]);
            formData.append("celda_inicio", inputCelda.value || "A1");
            formData.append("id_colegio", String(ID_COLEGIO_ACTIVO));

            procesamientoExcelEnCurso = true;
            mostrarPantallaCargando();
            if (botonProcesar) {
                botonProcesar.disabled = true;
                botonProcesar.textContent = "Procesando...";
            }
            actualizarResumen();
            if (tbodyDatos) {
                tbodyDatos.innerHTML = '<tr><td colspan="9" class="text-center text-muted py-4">Buscando funcionarios...</td></tr>';
            }
            if (tbodyConsolidado) {
                tbodyConsolidado.innerHTML = '<tr><td colspan="9" class="text-center text-muted py-4">Construyendo tabla consolidada...</td></tr>';
            }
            tbodyPreview.innerHTML = '<tr><td class="text-center text-muted py-4">Procesando archivo...</td></tr>';

            try {
                const respuesta = await fetch("./procesar_excel.php", {
                    method: "POST",
                    body: formData
                });

                const textoRespuesta = await respuesta.text();
                let data = null;

                if (textoRespuesta.trim() !== "") {
                    try {
                        data = JSON.parse(textoRespuesta);
                    } catch (e) {
                        throw new Error("La respuesta del servidor no es JSON valido.");
                    }
                }

                if (!respuesta.ok) {
                    const mensaje = data && data.error ? data.error : "Error al leer el Excel.";
                    throw new Error(mensaje);
                }

                if (!data) {
                    throw new Error("El servidor no devolvio datos.");
                }

                if (Array.isArray(data)) {
                    faltantesIngresoDocenteActual = [];
                    renderPreview(data);
                    renderDatosPersonales([]);
                    renderClasificacionProfesor([]);
                    renderHorasLectivas([]);
                    renderHorasNoLectivas([]);
                    renderHorasTecnicoPedagogicas([]);
                    renderOtrasNoDocentes([]);
                    renderTotalHoras([]);
                    renderTurnosLecturas([]);
                    renderRemuneraciones([]);
                    actualizarResumen();
                    actualizarEstadoGuardado(null, null);
                    renderOffcanvasNoEncontrados();
                    renderOffcanvasFaltanIngresar();
                    return;
                }

                faltantesIngresoDocenteActual = Array.isArray(data.faltantes_ingreso_docente) ? data.faltantes_ingreso_docente : [];
                actualizarResumen(data.resumen);
                renderDatosPersonales(data.datos_personales);
                renderClasificacionProfesor(data.clasificacion_profesor);
                renderHorasLectivas(data.horas_lectivas);
                renderHorasNoLectivas(data.horas_no_lectivas);
                renderHorasTecnicoPedagogicas(data.horas_tecnico_pedagogicas);
                renderOtrasNoDocentes(data.otras_no_docentes);
                renderTotalHoras(data.total_horas);
                renderTurnosLecturas(data.turnos_lecturas_horas_lectivas);
                renderRemuneraciones(data.remuneraciones);
                renderPreview(data.preview);
                actualizarEstadoGuardado(data.meta, data.resumen);
                renderOffcanvasNoEncontrados();
                renderOffcanvasFaltanIngresar();
            } catch (error) {
                const mensaje = error instanceof Error ? error.message : "Error inesperado.";
                faltantesIngresoDocenteActual = [];
                if (tbodyDatos) {
                    tbodyDatos.innerHTML = `<tr><td colspan="9" class="text-center text-danger py-4">${escaparHtml(mensaje)}</td></tr>`;
                }
                if (tbodyConsolidado) {
                    tbodyConsolidado.innerHTML = `<tr><td colspan="9" class="text-center text-danger py-4">${escaparHtml(mensaje)}</td></tr>`;
                }
                tbodyPreview.innerHTML = `<tr><td class="text-center text-danger py-4">${escaparHtml(mensaje)}</td></tr>`;
                actualizarAlertasTablaConsolidada();
                refrescarTodasLasTablas();
                actualizarEstadoGuardado(null, null);
                renderOffcanvasNoEncontrados();
                renderOffcanvasFaltanIngresar();
            } finally {
                ocultarPantallaCargando();
                procesamientoExcelEnCurso = false;
                if (botonProcesar) {
                    botonProcesar.disabled = false;
                    botonProcesar.textContent = "Procesar Excel";
                }
            }
        }

        document.addEventListener("DOMContentLoaded", function() {
            ocultarPantallaCargando();

            const offcanvasEl = document.getElementById("offcanvas_no_encontrados");
            if (offcanvasEl && window.bootstrap && window.bootstrap.Offcanvas) {
                offcanvasNoEncontrados = new bootstrap.Offcanvas(offcanvasEl);
            }

            const offcanvasFaltanEl = document.getElementById("offcanvas_faltan_ingresar");
            if (offcanvasFaltanEl && window.bootstrap && window.bootstrap.Offcanvas) {
                offcanvasFaltanIngresar = new bootstrap.Offcanvas(offcanvasFaltanEl);
            }

            const inputBusquedaGlobal = document.getElementById("buscador_global_tablas");
            if (inputBusquedaGlobal) {
                inputBusquedaGlobal.addEventListener("input", function() {
                    aplicarBusquedaGlobal(this.value);
                });
            }

            const inputArchivoExcel = document.getElementById("archivo_excel");
            if (inputArchivoExcel) {
                inputArchivoExcel.addEventListener("change", function() {
                    if (this.files && this.files[0]) {
                        procesarExcel();
                    }
                });
            }

            const cardNoEncontrados = document.getElementById("card_resumen_no_encontrados");
            if (cardNoEncontrados) {
                cardNoEncontrados.addEventListener("click", function() {
                    abrirOffcanvasNoEncontrados();
                });
                cardNoEncontrados.addEventListener("keydown", function(ev) {
                    if (ev.key === "Enter" || ev.key === " ") {
                        ev.preventDefault();
                        abrirOffcanvasNoEncontrados();
                    }
                });
            }

            const cardFaltanIngresar = document.getElementById("card_resumen_faltan_ingresar");
            if (cardFaltanIngresar) {
                cardFaltanIngresar.addEventListener("click", function() {
                    abrirOffcanvasFaltanIngresar();
                });
                cardFaltanIngresar.addEventListener("keydown", function(ev) {
                    if (ev.key === "Enter" || ev.key === " ") {
                        ev.preventDefault();
                        abrirOffcanvasFaltanIngresar();
                    }
                });
            }

            const btnAgregarTodos = document.getElementById("btn_agregar_todos");
            if (btnAgregarTodos) {
                btnAgregarTodos.addEventListener("click", function() {
                    confirmarAgregarTodos();
                });
            }

            const btnModificarTodos = document.getElementById("btn_modificar_todos");
            if (btnModificarTodos) {
                btnModificarTodos.addEventListener("click", function() {
                    confirmarModificarTodos();
                });
            }

            const checkMarcarTodosAccion = document.getElementById("check_marcar_todos_accion");
            if (checkMarcarTodosAccion) {
                checkMarcarTodosAccion.addEventListener("change", function() {
                    const datasets = obtenerDatasetsComparacionActuales();
                    const clavesSeleccionables = obtenerClavesSeleccionablesAccion(datasets);

                    if (this.checked) {
                        clavesSeleccionables.forEach((clave) => filasSeleccionadasAccion.add(clave));
                    } else {
                        clavesSeleccionables.forEach((clave) => filasSeleccionadasAccion.delete(clave));
                    }

                    renderTablaConsolidada();
                });
            }

            document.addEventListener("click", function(ev) {
                const boton = ev.target.closest(".btn-insertar-funcionario");
                if (boton) {
                    const rut = boton.getAttribute("data-rut") || "";
                    if (!rut || !window.Swal) {
                        return;
                    }
                    abrirModalNuevoFuncionario(rut);
                    return;
                }

                const botonCompararConsolidado = ev.target.closest(".btn-comparar-consolidado");
                if (botonCompararConsolidado) {
                    const accion = botonCompararConsolidado.getAttribute("data-accion") || "";
                    if (accion === "insertar") {
                        const idFuncionario = Number(botonCompararConsolidado.getAttribute("data-id") || "0");
                        const rutFuncionario = botonCompararConsolidado.getAttribute("data-rut") || "";
                        const claveSeleccion = botonCompararConsolidado.getAttribute("data-seleccion") || "";
                        const persona = Array.isArray(datosPersonalesActuales)
                            ? datosPersonalesActuales.find((item) =>
                                (claveSeleccion && String(item?.clave_carga || "") === claveSeleccion) ||
                                Number(item?.id || 0) === idFuncionario ||
                                String(item?.rut || "") === String(rutFuncionario || "")
                            )
                            : null;
                        const nombre = obtenerNombreCompletoPersona(persona || {}) || String(rutFuncionario || "").trim() || "Funcionario";
                        confirmarCargaFuncionario(idFuncionario, rutFuncionario, nombre, claveSeleccion);
                        return;
                    }

                    const clave = botonCompararConsolidado.getAttribute("data-clave") || "";
                    if (clave) {
                        abrirComparacionConsolidada(clave);
                    }
                    return;
                }

                const botonComparar = ev.target.closest(".btn-comparar-carga");
                if (botonComparar) {
                    const tabla = botonComparar.getAttribute("data-tabla") || "";
                    const index = Number(botonComparar.getAttribute("data-index") || "-1");
                    if (tabla && index >= 0) {
                        abrirComparacionRegistro(tabla, index);
                    }
                    return;
                }

                const botonInfoEstado = ev.target.closest(".js-info-estado");
                if (botonInfoEstado) {
                    if (!window.Swal) {
                        return;
                    }

                    const titulo = botonInfoEstado.getAttribute("data-titulo") || "Estado";
                    const texto = botonInfoEstado.getAttribute("data-texto") || "";

                    fireSwal({
                        title: titulo,
                        text: texto,
                        icon: "info",
                        confirmButtonText: "Aceptar"
                    });
                    return;
                }
            });

            document.addEventListener("change", function(ev) {
                const checkboxFila = ev.target.closest(".js-check-fila-accion");
                if (!checkboxFila) {
                    return;
                }

                const clave = checkboxFila.getAttribute("data-clave") || "";
                if (!clave) {
                    return;
                }

                if (checkboxFila.checked) {
                    filasSeleccionadasAccion.add(clave);
                } else {
                    filasSeleccionadasAccion.delete(clave);
                }

                actualizarAccionesMasivas();
            });

            renderOffcanvasNoEncontrados();
            renderOffcanvasFaltanIngresar();
            refrescarTodasLasTablas();
        });
    </script>
</body>
</html>
