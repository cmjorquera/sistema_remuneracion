    <?php
require_once __DIR__ . '/../class/contrato.php';
    	
    	
    
    	
    	
    	
    
    
    	/* PHP 8 */
    $tipo = "funcionario";
    $id  = isset($id)  ? (int)$id  : 0;
    $run = isset($run) ? $run      : "";
    $ano = isset($_GET["ano"]) ? (int)$_GET["ano"] : (int)date("Y");

    	$dat_persona= new persona($tipo,$id,$run,"personal");
    	$brun=($dat_persona->run=="") ? "false" : "true";
    
    	$dat_contrato = new contrato();
    
    	$hor_tra=$dat_contrato->carga_horas_trabajo($id,$ano);
    
    	$per_guardar=$funcion->permiso_usuario("guardar_funcionario");
    
        // ==================================CLASIFICACION DOCENTE============
        // ===================================================================
    
       
/* ===========================================================
   1) CLASIFICACIONES (tu lógica original, sin tocar)
   =========================================================== */
$db = new MySQL('personal', "", "");
require_once __DIR__ . '/carga_docente/helpers_carga_docente.php';
$consultasCargaDocente = __DIR__ . '/carga_docente/consultas_carga_docente.php';
if (file_exists($consultasCargaDocente)) {
    require_once $consultasCargaDocente;
} else {
    require_once __DIR__ . '/carga_docente/consultas_carga_doc.php';
}
require_once __DIR__ . '/carga_docente/funciones_carga_docente.php';
require_once __DIR__ . '/../presupuesto/class/datosPresupuesto.php';

$idFuncionario = (int)$id;
$idColegio     = isset($_SESSION['id_colegio']) ? (int)$_SESSION['id_colegio'] : 0;
$anoInt        = (int)$ano;
$fnPresupuesto = new DatoPresupuesto();
$cabecerasDistribucion = obtenerCabecerasDistribucionCargaDocente($fnPresupuesto);
$sqlDistribucionDocente = "
SELECT
  cd.asignatura_1, cd.asignatura_2, cd.asignatura_3, cd.electivo_depto,
  cd.horas_total, cd.prof_jefe, cd.jefe_departamento, cd.coordinador,
  cd.id_tipo_coordinador, cd.id_nivel_educativo,
  hld.hl_asig1, hld.hl_asig2, hld.hl_asig3, hld.hl_electiva,
  hld.hl_acomp_coach, hld.hl_form_asamblea, COALESCE(hld.hl_turno_lectura, 0) AS hl_turno_lectura,
  hld.hl_total,
  hnl.planificacion, hnl.jefatura_curso, hnl.tutoria, hnl.perfeccionamiento_martes,
  hnl.academia_contrato, hnl.extra_programaticas, hnl.laboratorio, hnl.encargado_epc,
  hnl.turno_almuerzo, hnl.turno_patio, hnl.turno_entrada_salida, hnl.otras_horas,
  hnl.descripcion_otras, hnl.total AS hnl_total,
  htp.coordinacion, htp.jefe_departamento AS htp_jefe_departamento,
  htp.encargado_utp, htp.otras_horas AS htp_otras_horas,
  htp.descripcion_otras AS htp_desc_otras, htp.total AS htp_total,
  ond.horas AS ond_horas, ond.descripcion AS ond_desc,
  ond.total_horas_no_docentes AS ond_total_no_docentes
FROM (SELECT {$idFuncionario} AS id_funcionario) base
LEFT JOIN clasificacion_docente cd
  ON cd.id_funcionario = base.id_funcionario
 AND cd.id_colegio = {$idColegio}
 AND cd.ano = {$anoInt}
LEFT JOIN horas_lectivas_docente hld
  ON hld.id_funcionario = base.id_funcionario
 AND hld.id_colegio = {$idColegio}
 AND hld.ano = {$anoInt}
LEFT JOIN horas_no_lectivas_docente hnl
  ON hnl.id_funcionario = base.id_funcionario
 AND hnl.id_colegio = {$idColegio}
 AND hnl.ano = {$anoInt}
LEFT JOIN horas_tecnico_pedagogicas_docente htp
  ON htp.id_funcionario = base.id_funcionario
 AND htp.id_colegio = {$idColegio}
 AND htp.ano = {$anoInt}
LEFT JOIN horas_no_docentes_docente ond
  ON ond.id_funcionario = base.id_funcionario
 AND ond.id_colegio = {$idColegio}
 AND ond.ano = {$anoInt}
LIMIT 1
";
$rsDistribucionDocente = $db->consulta($sqlDistribucionDocente);
$distDocente = ($rsDistribucionDocente && ($rowTmp = $db->fetch_array($rsDistribucionDocente))) ? $rowTmp : array();
$db->LimpiarConsulta();
$sql = "
SELECT 
  fa.id,
  fa.id_funcionario,
  fa.id_colegio,
  fa.ano,
  fa.id_asignacion,
  a.nom_asignacion,
  a.id_tipo_coordinador               AS id_tipo_coordinador,    
  tc.nombre          AS tipo_coordinador,       
  fa.id_nivel_educativo,
  ne.nom_nivel_educativo  AS ciclo,
  fa.fecha_ini,
  fa.fecha_fin,
  fa.monto_cole,
  fa.monto_seduc,
  fa.hora_peda,
  fa.orden
FROM funcionario_asignacion fa
JOIN asignacion a              ON a.id_asignacion = fa.id_asignacion
LEFT JOIN tipo_coordinador tc  ON tc.id = a.id_tipo_coordinador
LEFT JOIN nivel_educativo ne   ON ne.id_nivel_educativo = fa.id_nivel_educativo
WHERE fa.id_funcionario = '".$id."'
  AND fa.id_colegio     = '".$_SESSION['id_colegio']."'
  AND fa.ano            = '".$ano."'
ORDER BY (tc.nombre IS NULL), tc.nombre, fa.orden, a.nom_asignacion
";
// echo $sql."<br><br>";
$consulta = $db->consulta($sql);
$filas = [];
if ($db->num_rows($consulta) > 0) {
  while ($row = $db->fetch_array($consulta)) { $filas[] = $row; }
}
$db->LimpiarConsulta();

/* ===========================================================
   2) CICLOS (opciones)
   =========================================================== */
$sqlCiclo = "SELECT id_nivel_educativo, nom_nivel_educativo FROM nivel_educativo";
$rsCiclo  = $db->consulta($sqlCiclo);
$optsCiclo = [];
while ($rowC = $db->fetch_array($rsCiclo)) {
  $optsCiclo[(int)$rowC['id_nivel_educativo']] = $rowC['nom_nivel_educativo'];
}
$db->LimpiarConsulta();

/* ===========================================================
   4) MAPEO de roles por id_asignacion (se mantiene)
   =========================================================== */
$IDS_PROF_JEFE = [6];
$IDS_JEFE_DPTO = [54];
// Incluyo 24 por tu caso “Asignación Coordinación”
$IDS_COORD     = [24,65,66,67];

/* ===========================================================
   5) CATALOGOS: CARGOS (desde tabla cargo)
      - Se usa para preseleccionar según funcionario_contrato
   =========================================================== */
$dbCat = new MySQL("personal", "", ""); // usa tu BD de catálogos; si cargo está en 'personal', cambia esta línea por $db
$sqlCat = "SELECT id_cargo, nom_cargo FROM cargo ORDER BY nom_cargo";
$rsCat  = $dbCat->consulta($sqlCat);
$opcionesCargo = "<option value='0'>&nbsp;</option>";
if ($dbCat->num_rows($rsCat) > 0) {
  while ($c = $dbCat->fetch_array($rsCat)) {
    $idC   = (int)$c['id_cargo'];
    $texto = htmlspecialchars($c['nom_cargo'], ENT_QUOTES, 'UTF-8');
    $opcionesCargo .= "<option value='{$idC}'>{$texto}</option>";
  }
}
$dbCat->LimpiarConsulta();

/* ===========================================================
   6) RESOLVER CARGO(s) DESDE funcionario_contrato
      - Lista $contratosCargos para “sembrar” filas cuando $filas esté vacío
      - $idCargoFuncionario para selected genérico (cuando sí hay $filas)
   =========================================================== */
$contratosCargos = [];
$idCargoFuncionario = 0;

$sqlCC = "
  SELECT id_cargo
  FROM funcionario_contrato
  WHERE id_funcionario = '$id'
    AND id_colegio    = '".$_SESSION['id_colegio']."'
  ORDER BY fec_inicio_contrato DESC, id_contrato DESC
";
// echo $sqlCC."****";
$rsCC = $db->consulta($sqlCC);
while ($r = $db->fetch_array($rsCC)) {
  $idC = (int)$r['id_cargo'];
  if ($idC > 0) {
    $contratosCargos[] = $idC;
    if ($idCargoFuncionario === 0) {
      $idCargoFuncionario = $idC; // primer contrato reciente como referencia
    }
  }
}
$db->LimpiarConsulta();

if (count($contratosCargos) === 0) {
  // si no hay contratos, deja 1 fila con cargo vacío o con el resuelto previo si lo tuvieras
  $contratosCargos = [ $idCargoFuncionario > 0 ? $idCargoFuncionario : 0 ];
}

/* ===========================================================
   7) (Opcional) CARGOS DEL AÑO (tu bloque original de funcionario_cargo)
   =========================================================== */
$num_cargo = 1;
$sql = "SELECT id, id_funcionario, ano, id_colegio, id_cargo, hl, hnl, ht, orden
        FROM funcionario_cargo
        WHERE id_funcionario='$id'
          AND id_colegio='".$_SESSION['id_colegio']."'
          AND ano='".$ano."'"; // si quieres el año de pantalla
$consulta = $db->consulta($sql);
if ($db->num_rows($consulta) > 0) {
  while ($row = $db->fetch_array($consulta)) {
    $num_cargo++;
    $dat_cargo[$row["orden"]]["id"]       = $row["id"];
    $dat_cargo[$row["orden"]]["id_cargo"] = $row["id_cargo"];
    $dat_cargo[$row["orden"]]["hl"]       = $row["hl"];
    $dat_cargo[$row["orden"]]["hnl"]      = $row["hnl"];
    $dat_cargo[$row["orden"]]["ht"]       = $row["ht"];
  }
}
$db->LimpiarConsulta();

    // ================================================================================-->
// ========================================================= HORAS NO ELECTIVAS -->
// ================================================================================-->
// horas no lectivas (JOIN con hora_no_lectiva)
$num_hn_lectiva = 1;

$sql  = "SELECT ";
$sql .= "  fhnl.id, fhnl.id_funcionario, fhnl.ano, ";
$sql .= "  fhnl.id_hora_no_lectiva, fhnl.horas, fhnl.id_colegio, fhnl.orden, ";
$sql .= "  hnl.nom_hora_no_lectiva, hnl.descripcion ";
$sql .= "FROM funcionario_hora_no_lectiva AS fhnl ";
$sql .= "LEFT JOIN hora_no_lectiva AS hnl ";
$sql .= "       ON hnl.id_hora_no_lectiva = fhnl.id_hora_no_lectiva ";
$sql .= "WHERE fhnl.id_funcionario = '".$id."' ";
$sql .= "  AND fhnl.id_colegio    = '".$_SESSION['id_colegio']."' ";
$sql .= "  AND fhnl.ano           = '".$ano."' ";
$sql .= "ORDER BY fhnl.orden ASC, fhnl.id ASC";

$consulta = $db->consulta($sql);
if ($db->num_rows($consulta) > 0) {
    while ($row = $db->fetch_array($consulta)) {
        $num_hn_lectiva++;

        $orden = $row['orden']; // clave de agrupador como usas tú

        // === MISMOS CAMPOS QUE YA TENÍAS ===
        $dat_hn_lectiva[$orden]['id']                  = $row['id'];
        $dat_hn_lectiva[$orden]['id_hora_no_lectiva']  = $row['id_hora_no_lectiva'];
        $dat_hn_lectiva[$orden]['horas']               = $row['horas'];

        // === OPCIONALES (no rompen nada si no los usas) ===
        $dat_hn_lectiva[$orden]['nom_hn_lectiva']      = isset($row['nom_hora_no_lectiva']) ? $row['nom_hora_no_lectiva'] : '';
        $dat_hn_lectiva[$orden]['desc_hn_lectiva']     = isset($row['descripcion']) ? $row['descripcion'] : '';
    }
}
$db->LimpiarConsulta();

if ($num_hn_lectiva < 5) {
    $num_hn_lectiva = 5;
}

    // ================================================================================-->
// ====================================================FIN HORAS NO ELECTIVAS -->
// ================================================================================-->
    
// ================================================================================-->
// ========================================================= OTRAS NO DOCENTES -->
// ================================================================================-->
    // =====================
// NO DOCENTES (con JOIN)
// =====================
$num_no_docente = 1;

$sql  = "SELECT 
            nd.id,
            nd.id_funcionario,
            nd.ano,
            nd.descripcion,
            nd.id_colegio,
            nd.id_cargo,
            nd.ht,
            nd.sueldo_base,
            nd.orden,
            nd.valor_hora,
            c.nom_cargo                             AS nom_cargo,        
            fc.hl                                   AS hl_docente,        
            fc.hnl                                  AS hnl_docente,      
            fc.ht                                   AS ht_docente,        
            ct.id_ccosto                            AS id_ccosto_contrato,
            ct.sueldo                               AS sueldo_contrato    
        FROM funcionario_cargo_no_docente AS nd
        LEFT JOIN cargo AS c
               ON c.id_cargo = nd.id_cargo
        LEFT JOIN funcionario_cargo AS fc
               ON fc.id_funcionario = nd.id_funcionario
              AND fc.id_colegio    = nd.id_colegio
              AND fc.ano           = nd.ano
              AND fc.id_cargo      = nd.id_cargo
        LEFT JOIN funcionario_contrato AS ct
               ON ct.id_funcionario = nd.id_funcionario
              AND ct.id_colegio    = nd.id_colegio
        WHERE nd.id_funcionario = '$id'
          AND nd.id_colegio    = '".$_SESSION["id_colegio"]."'
          AND nd.ano           = '$ano'
        ORDER BY nd.orden ASC, nd.id ASC";
$consulta = $db->consulta($sql);
// echo $sql;

if ($db->num_rows($consulta) > 0) {

    while ($row = $db->fetch_array($consulta)) {

        $num_no_docente++;

        // ====== MISMOS CAMPOS QUE YA USAS ======
        $dat_no_docente[$row["orden"]]["id"]           = $row["id"];
        $dat_no_docente[$row["orden"]]["id_cargo"]     = $row["id_cargo"];
        $dat_no_docente[$row["orden"]]["valor_hora"]   = $row["valor_hora"];
        $dat_no_docente[$row["orden"]]["ht"]           = $row["ht"];           // ← este se suma
        $dat_no_docente[$row["orden"]]["sueldo_base"]  = $row["sueldo_base"];
        $dat_no_docente[$row["orden"]]["descripcion"]  = $row["descripcion"];  // ← para mostrar en offcanvas

        // ====== OPCIONALES (no rompen nada si no los usas) ======
        $dat_no_docente[$row["orden"]]["nom_cargo"]         = isset($row["nom_cargo"]) ? $row["nom_cargo"] : "";
        $dat_no_docente[$row["orden"]]["hl_docente"]        = isset($row["hl_docente"]) ? (int)$row["hl_docente"] : 0;
        $dat_no_docente[$row["orden"]]["hnl_docente"]       = isset($row["hnl_docente"]) ? (int)$row["hnl_docente"] : 0;
        $dat_no_docente[$row["orden"]]["ht_docente"]        = isset($row["ht_docente"]) ? (int)$row["ht_docente"] : 0;
        $dat_no_docente[$row["orden"]]["id_ccosto_contrato"]= isset($row["id_ccosto_contrato"]) ? (int)$row["id_ccosto_contrato"] : null;
        $dat_no_docente[$row["orden"]]["sueldo_contrato"]   = isset($row["sueldo_contrato"]) ? $row["sueldo_contrato"] : null;
    }
}
$db->LimpiarConsulta();

if ($num_no_docente < 5) {
    $num_no_docente = 5;
}

    	
// ================================================================================-->
// =======================================================FIN OTRAS NO DOCENTES -->
// ================================================================================-->
// ================================================================================-->
// =======================================================HOORAS TECNICO PEDAGOGICAS -->
// ================================================================================-->
// Datos base desde las tablas nuevas de presupuesto.
$datoHPedagogicas = array(
    "id_colegio"    => $idColegio,
    "tpedagogica01" => ddc_float(isset($distDocente['coordinacion']) ? $distDocente['coordinacion'] : 0),
    "tpedagogica02" => ddc_float(isset($distDocente['htp_jefe_departamento']) ? $distDocente['htp_jefe_departamento'] : 0),
    "tpedagogica03" => ddc_float(isset($distDocente['encargado_utp']) ? $distDocente['encargado_utp'] : 0),
    "detalle"       => isset($distDocente['htp_desc_otras']) ? $distDocente['htp_desc_otras'] : '',
    "tpedagogicato" => ddc_float(isset($distDocente['htp_total']) ? $distDocente['htp_total'] : 0),
    1               => ddc_float(isset($distDocente['hl_asig1']) ? $distDocente['hl_asig1'] : 0),
    2               => ddc_float(isset($distDocente['hl_asig2']) ? $distDocente['hl_asig2'] : 0),
    3               => ddc_float(isset($distDocente['hl_asig3']) ? $distDocente['hl_asig3'] : 0),
    4               => ddc_float(isset($distDocente['hl_electiva']) ? $distDocente['hl_electiva'] : 0),
    99              => ddc_float(isset($distDocente['hl_total']) ? $distDocente['hl_total'] : 0),
);
// $db->CerrarConexion(); // si aquí corresponde en tu flujo

// ================================================================================-->
// ==================================================FIN  HOORAS TECNICO PEDAGOGICAS -->
// ================================================================================-->
   ?>
    <!--<link rel="stylesheet" href="css/bootstrap.min.css" />-->
    <link href="css/dat_det_contrato.css" rel="stylesheet">
    <link rel="stylesheet" href="css/bootstrap.min.css" />
    <link rel="stylesheet" href="css/carga_docente.css">
    <!--<script src="../js/bootstrap.bundle.min.js"></script>-->
    <link rel="stylesheet" type="text/css" href="css/modales.css">
    <script type="text/javascript" src="js/validar.js"></script>
    <script type="text/javascript" src="js/ccosto_cargo.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script> <!-- para el grafico -->
    <script>
window.datDetContratoLegacyCtx = {
    numHnLectiva: <?= (int)$num_hn_lectiva ?>,
    numNoDocente: <?= (int)$num_no_docente ?>,
    sueldo: <?= (float)round($dato["sueldo"] / max(1, ((float)$hor_tra["hpl_num"] + (float)$hor_tra["hpnl_num"])), 0) ?>,
    numCargo: <?= (int)$num_cargo ?>
};
</script>
<script src="personal/js/dat_det_contrato_legacy.js"></script>

          <!--- aca busco el cargo del funcionario  -->
          <?php
require_once __DIR__ . '/../class/contrato.php';
                        // Asumimos disponibles: $id (id_funcionario), $_SESSION['id_colegio'], $ano
                        
                        $db = new MySQL('personal', "", "");
                        
                        // 1) Resolver cargo “base” desde funcionario_contrato y, si existe en funcionario_cargo, tomar el año más reciente.
                        $sqlCargoBase = "
                        SELECT 
                          COALESCE(fc.id_cargo, fct.id_cargo)                    AS id_cargo_resuelto,
                          fc.ano                                                 AS ano_resuelto,
                          c.nom_cargo                                            AS nom_cargo_resuelto,
                          fct.fec_inicio_contrato
                        FROM funcionario_contrato AS fct
                        LEFT JOIN funcionario_cargo AS fc
                          ON fc.id_funcionario = fct.id_funcionario
                         AND fc.id_colegio    = fct.id_colegio
                         AND fc.id_cargo      = fct.id_cargo
                        LEFT JOIN cargo AS c
                          ON c.id_cargo = COALESCE(fc.id_cargo, fct.id_cargo)
                        WHERE fct.id_funcionario = '$id'
                          AND fct.id_colegio    = '".$_SESSION['id_colegio']."'
                        ORDER BY 
                          fc.ano DESC,                  -- prioriza el año más reciente en funcionario_cargo
                          fct.fec_inicio_contrato DESC  -- y si empata/NO hay, toma el contrato más reciente
                        LIMIT 1";
                        
                        $rsBase = $db->consulta($sqlCargoBase);
                        
                        $idCargoFuncionario = 0;   // <-- usarás esto para marcar selected en el <select>
                        $anoCargoFuncionario = null;
                        $nomCargoFuncionario = '';
                        
                        if ($db->num_rows($rsBase) > 0) {
                            $rowBase = $db->fetch_array($rsBase);
                            $idCargoFuncionario = (int)$rowBase['id_cargo_resuelto'];
                            $anoCargoFuncionario = $rowBase['ano_resuelto'];   // puede venir NULL si no hay en funcionario_cargo
                            $nomCargoFuncionario = $rowBase['nom_cargo_resuelto'];
                        }
                        $db->LimpiarConsulta();
                        
                        // 2) Catálogo de cargos para llenar el <select>
                        //    Si quisieras filtrar por ccosto, agrega WHERE c.ccosto = 2811 o <> 2811 según el caso.
                        $dbCat = new MySQL("personal", "", "");
                        $sqlCat = "SELECT *  FROM departamentos ORDER BY id";
                        $rsCat  = $dbCat->consulta($sqlCat);
                        
                        // 3) Construir opciones y dejar seleccionado el cargo del funcionario
                        $opcionesCargo = "<option value='0'>&nbsp;</option>";
                        if ($dbCat->num_rows($rsCat) > 0) {
                            while ($c = $dbCat->fetch_array($rsCat)) {
                                $idC   = (int)$c['nombre'];
                                $texto = htmlspecialchars($c['nombre_corto'], ENT_QUOTES, 'UTF-8');
                                $sel   = ($idC === $idCargoFuncionario) ? " selected" : "";
                                $opcionesCargo .= "<option value='{$idC}'{$sel}>{$texto}</option>";
                            }
                        }
                        $dbCat->LimpiarConsulta();
                        
                        // (Opcional) Si quieres ver qué resolvió:
                ?>


    <div class="detalle-docente-shell mt-2">
        <div class="detalle-docente-header">
            <h1 class="detalle-docente-nombre">
                <?= htmlspecialchars(
                        $dat_persona->nombre . ' ' . $dat_persona->apaterno . ' ' . $dat_persona->amaterno,
                        ENT_QUOTES | ENT_SUBSTITUTE,
                        'UTF-8'
                      ) ?>
            </h1>
            <div class="detalle-docente-meta">
                <span class="detalle-docente-chip">
                    <i class="bi bi-person-vcard"></i>
                    RUT: <?= htmlspecialchars($dat_persona->run, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                </span>
                <span class="detalle-docente-chip">
                    <i class="bi bi-calendar3"></i>
                    Periodo <?= (int)$ano ?>
                </span>
            </div>
        </div>
        <div class="detalle-docente-body">
            <form action="personal/grabar_det_contrato.php" name="formulario" id="formulario" method="post">
                <input type="hidden" name="seccion" id="seccion" value="" />
                <input type="hidden" name="borrar" id="borrar" value="" />

    <div class="row mt-1">
        <!-- Acordeon Principal -->
        <!-- <div class="accordion mb-3" id="acordeonDocente1"> -->
            <!-- <div class="accordion-item"> -->
           
                <div id="collapse_asig1_9" class="accordion-collapse collapse show" aria-labelledby="heading_asig1_9">
                    <div class="accordion-body">
                        <!-- *************************************************** Menus -->
                        <section class="carga-docente-card">
                            <div class="carga-docente-layout">

<?php

$gruposCargaDocente = obtenerGruposCargaDocente($db);

?>

<?php require __DIR__ . '/carga_docente/tabs_carga_docente.php'; ?>
                        <!-- *************************************************** Menus -->

                        <div class="tab-pane fade show active carga-docente-content" id="cargoDocente" role="tabpanel" aria-labelledby="tab-cargoDocente">
                            <div class="tab-content mt-3" id="tabsAsig1Content">

                                <!--================================================================================ -->
                                <!-- CLASIFICACION DOCENTE (1) -->
                                <!--================================================================================ -->
                                <div class="tab-pane fade show active" id="clasificacionProfesor" role="tabpanel"
                                    aria-labelledby="tab-clasificacionProfesor">
                                    <div class="accordion" id="accordionCargoDocente">
                                        <div class="accordion-item">
                                            <div id="collapseClasificacion" class="accordion-collapse collapse show"
                                                aria-labelledby="headingClasificacion"
                                                data-bs-parent="#accordionCargoDocente">
                                                <div class="accordion-body">
                                                    <form id="formClasificacionProfesor" name="formulario">
                                                        <div class="table-responsive table-responsive-fix"
                                                            id="scrollTablaClasificacion">
                                                            <table class="table table-bordered table-fixed text-center tabla-clasificacion-docente">
                                                                <thead class="table-light">
                                                                    <tr>
                                                                        <!-- <th
                                                                            class="col-id sticky-col sticky-id bg-light text-center">
                                                                            N°</th> -->
                                                                        <?php
require_once __DIR__ . '/../class/contrato.php';
                                                                    /* ===== Helpers de debug ===== */
                                                                    $DBG = function($title, $msg){
                                                                      echo "<div class='alert alert-danger p-2 my-2'><strong>{$title}:</strong> <code>".htmlspecialchars($msg, ENT_QUOTES, 'UTF-8')."</code></div>";
                                                                    };
                                                                        // $_SESSION['id_colegio'] = 10;
                                                                    $idFuncionario = (int)$id;
                                                                    $idColegio     = (int)$_SESSION['id_colegio'];
                                                                    $anoInt        = (int)$ano;
                                                                
                                                                    /* ===== Catálogo de departamentos ===== */
                                                                    $catalogoDeptos = array();
                                                                    $sqlDept = "SELECT id, nombre, nombre_corto FROM departamentos ORDER BY id ";
                                                                    $rsDept  = $db->consulta($sqlDept);
                                                                    if ($rsDept === false) {
                                                                      $DBG('ERROR SQL (catálogo departamentos)', $sqlDept);
                                                                    } else {
                                                                      while ($d = $db->fetch_array($rsDept)) {
                                                                        $catalogoDeptos[(int)$d['id']] = array(
                                                                          'nombre' => trim((string)$d['nombre']),
                                                                          'corto'  => trim((string)$d['nombre_corto'])
                                                                        );
                                                                      }
                                                                      if (method_exists($db,'LimpiarConsulta')) { $db->LimpiarConsulta(); }
                                                                    }
                                                                
                                                                    /* ===== Selección SOLO desde CLASIFICACION_PROFESOR ===== */
                                                                    $idsSeleccion = array(0,0,0);
                                                                    $sqlCD_sel = "
                                                                      SELECT asignatura_1, asignatura_2, asignatura_3, electivo_depto
                                                                      FROM clasificacion_docente
                                                                      WHERE id_funcionario = {$idFuncionario}
                                                                        AND id_colegio     = {$idColegio}
                                                                        AND ano            = {$anoInt}
                                                                      LIMIT 1
                                                                    ";
                                                                    $rsCD_sel = $db->consulta($sqlCD_sel);
                                                                    if ($rsCD_sel === false) {
                                                                      $DBG('ERROR SQL (leer asignaturas de clasificacion_docente)', $sqlCD_sel);
                                                                    } else {
                                                                      if ($row = $db->fetch_array($rsCD_sel)) {
                                                                        // En tu modelo, asignatura_X guarda el ID de departamento
                                                                        $idsSeleccion[0] = isset($row['asignatura_1']) ? (int)$row['asignatura_1'] : 0;
                                                                        $idsSeleccion[1] = isset($row['asignatura_2']) ? (int)$row['asignatura_2'] : 0;
                                                                        $idsSeleccion[2] = isset($row['asignatura_3']) ? (int)$row['asignatura_3'] : 0;
                                                                        $idsSeleccion[3] = isset($row['electivo_depto']) ? (int)$row['electivo_depto'] : 0;

                                                                      }
                                                                      if (method_exists($db,'LimpiarConsulta')) { $db->LimpiarConsulta(); }
                                                                    }
$opciones1 = buildOptionsDeptos($catalogoDeptos, (int)$idsSeleccion[0]);
                                                                    $opciones2 = buildOptionsDeptos($catalogoDeptos, (int)$idsSeleccion[1]);
                                                                    $opciones3 = buildOptionsDeptos($catalogoDeptos, (int)$idsSeleccion[2]);
                                                                    $opciones4 = buildOptionsDeptos($catalogoDeptos, (int)$idsSeleccion[3]);

                                                                
                                                                    /* Cabeceras informativas (muestran corto si existe) */
                                                                    $cab1 = isset($catalogoDeptos[$idsSeleccion[0]])
                                                                              ? ($catalogoDeptos[$idsSeleccion[0]]['corto'] ?: $catalogoDeptos[$idsSeleccion[0]]['nombre'])
                                                                              : '---';
                                                                    $cab2 = isset($catalogoDeptos[$idsSeleccion[1]])
                                                                              ? ($catalogoDeptos[$idsSeleccion[1]]['corto'] ?: $catalogoDeptos[$idsSeleccion[1]]['nombre'])
                                                                              : '---';
                                                                    $cab3 = isset($catalogoDeptos[$idsSeleccion[2]])
                                                                              ? ($catalogoDeptos[$idsSeleccion[2]]['corto'] ?: $catalogoDeptos[$idsSeleccion[2]]['nombre'])
                                                                              : '---';
                                                                              
                                                                              
                                                                    $departamento="Depto";
                                                                    ?>

                                                                        <th
                                                                            class="sticky-col sticky-asignatura bg-light text-center">
                                                                            <i class="text-muted th-2line"
                                                                                title="Departamento asignado.">
                                                                                <span><?= htmlspecialchars(ddc_cabecera($cabecerasDistribucion, 'CLASIFICACION_PROFESOR', 2, 'Asignatura / Depto 1'), ENT_QUOTES, 'UTF-8') ?></span>
                                                                            </i>
                                                                        </th>
                                                                        <th
                                                                            class="sticky-col sticky-asignatura bg-light text-center">
                                                                            <i class="text-muted th-2line"
                                                                                title="Departamento asignado.">
                                                                                <span><?= htmlspecialchars(ddc_cabecera($cabecerasDistribucion, 'CLASIFICACION_PROFESOR', 3, 'Asignatura / Depto 2'), ENT_QUOTES, 'UTF-8') ?></span>
                                                                            </i>
                                                                        </th>
                                                                        <th
                                                                            class="sticky-col sticky-asignatura bg-light text-center">
                                                                            <i class="text-muted th-2line"
                                                                                title="Departamento asignado.">
                                                                                <span><?= htmlspecialchars(ddc_cabecera($cabecerasDistribucion, 'CLASIFICACION_PROFESOR', 4, 'Asignatura / Depto 3'), ENT_QUOTES, 'UTF-8') ?></span>
                                                                            </i>
                                                                        </th>
                                                                        <th class="sticky-col sticky-asignatura bg-light text-center"
                                                                            style="width: 120px;">
                                                                            <i class="text-muted th-2line"
                                                                                title="Departamento asignado.">
                                                                                <span><?= htmlspecialchars(ddc_cabecera($cabecerasDistribucion, 'CLASIFICACION_PROFESOR', 5, 'Electivo (Depto)'), ENT_QUOTES, 'UTF-8') ?></span>
                                                                            </i>
                                                                        </th>




                                                                        <th class="col-total-horas text-center">
                                                                            <div
                                                                                class="d-inline-flex align-items-center gap-1">
                                                                                <i class="text-muted"
                                                                                    data-bs-toggle="tooltip"
                                                                                    title="Comparación entre Horas Total de esta pestaña y el HT original del contrato.">
                                                                                    <?= htmlspecialchars(ddc_cabecera($cabecerasDistribucion, 'CLASIFICACION_PROFESOR', 11, 'Horas Totales'), ENT_QUOTES, 'UTF-8') ?>
                                                                                </i>

                                                                                
                                                                            </div>
                                                                        </th>
                                                                        <!-- <th class="col-total-horas">
                                                                            <div
                                                                                class="d-inline-flex align-items-center justify-content-start gap-2">
                                                                                <i class="text-muted th-2line"
                                                                                    data-bs-toggle="tooltip"
                                                                                    title="Comparación entre Horas Total de esta pestaña y el HT original del contrato.">
                                                                                    Horas 22qqqq
                                                                                </i>
                                                                                <button type="button"
                                                                                    class="btn btn-link p-0 m-0 align-middle info-val"
                                                                                    data-bs-toggle="popover"
                                                                                    data-bs-trigger="click"
                                                                                    data-bs-placement="bottom"
                                                                                    data-bs-html="true"
                                                                                    title="¿Qué incluye este total?"
                                                                                    data-bs-content="
                                                                                    &lt;ul class='mb-0 ps-3'&gt;
                                                                                        &lt;li&gt;Máximo permitido: &lt;strong&gt;54.99&lt;/strong&gt; horas.&lt;/li&gt;
                                                                                        &lt;li&gt;Hasta &lt;strong&gt;2 decimales&lt;/strong&gt;.&lt;/li&gt;
                                                                                        &lt;li&gt;Solo dígitos y &lt;code&gt;.&lt;/code&gt; como separador decimal.&lt;/li&gt;
                                                                                        &lt;li&gt;Si te pasas: &lt;em&gt;zumbido&lt;/em&gt; + borde rojo y bloquea la tecla.&lt;/li&gt;
                                                                                        &lt;li&gt;Al salir del campo: se formatea a &lt;strong&gt;2 decimales&lt;/strong&gt;.&lt;/li&gt;
                                                                                        &lt;li&gt;Se bloquea el &lt;em&gt;pegado&lt;/em&gt; con formato inválido.&lt;/li&gt;
                                                                                    &lt;/ul&gt;">
                                                                                    <i class="bi bi-info-circle-fill"
                                                                                        aria-label="Detalle del total"></i>
                                                                                </button>


                                                                            </div>
                                                                        </th> -->




                                                                        <th class="col-m text-center"><i
                                                                                class="text-muted"
                                                                                title="Profesor Jefe"><?= htmlspecialchars(ddc_cabecera($cabecerasDistribucion, 'CLASIFICACION_PROFESOR', 6, 'Profesor Jefe'), ENT_QUOTES, 'UTF-8') ?></i></th>
                                                                        <th class="col-m text-center"><i
                                                                                class="text-muted"
                                                                                title="Jefe Departamento"><?= htmlspecialchars(ddc_cabecera($cabecerasDistribucion, 'CLASIFICACION_PROFESOR', 7, 'Jefe Depto.'), ENT_QUOTES, 'UTF-8') ?></i></th>
                                                                        <th class="col-m text-center"><i
                                                                                class="text-muted"
                                                                                title="Coordinador"><?= htmlspecialchars(ddc_cabecera($cabecerasDistribucion, 'CLASIFICACION_PROFESOR', 8, 'Coordinador'), ENT_QUOTES, 'UTF-8') ?></i></th>
                                                                        <th class="col-m text-center"><i
                                                                                class="text-muted"
                                                                                title="Tipo de Coordinación"><?= htmlspecialchars(ddc_cabecera($cabecerasDistribucion, 'CLASIFICACION_PROFESOR', 9, 'Tipo Coordinador'), ENT_QUOTES, 'UTF-8') ?></i></th>
                                                                        <th class="col-m text-center"><i
                                                                                class="text-muted"
                                                                                title="Ciclo/Nivel"><?= htmlspecialchars(ddc_cabecera($cabecerasDistribucion, 'CLASIFICACION_PROFESOR', 10, 'Ciclo'), ENT_QUOTES, 'UTF-8') ?></i></th>
                                                                    </tr>
                                                                </thead>

                                                                <tbody id="tbodyClasificacionProfesor">
                                                                    <?php
require_once __DIR__ . '/../class/contrato.php';
                                                                          $horasTotalVal = ddc_fmt(isset($distDocente['horas_total']) ? $distDocente['horas_total'] : 0);
                                                                          $profJefeVal   = isset($distDocente['prof_jefe']) ? (int)$distDocente['prof_jefe'] : 2;
                                                                          $jefeDptoVal   = isset($distDocente['jefe_departamento']) ? (int)$distDocente['jefe_departamento'] : 2;
                                                                          $coordVal      = isset($distDocente['coordinador']) ? (int)$distDocente['coordinador'] : 2;
                                                                          $tipoCoordId   = isset($distDocente['id_tipo_coordinador']) ? (int)$distDocente['id_tipo_coordinador'] : 0;
                                                                          $idCicloRow    = isset($distDocente['id_nivel_educativo']) ? (int)$distDocente['id_nivel_educativo'] : 0;
                                                                          // Catálogos seguros (sin sintaxis corta [])
                                                                      // ====== Cargar catálogo: tipo_coordinador (id, nombre, orden) ======
                                                                        $optsTipoCoord = array();
                                                                        $sqlTC = "SELECT id, nombre FROM tipo_coordinador ORDER BY orden ASC, nombre ASC";
                                                                        $rsTC  = $db->consulta($sqlTC);
                                                                        if ($rsTC) {
                                                                            while ($row = $db->fetch_array($rsTC)) {
                                                                                $idTC = (int)$row['id'];
                                                                                $nom  = isset($row['nombre']) ? trim($row['nombre']) : '';
                                                                                if ($idTC > 0 && $nom !== '') {
                                                                                    $optsTipoCoord[$idTC] = $nom;
                                                                                }
                                                                            }
                                                                        }
                                                                        
                                                                        // (Opcional) Cargar catálogo: nivel_educativo si aún no lo tienes
                                                                        if (!isset($optsCiclo) || empty($optsCiclo)) {
                                                                            $optsCiclo = array();
                                                                            $sqlNE = "SELECT id_nivel_educativo AS id, nom_nivel_educativo AS nombre FROM nivel_educativo ORDER BY nom_nivel_educativo ASC";
                                                                            $rsNE  = $db->consulta($sqlNE);
                                                                            if ($rsNE) {
                                                                                while ($row = $db->fetch_array($rsNE)) {
                                                                                    $idN = (int)$row['id'];
                                                                                    $nom = isset($row['nombre']) ? trim($row['nombre']) : '';
                                                                                    if ($idN > 0 && $nom !== '') {
                                                                                        $optsCiclo[$idN] = $nom;
                                                                                    }
                                                                                }
                                                                            }
                                                                        

                                                                        }
                                                                          if (!isset($optsCiclo)     || empty($optsCiclo))     { $optsCiclo     = array(); }
                                                                        
                                                                          $i = 1; $st_i = str_pad($i, 2, '0', STR_PAD_LEFT);
                                                                        ?>
                                                                    <tr>
                                                                        <!-- <td class="sticky-col sticky-id bg-light">
                                                                            <?= $i ?></td> -->
                                                                        <!-- Asignaturas -->
                                                                        <td
                                                                            class="sticky-col sticky-asignatura bg-light">
                                                                            <select name="asignatura01"
                                                                                id="asignatura_01"
                                                                                class="form-select"><?= $opciones1 ?></select>
                                                                        </td>
                                                                        <td
                                                                            class="sticky-col sticky-asignatura bg-light">
                                                                            <select name="asignatura02"
                                                                                id="asignatura_02"
                                                                                class="form-select"><?= $opciones2 ?></select>
                                                                        </td>
                                                                        <td
                                                                            class="sticky-col sticky-asignatura bg-light">
                                                                            <select name="asignatura03"
                                                                                id="asignatura_03"
                                                                                class="form-select"><?= $opciones3 ?></select>
                                                                        </td>
                                                                        <td
                                                                            class="sticky-col sticky-asignatura bg-light">
                                                                            <select name="electivoDepartamento"
                                                                                id="electivoDepartamento"
                                                                                class="form-select"><?= $opciones4 ?></select>
                                                                        </td>
                                                                        <!-- Horas Total -->
                                                                        <td class="col-total-horas">
                                                                            <input type="text"
                                                                                class="form-control text-center"
                                                                                name="totalHoras<?= $st_i ?>"
                                                                                id="totalHoras01"
                                                                                value="<?= htmlspecialchars($horasTotalVal, ENT_QUOTES, 'UTF-8') ?>"
                                                                                inputmode="decimal"
                                                                                pattern="\d+(\.\d{1,2})?"
                                                                                data-maxint="54"
                                                                                onkeypress="return ingdecimal(event,this)"
                                                                                onpaste="return validarPegado(event,this)"
                                                                                onblur="formatearHoras(this)">
                                                                        </td>

                                                                        <!-- <td class="col-total-horas">
                                                                            <input type="text"
                                                                                class="form-control text-center"
                                                                                name="horasCronologicas<?= $st_i ?>"
                                                                                id="horasCronologicas01" value=""
                                                                                inputmode="decimal"
                                                                                pattern="\d+(\.\d{1,2})?"
                                                                                data-maxint="54"
                                                                                onkeypress="return ingdecimal(event,this)"
                                                                                onpaste="return validarPegado(event,this)"
                                                                                onblur="formatearHoras(this)">
                                                                        </td> -->
                                                                        <!-- Profesor Jefe (1/0/2) -->
                                                                        <!-- Normaliza valores: si no es 1/2, deja 2 -->
                                                                        <?php
require_once __DIR__ . '/../class/contrato.php';
                                                                          $pj = (in_array((int)$profJefeVal, [1,2]) ? (int)$profJefeVal : 2);
                                                                          $jd = (in_array((int)$jefeDptoVal, [1,2]) ? (int)$jefeDptoVal : 2);
                                                                          $co = (in_array((int)$coordVal,     [1,2]) ? (int)$coordVal     : 2);
                                                                        ?>

                                                                        <td>
                                                                            <select name="profJefe<?= $st_i ?>"
                                                                                id="profJefe<?= $st_i ?>"
                                                                                class="form-select" required>
                                                                                <option value="1"
                                                                                    <?= $pj === 1 ? 'selected' : '' ?>>
                                                                                    Sí</option>
                                                                                <option value="2"
                                                                                    <?= $pj === 2 ? 'selected' : '' ?>>
                                                                                    No</option>
                                                                            </select>
                                                                        </td>

                                                                        <td>
                                                                            <select name="jefeDpto<?= $st_i ?>"
                                                                                id="jefeDpto<?= $st_i ?>"
                                                                                class="form-select" required>
                                                                                <option value="1"
                                                                                    <?= $jd === 1 ? 'selected' : '' ?>>
                                                                                    Sí</option>
                                                                                <option value="2"
                                                                                    <?= $jd === 2 ? 'selected' : '' ?>>
                                                                                    No</option>
                                                                            </select>
                                                                        </td>

                                                                        <td>
                                                                            <select name="coord<?= $st_i ?>"
                                                                                id="coord<?= $st_i ?>"
                                                                                class="form-select" required>
                                                                                <option value="1"
                                                                                    <?= $co === 1 ? 'selected' : '' ?>>
                                                                                    Sí</option>
                                                                                <option value="2"
                                                                                    <?= $co === 2 ? 'selected' : '' ?>>
                                                                                    No</option>
                                                                            </select>
                                                                        </td>

                                                                        <!-- Tipo Coordinador -->
                                                                        <td>
                                                                            <select name="tipoCoord<?= $st_i ?>"
                                                                                id="tipoCoord<?= $st_i ?>"
                                                                                class="form-select">
                                                                                <option value="0"
                                                                                    <?= ($tipoCoordId === 0) ? 'selected' : '' ?>>
                                                                                    Sin Coordinador</option>
                                                                                <?php
require_once __DIR__ . '/../class/contrato.php'; if (!empty($optsTipoCoord)): ?>
                                                                                <?php
require_once __DIR__ . '/../class/contrato.php'; foreach ($optsTipoCoord as $idTC => $nomTC): ?>
                                                                                <option value="<?= (int)$idTC ?>"
                                                                                    <?= ($tipoCoordId === (int)$idTC) ? 'selected' : '' ?>>
                                                                                    <?= htmlspecialchars($nomTC, ENT_QUOTES, 'UTF-8') ?>
                                                                                </option>
                                                                                <?php
require_once __DIR__ . '/../class/contrato.php'; endforeach; ?>
                                                                                <?php
require_once __DIR__ . '/../class/contrato.php'; else: ?>
                                                                                <option value="" disabled>(Sin tipos
                                                                                    configurados)</option>
                                                                                <?php
require_once __DIR__ . '/../class/contrato.php'; endif; ?>
                                                                            </select>
                                                                        </td>

                                                                        <!-- Ciclo/Nivel Educativo -->
                                                                        <td>
                                                                            <select name="ciclo<?= $st_i ?>"
                                                                                id="ciclo01" class="form-select">
                                                                                <option value="0"
                                                                                    <?= $idCicloRow ? '' : 'selected' ?>>
                                                                                    Sin Ciclo;</option>
                                                                                <?php
require_once __DIR__ . '/../class/contrato.php'; foreach ($optsCiclo as $idN => $nomN): ?>
                                                                                <option value="<?= (int)$idN ?>"
                                                                                    <?= ($idCicloRow === (int)$idN) ? 'selected' : '' ?>>
                                                                                    <?= htmlspecialchars($nomN, ENT_QUOTES, 'UTF-8') ?>
                                                                                </option>
                                                                                <?php
require_once __DIR__ . '/../class/contrato.php'; endforeach; ?>
                                                                            </select>
                                                                        </td>

                                                                    </tr>

                                                                </tbody>

                                                            </table>

                                                        </div>

                                                        <div class="text-end mt-2">
                                                            <button type="button" class="btn btn-primary w-100 mt-2"
                                                                onclick="guardarClasificacionProfesor(<?= $id ?>, <?= $_SESSION['id_colegio'] ?>, <?= $ano ?>)">
                                                                Guardar Clasificación Docente
                                                            </button>






                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>


                                



                                <!--================================================================================ -->
                                <!--para dejar la pestaña abierta siempre===========================================-->
                                <!--================================================================================ -->
                                










                                <!--================================================================================ -->
                                <!--HORAS ELECTIVAS   (2)-->
                                <!--================================================================================ -->
                                <div class="tab-pane fade show" id="electivas" role="tabpanel"
                                    aria-labelledby="tab-electivas">
                                    <?php
require_once __DIR__ . '/../class/contrato.php';
                                            $n = 1;
                                            $idFuncionario = (int)$id;
                                          ?>
                                    <div class="accordion" id="accordionCargoDocente">
                                        <div class="accordion-item">
                                            <div id="collapseClasificacion" class="accordion-collapse collapse show"
                                                aria-labelledby="headingClasificacion"
                                                data-bs-parent="#accordionCargoDocente">
                                                <div class="accordion-body">
                                                    <form id="formLectivaEditable">
                                                        <div class="table-responsive table-responsive-fix"
                                                            id="scrollTablaLectiva">
                                                            <table class="table table-bordered table-fixed text-center">
                                                                <thead class="table-light">
                                                                    <tr>

                                                                        <?php
require_once __DIR__ . '/../class/contrato.php';
                                                                                              // Traer ids de asignaturas desde clasificacion_docente
                                                        $sqlAsigs = "
                                                            SELECT asignatura_1, asignatura_2, asignatura_3
                                                            FROM clasificacion_docente
                                                            WHERE id_funcionario = {$idFuncionario}
                                                              AND id_colegio     = {$idColegio}
                                                              AND ano            = {$anoInt}
                                                            LIMIT 1
                                                        ";
                                                        $rsAsigs = $db->consulta($sqlAsigs);
                                                        $ids = [0,0,0];
                                                        if ($rsAsigs && ($row = $db->fetch_array($rsAsigs))) {
                                                            $ids[0] = (int)$row['asignatura_1'];
                                                            $ids[1] = (int)$row['asignatura_2'];
                                                            $ids[2] = (int)$row['asignatura_3'];
                                                        }
                                                        if (method_exists($db,'LimpiarConsulta')) { $db->LimpiarConsulta(); }
                                                        
                                                        // Catálogo deptos
                                                        $catalogoDeptos = [];
                                                        $rsDept = $db->consulta("SELECT id, COALESCE(NULLIF(nombre_corto,''),nombre) AS nom_corto FROM departamentos");
                                                        if ($rsDept) {
                                                          while ($d = $db->fetch_array($rsDept)) {
                                                            $catalogoDeptos[(int)$d['id']] = $d['nom_corto'];
                                                          }
                                                          if (method_exists($db,'LimpiarConsulta')) { $db->LimpiarConsulta(); }
                                                        }
                                                        
                                                        // Armar cabeceras: si id=0 → fallback
                                                        $deptosHdr = [];
                                                        for ($i=0; $i<3; $i++) {
                                                            if ($ids[$i] > 0 && isset($catalogoDeptos[$ids[$i]])) {
                                                                $deptosHdr[$i] = $catalogoDeptos[$ids[$i]];
                                                            } else {
                                                                $deptosHdr[$i] = '---';
                                                            }
                                                        }
                                                        
                                                                                                                ?>






                                                                        <?php
require_once __DIR__ . '/../class/contrato.php'; for ($i=0; $i<3; $i++): ?>
                                                                        <th
                                                                            class="sticky-col sticky-asignatura bg-light text-center">
                                                                            <i class="text-muted th-2line">
                                                                                <span><?= htmlspecialchars(ddc_cabecera($cabecerasDistribucion, 'HORAS_LECTIVAS', $i + 1, 'Horas Lectivas asigna '.($i + 1)), ENT_QUOTES, 'UTF-8') ?></span>
                                                                            </i>
                                                                        </th>
                                                                        <?php
require_once __DIR__ . '/../class/contrato.php'; endfor; ?>





                                                                        <!-- Columnas HL en 2 líneas donde hace falta -->

                                                                        <th class="col-sm text-center">
                                                                            <i class="text-muted th-2line"
                                                                                title="hl_02">
                                                                                <span><?= htmlspecialchars(ddc_cabecera($cabecerasDistribucion, 'HORAS_LECTIVAS', 4, 'Horas Lectivas Electivos'), ENT_QUOTES, 'UTF-8') ?></span>
                                                                            </i>
                                                                        </th>
                                                                        <th class="col-sm text-center">
                                                                            <i class="text-muted th-2line"
                                                                                title="hl_03">
                                                                                <span><?= htmlspecialchars(ddc_cabecera($cabecerasDistribucion, 'HORAS_LECTIVAS', 6, 'Horas Acompañamiento / Co-teacher'), ENT_QUOTES, 'UTF-8') ?></span>
                                                                            </i>
                                                                        </th>
                                                                        <th class="col-sm text-center">
                                                                            <i class="text-muted th-2line"
                                                                                title="hl_04">
                                                                                <span><?= htmlspecialchars(ddc_cabecera($cabecerasDistribucion, 'HORAS_LECTIVAS', 5, 'Hra. Form. / asamblea'), ENT_QUOTES, 'UTF-8') ?></span>
                                                                            </i>
                                                                        </th>

                                                                        <!-- Total a la derecha, destacado y sticky -->
                                                                        <th
                                                                            class="col-total col-total-horas sticky-total text-center">
                                                                            <i class="text-muted th-2line"
                                                                                title="H. Lect + H. Elect + Acom/Co-T">
                                                                                <span><?= htmlspecialchars(ddc_cabecera($cabecerasDistribucion, 'HORAS_LECTIVAS', 8, 'Total Horas Lectivas'), ENT_QUOTES, 'UTF-8') ?></span>
                                                                                <button type="button"
                                                                                    class="btn btn-link p-0 m-0 align-middle info-val"
                                                                                    data-bs-toggle="popover"
                                                                                    data-bs-trigger="click"
                                                                                    data-bs-placement="bottom"
                                                                                    data-bs-html="true"
                                                                                    title="¿Qué incluye este total?"
                                                                                    data-bs-content="
                                                                          <ul class='mb-0 ps-3'>
                                                                            <li>Máximo permitido: <strong>54.99</strong> horas.</li>
                                                                            <li>Hasta <strong>2 decimales</strong>.</li>
                                                                            <li>Solo dígitos y <code>.</code> como separador decimal.</li>
                                                                            <li>Si te pasas: <em>zumbido</em> + borde rojo y bloquea la tecla.</li>
                                                                            <li>Al salir del campo: se formatea a <strong>2 decimales</strong>.</li>
                                                                            <li>Se bloquea el <em>pegado</em> con formato inválido.</li>
                                                                          </ul>">
                                                                                    <i class="bi bi-info-circle-fill"
                                                                                        aria-label="Detalle del total"></i>
                                                                                </button>
                                                                            </i>
                                                                        </th>
                                                                    </tr>
                                                                </thead>

                                                                <?php
require_once __DIR__ . '/../class/contrato.php';
                                                        /* ====== SELECTS: catálogo con nombre_corto + preselección de 3 deptos del funcionario ====== */
                                                        // Catálogo
                                                        $catalogoDeptos = [];
                                                        $rsCat = $db->consulta("
                                                          SELECT id, COALESCE(NULLIF(TRIM(nombre_corto),''), nombre) AS nom_corto
                                                          FROM departamentos
                                                          ORDER BY id
                                                        ");
                                                        
                                                        if ($rsCat) {
                                                          while ($c = $db->fetch_array($rsCat)) {
                                                            $catalogoDeptos[(int)$c['id']] = (string)$c['nom_corto'];
                                                          }
                                                          if (method_exists($db,'LimpiarConsulta')) { $db->LimpiarConsulta(); }
                                                        }
                                        
                                                        // Preselección (hasta 3)
                                                        $selDeptos = [];
                                                        $rsDep = $db->consulta("
                                                          SELECT d.id
                                                          FROM funcionarios_departamentos fd
                                                          INNER JOIN departamentos d ON d.id = fd.departamento_id
                                                          WHERE fd.funcionario_id = '$idFuncionario'
                                                          ORDER BY fd.id ASC
                                                          LIMIT 3
                                                        ");
                                                        if ($rsDep) {
                                                          while ($r = $db->fetch_array($rsDep)) { $selDeptos[] = (int)$r['id']; }
                                                          if (method_exists($db,'LimpiarConsulta')) { $db->LimpiarConsulta(); }
                                                        }
                                                        $selDeptos = array_pad($selDeptos, 3, 0);
                                        
                                                        // Construir <option> para cada select
                                                        $opciones1 = "<option value='0'".($selDeptos[0]===0?" selected":"").">---</option>";
                                                        $opciones2 = "<option value='0'".($selDeptos[1]===0?" selected":"").">---</option>";
                                                        $opciones3 = "<option value='0'".($selDeptos[2]===0?" selected":"").">---</option>";
                                                        foreach ($catalogoDeptos as $idD => $txt) {
                                                          $safe = htmlspecialchars($txt, ENT_QUOTES, 'UTF-8');
                                                          $opciones1 .= "<option value='{$idD}'".($idD===$selDeptos[0]?" selected":"").">$safe</option>";
                                                          $opciones2 .= "<option value='{$idD}'".($idD===$selDeptos[1]?" selected":"").">$safe</option>";
                                                          $opciones3 .= "<option value='{$idD}'".($idD===$selDeptos[2]?" selected":"").">$safe</option>";
                                                        }
                                                        ?>
                                                                <?php
require_once __DIR__ . '/../class/contrato.php';
                                                              $idFuncionario = (int)$id;
                                                              $idColegio     = (int)$_SESSION['id_colegio'];
                                                              $anoInt        = (int)$ano;
                                                            
                                                              // valores por defecto
                                                        $hl_asig1 = $hl_asig2 = $hl_asig3 = $hl_electiva = $hl_acomp = $hl_form = 0.00;
                                                        $hl_total = 0.00;
                                                        
                                                              $hl_asig1    = ddc_float(isset($distDocente['hl_asig1']) ? $distDocente['hl_asig1'] : 0);
                                                              $hl_asig2    = ddc_float(isset($distDocente['hl_asig2']) ? $distDocente['hl_asig2'] : 0);
                                                              $hl_asig3    = ddc_float(isset($distDocente['hl_asig3']) ? $distDocente['hl_asig3'] : 0);
                                                              $hl_electiva = ddc_float(isset($distDocente['hl_electiva']) ? $distDocente['hl_electiva'] : 0);
                                                              $hl_acomp    = ddc_float(isset($distDocente['hl_acomp_coach']) ? $distDocente['hl_acomp_coach'] : 0);
                                                              $hl_form     = ddc_float(isset($distDocente['hl_form_asamblea']) ? $distDocente['hl_form_asamblea'] : 0);
                                                              $hl_turno    = ddc_float(isset($distDocente['hl_turno_lectura']) ? $distDocente['hl_turno_lectura'] : 0);
                                                              $hl_total    = ddc_float(isset($distDocente['hl_total']) ? $distDocente['hl_total'] : 0);
                                                            
                                                              // Si el total guardado está vacío o desfasado, recalcúlalo
                                                              $calc_total = $hl_asig1 + $hl_asig2 + $hl_asig3 + $hl_electiva + $hl_acomp + $hl_form;
                                                              if (abs($calc_total - $hl_total) > 0.01) { $hl_total = $calc_total; }
                                                            
                                                              // helper de formateo
                                                            // helper de formateo (compatible con PHP < 7.4)
                                                            $fmt = function($x) {
                                                              return number_format((float)$x, 2, '.', '');
                                                            };
                                                            ?>

                                                                <tbody id="cuerpoTablaLectiva">

                                                                    <tr>
                                                                        <!--<td class="col-id sticky-id bg-light text-center"><?= $n ?></td>-->

                                                                        <td
                                                                            class="sticky-col sticky-asignatura bg-light">
                                                                            <input type="text" min="0"
                                                                                class="form-control text-center hl-in"
                                                                                name="<?= 'hl_02_'.$n; ?>"
                                                                                id="HorasElectivasAsignatura_1"
                                                                                value="<?= $fmt($hl_asig1) ?>"
                                                                                inputmode="decimal"
                                                                                pattern="\d+(\.\d{1,2})?"
                                                                                data-maxint="54"
                                                                                onkeypress="return ingdecimal(event,this)"
                                                                                onpaste="return validarPegado(event,this)"
                                                                                onblur="formatearHoras(this)"
                                                                                oninput="sumar_hl(this)">
                                                                        </td>

                                                                        <td
                                                                            class="sticky-col sticky-asignatura bg-light">
                                                                            <input type="text" min="0"
                                                                                class="form-control text-center hl-in"
                                                                                name="<?= 'hl_02_'.$n; ?>"
                                                                                id="HorasElectivasAsignatura_2"
                                                                                value="<?= $fmt($hl_asig2) ?>"
                                                                                inputmode="decimal"
                                                                                pattern="\d+(\.\d{1,2})?"
                                                                                data-maxint="54"
                                                                                onkeypress="return ingdecimal(event,this)"
                                                                                onpaste="return validarPegado(event,this)"
                                                                                onblur="formatearHoras(this)"
                                                                                oninput="sumar_hl(this)">
                                                                        </td>

                                                                        <td
                                                                            class="sticky-col sticky-asignatura bg-light">
                                                                            <input type="text" min="0"
                                                                                class="form-control text-center hl-in"
                                                                                name="<?= 'hl_02_'.$n; ?>"
                                                                                id="HorasElectivasAsignatura_3"
                                                                                value="<?= $fmt($hl_asig3) ?>"
                                                                                inputmode="decimal"
                                                                                pattern="\d+(\.\d{1,2})?"
                                                                                data-maxint="54"
                                                                                onkeypress="return ingdecimal(event,this)"
                                                                                onpaste="return validarPegado(event,this)"
                                                                                onblur="formatearHoras(this)"
                                                                                oninput="sumar_hl(this)">
                                                                        </td>



                                                                        <td
                                                                            class="sticky-col sticky-asignatura bg-light">
                                                                            <input type="text" min="0"
                                                                                class="form-control text-center hl-in"
                                                                                name="<?= 'hl_03_'.$n; ?>"
                                                                                id="horasElectivas"
                                                                                value="<?= $fmt($hl_electiva) ?>"
                                                                                inputmode="decimal"
                                                                                pattern="\d+(\.\d{1,2})?"
                                                                                data-maxint="54"
                                                                                onkeypress="return ingdecimal(event,this)"
                                                                                onpaste="return validarPegado(event,this)"
                                                                                onblur="formatearHoras(this)"
                                                                                oninput="sumar_hl(this)">
                                                                        </td>

                                                                        <td
                                                                            class="sticky-col sticky-asignatura bg-light">
                                                                            <input type="text" min="0"
                                                                                class="form-control text-center hl-in"
                                                                                name="<?= 'hl_04_'.$n; ?>"
                                                                                id="comp_coach"
                                                                                value="<?= $fmt($hl_acomp) ?>"
                                                                                inputmode="decimal"
                                                                                pattern="\d+(\.\d{1,2})?"
                                                                                data-maxint="54"
                                                                                onkeypress="return ingdecimal(event,this)"
                                                                                onpaste="return validarPegado(event,this)"
                                                                                onblur="formatearHoras(this)"
                                                                                oninput="sumar_hl(this)">
                                                                        </td>




                                                                        <td
                                                                            class="sticky-col sticky-asignatura bg-light text-center">
                                                                            <div class="badge bg-secondary-subtle text-dark w-100 py-3"
                                                                                title="Este valor se calcula automáticamente">
                                                                                <i class="bi bi-calculator me-1"></i>
                                                                                <?= $fmt($hl_form) ?> hrs
                                                                            </div>
                                                                        </td>








                                                                        <!-- Total (solo lectura) -->
                                                                        <td
                                                                            class="col-total col-total-horas sticky-total text-center">
                                                                            <input
                                                                                class="form-control text-center bg-light bg-total hl-total"
                                                                                name="<?= 'hl_total_'.$n; ?>"
                                                                                value="<?= $fmt($hl_total) ?>" readonly>
                                                                        </td>
                                                                    </tr>
                                                                </tbody>
                                                            </table>
                                                        </div>

                                                        <div class="text-end mt-2">
                                                            <button type="button" class="btn btn-primary w-100 mt-2"
                                                                onclick="horas_Electivas(<?= $id ?>, <?= $_SESSION['id_colegio'] ?>, <?= $ano ?>)">
                                                                Guardar Horas Electivas
                                                            </button>






                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>


                                


                                <!--================================================================================ -->
                                <!--HORAS NO ELECTIVAS (3)-->
                                <!--================================================================================ -->


                                <div class="tab-pane fade show" id="noLectivas" role="tabpanel"
                                    aria-labelledby="tab-noLectivas">
                                    <?php
require_once __DIR__ . '/../class/contrato.php';
                                        $idFuncionario = (int)$id;
                                    
                                        /* ===== ENCABEZADOS: asignaturas desde clasificacion_docente ===== */
                                        $deptosHdr = [];
                                        $idsDeptosHnl = [
                                          isset($distDocente['asignatura_1']) ? (int)$distDocente['asignatura_1'] : 0,
                                          isset($distDocente['asignatura_2']) ? (int)$distDocente['asignatura_2'] : 0,
                                          isset($distDocente['asignatura_3']) ? (int)$distDocente['asignatura_3'] : 0,
                                        ];
                                        foreach ($idsDeptosHnl as $idDeptoHdr) {
                                          if ($idDeptoHdr > 0) {
                                            $rsHdr = $db->consulta("SELECT COALESCE(NULLIF(TRIM(nombre_corto),''), nombre) AS nombre FROM departamentos WHERE id = {$idDeptoHdr} LIMIT 1");
                                            $rowHdr = $rsHdr ? $db->fetch_array($rsHdr) : null;
                                            $deptosHdr[] = $rowHdr ? (string)$rowHdr['nombre'] : '---';
                                            if (method_exists($db,'LimpiarConsulta')) { $db->LimpiarConsulta(); }
                                          } else {
                                            $deptosHdr[] = '---';
                                          }
                                        }
                                        for ($i=0; $i<3; $i++) {
                                          if (!isset($deptosHdr[$i]) || $deptosHdr[$i]==='') $deptosHdr[$i] = '---';
                                        }
                                    
                                        /* ===== SELECTS: etiqueta = nombre_corto (fallback a nombre) ===== */
                                        // Catálogo para opciones
                                        $catalogoDeptos = [];
                                        $rsCat = $db->consulta("
                                          SELECT id, COALESCE(NULLIF(TRIM(nombre_corto),''), nombre) AS etiqueta
                                          FROM departamentos
                                          ORDER BY id
                                        ");
                                        if ($rsCat) {
                                          while ($c = $db->fetch_array($rsCat)) {
                                            $catalogoDeptos[(int)$c['id']] = (string)$c['etiqueta'];
                                          }
                                          if (method_exists($db,'LimpiarConsulta')) { $db->LimpiarConsulta(); }
                                        }
                                    
                                        $selDeptos = $idsDeptosHnl;
                                    
                                        // Construir <option> para cada select (con selected correcto)
                                        $opciones1 = "<option value='0'".((int)$selDeptos[0]===0 ? " selected" : "").">---</option>";
                                        $opciones2 = "<option value='0'".((int)$selDeptos[1]===0 ? " selected" : "").">---</option>";
                                        $opciones3 = "<option value='0'".((int)$selDeptos[2]===0 ? " selected" : "").">---</option>";
                                        foreach ($catalogoDeptos as $idD => $etq) {
                                          $safe = htmlspecialchars($etq, ENT_QUOTES, 'UTF-8');
                                          $opciones1 .= "<option value='{$idD}'".($idD === (int)$selDeptos[0] ? " selected" : "").">$safe</option>";
                                          $opciones2 .= "<option value='{$idD}'".($idD === (int)$selDeptos[1] ? " selected" : "").">$safe</option>";
                                          $opciones3 .= "<option value='{$idD}'".($idD === (int)$selDeptos[2] ? " selected" : "").">$safe</option>";
                                        }
                                    
                                        $n = 1;
                                      ?>

                                    <div class="accordion" id="accordionNoLectivas">
                                        <div class="accordion-item">
                                            <div class="accordion-collapse collapse show"
                                                data-bs-parent="#accordionNoLectivas">
                                                <div class="accordion-body">
                                                    <form id="formNoLectivas">
                                                        <div class="table-responsive table-responsive-fix"
                                                            id="scrollTablaNoLectiva" style="overflow-x:auto;">
                                                            <table class="table table-bordered table-fixed text-center"
                                                                style="min-width:2200px;">
                                                                <thead class="table-light">
                                                                    <tr>
                                                                        <th class="text-center"><i
                                                                                class="text-muted th-2line"><span><?= htmlspecialchars(ddc_cabecera($cabecerasDistribucion, 'HORAS_NO_LECTIVAS', 1, 'Planificación'), ENT_QUOTES, 'UTF-8') ?></span></i>
                                                                        </th>
                                                                        <th class="text-center"><i
                                                                                class="text-muted th-2line"><span><?= htmlspecialchars(ddc_cabecera($cabecerasDistribucion, 'HORAS_NO_LECTIVAS', 2, 'Jefatura de Curso'), ENT_QUOTES, 'UTF-8') ?></span></i></th>
                                                                        <th class="text-center"><i
                                                                                class="text-muted th-2line"><span><?= htmlspecialchars(ddc_cabecera($cabecerasDistribucion, 'HORAS_NO_LECTIVAS', 3, 'Tutoría'), ENT_QUOTES, 'UTF-8') ?></span></i>
                                                                        </th>
                                                                        <th class="text-center"><i
                                                                                class="text-muted th-2line"><span><?= htmlspecialchars(ddc_cabecera($cabecerasDistribucion, 'HORAS_NO_LECTIVAS', 4, 'Perfecc. - Martes'), ENT_QUOTES, 'UTF-8') ?></span></i>
                                                                        </th>
                                                                        <th class="text-center"><i
                                                                                class="text-muted th-2line"><span><?= htmlspecialchars(ddc_cabecera($cabecerasDistribucion, 'HORAS_NO_LECTIVAS', 5, 'Academia (sólo hrs. en contrato)'), ENT_QUOTES, 'UTF-8') ?></span></i></th>
                                                                        <th class="text-center"><i
                                                                                class="text-muted th-2line"><span><?= htmlspecialchars(ddc_cabecera($cabecerasDistribucion, 'HORAS_NO_LECTIVAS', 6, 'Extraprogramáticas (Entrenam./Coro, otros)'), ENT_QUOTES, 'UTF-8') ?></span></i>
                                                                        </th>
                                                                        <th class="text-center"><i
                                                                                class="text-muted th-2line"><span><?= htmlspecialchars(ddc_cabecera($cabecerasDistribucion, 'HORAS_NO_LECTIVAS', 7, 'Laboratorio'), ENT_QUOTES, 'UTF-8') ?></span></i>
                                                                        </th>
                                                                        <th class="text-center"><i
                                                                                class="text-muted th-2line"><span><?= htmlspecialchars(ddc_cabecera($cabecerasDistribucion, 'HORAS_NO_LECTIVAS', 8, 'Encargado(a) EPC'), ENT_QUOTES, 'UTF-8') ?></span></i>
                                                                        </th>
                                                                        <th class="text-center"><i
                                                                                class="text-muted th-2line"><span><?= htmlspecialchars(ddc_cabecera($cabecerasDistribucion, 'HORAS_LECTIVAS', 7, 'Turno de Lectura'), ENT_QUOTES, 'UTF-8') ?></span></i>
                                                                        </th>
                                                                        <th class="text-center"><i
                                                                                class="text-muted th-2line"><span><?= htmlspecialchars(ddc_cabecera($cabecerasDistribucion, 'HORAS_NO_LECTIVAS', 9, 'Turno de almuerzo'), ENT_QUOTES, 'UTF-8') ?></span></i>
                                                                        </th>
                                                                        <th class="text-center"><i
                                                                                class="text-muted th-2line"><span><?= htmlspecialchars(ddc_cabecera($cabecerasDistribucion, 'HORAS_NO_LECTIVAS', 10, 'Turno de patio'), ENT_QUOTES, 'UTF-8') ?></span></i>
                                                                        </th>
                                                                        <th class="text-center"><i
                                                                                class="text-muted th-2line"><span><?= htmlspecialchars(ddc_cabecera($cabecerasDistribucion, 'HORAS_NO_LECTIVAS', 11, 'T. entrada - salida'), ENT_QUOTES, 'UTF-8') ?></span></i>
                                                                        </th>
                                                                        <th class="text-center"><i
                                                                                class="text-muted th-2line"><span><?= htmlspecialchars(ddc_cabecera($cabecerasDistribucion, 'HORAS_NO_LECTIVAS', 12, 'Otras HNL'), ENT_QUOTES, 'UTF-8') ?></span></i></th>

                                                                        <th
                                                                            class="col-total col-total-horas sticky-total text-center">
                                                                            <i class="text-muted th-2line"><span><?= htmlspecialchars(ddc_cabecera($cabecerasDistribucion, 'HORAS_NO_LECTIVAS', 14, 'Total Horas No Lectivas'), ENT_QUOTES, 'UTF-8') ?></span></i>
                                                                            <button type="button"
                                                                                class="btn btn-link p-0 m-0 align-middle info-val"
                                                                                data-bs-toggle="popover"
                                                                                data-bs-trigger="click"
                                                                                data-bs-placement="bottom"
                                                                                data-bs-html="true"
                                                                                title="¿Qué incluye este total?"
                                                                                data-bs-content="
                                                                          <ul class='mb-0 ps-3'>
                                                                            <li>Máximo permitido: <strong>54.99</strong> horas.</li>
                                                                            <li>Hasta <strong>2 decimales</strong>.</li>
                                                                            <li>Solo dígitos y <code>.</code> como separador decimal.</li>
                                                                            <li>Si te pasas: <em>zumbido</em> + borde rojo y bloquea la tecla.</li>
                                                                            <li>Al salir del campo: se formatea a <strong>2 decimales</strong>.</li>
                                                                            <li>Se bloquea el <em>pegado</em> con formato inválido.</li>
                                                                          </ul>">
                                                                                <i class="bi bi-info-circle-fill"
                                                                                    aria-label="Detalle del total"></i>
                                                                            </button>
                                                                        </th>
                                                                    </tr>
                                                                </thead>

                                                                <?php
require_once __DIR__ . '/../class/contrato.php';
                                                    // ---- valores por defecto
                                                    $hnl_planif=$hnl_jef=$hnl_tut=$hnl_perf=$hnl_acad=$hnl_extra=$hnl_lab=$hnl_epc=$hnl_alm=$hnl_patio=$hnl_entr=$hnl_otras=$hnl_total=0.0;
                                                    $hnl_desc='';
                                                    // $fmt = fn($x) => number_format((float)$x, 2, '.', '');
                                                    // helper de formateo (compatible con PHP < 7.4)
                                                    $fmt = function($x) {
                                                      return number_format((float)$x, 2, '.', '');
                                                    };
                                                    
                                                    $uid         = (int)$idFuncionario;          // mismo funcionario de esta pestaña
                                                    $idOffcanvas = "offcanvas_HorasNoElectivas{$uid}";
                                                    $hiddenId    = "desc_hnl_{$uid}";
                                                    $descValue   = $hnl_desc;                    // viene de la BD arriba
    

                                                    
                                                    
                                                    $sqlHNL = "
                                                      SELECT planificacion, jefatura_curso, tutoria, perfeccionamiento_martes,
                                                             academia_contrato, extra_programaticas, laboratorio, encargado_epc,
                                                             turno_almuerzo, turno_patio, turno_entrada_salida,
                                                             otras_horas, descripcion_otras, total
                                                      FROM horas_no_lectivas_docente
                                                      WHERE id_funcionario = {$idFuncionario}
                                                        AND id_colegio     = {$idColegio}
                                                        AND ano            = {$anoInt}
                                                      LIMIT 1
                                                    ";
                                                    // echo $sqlHNL;
                                                    if ($rs = $db->consulta($sqlHNL)) {
                                                      if ($row = $db->fetch_array($rs)) {
                                                        $hnl_planif = (float)$row['planificacion'];
                                                        $hnl_jef    = (float)$row['jefatura_curso'];
                                                        $hnl_tut    = (float)$row['tutoria'];
                                                        $hnl_perf   = (float)$row['perfeccionamiento_martes'];
                                                        $hnl_acad   = (float)$row['academia_contrato'];
                                                        $hnl_extra  = (float)$row['extra_programaticas'];
                                                        $hnl_lab    = (float)$row['laboratorio'];
                                                        $hnl_epc    = (float)$row['encargado_epc'];
                                                        $hnl_alm    = (float)$row['turno_almuerzo'];
                                                        $hnl_patio  = (float)$row['turno_patio'];
                                                        $hnl_lectura  = isset($hl_turno) ? (float)$hl_turno : 0.0;
                                                        $hnl_entr   = (float)$row['turno_entrada_salida'];
                                                        $hnl_otras  = (float)$row['otras_horas'];
                                                        $hnl_desc   = (string)$row['descripcion_otras'];
                                                        $hnl_total  = (float)$row['total'];
                                                      }
                                                    }
                                                    $n = 1; // una fila
                                                    ?>
                                                                <tbody id="cuerpoTablaNoLectiva">
                                                                    <tr>
                                                                        <!-- mismos atributos/handlers que tu ejemplo -->

                                                                        <td
                                                                            class="sticky-col sticky-asignatura bg-light text-center">
                                                                            <div class="badge bg-secondary-subtle text-dark w-100 py-3"
                                                                                title="Este valor se calcula automáticamente">
                                                                                <i class="bi bi-calculator me-1"></i>
                                                                                <?= $fmt($hnl_planif) ?> hrs
                                                                            </div>
                                                                        </td>



                                                                        <td
                                                                            class="sticky-col sticky-asignatura bg-light text-center">
                                                                            <div class="badge bg-secondary-subtle text-dark w-100 py-3"
                                                                                title="Este valor se calcula automáticamente">
                                                                                <i class="bi bi-calculator me-1"></i>
                                                                                <?= $fmt($hnl_jef) ?> hrs
                                                                            </div>
                                                                        </td>


                                                                        <td
                                                                            class="sticky-col sticky-asignatura bg-light text-center">
                                                                            <div class="badge bg-secondary-subtle text-dark w-100 py-3"
                                                                                title="Este valor se calcula automáticamente">
                                                                                <i class="bi bi-calculator me-1"></i>
                                                                                <?= $fmt($hnl_tut) ?> hrs
                                                                            </div>
                                                                        </td>




                                                                        <td
                                                                            class="sticky-col sticky-asignatura bg-light">
                                                                            <input type="text"
                                                                                class="form-control text-center nl-in"
                                                                                name="<?= 'hnl_perf_martes_'.$n; ?>"
                                                                                id="hnl_perf_martes"
                                                                                value="<?= $fmt($hnl_perf) ?>"
                                                                                inputmode="decimal"
                                                                                pattern="\d+(\.\d{1,2})?"
                                                                                data-maxint="54"
                                                                                onkeypress="return ingdecimal(event,this)"
                                                                                onpaste="return validarPegado(event,this)"
                                                                                onblur="formatearHoras(this)"
                                                                                oninput="sumar_hnl(this)">
                                                                        </td>

                                                                        <td
                                                                            class="sticky-col sticky-asignatura bg-light">
                                                                            <input type="text"
                                                                                class="form-control text-center nl-in"
                                                                                name="<?= 'hnl_academia_'.$n; ?>"
                                                                                id="hnl_academia"
                                                                                value="<?= $fmt($hnl_acad) ?>"
                                                                                inputmode="decimal"
                                                                                pattern="\d+(\.\d{1,2})?"
                                                                                data-maxint="54"
                                                                                onkeypress="return ingdecimal(event,this)"
                                                                                onpaste="return validarPegado(event,this)"
                                                                                onblur="formatearHoras(this)"
                                                                                oninput="sumar_hnl(this)">
                                                                        </td>

                                                                        <td
                                                                            class="sticky-col sticky-asignatura bg-light">
                                                                            <input type="text"
                                                                                class="form-control text-center nl-in"
                                                                                name="<?= 'hnl_extra_prog_'.$n; ?>"
                                                                                id="hnl_extra_prog"
                                                                                value="<?= $fmt($hnl_extra) ?>"
                                                                                inputmode="decimal"
                                                                                pattern="\d+(\.\d{1,2})?"
                                                                                data-maxint="54"
                                                                                onkeypress="return ingdecimal(event,this)"
                                                                                onpaste="return validarPegado(event,this)"
                                                                                onblur="formatearHoras(this)"
                                                                                oninput="sumar_hnl(this)">
                                                                        </td>

                                                                        <td
                                                                            class="sticky-col sticky-asignatura bg-light">
                                                                            <input type="text"
                                                                                class="form-control text-center nl-in"
                                                                                name="<?= 'hnl_laboratorio_'.$n; ?>"
                                                                                id="hnl_laboratorio"
                                                                                value="<?= $fmt($hnl_lab) ?>"
                                                                                inputmode="decimal"
                                                                                pattern="\d+(\.\d{1,2})?"
                                                                                data-maxint="54"
                                                                                onkeypress="return ingdecimal(event,this)"
                                                                                onpaste="return validarPegado(event,this)"
                                                                                onblur="formatearHoras(this)"
                                                                                oninput="sumar_hnl(this)">
                                                                        </td>

                                                                        <td
                                                                            class="sticky-col sticky-asignatura bg-light">
                                                                            <input type="text"
                                                                                class="form-control text-center nl-in"
                                                                                name="<?= 'hnl_encargado_epc_'.$n; ?>"
                                                                                id="hnl_encargado_epc"
                                                                                value="<?= $fmt($hnl_epc) ?>"
                                                                                inputmode="decimal"
                                                                                pattern="\d+(\.\d{1,2})?"
                                                                                data-maxint="54"
                                                                                onkeypress="return ingdecimal(event,this)"
                                                                                onpaste="return validarPegado(event,this)"
                                                                                onblur="formatearHoras(this)"
                                                                                oninput="sumar_hnl(this)">
                                                                        </td>
                                                                        <td
                                                                            class="sticky-col sticky-asignatura bg-light">
                                                                            <input type="text"
                                                                                class="form-control text-center bg-light"
                                                                                name="<?= 'hnl_lectura_epc_'.$n; ?>"
                                                                                id="hnl_lectura_epc"
                                                                                value="<?= $fmt($hnl_lectura) ?>"
                                                                                readonly
                                                                                inputmode="decimal"
                                                                                pattern="\d+(\.\d{1,2})?"
                                                                                data-maxint="54"
                                                                                title="Valor referencial leído desde horas lectivas">
                                                                        </td>

                                                                        <td
                                                                            class="sticky-col sticky-asignatura bg-light">
                                                                            <input type="text"
                                                                                class="form-control text-center nl-in"
                                                                                name="<?= 'hnl_turno_almuerzo_'.$n; ?>"
                                                                                id="hnl_turno_almuerzo"
                                                                                value="<?= $fmt($hnl_alm) ?>"
                                                                                inputmode="decimal"
                                                                                pattern="\d+(\.\d{1,2})?"
                                                                                data-maxint="54"
                                                                                onkeypress="return ingdecimal(event,this)"
                                                                                onpaste="return validarPegado(event,this)"
                                                                                onblur="formatearHoras(this)"
                                                                                oninput="sumar_hnl(this)">
                                                                        </td>

                                                                        <td
                                                                            class="sticky-col sticky-asignatura bg-light">
                                                                            <input type="text"
                                                                                class="form-control text-center nl-in"
                                                                                name="<?= 'hnl_turno_patio_'.$n; ?>"
                                                                                id="hnl_turno_patio"
                                                                                value="<?= $fmt($hnl_patio) ?>"
                                                                                inputmode="decimal"
                                                                                pattern="\d+(\.\d{1,2})?"
                                                                                data-maxint="54"
                                                                                onkeypress="return ingdecimal(event,this)"
                                                                                onpaste="return validarPegado(event,this)"
                                                                                onblur="formatearHoras(this)"
                                                                                oninput="sumar_hnl(this)">
                                                                        </td>

                                                                        <td
                                                                            class="sticky-col sticky-asignatura bg-light">
                                                                            <input type="text"
                                                                                class="form-control text-center nl-in"
                                                                                name="<?= 'hnl_turno_entrada_salida_'.$n; ?>"
                                                                                id="hnl_turno_entrada"
                                                                                value="<?= $fmt($hnl_entr) ?>"
                                                                                inputmode="decimal"
                                                                                pattern="\d+(\.\d{1,2})?"
                                                                                data-maxint="54"
                                                                                onkeypress="return ingdecimal(event,this)"
                                                                                onpaste="return validarPegado(event,this)"
                                                                                onblur="formatearHoras(this)"
                                                                                oninput="sumar_hnl(this)">
                                                                        </td>

                                                                        <td
                                                                            class="sticky-col sticky-asignatura bg-light">
                                                                            <input type="text"
                                                                                class="form-control text-center nl-in"
                                                                                name="<?= 'hnl_otras_'.$n; ?>"
                                                                                id="hnl_otras"
                                                                                value="<?= $fmt($hnl_otras) ?>"
                                                                                inputmode="decimal"
                                                                                pattern="\d+(\.\d{1,2})?"
                                                                                data-maxint="54"
                                                                                onkeypress="return ingdecimal(event,this)"
                                                                                onpaste="return validarPegado(event,this)"
                                                                                onblur="formatearHoras(this)"
                                                                                oninput="sumar_hnl(this)">
                                                                        </td>

                                                                        <!-- total -->
                                                                        <td
                                                                            class="col-total col-total-horas sticky-total">
                                                                            <input
                                                                                class="form-control text-center nl-total"
                                                                                name="<?= 'hnl_total_'.$n; ?>"
                                                                                value="<?= $fmt($hnl_total) ?>"
                                                                                readonly>
                                                                        </td>

                                                                    </tr>

                                                                </tbody>

                                                            </table>
                                                        </div>
                                                        <tr>
                                                            <td colspan="14" class="p-2 text-start">
                                                                <label for="hnl_descripcion_<?= $n ?>"
                                                                    class="form-label mb-1">
                                                                    Descripción Horas No Lectivas
                                                                </label>
                                                                <textarea class="form-control" rows="3"
                                                                    id="hnl_descripcion_<?= $n ?>"
                                                                    name="hnl_descripcion_<?= $n ?>"
                                                                    placeholder="Describe brevemente (ej.: planificación detallada, apoyo a depto., turnos, etc.)"><?= htmlspecialchars($hnl_desc, ENT_QUOTES, 'UTF-8') ?></textarea>
                                                            </td>
                                                        </tr>

                                                        <div class="text-end mt-2">
                                                            <button type="button" class="btn btn-primary w-100 mt-2"
                                                                onclick="guardarHorasNoElectivas(<?= $id ?>, <?= $_SESSION['id_colegio'] ?>, <?= $ano ?>)">
                                                                Guardar Horas No Electivas
                                                            </button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                


                                <!--================================================================================ -->
                                <!--HORAS TECNICO PEDAGOGICAS  (4)-->
                                <!--================================================================================ -->
                                <div class="tab-pane fade show" id="tecnicoPedagogicas" role="tabpanel"
                                    aria-labelledby="tab-tecnicoPedagogicas">
                                    <form id="formTecnicoPedagogicas" name="formTecnicoPedagogicas">
                                        <div class="table-responsive table-responsive-fix">
                                            <table class="table table-bordered table-fixed text-center">
                                                <thead class="table-light">
                                                    <tr class="text-center">



                                                        <th class="sticky-col sticky-asignatura bg-light text-center"
                                                            title="Horas de coordinación técnico pedagógica.">
                                                            <?= htmlspecialchars(ddc_cabecera($cabecerasDistribucion, 'HORAS_TECNICO_PEDAGOGICAS', 1, 'Coordinación'), ENT_QUOTES, 'UTF-8') ?>
                                                        </th>

                                                        <th class="sticky-col sticky-asignatura bg-light text-center"
                                                            title="Horas de coordinación técnico pedagógica.">
                                                            <?= htmlspecialchars(ddc_cabecera($cabecerasDistribucion, 'HORAS_TECNICO_PEDAGOGICAS', 2, 'J. Depto.'), ENT_QUOTES, 'UTF-8') ?>
                                                        </th>


                                                        <th class="sticky-col sticky-asignatura bg-light text-center"
                                                            title="Horas como Encargado UTP..">
                                                            <?= htmlspecialchars(ddc_cabecera($cabecerasDistribucion, 'HORAS_TECNICO_PEDAGOGICAS', 3, 'Encargado(a) UTP'), ENT_QUOTES, 'UTF-8') ?>
                                                        </th>



                                                        <th class="sticky-col sticky-asignatura bg-light text-center"
                                                            title="Otras horas técnico pedagógicas asignadas.">
                                                            <?= htmlspecialchars(ddc_cabecera($cabecerasDistribucion, 'HORAS_TECNICO_PEDAGOGICAS', 4, 'Otras Hrs. técnico pedagógicas'), ENT_QUOTES, 'UTF-8') ?>
                                                        </th>


                                                        <th class="col-total-horas"
                                                            title="Otras horas técnico pedagógicas asignadas."
                                                            style="min-width:200px; width:200px;"
                                                            title="Suma total de horas técnico pedagógicas.">
                                                            <?= htmlspecialchars(ddc_cabecera($cabecerasDistribucion, 'HORAS_TECNICO_PEDAGOGICAS', 6, 'Total Hrs. téc. pedagógicas'), ENT_QUOTES, 'UTF-8') ?>
                                                            <button type="button"
                                                                class="btn btn-link p-0 m-0 align-middle info-val"
                                                                data-bs-toggle="popover" data-bs-trigger="click"
                                                                data-bs-placement="bottom" data-bs-html="true"
                                                                title="¿Qué incluye este total?" data-bs-content="
                                                                          <ul class='mb-0 ps-3'>
                                                                            <li>Máximo permitido: <strong>54.99</strong> horas.</li>
                                                                            <li>Hasta <strong>2 decimales</strong>.</li>
                                                                            <li>Solo dígitos y <code>.</code> como separador decimal.</li>
                                                                            <li>Si te pasas: <em>zumbido</em> + borde rojo y bloquea la tecla.</li>
                                                                            <li>Al salir del campo: se formatea a <strong>2 decimales</strong>.</li>
                                                                            <li>Se bloquea el <em>pegado</em> con formato inválido.</li>
                                                                          </ul>">
                                                                <i class="bi bi-info-circle-fill"
                                                                    aria-label="Detalle del total"></i>
                                                            </button>



                                                        </th>




                                                    </tr>
                                                </thead>
                                                <?php
require_once __DIR__ . '/../class/contrato.php';
                                                                // ======== CONTEXTO ========
                                                                $idFuncionario = (int)$id;                            // o la variable que uses
                                                                $idColegio     = (int)$_SESSION['id_colegio'];
                                                                $anoInt        = (int)$ano;
                                                                $n             = 1;                                   // índice de fila
                                                                
                                                                // ======== Valores por defecto ========
                                                                $tp_id = 0;
                                                                $tp_coord = $tp_jefe = $tp_utp = $tp_otras = $tp_total = 0.0;
                                                                $tp_desc = '';
                                                                
                                                                
                                                                
                                                                // formateador decimal (2 decimales)
                                                                $fmt = function($x) { return number_format((float)$x, 2, '.', ''); };
                                                                
                                                                // ======== Consulta (sin bind_param) ========
                                                                $sqlTP = "
                                                                  SELECT id, id_funcionario, id_colegio, ano,
                                                                         coordinacion, jefe_departamento, encargado_utp,
                                                                         otras_horas, descripcion_otras, total,
                                                                         created_at, updated_at
                                                                  FROM horas_tecnico_pedagogicas_docente
                                                                  WHERE id_funcionario = {$idFuncionario}
                                                                    AND id_colegio     = {$idColegio}
                                                                    AND ano            = {$anoInt}
                                                                  LIMIT 1
                                                                ";
                                                                if ($rsTP = $db->consulta($sqlTP)) {
                                                                  if ($rowTP = $db->fetch_array($rsTP)) {
                                                                    $tp_id    = (int)$rowTP['id'];
                                                                    $tp_coord = (float)$rowTP['coordinacion'];
                                                                    $tp_jefe  = (float)$rowTP['jefe_departamento'];
                                                                    $tp_utp   = (float)$rowTP['encargado_utp'];
                                                                    $tp_otras = (float)$rowTP['otras_horas'];
                                                                    $tp_desc  = (string)$rowTP['descripcion_otras'];
                                                                    $tp_total = (float)$rowTP['total'];
                                                                  }
                                                                  if (method_exists($db,'LimpiarConsulta')) { $db->LimpiarConsulta(); }
                                                                }
                                                                                                                                ?>

                                                <tbody id="cuerpoTablaTP">
                                                    <tr>
                                                        <!-- Coordinación -->
                                                        <td style="min-width:40px">
                                                            <input type="text" name="<?= 'tpedagogica01_'.$n; ?>"
                                                                id="htp_cordinacion" value="<?= $fmt($tp_coord) ?>"
                                                                class="form-control text-center tp-in"
                                                                inputmode="decimal" pattern="\d+(\.\d{1,2})?"
                                                                data-maxint="54"
                                                                onkeypress="return ingdecimal(event,this)"
                                                                onpaste="return validarPegado(event,this)"
                                                                onblur="formatearHoras(this)"
                                                                oninput="suma_tecnicasp()">
                                                        </td>
                                                        <!-- Jefe de Departamento -->
                                                        <td style="min-width:40px">
                                                            <input type="text" name="<?= 'tpedagogica02_'.$n; ?>"
                                                                id="htp_jefeDepartamento" value="<?= $fmt($tp_jefe) ?>"
                                                                class="form-control text-center tp-in"
                                                                inputmode="decimal" pattern="\d+(\.\d{1,2})?"
                                                                data-maxint="54"
                                                                onkeypress="return ingdecimal(event,this)"
                                                                onpaste="return validarPegado(event,this)"
                                                                onblur="formatearHoras(this)"
                                                                oninput="suma_tecnicasp()">
                                                        </td>
                                                        <!-- Encargado UTP -->
                                                        <td style="min-width:40px">
                                                            <input type="text" name="<?= 'tpedagogica03_'.$n; ?>"
                                                                id="htp_encargadoutp" value="<?= $fmt($tp_utp) ?>"
                                                                class="form-control text-center tp-in"
                                                                inputmode="decimal" pattern="\d+(\.\d{1,2})?"
                                                                data-maxint="54"
                                                                onkeypress="return ingdecimal(event,this)"
                                                                onpaste="return validarPegado(event,this)"
                                                                onblur="formatearHoras(this)"
                                                                oninput="suma_tecnicasp()">
                                                        </td>
                                                        <!-- Otras horas -->
                                                        <td style="min-width:40px">
                                                            <input type="text" name="<?= 'tpedagogica04_'.$n; ?>"
                                                                id="htp_otrasHoras" value="<?= $fmt($tp_otras) ?>"
                                                                class="form-control text-center tp-in"
                                                                inputmode="decimal" pattern="\d+(\.\d{1,2})?"
                                                                data-maxint="54"
                                                                onkeypress="return ingdecimal(event,this)"
                                                                onpaste="return validarPegado(event,this)"
                                                                onblur="formatearHoras(this)"
                                                                oninput="suma_tecnicasp()">
                                                        </td>
                                                        <!-- Total -->
                                                        <td style="min-width:40px"
                                                            class="col-total col-total-horas sticky-total"
                                                            style="min-width:200px; width:200px;">
                                                            <input type="text" id="htp_total"
                                                                name="<?= 'tpedagogicato_'.$n; ?>"
                                                                value="<?= $fmt($tp_total) ?>"
                                                                class="form-control text-center bg-total tp-total"
                                                                readonly>
                                                        </td>
                                                    </tr>
                                                </tbody>
                                            </table>
                                            <div class="mb-3">
                                                <label for="textarea" class="form-label">Escribe tu comentario</label>
                                                <textarea class="form-control" rows="6"
                                                    id="comentarioPedagogicas"><?= htmlspecialchars( $tp_desc, ENT_QUOTES, 'UTF-8') ?></textarea>
                                            </div>
                                        </div>

                                        <div class="text-end mt-2">
                                            <button type="button" class="btn btn-primary w-100 mt-2"
                                                onclick="guardarhtpedagogicas(<?= $idFuncionario ?>, <?= (int)$_SESSION['id_colegio'] ?>, <?= (int)$ano ?>)">
                                                Guardar Horas TPedagógicas
                                            </button>
                                        </div>
                                    </form>
                                </div>


                                






                                <!--================================================================================ -->
                                <!--HORAS NO DOCENTES (5)-->
                                <!--================================================================================ -->
                                <div class="tab-pane fade show" id="otrasNoDocentes" role="tabpanel"
                                    aria-labelledby="tab-otrasNoDocentes">
                                    <form id="formNoDocente">
                                        <?php
require_once __DIR__ . '/../class/contrato.php';
                                              $idFuncionario = (int)$id;
                                            
                                              /* =================== Cargar filas guardadas =================== */
                                              $dat_no_docente = [];
                                              $sqlHND = "
                                                SELECT id, horas, descripcion, total_horas_no_docentes
                                                FROM horas_no_docentes_docente
                                                WHERE id_funcionario = ".(int)$id."
                                                  AND id_colegio     = ".(int)$_SESSION['id_colegio']."
                                                  AND ano            = ".(int)$ano."
                                                ORDER BY id ASC
                                              ";
                                              $rsHND = $db->consulta($sqlHND);
                                              if ($rsHND) {
                                                while ($r = $db->fetch_array($rsHND)) {
                                                  $dat_no_docente[] = [
                                                    'id'          => (int)$r['id'],
                                                    'horas'       => ddc_float(isset($r['total_horas_no_docentes']) ? $r['total_horas_no_docentes'] : $r['horas']),
                                                    'descripcion' => isset($r['descripcion']) ? (string)$r['descripcion'] : '',
                                                  ];
                                                }
                                                if (method_exists($db,'LimpiarConsulta')) { $db->LimpiarConsulta(); }
                                              }
                                            
                                              // Si no hay filas, agregamos una fila vacía para usar el mismo foreach (sin else)
                                              if (empty($dat_no_docente)) {
                                                $dat_no_docente[] = [
                                                  'id'          => 0,
                                                  'horas'       => 0.00,
                                                  'descripcion' => '',
                                                ];
                                              }
                                            
                                              // Helper de formato (2 decimales)
                                              $fmt = function($x){ return number_format((float)$x, 2, '.', ''); };
                                              $i = 1; // contador de filas
                                        ?>


                                        <div class="table-responsive table-responsive-fix">
                                            <table class="table table-bordered table-fixed text-center tabla-hnd">
                                                <!-- Fuerza 2 columnas al 50/50 -->
                                                <colgroup>
                                                    <col class="col-50">
                                                    <col class="col-50">
                                                </colgroup>

                                                <thead class="table-light">
                                                    <tr>
                                                        <th class="text-center">
                                                            <i class="text-muted" data-bs-toggle="tooltip"
                                                                title="Horas declaradas en funciones no docentes.">
                                                                <?= htmlspecialchars(ddc_cabecera($cabecerasDistribucion, 'OTRAS_NO_DOCENTES', 1, 'Otras No docentes'), ENT_QUOTES, 'UTF-8') ?>
                                                            </i>
                                                        </th>
                                                        <th class="col-total col-total-horas text-center align-middle">
                                                            <i class="text-muted" data-bs-toggle="tooltip"
                                                                title="Horas dedicadas a funciones no docentes (HT).">
                                                                <?= htmlspecialchars(ddc_cabecera($cabecerasDistribucion, 'OTRAS_NO_DOCENTES', 3, 'Total Horas No docentes'), ENT_QUOTES, 'UTF-8') ?>
                                                            </i>
                                                            <button type="button"
                                                                class="btn btn-link p-0 m-0 align-middle info-val"
                                                                data-bs-toggle="popover" data-bs-trigger="click"
                                                                data-bs-placement="bottom" data-bs-html="true"
                                                                title="¿Qué incluye este total?" data-bs-content="
                                                                    <ul class='mb-0 ps-3'>
                                                                      <li>Máximo permitido: <strong>54.99</strong> horas.</li>
                                                                      <li>Hasta <strong>2 decimales</strong>.</li>
                                                                      <li>Solo dígitos y <code>.</code> como separador decimal.</li>
                                                                      <li>Si te pasas: <em>zumbido</em> + borde rojo y bloquea la tecla.</li>
                                                                      <li>Al salir del campo: se formatea a <strong>2 decimales</strong>.</li>
                                                                      <li>Se bloquea el <em>pegado</em> con formato inválido.</li>
                                                                    </ul>">
                                                                <i class="bi bi-info-circle-fill"
                                                                    aria-label="Detalle del total"></i>
                                                            </button>
                                                        </th>
                                                    </tr>
                                                </thead>

                                                <tbody id="cuerpoTablaHorasNoDocentes">
                                                    <?php
require_once __DIR__ . '/../class/contrato.php'; foreach ($dat_no_docente as $info):
                                                        $idRegistro = (int)$info['id'];
                                                        $horas      = isset($info['horas']) ? (float)$info['horas'] : 0;
                                                        $horasFmt   = $fmt($horas);
                                                        $desc       = (string)$info['descripcion'];
                                                      ?>
                                                    <!-- Fila: dos inputs 50/50 (alineados con los TH) -->
                                                    <tr>
                                                        <!-- 50%: Horas -->
                                                        <td class="p-2">
                                                            <input type="text" id="horasNoDocente<?= $i ?>"
                                                                class="form-control text-center horas-no-docente"
                                                                name="horas<?= $i ?>"
                                                                value="<?= htmlspecialchars($horasFmt, ENT_QUOTES, 'UTF-8') ?>"
                                                                inputmode="decimal" pattern="\d+(\.\d{1,2})?"
                                                                data-maxint="54"
                                                                onkeypress="return ingdecimal(event,this)"
                                                                onpaste="return validarPegado(event,this)"
                                                                onblur="formatearHoras(this)"
                                                                oninput="sumarHorasNoDocentesFila(this)">
                                                            <input type="hidden" name="registro_id<?= $i ?>"
                                                                value="<?= $idRegistro ?>">
                                                        </td>

                                                        <!-- 50%: Total -->
                                                        <td class="col-total col-total-horas text-center">
                                                            <input
                                                                class="form-control text-center bg-total ht-no-docente"
                                                                id="totalHorasNoDocente<?= $i ?>"
                                                                name="total_horas<?= $i ?>"
                                                                value="<?= htmlspecialchars($horasFmt, ENT_QUOTES, 'UTF-8') ?>"
                                                                readonly>
                                                        </td>
                                                    </tr>

                                                    <!-- Fila: Descripción (100%) -->
                                                    <tr>
                                                        <td colspan="2" class="p-2 text-start">
                                                            <label for="descNoDocente<?= $i ?>"
                                                                class="form-label mb-1"><?= htmlspecialchars(ddc_cabecera($cabecerasDistribucion, 'OTRAS_NO_DOCENTES', 2, 'Descripción Hrs. no docentes'), ENT_QUOTES, 'UTF-8') ?></label>
                                                            <textarea class="form-control" rows="3"
                                                                id="descNoDocente<?= $i ?>" name="descripcion<?= $i ?>"
                                                                placeholder="Describe brevemente la función no docente (ej.: coordinación, apoyo, preparación, etc.)"><?= htmlspecialchars($desc, ENT_QUOTES, 'UTF-8') ?></textarea>
                                                        </td>
                                                    </tr>

                                                    <!-- Separador opcional -->
                                                    <tr>
                                                        <td colspan="2" class="border-0 p-1"></td>
                                                    </tr>

                                                    <?php
require_once __DIR__ . '/../class/contrato.php'; $i++; endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>

                                        <div class="text-end mt-2">
                                            <button type='button' class='btn btn-primary w-100 mt-2'
                                                onclick='guardarHorasNoDocentes(<?= $id ?>, <?= $_SESSION["id_colegio"] ?>, <?= $ano ?>)'>
                                                Guardar Horas NO docentes
                                            </button>
                                        </div>
                                    </form>

                                </div>


                                

                                <!--================================================================================ -->
                                <!--TOTAL HORAS (6)-->
                                <!--================================================================================ -->



                                <!-- ===================== TAB: TOTAL HORAS ===================== -->
                                <div class="tab-pane fade show" id="totalHoras" role="tabpanel"
                                    aria-labelledby="tab-totalHoras">
                                    <form id="formTotalHoras">
                                        <div class="table-responsive table-responsive-fix">
                                            <table class="table table-bordered table-fixed text-center">
                                                <thead class="table-light">
                                                    <tr>
                                                        <th class="col-total col-total-horas text-center align-middle">
                                                            <div class="d-inline-flex align-items-center gap-1">
                                                                <i class="text-muted" data-bs-toggle="tooltip"
                                                                    title="Este valor es la suma de: Clasificación Docente, Horas Lectivas, Horas No Lectivas, Horas Técnico-Pedagógicas y Otras No Docentes.">
                                                                    <?= htmlspecialchars(ddc_cabecera($cabecerasDistribucion, 'CLASIFICACION_PROFESOR', 11, 'Horas Totales'), ENT_QUOTES, 'UTF-8') ?>
                                                                </i>
                                                                <button type="button"
                                                                    class="btn btn-link p-0 m-0 align-middle info-val"
                                                                    data-bs-toggle="popover" data-bs-trigger="click"
                                                                    data-bs-placement="bottom" data-bs-html="true"
                                                                    title="¿Qué incluye este total?"
                                                                    data-bs-content="<p class='mb-2' style='max-width:360px'>
                                                                   Este valor <strong>no se calcula automáticamente</strong>. Corresponde al total de horas
                                                                   <strong>asignadas oficialmente</strong> al funcionario y se define en la pestaña
                                                                   <strong>Clasificación Docente</strong>.
                                                                 </p>
                                                                 <ul class='mb-2 ps-3'>
                                                                   <li>Indica cuántas horas debe cumplir según contrato/carga estimada.</li>
                                                                   <li>Se usa para comparar contra <strong>Total Hrs. Distribuidas</strong>.</li>
                                                                 </ul>
                                                                 <p class='mb-0'><small>Ej.: contrato 44 horas → aquí verás 44.</small></p>">
                                                                    <i class="bi bi-info-circle-fill"
                                                                        aria-label="Detalle del total"></i>
                                                                </button>
                                                            </div>
                                                        </th>

                                                        <th class="col-total col-total-horas text-center align-middle">
                                                            <div class="d-inline-flex align-items-center gap-1">
                                                                <i class="text-muted" data-bs-toggle="tooltip"
                                                                    title="Suma de lo que has distribuido en las pestañas 2–5.">
                                                                    <?= htmlspecialchars(ddc_cabecera($cabecerasDistribucion, 'TOTAL_HORAS', 1, 'Total hrs. distribuidas'), ENT_QUOTES, 'UTF-8') ?>
                                                                </i>
                                                                <button type="button"
                                                                    class="btn btn-link p-0 m-0 align-middle info-val"
                                                                    data-bs-toggle="popover" data-bs-trigger="click"
                                                                    data-bs-placement="bottom" data-bs-html="true"
                                                                    title="¿Qué incluye este total?" data-bs-content="
                                                                     <ul class='mb-0 ps-3' style='max-width:360px'>
                                                                       <li><strong>Horas Lectivas</strong> (suma de filas).</li>
                                                                       <li><strong>Horas No Lectivas</strong> (suma de filas: planificación, jefatura, tutorías, etc.).</li>
                                                                       <li><strong>Horas Técnico-Pedagógicas</strong> (coordinación, jefe depto, UTP, otras).</li>
                                                                       <li><strong>Otras No Docentes</strong> (suma de filas).</li>
                                                                       <li class='mt-2'><em>Este total se calcula automáticamente sumando todas las categorías anteriores.</em></li>
                                                                     </ul>
                                                                   ">
                                                                    <i class="bi bi-info-circle-fill"
                                                                        aria-label="Detalle del total"></i>
                                                                </button>
                                                            </div>
                                                        </th>

                                                        <th class="col-total col-total-horas text-center align-middle">
                                                            <div class="d-inline-flex align-items-center gap-1">
                                                                <i class="text-muted" data-bs-toggle="tooltip"
                                                                    title="Diferencia = Horas Total − Total Hrs. Distribuidas .">
                                                                    <?= htmlspecialchars(ddc_cabecera($cabecerasDistribucion, 'TOTAL_HORAS', 2, 'Diferencia con HT'), ENT_QUOTES, 'UTF-8') ?>
                                                                </i>
                                                                <button type="button"
                                                                    class="btn btn-link p-0 m-0 align-middle"
                                                                    data-bs-toggle="popover" data-bs-trigger="click"
                                                                    data-bs-placement="bottom" data-bs-html="true"
                                                                    title="¿Cómo interpretar?" data-bs-content="<div style='min-width:260px'>
                                                                  <p class='mb-2 small'><strong>Fórmula:</strong> Horas Totales − Horas Distribuidas</p>
                                                                  <ul class='mb-2 ps-3 small'>
                                                                    <li><strong>&gt; 0</strong>: faltan horas por distribuir.</li>
                                                                    <li><strong>&lt; 0</strong>: te pasaste de horas.</li>
                                                                    <li><strong>= 0</strong>: está cuadrado.</li>
                                                                  </ul>
                                                                </div>">
                                                                    <i class="bi bi-info-circle-fill"
                                                                        aria-label="Información"></i>
                                                                </button>
                                                            </div>
                                                        </th>
                                                    </tr>
                                                </thead>

                                                <tbody>
                                                    <tr>
                                                        <!-- HT (pestaña 1) -->
                                                        <td class="col-total col-total-horas text-center">
                                                            <input class="form-control text-center bg-total"
                                                                name="totalHorasClasificacionDocente"
                                                                value="<?= htmlspecialchars($horasTotalVal, ENT_QUOTES, 'UTF-8') ?>"
                                                                readonly>
                                                        </td>

                                                        <!-- Distribuidas (pestañas 2–5) -->
                                                        <td class="col-total col-total-horas text-center">
                                                            <input class="form-control text-center bg-total"
                                                                name="total_distribuidas1" value="0" readonly>
                                                        </td>

                                                        <!-- Diferencia -->
                                                        <td class="col-total col-total-horas text-center">
                                                            <input class="form-control text-center bg-total"
                                                                name="dif_con_ht1" value="0" readonly>
                                                        </td>
                                                    </tr>
                                                </tbody>
                                            </table>
                                        </div>

                                        <!-- Mensaje + Desglose + Sugerencia -->
                                        <div class="row g-3 mt-2">
                                            <div class="col-lg-7">
                                                <div id="msgHT" class="alert d-flex align-items-center gap-2 py-2 mb-2"
                                                    role="alert">
                                                    <i id="msgIcon" class="bi"></i>
                                                    <span id="msgText">—</span>
                                                </div>

                                                <!-- Sugerencia automática -->
                                                <div id="msgTip" class="small text-muted"></div>
                                            </div>

                                            <div class="col-lg-5">
                                                <div class="card shadow-sm">
                                                    <div class="card-body py-2">
                                                        <div class="d-flex justify-content-between small">
                                                            <span>Horas Lectivas</span> <strong
                                                                id="brk_hl">0.00</strong>
                                                        </div>
                                                        <div class="d-flex justify-content-between small">
                                                            <span>Horas No Lectivas</span> <strong
                                                                id="brk_hnl">0.00</strong>
                                                        </div>
                                                        <div class="d-flex justify-content-between small">
                                                            <span>Horas Técnico-Pedagógicas</span> <strong
                                                                id="brk_htp">0.00</strong>
                                                        </div>
                                                        <div class="d-flex justify-content-between small">
                                                            <span>Otras No Docentes</span> <strong
                                                                id="brk_ond">0.00</strong>
                                                        </div>
                                                        <hr class="my-2">
                                                        <div class="d-flex justify-content-between">
                                                            <span class="fw-semibold">Total Distribuidas</span>
                                                            <strong id="brk_total">0.00</strong>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Botón -->
                                        <div class="text-end mt-3">
                                            <button type="button" class="btn btn-primary"
                                                onclick="mostrarGraficoContrato()">
                                                <i class="bi bi-bar-chart-line"></i> Estadística
                                            </button>
                                            <button type="button" class="btn btn-primary" onclick="DescargaInfo()">
                                                <i class="bi bi-cloud-arrow-down me-1"></i> Descarga
                                            </button>
                                        </div>
                                    </form>
                                </div>
                                <!-- ================== /TAB: TOTAL HORAS ================== -->




                            </div>
                        </div>
                        </div>
                        </section>

                    </div>
                </div>
            <!-- </div> -->
            <!--Fin  Acordeon Principal -->
        </div>
                <input type="hidden" name="id" value="<?php echo $dat_persona->id?>" />
                <input type="hidden" name="tipo" value="<?php echo $tipo?>" />
                <input type="hidden" name="area" value="personal" />
                <input type="hidden" name="area" value="<?php echo  $_SESSION["id_colegio"] ?>" />
                </form>
    </div>
</div>




    <!--**********************************************************************************************************************************-->
    <!--**********************************************************************************************************************************-->
    <!--FIN DEL HTML -->
    <!--**********************************************************************************************************************************-->
    <!--**********************************************************************************************************************************-->

    <script>
        // Inyectamos las opciones a JS de forma segura
        window.opcionesCargo = <?= json_encode($opcionesCargo) ?>;
        window.opcionesCiclo = <?= json_encode($opcionesCiclo) ?>;
        window.datDetContratoCtx = {
            id_funcionario: <?= (int)$id ?>,
            id_colegio: <?= (int)$_SESSION['id_colegio'] ?>,
            ano: <?= (int)$ano ?>
        };
    </script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <!-- (Opcional) Bootstrap Icons si no ves el ícono -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="css/carga_docente.css">

    <!--JS propios-->
    <!-- Bootstrap 5 con JS incluido -->
    <script src="../js/jquery-3.6.0.min.js"></script>
    <script src="../js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/validar_formulario.js"></script>
    <script src="../personal/js/dat_det_contrato_acciones.js"></script>
    <script src="../personal/js/dat_det_contrato_totales.js"></script>
    <script src="../personal/js/dat_det_contrato.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-MrcW6ZMFYlzcLA8Nl+NtUVF0sA7MsXsP1UyJoMp4YLEuNSfAP+JcXn/tWtIaxVXM" crossorigin="anonymous">
    </script>
