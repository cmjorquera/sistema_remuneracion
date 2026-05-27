<?php
session_start();
    	require('../class/persona.php');
    	require('../class/contrato.php');
    
    	foreach($_POST as $nombre_campo => $valor) 
    		{
    			$valor=str_replace("'","''",$valor);
    			$asignacion = "\$".$nombre_campo."='".addslashes($valor)."';";
    			eval($asignacion);
    		}
    	
    	foreach ($_GET as $nombre_campo => $valor) 
    		{
    			$valor=str_replace("'","''",$valor);
    			$asignacion = "\$".$nombre_campo."='".addslashes($valor)."';";
    			eval($asignacion);
    		}
    // ---------------------------------------------------------
// Variables base (ajusta $id si no lo traes antes)
if (!isset($id)) {
  // Si no lo pasaste antes, intenta por GET: clasificacion_docente.php?id=1819
  $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
}
$ano = 2024; // fijo

if (empty($_SESSION['bd']) || empty($_SESSION['id_colegio'])) {
  die("Faltan datos de sesión: bd o id_colegio");
}

$db = new MySQL("personal", "", "");

// ---------------------------------------------------------
// 1) Traer filas + JOINs (asignación + tipo coordinador + ciclo)
$sql = "
SELECT 
  fa.id,
  fa.id_funcionario,
  fa.id_colegio,
  fa.ano,
  fa.id_asignacion,
  a.nom_asignacion,
  a.id_tipo               AS id_tipo_coordinador,    
  tc.nombre_tipo          AS tipo_coordinador,       
  fa.id_nivel_educativo,
  ne.nom_nivel_educativo  AS ciclo,
  fa.fecha_ini,
  fa.fecha_fin,
  fa.monto_cole,
  fa.monto_seduc,
  fa.hora_peda,
  fa.orden
FROM funcionario_asignacion fa
JOIN asignacion a            ON a.id_asignacion = fa.id_asignacion
LEFT JOIN tipo_coordinador tc ON tc.id_tipo = a.id_tipo
LEFT JOIN nivel_educativo ne   ON ne.id_nivel_educativo = fa.id_nivel_educativo
WHERE fa.id_funcionario = '$id'
  AND fa.id_colegio     = '{$_SESSION['id_colegio']}'
  AND fa.ano            = '$ano'
ORDER BY (tc.nombre_tipo IS NULL), tc.nombre_tipo, fa.orden, a.nom_asignacion
";
$consulta = $db->consulta($sql);
$dat_asig = [];
if ($db->num_rows($consulta) > 0) {
  while ($row = $db->fetch_array($consulta)) {
    $ord = (int)$row["orden"];
    $dat_asig[$ord] = [
      "id"                  => $row["id"],
      "id_asignacion"       => $row["id_asignacion"],
      "nom_asignacion"      => $row["nom_asignacion"],
      "id_tipo_coordinador" => $row["id_tipo_coordinador"],
      "tipo_coordinador"    => $row["tipo_coordinador"] ?: "Sin tipo",
      "id_nivel_educativo"  => $row["id_nivel_educativo"],
      "ciclo"               => $row["ciclo"],
      "fecha_ini"           => $row["fecha_ini"],
      "fecha_fin"           => $row["fecha_fin"],
      "monto_cole"          => $row["monto_cole"],
      "monto_seduc"         => $row["monto_seduc"],
      "hora_peda"           => $row["hora_peda"],
      "orden"               => $ord,
    ];
  }
}
$db->LimpiarConsulta();

// ---------------------------------------------------------
// 2) Catálogos: Cargos (asignacion) y Ciclos (nivel_educativo)
$opcionesCargo = "";
$qAsig = $db->consulta("SELECT id_asignacion, nom_asignacion, id_tipo FROM asignacion ORDER BY nom_asignacion");
while ($a = $db->fetch_array($qAsig)) {
  $idAsig = (int)$a["id_asignacion"];
  $idTipo = $a["id_tipo"] === null ? "" : (int)$a["id_tipo"]; // 1=Académico, 2=Técnico
  $nom    = htmlspecialchars($a["nom_asignacion"]);
  $opcionesCargo .= "<option value='{$idAsig}' data-tipo='{$idTipo}'>{$nom}</option>";
}
$db->LimpiarConsulta();

$opcionesCiclo = "";
$qNiv = $db->consulta("SELECT id_nivel_educativo, nom_nivel_educativo FROM nivel_educativo ORDER BY nom_nivel_educativo");
while ($n = $db->fetch_array($qNiv)) {
  $opcionesCiclo .= "<option value='{$n["id_nivel_educativo"]}'>".htmlspecialchars($n["nom_nivel_educativo"])."</option>";
}
$db->LimpiarConsulta();

// ---------------------------------------------------------
// 3) IDs especiales para marcar Sí/No (si te sirven luego)
$ID_PROF_JEFE = 7;            // Profesor Jefe (catálogo 'asignacion')
$ID_JEFE_DPTO = 54;           // Jefe de Departamento
$IDS_COORD    = [65,66,67];   // Coordinadores

function tieneAsig(array $filas, int $idAsign) {
  foreach ($filas as $r) {
    if ((int)$r["id_asignacion"] === $idAsign) return true;
  }
  return false;
}
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title>Clasificación Docente</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <!-- Bootstrap 5 básico -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <style>
    /* Estilos mínimos para columnas fijas */
    .table-responsive-fix { overflow: auto; }
    .table-fixed { table-layout: fixed; min-width: 900px; }
    .sticky-col { position: sticky; left: 0; z-index: 3; }
    .sticky-id { width: 50px; left: 0; }
    .sticky-asignatura { width: 320px; left: 50px; z-index: 3; }
    .col-total-horas { width: 120px; }
    .col-sm { width: 140px; }
    .btn-pulse {
      border: none; width: 36px; height: 36px; border-radius: 50%;
      display: inline-flex; align-items: center; justify-content: center;
      background: #0d6efd; color: #fff;
    }
  </style>
</head>
<body class="bg-light">

<div class="container py-3">
  <!-- Acordeón con una sola pestaña -->
  <div class="accordion" id="accordionCargoDocente">
    <div class="accordion-item">
      <h2 class="accordion-header" id="headingClasificacion">
        <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#collapseClasificacion" aria-expanded="true" aria-controls="collapseClasificacion">
          Clasificación Docente — Funcionario #<?= (int)$id ?> — Año <?= (int)$ano ?>
        </button>
      </h2>
      <div id="collapseClasificacion" class="accordion-collapse collapse show" aria-labelledby="headingClasificacion" data-bs-parent="#accordionCargoDocente">
        <div class="accordion-body">
          <form id="formClasificacionProfesor" method="post" action="guardar_clasificacion_docente.php">
            <div class="d-flex justify-content-end mb-2">
              <button type="button" class="btn-pulse" onclick="agregarFila()" data-bs-toggle="tooltip" title="Agregar fila">
                <i class="bi bi-plus"></i>
              </button>
            </div>

            <div class="table-responsive table-responsive-fix" id="scrollTablaClasificacion">
              <table class="table table-bordered table-fixed text-center align-middle">
                <thead class="table-light">
                <tr>
                  <th class="col-id sticky-col sticky-id bg-light text-center">#</th>
                  <th class="sticky-col sticky-asignatura bg-light text-center">
                    <i class="text-muted" data-bs-toggle="tooltip" title="Cargo docente asignado (catálogo Asignación).">Cargo Docente</i>
                  </th>
                  <th class="col-total-horas text-center"><i class="text-muted" title="Total de horas pedagógicas">Total Horas</i></th>
                  <th class="col-sm text-center"><i class="text-muted" title="Profesor Jefe">Profesor. Jefe</i></th>
                  <th class="col-sm text-center"><i class="text-muted" title="Jefe Departamento">Jefe Dpto</i></th>
                  <th class="col-sm text-center"><i class="text-muted" title="Coordinador (cualquier tipo)">Coord.</i></th>
                  <th class="col-sm text-center"><i class="text-muted" title="Tipo de Coordinación (depende del cargo)">Tipo Coordinador</i></th>
                  <th class="col-sm text-center"><i class="text-muted" title="Ciclo/Nivel">Ciclo</i></th>
                </tr>
                </thead>

                <tbody id="tbodyClasificacionProfesor">
                <?php
                // Si no hay filas, ponemos al menos una vacía
                if (empty($dat_asig)) {
                  $dat_asig = [
                    1 => [
                      "id" => 0,
                      "id_asignacion" => 0,
                      "nom_asignacion" => "",
                      "id_tipo_coordinador" => null,
                      "tipo_coordinador" => "Sin tipo",
                      "id_nivel_educativo" => 0,
                      "hora_peda" => 0,
                      "orden" => 1,
                    ]
                  ];
                }

                $i = 1;
                foreach ($dat_asig as $ord => $row):
                  $st_i     = str_pad($i, 2, "0", STR_PAD_LEFT);
                  $cargoSel = (int)$row["id_asignacion"];
                  $horasSel = (float)$row["hora_peda"];
                  $tipoSel  = $row["id_tipo_coordinador"]; // 1,2 o NULL
                  $cicloSel = (int)($row["id_nivel_educativo"] ?? 0);

                  // Flags globales (se marcan si hay una fila con esos IDs)
                  $esProfJefe = tieneAsig($dat_asig, $ID_PROF_JEFE);
                  $esJefeDpto = tieneAsig($dat_asig, $ID_JEFE_DPTO);
                  $esCoord    = false; foreach ($IDS_COORD as $idc) { if (tieneAsig($dat_asig, $idc)) { $esCoord = true; break; } }
                ?>
                <tr>
                  <td class="sticky-col sticky-id bg-light"><?= $i ?></td>

                  <td class="sticky-col sticky-asignatura bg-light">
                    <select name="cargo<?= $st_i ?>01" id="cargo<?= $i ?>" class="form-select" onchange="sincronizarTipoCoord(this)">
                      <option value="0">&nbsp;</option>
                      <?= $opcionesCargo ?>
                    </select>
                    <script>
                      document.addEventListener('DOMContentLoaded',()=>{document.getElementById('cargo<?= $i ?>').value='<?= $cargoSel ?>';});
                    </script>
                  </td>

                  <td class="col-total-horas">
                    <input type="number" min="0" class="form-control text-center" name="totalHoras<?= $st_i ?>" value="<?= $horasSel ?>">
                  </td>

                  <td>
                    <select name="profJefe<?= $st_i ?>" class="form-select">
                      <option value="Sí" <?= $esProfJefe?'selected':''; ?>>Sí</option>
                      <option value="No" <?= !$esProfJefe?'selected':''; ?>>No</option>
                    </select>
                  </td>

                  <td>
                    <select name="jefeDpto<?= $st_i ?>" class="form-select">
                      <option value="Sí" <?= $esJefeDpto?'selected':''; ?>>Sí</option>
                      <option value="No" <?= !$esJefeDpto?'selected':''; ?>>No</option>
                    </select>
                  </td>

                  <td>
                    <select name="coord<?= $st_i ?>" class="form-select">
                      <option value="Sí" <?= $esCoord?'selected':''; ?>>Sí</option>
                      <option value="No"  <?= !$esCoord?'selected':''; ?>>No</option>
                    </select>
                  </td>

                  <td>
                    <!-- Select visible deshabilitado -->
                    <select name="tipoCoord<?= $st_i ?>" id="tipoCoord<?= $i ?>" class="form-select" disabled>
                      <option value="0">&nbsp;</option>
                      <option value="1" <?= ($tipoSel==1?'selected':''); ?>>Académico</option>
                      <option value="2" <?= ($tipoSel==2?'selected':''); ?>>Técnico</option>
                    </select>
                    <!-- Hidden que se envía -->
                    <input type="hidden" name="tipoCoordVal<?= $st_i ?>" id="tipoCoordVal<?= $i ?>" value="<?= $tipoSel ? (int)$tipoSel : 0 ?>">
                  </td>

                  <td>
                    <select name="ciclo<?= $st_i ?>" id="ciclo<?= $i ?>" class="form-select">
                      <option value="0" <?= !$cicloSel?'selected':''; ?>>&nbsp;</option>
                      <?= $opcionesCiclo ?>
                    </select>
                    <script>
                      document.addEventListener('DOMContentLoaded',()=>{document.getElementById('ciclo<?= $i ?>').value='<?= $cicloSel ?: 0 ?>';});
                    </script>
                  </td>
                </tr>
                <?php $i++; endforeach; ?>
                </tbody>
              </table>
            </div>

            <div class="text-end mt-3">
              <button type="submit" class="btn btn-primary w-100">Guardar Clasificación Docente</button>
            </div>
          </form>
        </div>
      </div>
    </div><!-- /accordion-item -->
  </div><!-- /accordion -->
</div><!-- /container -->

<!-- Bootstrap JS + helpers -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Sincroniza Tipo Coordinador según data-tipo del cargo seleccionado
function sincronizarTipoCoord(selectEl){
  const opt = selectEl.options[selectEl.selectedIndex];
  const tipoId = opt ? (opt.getAttribute('data-tipo') || '0') : '0'; // '1','2' o '0'
  const idx = selectEl.id.replace('cargo',''); // coincide con el sufijo del tipoCoord/tipoCoordVal
  const selTipo = document.getElementById('tipoCoord'+idx);
  const hidTipo = document.getElementById('tipoCoordVal'+idx);
  if (selTipo) selTipo.value = tipoId;
  if (hidTipo) hidTipo.value = tipoId;
}

// Agregar fila simple (clona la última fila)
function agregarFila(){
  const tbody = document.getElementById('tbodyClasificacionProfesor');
  const last  = tbody.lastElementChild;
  const clone = last.cloneNode(true);

  // Incrementa índice visual y re-ids
  const rows = tbody.querySelectorAll('tr').length + 1;
  const st_i = (rows < 10 ? '0'+rows : rows);

  // Actualiza # (primera celda)
  clone.querySelector('.sticky-id').textContent = rows;

  // Reasigna IDs/names de inputs/selects dentro de la fila clonada
  const selCargo = clone.querySelector('[id^="cargo"]');
  const selTipo  = clone.querySelector('[id^="tipoCoord"]');
  const hidTipo  = clone.querySelector('[id^="tipoCoordVal"]');
  const selCiclo = clone.querySelector('[id^="ciclo"]');
  const inpHoras = clone.querySelector('input[name^="totalHoras"]');
  const selProf  = clone.querySelector('select[name^="profJefe"]');
  const selJefe  = clone.querySelector('select[name^="jefeDpto"]');
  const selCoord = clone.querySelector('select[name^="coord"]');

  if (selCargo) { selCargo.id = 'cargo'+rows; selCargo.value = '0'; }
  if (selTipo)  { selTipo.id  = 'tipoCoord'+rows; selTipo.value = '0'; }
  if (hidTipo)  { hidTipo.id  = 'tipoCoordVal'+rows; hidTipo.value = '0'; }
  if (selCiclo) { selCiclo.id = 'ciclo'+rows; selCiclo.value = '0'; }
  if (inpHoras) { inpHoras.name = 'totalHoras'+st_i; inpHoras.value = 0; }
  if (selProf)  { selProf.name = 'profJefe'+st_i; selProf.value = 'No'; }
  if (selJefe)  { selJefe.name = 'jefeDpto'+st_i; selJefe.value = 'No'; }
  if (selCoord) { selCoord.name = 'coord'+st_i; selCoord.value = 'No'; }

  tbody.appendChild(clone);
}
</script>
</body>
</html>
