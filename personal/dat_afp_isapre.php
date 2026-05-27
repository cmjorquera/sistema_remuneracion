<?php
/* personal/dat_afp_isapre.php — incluido desde tab.php
   $id, $funcion disponibles en el scope del padre */

require_once __DIR__ . '/../class/datos.php';

$tipo        = 'funcionario';
$id          = isset($id) ? (int)$id : 0;
$dat_persona = new persona($tipo, $id, '', 'personal');
$datos       = new datos();
$dat_datos   = $datos->carga_afp_isapre($id);
$per_guardar = $funcion->permiso_usuario('guardar_funcionario');
?>
<script>
function valida_afp() {
    document.formulario_afp.submit();
    return true;
}
</script>

<div class="personal-shell">
    <section class="personal-hero">
        <div class="personal-eyebrow"><i class="bi bi-shield-fill-check"></i> AFP – Isapre</div>
        <h1 class="personal-title">
            <?= htmlspecialchars(
                trim($dat_persona->nombre . ' ' . $dat_persona->apaterno . ' ' . $dat_persona->amaterno) ?: 'AFP – Isapre',
                ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'
            ) ?>
        </h1>
    </section>

    <section class="personal-panel">
        <div class="personal-panel__head">
            <h2 class="personal-section-title">AFP – Isapre</h2>
        </div>

        <form action="personal/grabar_afp_isapre.php" name="formulario_afp" method="post">
            <div class="per-body">
                <div class="personal-grid">

                    <div class="personal-field">
                        <label for="afp">A.F.P.</label>
                        <select name="afp" id="afp" tabindex="1">
                            <?php $funcion->cargalista('afp', $dat_datos['id_afp'], 'personal'); ?>
                        </select>
                    </div>

                    <div class="personal-field">
                        <label for="isapre">Isapre</label>
                        <select name="isapre" id="isapre" tabindex="2">
                            <?php $funcion->cargalista('isapre', $dat_datos['id_isapre'], 'personal'); ?>
                        </select>
                    </div>

                    <div class="personal-field">
                        <label for="isapre_tipo">Tipo de valor Isapre</label>
                        <select name="isapre_tipo" id="isapre_tipo" tabindex="3">
                            <?php $funcion->cargalista('valor_isapre', $dat_datos['id_valor_isapre'], 'personal'); ?>
                        </select>
                    </div>

                    <div class="personal-field">
                        <label for="isapre_valor">Valor Isapre</label>
                        <input type="text" name="isapre_valor" id="isapre_valor"
                            value="<?= htmlspecialchars((string)$dat_datos['valor_isapre'], ENT_QUOTES, 'UTF-8') ?>"
                            maxlength="10" tabindex="4"
                            onkeypress="return ingdecimal(event)">
                    </div>

                </div>
            </div>

            <?php if ($per_guardar): ?>
            <div class="personal-actions">
                <a href="#" class="personal-btn personal-btn--primary" onclick="valida_afp(); return false;">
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
