<?php
session_start();

if (!isset($_SESSION['id_usuario'])) {
    echo '<script>top.location.replace("../login.php");</script>';
    exit;
}

require_once '../class/mysql.php';
require_once '../class/funciones.php';

$funcion = new funciones();

$idUsuario       = (int)$_SESSION['id_usuario'];
$idColegioSesion = isset($_SESSION['id_colegio']) ? (int)$_SESSION['id_colegio'] : 0;

$puedeEditarCalculos = $idUsuario > 0;
$puedeCambiarColegio = $puedeEditarCalculos;

$anioSistema = (int)date('Y');
$ano = isset($_GET['anio']) ? (int)$_GET['anio'] : $anioSistema;
if ($ano <= 0) $ano = $anioSistema;

$colegios  = $puedeCambiarColegio ? $funcion->listarColegiosActivos() : [];
$idColegio = isset($_GET['id_colegio']) ? (int)$_GET['id_colegio'] : $idColegioSesion;
if ($idColegio <= 0 && !empty($colegios)) {
    $idColegio = (int)$colegios[0]['id_colegio'];
}

$rawNombreColegio = isset($_SESSION['nom_colegio']) ? $_SESSION['nom_colegio'] : 'Colegio actual';
foreach ($colegios as $c) {
    if ((int)$c['id_colegio'] === $idColegio) { $rawNombreColegio = $c['nombre']; break; }
}
$nombreColegio = htmlspecialchars($rawNombreColegio, ENT_QUOTES, 'UTF-8');

$listaDeptos                  = $funcion->obtenerParametrosHorasNoLectivas($ano, $idColegio);
$listaPerfeccionamientoMartes = $funcion->obtenerCalculoPerfeccionamientoMartes($ano, $idColegio);
$factorPlanificacionAsamblea  = $funcion->obtenerFactorPlanificacionAsamblea($ano);

function obtenerExplicacionesCalculo(): array
{
    $fallback = [
        'planificacion' => [
            'nombre_calculo'   => 'Planificación',
            'tabla_origen'     => 'calculo_planificacion / calculo_factor_planificacion',
            'descripcion_larga'=> 'La planificación corresponde al valor configurado por asignatura/departamento para un colegio y año determinado.',
            'regla_aplicacion' => 'Se utiliza como referencia institucional para completar o calcular horas no lectivas.',
            'advertencia'      => 'Modificar estos valores puede afectar cálculos futuros.',
        ],
        'jefatura' => [
            'nombre_calculo'   => 'Jefatura de Curso',
            'tabla_origen'     => 'calculo_jefatura',
            'descripcion_larga'=> 'La jefatura de curso corresponde al valor base configurado por colegio, año y asignatura/departamento.',
            'regla_aplicacion' => 'Si el docente no es profesor jefe, normalmente la jefatura de curso debe quedar en 0.',
            'advertencia'      => 'Antes de sobrescribir valores manuales, revisa la lógica vigente del módulo.',
        ],
        'tutoria' => [
            'nombre_calculo'   => 'Tutoría',
            'tabla_origen'     => 'calculo_tutoria',
            'descripcion_larga'=> 'El valor se obtiene desde calculo_tutoria.',
            'regla_aplicacion' => 'Se utiliza como referencia institucional para la columna tutoría.',
            'advertencia'      => 'Modificar este valor puede cambiar los valores sugeridos para tutorías futuras.',
        ],
        'asamblea' => [
            'nombre_calculo'   => 'Formación / Asamblea',
            'tabla_origen'     => 'calculo_asamblea',
            'descripcion_larga'=> 'El valor se obtiene desde calculo_asamblea.',
            'regla_aplicacion' => 'Puede influir en la planificación cuando se combina con el factor definido.',
            'advertencia'      => 'Revisar el factor de planificación antes de modificar valores de asamblea.',
        ],
        'perfeccionamiento' => [
            'nombre_calculo'   => 'Perfeccionamiento Martes',
            'tabla_origen'     => 'calculo_perfeccionamiento_martes',
            'descripcion_larga'=> 'El valor se obtiene desde calculo_perfeccionamiento_martes.',
            'regla_aplicacion' => 'Se usa como referencia para horas no lectivas asociadas al perfeccionamiento.',
            'advertencia'      => 'Modificar este valor puede afectar cálculos futuros de horas no lectivas.',
        ],
    ];

    $db = new MySQL('personal', '', '');
    $db->consulta("SET NAMES 'utf8mb4'");
    if (!$db->columnExists('parametro_calculo_explicacion', 'codigo_calculo')) return $fallback;

    $res = $db->consulta("
        SELECT codigo_calculo, nombre_calculo, tabla_origen, descripcion_larga, regla_aplicacion, advertencia
        FROM parametro_calculo_explicacion
        WHERE activo = 1
        ORDER BY orden ASC, nombre_calculo ASC
    ");
    while ($res && ($row = $db->fetch_array($res))) {
        $codigo = trim((string)$row['codigo_calculo']);
        if ($codigo !== '') $fallback[$codigo] = $row;
    }
    return $fallback;
}

$explicacionesCalculo = obtenerExplicacionesCalculo();

function hCalculo(mixed $valor): string {
    return htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8');
}

function renderTablaCalculo(string $idTabla, array $datos, string $campo, string $nameInput, string $tituloColumna, bool $puedeEditar): void
{
    ?>
    <div class="calc-table-card">
        <div class="table-responsive">
            <table id="<?= hCalculo($idTabla) ?>" class="table table-sm table-hover align-middle mb-0 tabla-calculo" style="width:100%">
                <thead style="background:#2d3748;color:#fff">
                    <tr>
                        <th style="width:60px" class="text-center">N°</th>
                        <th>Asignatura / Depto</th>
                        <th style="width:190px" class="text-center">Última actualización</th>
                        <th style="width:160px" class="text-center">Abreviación</th>
                        <th style="width:220px" class="text-center"><?= hCalculo($tituloColumna) ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php $i = 1; foreach ($datos as $dep):
                        $idDep = (int)$dep['id_departamento'];
                        $valor = (isset($dep[$campo]) && $dep[$campo] !== '') ? $dep[$campo] : '0.00';
                    ?>
                        <tr data-id-departamento="<?= $idDep ?>">
                            <td class="text-center text-muted fw-semibold"><?= $i++ ?></td>
                            <td><div class="calc-depto-name"><?= hCalculo($dep['nombre']) ?></div></td>
                            <td class="text-center">
                                <span class="badge-ultima-act"><i class="bi bi-clock-history"></i> <?= date('d/m/Y') ?></span>
                            </td>
                            <td class="text-center">
                                <span class="calc-abbr"><?= hCalculo($dep['nombre_corto'] ?? '') ?></span>
                            </td>
                            <td class="text-center">
                                <input type="text"
                                       class="form-control form-control-sm text-center param-input"
                                       onkeypress="return soloNumerosHoras(event, this)"
                                       name="<?= hCalculo($nameInput) ?>[<?= $idDep ?>]"
                                       value="<?= hCalculo($valor) ?>"
                                       <?= $puedeEditar ? '' : 'readonly' ?>>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php
}

$opcionesAnio = [];
for ($a = $anioSistema - 3; $a <= $anioSistema + 1; $a++) {
    $opcionesAnio[] = ['id' => $a, 'nombre' => (string)$a, 'selected' => ($a === $ano)];
}

$opcionesColegio = [];
if ($puedeCambiarColegio) {
    foreach ($colegios as $c) {
        $opcionesColegio[] = ['id' => (int)$c['id_colegio'], 'nombre' => (string)$c['nombre'], 'selected' => ((int)$c['id_colegio'] === $idColegio)];
    }
} else {
    $opcionesColegio[] = ['id' => $idColegio, 'nombre' => $rawNombreColegio, 'selected' => true];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Cálculos particulares</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css">
<link rel="stylesheet" href="../css/tabla_dt.css?v=<?= filemtime(__DIR__ . '/../css/tabla_dt.css') ?>">
<link rel="stylesheet" href="../css/parametros.css?v=<?= filemtime(__DIR__ . '/../css/parametros.css') ?>">
</head>
<body>
<input type="hidden" id="nombre_colegio" value="<?= $nombreColegio ?>">

<div class="tl-wrap">

    <div class="tl-header">
        <div>
            <div class="tl-header__eyebrow"><i class="bi bi-sliders"></i> Parámetros</div>
            <h1 class="tl-header__title">Cálculos particulares</h1>
            <p class="tl-header__sub">Configura los valores base utilizados para calcular horas docentes por colegio, año y asignatura/departamento.</p>
        </div>
    </div>

    <form id="formParametrosCalculo" method="post" autocomplete="off">
        <input type="hidden" name="anio" id="anio_post" value="<?= (int)$ano ?>">
        <input type="hidden" name="id_colegio" id="id_colegio_post" value="<?= (int)$idColegio ?>">

        <div class="tl-card">
            <div class="px-3 pt-3">
                <ul class="nav nav-tabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#planificacion" type="button" role="tab">
                            <i class="bi bi-calendar-check"></i> Planificación
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#jefatura" type="button" role="tab">
                            <i class="bi bi-person-badge"></i> Jefatura de Curso
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tutoria" type="button" role="tab">
                            <i class="bi bi-people"></i> Tutoría
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#asamblea" type="button" role="tab">
                            <i class="bi bi-megaphone"></i> Formación / Asamblea
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#perfeccionamiento" type="button" role="tab">
                            <i class="bi bi-mortarboard"></i> Perfeccionamiento Martes
                        </button>
                    </li>
                </ul>
            </div>

            <div class="tab-content px-3 pb-3">

                <div class="tab-pane fade show active" id="planificacion" role="tabpanel" tabindex="0">
                    <div class="calc-section-header">
                        <div class="calc-title-row">
                            <h3 class="calc-section-title">Configuración de planificación</h3>
                            <button type="button" class="calc-info-btn" onclick="abrirModalExplicacionCalculo('planificacion')" title="Ver detalle">
                                <i class="bi bi-info-circle"></i>
                            </button>
                        </div>
                        <button type="button" class="calc-section-icon" onclick="abrirModalExplicacionCalculo('planificacion')" title="Ver detalle">
                            <i class="bi bi-calendar-check fs-4 text-secondary"></i>
                        </button>
                    </div>
                    <div class="calc-factor-card" id="factorPlanificacionBox">
                        <span class="calc-factor-icon"><i class="bi bi-percent"></i></span>
                        <div class="flex-grow-1">
                            <div class="form-label mb-1">Factor de planificación</div>
                            <span class="calc-factor-value">Valor actual: <span id="factorPlanificacionActualTexto"><?= hCalculo(number_format((float)$factorPlanificacionAsamblea, 2, '.', '')) ?></span></span>
                            <small class="text-muted d-block mt-1">Se multiplica por el valor de Hora Form. / Asamblea al calcular Planificación.</small>
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-secondary fw-bold"
                                data-bs-toggle="modal" data-bs-target="#modalFactorPlanificacion"
                                <?= $puedeEditarCalculos ? '' : 'disabled' ?>>
                            Editar
                        </button>
                    </div>
                    <?php renderTablaCalculo('tablaPlanificacion', $listaDeptos, 'planificacion', 'planificacion', 'Horas Planificación', $puedeEditarCalculos); ?>
                </div>

                <div class="tab-pane fade" id="jefatura" role="tabpanel" tabindex="0">
                    <div class="calc-section-header">
                        <div class="calc-title-row">
                            <h3 class="calc-section-title">Valores de jefatura de curso</h3>
                            <button type="button" class="calc-info-btn" onclick="abrirModalExplicacionCalculo('jefatura')" title="Ver detalle">
                                <i class="bi bi-info-circle"></i>
                            </button>
                        </div>
                        <span class="calc-section-icon"><i class="bi bi-person-badge fs-4 text-secondary"></i></span>
                    </div>
                    <?php renderTablaCalculo('tablaJefatura', $listaDeptos, 'jefatura', 'jefatura', 'Jefatura de Curso', $puedeEditarCalculos); ?>
                </div>

                <div class="tab-pane fade" id="tutoria" role="tabpanel" tabindex="0">
                    <div class="calc-section-header">
                        <div class="calc-title-row">
                            <h3 class="calc-section-title">Valores de tutoría</h3>
                            <button type="button" class="calc-info-btn" onclick="abrirModalExplicacionCalculo('tutoria')" title="Ver detalle">
                                <i class="bi bi-info-circle"></i>
                            </button>
                        </div>
                        <span class="calc-section-icon"><i class="bi bi-people fs-4 text-secondary"></i></span>
                    </div>
                    <?php renderTablaCalculo('tablaTutoria', $listaDeptos, 'tutoria', 'tutoria', 'Tutoría', $puedeEditarCalculos); ?>
                </div>

                <div class="tab-pane fade" id="asamblea" role="tabpanel" tabindex="0">
                    <div class="calc-section-header">
                        <div class="calc-title-row">
                            <h3 class="calc-section-title">Formación / Asamblea</h3>
                            <button type="button" class="calc-info-btn" onclick="abrirModalExplicacionCalculo('asamblea')" title="Ver detalle">
                                <i class="bi bi-info-circle"></i>
                            </button>
                        </div>
                        <span class="calc-section-icon"><i class="bi bi-megaphone fs-4 text-secondary"></i></span>
                    </div>
                    <?php renderTablaCalculo('tablaAsamblea', $listaDeptos, 'asamblea', 'asamblea', 'Horas Formación Asamblea', $puedeEditarCalculos); ?>
                </div>

                <div class="tab-pane fade" id="perfeccionamiento" role="tabpanel" tabindex="0">
                    <div class="calc-section-header">
                        <div class="calc-title-row">
                            <h3 class="calc-section-title">Perfeccionamiento martes</h3>
                            <button type="button" class="calc-info-btn" onclick="abrirModalExplicacionCalculo('perfeccionamiento')" title="Ver detalle">
                                <i class="bi bi-info-circle"></i>
                            </button>
                        </div>
                        <span class="calc-section-icon"><i class="bi bi-mortarboard fs-4 text-secondary"></i></span>
                    </div>
                    <?php renderTablaCalculo('tablaPerfeccionamiento', $listaPerfeccionamientoMartes, 'perfeccionamiento_martes', 'perfeccionamiento_martes', 'Perfeccionamiento Martes', $puedeEditarCalculos); ?>
                </div>

            </div>
        </div>

        <div class="calc-save-bar">
            <button type="button" id="btnGuardar" onclick="guardarCalculos()" class="btn-calc-primary"
                    <?= $puedeEditarCalculos ? '' : 'disabled' ?>>
                <i class="bi bi-floppy-fill"></i> Guardar cambios
            </button>
        </div>
    </form>

</div>

<!-- Modal factor planificación -->
<div class="modal fade" id="modalFactorPlanificacion" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Factor de planificación</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="text-muted mb-3">Este factor se multiplica por el valor de Hora Form. / Asamblea para calcular la planificación.</p>
                <div class="mb-3">
                    <span class="calc-factor-value">Valor actual: <span id="factorPlanificacionModalTexto"><?= hCalculo(number_format((float)$factorPlanificacionAsamblea, 2, '.', '')) ?></span></span>
                </div>
                <div class="mb-3">
                    <label for="factor_planificacion_asamblea" class="form-label fw-semibold">Nuevo valor</label>
                    <input type="text" id="factor_planificacion_asamblea" name="factor_planificacion_asamblea"
                           class="form-control"
                           onkeypress="return soloNumerosHoras(event, this)"
                           value="<?= hCalculo(number_format((float)$factorPlanificacionAsamblea, 2, '.', '')) ?>"
                           <?= $puedeEditarCalculos ? '' : 'readonly' ?>>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn-calc-primary" onclick="guardarFactorPlanificacion()"
                        <?= $puedeEditarCalculos ? '' : 'disabled' ?>>
                    <i class="bi bi-check2-circle"></i> Guardar factor
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal explicación cálculo -->
<div class="modal fade" id="modalExplicacionCalculo" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="modalExplicacionCalculoTitulo">Detalle del cálculo</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="modalExplicacionCalculoBody"></div>
            <div class="modal-footer">
                <button type="button" class="btn-calc-primary" data-bs-dismiss="modal">Entendido</button>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
const OPCIONES_ANIO_CALCULO    = <?= json_encode($opcionesAnio,          JSON_UNESCAPED_UNICODE) ?>;
const OPCIONES_COLEGIO_CALCULO = <?= json_encode($opcionesColegio,        JSON_UNESCAPED_UNICODE) ?>;
const EXPLICACIONES_CALCULO    = <?= json_encode($explicacionesCalculo,   JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
const PUEDE_CAMBIAR_COLEGIO    = <?= $puedeCambiarColegio ? 'true' : 'false' ?>;
let factorPlanificacionActual  = '<?= hCalculo(number_format((float)$factorPlanificacionAsamblea, 2, '.', '')) ?>';

const idiomaDT = {
    sProcessing:"Procesando...", sLengthMenu:"Mostrar _MENU_ registros", sZeroRecords:"No se encontraron resultados",
    sEmptyTable:"Ningún dato disponible", sInfo:"Mostrando _START_ a _END_ de _TOTAL_ registros",
    sInfoEmpty:"Mostrando 0 a 0 de 0 registros", sInfoFiltered:"(filtrado de _MAX_ registros totales)",
    sSearch:"Buscar:", oPaginate:{ sFirst:"Primero", sLast:"Último", sNext:"Siguiente", sPrevious:"Anterior" }
};

function textoSeguroCalculo(v) { return $('<div>').text(v || '').html(); }

function bloqueModalCalculo(titulo, valor) {
    if (!valor) return '';
    return '<div class="mb-3">' +
        '<div class="calc-modal-label">' + textoSeguroCalculo(titulo) + '</div>' +
        '<div class="calc-modal-box">'   + textoSeguroCalculo(valor)  + '</div>' +
        '</div>';
}

function abrirModalExplicacionCalculo(codigo) {
    const datos = EXPLICACIONES_CALCULO[codigo];
    if (!datos) return;
    $('#modalExplicacionCalculoTitulo').text(datos.nombre_calculo || 'Detalle del cálculo');
    $('#modalExplicacionCalculoBody').html(
        bloqueModalCalculo('Tabla origen',         datos.tabla_origen) +
        bloqueModalCalculo('Descripción',          datos.descripcion_larga || datos.descripcion_corta) +
        bloqueModalCalculo('Regla de aplicación',  datos.regla_aplicacion) +
        bloqueModalCalculo('Advertencia',          datos.advertencia)
    );
    bootstrap.Modal.getOrCreateInstance(document.getElementById('modalExplicacionCalculo')).show();
}

function soloNumerosHoras(e, input) {
    const allow = ['Backspace','Delete','ArrowLeft','ArrowRight','Tab','Home','End'];
    if (allow.includes(e.key)) return true;
    if (!/[0-9.]/.test(e.key)) { e.preventDefault(); hacerZumbido(input); return false; }
    const nuevoValor = input.value.slice(0, input.selectionStart) + e.key + input.value.slice(input.selectionEnd);
    if (!/^(?:[0-9]{0,2})(?:\.[0-9]{0,2})?$/.test(nuevoValor)) { e.preventDefault(); hacerZumbido(input); return false; }
    return true;
}

function hacerZumbido(input) {
    input.classList.remove('zumbido');
    void input.offsetWidth;
    input.classList.add('zumbido');
}

function obtenerTodosLosInputsParametros() {
    var $inputs = $('.param-input');
    if ($.fn.dataTable) {
        $('.tabla-calculo').each(function () {
            if ($.fn.DataTable.isDataTable(this)) {
                $inputs = $inputs.add($($(this).DataTable().rows().nodes()).find('.param-input'));
            }
        });
    }
    return $inputs;
}

function sincronizarInputsDataTables($form) {
    $form.find('.dt-hidden-param').remove();
    if (!$.fn.dataTable) return;
    $('.tabla-calculo').each(function () {
        if ($.fn.DataTable.isDataTable(this)) {
            $($(this).DataTable().rows().nodes()).find('.param-input').each(function () {
                if (document.body.contains(this)) return;
                $('<input>', { type:'hidden', class:'dt-hidden-param', name:this.name, value:this.value }).appendTo($form);
            });
        }
    });
}

function aplicarFiltrosCalculo() {
    const url = new URL(window.location.href);
    url.searchParams.set('anio',       $('.calc-filter-anio').first().val()    || $('#anio_post').val());
    url.searchParams.set('id_colegio', $('.calc-filter-colegio').first().val() || $('#id_colegio_post').val());
    window.location.href = url.toString();
}

function crearOpcionesFiltro(lista) {
    return lista.map(function (o) {
        return '<option value="' + Number(o.id) + '"' + (o.selected ? ' selected' : '') + '>' + $('<div>').text(o.nombre).html() + '</option>';
    }).join('');
}

function insertarFiltrosEnDataTable(selector) {
    const $wrapper     = $(selector).closest('.dataTables_wrapper');
    const $filterCol   = $wrapper.children('.row').first().children('div').last();
    if (!$filterCol.length || $filterCol.find('.calc-inline-filters').length) return;
    const colDisabled  = PUEDE_CAMBIAR_COLEGIO ? '' : ' disabled';
    $filterCol.prepend(
        '<div class="calc-inline-filters">' +
            '<div class="calc-inline-filter"><label>Año</label>' +
                '<select class="form-select form-select-sm calc-filter-anio">' + crearOpcionesFiltro(OPCIONES_ANIO_CALCULO) + '</select></div>' +
            '<div class="calc-inline-filter calc-inline-filter--colegio"><label>Colegio</label>' +
                '<select class="form-select form-select-sm calc-filter-colegio"' + colDisabled + '>' + crearOpcionesFiltro(OPCIONES_COLEGIO_CALCULO) + '</select></div>' +
        '</div>'
    );
}

$(document).ready(function () {
    const tablasCalculo = ['#tablaPlanificacion','#tablaJefatura','#tablaTutoria','#tablaAsamblea','#tablaPerfeccionamiento'];

    tablasCalculo.forEach(function (sel) {
        $(sel).DataTable({ language: idiomaDT, dom: 'lfrtip', pageLength: 10, scrollX: true, columnDefs: [{ targets: [2, 4], orderable: false }] });
        insertarFiltrosEnDataTable(sel);
    });

    $('button[data-bs-toggle="tab"]').on('shown.bs.tab', function () {
        $.fn.dataTable.tables({ visible: true, api: true }).columns.adjust();
    });

    $(document).on('change', '.calc-filter-anio, .calc-filter-colegio', aplicarFiltrosCalculo);

    $('.tabla-calculo tbody').on('click', 'td', function () {
        $(this).closest('tr').toggleClass('fila-seleccionada');
    });

    $(document).on('input', '.param-input', function () {
        $(this).closest('tr').addClass('fila-modificada');
        if ($(this).attr('id') === 'factor_planificacion_asamblea') $(this).addClass('factor-modificado');
    });
});

function guardarFactorPlanificacion() {
    const $input         = $('#factor_planificacion_asamblea');
    const valorNuevoRaw  = $.trim($input.val()).replace(',', '.');
    const valorAnterior  = Number(factorPlanificacionActual).toFixed(2);
    const numNuevo       = Number(valorNuevoRaw);
    $input.removeClass('is-invalid');

    if (valorNuevoRaw === '' || Number.isNaN(numNuevo) || numNuevo < 0) {
        $input.addClass('is-invalid');
        Swal.fire({ title:'Valor inválido', html:'Ingresa un factor numérico válido.', icon:'warning', confirmButtonColor:'#2d3748' });
        return;
    }

    const valorNuevo = numNuevo.toFixed(2);
    Swal.fire({
        title: '¿Cambiar factor de planificación?',
        html:  '<div class="text-start"><p>Se cambiará el factor de <b>' + valorAnterior + '</b> a <b>' + valorNuevo + '</b>.</p>' +
               '<p class="mb-0 text-danger fw-bold">Este cambio puede afectar los cálculos de horas vigentes.</p></div>',
        icon: 'warning', showCancelButton: true,
        confirmButtonText: 'Sí, cambiar', cancelButtonText: 'Cancelar',
        reverseButtons: true, confirmButtonColor: '#2d3748', cancelButtonColor: '#64748b'
    }).then(function (r) {
        if (!r.isConfirmed) return;
        $.ajax({
            url: 'ajax/guardar_factor_planificacion.php', type: 'POST', dataType: 'json',
            data: {
                factor_planificacion_asamblea: valorNuevo,
                anio:       $('.calc-filter-anio').first().val()    || $('#anio_post').val(),
                id_colegio: $('.calc-filter-colegio').first().val() || $('#id_colegio_post').val()
            },
            success: function (resp) {
                if (!resp.ok) { Swal.fire({ title:'Error al guardar', html: resp.mensaje || 'No fue posible actualizar el factor.', icon:'error', confirmButtonColor:'#2d3748' }); return; }
                const confirmado = resp.valor_nuevo ? Number(resp.valor_nuevo).toFixed(2) : valorNuevo;
                factorPlanificacionActual = confirmado;
                $('#factorPlanificacionActualTexto, #factorPlanificacionModalTexto').text(confirmado);
                $input.val(confirmado).removeClass('factor-modificado is-invalid');
                const m = bootstrap.Modal.getInstance(document.getElementById('modalFactorPlanificacion'));
                if (m) m.hide();
                Swal.fire({ title:'Factor actualizado', html: resp.mensaje || 'Factor actualizado correctamente.', icon:'success', timer:2400, timerProgressBar:true, showConfirmButton:false });
            },
            error: function () { Swal.fire({ title:'Error de conexión', html:'No se pudo conectar con el servidor.', icon:'error', confirmButtonColor:'#2d3748' }); }
        });
    });
}

function guardarCalculos() {
    var $form    = $('#formParametrosCalculo');
    var hayError = false;

    $('#anio_post').val($('.calc-filter-anio').first().val()    || $('#anio_post').val());
    $('#id_colegio_post').val($('.calc-filter-colegio').first().val() || $('#id_colegio_post').val());
    $('.param-input').removeClass('is-invalid');

    obtenerTodosLosInputsParametros().each(function () {
        if ($.trim($(this).val()) === '') { $(this).addClass('is-invalid'); hayError = true; }
    });

    if (hayError) {
        Swal.fire({ title:'Campos incompletos', html:'Hay <b>campos vacíos</b> en las tablas.<br>Complétalos antes de guardar.', icon:'warning', confirmButtonColor:'#2d3748' });
        return;
    }

    Swal.fire({
        title: '¿Guardar cambios?',
        html:  '<div class="text-start"><p class="mb-2">Se guardarán los cálculos particulares.</p>' +
               '<table class="table table-sm mb-0"><tbody>' +
               '<tr><th style="width:150px">Colegio</th><td>' + ($('#nombre_colegio').val() || 'Colegio actual') + '</td></tr>' +
               '<tr><th>Año</th><td>' + ($('.calc-filter-anio').first().val() || $('#anio_post').val()) + '</td></tr>' +
               '<tr><th>Filas modificadas</th><td>' + $('.fila-modificada').filter('tr').length + '</td></tr>' +
               '</tbody></table></div>',
        icon: 'question', showCancelButton: true,
        confirmButtonText: 'Sí, guardar', cancelButtonText: 'Cancelar',
        reverseButtons: true, confirmButtonColor: '#2d3748', cancelButtonColor: '#64748b'
    }).then(function (r) {
        if (!r.isConfirmed) return;
        sincronizarInputsDataTables($form);
        $.ajax({
            url: 'guardarCalculos.php', type: 'POST', data: $form.serialize(), dataType: 'json',
            success: function (resp) {
                if (resp.ok) {
                    Swal.fire({ title:'Guardado correcto', html: resp.mensaje || 'Los cálculos se guardaron correctamente.', icon:'success', timer:3000, timerProgressBar:true, showConfirmButton:false });
                    $('.fila-modificada').removeClass('fila-modificada');
                } else {
                    Swal.fire({ title:'Error al guardar', html: resp.mensaje || 'Ocurrió un problema al guardar.', icon:'error', confirmButtonColor:'#2d3748' });
                }
            },
            error: function () { Swal.fire({ title:'Error de conexión', html:'No se pudo conectar con el servidor.', icon:'error', confirmButtonColor:'#2d3748' }); }
        });
    });
}

document.addEventListener('blur', function (e) {
    if (e.target.classList && e.target.classList.contains('zumbido')) e.target.classList.remove('zumbido');
}, true);
</script>
</body>
</html>
