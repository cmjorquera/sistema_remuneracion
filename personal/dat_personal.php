<?php
/* personal/dat_personal.php — incluido desde tab.php
   $id, $funcion, $grupo  ya están disponibles en el scope del padre */

require_once __DIR__ . '/../class/persona.php';

$tipo = 'funcionario';
$id   = isset($id)  ? (int)$id  : 0;
$run  = '';

$dat_persona     = new persona($tipo, $id, $run, 'personal');
$dat_persona_dir = new persona($tipo, $id, $run, 'direccion');

$run  = ($dat_persona->run !== '') ? $dat_persona->run : '';
$brun = ($run === '')                ? 'false' : 'true';
$bfna = ($dat_persona->fnacimiento === '') ? 'false' : 'true';
$bfal = ($dat_persona->fallecido === 'no') ? 'false' : 'true';

if (isset($_POST['trun'])) {
    $dat_persona->trun = $_POST['trun'];
}

$per_guardar = $funcion->permiso_usuario('guardar_funcionario');

/* Región y provincia de la dirección */
$region   = 0;
$provincia = 0;
if ($dat_persona_dir->comuna) {
    $dbC = new MySQL('personal', '', '');
    $qC  = $dbC->consulta("SELECT id_region, relacion FROM comuna WHERE id_comuna = " . (int)$dat_persona_dir->comuna . " LIMIT 1");
    if ($dbC->num_rows($qC) > 0) {
        $rowC     = $dbC->fetch_array($qC);
        $region   = (int)$rowC['id_region'];
        $provincia = (int)$rowC['relacion'];
    }
    $dbC->LimpiarConsulta();
    $dbC->CerrarConexion();
}
?>
<script>
var error_rut  = <?= $brun ?>;
var error_fnac = <?= $bfna ?>;
var error_ffal = <?= $bfal ?>;

function valida() {
    var error = '';
    if (valida_texto('nom'))                        error += '\n- Falta nombre';
    if (valida_texto('apa'))                        error += '\n- Falta apellido paterno';
    if (valida_texto('ama'))                        error += '\n- Falta apellido materno';
    if (document.formulario.run.value.length === 0) error += '\n- Falta R.U.N.';
    if (!error_rut)                                 error += '\n- R.U.N. no válido';
    if (!error_fnac)                                error += '\n- Fecha de nacimiento no válida';
    if (error !== '') { alert('Hay errores en el formulario' + error); return false; }
    document.formulario.submit();
    return true;
}

function cargaimagen() {
    var pagina = 'personal/importarfoto.php?run=<?= urlencode($run) ?>&tipo=<?= urlencode($tipo) ?>&id=<?= $id ?>';
    var ws = screen.width, hs = screen.height, wpd = 560, hpd = 180;
    window.open(pagina, 'popDialog',
        'width=' + wpd + ',height=' + hpd +
        ',left=' + (ws-wpd)/2 + ',top=' + (hs-hpd)/2 + ',scrollbars=no');
}
</script>

<div class="personal-shell">
    <section class="personal-hero">
        <div class="personal-eyebrow"><i class="bi bi-person-fill"></i> Personal</div>
        <h1 class="personal-title">
            <?= htmlspecialchars(
                trim($dat_persona->nombre . ' ' . $dat_persona->apaterno . ' ' . $dat_persona->amaterno) ?: 'Datos personales',
                ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'
            ) ?>
        </h1>
    </section>

    <section class="personal-panel">
        <div class="personal-panel__head">
            <h2 class="personal-section-title">Datos personales</h2>
        </div>

        <form action="personal/grabar.php" name="formulario" method="post">
            <div class="personal-form">
                <div class="personal-grid">

                    <div class="personal-field">
                        <label for="nom">Nombre</label>
                        <input type="text" name="nom" id="nom"
                            value="<?= htmlspecialchars($dat_persona->nombre, ENT_QUOTES|ENT_SUBSTITUTE, 'UTF-8') ?>"
                            maxlength="30" tabindex="1" onkeypress="return ingtexto(event,this)">
                    </div>

                    <div class="personal-field">
                        <label for="apa">Apellido Paterno</label>
                        <input type="text" name="apa" id="apa"
                            value="<?= htmlspecialchars($dat_persona->apaterno, ENT_QUOTES|ENT_SUBSTITUTE, 'UTF-8') ?>"
                            maxlength="30" tabindex="2" onkeypress="return ingtexto(event,this)">
                    </div>

                    <div class="personal-field">
                        <label for="ama">Apellido Materno</label>
                        <input type="text" name="ama" id="ama"
                            value="<?= htmlspecialchars($dat_persona->amaterno, ENT_QUOTES|ENT_SUBSTITUTE, 'UTF-8') ?>"
                            maxlength="30" tabindex="3" onkeypress="return ingtexto(event,this)">
                    </div>

                    <div class="personal-field">
                        <label for="run">R.U.T. (Ej: 12345678-9)</label>
                        <input type="text" name="run" id="run"
                            value="<?= htmlspecialchars($run, ENT_QUOTES, 'UTF-8') ?>"
                            maxlength="10" tabindex="4"
                            onkeypress="return ingrun(event,this);"
                            onblur="error_rut=validarun(run.value,trun.value);"
                            onkeyup="this.value=this.value.toUpperCase();">
                        <input type="hidden" name="trun" value="<?= htmlspecialchars((string)$dat_persona->trun, ENT_QUOTES, 'UTF-8') ?>">
                    </div>

                    <div class="personal-field">
                        <label for="sexo">Sexo</label>
                        <select name="sexo" id="sexo" tabindex="5">
                            <?php $funcion->cargalista('sexo', $dat_persona->sexo, 'personal'); ?>
                        </select>
                    </div>

                    <div class="personal-field">
                        <label for="fna">Fecha de Nacimiento</label>
                        <input type="date" name="fna" id="fna"
                            value="<?= htmlspecialchars($funcion->esc_fecha($dat_persona->fnacimiento, 0), ENT_QUOTES, 'UTF-8') ?>"
                            tabindex="6"
                            onblur="error_fnac=validafecha(fna.value)">
                    </div>

                    <div class="personal-field">
                        <label for="nac">Nacionalidad</label>
                        <select name="nac" id="nac" tabindex="7">
                            <?php $funcion->cargalista('nacionalidad', $dat_persona->nacionalidad, 'personal'); ?>
                        </select>
                    </div>

                    <div class="personal-field">
                        <label for="ecivil">Estado Civil</label>
                        <select name="ecivil" id="ecivil" tabindex="8">
                            <?php $funcion->cargalista('ecivil', $dat_persona->ecivil, 'personal'); ?>
                        </select>
                    </div>

                    <div class="personal-field personal-field--wide">
                        <label for="direccion">Dirección</label>
                        <input type="text" name="direccion" id="direccion"
                            value="<?= htmlspecialchars((string)$dat_persona_dir->direccion, ENT_QUOTES, 'UTF-8') ?>"
                            maxlength="50" tabindex="9" onkeypress="return ingtexto(event,this)">
                    </div>

                    <div class="personal-field">
                        <label for="villa_p">Villa/Población</label>
                        <input type="text" name="villa_p" id="villa_p"
                            value="<?= htmlspecialchars((string)$dat_persona_dir->villa_p, ENT_QUOTES, 'UTF-8') ?>"
                            maxlength="35" tabindex="10" onkeypress="return ingtexto(event,this)">
                    </div>

                    <div class="personal-field">
                        <label for="select1">Región</label>
                        <select name="select1" id="select1" tabindex="11">
                            <?php $funcion->esc_select('id_region', 'nom_region', '', 0, $region, 'region', 'personal'); ?>
                        </select>
                    </div>

                    <div class="personal-field">
                        <label for="select2">Provincia</label>
                        <select name="select2" id="select2" tabindex="12">
                            <?php $funcion->esc_select('id_provincia', 'nom_provincia', 'relacion', $region, $provincia, 'provincia', 'personal'); ?>
                        </select>
                    </div>

                    <div class="personal-field">
                        <label for="select3">Comuna</label>
                        <select name="select3" id="select3" tabindex="13">
                            <?php $funcion->esc_select('id_comuna', 'nom_comuna', 'relacion', $provincia, $dat_persona_dir->comuna, 'comuna', 'personal'); ?>
                        </select>
                    </div>

                    <div class="personal-field personal-field--wide">
                        <label for="email">Email Personal</label>
                        <input type="text" name="email" id="email"
                            value="<?= htmlspecialchars((string)$dat_persona_dir->email, ENT_QUOTES, 'UTF-8') ?>"
                            maxlength="50" tabindex="14">
                    </div>

                    <div class="personal-field personal-field--wide">
                        <label for="email_institucional">Email Institucional</label>
                        <input type="text" name="email_institucional" id="email_institucional"
                            value="<?= htmlspecialchars((string)$dat_persona_dir->email_institucional, ENT_QUOTES, 'UTF-8') ?>"
                            maxlength="50" tabindex="15">
                    </div>

                    <div class="personal-field">
                        <label for="telefono01">Teléfono Casa</label>
                        <input type="text" name="telefono01" id="telefono01"
                            value="<?= htmlspecialchars((string)$dat_persona_dir->telefono01, ENT_QUOTES, 'UTF-8') ?>"
                            maxlength="9" tabindex="16" onkeypress="return ingentero(event,this)">
                    </div>

                    <div class="personal-field">
                        <label for="telefono02">Teléfono Oficina</label>
                        <input type="text" name="telefono02" id="telefono02"
                            value="<?= htmlspecialchars((string)$dat_persona_dir->telefono02, ENT_QUOTES, 'UTF-8') ?>"
                            maxlength="9" tabindex="17" onkeypress="return ingentero(event,this)">
                    </div>

                    <div class="personal-field">
                        <label for="celular">Celular</label>
                        <input type="text" name="celular" id="celular"
                            value="<?= htmlspecialchars((string)$dat_persona_dir->celular, ENT_QUOTES, 'UTF-8') ?>"
                            maxlength="9" tabindex="18" onkeypress="return ingentero(event,this)">
                    </div>

                </div><!-- /personal-grid -->

                <aside class="personal-photo-card">
                    <img src="<?= htmlspecialchars($funcion->nomfotopersona($dat_persona->foto, $tipo), ENT_QUOTES, 'UTF-8') ?>"
                         alt="Foto funcionario" id="foto">
                    <?php if ($per_guardar): ?>
                    <br>
                    <a href="#" class="personal-btn mt-2" onclick="cargaimagen(); return false;">
                        <i class="bi bi-camera"></i> Foto
                    </a>
                    <?php endif; ?>
                </aside>

            </div><!-- /personal-form -->

            <?php if ($per_guardar): ?>
            <div class="personal-actions">
                <a href="#" class="personal-btn personal-btn--primary" onclick="valida(); return false;">
                    <i class="bi bi-floppy"></i> Guardar
                </a>
            </div>
            <?php endif; ?>

            <input type="hidden" name="id"   value="<?= $id ?>">
            <input type="hidden" name="tipo" value="<?= htmlspecialchars($tipo, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="area" value="personal">
        </form>
    </section>
</div>
