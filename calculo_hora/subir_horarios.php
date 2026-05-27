<?php
require_once __DIR__ . '/config.php';
if (!isset($_SESSION['id_usuario'])) {
    echo '<script>top.location.replace("../login.php");</script>';
    exit;
}

$defaultColegioId = calculoHoraDefaultColegioId();
$isSuperAdmin     = calculoHoraIsSuperAdmin();
$anoActual        = (int)date('Y');

$colegios = [];
$ccostos  = [];
$cargos   = [];

try {
    $db = calculoHoraDb();
    $colegios = calculoHoraFetchAll($db->consulta("SELECT id_colegio, nom_colegio FROM colegio ORDER BY nom_colegio"));
    $ccostos  = calculoHoraFetchAll($db->consulta("SELECT id_ccosto, nom_ccosto, nom_corto FROM ccosto WHERE id_ccosto NOT IN (2817, 9900, 9901) ORDER BY id_ccosto"));
    $cargos   = calculoHoraFetchAll($db->consulta("SELECT id_cargo, nom_cargo FROM cargo ORDER BY nom_cargo"));
} catch (Exception $e) { /* seguimos sin catálogos */ }
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Carga Masiva de Horarios</title>
    <link rel="stylesheet" href="../css/bootstrap.min.css?v=<?= filemtime(__DIR__ . '/../css/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="../css/font-awesome.min.css?v=<?= filemtime(__DIR__ . '/../css/font-awesome.min.css') ?>">
    <link rel="stylesheet" href="../css/tabla.css?v=<?= filemtime(__DIR__ . '/../css/tabla.css') ?>">
    <link rel="stylesheet" href="../css/calculo_hora.css?v=<?= filemtime(__DIR__ . '/../css/calculo_hora.css') ?>">
</head>
<body>
<div class="ch-page">
<main class="ch-layout">

    <!-- Hero -->
    <section class="ch-hero">
        <div class="ch-hero__eyebrow">
            <a href="index.php" class="ch-back-link"><i class="bi bi-arrow-left"></i> Volver</a>
            <span class="ch-sep">·</span>
            <i class="bi bi-upload"></i> Carga masiva
        </div>
        <h1 class="ch-hero__title">Carga Masiva de Horarios</h1>
        <div class="ch-hero__chips">
            <span class="ch-chip">Formato Excel (.xlsx / .xls)</span>
            <span class="ch-chip">Inserción y actualización automática</span>
            <span class="ch-chip">Detalle de errores por fila</span>
        </div>
    </section>

    <!-- Indicador de pasos -->
    <div class="ch-upload-steps" id="uploadSteps">
        <div class="ch-step ch-step--active" id="stepInd1">
            <span class="ch-step__num">1</span>
            <span class="ch-step__label">Descarga plantilla</span>
        </div>
        <div class="ch-step-sep"></div>
        <div class="ch-step" id="stepInd2">
            <span class="ch-step__num">2</span>
            <span class="ch-step__label">Sube el archivo</span>
        </div>
        <div class="ch-step-sep"></div>
        <div class="ch-step" id="stepInd3">
            <span class="ch-step__num">3</span>
            <span class="ch-step__label">Confirma la carga</span>
        </div>
        <div class="ch-step-sep"></div>
        <div class="ch-step" id="stepInd4">
            <span class="ch-step__num">4</span>
            <span class="ch-step__label">Resultado</span>
        </div>
    </div>

    <!-- PASO 1: Plantilla -->
    <section class="ch-card" id="cardPlantilla">
        <div class="ch-card__header">
            <div>
                <h2>Paso 1 — Descarga la plantilla</h2>
                <p>Usa esta plantilla de Excel para preparar el archivo. Cada fila es un funcionario.</p>
            </div>
        </div>
        <div class="ch-card__body">
            <div class="ch-plantilla-info">
                <div class="ch-plantilla-cols">
                    <div class="ch-cols-group">
                        <div class="ch-cols-group__title">Datos del funcionario</div>
                        <code>RUN &nbsp;·&nbsp; Nombre &nbsp;·&nbsp; Apellido Paterno &nbsp;·&nbsp; Apellido Materno &nbsp;·&nbsp; ID Centro Costo &nbsp;·&nbsp; ID Cargo</code>
                    </div>
                    <div class="ch-cols-group">
                        <div class="ch-cols-group__title">Horarios — Lunes a Viernes (HH:MM, vacío si no trabaja ese bloque)</div>
                        <code>
                            lun_m_ini · lun_m_fin · lun_t_ini · lun_t_fin<br>
                            mar_m_ini · mar_m_fin · mar_t_ini · mar_t_fin<br>
                            mie_m_ini · mie_m_fin · mie_t_ini · mie_t_fin<br>
                            jue_m_ini · jue_m_fin · jue_t_ini · jue_t_fin<br>
                            vie_m_ini · vie_m_fin · vie_t_ini · vie_t_fin
                        </code>
                    </div>
                    <div class="ch-cols-group">
                        <div class="ch-cols-group__title">Otros</div>
                        <code>observacion</code>
                    </div>
                </div>
                <div class="ch-plantilla-notes">
                    <p><i class="bi bi-info-circle"></i> &nbsp;<strong>Horas:</strong> formato HH:MM (ej: 08:00, 13:30). Dejar vacío si el bloque no aplica.</p>
                    <p><i class="bi bi-info-circle"></i> &nbsp;<strong>RUN nuevo:</strong> si el RUN no existe en el sistema se creará automáticamente con los datos de la fila.</p>
                    <p><i class="bi bi-info-circle"></i> &nbsp;<strong>ID Centro Costo:</strong> si se deja vacío se usará 2811 (docente) por defecto.</p>
                </div>
                <button type="button" class="ch-btn ch-btn--primary" id="btnDescargaPlantilla" style="align-self:flex-start">
                    <i class="bi bi-file-earmark-excel"></i> Descargar plantilla Excel
                </button>
            </div>
        </div>
    </section>

    <!-- PASO 2: Subida -->
    <section class="ch-card" id="cardSubida">
        <div class="ch-card__header">
            <div>
                <h2>Paso 2 — Sube el archivo</h2>
                <p>Selecciona el Excel con los horarios ya completados.</p>
            </div>
        </div>
        <div class="ch-card__body">
            <div class="ch-upload-zone" id="uploadZone">
                <i class="bi bi-cloud-upload"></i>
                <p>Arrastra el archivo aquí o <label for="fileInput" class="ch-upload-link">selecciona uno</label></p>
                <p>Formatos permitidos: .xlsx &nbsp;·&nbsp; .xls</p>
                <input type="file" id="fileInput" accept=".xlsx,.xls" style="display:none">
            </div>
            <div class="ch-file-info" id="fileInfo" style="display:none">
                <i class="bi bi-file-earmark-excel"></i>
                <span id="fileInfoName"></span>
                <button type="button" class="ch-btn ch-btn--ghost ch-btn--sm" id="btnQuitarArchivo">
                    <i class="bi bi-x"></i> Quitar
                </button>
            </div>
            <div class="ch-parse-progress" id="parseProgress" style="display:none">
                <div class="ch-spinner"></div>
                <span>Leyendo archivo…</span>
            </div>
            <div class="ch-alert ch-alert--error" id="parseError" style="display:none;margin-top:10px"></div>
        </div>
    </section>

    <!-- PASO 3: Vista previa + opciones de importación -->
    <section class="ch-card" id="cardPreview" style="display:none">
        <div class="ch-card__header ch-card__header--toolbar">
            <div>
                <h2>Paso 3 — Confirma la carga</h2>
                <p id="previewResumenTexto"></p>
            </div>
            <div class="ch-toolbar">
                <?php if ($isSuperAdmin): ?>
                <label class="ch-filter-select">
                    <span>Colegio</span>
                    <select id="selColegioImport">
                        <?php foreach ($colegios as $c): ?>
                        <option value="<?= (int)$c['id_colegio'] ?>"
                            <?= $defaultColegioId === (int)$c['id_colegio'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($c['nom_colegio']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <?php else: ?>
                <input type="hidden" id="selColegioImport" value="<?= (int)$defaultColegioId ?>">
                <?php endif; ?>

                <label class="ch-filter-select">
                    <span>Año</span>
                    <select id="selAnoImport">
                        <?php for ($y = $anoActual + 1; $y >= 2020; $y--): ?>
                        <option value="<?= $y ?>"<?= $y === $anoActual ? ' selected' : '' ?>><?= $y ?></option>
                        <?php endfor; ?>
                    </select>
                </label>

                <button type="button" class="ch-btn ch-btn--primary" id="btnConfirmar">
                    <i class="bi bi-check-circle"></i> Importar ahora
                </button>
            </div>
        </div>
        <div class="ch-card__body ch-card__body--no-pad">
            <div class="ch-table-responsive">
                <table class="ch-employee-table" id="previewTable">
                    <thead id="previewThead"></thead>
                    <tbody id="previewTbody"></tbody>
                </table>
            </div>
        </div>
    </section>

    <!-- PASO 4: Resultado -->
    <section class="ch-card" id="cardResultado" style="display:none">
        <div class="ch-card__header">
            <div>
                <h2>Resultado de la importación</h2>
            </div>
        </div>
        <div class="ch-card__body">
            <div class="ch-result-counters" id="resultCounters"></div>

            <div id="blockErrores" style="display:none">
                <p class="ch-result-errors-title"><i class="bi bi-exclamation-triangle text-warning"></i> Detalle de errores</p>
                <div class="ch-table-responsive">
                    <table class="ch-employee-table">
                        <thead>
                            <tr>
                                <th>Fila</th>
                                <th>RUN</th>
                                <th>Error</th>
                            </tr>
                        </thead>
                        <tbody id="errorTbody"></tbody>
                    </table>
                </div>
            </div>

            <div class="ch-result-actions">
                <a href="subir_horarios.php" class="ch-btn ch-btn--ghost">
                    <i class="bi bi-arrow-counterclockwise"></i> Nueva importación
                </a>
                <a href="index.php" class="ch-btn ch-btn--primary">
                    <i class="bi bi-list-ul"></i> Ver listado
                </a>
            </div>
        </div>
    </section>

</main>
</div>

<div class="offcanvas offcanvas-end ch-editor-offcanvas" tabindex="-1" id="cmHorarioOffcanvas" aria-labelledby="cmHorarioOffcanvasLabel">
    <div class="offcanvas-header">
        <div>
            <div class="ch-offcanvas-kicker">Carga masiva</div>
            <h5 class="offcanvas-title" id="cmHorarioOffcanvasLabel">Horario semanal</h5>
            <div class="ch-offcanvas-subtitle" id="cmHorarioOffcanvasSubtitle">Lunes a viernes</div>
        </div>
        <button type="button" class="btn-close text-reset" data-bs-dismiss="offcanvas" aria-label="Cerrar"></button>
    </div>
    <div class="offcanvas-body">
        <section class="ch-card">
            <div class="ch-card__header">
                <div>
                    <h2>Horario semanal</h2>
                    <p>Mañana y tarde según la información seleccionada.</p>
                </div>
            </div>
            <div class="ch-card__body ch-card__body--no-pad">
                <div class="ch-table-responsive">
                    <table class="ch-schedule-table">
                        <thead>
                            <tr>
                                <th>Día</th>
                                <th>Inicio (Mañana)</th>
                                <th>Término (Mañana)</th>
                                <th>Inicio (Tarde)</th>
                                <th>Término (Tarde)</th>
                            </tr>
                        </thead>
                        <tbody id="cmHorarioOffcanvasBody"></tbody>
                    </table>
                </div>
            </div>
        </section>
    </div>
</div>

<style>
.chcm-summary {
    display: grid;
    grid-template-columns: repeat(4, minmax(150px, 1fr));
    gap: 10px;
    margin: 12px 16px 16px;
}
.chcm-summary__item {
    border: 1px solid #dbe5ef;
    border-radius: 8px;
    padding: 12px;
    background: #fff;
}
.chcm-summary__num {
    font-size: 1.5rem;
    font-weight: 800;
    color: #0f3a66;
}
.chcm-summary__label {
    font-size: 0.8rem;
    color: #5a6e86;
}
.chcm-badge {
    display: inline-flex;
    align-items: center;
    border-radius: 999px;
    padding: 5px 10px;
    font-size: 0.72rem;
    font-weight: 800;
    text-transform: uppercase;
    white-space: nowrap;
}
.chcm-badge--no_existe { background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }
.chcm-badge--conflicto { background: #fff3cd; color: #7a5c00; border: 1px solid #f5c842; }
.chcm-badge--correcto { background: #d4f7d8; color: #14532d; border: 1px solid #86efac; }
.chcm-badge--anterior { background: #dbeafe; color: #1d4ed8; border: 1px solid #bfdbfe; }
.chcm-badge--sin_horario { background: #e0f2fe; color: #075985; border: 1px solid #bae6fd; }
.chcm-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
}
.chcm-btn {
    border: 1px solid #bfd4ea;
    border-radius: 8px;
    background: #fff;
    color: #0f3a66;
    padding: 7px 10px;
    font-weight: 700;
    font-size: 0.78rem;
}
.chcm-btn:hover { background: #eef4fb; }
.chcm-btn--primary { background: #0f5b9d; border-color: #0f5b9d; color: #fff; }
.chcm-btn--danger { background: #b91c1c; border-color: #b91c1c; color: #fff; }
.chcm-btn--primary:hover,
.chcm-btn--danger:hover { color: #fff; filter: brightness(0.95); }
.chcm-compare {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 14px;
    text-align: left;
}
.chcm-compare table {
    width: 100%;
    border-collapse: collapse;
    font-size: 0.82rem;
}
.chcm-compare th,
.chcm-compare td {
    border-bottom: 1px solid #dbe5ef;
    padding: 7px;
}
@media (max-width: 900px) {
    .chcm-summary,
    .chcm-compare { grid-template-columns: 1fr; }
}
</style>

<script src="https://cdn.sheetjs.com/xlsx-latest/package/dist/xlsx.full.min.js"></script>
<script src="../js/jquery-3.6.0.min.js"></script>
<script src="../sistema_version_5/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
// ─── Constantes ────────────────────────────────────────────────────────────
const DIAS = ['lun','mar','mie','jue','vie'];
const LABELS_DIAS = { lun:'Lunes', mar:'Martes', mie:'Miércoles', jue:'Jueves', vie:'Viernes' };

// Columnas de la plantilla (en el mismo orden)
const TEMPLATE_HEADERS = [
    'RUN','Nombre','Apellido Paterno','Apellido Materno',
    'ID Centro Costo','ID Cargo',
    ...DIAS.flatMap(d => [
        `${d}_m_ini`, `${d}_m_fin`, `${d}_t_ini`, `${d}_t_fin`
    ]),
    'observacion'
];

// Mapa: header normalizado → clave interna
const HEADER_MAP = (() => {
    const m = {};
    const add = (k, v) => { m[norm(k)] = v; };
    add('RUN', 'run'); add('rut', 'run');
    add('Nombre', 'nombre');
    add('Apellido Paterno', 'ape_paterno'); add('ape_paterno', 'ape_paterno');
    add('Apellido Materno', 'ape_materno'); add('ape_materno', 'ape_materno');
    add('ID Centro Costo', 'id_ccosto'); add('id_ccosto', 'id_ccosto'); add('ccosto', 'id_ccosto');
    add('ID Cargo', 'id_cargo'); add('id_cargo', 'id_cargo'); add('cargo', 'id_cargo');
    add('observacion', 'observacion'); add('observación', 'observacion');
    DIAS.forEach(d => {
        ['m_ini','m_fin','t_ini','t_fin'].forEach(p => {
            const key = `${d}_${p}`;
            m[norm(key)] = key;
        });
    });
    return m;
})();

function norm(s) {
    return String(s).trim().toLowerCase()
        .replace(/\s+/g,'_')
        .replace(/[áä]/g,'a').replace(/[éë]/g,'e')
        .replace(/[íï]/g,'i').replace(/[óö]/g,'o').replace(/[úü]/g,'u');
}

function normTime(val) {
    if (val === null || val === undefined || val === '') return '';
    if (typeof val === 'string') {
        const t = val.trim();
        const m = t.match(/^(\d{1,2}):(\d{2})/);
        if (m) return m[1].padStart(2,'0') + ':' + m[2].padStart(2,'0');
        return '';
    }
    if (typeof val === 'number' && val > 0 && val < 1) {
        const mins = Math.round(val * 24 * 60);
        return String(Math.floor(mins / 60)).padStart(2,'0') + ':' + String(mins % 60).padStart(2,'0');
    }
    if (val instanceof Date) {
        return String(val.getHours()).padStart(2,'0') + ':' + String(val.getMinutes()).padStart(2,'0');
    }
    return '';
}

// ─── Estado de la app ──────────────────────────────────────────────────────
let parsedRows = [];

// ─── Descarga de plantilla ─────────────────────────────────────────────────
document.getElementById('btnDescargaPlantilla').addEventListener('click', () => {
    const exampleRow = [
        '12345678-9','Juan','González','López','2811','1',
        '08:00','13:00','14:00','17:00',
        '08:00','13:00','','',
        '08:00','13:00','','',
        '08:00','13:00','14:00','17:00',
        '08:00','13:00','','',
        'Ejemplo de observación'
    ];
    const ws = XLSX.utils.aoa_to_sheet([TEMPLATE_HEADERS, exampleRow]);
    // Ancho de columnas
    ws['!cols'] = TEMPLATE_HEADERS.map(h => ({ wch: Math.max(h.length + 2, 12) }));
    const wb = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(wb, ws, 'Horarios');
    XLSX.writeFile(wb, 'plantilla_horarios.xlsx');
});

// ─── Upload zone ──────────────────────────────────────────────────────────
const uploadZone = document.getElementById('uploadZone');
const fileInput  = document.getElementById('fileInput');

uploadZone.addEventListener('dragover', e => { e.preventDefault(); uploadZone.classList.add('drag-over'); });
uploadZone.addEventListener('dragleave', () => uploadZone.classList.remove('drag-over'));
uploadZone.addEventListener('drop', e => {
    e.preventDefault(); uploadZone.classList.remove('drag-over');
    if (e.dataTransfer.files[0]) handleFile(e.dataTransfer.files[0]);
});
uploadZone.addEventListener('click', () => fileInput.click());
fileInput.addEventListener('change', () => { if (fileInput.files[0]) handleFile(fileInput.files[0]); });
document.getElementById('btnQuitarArchivo').addEventListener('click', resetUpload);

function resetUpload() {
    fileInput.value = '';
    parsedRows = [];
    show('uploadZone'); hide('fileInfo'); hide('parseProgress'); hide('parseError');
    hide('cardPreview'); hide('cardResultado');
    setStep(2);
}

// ─── Leer archivo con SheetJS ─────────────────────────────────────────────
function handleFile(file) {
    const ext = file.name.split('.').pop().toLowerCase();
    if (!['xlsx','xls'].includes(ext)) {
        showParseError('Formato no permitido. Usa .xlsx o .xls'); return;
    }
    hide('uploadZone'); hide('parseError');
    show('fileInfo'); document.getElementById('fileInfoName').textContent = file.name;
    show('parseProgress');

    const reader = new FileReader();
    reader.onload = e => {
        try {
            const wb = XLSX.read(e.target.result, { type: 'binary', cellDates: true });
            const ws = wb.Sheets[wb.SheetNames[0]];
            const raw = XLSX.utils.sheet_to_json(ws, { header: 1, defval: '' });

            if (raw.length < 2) { showParseError('El archivo está vacío o solo tiene encabezado.'); return; }

            const headers = raw[0];
            const keyMap  = buildKeyMap(headers);

            if (!keyMap.hasOwnProperty('run')) {
                showParseError('No se encontró la columna RUN en el archivo. Verifica que uses la plantilla.');
                return;
            }

            parsedRows = raw.slice(1)
                .map((row, i) => mapRow(row, keyMap, i + 2))
                .filter(r => r !== null);

            if (parsedRows.length === 0) { showParseError('No hay filas con datos válidos.'); return; }

            hide('parseProgress');
            renderPreview(parsedRows);
            show('cardPreview');
            setStep(3);
        } catch(err) {
            showParseError('Error al leer el archivo: ' + err.message);
        }
    };
    reader.onerror = () => showParseError('No se pudo leer el archivo.');
    reader.readAsBinaryString(file);
}

function buildKeyMap(headers) {
    const map = {};
    headers.forEach((h, i) => {
        const k = HEADER_MAP[norm(String(h))];
        if (k) map[k] = i;
    });
    return map;
}

function mapRow(row, keyMap, lineNum) {
    const get = key => keyMap.hasOwnProperty(key) ? row[keyMap[key]] : '';
    const run = String(get('run')).trim().toUpperCase();
    if (!run || run === '') return null;

    const obj = {
        _fila: lineNum,
        run,
        nombre:       String(get('nombre')).trim(),
        ape_paterno:  String(get('ape_paterno')).trim(),
        ape_materno:  String(get('ape_materno')).trim(),
        id_ccosto:    parseInt(get('id_ccosto')) || 2811,
        id_cargo:     parseInt(get('id_cargo'))  || 0,
        observacion:  String(get('observacion')).trim(),
    };

    DIAS.forEach(d => {
        ['m_ini','m_fin','t_ini','t_fin'].forEach(p => {
            const key = `${d}_${p}`;
            obj[key] = normTime(get(key));
        });
    });

    return obj;
}

// ─── Preview ──────────────────────────────────────────────────────────────
function renderPreview(rows) {
    document.getElementById('previewResumenTexto').textContent =
        `${rows.length} fila${rows.length !== 1 ? 's' : ''} detectada${rows.length !== 1 ? 's' : ''}.`;

    const thead = document.getElementById('previewThead');
    const tbody = document.getElementById('previewTbody');

    const colsVisibles = ['_fila','run','nombre','ape_paterno','ape_materno','id_ccosto',
        ...DIAS.flatMap(d => [`${d}_m_ini`,`${d}_m_fin`,`${d}_t_ini`,`${d}_t_fin`]),
        'observacion'];

    const labels = {
        _fila:'#', run:'RUN', nombre:'Nombre', ape_paterno:'A. Paterno',
        ape_materno:'A. Materno', id_ccosto:'CC',
        ...Object.fromEntries(DIAS.flatMap(d => [
            [`${d}_m_ini`, LABELS_DIAS[d]+' M.Ini'],
            [`${d}_m_fin`, LABELS_DIAS[d]+' M.Fin'],
            [`${d}_t_ini`, LABELS_DIAS[d]+' T.Ini'],
            [`${d}_t_fin`, LABELS_DIAS[d]+' T.Fin'],
        ])),
        observacion:'Obs.',
    };

    thead.innerHTML = '<tr>' + colsVisibles.map(c => `<th>${labels[c]||c}</th>`).join('') + '</tr>';
    tbody.innerHTML = rows.map(r =>
        '<tr>' + colsVisibles.map(c => `<td>${r[c] ?? ''}</td>`).join('') + '</tr>'
    ).join('');
}

// ─── Confirmar e importar ─────────────────────────────────────────────────
document.getElementById('btnConfirmar').addEventListener('click', () => {
    if (!parsedRows.length) return;

    const idColegio = parseInt(document.getElementById('selColegioImport').value) || 0;
    const ano       = parseInt(document.getElementById('selAnoImport').value) || new Date().getFullYear();

    if (!idColegio) { alert('Selecciona un colegio antes de importar.'); return; }

    const btn = document.getElementById('btnConfirmar');
    btn.disabled = true;
    btn.innerHTML = '<div class="ch-spinner" style="width:16px;height:16px;border-width:2px;margin-right:6px"></div> Importando…';

    fetch('ajax/procesar_horarios.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id_colegio: idColegio, ano, rows: parsedRows })
    })
    .then(r => r.json())
    .then(resp => {
        btn.disabled = false;
        btn.innerHTML = '<i class="bi bi-check-circle"></i> Importar ahora';
        hide('cardPreview');
        renderResultado(resp);
        show('cardResultado');
        setStep(4);
    })
    .catch(err => {
        btn.disabled = false;
        btn.innerHTML = '<i class="bi bi-check-circle"></i> Importar ahora';
        alert('Error al conectar con el servidor: ' + err.message);
    });
});

function renderResultado(resp) {
    const c = document.getElementById('resultCounters');
    c.innerHTML = [
        { cls:'total', num: resp.procesadas   ?? 0, lbl: 'Filas procesadas'   },
        { cls:'ok',    num: resp.encontrados   ?? 0, lbl: 'Funcionarios encontrados' },
        { cls:'new',   num: resp.creados       ?? 0, lbl: 'Funcionarios creados'     },
        { cls:'upd',   num: resp.actualizados  ?? 0, lbl: 'Horarios actualizados'    },
        { cls:'ok',    num: resp.insertados    ?? 0, lbl: 'Horarios insertados'      },
        { cls:'err',   num: resp.errores_count ?? 0, lbl: 'Errores'                 },
    ].map(x => `
        <div class="ch-counter ch-counter--${x.cls}">
            <div class="ch-counter__num">${x.num}</div>
            <div class="ch-counter__label">${x.lbl}</div>
        </div>
    `).join('');

    const errores = resp.errores || [];
    const blk = document.getElementById('blockErrores');
    const tbdy = document.getElementById('errorTbody');
    if (errores.length) {
        tbdy.innerHTML = errores.map(e =>
            `<tr><td>${e.fila}</td><td>${e.run||''}</td><td>${e.msg}</td></tr>`
        ).join('');
        show('blockErrores');
    } else {
        hide('blockErrores');
    }
}

// ─── Helpers ──────────────────────────────────────────────────────────────
function show(id) { const el = document.getElementById(id); if (el) el.style.display = ''; }
function hide(id) { const el = document.getElementById(id); if (el) el.style.display = 'none'; }

function showParseError(msg) {
    hide('parseProgress');
    const el = document.getElementById('parseError');
    el.textContent = msg;
    show('parseError');
}

function setStep(n) {
    [1,2,3,4].forEach(i => {
        const el = document.getElementById('stepInd' + i);
        if (!el) return;
        el.classList.remove('ch-step--active','ch-step--done');
        if (i < n)  el.classList.add('ch-step--done');
        if (i === n) el.classList.add('ch-step--active');
    });
}
</script>
<script>
(function ($) {
    var validationRows = [];
    var lastRows = [];
    var diasPreview = [
        { key: 1, label: 'Lunes' },
        { key: 2, label: 'Martes' },
        { key: 3, label: 'Miércoles' },
        { key: 4, label: 'Jueves' },
        { key: 5, label: 'Viernes' }
    ];

    function esc(value) {
        return $('<div>').text(value == null ? '' : String(value)).html();
    }

    function hhmm(value) {
        var text = String(value || '').trim();
        if (!text || text === '00:00:00' || text === '00:00') return '—';
        return esc(text.substring(0, 5));
    }

    function fullName(row) {
        return $.trim([
            row.nombre || row.nombre_excel || '',
            row.ape_paterno || row.ape_paterno_excel || '',
            row.ape_materno || row.ape_materno_excel || ''
        ].join(' ').replace(/\s+/g, ' '));
    }

    function ensureSummaryBox() {
        var $body = $('#cardPreview .ch-card__body');
        if (!$('#chcmSummary').length) {
            $body.prepend('<div class="chcm-summary" id="chcmSummary"></div>');
        }
    }

    function renderSummary(summary) {
        ensureSummaryBox();
        summary = summary || {};
        $('#chcmSummary').html([
            { n: summary.total || 0, label: 'Total filas Excel' },
            { n: summary.nuevos || 0, label: 'Funcionarios nuevos' },
            { n: summary.conflictos || 0, label: 'Con conflicto' },
            { n: summary.correctos || 0, label: 'Correctos' }
        ].map(function (item) {
            return '<div class="chcm-summary__item">'
                + '<div class="chcm-summary__num">' + item.n + '</div>'
                + '<div class="chcm-summary__label">' + esc(item.label) + '</div>'
                + '</div>';
        }).join(''));
    }

    function badge(row) {
        return '<span class="chcm-badge chcm-badge--' + esc(row.estado_key) + '">' + esc(row.estado) + '</span>';
    }

    function actionButton(row, action, label, kind) {
        return '<button type="button" class="chcm-btn ' + (kind || '') + '" data-cm-action="' + esc(action) + '" data-cm-idx="' + row.idx + '">' + esc(label) + '</button>';
    }

    function actions(row) {
        if (row.estado_key === 'no_existe') {
            return actionButton(row, 'agregar_funcionario', 'Agregar funcionario', 'chcm-btn--primary');
        }
        if (row.estado_key === 'sin_horario') {
            return actionButton(row, 'guardar_excel', 'Agregar horario ' + row.ano_actual, 'chcm-btn--primary');
        }
        if (row.estado_key === 'anterior') {
            return actionButton(row, 'replicar', 'Replicar horario', 'chcm-btn--primary')
                + actionButton(row, 'guardar_excel', 'Agregar horario desde Excel', '')
                + actionButton(row, 'ver_anterior', 'Ver horario', '');
        }
        if (row.estado_key === 'conflicto') {
            return actionButton(row, 'ver_actual', 'Ver actual', '')
                + actionButton(row, 'comparar', 'Comparar', '')
                + actionButton(row, 'sobrescribir', 'Sobrescribir', 'chcm-btn--danger');
        }
        return '';
    }

    function renderValidationTable(rows) {
        var head = '<tr><th>RUN</th><th>Nombre</th><th>Estado</th><th>Acciones</th></tr>';
        var body = rows.map(function (row) {
            return '<tr>'
                + '<td>' + esc(row.run) + '</td>'
                + '<td>' + esc(fullName(row)) + '</td>'
                + '<td>' + badge(row) + '</td>'
                + '<td><div class="chcm-actions">' + actions(row) + '</div></td>'
                + '</tr>';
        }).join('');
        $('#previewThead').html(head);
        $('#previewTbody').html(body);
    }

    function validateRows(rows) {
        lastRows = rows || lastRows;
        $('#previewResumenTexto').text('Validando funcionarios y horarios...');
        $('#previewThead').html('<tr><th>Validación</th></tr>');
        $('#previewTbody').html('<tr><td>Consultando base de datos...</td></tr>');

        $.ajax({
            url: 'ajax/validar_carga_masiva.php',
            method: 'POST',
            data: JSON.stringify({ rows: lastRows }),
            contentType: 'application/json',
            dataType: 'json'
        }).done(function (resp) {
            if (!resp || !resp.ok) {
                Swal.fire({ icon: 'error', title: 'Error', text: resp && resp.msg ? resp.msg : 'No fue posible validar.' });
                return;
            }
            validationRows = resp.rows || [];
            $('#previewResumenTexto').text('Revisa el estado de cada fila antes de guardar. No se insertará nada automáticamente.');
            renderSummary(resp.summary || {});
            renderValidationTable(validationRows);
            $('#btnConfirmar').prop('disabled', false).html('<i class="bi bi-shield-check"></i> Acciones por fila');
        }).fail(function () {
            Swal.fire({ icon: 'error', title: 'Error', text: 'No fue posible conectar con la validación.' });
        });
    }

    function findRow(idx) {
        for (var i = 0; i < validationRows.length; i++) {
            if (String(validationRows[i].idx) === String(idx)) return validationRows[i];
        }
        return null;
    }

    function originalExcelRow(idx) {
        for (var i = 0; i < lastRows.length; i++) {
            if (String(i) === String(idx)) return lastRows[i];
        }
        return null;
    }

    function postAction(url, payload, successText) {
        $.ajax({
            url: url,
            method: 'POST',
            data: JSON.stringify(payload || {}),
            contentType: 'application/json',
            dataType: 'json'
        }).done(function (resp) {
            if (!resp || !resp.ok) {
                Swal.fire({ icon: 'error', title: 'Error', text: resp && resp.msg ? resp.msg : 'No fue posible completar la acción.' });
                return;
            }
            Swal.fire({ icon: 'success', title: 'Listo', text: resp.msg || successText || 'Acción completada.' });
            validateRows(lastRows);
        }).fail(function () {
            Swal.fire({ icon: 'error', title: 'Error', text: 'No fue posible conectar con el servidor.' });
        });
    }

    function addFuncionario(row) {
        Swal.fire({
            title: 'Agregar funcionario',
            html: ''
                + '<input id="cm_run" class="swal2-input" placeholder="RUN" value="' + esc(row.run) + '">'
                + '<input id="cm_nombre" class="swal2-input" placeholder="Nombres" value="' + esc(row.nombre_excel || '') + '">'
                + '<input id="cm_ape_paterno" class="swal2-input" placeholder="Apellido paterno" value="' + esc(row.ape_paterno_excel || '') + '">'
                + '<input id="cm_ape_materno" class="swal2-input" placeholder="Apellido materno" value="' + esc(row.ape_materno_excel || '') + '">',
            showCancelButton: true,
            confirmButtonText: 'Guardar',
            cancelButtonText: 'Cancelar',
            preConfirm: function () {
                var data = {
                    run: $('#cm_run').val(),
                    nombre: $('#cm_nombre').val(),
                    ape_paterno: $('#cm_ape_paterno').val(),
                    ape_materno: $('#cm_ape_materno').val()
                };
                if (!$.trim(data.run) || !$.trim(data.nombre) || !$.trim(data.ape_paterno)) {
                    Swal.showValidationMessage('RUN, nombres y apellido paterno son obligatorios.');
                    return false;
                }
                return data;
            }
        }).then(function (result) {
            if (result.isConfirmed) {
                postAction('ajax/agregar_funcionario.php', result.value, 'Funcionario agregado.');
            }
        });
    }

    function scheduleTable(schedule) {
        schedule = schedule || [];
        return '<table><thead><tr><th>Día</th><th>M. inicio</th><th>M. término</th><th>T. inicio</th><th>T. término</th></tr></thead><tbody>'
            + diasPreview.map(function (dia) {
                var found = null;
                for (var i = 0; i < schedule.length; i++) {
                    if (parseInt(schedule[i].dia, 10) === dia.key) found = schedule[i];
                }
                found = found || {};
                return '<tr><td>' + esc(dia.label) + '</td><td>' + hhmm(found.m_inicio) + '</td><td>' + hhmm(found.m_fin) + '</td><td>' + hhmm(found.t_inicio) + '</td><td>' + hhmm(found.t_fin) + '</td></tr>';
            }).join('')
            + '</tbody></table>';
    }

    function showSchedule(title, subtitle, schedule) {
        $('#cmHorarioOffcanvasLabel').text(title || 'Horario semanal');
        $('#cmHorarioOffcanvasSubtitle').text(subtitle || 'Lunes a viernes');
        $('#cmHorarioOffcanvasBody').html($(scheduleTable(schedule)).find('tbody').html());
        bootstrap.Offcanvas.getOrCreateInstance(document.getElementById('cmHorarioOffcanvas')).show();
    }

    function compareSchedules(row) {
        Swal.fire({
            title: 'Comparar horarios',
            width: 980,
            html: '<div class="chcm-compare">'
                + '<div><h3>Actual ' + esc(row.ano_actual) + '</h3>' + scheduleTable(row.horario_actual || []) + '</div>'
                + '<div><h3>Excel</h3>' + scheduleTable(row.horario_excel || []) + '</div>'
                + '</div>',
            confirmButtonText: 'Cerrar'
        });
    }

    function saveExcel(row, overwrite) {
        var excelRow = originalExcelRow(row.idx);
        if (!excelRow) return;

        if (overwrite) {
            Swal.fire({
                icon: 'warning',
                title: '¿Desea reemplazar el horario actual?',
                text: fullName(row) + ' - ' + row.run,
                showCancelButton: true,
                confirmButtonText: 'Sí, sobrescribir',
                cancelButtonText: 'Cancelar'
            }).then(function (result) {
                if (result.isConfirmed) {
                    postAction('ajax/guardar_horario.php', { row: excelRow }, 'Horario sobrescrito.');
                }
            });
            return;
        }

        postAction('ajax/guardar_horario.php', { row: excelRow }, 'Horario guardado desde Excel.');
    }

    $(document).on('click', '[data-cm-action]', function () {
        var action = $(this).data('cm-action');
        var row = findRow($(this).data('cm-idx'));
        if (!row) return;

        if (action === 'agregar_funcionario') addFuncionario(row);
        if (action === 'guardar_excel') saveExcel(row, false);
        if (action === 'sobrescribir') saveExcel(row, true);
        if (action === 'replicar') postAction('ajax/replicar_horario.php', { run: row.run, ano_origen: row.ano_anterior }, 'Horario replicado.');
        if (action === 'ver_anterior') showSchedule('Horario ' + row.ano_anterior, fullName(row) + ' · ' + row.run, row.horario_anterior || []);
        if (action === 'ver_actual') showSchedule('Horario actual ' + row.ano_actual, fullName(row) + ' · ' + row.run, row.horario_actual || []);
        if (action === 'comparar') compareSchedules(row);
    });

    var oldRenderPreview = window.renderPreview;
    window.renderPreview = function (rows) {
        if (typeof oldRenderPreview === 'function') {
            oldRenderPreview(rows);
        }
        validateRows(rows || []);
    };

    var btnConfirmar = document.getElementById('btnConfirmar');
    if (btnConfirmar) {
        btnConfirmar.addEventListener('click', function (event) {
            event.preventDefault();
            event.stopImmediatePropagation();
            Swal.fire({
                icon: 'info',
                title: 'Carga controlada por fila',
                text: 'Primero revisa la validación y usa los botones de acción de cada funcionario.'
            });
        }, true);
    }
})(jQuery);
</script>
</body>
</html>
