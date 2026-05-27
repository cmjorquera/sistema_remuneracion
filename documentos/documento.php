<?php
session_start();
require_once '../class/mysql.php';

if (!isset($_SESSION['id_usuario'])) { echo ''; exit; }

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;

function h(mixed $v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

$db  = new MySQL('personal', '', '');
$db->consulta("SET NAMES 'utf8mb4'");

$dato = ['nom_articulo' => '', 'texto' => '', 'bloque' => ''];
$res  = $db->consulta("SELECT id_articulo, nom_articulo, texto, bloque FROM articulo WHERE id_articulo = $id LIMIT 1");
if ($db->num_rows($res) > 0) {
    $row  = $db->fetch_array($res);
    $dato = $row;
}
$db->LimpiarConsulta();

$lista_cc = [];
$res_cc = $db->consulta("SELECT id_ccosto FROM articulo_ccosto WHERE id_articulo = $id");
while ($row = $db->fetch_array($res_cc)) {
    $lista_cc[$row['id_ccosto']] = true;
}
$db->LimpiarConsulta();

$centros = [];
$res_cen = $db->consulta("SELECT id_ccosto, nom_ccosto, nom_corto FROM ccosto ORDER BY id_ccosto");
while ($row = $db->fetch_array($res_cen)) {
    $centros[] = $row;
}
$db->LimpiarConsulta();

$campos = [];
$res_cam = $db->consulta("SELECT id_campo, nom_campo, campo FROM campo ORDER BY orden");
while ($row = $db->fetch_array($res_cam)) {
    $campos[] = $row;
}
$db->LimpiarConsulta();
$db->CerrarConexion();

$titulo = ($id === 0) ? 'Crear Artículo' : 'Modificar Artículo';
$check_todos = (count($lista_cc) === count($centros) && count($centros) > 0) ? ' checked' : '';
?>
<div class="modal-header" style="background:linear-gradient(135deg,#2d3748,#4a5568);color:#fff">
    <h5 class="modal-title fw-bold"><?= h($titulo) ?></h5>
    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
</div>
<div class="modal-body">
    <form id="formulario" name="formulario">
        <input type="hidden" name="id" id="id" value="<?= $id ?>">

        <div class="mb-3">
            <label for="nombre" class="form-label fw-semibold">Nombre</label>
            <input type="text" class="form-control" name="nombre" id="nombre" maxlength="200"
                   value="<?= h($dato['nom_articulo']) ?>">
        </div>

        <div class="mb-3" id="bloque-container">
            <label class="form-label fw-semibold">Ubicación en el contrato</label>
            <div class="d-flex gap-3">
                <?php foreach ([1 => 'Cabecera', 2 => 'Cuerpo', 3 => 'Pie'] as $val => $lbl): ?>
                <div class="form-check">
                    <input class="form-check-input" type="radio" name="orden"
                           id="bloque<?= $val ?>" value="<?= $val ?>"
                           <?= ((int)$dato['bloque'] === $val) ? 'checked' : '' ?>>
                    <label class="form-check-label" for="bloque<?= $val ?>"><?= $lbl ?></label>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label fw-semibold">Centro de costo</label>
            <div id="ccosto-container" class="border rounded p-2">
                <div class="form-check mb-1">
                    <input class="form-check-input" type="checkbox" id="checkTodos"
                           onchange="marcarTodosCC(this)"<?= $check_todos ?>>
                    <label class="form-check-label fw-bold" for="checkTodos">Todos</label>
                </div>
                <div class="row g-1">
                <?php $i = 1; foreach ($centros as $c): $st = str_pad($i, 2, '0', STR_PAD_LEFT); ?>
                    <div class="col-md-2">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox"
                                   name="ccosto<?= $st ?>" id="ccosto<?= $st ?>"
                                   value="<?= h($c['id_ccosto']) ?>"
                                   <?= isset($lista_cc[$c['id_ccosto']]) ? 'checked' : '' ?>>
                            <label class="form-check-label text-nowrap small"
                                   for="ccosto<?= $st ?>"
                                   title="<?= h($c['id_ccosto'].': '.$c['nom_ccosto']) ?>">
                                <?= h($c['id_ccosto'].' '.$c['nom_corto']) ?>
                            </label>
                        </div>
                    </div>
                <?php $i++; endforeach; ?>
                </div>
            </div>
        </div>

        <div class="mb-3">
            <label for="campo" class="form-label fw-semibold">Insertar campo</label>
            <div class="d-flex gap-2">
                <select name="campo" id="campo" class="form-select">
                    <?php foreach ($campos as $cam): ?>
                    <option value="<?= h($cam['campo']) ?>"><?= h($cam['nom_campo'].' ['.$cam['campo'].']') ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="button" class="btn btn-outline-secondary" onclick="insertarCampo()">
                    <i class="bi bi-braces"></i> Insertar
                </button>
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label fw-semibold">Artículo</label>
            <div class="d-flex gap-1 mb-1">
                <button type="button" class="btn btn-sm btn-outline-secondary fw-bold" onclick="formatearTexto('neg')">N</button>
                <button type="button" class="btn btn-sm btn-outline-secondary fst-italic" onclick="formatearTexto('cur')">I</button>
                <button type="button" class="btn btn-sm btn-outline-secondary text-decoration-underline" onclick="formatearTexto('sub')">S</button>
                <button type="button" class="btn btn-sm btn-outline-secondary" onclick="formatearTexto('p')">p</button>
            </div>
            <textarea name="editor" id="editor" class="form-control" rows="8"><?= h($dato['texto']) ?></textarea>
        </div>
    </form>
</div>
<div class="modal-footer d-flex justify-content-end gap-2">
    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
    <button type="button" class="btn-calc-primary" onclick="guardar_articulo(event)">
        <i class="bi bi-floppy-fill"></i> Guardar
    </button>
</div>

<script>
function marcarTodosCC(src) {
    document.querySelectorAll('#ccosto-container input[type="checkbox"][name^="ccosto"]')
        .forEach(cb => cb.checked = src.checked);
}

function insertarCampo() {
    const ed    = document.getElementById('editor');
    const campo = document.getElementById('campo').value;
    const s = ed.selectionStart, e = ed.selectionEnd;
    ed.value = ed.value.substring(0, s) + '[' + campo + ']' + ed.value.substring(e);
    ed.focus();
}

function formatearTexto(tipo) {
    const ed = document.getElementById('editor');
    const s  = ed.selectionStart, e = ed.selectionEnd;
    const sel = ed.value.substring(s, e);
    ed.value = ed.value.substring(0, s) + '<' + tipo + '>' + sel + '</' + tipo + '>' + ed.value.substring(e);
    ed.focus();
}
</script>
