<?php
session_start();
require("class/mysql.php");
require("class/funciones.php");

$funcion    = new Funciones();
$id_colegio = isset($_SESSION['id_colegio']) ? intval($_SESSION['id_colegio']) : 0;
$nombre_colegio = "";
$funcionarios   = [];

if ($id_colegio > 0) {
    $funcionarios    = $funcion->obtenerFuncionarios($id_colegio);
    $cantidad        = count($funcionarios);
    $db = new MySQL("base", "", "");
    $res = $db->consulta("SELECT nom_colegio FROM colegio WHERE id_colegio = $id_colegio LIMIT 1");
    if ($fila = $db->fetch_array($res)) $nombre_colegio = $fila["nom_colegio"];
    $db->LimpiarConsulta(); $db->CerrarConexion();
} else {
    $cantidad = 0;
}

/* Descarga Excel */
if (isset($_GET['descargar']) && $_GET['descargar'] == 1) {
    header("Content-Type: application/vnd.ms-excel");
    $nombre_archivo = "funcionarios_{$cantidad}_" . preg_replace('/[^a-zA-Z0-9_-]/', '_', $nombre_colegio) . ".xls";
    header("Content-Disposition: attachment; filename=$nombre_archivo");
    header("Pragma: no-cache"); header("Expires: 0");
    echo "<table border='1'><tr>
            <th>ID</th><th>RUN</th><th>Nombre</th><th>Apellido Paterno</th><th>Apellido Materno</th>
            <th>Fecha Nacimiento</th><th>Fallecido</th><th>Fecha Fallecimiento</th>
            <th>Lugar Nacimiento</th><th>Nacionalidad</th><th>Estado Civil</th><th>Sexo</th><th>Identificador</th>
          </tr>";
    foreach ($funcionarios as $f) {
        echo "<tr>";
        foreach (['id_funcionario','run','nombre','ape_paterno','ape_materno','fnacimiento','fallecido','ffallecimiento','lugar_nac','id_nacionalidad','id_ecivil','id_sexo','identificador'] as $k)
            echo "<td>" . htmlspecialchars($f[$k] ?? '') . "</td>";
        echo "</tr>";
    }
    echo "</table>"; exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Exportar Funcionarios</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="../css/index.css">
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <style>
  body { background: var(--bg, #f6f8fe); }

  .export-card {
    max-width: 560px;
    margin: 48px auto;
    background: #fff;
    border-radius: 20px;
    border: 1px solid var(--border, #e5eaf6);
    box-shadow: 0 16px 40px rgba(15,23,42,.10);
    padding: 36px 40px;
  }
  .export-card__icon {
    width: 56px; height: 56px;
    border-radius: 16px;
    background: #ecfdf5;
    border: 1px solid #bbf7d0;
    display: grid; place-items: center;
    font-size: 26px;
    color: #16a34a;
    margin-bottom: 20px;
  }
  .export-card h2 { font-size: 22px; font-weight: 900; color: #0f172a; margin: 0 0 8px; }
  .export-card p  { color: #64748b; font-weight: 700; margin: 0 0 28px; }

  .stat-row {
    display: flex; gap: 14px; margin-bottom: 28px;
  }
  .stat-box {
    flex: 1; padding: 16px;
    border-radius: 14px;
    background: #f6f8fe;
    border: 1px solid var(--border, #e5eaf6);
    text-align: center;
  }
  .stat-box__value { font-size: 28px; font-weight: 900; color: var(--primary, #2f57b7); }
  .stat-box__label { font-size: 12px; font-weight: 800; color: #64748b; margin-top: 4px; }

  .btn-export {
    width: 100%;
    padding: 14px;
    border: none;
    border-radius: 14px;
    background: linear-gradient(135deg, #16a34a, #15803d);
    color: #fff;
    font-size: 15px;
    font-weight: 900;
    cursor: pointer;
    box-shadow: 0 12px 28px rgba(22,163,74,.28);
    transition: .15s ease;
    display: flex; align-items: center; justify-content: center; gap: 10px;
  }
  .btn-export:hover { opacity: .92; transform: translateY(-1px); }
  </style>
</head>
<body>
<div class="export-card">
  <div class="export-card__icon"><i class="bi bi-file-earmark-excel"></i></div>
  <h2>Exportar Funcionarios</h2>
  <p>Descarga el listado completo de funcionarios del colegio en formato Excel.</p>

  <div class="stat-row">
    <div class="stat-box">
      <div class="stat-box__value"><?= $cantidad ?></div>
      <div class="stat-box__label">Funcionarios</div>
    </div>
    <div class="stat-box">
      <div class="stat-box__value" style="font-size:16px; padding-top:6px;"><?= htmlspecialchars($nombre_colegio ?: '—') ?></div>
      <div class="stat-box__label">Colegio</div>
    </div>
  </div>

  <button class="btn-export" onclick="confirmarDescarga(<?= $cantidad ?>, '<?= htmlspecialchars($nombre_colegio, ENT_QUOTES) ?>')">
    <i class="bi bi-download"></i> Descargar Excel
  </button>
</div>

<script>
function confirmarDescarga(cantidad, colegio) {
  Swal.fire({
    title: 'Descargar funcionarios',
    html: '<p style="margin:0; color:#334155; font-size:15px;">¿Descargar el listado de <strong>' + cantidad + '</strong> funcionario(s) del colegio <strong>' + colegio + '</strong>?</p>',
    icon: 'question',
    showCancelButton: true,
    confirmButtonText: 'Sí, descargar',
    cancelButtonText: 'Cancelar',
    confirmButtonColor: '#16a34a',
  }).then(function(r) {
    if (r.isConfirmed) window.location.href = 'exportarExcel.php?descargar=1';
  });
}
</script>
</body>
</html>
