<?php
/* personal/dat_contrato.php — incluido desde tab.php
   $id, $funcion disponibles en el scope del padre */

require_once __DIR__ . '/../class/contrato.php';

$tipo         = 'funcionario';
$id           = isset($id)  ? (int)$id       : 0;
$ano          = isset($_GET['ano']) ? (int)$_GET['ano'] : (int)date('Y');
$dat_persona  = new persona($tipo, $id, '', 'personal');
$dat_contrato = new contrato();
$per_guardar  = $funcion->permiso_usuario('guardar_funcionario');
$hor_tra      = $dat_contrato->carga_horas_trabajo($id, $ano);

/* ---- Cargar datos de contrato ---- */
$idColegio = isset($_SESSION['id_colegio']) ? (int)$_SESSION['id_colegio'] : 0;
$db  = new MySQL('personal', '', '');
$sql = "SELECT id_funcionario, id_colegio, id_ccosto, id_cargo, fec_ingreso, fec_firma_contrato,
               fec_inicio_contrato, sueldo, articulo_22, bh_planta, id_contrato_tipo,
               fec_fin_contrato, id_contrato_formato, id_contrato_reemplazo, reemplazo, id_contrato
        FROM funcionario_contrato
        WHERE id_funcionario = " . $id . " AND id_colegio = " . $idColegio . " LIMIT 1";
$qC = $db->consulta($sql);

$dato = [
    'id_ccosto'             => 0,   'id_cargo'              => 0,
    'fec_ingreso'           => '',  'fec_firma_contrato'    => '',
    'fec_inicio_contrato'   => '',  'sueldo'                => '0',
    'articulo_22'           => 'no','bh_planta'             => 'no',
    'id_contrato_tipo'      => 0,   'fec_fin_contrato'      => '',
    'id_contrato_formato'   => 0,   'id_contrato_reemplazo' => 0,
    'reemplazo'             => 0,   'id_contrato'           => 0,
    'id_funcionario'        => $id,
];
if ($db->num_rows($qC) > 0) {
    $row = $db->fetch_array($qC);
    foreach (array_keys($dato) as $k) {
        if (isset($row[$k])) $dato[$k] = $row[$k];
    }
}
$db->LimpiarConsulta();

/* Valor hora */
$h  = (int)substr($hor_tra['htotal'], 0, 2);
$m  = (int)substr($hor_tra['htotal'], 3, 2);
$ht = $h + $m / 60;
$valor_hora = ($ht != 0) ? round((float)$dato['sueldo'] / $ht, 0) : 0;

/* Contratos disponibles para el combo (por centro de costo) */
function get_contratos_combo(int $id_func, int $id_col, int $id_contrato_sel): string
{
    $db2   = new MySQL('personal', '', '');
    $sqlCC = "SELECT id_ccosto FROM funcionario_contrato WHERE id_funcionario=$id_func AND id_colegio=$id_col LIMIT 1";
    $rCC   = $db2->consulta($sqlCC);
    if ($db2->num_rows($rCC) === 0) { $db2->CerrarConexion(); return '<option value="">No hay centro de costo asignado</option>'; }
    $rowCC = $db2->fetch_array($rCC);
    $ccosto = (int)$rowCC['id_ccosto'];
    $db2->LimpiarConsulta();

    $sqlC  = "SELECT c.id_contrato, c.nombre_contrato FROM contrato c
              INNER JOIN contrato_ccosto cc ON c.id_contrato = cc.id_contrato
              WHERE cc.id_ccosto = $ccosto AND c.eliminado = 0
              ORDER BY c.nombre_contrato ASC";
    $rC    = $db2->consulta($sqlC);
    $out   = '<option value="">-- Selecciona un contrato --</option>';
    while ($r = $db2->fetch_array($rC)) {
        $sel  = ((int)$r['id_contrato'] === $id_contrato_sel) ? ' selected' : '';
        $out .= '<option value="' . (int)$r['id_contrato'] . '"' . $sel . '>'
              . htmlspecialchars($r['nombre_contrato'], ENT_QUOTES, 'UTF-8') . '</option>';
    }
    $db2->LimpiarConsulta();
    $db2->CerrarConexion();
    return $out;
}

/* Funcionarios para combo reemplazo */
$sqlFun = "SELECT f.id_funcionario, f.nombre, f.ape_paterno, f.ape_materno
           FROM funcionario f
           INNER JOIN funcionario_colegio fc ON f.id_funcionario = fc.id_funcionario
           WHERE fc.id_colegio = $idColegio AND fc.vigente = 'si'
           ORDER BY f.ape_paterno, f.ape_materno, f.nombre";
$qFun   = $db->consulta($sqlFun);
$optFun = '<option value="0">&nbsp;</option>';
while ($r = $db->fetch_array($qFun)) {
    $optFun .= '<option value="' . (int)$r['id_funcionario'] . '">'
             . htmlspecialchars($r['ape_paterno'] . ' ' . $r['ape_materno'] . ' ' . $r['nombre'], ENT_QUOTES, 'UTF-8')
             . '</option>';
}
$db->LimpiarConsulta();
$db->CerrarConexion();
?>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
function cambio_formato() {
    var v = document.getElementById('fcontrato').value;
    var bl = !(v == 2 || v == 3);
    if (bl) {
        document.getElementById('reemplazo').value = 0;
        document.getElementById('treemplazo').value = 0;
    }
    document.getElementById('reemplazo').disabled  = bl;
    document.getElementById('treemplazo').disabled = bl;
}

function cambio_tcontrato() {
    var v = document.getElementById('tcontrato').value;
    document.getElementById('ffin').disabled = (v == 1);
    if (v == 1) document.getElementById('ffin').value = '';
}

function cambio_fecha() {
    document.getElementById('fingreso').value = document.getElementById('finicio').value;
    document.getElementById('ffirma').value   = document.getElementById('finicio').value;
}

function cambio_sueldo() {
    var ht = <?= (float)$ht ?>;
    document.getElementById('valor_hora').value = ht == 0 ? '' : Math.round(parseFloat(document.getElementById('sueldo').value.replace(/\./g,'')) / ht);
    formato_numero('sueldo');
}

function formato_numero(id) {
    document.getElementById(id).value = new Intl.NumberFormat('es-CL').format(
        parseInt(document.getElementById(id).value.replace(/\./g,'')) || 0
    );
}

function numero_txt(id) {
    document.getElementById(id).value = document.getElementById(id).value.replace(/\./g,'');
}

function validar_contrato() {
    var sueldoCole  = document.getElementById('sueldo_cole');
    var sueldo      = document.getElementById('sueldo');
    var ccosto      = document.getElementById('ccosto');
    var obtContrato = document.getElementById('obtenerContrato');
    var idFuncionario = document.getElementById('idFuncionario').value;

    [sueldoCole, sueldo, ccosto, obtContrato].forEach(function(el){ if(el) el.classList.remove('is-invalid'); });

    var errores = [];
    if (!sueldoCole.value.trim()) errores.push('Sueldo Propuesto Colegio');
    if (!sueldo.value.trim())     errores.push('Sueldo Aprobado Seduc');
    if (!ccosto.value || ccosto.value === '0') errores.push('Centro de Costo');
    if (!obtContrato.value || obtContrato.value === '0') errores.push('Formato Contrato');

    if (errores.length > 0) {
        if (!sueldoCole.value.trim()) sueldoCole.classList.add('is-invalid');
        if (!sueldo.value.trim())     sueldo.classList.add('is-invalid');
        if (!ccosto.value || ccosto.value==='0') ccosto.classList.add('is-invalid');
        if (!obtContrato.value || obtContrato.value==='0') obtContrato.classList.add('is-invalid');
        Swal.fire({ icon:'warning', title:'Campos requeridos', html: errores.map(function(e){return '- '+e;}).join('<br>'), confirmButtonColor:'#f39c12' });
        return;
    }

    var formData = new FormData(document.getElementById('formulario_contrato'));
    fetch('personal/grabar_contrato.php', { method:'POST', body:formData })
        .then(function(r){ return r.text(); })
        .then(function(resp) {
            if (resp.trim() === 'ok') {
                Swal.fire({ icon:'success', title:'Contrato guardado', text:'El contrato fue guardado correctamente.', confirmButtonColor:'#28a745' })
                    .then(function(){ window.location.href = 'tab.php?grupo=funcionario&activo=5&id=' + idFuncionario; });
            } else {
                Swal.fire({ icon:'error', title:'Error al guardar', text:resp, confirmButtonColor:'#d33' });
            }
        })
        .catch(function(err){ console.error(err); Swal.fire({ icon:'error', title:'Error inesperado', text:'Problema de conexión.', confirmButtonColor:'#d33' }); });
}

function visualizar_contrato_Vigente() {
    var f = document.getElementById('formulario_contrato');
    f.target = '_blank';
    f.action = 'informes/vista_previa_contrato_persona_vigente.php';
    f.submit();
    f.target = '';
    f.action = '';
}

document.addEventListener('DOMContentLoaded', function() {
    var ccostoSel = document.getElementById('ccosto');
    if (ccostoSel) {
        ccostoSel.addEventListener('change', function() {
            var xhrC = new XMLHttpRequest();
            xhrC.open('POST', 'personal/obtenerContratosPorCcosto.php', true);
            xhrC.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
            xhrC.onload = function() {
                var sel = document.getElementById('obtenerContrato');
                if (xhrC.status === 200) {
                    sel.innerHTML = xhrC.responseText;
                    sel.disabled  = sel.options.length <= 1;
                } else { sel.disabled = true; }
            };
            xhrC.send('id_ccosto=' + encodeURIComponent(this.value));
        });
    }
});
</script>

<div class="personal-shell">
    <section class="personal-hero">
        <div class="personal-eyebrow"><i class="bi bi-file-earmark-text-fill"></i> Contrato</div>
        <h1 class="personal-title">
            <?= htmlspecialchars(
                trim($dat_persona->nombre . ' ' . $dat_persona->apaterno . ' ' . $dat_persona->amaterno) ?: 'Contrato',
                ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'
            ) ?>
        </h1>
    </section>

    <section class="personal-panel">
        <div class="personal-panel__head">
            <h2 class="personal-section-title">Datos de Contrato</h2>
        </div>

        <form name="formulario_contrato" id="formulario_contrato" method="post">
            <div class="per-body">
                <div class="personal-grid">

                    <div class="personal-field">
                        <label for="sueldo_cole">Sueldo Propuesto Colegio</label>
                        <input type="text" name="sueldo_cole" id="sueldo_cole"
                            value="<?= htmlspecialchars((string)$dato['sueldo'], ENT_QUOTES, 'UTF-8') ?>"
                            maxlength="12" tabindex="1"
                            onblur="formato_numero('sueldo_cole')" onfocus="numero_txt('sueldo_cole')">
                    </div>

                    <div class="personal-field">
                        <label for="sueldo">Sueldo Aprobado Seduc</label>
                        <input type="text" name="sueldo" id="sueldo"
                            value="<?= htmlspecialchars((string)$dato['sueldo'], ENT_QUOTES, 'UTF-8') ?>"
                            maxlength="12" tabindex="2"
                            onblur="cambio_sueldo()" onfocus="numero_txt('sueldo')">
                    </div>

                    <div class="personal-field">
                        <label for="h_total">Total Horas Cronológicas</label>
                        <input type="text" name="h_total" id="h_total"
                            value="<?= htmlspecialchars($hor_tra['htotal'], ENT_QUOTES, 'UTF-8') ?>"
                            maxlength="8" tabindex="3">
                    </div>

                    <div class="personal-field">
                        <label for="valor_hora">Valor Hora Cronológica</label>
                        <input type="text" name="valor_hora" id="valor_hora"
                            value="<?= htmlspecialchars((string)$valor_hora, ENT_QUOTES, 'UTF-8') ?>"
                            maxlength="10" tabindex="4"
                            onblur="formato_numero('valor_hora')" onfocus="numero_txt('valor_hora')">
                    </div>

                    <?php
                    $pl = (float)($hor_tra['hpl_num'] ?? 0) + (float)($hor_tra['hpnl_num'] ?? 0);
                    $pv = ($pl > 0) ? round((float)$dato['sueldo'] / $pl, 0) : 0;
                    ?>
                    <div class="personal-field">
                        <label for="h_lectiva">Total Horas Lectiva</label>
                        <input type="text" name="h_lectiva" id="h_lectiva"
                            value="<?= (int)$pl ?>" readonly maxlength="8" tabindex="5">
                    </div>

                    <div class="personal-field">
                        <label for="valor_hora_lec">Valor Hora Lectiva</label>
                        <input type="text" name="valor_hora_lec" id="valor_hora_lec"
                            value="<?= (int)$pv ?>" readonly maxlength="8" tabindex="6">
                    </div>

                    <div class="personal-field">
                        <label for="obtenerContrato">Formato Contrato (por C. Costo)</label>
                        <select name="obtenerContrato" id="obtenerContrato" tabindex="7">
                            <?= get_contratos_combo($id, $idColegio, (int)$dato['id_contrato']) ?>
                        </select>
                    </div>

                    <div class="personal-field">
                        <label for="tcontrato">Tipo de Contrato</label>
                        <select name="tcontrato" id="tcontrato" tabindex="8" onchange="cambio_tcontrato()">
                            <?php $funcion->cargalista('contrato_tipo', $dato['id_contrato_tipo'], 'personal'); ?>
                        </select>
                    </div>

                    <div class="personal-field">
                        <label for="fcontrato">Formato Contrato</label>
                        <select name="fcontrato" id="fcontrato" tabindex="9" onchange="cambio_formato()">
                            <?php $funcion->cargalista('contrato_formato', $dato['id_contrato_formato'], 'personal'); ?>
                        </select>
                    </div>

                    <div class="personal-field per-field-check">
                        <input type="checkbox" name="art22" id="art22" value="si" tabindex="10"
                            <?= $dato['articulo_22'] === 'si' ? 'checked' : '' ?>>
                        <label for="art22">Artículo 22</label>
                    </div>

                    <div class="personal-field">
                        <label for="ccosto">Centro de Costo</label>
                        <select name="ccosto" id="ccosto" tabindex="11">
                            <?php $funcion->cargalista('ccosto', $dato['id_ccosto'], 'personal'); ?>
                        </select>
                    </div>

                    <div class="personal-field">
                        <label for="cargo">Cargo</label>
                        <select name="cargo" id="cargo" tabindex="12">
                            <?php $funcion->cargalista('cargo', $dato['id_cargo'], 'personal'); ?>
                        </select>
                    </div>

                    <div class="personal-field">
                        <label for="finicio">Fecha de Inicio Contrato</label>
                        <input type="date" name="finicio" id="finicio"
                            value="<?= htmlspecialchars($dato['fec_inicio_contrato'] !== '0000-00-00' ? $dato['fec_inicio_contrato'] : '', ENT_QUOTES, 'UTF-8') ?>"
                            onblur="cambio_fecha()" tabindex="13">
                    </div>

                    <div class="personal-field">
                        <label for="ffin">Fecha de Fin Contrato</label>
                        <input type="date" name="ffin" id="ffin"
                            value="<?= htmlspecialchars($dato['fec_fin_contrato'] !== '0000-00-00' ? $dato['fec_fin_contrato'] : '', ENT_QUOTES, 'UTF-8') ?>"
                            tabindex="14">
                    </div>

                    <div class="personal-field">
                        <label for="fingreso">Fecha de Ingreso</label>
                        <input type="date" name="fingreso" id="fingreso"
                            value="<?= htmlspecialchars($dato['fec_ingreso'] !== '0000-00-00' ? $dato['fec_ingreso'] : '', ENT_QUOTES, 'UTF-8') ?>"
                            tabindex="15">
                    </div>

                    <div class="personal-field">
                        <label for="ffirma">Fecha de Firma Contrato</label>
                        <input type="date" name="ffirma" id="ffirma"
                            value="<?= htmlspecialchars($dato['fec_firma_contrato'] !== '0000-00-00' ? $dato['fec_firma_contrato'] : '', ENT_QUOTES, 'UTF-8') ?>"
                            tabindex="16">
                    </div>

                </div>

                <!-- Reemplazo -->
                <div class="per-section-sep">
                    <p class="per-section-label">Contrato de Reemplazo</p>
                    <div class="personal-grid">
                        <div class="personal-field">
                            <label for="treemplazo">Tipo de Reemplazo</label>
                            <select name="treemplazo" id="treemplazo" tabindex="17" disabled>
                                <option value="0">&nbsp;</option>
                                <?php $funcion->cargalista('contrato_reemplazo', $dato['id_contrato_reemplazo'], 'personal'); ?>
                            </select>
                        </div>
                        <div class="personal-field personal-field--wide">
                            <label for="reemplazo">Reemplaza a</label>
                            <select name="reemplazo" id="reemplazo" tabindex="18" disabled>
                                <?= $optFun ?>
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            <?php if ($per_guardar): ?>
            <div class="personal-actions">
                <a href="#" class="personal-btn personal-btn--primary" onclick="validar_contrato(); return false;">
                    <i class="bi bi-floppy"></i> Guardar
                </a>
                <?php if ($dato['id_contrato'] != 0): ?>
                <a href="#" class="personal-btn" onclick="visualizar_contrato_Vigente(); return false;">
                    <i class="bi bi-eye"></i> Visualizar Contrato
                </a>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <input type="hidden" name="id"          value="<?= $id ?>">
            <input type="hidden" name="tipo"        value="<?= htmlspecialchars($tipo, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="idFuncionario" id="idFuncionario" value="<?= (int)$dato['id_funcionario'] ?>">
            <input type="hidden" name="area"        value="personal">
        </form>
    </section>
</div>
