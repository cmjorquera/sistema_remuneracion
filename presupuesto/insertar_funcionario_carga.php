<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../class/mysql.php';
require_once __DIR__ . '/../class/funciones.php';

function responderJson($payload, $status = 200)
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function conectarMysqli($bd)
{
    $conexion = mysqli_connect('localhost', 'personasseduc_seduc', 'Seduc00.,', 'personasseduc_' . $bd);
    if (!$conexion) {
        responderJson(array('ok' => false, 'error' => 'No se pudo conectar a la base de datos.'), 500);
    }

    mysqli_set_charset($conexion, 'utf8mb4');
    return $conexion;
}

function limpiarTexto($valor, $max = 255)
{
    $valor = trim((string)$valor);
    if ($max > 0) {
        $valor = substr($valor, 0, $max);
    }
    return $valor;
}

function normalizarRun($run)
{
    $raw = strtoupper(trim((string)$run));
    $raw = preg_replace('/[^0-9K]/', '', $raw);

    if ($raw === '' || strlen($raw) < 2) {
        return '';
    }

    $dv = substr($raw, -1);
    $num = ltrim(substr($raw, 0, -1), '0');
    if ($num === '') {
        $num = '0';
    }

    return $num . '-' . $dv;
}

function separarNombreCompleto($texto)
{
    $texto = preg_replace('/\s+/', ' ', trim((string)$texto));
    if ($texto === '') {
        return array(
            'nombre' => '',
            'apellido_paterno' => '',
            'apellido_materno' => '',
            'nombre_pila' => ''
        );
    }

    $partes = preg_split('/\s+/', $texto);
    if (!is_array($partes)) {
        $partes = array($texto);
    }

    $apellidoPaterno = isset($partes[0]) ? $partes[0] : '';
    $apellidoMaterno = isset($partes[1]) ? $partes[1] : '';
    $nombres = count($partes) > 2 ? implode(' ', array_slice($partes, 2)) : '';

    if ($nombres === '' && count($partes) === 1) {
        $nombres = $apellidoPaterno;
        $apellidoPaterno = '';
    } elseif ($nombres === '' && count($partes) === 2) {
        $nombres = $apellidoMaterno;
        $apellidoMaterno = '';
    }

    $partesNombre = preg_split('/\s+/', trim($nombres));
    $nombrePila = (is_array($partesNombre) && isset($partesNombre[0])) ? $partesNombre[0] : '';

    return array(
        'nombre' => trim($nombres),
        'apellido_paterno' => trim($apellidoPaterno),
        'apellido_materno' => trim($apellidoMaterno),
        'nombre_pila' => trim($nombrePila)
    );
}

function recalcularMetaCarga(&$payload)
{
    $datos = isset($payload['datos_personales']) && is_array($payload['datos_personales'])
        ? $payload['datos_personales']
        : array();

    $encontrados = 0;
    $noEncontrados = 0;

    foreach ($datos as $fila) {
        if (isset($fila['estado']) && $fila['estado'] === 'Encontrado') {
            $encontrados++;
        } else {
            $noEncontrados++;
        }
    }

    if (!isset($payload['resumen']) || !is_array($payload['resumen'])) {
        $payload['resumen'] = array();
    }
    $payload['resumen']['funcionarios_encontrados'] = $encontrados;
    $payload['resumen']['funcionarios_no_encontrados'] = $noEncontrados;

    if (!isset($payload['meta']) || !is_array($payload['meta'])) {
        $payload['meta'] = array();
    }
    $payload['meta']['puede_guardar'] = (!empty($datos) && $noEncontrados === 0);
}

function normalizarSegmentoArchivo($texto)
{
    $texto = trim((string)$texto);
    if ($texto === '') {
        return 'sin_valor';
    }

    if (function_exists('iconv')) {
        $convertido = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $texto);
        if ($convertido !== false) {
            $texto = $convertido;
        }
    }

    $texto = strtolower($texto);
    $texto = preg_replace('/[^a-z0-9]+/', '_', $texto);
    $texto = trim($texto, '_');

    return $texto !== '' ? $texto : 'sin_valor';
}

function guardarFotoFuncionario($db, $funcion, $idFuncionario, $run, $nombreColegio)
{
    if (
        !isset($_FILES['foto']) ||
        !is_array($_FILES['foto']) ||
        !isset($_FILES['foto']['error']) ||
        (int)$_FILES['foto']['error'] === UPLOAD_ERR_NO_FILE
    ) {
        return array(
            'ok' => true,
            'foto' => 'imagen/funcionario/sin_imagen.png',
            'ruta' => 'imagen/funcionario/sin_imagen.png'
        );
    }

    if ((int)$_FILES['foto']['error'] !== UPLOAD_ERR_OK) {
        return array('ok' => false, 'error' => 'No se pudo subir la imagen.');
    }

    $tmpName = isset($_FILES['foto']['tmp_name']) ? (string)$_FILES['foto']['tmp_name'] : '';
    $mimeType = isset($_FILES['foto']['type']) ? strtolower((string)$_FILES['foto']['type']) : '';
    $nombre = isset($_FILES['foto']['name']) ? strtolower((string)$_FILES['foto']['name']) : '';

    if ($tmpName === '' || (!preg_match('/image\/jpeg/', $mimeType) && !preg_match('/\.jpe?g$/', $nombre))) {
        return array('ok' => false, 'error' => 'La imagen debe estar en formato JPG.');
    }

    $runArchivo = normalizarSegmentoArchivo($run);
    $colegioArchivo = normalizarSegmentoArchivo($nombreColegio);
    $nombreArchivo = $runArchivo . '_' . $colegioArchivo . '.jpg';
    $rutaRelativa = 'images/funcionarios/' . $nombreArchivo;
    $directorioBase = realpath(__DIR__ . '/..');
    if ($directorioBase === false) {
        return array('ok' => false, 'error' => 'No se pudo resolver la carpeta base para las imágenes.');
    }
    $directorio = $directorioBase . DIRECTORY_SEPARATOR . 'images' . DIRECTORY_SEPARATOR . 'funcionarios';
    $rutaAbsoluta = $directorio . DIRECTORY_SEPARATOR . $nombreArchivo;

    if (!is_dir($directorio) && !mkdir($directorio, 0777, true) && !is_dir($directorio)) {
        return array('ok' => false, 'error' => 'No se pudo preparar la carpeta de imágenes.');
    }

    $temporal = tempnam(sys_get_temp_dir(), 'func_');
    if ($temporal === false) {
        return array('ok' => false, 'error' => 'No se pudo preparar la imagen.');
    }

    $funcion->redimensionar_jpeg($tmpName, $temporal, 410, 480, 100);
    $contenido = @file_get_contents($temporal);
    @unlink($temporal);

    if ($contenido === false || file_put_contents($rutaAbsoluta, $contenido) === false) {
        return array('ok' => false, 'error' => 'No se pudo guardar la imagen.');
    }

    $runSql = mysqli_real_escape_string($db, $run);
    $rutaSql = mysqli_real_escape_string($db, $rutaRelativa);
    $sqlUpdateFoto = "UPDATE funcionario SET foto = '{$rutaSql}' WHERE id_funcionario = {$idFuncionario} AND run = '{$runSql}'";
    if (!mysqli_query($db, $sqlUpdateFoto)) {
        return array('ok' => false, 'error' => 'No se pudo actualizar la foto del funcionario.');
    }

    return array('ok' => true, 'foto' => $rutaRelativa, 'ruta' => $rutaRelativa);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responderJson(array('ok' => false, 'error' => 'Método no permitido.'), 405);
}

if (empty($_SESSION['carga_masiva_presupuesto']) || !is_array($_SESSION['carga_masiva_presupuesto'])) {
    responderJson(array('ok' => false, 'error' => 'No hay una carga procesada activa.'), 400);
}

$run = normalizarRun(isset($_POST['rut']) ? $_POST['rut'] : '');
$nombre = limpiarTexto(isset($_POST['nombre']) ? $_POST['nombre'] : '', 30);
$apePaterno = limpiarTexto(isset($_POST['apellido_paterno']) ? $_POST['apellido_paterno'] : '', 30);
$apeMaterno = limpiarTexto(isset($_POST['apellido_materno']) ? $_POST['apellido_materno'] : '', 30);
$fnacimiento = limpiarTexto(isset($_POST['fnacimiento']) ? $_POST['fnacimiento'] : '', 10);
$idSexo = isset($_POST['id_sexo']) ? (int)$_POST['id_sexo'] : 0;
$idNacionalidad = isset($_POST['id_nacionalidad']) ? (int)$_POST['id_nacionalidad'] : 0;
$idEcivil = isset($_POST['id_ecivil']) ? (int)$_POST['id_ecivil'] : 0;
$idColegio = isset($_SESSION['id_colegio']) ? (int)$_SESSION['id_colegio'] : 0;
if ($idColegio <= 0) {
    $idColegio = isset($_POST['id_colegio']) ? (int)$_POST['id_colegio'] : 0;
}

if ($run === '') {
    responderJson(array('ok' => false, 'error' => 'El RUT es obligatorio.'), 400);
}
if ($idColegio <= 0) {
    responderJson(array('ok' => false, 'error' => 'No hay colegio activo para asociar al funcionario.'), 400);
}

$nombreCompletoSeparado = separarNombreCompleto($nombre);
if ($apePaterno === '' && $apeMaterno === '') {
    $apePaterno = limpiarTexto($nombreCompletoSeparado['apellido_paterno'], 30);
    $apeMaterno = limpiarTexto($nombreCompletoSeparado['apellido_materno'], 30);
    $nombre = limpiarTexto($nombreCompletoSeparado['nombre'], 30);
}
$nomPila = limpiarTexto($nombreCompletoSeparado['nombre_pila'] !== '' ? $nombreCompletoSeparado['nombre_pila'] : $nombre, 30);

$db = conectarMysqli('personal');
$funcion = new funciones();
$payload = $_SESSION['carga_masiva_presupuesto'];

mysqli_query($db, 'START TRANSACTION');

$runSql = mysqli_real_escape_string($db, $run);
$sqlExiste = "SELECT id_funcionario, nombre, ape_paterno, ape_materno, fnacimiento, id_nacionalidad, id_ecivil, id_sexo FROM funcionario WHERE run = '{$runSql}' LIMIT 1";
$rsExiste = mysqli_query($db, $sqlExiste);
$rowExiste = ($rsExiste && ($filaExiste = mysqli_fetch_assoc($rsExiste))) ? $filaExiste : null;
$idFuncionario = 0;
$esFuncionarioNuevo = false;

if ($rowExiste) {
    $idFuncionario = (int)$rowExiste['id_funcionario'];
    if ($nombre === '') {
        $nombre = (string)$rowExiste['nombre'];
    }
    if ($apePaterno === '') {
        $apePaterno = (string)$rowExiste['ape_paterno'];
    }
    if ($apeMaterno === '') {
        $apeMaterno = (string)$rowExiste['ape_materno'];
    }
    if ($fnacimiento === '' || $fnacimiento === '0000-00-00') {
        $fnacimiento = (string)$rowExiste['fnacimiento'];
    }
    if ($idNacionalidad <= 0) {
        $idNacionalidad = (int)$rowExiste['id_nacionalidad'];
    }
    if ($idEcivil <= 0) {
        $idEcivil = (int)$rowExiste['id_ecivil'];
    }
    if ($idSexo <= 0) {
        $idSexo = (int)$rowExiste['id_sexo'];
    }
} else {
    if ($nombre === '') {
        responderJson(array('ok' => false, 'error' => 'El nombre es obligatorio.'), 400);
    }
    if ($fnacimiento === '') {
        responderJson(array('ok' => false, 'error' => 'La fecha de nacimiento es obligatoria.'), 400);
    }
    if ($idSexo <= 0 || $idNacionalidad <= 0 || $idEcivil <= 0) {
        responderJson(array('ok' => false, 'error' => 'Debes completar sexo, nacionalidad y estado civil.'), 400);
    }

    $identificador = $funcion->nuevo_ident('funcionario', 'personal', 'identificador', 30);
    $identificadorSql = mysqli_real_escape_string($db, $identificador);
    $nombreSql = mysqli_real_escape_string($db, $nombre);
    $apePaternoSql = mysqli_real_escape_string($db, $apePaterno);
    $apeMaternoSql = mysqli_real_escape_string($db, $apeMaterno);
    $nomPilaSql = mysqli_real_escape_string($db, $nomPila !== '' ? $nomPila : $nombre);
    $fnacimientoSql = mysqli_real_escape_string($db, $fnacimiento);

    $sqlInsert = "
        INSERT INTO funcionario (
            fallecido, ffallecimiento, run, id_trun, nombre, ape_paterno, ape_materno,
            fnacimiento, lugar_nac, nom_pila, cod1_propio, cod2_propio,
            id_nacionalidad, id_ecivil, id_sexo, foto, identificador
        ) VALUES (
            'no', '0000-00-00', '{$runSql}', 1, '{$nombreSql}', '{$apePaternoSql}', '{$apeMaternoSql}',
            '{$fnacimientoSql}', '', '{$nomPilaSql}', '', '',
            {$idNacionalidad}, {$idEcivil}, {$idSexo}, 'imagen/funcionario/sin_imagen.png', '{$identificadorSql}'
        )
    ";

    if (!mysqli_query($db, $sqlInsert)) {
        mysqli_query($db, 'ROLLBACK');
        responderJson(array('ok' => false, 'error' => 'No se pudo insertar el funcionario.', 'detalle' => mysqli_error($db)), 500);
    }

    $idFuncionario = (int)mysqli_insert_id($db);
    $esFuncionarioNuevo = true;
}

$sqlFuncionarioColegio = "
    INSERT INTO funcionario_colegio (id_funcionario, id_colegio, vigente)
    VALUES ({$idFuncionario}, {$idColegio}, 'si')
    ON DUPLICATE KEY UPDATE vigente = VALUES(vigente)
";
if (!mysqli_query($db, $sqlFuncionarioColegio)) {
    mysqli_query($db, 'ROLLBACK');
    responderJson(array('ok' => false, 'error' => 'No se pudo asociar el funcionario al colegio.', 'detalle' => mysqli_error($db)), 500);
}

$fotoGuardada = array(
    'ok' => true,
    'foto' => 'imagen/funcionario/sin_imagen.png',
    'ruta' => 'imagen/funcionario/sin_imagen.png'
);
if ($esFuncionarioNuevo) {
    $fotoGuardada = guardarFotoFuncionario(
        $db,
        $funcion,
        $idFuncionario,
        $run,
        isset($_SESSION['nom_colegio']) ? (string)$_SESSION['nom_colegio'] : ('colegio_' . (string)$idColegio)
    );
    if (empty($fotoGuardada['ok'])) {
        mysqli_query($db, 'ROLLBACK');
        responderJson(array('ok' => false, 'error' => $fotoGuardada['error']), 400);
    }
}

if (isset($payload['datos_personales']) && is_array($payload['datos_personales'])) {
    foreach ($payload['datos_personales'] as &$fila) {
        if (!isset($fila['rut']) || normalizarRun($fila['rut']) !== $run) {
            continue;
        }

        $fila['id'] = $idFuncionario;
        $fila['id_colegio'] = $idColegio;
        $fila['nombre'] = $nombre;
        $fila['apellido_paterno'] = $apePaterno;
        $fila['apellido_materno'] = $apeMaterno;
        $fila['fnacimiento'] = $fnacimiento;
        $fila['id_nacionalidad'] = $idNacionalidad;
        $fila['id_ecivil'] = $idEcivil;
        $fila['id_sexo'] = $idSexo;
        $fila['estado'] = 'Encontrado';
        $fila['estado_bd'] = $esFuncionarioNuevo ? 'Funcionario creado' : 'Funcionario asociado al colegio';
        $fila['estado_insercion'] = 'Pendiente guardar carga';
        $fila['tiene_registros_vigentes'] = false;
        $fila['existe_funcionario_global'] = true;
        $fila['requiere_asociacion_colegio'] = false;
        $fila['tiene_clasificacion_docente'] = false;
        $fila['tiene_horas_lectivas_docente'] = false;
        $fila['tiene_horas_no_lectivas_docente'] = false;
        $fila['tiene_horas_tecnico_pedagogicas_docente'] = false;
        $fila['tiene_horas_no_docentes_docente'] = false;
        $fila['tiene_resumen_distribucion_docente'] = false;
    }
    unset($fila);
}

$bloques = array(
    'clasificacion_profesor',
    'horas_lectivas',
    'horas_no_lectivas',
    'horas_tecnico_pedagogicas',
    'otras_no_docentes',
    'total_horas',
    'turnos_lecturas_horas_lectivas',
    'remuneraciones'
);

foreach ($bloques as $bloque) {
    if (!isset($payload[$bloque]) || !is_array($payload[$bloque])) {
        continue;
    }

    foreach ($payload[$bloque] as &$filaBloque) {
        if (!isset($filaBloque['rut']) || normalizarRun($filaBloque['rut']) !== $run) {
            continue;
        }

        $filaBloque['id_funcionario'] = $idFuncionario;
        $filaBloque['id_colegio'] = $idColegio;
    }
    unset($filaBloque);
}

recalcularMetaCarga($payload);
$_SESSION['carga_masiva_presupuesto'] = $payload;

mysqli_query($db, 'COMMIT');

responderJson(array(
    'ok' => true,
    'mensaje' => $esFuncionarioNuevo ? 'Funcionario creado correctamente.' : 'Funcionario asociado correctamente al colegio activo.',
    'funcionario' => array(
        'id' => $idFuncionario,
        'rut' => $run,
        'nombre' => $nombre,
        'apellido_paterno' => $apePaterno,
        'apellido_materno' => $apeMaterno,
        'id_colegio' => $idColegio,
        'foto' => isset($fotoGuardada['foto']) ? (string)$fotoGuardada['foto'] : '',
        'foto_ruta' => isset($fotoGuardada['ruta']) ? $fotoGuardada['ruta'] : '',
        'estado' => 'Encontrado',
        'estado_bd' => $esFuncionarioNuevo ? 'Funcionario creado' : 'Funcionario asociado al colegio',
        'estado_insercion' => 'Pendiente guardar carga',
        'tiene_registros_vigentes' => false,
        'existe_funcionario_global' => true,
        'requiere_asociacion_colegio' => false,
        'tiene_clasificacion_docente' => false,
        'tiene_horas_lectivas_docente' => false,
        'tiene_horas_no_lectivas_docente' => false,
        'tiene_horas_tecnico_pedagogicas_docente' => false,
        'tiene_horas_no_docentes_docente' => false,
        'tiene_resumen_distribucion_docente' => false
    ),
    'datos_personales' => isset($payload['datos_personales']) ? $payload['datos_personales'] : array(),
    'meta' => isset($payload['meta']) ? $payload['meta'] : array(),
    'resumen' => isset($payload['resumen']) ? $payload['resumen'] : array()
));
