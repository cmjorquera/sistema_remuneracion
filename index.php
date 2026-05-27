<?php
session_start();

/* === DEBUG OPCIONAL (mientras desarrollas) === */
ini_set('display_errors', '1');
ini_set('display_startup_errors', '0');
error_reporting(E_ALL);
/* ============================================ */

require_once __DIR__ . '/class/mysql.php';

/** Conexión a la BD "comun" con tu clase */
$db = new MySQL("sistema_personal", "", "");
if (!$db) {
  die("No fue posible conectar a la base de datos (comun).");
}

$recoverState = isset($_GET['recuperar']) ? trim((string)$_GET['recuperar']) : '';
$recoverEmail = isset($_GET['ru']) ? trim((string)$_GET['ru']) : '';
$recoverMap = [
  'metodo'      => ['type' => 'danger',  'text' => 'La solicitud de recuperacion no es valida.'],
  'vacio'       => ['type' => 'danger',  'text' => 'Ingresa un correo para recuperar tu contrasena.'],
  'formato'     => ['type' => 'danger',  'text' => 'El formato del correo no es valido.'],
  'no_existe'   => ['type' => 'danger',  'text' => 'El correo ingresado no existe en la base de datos.'],
  'limite'      => ['type' => 'warning', 'text' => 'Ya se enviaron 3 solicitudes de recuperacion. Revisa tu correo.'],
  'envio_error' => ['type' => 'danger',  'text' => 'El correo existe, pero no fue posible enviar el mensaje de recuperacion.'],
  'error'       => ['type' => 'danger',  'text' => 'Ocurrio un error al preparar la recuperacion de clave.'],
  'enviado'     => ['type' => 'success', 'text' => 'Se ha mandado un correo para el cambio de clave.'],
];
$recoverNotice = isset($recoverMap[$recoverState]) ? $recoverMap[$recoverState] : null;
$recoverInvalidStates = ['vacio', 'formato', 'no_existe'];
$recoverFieldMessage = 'Ingresa un correo valido registrado en el sistema.';
if ($recoverState === 'vacio')      $recoverFieldMessage = 'Ingresa un correo para continuar.';
elseif ($recoverState === 'formato')  $recoverFieldMessage = 'El formato del correo no es valido.';
elseif ($recoverState === 'no_existe') $recoverFieldMessage = 'El correo ingresado no existe en la base de datos.';

// Detectar IP del cliente (considera proxy)
$clientIP = '';
if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
    $parts = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
    $clientIP = trim($parts[0]);
} elseif (!empty($_SERVER['REMOTE_ADDR'])) {
    $clientIP = $_SERVER['REMOTE_ADDR'];
}

// Buscar colegio por IP
$colegioIP       = null;
$colorPrincipal  = '#1e3a5f';
$colorSecundario = '#2d5986';
$idColegioIP     = 0;
$nomColegioIP    = '';

if ($clientIP !== '') {
    $ipEsc = addslashes($clientIP);
    $rsIP  = $db->consulta("SELECT id_colegio, nom_colegio, color_principal, color_secundario FROM colegio WHERE ip = '{$ipEsc}' LIMIT 1");
    if ($rsIP && $db->num_rows($rsIP) > 0) {
        $colegioIP = $db->fetch_array($rsIP);
        $idColegioIP     = (int)$colegioIP['id_colegio'];
        $nomColegioIP    = (string)$colegioIP['nom_colegio'];
        if (!empty($colegioIP['color_principal']))  $colorPrincipal  = $colegioIP['color_principal'];
        if (!empty($colegioIP['color_secundario'])) $colorSecundario = $colegioIP['color_secundario'];
    }
}

// Buscar logo del colegio detectado por IP
$logoPath = 'images/graphic5.svg';
if ($idColegioIP > 0) {
    foreach (['png','jpg','jpeg'] as $ext) {
        if (file_exists(__DIR__ . "/imagen/escudo/{$idColegioIP}.{$ext}")) {
            $logoPath = "imagen/escudo/{$idColegioIP}.{$ext}";
            break;
        }
    }
}

/** Cargar colegios */
$colegios = [];
$sql = "SELECT id_colegio, nom_colegio, web_colegio, email_entrevista, email_comunicaciones,
               color_principal, color_secundario
FROM colegio
WHERE id_colegio IN (1,8,9,10,11,12,13,15)
ORDER BY id_colegio ASC;";

try {
  if (method_exists($db, 'consulta')) {
    $rs = $db->consulta($sql);
    if ($rs) {
      if (method_exists($db, 'fetch_assoc')) {
        while ($row = $db->fetch_assoc($rs)) $colegios[] = $row;
      } elseif (method_exists($db, 'fetch_array')) {
        while ($row = $db->fetch_array($rs)) $colegios[] = $row;
      }
    }
  } elseif (method_exists($db, 'query')) {
    $rs = $db->query($sql);
    while ($row = $rs->fetch_assoc()) $colegios[] = $row;
  }
} catch (Throwable $e) {
  die("Error al consultar colegios: " . $e->getMessage());
}

/** Helper de error BD */
function mysql_last_error_str($db) {
  foreach (['error','Error','ultimo_error','lastError','getLastError'] as $m) {
    if (method_exists($db, $m)) {
      $val = $db->$m();
      if ($val) return (string)$val;
    }
    if (property_exists($db, $m) && !empty($db->$m)) return (string)$db->$m;
  }
  return '';
}

function normalizar_dominio($valor) {
  $valor = trim((string)$valor);
  if ($valor === '') return '';
  if (strpos($valor, '@') !== false) {
    $partes = explode('@', $valor);
    $valor = end($partes);
  } else {
    if (!preg_match('#^https?://#i', $valor)) $valor = 'https://' . $valor;
    $host = parse_url($valor, PHP_URL_HOST);
    if (is_string($host) && $host !== '') $valor = $host;
  }
  $valor = strtolower(trim($valor, " \t\n\r\0\x0B/"));
  if (strpos($valor, 'www.') === 0) $valor = substr($valor, 4);
  return $valor;
}

foreach ($colegios as &$colegio) {
  $dominios = [];
  foreach (['web_colegio', 'email_entrevista', 'email_comunicaciones'] as $campo) {
    $dominio = normalizar_dominio(isset($colegio[$campo]) ? $colegio[$campo] : '');
    if ($dominio !== '') $dominios[] = $dominio;
  }
  if (!empty($colegio['nom_colegio']) && stripos($colegio['nom_colegio'], 'Seduc') !== false) {
    $dominios[] = 'seduc.cl';
  }
  $colegio['dominios_login'] = array_values(array_unique($dominios));
}
unset($colegio);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>SEDUC Chile — Sistema Panel Central</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

  <style>
    /* ══════════════════════════════════════════════════
       CSS VARIABLES — se sobreescriben por colegio/IP
    ══════════════════════════════════════════════════ */
    :root {
      --lc-primary:   <?= htmlspecialchars($colorPrincipal,  ENT_QUOTES, 'UTF-8') ?>;
      --lc-secondary: <?= htmlspecialchars($colorSecundario, ENT_QUOTES, 'UTF-8') ?>;
      --lc-accent:    #c9a84c;
      --sidebar-bg:   #2b2f38;
      --sidebar-text: #f0f0f0;
      --form-bg:      #f4f5f7;
    }

    /* ── Reset & base ── */
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    html, body { height: 100%; font-family: 'Inter', sans-serif; }

    /* ══════════════════════════════════════════════════
       LAYOUT: split screen
    ══════════════════════════════════════════════════ */
    .lc-wrapper {
      display: flex;
      min-height: 100vh;
    }

    /* ── Panel izquierdo (oscuro) ── */
    .lc-left {
      width: 50%;
      background: var(--sidebar-bg);
      display: flex;
      flex-direction: column;
      justify-content: space-between;
      padding: 48px 56px;
      position: relative;
      overflow: hidden;
      color: var(--sidebar-text);
    }

    /* Textura sutil */
    .lc-left::before {
      content: '';
      position: absolute;
      inset: 0;
      background:
        radial-gradient(ellipse 60% 50% at 20% 80%, rgba(255,255,255,.03) 0%, transparent 60%),
        radial-gradient(ellipse 40% 60% at 80% 10%, rgba(255,255,255,.02) 0%, transparent 50%);
      pointer-events: none;
    }

    .lc-brand {
      display: flex;
      align-items: center;
      gap: 14px;
      position: relative;
      z-index: 1;
    }
    .lc-brand-icon {
      width: 44px;
      height: 44px;
      background: rgba(255,255,255,.10);
      border-radius: 10px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 20px;
    }
    .lc-brand-name { font-size: .95rem; font-weight: 600; line-height: 1.2; }
    .lc-brand-sub  { font-size: .75rem; color: rgba(255,255,255,.5); font-weight: 400; }

    .lc-hero {
      position: relative;
      z-index: 1;
      flex: 1;
      display: flex;
      flex-direction: column;
      justify-content: center;
    }
    .lc-accent-bar {
      width: 40px;
      height: 3px;
      background: var(--lc-accent);
      border-radius: 2px;
      margin-bottom: 24px;
    }
    .lc-hero h1 {
      font-size: 2.15rem;
      font-weight: 700;
      line-height: 1.25;
      letter-spacing: -.02em;
      margin-bottom: 16px;
    }
    .lc-hero p {
      font-size: .9rem;
      color: rgba(255,255,255,.62);
      line-height: 1.7;
      max-width: 360px;
      margin-bottom: 28px;
    }
    .lc-tagline {
      font-style: italic;
      font-size: .88rem;
      color: var(--lc-accent);
      font-weight: 500;
    }

    /* Logo colegio detectado por IP */
    .lc-school-logo-wrap {
      margin-top: 20px;
      display: flex;
      flex-direction: column;
      align-items: flex-start;
      gap: 8px;
    }
    #previewColegio {
      height: 56px;
      width: auto;
      object-fit: contain;
      opacity: 0;
      transition: opacity .35s ease;
    }
    #previewColegio.show { opacity: 1; }
    .lc-school-name {
      font-size: .8rem;
      font-weight: 600;
      color: rgba(255,255,255,.75);
      transition: opacity .22s ease;
    }

    .lc-footer {
      position: relative;
      z-index: 1;
      font-size: .72rem;
      color: rgba(255,255,255,.3);
    }

    /* ── Panel derecho (claro) ── */
    .lc-right {
      width: 50%;
      background: var(--form-bg);
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      padding: 48px 40px;
      position: relative;
    }

    /* ══════════════════════════════════════════════════
       INDICADORES ECONÓMICOS — barra superior derecha
    ══════════════════════════════════════════════════ */
    .lc-indicators {
      width: 100%;
      max-width: 480px;
      background: linear-gradient(135deg, var(--lc-primary) 0%, var(--lc-secondary) 100%);
      border-radius: 14px;
      padding: 18px 24px;
      display: flex;
      justify-content: space-around;
      align-items: center;
      gap: 8px;
      margin-bottom: 32px;
      box-shadow: 0 4px 24px rgba(0,0,0,.12);
    }
    .lc-ind-item {
      text-align: center;
      flex: 1;
    }
    .lc-ind-item .ind-icon {
      font-size: 1.25rem;
      margin-bottom: 4px;
      display: block;
    }
    .lc-ind-item .ind-label {
      font-size: .68rem;
      color: rgba(255,255,255,.7);
      font-weight: 500;
      letter-spacing: .04em;
      text-transform: uppercase;
      display: block;
      margin-bottom: 3px;
    }
    .lc-ind-item .ind-value {
      font-size: .9rem;
      font-weight: 700;
      color: #fff;
      display: block;
      min-height: 1.2em;
    }
    .lc-ind-item .ind-value.loading {
      color: rgba(255,255,255,.4);
    }
    .lc-ind-sep {
      width: 1px;
      height: 36px;
      background: rgba(255,255,255,.18);
      flex-shrink: 0;
    }

    /* IPC: puede ser positivo (verde) o negativo (rojo) */
    #valor-ipc[data-neg="true"]  { color: #ff7b7b !important; }
    #valor-ipc[data-neg="false"] { color: #7be3a5 !important; }

    /* ══════════════════════════════════════════════════
       TARJETA DE FORMULARIO
    ══════════════════════════════════════════════════ */
    .lc-card {
      background: #ffffff;
      border-radius: 18px;
      padding: 40px 40px 36px;
      width: 100%;
      max-width: 480px;
      box-shadow: 0 2px 32px rgba(0,0,0,.07), 0 1px 4px rgba(0,0,0,.04);
    }

    .lc-card-title {
      font-size: 1.55rem;
      font-weight: 700;
      color: #1a1d23;
      margin-bottom: 4px;
      letter-spacing: -.02em;
    }
    .lc-card-sub {
      font-size: .82rem;
      color: #8a8e99;
      margin-bottom: 28px;
    }

    /* Labels */
    .lc-label {
      font-size: .78rem;
      font-weight: 600;
      color: #4a4e5a;
      letter-spacing: .02em;
      margin-bottom: 6px;
      display: flex;
      justify-content: space-between;
      align-items: center;
    }
    .lc-label a {
      font-weight: 400;
      color: var(--lc-primary);
      text-decoration: none;
      font-size: .75rem;
    }
    .lc-label a:hover { text-decoration: underline; }

    /* Inputs */
    .lc-input {
      width: 100%;
      height: 44px;
      border: 1.5px solid #e2e4ea;
      border-radius: 10px;
      padding: 0 14px;
      font-size: .88rem;
      color: #1a1d23;
      background: #fafbfc;
      transition: border-color .2s, box-shadow .2s;
      outline: none;
    }
    .lc-input:focus {
      border-color: var(--lc-primary);
      box-shadow: 0 0 0 3px color-mix(in srgb, var(--lc-primary) 15%, transparent);
      background: #fff;
    }
    .lc-input.is-invalid { border-color: #e74c3c !important; }
    .invalid-feedback { font-size: .75rem; color: #e74c3c; margin-top: 4px; }

    /* Input con botón ojo */
    .lc-input-group {
      position: relative;
    }
    .lc-input-group .lc-input { padding-right: 44px; }
    .lc-eye-btn {
      position: absolute;
      right: 12px;
      top: 50%;
      transform: translateY(-50%);
      background: none;
      border: none;
      cursor: pointer;
      color: #9ca3af;
      padding: 4px;
      font-size: 1rem;
      line-height: 1;
      transition: color .15s;
    }
    .lc-eye-btn:hover { color: var(--lc-primary); }

    /* Checkbox remember */
    .lc-check-wrap {
      display: flex;
      align-items: center;
      gap: 8px;
      margin: 18px 0;
    }
    .lc-check-wrap input[type="checkbox"] {
      width: 16px;
      height: 16px;
      accent-color: var(--lc-primary);
      cursor: pointer;
    }
    .lc-check-wrap label {
      font-size: .82rem;
      color: #5a5f6e;
      cursor: pointer;
      user-select: none;
    }

    /* Botón principal */
    .lc-btn {
      width: 100%;
      height: 46px;
      background: var(--lc-primary);
      color: #fff;
      border: none;
      border-radius: 10px;
      font-size: .92rem;
      font-weight: 600;
      cursor: pointer;
      transition: background .2s, transform .15s, box-shadow .2s;
      letter-spacing: .01em;
      box-shadow: 0 4px 14px color-mix(in srgb, var(--lc-primary) 35%, transparent);
    }
    .lc-btn:hover {
      background: color-mix(in srgb, var(--lc-primary) 85%, #000);
      transform: translateY(-1px);
      box-shadow: 0 6px 20px color-mix(in srgb, var(--lc-primary) 40%, transparent);
    }
    .lc-btn:active { transform: translateY(0); }

    /* Texto legal al pie de la tarjeta */
    .lc-legal {
      font-size: .72rem;
      color: #b0b4bf;
      text-align: center;
      margin-top: 20px;
      line-height: 1.5;
    }

    /* Alertas */
    .lc-alert {
      border-radius: 10px;
      font-size: .82rem;
      padding: 10px 14px;
      margin-bottom: 18px;
    }

    /* Select admin */
    #wrap-colegio-admin {
      display: none;
      animation: fadeInDown .25s ease;
    }
    #wrap-colegio-admin::before {
      content: '⚙ Admin — selecciona colegio';
      display: block;
      font-size: .7rem;
      font-weight: 700;
      letter-spacing: .06em;
      text-transform: uppercase;
      color: #8a8e99;
      margin-bottom: 6px;
    }
    #sel-colegio-admin {
      width: 100%;
      height: 44px;
      border: 1.5px solid #e2e4ea;
      border-radius: 10px;
      padding: 0 14px;
      font-size: .85rem;
      color: #1a1d23;
      background: #fafbfc;
      appearance: none;
      cursor: pointer;
    }
    #sel-colegio-admin:focus {
      border-color: var(--lc-primary);
      outline: none;
    }

    @keyframes fadeInDown {
      from { opacity: 0; transform: translateY(-8px); }
      to   { opacity: 1; transform: translateY(0); }
    }

    /* Transición suave post-carga */
    body.lc-ready .lc-btn {
      transition: background .55s ease, transform .15s, box-shadow .2s;
    }

    /* ══════════════════════════════════════════════════
       RESPONSIVE
    ══════════════════════════════════════════════════ */
    @media (max-width: 900px) {
      .lc-left  { display: none; }
      .lc-right { width: 100%; padding: 32px 20px; }
      .lc-indicators { max-width: 100%; }
      .lc-card { max-width: 100%; padding: 28px 22px; }
    }

    /* ══════════════════════════════════════════════════
       MODAL RECUPERAR
    ══════════════════════════════════════════════════ */
    .recovery-modal-header {
      background: linear-gradient(135deg, var(--lc-primary) 0%, var(--lc-secondary) 100%);
      color: #fff;
      border-radius: 12px 12px 0 0;
      padding: 20px 24px;
      display: flex;
      justify-content: space-between;
      align-items: flex-start;
    }
    .recovery-modal-kicker {
      font-size: .7rem;
      letter-spacing: .08em;
      text-transform: uppercase;
      opacity: .7;
      display: block;
      margin-bottom: 2px;
    }
    .recovery-modal-header .btn-close { filter: invert(1); }
    .recovery-modal-copy { font-size: .85rem; color: #5a5f6e; margin-bottom: 16px; }
    .recovery-label { font-size: .78rem; font-weight: 600; color: #4a4e5a; margin-bottom: 6px; }
    .recovery-modal-footer { padding: 16px 24px; }
    .recovery-alert { font-size: .82rem; border-radius: 8px; }
  </style>
</head>

<body>

<div class="lc-wrapper">

  <!-- ═══════════════ PANEL IZQUIERDO ═══════════════ -->
  <div class="lc-left">

    <!-- Brand -->
    <div class="lc-brand">
      <div class="lc-brand-icon">
        <i class="bi bi-mortarboard-fill" style="color:#fff;"></i>
      </div>
      <div>
        <div class="lc-brand-name">SEDUC Chile</div>
        <div class="lc-brand-sub">Servicio de Educación</div>
      </div>
    </div>

    <!-- Hero content -->
    <div class="lc-hero">
      <div class="lc-accent-bar"></div>
      <h1>Optimiza tu gestión con la plataforma de contratos.</h1>
      <p>
        Plataforma institucional para la administración de contratos,
        asignación de horas y gestión de horarios del personal SEDUC.
        Diseñada para funcionarios y directivos de los establecimientos
        educacionales bajo dependencia del Servicio Local de Educación Pública.
      </p>
      <div class="lc-tagline">"Educar para servir."</div>

      <!-- Logo + nombre colegio (se actualiza dinámicamente) -->
      <div class="lc-school-logo-wrap">
        <img id="previewColegio" class="show" src="<?= htmlspecialchars($logoPath, ENT_QUOTES, 'UTF-8') ?>" alt="Logo colegio">
        <span id="lc-school-name" class="lc-school-name" style="<?= $nomColegioIP ? '' : 'display:none;' ?>"><?= htmlspecialchars($nomColegioIP, ENT_QUOTES, 'UTF-8') ?></span>
      </div>
    </div>

    <!-- Footer -->
    <div class="lc-footer">
      &copy; <?= date('Y') ?> Servicio Local de Educación Pública
    </div>

  </div><!-- /lc-left -->


  <!-- ═══════════════ PANEL DERECHO ═══════════════ -->
  <div class="lc-right">

    <!-- ── Indicadores económicos ── -->
    <div class="lc-indicators" id="indicadores">
      <div class="lc-ind-item">
        <span class="ind-icon"><i class="bi bi-cash-coin" style="color:#7be3c3;"></i></span>
        <span class="ind-label">UF</span>
        <span class="ind-value loading" id="valor-uf">—</span>
      </div>
      <div class="lc-ind-sep"></div>
      <div class="lc-ind-item">
        <span class="ind-icon"><i class="bi bi-currency-dollar" style="color:#7ec8f7;"></i></span>
        <span class="ind-label">Dólar</span>
        <span class="ind-value loading" id="valor-dolar">—</span>
      </div>
      <div class="lc-ind-sep"></div>
      <div class="lc-ind-item">
        <span class="ind-icon"><i class="bi bi-currency-exchange" style="color:#b8d4ff;"></i></span>
        <span class="ind-label">Euro</span>
        <span class="ind-value loading" id="valor-euro">—</span>
      </div>
      <div class="lc-ind-sep"></div>
      <div class="lc-ind-item">
        <span class="ind-icon"><i class="bi bi-graph-up-arrow" style="color:#ff9f9f;"></i></span>
        <span class="ind-label">IPC</span>
        <span class="ind-value loading" id="valor-ipc">—</span>
      </div>
    </div>

    <!-- ── Tarjeta de login ── -->
    <div class="lc-card">

      <div class="lc-card-title">Iniciar sesión</div>
      <div class="lc-card-sub">Acceso restringido a personal autorizado.</div>

      <?php if (empty($colegios)): ?>
        <div class="alert alert-warning lc-alert">
          No se pudieron cargar los colegios.
          <?php $dberr = mysql_last_error_str($db); if ($dberr) echo "<div class='small text-muted'>BD: ".htmlspecialchars($dberr)."</div>"; ?>
        </div>
      <?php endif; ?>

      <?php
      // ── Mensajes de error/éxito ──
      $errMsg = '';
      if (isset($_GET['error'])) {
        $map = [
          'metodo'                   => 'Método no permitido.',
          'usuario_vacio'            => 'Ingresa un correo válido.',
          'formato_incorrecto'       => 'Formato de correo inválido.',
          'clave_vacio'              => 'La contraseña es obligatoria.',
          'usuario_no_existe'        => 'El usuario no existe.',
          'credenciales_incorrectas' => 'Correo o contraseña incorrectos.',
          'error'                    => 'Ocurrió un error. Intenta nuevamente.'
        ];
        $err = $_GET['error'];
        $errMsg = isset($map[$err]) ? $map[$err] : 'Ocurrió un error. Intenta nuevamente.';
      }
      if (!empty($errMsg)):
      ?>
        <div class="alert alert-danger alert-dismissible fade show lc-alert" role="alert" id="serverMsg">
          <?= htmlspecialchars($errMsg) ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
        </div>
      <?php endif; ?>

      <?php if (isset($_GET['ok']) && $_GET['ok'] === 'recuperar_enviado'): ?>
        <div class="alert alert-success alert-dismissible fade show lc-alert" role="alert">
          Si el correo existe, te enviaremos instrucciones para recuperar tu contraseña.
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
        </div>
      <?php endif; ?>

      <script>var LC_IP_ID = <?= $idColegioIP ?>;</script>

      <form id="formLogin" method="POST" action="ingresar.php">

        <!-- Correo -->
        <div style="margin-bottom:18px;">
          <label class="lc-label" for="username">
            Correo institucional
          </label>
          <input type="email" id="username" name="username"
                 class="lc-input"
                 placeholder="usuario@seduc.cl"
                 autocomplete="username"
                 required autofocus
                 value="<?= isset($_GET['u']) ? htmlspecialchars($_GET['u']) : '' ?>">
          <div class="invalid-feedback">Ingresa un correo válido.</div>
        </div>

        <!-- Contraseña -->
        <div style="margin-bottom:4px;">
          <label class="lc-label" for="password">
            Contraseña
            <a href="#" data-bs-toggle="modal" data-bs-target="#modalRecuperar">¿Olvidaste tu clave?</a>
          </label>
          <div class="lc-input-group">
            <input id="password" name="password" type="password"
                   class="lc-input"
                   placeholder="••••••••"
                   autocomplete="current-password"
                   required>
            <button class="lc-eye-btn" type="button" id="togglePassword" aria-label="Mostrar contraseña" title="Mostrar contraseña">
              <i id="iconToggle" class="bi bi-eye"></i>
            </button>
          </div>
          <div class="invalid-feedback">La contraseña es obligatoria.</div>
        </div>

        <!-- Select admin (oculto por defecto) -->
        <div id="wrap-colegio-admin" style="margin-top:14px;">
          <select id="sel-colegio-admin" class="form-select">
            <option value="">Selecciona un colegio…</option>
            <?php foreach ($colegios as $c): ?>
              <option value="<?= (int)$c['id_colegio'] ?>"
                      data-primary="<?= htmlspecialchars((string)$c['color_principal'],  ENT_QUOTES, 'UTF-8') ?>"
                      data-secondary="<?= htmlspecialchars((string)$c['color_secundario'], ENT_QUOTES, 'UTF-8') ?>"
                      data-name="<?= htmlspecialchars((string)$c['nom_colegio'], ENT_QUOTES, 'UTF-8') ?>"
                      <?= ($idColegioIP > 0 && (int)$c['id_colegio'] === $idColegioIP) ? 'selected' : '' ?>>
                <?= htmlspecialchars($c['nom_colegio']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <input type="hidden" id="id_colegio" name="id_colegio" value="0">

        <!-- Recordar sesión -->
        <div class="lc-check-wrap">
          <input type="checkbox" id="remember" name="remember" checked>
          <label for="remember">Mantener sesión iniciada</label>
        </div>

        <button type="submit" class="lc-btn">Ingresar al panel</button>

      </form>

      <p class="lc-legal">Al continuar aceptas los términos de uso y la política de privacidad institucional.</p>

    </div><!-- /lc-card -->

  </div><!-- /lc-right -->

</div><!-- /lc-wrapper -->


<!-- ══════════════════ MODAL RECUPERAR ══════════════════ -->
<div class="modal fade" id="modalRecuperar" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form class="modal-content" method="post" action="recuperar.php" style="border-radius:14px;overflow:hidden;border:none;">
      <div class="recovery-modal-header">
        <div>
          <span class="recovery-modal-kicker">Acceso seguro</span>
          <h5 class="modal-title mb-0" style="font-size:1.05rem;font-weight:700;">Recuperar contraseña</h5>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
      </div>
      <div class="modal-body" style="padding:24px;">
        <p class="recovery-modal-copy">Ingresa tu correo institucional y te enviaremos el enlace para cambiar tu clave.</p>
        <?php if ($recoverNotice): ?>
          <div class="alert alert-<?= htmlspecialchars($recoverNotice['type']) ?> recovery-alert" role="alert">
            <?= htmlspecialchars($recoverNotice['text']) ?>
          </div>
        <?php endif; ?>
        <div>
          <label for="recoveryEmail" class="recovery-label">Correo</label>
          <input type="email" id="recoveryEmail" name="email"
                 class="form-control <?= in_array($recoverState, $recoverInvalidStates, true) ? 'is-invalid' : '' ?>"
                 required
                 value="<?= htmlspecialchars($recoverEmail !== '' ? $recoverEmail : (isset($_GET['u']) ? $_GET['u'] : '')) ?>"
                 placeholder="tucorreo@dominio.com">
          <div class="invalid-feedback"><?= htmlspecialchars($recoverFieldMessage) ?></div>
        </div>
      </div>
      <div class="recovery-modal-footer d-flex justify-content-end gap-2" style="border-top:1px solid #f0f0f0;">
        <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
        <button type="submit" class="btn btn-primary btn-sm" style="background:var(--lc-primary);border-color:var(--lc-primary);">Enviar</button>
      </div>
    </form>
  </div>
</div>


<!-- ══════════════════ SCRIPTS ══════════════════ -->
<script src="js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<!-- ── Indicadores mindicador.cl ── -->
<script>
document.addEventListener('DOMContentLoaded', () => {
  const el   = id => document.getElementById(id);
  const base = 'https://mindicador.cl/api/';

  const fmtCLP = v => (typeof v === 'number' && isFinite(v))
    ? '$' + v.toLocaleString('es-CL', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
    : '—';

  const fmtPct = v => (typeof v === 'number' && isFinite(v))
    ? (v >= 0 ? '+' : '') + v.toFixed(2) + '%'
    : '—';

  const setVal = (elId, fmt, data) => {
    const v   = data?.serie?.[0]?.valor ?? null;
    const el2 = el(elId);
    if (el2) {
      el2.textContent = v !== null ? fmt(v) : '—';
      el2.classList.remove('loading');
      if (elId === 'valor-ipc' && v !== null) {
        el2.dataset.neg = v < 0 ? 'true' : 'false';
      }
    }
  };

  ['uf','dolar','euro','ipc'].forEach(ind => {
    const elId = 'valor-' + ind;
    const fmt  = ind === 'ipc' ? fmtPct : fmtCLP;
    fetch(base + ind)
      .then(r => r.json())
      .then(d => setVal(elId, fmt, d))
      .catch(() => { const e = el(elId); if (e) { e.textContent = '—'; e.classList.remove('loading'); } });
  });
});
</script>

<!-- ── Colores dinámicos + admin ── -->
<script>
(() => {
  const root      = document.documentElement;
  const emailEl   = document.getElementById('username');
  const imgEl     = document.getElementById('previewColegio');
  const nameEl    = document.getElementById('lc-school-name');
  const wrapSel   = document.getElementById('wrap-colegio-admin');
  const selAdmin  = document.getElementById('sel-colegio-admin');
  const hiddenCC  = document.getElementById('id_colegio');
  if (!emailEl) return;

  var timer = null;

  function setColors(primary, secondary) {
    if (primary)   root.style.setProperty('--lc-primary',   primary);
    if (secondary) root.style.setProperty('--lc-secondary', secondary);
  }

  // Actualiza el nombre del colegio en el panel izquierdo con fade
  function setSchoolName(nombre) {
    if (!nameEl) return;
    if (!nombre) {
      nameEl.style.opacity = '0';
      setTimeout(function() { nameEl.style.display = 'none'; nameEl.textContent = ''; }, 220);
      return;
    }
    nameEl.style.transition = 'opacity .22s ease';
    nameEl.style.opacity    = '0';
    setTimeout(function() {
      nameEl.textContent  = nombre;
      nameEl.style.display = 'block';
      // Forzar reflow para que la transición de entrada funcione
      void nameEl.offsetHeight;
      nameEl.style.opacity = '1';
    }, 220);
  }

  function setLogo(id) {
    if (!imgEl || !id) return;
    var exts = ['png','jpg','jpeg'], i = 0;
    (function probar() {
      if (i >= exts.length) { imgEl.src = 'images/graphic5.svg'; return; }
      var ruta = 'imagen/escudo/' + id + '.' + exts[i++];
      fetch(ruta, { method: 'HEAD' })
        .then(function(r) {
          if (r.ok) {
            imgEl.classList.remove('show');
            imgEl.src = ruta;
            setTimeout(function(){ imgEl.classList.add('show'); }, 10);
          } else probar();
        }).catch(probar);
    })();
  }

  if (selAdmin) {
    selAdmin.addEventListener('change', function() {
      var opt = this.options[this.selectedIndex];
      if (opt && opt.value) {
        hiddenCC.value = opt.value;
        setColors(opt.dataset.primary, opt.dataset.secondary);
        setLogo(opt.value);
        setSchoolName(opt.dataset.name || opt.text);
      } else {
        hiddenCC.value = '0';
        // Si deselecciona, restaurar el nombre del colegio por IP si existe
        setSchoolName('<?= addslashes(htmlspecialchars($nomColegioIP, ENT_QUOTES, 'UTF-8')) ?>');
      }
    });
  }

  function buscarUsuario(email) {
    if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
      if (wrapSel) wrapSel.style.display = 'none';
      hiddenCC.value = '0';
      return;
    }
    fetch('ajax/get_usuario_info.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: 'email=' + encodeURIComponent(email)
    })
    .then(function(r){ return r.json(); })
    .then(function(data) {
      if (!data.found) {
        if (wrapSel) wrapSel.style.display = 'none';
        hiddenCC.value = '0';
        return;
      }
      setColors(data.color_principal, data.color_secundario);
      setLogo(data.id_colegio);
      setSchoolName(data.nom_colegio || '');
      if (data.is_admin && wrapSel) {
        wrapSel.style.display = 'block';
        var preId = LC_IP_ID || data.id_colegio;
        if (selAdmin && preId) {
          selAdmin.value = preId;
          var opt = selAdmin.options[selAdmin.selectedIndex];
          if (opt && opt.value) {
            hiddenCC.value = opt.value;
            setColors(opt.dataset.primary, opt.dataset.secondary);
            setLogo(opt.value);
            setSchoolName(opt.dataset.name || opt.text);
          }
        }
      } else {
        if (wrapSel) wrapSel.style.display = 'none';
        hiddenCC.value = '0';
      }
    })
    .catch(function(){});
  }

  window.addEventListener('load', function() {
    document.body.classList.add('lc-ready');
  });

  emailEl.addEventListener('input', function() {
    clearTimeout(timer);
    var val = this.value;
    timer = setTimeout(function(){ buscarUsuario(val); }, 500);
  });

  if (emailEl.value) buscarUsuario(emailEl.value);
})();
</script>

<!-- ── Toggle contraseña ── -->
<script>
(() => {
  const pwd       = document.getElementById('password');
  const toggleBtn = document.getElementById('togglePassword');
  const icon      = document.getElementById('iconToggle');
  if (!pwd || !toggleBtn || !icon) return;
  toggleBtn.addEventListener('click', () => {
    const isPassword = pwd.getAttribute('type') === 'password';
    pwd.setAttribute('type', isPassword ? 'text' : 'password');
    icon.classList.toggle('bi-eye',       !isPassword);
    icon.classList.toggle('bi-eye-slash',  isPassword);
  });
})();
</script>

<!-- ── Ocultar alerta al editar inputs ── -->
<script>
document.addEventListener('DOMContentLoaded', () => {
  const alertBox  = document.querySelector('.alert[id="serverMsg"]');
  const formInputs= document.querySelectorAll('#formLogin input, #formLogin select');
  if (!alertBox) return;
  const hideAlert = () => {
    alertBox.classList.add('fade');
    alertBox.classList.remove('show');
    setTimeout(() => alertBox.remove(), 300);
  };
  formInputs.forEach(el => {
    el.addEventListener('focus',  hideAlert);
    el.addEventListener('input',  hideAlert);
    el.addEventListener('change', hideAlert);
  });
});
</script>

<!-- ── Validación front-end ── -->
<script>
(() => {
  const emailOK = v => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v);
  const form     = document.getElementById('formLogin');
  const username = document.getElementById('username');
  const password = document.getElementById('password');
  if (!form) return;

  function showError(el, msg) {
    el.classList.add('is-invalid');
    const fb = el.closest('div').querySelector('.invalid-feedback');
    if (fb) fb.textContent = msg;
  }
  function clearError(el) { el.classList.remove('is-invalid'); }

  form.addEventListener('submit', e => {
    if (form.getAttribute('action') !== 'ingresar.php') return;
    e.preventDefault();
    [username, password].forEach(clearError);
    let firstInvalid = null;
    if (!username.value.trim() || !emailOK(username.value.trim())) {
      showError(username, 'Ingresa un correo válido.');
      firstInvalid = firstInvalid || username;
    }
    if (!password.value.trim()) {
      showError(password, 'La contraseña es obligatoria.');
      firstInvalid = firstInvalid || password;
    }
    if (firstInvalid) { firstInvalid.focus(); return; }
    form.submit();
  });
})();
</script>

<!-- ── Modal recuperar: abrir si hay estado de error ── -->
<script>
(() => {
  const modalEl      = document.getElementById('modalRecuperar');
  const recoveryInput= document.getElementById('recoveryEmail');
  if (!modalEl || !recoveryInput) return;

  const recoveryForm  = modalEl.querySelector('form');
  const recoveryState = <?= json_encode($recoverState, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
  const shouldOpen    = ['vacio','formato','no_existe','limite','envio_error','error','enviado'].includes(recoveryState);
  const emailOK       = v => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v);

  recoveryForm.addEventListener('submit', e => {
    recoveryInput.classList.remove('is-invalid');
    if (!recoveryInput.value.trim() || !emailOK(recoveryInput.value.trim())) {
      e.preventDefault();
      recoveryInput.classList.add('is-invalid');
      recoveryInput.focus();
    }
  });

  recoveryInput.addEventListener('input', () => {
    recoveryInput.classList.remove('is-invalid');
  });

  if (shouldOpen && typeof bootstrap !== 'undefined' && bootstrap.Modal) {
    new bootstrap.Modal(modalEl).show();
  }
})();
</script>

</body>
</html>
