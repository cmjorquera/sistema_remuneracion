<?php
/* personal/dat_familia.php — incluido desde tab.php
   $id, $funcion disponibles en el scope del padre */

require_once __DIR__ . '/../class/funcionario.php';

$tipo           = 'funcionario';
$id             = isset($id)    ? (int)$id    : 0;
$id_f           = isset($_GET['id_f'])  ? (int)$_GET['id_f']  : -1;
$act            = isset($_GET['act'])   ? $_GET['act']         : '';
$dat_funcionario = new funcionario();
$dat_persona     = new persona($tipo, $id, '', 'personal');

/* ---- Borrar registro ---- */
if ($act === 'sbob' && $id_f > 0) {
    $dbD = new MySQL('personal', '', '');
    $qD  = $dbD->consulta("SELECT * FROM funcionario_familia WHERE id_familia = " . (int)$id_f . " LIMIT 1");
    if ($dbD->num_rows($qD) > 0) {
        $rowD = $dbD->fetch_array($qD);
        $hoy  = date('Y-m-d');
        $hora = date('H:i:s');
        $usuario = htmlspecialchars($_SESSION['usuario'] ?? '', ENT_QUOTES, 'UTF-8');
        $sqlBt  = "INSERT INTO bt_funcionario_familia ";
        $sqlBt .= "(id,id_familia,id_funcionario,rut,sexo,id_parentesco,fnacimiento,nombre,paterno,materno,";
        $sqlBt .= "carga_seguro,fecha_seguro,usuario,fecha,hora,desde) VALUES ";
        $sqlBt .= "(NULL,'" . (int)$rowD['id_familia'] . "','" . (int)$rowD['id_funcionario'] . "','"
               . $dbD->escape($rowD['rut']) . "','" . (int)$rowD['sexo'] . "','"
               . (int)$rowD['id_parentesco'] . "','" . $dbD->escape($rowD['fnacimiento']) . "','"
               . $dbD->escape($rowD['nombre']) . "','" . $dbD->escape($rowD['paterno']) . "','"
               . $dbD->escape($rowD['materno']) . "','" . $dbD->escape($rowD['carga_seguro']) . "','"
               . $dbD->escape($rowD['fecha_seguro']) . "','" . $dbD->escape($usuario) . "','"
               . $hoy . "','" . $hora . "','borrar')";
        $dbD->borrar($sqlBt);
    }
    $dbD->borrar("DELETE FROM funcionario_familia WHERE id_familia = " . (int)$id_f);
    $dbD->LimpiarConsulta();
    $dbD->CerrarConexion();
    $id_f = -1;
    $act  = '';
}

/* ---- Cargar datos ---- */
$dat_funcionario->carga_familia($id, $id_f);
$per_guardar = $funcion->permiso_usuario('guardar_funcionario');

$pare = [1 => 'Conyugue', 2 => 'Hijo(a)'];
$l_sexo = $funcion->carga_array('sexo', 'personal');

$bl_rut  = ($dat_funcionario->editar['rut'] ?? '')   === '' ? 'false' : 'true';
$bl_fnac = ($dat_funcionario->editar['fnacimiento'] ?? '0000-00-00') === '0000-00-00' ? 'false' : 'true';
?>
<script>
var error_rut  = <?= $bl_rut ?>;
var error_fnac = <?= $bl_fnac ?>;

function valida() {
    var error = '';
    if (document.getElementById('rut').value === '')     error_rut  = false;
    if (document.getElementById('fnac').value === '')    error_fnac = false;
    if (!error_fnac) error += '\n- Fecha de nacimiento';
    if (!error_rut)  error += '\n- R.U.T.';
    if (document.getElementById('nombre').value === '')   error += '\n- Falta nombre';
    if (document.getElementById('apaterno').value === '') error += '\n- Falta apellido paterno';
    if (document.getElementById('amaterno').value === '') error += '\n- Falta apellido materno';
    if (error !== '') { alert('Hay errores en el formulario' + error); return false; }
    document.formulario_familia.submit();
    return true;
}

function confirmarBorrar(url) {
    if (confirm('¿Está seguro de que quiere borrar?')) window.location.href = url;
}
</script>

<div class="personal-shell">
    <section class="personal-hero">
        <div class="personal-eyebrow"><i class="bi bi-people-fill"></i> Familia</div>
        <h1 class="personal-title">
            <?= htmlspecialchars(
                trim($dat_persona->nombre . ' ' . $dat_persona->apaterno . ' ' . $dat_persona->amaterno) ?: 'Datos de familia',
                ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'
            ) ?>
        </h1>
    </section>

    <section class="personal-panel">
        <div class="personal-panel__head">
            <h2 class="personal-section-title">Carga Familiar</h2>
        </div>

        <form action="personal/grabar_familia.php" name="formulario_familia" method="post">
            <div class="per-body">
                <div class="personal-grid">

                    <div class="personal-field">
                        <label for="rut">R.U.T.</label>
                        <input type="text" name="rut" id="rut"
                            value="<?= htmlspecialchars($dat_funcionario->editar['rut'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                            maxlength="10"
                            onkeypress="return ingrun(event,this);"
                            onblur="error_rut=validarun(rut.value,1);"
                            onkeyup="this.value=this.value.toUpperCase();">
                    </div>

                    <div class="personal-field">
                        <label for="sexo_f">Sexo</label>
                        <select name="sexo" id="sexo_f">
                            <?php $funcion->cargalista('sexo', $dat_funcionario->editar['sexo'] ?? 1, 'personal'); ?>
                        </select>
                    </div>

                    <div class="personal-field">
                        <label for="fnac">Fecha de Nacimiento</label>
                        <input type="date" name="fnac" id="fnac"
                            value="<?= htmlspecialchars($funcion->esc_fecha($dat_funcionario->editar['fnacimiento'] ?? '', 0), ENT_QUOTES, 'UTF-8') ?>"
                            onblur="error_fnac=validafecha(fnac.value)">
                    </div>

                    <div class="personal-field">
                        <label for="parentesco">Parentesco</label>
                        <select name="parentesco" id="parentesco">
                            <?php if (($dat_funcionario->conyugue['rut'] ?? '') === ''): ?>
                            <option value="1" <?= ($dat_funcionario->editar['id_parentesco'] ?? 0) == 1 ? 'selected' : '' ?>>Conyugue</option>
                            <?php endif; ?>
                            <option value="2" <?= ($dat_funcionario->editar['id_parentesco'] ?? 0) == 2 ? 'selected' : '' ?>>Hijo(a)</option>
                        </select>
                    </div>

                    <div class="personal-field">
                        <label for="nombre">Nombre</label>
                        <input type="text" name="nombre" id="nombre"
                            value="<?= htmlspecialchars($dat_funcionario->editar['nombre'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                            maxlength="40">
                    </div>

                    <div class="personal-field">
                        <label for="apaterno">Ape. Paterno</label>
                        <input type="text" name="apaterno" id="apaterno"
                            value="<?= htmlspecialchars($dat_funcionario->editar['paterno'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                            maxlength="30">
                    </div>

                    <div class="personal-field">
                        <label for="amaterno">Ape. Materno</label>
                        <input type="text" name="amaterno" id="amaterno"
                            value="<?= htmlspecialchars($dat_funcionario->editar['materno'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                            maxlength="30">
                    </div>

                </div>
            </div>

            <?php if ($per_guardar): ?>
            <div class="personal-actions">
                <a href="#" class="personal-btn personal-btn--primary" onclick="valida(); return false;">
                    <i class="bi bi-floppy"></i> Guardar
                </a>
            </div>
            <?php endif; ?>

            <input type="hidden" name="id"   value="<?= $id ?>">
            <input type="hidden" name="tipo" value="<?= htmlspecialchars($tipo, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="id_f" value="<?= $id_f ?>">
        </form>

        <!-- Listado -->
        <div class="per-foot">
            <table class="per-tabla">
                <thead>
                    <tr>
                        <th>#</th>
                        <th></th>
                        <?php if ($per_guardar): ?><th></th><?php endif; ?>
                        <th>Parentesco</th>
                        <th>Sexo</th>
                        <th>F. Nacimiento</th>
                        <th>Nombre</th>
                        <th>Ape. Paterno</th>
                        <th>Ape. Materno</th>
                    </tr>
                </thead>
                <tbody>
<?php
$baseUrl = 'tab.php?grupo=' . urlencode($grupo) . '&activo=' . (int)$activo . '&id=' . $id;
$i = 0;

/* Conyugue */
if (($dat_funcionario->conyugue['rut'] ?? '') !== '') {
    $i++;
    $editUrl   = $baseUrl . '&id_f=' . (int)$dat_funcionario->conyugue['id_familia'];
    $borrarUrl = $baseUrl . '&act=sbob&id_f=' . (int)$dat_funcionario->conyugue['id_familia'];
    echo '<tr>';
    echo '<td>' . $i . '</td>';
    echo '<td><a href="' . htmlspecialchars($editUrl, ENT_QUOTES, 'UTF-8') . '" title="Editar"><i class="bi bi-pencil-square"></i></a></td>';
    if ($per_guardar) echo '<td><a href="#" onclick="confirmarBorrar(\'' . htmlspecialchars($borrarUrl, ENT_QUOTES, 'UTF-8') . '\'); return false;" title="Borrar"><i class="bi bi-trash3"></i></a></td>';
    echo '<td>' . htmlspecialchars($pare[$dat_funcionario->conyugue['id_parentesco']] ?? '', ENT_QUOTES, 'UTF-8') . '</td>';
    echo '<td>' . htmlspecialchars($l_sexo[$dat_funcionario->conyugue['sexo']] ?? '', ENT_QUOTES, 'UTF-8') . '</td>';
    echo '<td>' . htmlspecialchars($funcion->esc_fecha($dat_funcionario->conyugue['fnacimiento'], 0), ENT_QUOTES, 'UTF-8') . '</td>';
    echo '<td>' . htmlspecialchars($dat_funcionario->conyugue['nombre'] ?? '', ENT_QUOTES, 'UTF-8') . '</td>';
    echo '<td>' . htmlspecialchars($dat_funcionario->conyugue['paterno'] ?? '', ENT_QUOTES, 'UTF-8') . '</td>';
    echo '<td>' . htmlspecialchars($dat_funcionario->conyugue['materno'] ?? '', ENT_QUOTES, 'UTF-8') . '</td>';
    echo '</tr>';
}

/* Hijos */
for ($h = 1; $h <= $dat_funcionario->n_hijo; $h++) {
    $i++;
    $editUrl   = $baseUrl . '&id_f=' . (int)$dat_funcionario->hijo[$h]['id_familia'];
    $borrarUrl = $baseUrl . '&act=sbob&id_f=' . (int)$dat_funcionario->hijo[$h]['id_familia'];
    echo '<tr>';
    echo '<td>' . $i . '</td>';
    echo '<td><a href="' . htmlspecialchars($editUrl, ENT_QUOTES, 'UTF-8') . '" title="Editar"><i class="bi bi-pencil-square"></i></a></td>';
    if ($per_guardar) echo '<td><a href="#" onclick="confirmarBorrar(\'' . htmlspecialchars($borrarUrl, ENT_QUOTES, 'UTF-8') . '\'); return false;" title="Borrar"><i class="bi bi-trash3"></i></a></td>';
    echo '<td>' . htmlspecialchars($pare[$dat_funcionario->hijo[$h]['id_parentesco']] ?? '', ENT_QUOTES, 'UTF-8') . '</td>';
    echo '<td>' . htmlspecialchars($l_sexo[$dat_funcionario->hijo[$h]['sexo']] ?? '', ENT_QUOTES, 'UTF-8') . '</td>';
    echo '<td>' . htmlspecialchars($funcion->esc_fecha($dat_funcionario->hijo[$h]['fnacimiento'], 0), ENT_QUOTES, 'UTF-8') . '</td>';
    echo '<td>' . htmlspecialchars($dat_funcionario->hijo[$h]['nombre'] ?? '', ENT_QUOTES, 'UTF-8') . '</td>';
    echo '<td>' . htmlspecialchars($dat_funcionario->hijo[$h]['paterno'] ?? '', ENT_QUOTES, 'UTF-8') . '</td>';
    echo '<td>' . htmlspecialchars($dat_funcionario->hijo[$h]['materno'] ?? '', ENT_QUOTES, 'UTF-8') . '</td>';
    echo '</tr>';
}
if ($i === 0) {
    $cols = $per_guardar ? 9 : 8;
    echo '<tr><td colspan="' . $cols . '" class="per-empty">Sin registros</td></tr>';
}
?>
                </tbody>
            </table>
        </div>
    </section>
</div>
