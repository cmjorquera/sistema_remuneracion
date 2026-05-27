<?php
/* personal/dat_horario.php — incluido desde tab.php
   $id, $funcion disponibles en el scope del padre */

require_once __DIR__ . '/../class/contrato.php';

$tipo         = 'funcionario';
$id           = isset($id)  ? (int)$id       : 0;
$ano          = isset($_GET['ano']) ? (int)$_GET['ano'] : (int)date('Y');
$dat_persona  = new persona($tipo, $id, '', 'personal');
$dat_contrato = new contrato();
$per_guardar  = $funcion->permiso_usuario('guardar_funcionario');

$horario = $dat_contrato->carga_horario($id, $ano);
$hor_tra = $dat_contrato->carga_horas_trabajo($id, $ano);

function esc_hora_tab(int $dia, int $periodo, string $hor, string $min): void
{
    $st_dia = str_pad($dia,     2, '0', STR_PAD_LEFT);
    $st_per = str_pad($periodo, 2, '0', STR_PAD_LEFT);

    echo '<select name="hor' . $st_dia . $st_per . '" id="hor' . $dia . $periodo . '" class="per-horario-sel"'
       . ' onchange="cambio_hm(\'hor\',' . $dia . ',' . $periodo . ')">' . "\n";
    for ($h = 0; $h <= 23; $h++) {
        $v = str_pad($h, 2, '0', STR_PAD_LEFT);
        echo '<option value="' . $v . '"' . ($v === $hor ? ' selected' : '') . '>' . $v . '</option>' . "\n";
    }
    echo '</select>:' . "\n";

    echo '<select name="min' . $st_dia . $st_per . '" id="min' . $dia . $periodo . '" class="per-horario-sel"'
       . ' onchange="cambio_hm(\'min\',' . $dia . ',' . $periodo . ')">' . "\n";
    for ($m = 0; $m <= 55; $m += 5) {
        $v = str_pad($m, 2, '0', STR_PAD_LEFT);
        echo '<option value="' . $v . '"' . ($v === $min ? ' selected' : '') . '>' . $v . '</option>' . "\n";
    }
    echo '</select>' . "\n";
}
?>
<script>
var valido = false;

function valida_hora() {
    var dia, col, hora = [], total = 0;
    valido = true;
    for (dia = 1; dia <= 7; dia++) {
        hora = [];
        for (col = 1; col <= 4; col++)
            hora[col] = parseInt(document.getElementById('hor' + dia + col).value) * 60
                      + parseInt(document.getElementById('min' + dia + col).value);
        if (hora[1]===0 && hora[2]===0 && hora[3]===0 && hora[4]===0) hora[0] = 0;
        else {
            if (hora[1]!==0 && hora[2]!==0 && hora[3]!==0 && hora[4]!==0) {
                hora[0] = (hora[1]<hora[2] && hora[2]<hora[3] && hora[3]<hora[4])
                    ? (hora[2]-hora[1]) + (hora[4]-hora[3]) : -1;
            } else {
                hora[0] = -1;
                if (hora[1]===0 && hora[2]===0) hora[0] = hora[4]-hora[3];
                if (hora[3]===0 && hora[4]===0) hora[0] = hora[2]-hora[1];
            }
        }
        if (hora[0] < 0) { valido = false; break; }
        total += hora[0];
    }
    document.getElementById('hsemanal').value = hora_dec_a_hhmm(total);
}

function totales() {
    var ht = document.getElementById('hsemanal').value;
    var hl = document.getElementById('hpl_cro').value;
    var ht_d = ht.length===5 ? parseInt(ht.substr(0,2))*60+parseInt(ht.substr(3,2)) : 0;
    var hl_d = hl.length===5 ? parseInt(hl.substr(0,2))*60+parseInt(hl.substr(3,2)) : 0;
    document.getElementById('hpnl_cro').value = hora_dec_a_hhmm(ht_d >= hl_d ? ht_d-hl_d : 0);
}

function hora_dec_a_hhmm(d) {
    var h = Math.trunc(d/60), m = d - h*60;
    return (h<10?'0':'')+h+':'+(m<10?'0':'')+m;
}

function cambio_hm(hm, fil, col) {
    var pmp = document.getElementById(hm+fil+col).value;
    for (var i = fil+1; i <= 5; i++) document.getElementById(hm+i+col).value = pmp;
    valida_hora(); totales();
}

function hpl_acro() {
    var n = parseInt(document.getElementById('hpl_num').value) || 0;
    document.getElementById('hpl_cro').value = hora_dec_a_hhmm(n * 40);
    totales();
}

function valida_hor() {
    valida_hora();
    if (valido) document.getElementById('formulario_horario').submit();
    else alert('Error de horas');
}
</script>

<div class="personal-shell">
    <section class="personal-hero">
        <div class="personal-eyebrow"><i class="bi bi-clock-fill"></i> Horario</div>
        <h1 class="personal-title">
            <?= htmlspecialchars(
                trim($dat_persona->nombre . ' ' . $dat_persona->apaterno . ' ' . $dat_persona->amaterno) ?: 'Horario',
                ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'
            ) ?>
        </h1>
    </section>

    <section class="personal-panel">
        <div class="personal-panel__head">
            <h2 class="personal-section-title">Horario Semanal — <?= $ano ?></h2>
        </div>

        <form action="personal/grabar_horario.php" method="post" id="formulario_horario">
            <input type="hidden" name="id"   value="<?= $id ?>">
            <input type="hidden" name="tipo" value="<?= htmlspecialchars($tipo, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="ano"  value="<?= $ano ?>">

            <div class="per-body per-scroll-x">
                <table class="per-horario-tabla">
                    <thead>
                        <tr>
                            <th>Día</th>
                            <th colspan="2">Mañana</th>
                            <th colspan="2">Tarde</th>
                        </tr>
                    </thead>
                    <tbody>
<?php
for ($dia = 1; $dia <= 7; $dia++) {
    echo '<tr><td class="per-horario-dia">' . htmlspecialchars($funcion->diast[$dia], ENT_QUOTES, 'UTF-8') . '</td>';
    for ($col = 1; $col <= 4; $col++) {
        echo '<td>';
        esc_hora_tab($dia, $col, substr($horario[$dia][$col], 0, 2), substr($horario[$dia][$col], 3, 2));
        echo '</td>';
    }
    echo '</tr>';
}
?>
                    </tbody>
                </table>

                <table class="per-horario-totales">
                    <thead>
                        <tr>
                            <th></th>
                            <th>Horas Pedagógicas</th>
                            <th>Cronológicas</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>Jornada Ordinaria de Trabajo</td>
                            <td></td>
                            <td><input type="text" name="hsemanal" id="hsemanal" class="per-horario-input"
                                value="<?= htmlspecialchars($hor_tra['htotal'], ENT_QUOTES, 'UTF-8') ?>"></td>
                        </tr>
                        <tr>
                            <td>Horas Pedagógicas Lectivas</td>
                            <td><input type="text" name="hpl_num" id="hpl_num" class="per-horario-input"
                                onchange="hpl_acro()"
                                value="<?= htmlspecialchars((string)$hor_tra['hpl_num'], ENT_QUOTES, 'UTF-8') ?>"></td>
                            <td><input type="text" name="hpl_cro" id="hpl_cro" class="per-horario-input"
                                value="<?= htmlspecialchars($hor_tra['hpl_cro'], ENT_QUOTES, 'UTF-8') ?>"></td>
                        </tr>
                        <tr>
                            <td>Horas no Lectivas</td>
                            <td><input type="text" name="hpnl_num" id="hpnl_num" class="per-horario-input"
                                value="<?= htmlspecialchars((string)$hor_tra['hpnl_num'], ENT_QUOTES, 'UTF-8') ?>"></td>
                            <td><input type="text" name="hpnl_cro" id="hpnl_cro" class="per-horario-input"
                                value="<?= htmlspecialchars($hor_tra['hpnl_cro'], ENT_QUOTES, 'UTF-8') ?>"></td>
                        </tr>
                        <tr>
                            <td>Colación</td>
                            <td></td>
                            <td>
                                <select name="colacion" class="per-horario-input">
                                    <option value="0"  <?= $hor_tra['colacion']==0  ? 'selected' : '' ?>>00:00</option>
                                    <option value="30" <?= $hor_tra['colacion']==30 ? 'selected' : '' ?>>00:30</option>
                                    <option value="40" <?= $hor_tra['colacion']==40 ? 'selected' : '' ?>>00:40</option>
                                    <option value="60" <?= $hor_tra['colacion']==60 ? 'selected' : '' ?>>01:00</option>
                                </select>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <?php if ($per_guardar): ?>
            <div class="personal-actions">
                <a href="#" class="personal-btn personal-btn--primary" onclick="valida_hor(); return false;">
                    <i class="bi bi-floppy"></i> Guardar
                </a>
            </div>
            <?php endif; ?>
        </form>
    </section>
</div>
