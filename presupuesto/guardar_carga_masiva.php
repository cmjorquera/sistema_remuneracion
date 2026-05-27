<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../class/mysql.php';

function responder($payload, $status = 200)
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function conectarMysqli($bd)
{
    $conexion = mysqli_connect('localhost', 'personasseduc_seduc', 'Seduc00.,', 'personasseduc_' . $bd);
    if (!$conexion) {
        responder(array('ok' => false, 'error' => 'No se pudo conectar a la base de datos.'), 500);
    }

    mysqli_set_charset($conexion, 'utf8mb4');
    return $conexion;
}

function escapeNullableInt($value)
{
    $value = trim((string)$value);
    if ($value === '' || $value === '0') {
        return 'NULL';
    }

    return (string)((int)$value);
}

function escapeNullableFloat($value)
{
    $normalizado = normalizarNumeroSql($value);
    if ($normalizado === null) {
        return 'NULL';
    }

    return $normalizado;
}

function escapeFloatOrZero($value)
{
    $normalizado = normalizarNumeroSql($value);
    if ($normalizado === null) {
        return '0';
    }

    return $normalizado;
}

function normalizarNumeroSql($value)
{
    $texto = trim(preg_replace('/\s+/u', '', str_replace("\xc2\xa0", ' ', (string)$value)));
    if ($texto === '') {
        return null;
    }

    $texto = preg_replace('/[^0-9,\.\-]/', '', $texto);
    if ($texto === '' || $texto === '-' || $texto === '.' || $texto === ',') {
        return null;
    }

    $posUltimoPunto = strrpos($texto, '.');
    $posUltimaComa = strrpos($texto, ',');

    if ($posUltimoPunto !== false && $posUltimaComa !== false) {
        if ($posUltimoPunto > $posUltimaComa) {
            $texto = str_replace(',', '', $texto);
        } else {
            $texto = str_replace('.', '', $texto);
            $texto = str_replace(',', '.', $texto);
        }
    } elseif ($posUltimaComa !== false) {
        $texto = str_replace(',', '.', $texto);
    }

    if (!is_numeric($texto)) {
        return null;
    }

    return (string)((float)$texto);
}

function obtenerPerfeccionamientoMartesBaseCarga($db, $idColegio, $ano)
{
    $idColegio = (int)$idColegio;
    $ano = (int)$ano;
    if ($idColegio <= 0 || $ano <= 0) {
        return 0.0;
    }

    $sql = "
        SELECT valor_perfeccionamiento_martes
        FROM calculo_perfeccionamiento_martes
        WHERE id_colegio = {$idColegio}
          AND ano = {$ano}
        LIMIT 1
    ";
    $res = mysqli_query($db, $sql);
    if ($res && ($row = mysqli_fetch_assoc($res))) {
        $valor = normalizarNumeroSql(isset($row['valor_perfeccionamiento_martes']) ? $row['valor_perfeccionamiento_martes'] : '');
        return ($valor === null) ? 0.0 : (float)$valor;
    }

    return 0.0;
}

function resolverPerfeccionamientoMartesCarga($db, $idColegio, $ano, $value)
{
    $normalizado = normalizarNumeroSql($value);
    if ($normalizado !== null && (float)$normalizado > 0) {
        return $normalizado;
    }

    return number_format(obtenerPerfeccionamientoMartesBaseCarga($db, $idColegio, $ano), 2, '.', '');
}

function obtenerTutoriaBaseCarga($db, $idColegio, $ano, $idAsignatura)
{
    $idColegio = (int)$idColegio;
    $ano = (int)$ano;
    $idAsignatura = (int)$idAsignatura;
    if ($idColegio <= 0 || $ano <= 0 || $idAsignatura <= 0) {
        return 0.0;
    }

    $sql = "
        SELECT valor_tutoria
        FROM calculo_tutoria
        WHERE id_colegio = {$idColegio}
          AND ano = {$ano}
          AND id_asignatura = {$idAsignatura}
        LIMIT 1
    ";
    $res = mysqli_query($db, $sql);
    if ($res && ($row = mysqli_fetch_assoc($res))) {
        $valor = normalizarNumeroSql(isset($row['valor_tutoria']) ? $row['valor_tutoria'] : '');
        return ($valor === null) ? 0.0 : (float)$valor;
    }

    return 0.0;
}

function resolverTutoriaCarga($db, $idColegio, $ano, $idAsignatura, $profJefe, $value)
{
    $normalizado = normalizarNumeroSql($value);
    if ($normalizado !== null && (float)$normalizado > 0) {
        return $normalizado;
    }

    if ((int)$profJefe === 1) {
        return number_format(obtenerTutoriaBaseCarga($db, $idColegio, $ano, $idAsignatura), 2, '.', '');
    }

    return '0.00';
}

function mapSiNo($value)
{
    $value = strtoupper(trim((string)$value));
    if ($value === 'SI' || $value === 'SÍ' || $value === 'S' || $value === '1' || $value === 'X' || $value === 'TRUE') {
        return '1';
    }

    return '0';
}

function normalizeText($value)
{
    $value = trim((string)$value);
    return $value === '' ? 'NULL' : "'" . addslashes($value) . "'";
}

function normalizarTextoBusqueda($texto)
{
    $texto = trim((string)$texto);
    if ($texto === '') {
        return '';
    }

    if (function_exists('iconv')) {
        $convertido = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $texto);
        if ($convertido !== false) {
            $texto = $convertido;
        }
    }

    $texto = strtolower($texto);
    $texto = preg_replace('/[^a-z0-9]+/', ' ', $texto);
    return trim($texto);
}

function upsertCampos($db, $tabla, $idFuncionario, $idColegio, $ano, $campos)
{
    $sqlExiste = "
        SELECT id_funcionario
        FROM {$tabla}
        WHERE id_funcionario = {$idFuncionario}
          AND id_colegio = {$idColegio}
          AND ano = {$ano}
        LIMIT 1
    ";
    $rsExiste = mysqli_query($db, $sqlExiste);
    $existe = ($rsExiste && mysqli_num_rows($rsExiste) > 0);

    $asignaciones = array();
    $columnas = array('id_funcionario', 'id_colegio', 'ano');
    $valores = array((int)$idFuncionario, (int)$idColegio, (int)$ano);

    foreach ($campos as $campo => $valorSql) {
        $asignaciones[] = $campo . ' = ' . $valorSql;
        $columnas[] = $campo;
        $valores[] = $valorSql;
    }

    if ($existe) {
        $asignaciones[] = "updated_at = NOW()";
        $sql = "
            UPDATE {$tabla}
            SET " . implode(",\n                ", $asignaciones) . "
            WHERE id_funcionario = {$idFuncionario}
              AND id_colegio = {$idColegio}
              AND ano = {$ano}
            LIMIT 1
        ";
    } else {
        $columnas[] = 'created_at';
        $columnas[] = 'updated_at';
        $valores[] = 'NOW()';
        $valores[] = 'NOW()';
        $sql = "
            INSERT INTO {$tabla} (" . implode(', ', $columnas) . ")
            VALUES (" . implode(', ', $valores) . ")
        ";
    }

    if (!mysqli_query($db, $sql)) {
        return array(
            'ok' => false,
            'existe' => $existe,
            'error' => mysqli_error($db),
            'tabla' => $tabla
        );
    }

    return array(
        'ok' => true,
        'existe' => $existe
    );
}

function registrarResultadoTabla(&$resumen, $tabla, $resultado)
{
    if (!isset($resumen['tablas'][$tabla])) {
        $resumen['tablas'][$tabla] = array('insertados' => 0, 'actualizados' => 0);
    }

    if (!empty($resultado['existe'])) {
        $resumen['actualizados']++;
        $resumen['tablas'][$tabla]['actualizados']++;
        return;
    }

    $resumen['insertados']++;
    $resumen['tablas'][$tabla]['insertados']++;
}

function obtenerClaveFuncionario($idFuncionario, $rut)
{
    $idFuncionario = (int)$idFuncionario;
    $rut = trim((string)$rut);

    if ($idFuncionario > 0) {
        return 'id_' . $idFuncionario;
    }

    return 'rut_' . $rut;
}

function obtenerClaveCargaFila($fila)
{
    if (isset($fila['clave_carga']) && trim((string)$fila['clave_carga']) !== '') {
        return trim((string)$fila['clave_carga']);
    }

    $idFila = isset($fila['id']) ? (int)$fila['id'] : (isset($fila['id_funcionario']) ? (int)$fila['id_funcionario'] : 0);
    $rutFila = isset($fila['rut']) ? trim((string)$fila['rut']) : '';

    if ($idFila > 0) {
        return 'id_' . $idFila;
    }
    if ($rutFila !== '') {
        return 'rut_' . $rutFila;
    }

    return '';
}

function registrarResultadoFuncionario(&$funcionariosEstado, $clave, $resultado)
{
    if (!isset($funcionariosEstado[$clave])) {
        return;
    }

    if (!empty($resultado['existe'])) {
        $funcionariosEstado[$clave]['operaciones_actualizadas']++;
        return;
    }

    $funcionariosEstado[$clave]['operaciones_insertadas']++;
}

function filaCoincideConSeleccion($fila, $idFuncionarioSeleccionado, $rutSeleccionado)
{
    $claveFila = obtenerClaveCargaFila($fila);
    if ($rutSeleccionado !== '' && $claveFila !== '' && $claveFila === $rutSeleccionado) {
        return true;
    }

    $idFila = isset($fila['id']) ? (int)$fila['id'] : (isset($fila['id_funcionario']) ? (int)$fila['id_funcionario'] : 0);
    $rutFila = isset($fila['rut']) ? trim((string)$fila['rut']) : '';

    if ($idFuncionarioSeleccionado > 0 && $idFila === $idFuncionarioSeleccionado) {
        return true;
    }

    if ($rutSeleccionado !== '' && $rutFila !== '' && $rutFila === $rutSeleccionado) {
        return true;
    }

    return false;
}

function filtrarFilasPorSeleccion($filas, $idFuncionarioSeleccionado, $rutSeleccionado)
{
    if ($idFuncionarioSeleccionado <= 0 && $rutSeleccionado === '') {
        return $filas;
    }

    $resultado = array();
    foreach ($filas as $fila) {
        if (filaCoincideConSeleccion($fila, $idFuncionarioSeleccionado, $rutSeleccionado)) {
            $resultado[] = $fila;
        }
    }

    return $resultado;
}

function excluirFilasPorSeleccion($filas, $idFuncionarioSeleccionado, $rutSeleccionado)
{
    $resultado = array();
    foreach ($filas as $fila) {
        if (!filaCoincideConSeleccion($fila, $idFuncionarioSeleccionado, $rutSeleccionado)) {
            $resultado[] = $fila;
        }
    }

    return $resultado;
}

function filtrarSoloEncontrados($filas)
{
    $resultado = array();
    foreach ($filas as $fila) {
        if (isset($fila['estado']) && $fila['estado'] === 'Encontrado') {
            $resultado[] = $fila;
        }
    }

    return $resultado;
}

function construirMapaSeleccionMultiple($filas)
{
    $mapa = array();

    foreach ($filas as $fila) {
        $claveCarga = obtenerClaveCargaFila($fila);
        if ($claveCarga !== '') {
            $mapa[$claveCarga] = true;
        }

        $idFila = isset($fila['id']) ? (int)$fila['id'] : (isset($fila['id_funcionario']) ? (int)$fila['id_funcionario'] : 0);
        $rutFila = isset($fila['rut']) ? trim((string)$fila['rut']) : '';

        if ($idFila > 0) {
            $mapa['id_' . $idFila] = true;
        }
        if ($rutFila !== '') {
            $mapa['rut_' . $rutFila] = true;
        }
    }

    return $mapa;
}

function filaCoincideConMapaSeleccion($fila, $mapaSeleccion)
{
    if (empty($mapaSeleccion) || !is_array($mapaSeleccion)) {
        return false;
    }

    $claveCarga = obtenerClaveCargaFila($fila);
    if ($claveCarga !== '' && isset($mapaSeleccion[$claveCarga])) {
        return true;
    }

    $idFila = isset($fila['id']) ? (int)$fila['id'] : (isset($fila['id_funcionario']) ? (int)$fila['id_funcionario'] : 0);
    $rutFila = isset($fila['rut']) ? trim((string)$fila['rut']) : '';

    if ($idFila > 0 && isset($mapaSeleccion['id_' . $idFila])) {
        return true;
    }

    if ($rutFila !== '' && isset($mapaSeleccion['rut_' . $rutFila])) {
        return true;
    }

    return false;
}

function filtrarFilasPorMapaSeleccion($filas, $mapaSeleccion)
{
    if (empty($mapaSeleccion) || !is_array($mapaSeleccion)) {
        return $filas;
    }

    $resultado = array();
    foreach ($filas as $fila) {
        if (filaCoincideConMapaSeleccion($fila, $mapaSeleccion)) {
            $resultado[] = $fila;
        }
    }

    return $resultado;
}

function excluirFilasPorMapaSeleccion($filas, $mapaSeleccion)
{
    if (empty($mapaSeleccion) || !is_array($mapaSeleccion)) {
        return $filas;
    }

    $resultado = array();
    foreach ($filas as $fila) {
        if (!filaCoincideConMapaSeleccion($fila, $mapaSeleccion)) {
            $resultado[] = $fila;
        }
    }

    return $resultado;
}

function lookupDepartamentoId($db, $texto)
{
    $textoOriginal = trim((string)$texto);
    $textoNormalizado = normalizarTextoBusqueda($textoOriginal);
    if ($textoNormalizado === '') {
        return 0;
    }

    $sql = "SELECT id, nombre, COALESCE(nombre_corto, '') AS nombre_corto FROM departamentos";
    $rs = mysqli_query($db, $sql);
    if (!$rs) {
        return 0;
    }

    while ($row = mysqli_fetch_assoc($rs)) {
        $claves = array(
            normalizarTextoBusqueda(isset($row['nombre']) ? $row['nombre'] : ''),
            normalizarTextoBusqueda(isset($row['nombre_corto']) ? $row['nombre_corto'] : '')
        );

        foreach ($claves as $clave) {
            if ($clave === '') {
                continue;
            }

            if ($clave === $textoNormalizado || strpos($clave, $textoNormalizado) === 0 || strpos($textoNormalizado, $clave) === 0) {
                return (int)$row['id'];
            }
        }
    }

    return 0;
}

/**
 * Obtiene Hora Form. / Asamblea desde calculo_asamblea para la carga masiva.
 *
 * Este valor no se guarda desde el Excel ni desde el payload de la vista previa:
 * se recalcula por colegio, año y asignatura/departamento principal.
 */
function lookupValorAsamblea($db, $idColegio, $ano, $idAsignatura)
{
    $idColegio = (int)$idColegio;
    $ano = (int)$ano;
    $idAsignatura = (int)$idAsignatura;

    if ($idColegio <= 0 || $ano <= 0 || $idAsignatura <= 0) {
        return 0.0;
    }

    $sql = "
        SELECT valor_asamblea
        FROM calculo_asamblea
        WHERE id_colegio = $idColegio
          AND ano = $ano
          AND id_asignatura = $idAsignatura
        LIMIT 1
    ";
    $res = mysqli_query($db, $sql);
    if ($res && mysqli_num_rows($res) > 0) {
        $row = mysqli_fetch_assoc($res);
        return is_numeric($row['valor_asamblea']) ? (float)$row['valor_asamblea'] : 0.0;
    }

    return 0.0;
}

function lookupTipoCoordinadorId($db, $texto)
{
    $texto = trim((string)$texto);
    if ($texto === '') {
        return 0;
    }

    $mapa = array(
        'ACADEMICO' => 1,
        'ACADÉMICO' => 1,
        'FORMACION' => 2,
        'FORMACIÓN' => 2
    );
    $textoUpper = strtoupper($texto);
    if (isset($mapa[$textoUpper])) {
        return (int)$mapa[$textoUpper];
    }

    $textoSql = mysqli_real_escape_string($db, $texto);
    $sql = "SELECT id FROM tipo_coordinador WHERE nombre = '{$textoSql}' LIMIT 1";
    $rs = mysqli_query($db, $sql);
    if ($rs && ($row = mysqli_fetch_assoc($rs))) {
        return (int)$row['id'];
    }

    return 0;
}

function lookupNivelEducativoId($db, $texto)
{
    $texto = trim((string)$texto);
    if ($texto === '') {
        return 0;
    }

    $mapa = array(
        '1ER C' => 2,
        '2DO C' => 3,
        '3ER C' => 4
    );
    $textoUpper = strtoupper($texto);
    if (isset($mapa[$textoUpper])) {
        return (int)$mapa[$textoUpper];
    }

    $textoSql = mysqli_real_escape_string($db, $texto);
    $sql = "
        SELECT id_nivel_educativo
        FROM nivel_educativo
        WHERE nom_nivel_educativo = '{$textoSql}'
           OR nom_nivel_educativo LIKE '{$textoSql}%'
        LIMIT 1
    ";
    $rs = mysqli_query($db, $sql);
    if ($rs && ($row = mysqli_fetch_assoc($rs))) {
        return (int)$row['id_nivel_educativo'];
    }

    return 0;
}

function asegurarFuncionarioColegio($db, $idFuncionario, $idColegio)
{
    $idFuncionario = (int)$idFuncionario;
    $idColegio = (int)$idColegio;

    if ($idFuncionario <= 0 || $idColegio <= 0) {
        return array('ok' => false, 'error' => 'Funcionario o colegio inválido.');
    }

    $sqlExiste = "
        SELECT id_funcionario
        FROM funcionario_colegio
        WHERE id_funcionario = {$idFuncionario}
          AND id_colegio = {$idColegio}
        LIMIT 1
    ";
    $rsExiste = mysqli_query($db, $sqlExiste);
    if ($rsExiste && mysqli_num_rows($rsExiste) > 0) {
        return array('ok' => true, 'existe' => true);
    }

    $sqlInsert = "
        INSERT INTO funcionario_colegio (id_funcionario, id_colegio, vigente)
        VALUES ({$idFuncionario}, {$idColegio}, 'si')
    ";
    if (!mysqli_query($db, $sqlInsert)) {
        return array('ok' => false, 'error' => mysqli_error($db));
    }

    return array('ok' => true, 'existe' => false);
}

function generarCodigoProvisorio($db, $idColegio, $ano)
{
    $idColegio = (int)$idColegio;
    $idColegioFmt = str_pad((string)$idColegio, 2, '0', STR_PAD_LEFT);
    $anoFmt = (string)((int)$ano);
    $prefijo = 'PRO_' . $idColegioFmt . '_' . $anoFmt;

    for ($i = 0; $i < 9999; $i++) {
        $codigo = ($i === 0) ? $prefijo : $prefijo . '_' . str_pad((string)$i, 3, '0', STR_PAD_LEFT);
        $codigoSql = mysqli_real_escape_string($db, $codigo);
        $rsExiste = mysqli_query($db, "SELECT id_funcionario FROM funcionario WHERE run = '{$codigoSql}' OR codigo_provisorio = '{$codigoSql}' LIMIT 1");
        if (!$rsExiste || mysqli_num_rows($rsExiste) === 0) {
            return $codigo;
        }
    }

    return '';
}

function separarNombreCompletoProvisorio($texto)
{
    $texto = preg_replace('/\s+/', ' ', trim((string)$texto));
    if ($texto === '') {
        $texto = 'DOCENTE NN';
    }

    $partes = preg_split('/\s+/', $texto);
    if (!is_array($partes)) {
        $partes = array($texto);
    }

    $apellidoPaterno = isset($partes[0]) ? $partes[0] : '';
    $apellidoMaterno = isset($partes[1]) ? $partes[1] : '';
    $nombre = count($partes) > 2 ? implode(' ', array_slice($partes, 2)) : '';

    if ($nombre === '' && count($partes) === 1) {
        $nombre = $apellidoPaterno;
        $apellidoPaterno = '';
    } elseif ($nombre === '' && count($partes) === 2) {
        $nombre = $apellidoMaterno;
        $apellidoMaterno = '';
    }

    return array(
        'nombre' => trim($nombre),
        'apellido_paterno' => trim($apellidoPaterno),
        'apellido_materno' => trim($apellidoMaterno)
    );
}

function crearFuncionarioProvisorio($db, $filaPersonal, $idColegio, $ano)
{
    $codigo = generarCodigoProvisorio($db, $idColegio, $ano);
    if ($codigo === '') {
        return array('ok' => false, 'error' => 'No se pudo generar codigo provisorio unico.');
    }

    $nombreExcel = trim((string)(isset($filaPersonal['nombre_excel']) ? $filaPersonal['nombre_excel'] : ''));
    if ($nombreExcel !== '') {
        $nombreSeparado = separarNombreCompletoProvisorio($nombreExcel);
    } else {
        $nombreSeparado = array(
            'nombre' => trim((string)(isset($filaPersonal['nombre']) ? $filaPersonal['nombre'] : '')),
            'apellido_paterno' => trim((string)(isset($filaPersonal['apellido_paterno']) ? $filaPersonal['apellido_paterno'] : '')),
            'apellido_materno' => trim((string)(isset($filaPersonal['apellido_materno']) ? $filaPersonal['apellido_materno'] : ''))
        );
        if ($nombreSeparado['nombre'] === '' && $nombreSeparado['apellido_paterno'] === '' && $nombreSeparado['apellido_materno'] === '') {
            $nombreSeparado = separarNombreCompletoProvisorio('');
        }
    }

    $codigoSql = mysqli_real_escape_string($db, $codigo);
    $nombreSql = mysqli_real_escape_string($db, $nombreSeparado['nombre']);
    $apePaternoSql = mysqli_real_escape_string($db, $nombreSeparado['apellido_paterno']);
    $apeMaternoSql = mysqli_real_escape_string($db, $nombreSeparado['apellido_materno']);
    $nomPilaSql = $nombreSql !== '' ? $nombreSql : 'DOCENTE';
    $identificadorSql = $codigoSql;

    $sqlInsert = "
        INSERT INTO funcionario (
            fallecido, ffallecimiento, run, id_trun, nombre, ape_paterno, ape_materno,
            fnacimiento, celular, lugar_nac, nom_pila, cod1_propio, cod2_propio,
            id_nacionalidad, id_ecivil, id_sexo, foto, identificador,
            es_provisorio, codigo_provisorio, fecha_regularizacion
        ) VALUES (
            'no', '0000-00-00', '{$codigoSql}', 1, '{$nombreSql}', '{$apePaternoSql}', '{$apeMaternoSql}',
            '0000-00-00', '', '', '{$nomPilaSql}', '', '',
            19, 0, 0, 0, '{$identificadorSql}',
            1, '{$codigoSql}', NULL
        )
    ";

    if (!mysqli_query($db, $sqlInsert)) {
        return array('ok' => false, 'error' => mysqli_error($db));
    }

    $idFuncionario = (int)mysqli_insert_id($db);
    $sqlColegio = "
        INSERT INTO funcionario_colegio (id_funcionario, id_colegio, vigente, es_provisorio)
        VALUES ({$idFuncionario}, " . (int)$idColegio . ", 'no', 1)
        ON DUPLICATE KEY UPDATE es_provisorio = 1
    ";
    if (!mysqli_query($db, $sqlColegio)) {
        return array('ok' => false, 'error' => mysqli_error($db));
    }

    return array(
        'ok' => true,
        'id_funcionario' => $idFuncionario,
        'codigo_provisorio' => $codigo
    );
}

function aplicarFuncionarioProvisorioAFilas(&$filas, $claveCarga, $idFuncionario, $codigoProvisorio)
{
    foreach ($filas as &$fila) {
        if (obtenerClaveCargaFila($fila) !== $claveCarga) {
            continue;
        }
        $fila['id_funcionario'] = (int)$idFuncionario;
        $fila['id'] = (int)$idFuncionario;
        $fila['rut'] = $codigoProvisorio;
        $fila['codigo_provisorio'] = $codigoProvisorio;
        $fila['es_provisorio_nn'] = true;
    }
    unset($fila);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responder(array('ok' => false, 'error' => 'Método no permitido.'), 405);
}

if (empty($_SESSION['carga_masiva_presupuesto']) || !is_array($_SESSION['carga_masiva_presupuesto'])) {
    responder(array('ok' => false, 'error' => 'No hay una carga procesada para guardar.'), 400);
}

$payload = $_SESSION['carga_masiva_presupuesto'];
$meta = isset($payload['meta']) && is_array($payload['meta']) ? $payload['meta'] : array();
$datosPersonales = isset($payload['datos_personales']) ? $payload['datos_personales'] : array();
$clasificacionProfesor = isset($payload['clasificacion_profesor']) ? $payload['clasificacion_profesor'] : array();
$horasLectivas = isset($payload['horas_lectivas']) ? $payload['horas_lectivas'] : array();
$horasNoLectivas = isset($payload['horas_no_lectivas']) ? $payload['horas_no_lectivas'] : array();
$horasTecnicoPedagogicas = isset($payload['horas_tecnico_pedagogicas']) ? $payload['horas_tecnico_pedagogicas'] : array();
$otrasNoDocentes = isset($payload['otras_no_docentes']) ? $payload['otras_no_docentes'] : array();
$totalHoras = isset($payload['total_horas']) ? $payload['total_horas'] : array();
$turnosLecturasHorasLectivas = isset($payload['turnos_lecturas_horas_lectivas']) ? $payload['turnos_lecturas_horas_lectivas'] : array();
$ano = isset($meta['ano']) ? (int)$meta['ano'] : (int)date('Y');
$idFuncionarioSeleccionado = isset($_POST['id_funcionario']) ? (int)$_POST['id_funcionario'] : 0;
$rutSeleccionado = isset($_POST['rut']) ? trim((string)$_POST['rut']) : '';
$soloEncontrados = isset($_POST['solo_encontrados']) && (string)$_POST['solo_encontrados'] === '1';
$seleccionadosRaw = isset($_POST['seleccionados']) ? trim((string)$_POST['seleccionados']) : '';
$mapaSeleccionados = array();
$seleccionadosLista = array();
if ($seleccionadosRaw !== '') {
    $decodificado = json_decode($seleccionadosRaw, true);
    if (is_array($decodificado)) {
        $seleccionadosLista = $decodificado;
    } else {
        $seleccionadosLista = preg_split('/\s*,\s*/', $seleccionadosRaw);
    }

    foreach ($seleccionadosLista as $itemSeleccionado) {
        $clave = trim((string)$itemSeleccionado);
        if ($clave !== '') {
            $mapaSeleccionados[$clave] = true;
        }
    }
}
$idColegioActivo = isset($_POST['id_colegio']) ? (int)$_POST['id_colegio'] : 0;
if ($idColegioActivo <= 0) {
    $idColegioActivo = isset($meta['id_colegio']) ? (int)$meta['id_colegio'] : 0;
}
if ($idColegioActivo <= 0) {
    $idColegioActivo = isset($_SESSION['id_colegio']) ? (int)$_SESSION['id_colegio'] : 0;
}

if (empty($datosPersonales)) {
    responder(array('ok' => false, 'error' => 'No hay datos procesados para guardar.'), 400);
}

if (!empty($mapaSeleccionados)) {
    $datosPersonales = filtrarFilasPorMapaSeleccion($datosPersonales, $mapaSeleccionados);
    $clasificacionProfesor = filtrarFilasPorMapaSeleccion($clasificacionProfesor, $mapaSeleccionados);
    $horasLectivas = filtrarFilasPorMapaSeleccion($horasLectivas, $mapaSeleccionados);
    $horasNoLectivas = filtrarFilasPorMapaSeleccion($horasNoLectivas, $mapaSeleccionados);
    $horasTecnicoPedagogicas = filtrarFilasPorMapaSeleccion($horasTecnicoPedagogicas, $mapaSeleccionados);
    $otrasNoDocentes = filtrarFilasPorMapaSeleccion($otrasNoDocentes, $mapaSeleccionados);
    $totalHoras = filtrarFilasPorMapaSeleccion($totalHoras, $mapaSeleccionados);
    $turnosLecturasHorasLectivas = filtrarFilasPorMapaSeleccion($turnosLecturasHorasLectivas, $mapaSeleccionados);
} else {
    $datosPersonales = filtrarFilasPorSeleccion($datosPersonales, $idFuncionarioSeleccionado, $rutSeleccionado);
    $clasificacionProfesor = filtrarFilasPorSeleccion($clasificacionProfesor, $idFuncionarioSeleccionado, $rutSeleccionado);
    $horasLectivas = filtrarFilasPorSeleccion($horasLectivas, $idFuncionarioSeleccionado, $rutSeleccionado);
    $horasNoLectivas = filtrarFilasPorSeleccion($horasNoLectivas, $idFuncionarioSeleccionado, $rutSeleccionado);
    $horasTecnicoPedagogicas = filtrarFilasPorSeleccion($horasTecnicoPedagogicas, $idFuncionarioSeleccionado, $rutSeleccionado);
    $otrasNoDocentes = filtrarFilasPorSeleccion($otrasNoDocentes, $idFuncionarioSeleccionado, $rutSeleccionado);
    $totalHoras = filtrarFilasPorSeleccion($totalHoras, $idFuncionarioSeleccionado, $rutSeleccionado);
    $turnosLecturasHorasLectivas = filtrarFilasPorSeleccion($turnosLecturasHorasLectivas, $idFuncionarioSeleccionado, $rutSeleccionado);
}

if ($soloEncontrados) {
    $datosPersonales = filtrarSoloEncontrados($datosPersonales);
    $mapaSeleccionMultiple = construirMapaSeleccionMultiple($datosPersonales);
    $clasificacionProfesor = filtrarFilasPorMapaSeleccion($clasificacionProfesor, $mapaSeleccionMultiple);
    $horasLectivas = filtrarFilasPorMapaSeleccion($horasLectivas, $mapaSeleccionMultiple);
    $horasNoLectivas = filtrarFilasPorMapaSeleccion($horasNoLectivas, $mapaSeleccionMultiple);
    $horasTecnicoPedagogicas = filtrarFilasPorMapaSeleccion($horasTecnicoPedagogicas, $mapaSeleccionMultiple);
    $otrasNoDocentes = filtrarFilasPorMapaSeleccion($otrasNoDocentes, $mapaSeleccionMultiple);
    $totalHoras = filtrarFilasPorMapaSeleccion($totalHoras, $mapaSeleccionMultiple);
    $turnosLecturasHorasLectivas = filtrarFilasPorMapaSeleccion($turnosLecturasHorasLectivas, $mapaSeleccionMultiple);
}

if (empty($datosPersonales)) {
    responder(array('ok' => false, 'error' => 'No se encontró el funcionario seleccionado en la carga procesada.'), 404);
}

foreach ($datosPersonales as $filaPersonal) {
    if (isset($filaPersonal['estado']) && $filaPersonal['estado'] !== 'Encontrado') {
        responder(array('ok' => false, 'error' => 'Existen funcionarios no encontrados. Corrige eso antes de guardar.'), 400);
    }
}

$db = conectarMysqli('personal');
mysqli_query($db, 'START TRANSACTION');

$provisoriosCreados = array();
foreach ($datosPersonales as &$filaPersonal) {
    $esProvisorio = !empty($filaPersonal['es_provisorio_nn']);
    $idFuncionarioActual = isset($filaPersonal['id']) ? (int)$filaPersonal['id'] : 0;
    if (!$esProvisorio || $idFuncionarioActual > 0) {
        continue;
    }

    $claveCarga = obtenerClaveCargaFila($filaPersonal);
    if ($claveCarga === '') {
        mysqli_query($db, 'ROLLBACK');
        responder(array('ok' => false, 'error' => 'No se pudo identificar la fila provisoria NN.'), 400);
    }

    $idColegioProvisorio = $idColegioActivo > 0 ? $idColegioActivo : (isset($filaPersonal['id_colegio']) ? (int)$filaPersonal['id_colegio'] : 0);
    $resultadoProvisorio = crearFuncionarioProvisorio($db, $filaPersonal, $idColegioProvisorio, $ano);
    if (empty($resultadoProvisorio['ok'])) {
        mysqli_query($db, 'ROLLBACK');
        responder(array(
            'ok' => false,
            'error' => 'No se pudo crear el funcionario NN/provisorio.',
            'detalle' => isset($resultadoProvisorio['error']) ? $resultadoProvisorio['error'] : ''
        ), 500);
    }

    $idFuncionarioNuevo = (int)$resultadoProvisorio['id_funcionario'];
    $codigoProvisorio = (string)$resultadoProvisorio['codigo_provisorio'];

    $filaPersonal['id'] = $idFuncionarioNuevo;
    $filaPersonal['id_funcionario'] = $idFuncionarioNuevo;
    $filaPersonal['rut'] = $codigoProvisorio;
    $filaPersonal['codigo_provisorio'] = $codigoProvisorio;
    $filaPersonal['estado_bd'] = 'Funcionario NN / Provisorio';
    $filaPersonal['estado_insercion'] = 'NN creado, pendiente guardar horas';

    aplicarFuncionarioProvisorioAFilas($clasificacionProfesor, $claveCarga, $idFuncionarioNuevo, $codigoProvisorio);
    aplicarFuncionarioProvisorioAFilas($horasLectivas, $claveCarga, $idFuncionarioNuevo, $codigoProvisorio);
    aplicarFuncionarioProvisorioAFilas($horasNoLectivas, $claveCarga, $idFuncionarioNuevo, $codigoProvisorio);
    aplicarFuncionarioProvisorioAFilas($horasTecnicoPedagogicas, $claveCarga, $idFuncionarioNuevo, $codigoProvisorio);
    aplicarFuncionarioProvisorioAFilas($otrasNoDocentes, $claveCarga, $idFuncionarioNuevo, $codigoProvisorio);
    aplicarFuncionarioProvisorioAFilas($totalHoras, $claveCarga, $idFuncionarioNuevo, $codigoProvisorio);
    aplicarFuncionarioProvisorioAFilas($turnosLecturasHorasLectivas, $claveCarga, $idFuncionarioNuevo, $codigoProvisorio);
    aplicarFuncionarioProvisorioAFilas($remuneraciones, $claveCarga, $idFuncionarioNuevo, $codigoProvisorio);

    $provisoriosCreados[$claveCarga] = $codigoProvisorio;
}
unset($filaPersonal);

$funcionariosEstado = array();
foreach ($datosPersonales as $filaPersonal) {
    $claveFuncionario = obtenerClaveFuncionario(
        isset($filaPersonal['id']) ? $filaPersonal['id'] : 0,
        isset($filaPersonal['rut']) ? $filaPersonal['rut'] : ''
    );

    $funcionariosEstado[$claveFuncionario] = array(
        'id' => isset($filaPersonal['id']) ? (int)$filaPersonal['id'] : 0,
        'rut' => isset($filaPersonal['rut']) ? (string)$filaPersonal['rut'] : '',
        'estado_bd' => isset($filaPersonal['estado_bd']) ? (string)$filaPersonal['estado_bd'] : 'Sin revisar',
        'estado_insercion' => 'Pendiente',
        'operaciones_insertadas' => 0,
        'operaciones_actualizadas' => 0
    );

    $idFuncionario = isset($filaPersonal['id']) ? (int)$filaPersonal['id'] : 0;
    $idColegio = $idColegioActivo > 0 ? $idColegioActivo : (isset($filaPersonal['id_colegio']) ? (int)$filaPersonal['id_colegio'] : 0);
    if ($idFuncionario > 0 && $idColegio > 0) {
        $resultadoFuncionarioColegio = asegurarFuncionarioColegio($db, $idFuncionario, $idColegio);
        if (!$resultadoFuncionarioColegio['ok']) {
            mysqli_query($db, 'ROLLBACK');
            responder(array(
                'ok' => false,
                'error' => 'Error al asociar funcionario con el colegio.',
                'detalle' => $resultadoFuncionarioColegio['error'],
                'id_funcionario' => $idFuncionario,
                'id_colegio' => $idColegio
            ), 500);
        }
    }
}

$resumen = array(
    'ano_aplicado' => $ano,
    'funcionarios_procesados' => count($datosPersonales),
    'funcionarios_insertados' => 0,
    'funcionarios_actualizados' => 0,
    'insertados' => 0,
    'actualizados' => 0,
    'omitidos' => 0,
    'errores' => array(),
    'tablas' => array(
        'clasificacion_docente' => array('insertados' => 0, 'actualizados' => 0),
        'horas_lectivas_docente' => array('insertados' => 0, 'actualizados' => 0),
        'horas_no_lectivas_docente' => array('insertados' => 0, 'actualizados' => 0),
        'horas_tecnico_pedagogicas_docente' => array('insertados' => 0, 'actualizados' => 0),
        'horas_no_docentes_docente' => array('insertados' => 0, 'actualizados' => 0),
        'resumen_distribucion_docente' => array('insertados' => 0, 'actualizados' => 0),
        'turnos_lectura_en_horas_lectivas' => array('insertados' => 0, 'actualizados' => 0),
    ),
    'pendientes' => array(
        'total_horas',
        'remuneraciones'
    )
);

$asignaturaPrincipalPorFuncionario = array();
$profJefePorFuncionario = array();

foreach ($clasificacionProfesor as $fila) {
    $idFuncionario = isset($fila['id_funcionario']) ? (int)$fila['id_funcionario'] : 0;
    $idColegio = $idColegioActivo > 0 ? $idColegioActivo : (isset($fila['id_colegio']) ? (int)$fila['id_colegio'] : 0);

    if ($idFuncionario <= 0 || $idColegio <= 0) {
        $resumen['omitidos']++;
        continue;
    }

    $asig1 = lookupDepartamentoId($db, isset($fila['asignatura_1']) ? $fila['asignatura_1'] : '');
    $asig2 = lookupDepartamentoId($db, isset($fila['asignatura_2']) ? $fila['asignatura_2'] : '');
    $asig3 = lookupDepartamentoId($db, isset($fila['asignatura_3']) ? $fila['asignatura_3'] : '');
    $electivo = lookupDepartamentoId($db, isset($fila['electivo_depto']) ? $fila['electivo_depto'] : '');
    $tipoCoordinador = lookupTipoCoordinadorId($db, isset($fila['tipo_coordinador']) ? $fila['tipo_coordinador'] : '');
    $nivelEducativo = lookupNivelEducativoId($db, isset($fila['ciclo']) ? $fila['ciclo'] : '');

    $profJefe = mapSiNo(isset($fila['prof_jefe']) ? $fila['prof_jefe'] : '');
    $jefeDepto = mapSiNo(isset($fila['jefe_depto']) ? $fila['jefe_depto'] : '');
    $coordinador = mapSiNo(isset($fila['coordinador']) ? $fila['coordinador'] : '');
    $horasTotal = escapeNullableFloat(isset($fila['horas_totales']) ? $fila['horas_totales'] : '');
    $asignaturaPrincipalPorFuncionario[$idFuncionario . '_' . $idColegio] = $asig1;
    $profJefePorFuncionario[$idFuncionario . '_' . $idColegio] = (int)$profJefe;

    $resultado = upsertCampos($db, 'clasificacion_docente', $idFuncionario, $idColegio, $ano, array(
        'asignatura_1' => escapeNullableInt($asig1),
        'asignatura_2' => escapeNullableInt($asig2),
        'asignatura_3' => escapeNullableInt($asig3),
        'electivo_depto' => escapeNullableInt($electivo),
        'prof_jefe' => $profJefe,
        'jefe_departamento' => $jefeDepto,
        'coordinador' => $coordinador,
        'id_tipo_coordinador' => escapeNullableInt($tipoCoordinador),
        'id_nivel_educativo' => escapeNullableInt($nivelEducativo),
        'horas_total' => escapeFloatOrZero(isset($fila['horas_totales']) ? $fila['horas_totales'] : '')
    ));

    if (!$resultado['ok']) {
        mysqli_query($db, 'ROLLBACK');
        responder(array(
            'ok' => false,
            'error' => 'Error al guardar clasificación docente.',
            'detalle' => $resultado['error'],
            'id_funcionario' => $idFuncionario
        ), 500);
    }

    registrarResultadoTabla($resumen, 'clasificacion_docente', $resultado);
    registrarResultadoFuncionario($funcionariosEstado, obtenerClaveFuncionario($idFuncionario, isset($fila['rut']) ? $fila['rut'] : ''), $resultado);
}

foreach ($horasLectivas as $fila) {
    $idFuncionario = isset($fila['id_funcionario']) ? (int)$fila['id_funcionario'] : 0;
    $idColegio = $idColegioActivo > 0 ? $idColegioActivo : (isset($fila['id_colegio']) ? (int)$fila['id_colegio'] : 0);

    if ($idFuncionario <= 0 || $idColegio <= 0) {
        $resumen['omitidos']++;
        continue;
    }

    $asigPrincipal = isset($asignaturaPrincipalPorFuncionario[$idFuncionario . '_' . $idColegio])
        ? (int)$asignaturaPrincipalPorFuncionario[$idFuncionario . '_' . $idColegio]
        : 0;

    /**
     * Regla de origen de datos:
     * - Horas Acompa / Co-teacher se importa desde el Excel.
     * - Hora Form. / Asamblea no se importa desde Excel; se calcula desde calculo_asamblea.
     */
    $hlAsig1 = (float)escapeFloatOrZero(isset($fila['hl_asig1']) ? $fila['hl_asig1'] : '');
    $hlAsig2 = (float)escapeFloatOrZero(isset($fila['hl_asig2']) ? $fila['hl_asig2'] : '');
    $hlAsig3 = (float)escapeFloatOrZero(isset($fila['hl_asig3']) ? $fila['hl_asig3'] : '');
    $hlElectiva = (float)escapeFloatOrZero(isset($fila['hl_electivos']) ? $fila['hl_electivos'] : '');
    $hlAcompCoach = (float)escapeFloatOrZero(isset($fila['hl_acompa_coteacher']) ? $fila['hl_acompa_coteacher'] : '');
    $hlFormAsamblea = lookupValorAsamblea($db, $idColegio, $ano, $asigPrincipal);
    $hlTurnoLectura = (float)escapeFloatOrZero(isset($fila['turno_lectura']) ? $fila['turno_lectura'] : '');
    $hlTotal = $hlAsig1 + $hlAsig2 + $hlAsig3 + $hlElectiva + $hlFormAsamblea + $hlAcompCoach + $hlTurnoLectura;

    $resultado = upsertCampos($db, 'horas_lectivas_docente', $idFuncionario, $idColegio, $ano, array(
        'hl_asig1' => (string)$hlAsig1,
        'hl_asig2' => (string)$hlAsig2,
        'hl_asig3' => (string)$hlAsig3,
        'hl_electiva' => (string)$hlElectiva,
        'hl_acomp_coach' => (string)$hlAcompCoach,
        'hl_form_asamblea' => (string)$hlFormAsamblea,
        'hl_turno_lectura' => (string)$hlTurnoLectura,
        'hl_total' => (string)$hlTotal
    ));

    if (!$resultado['ok']) {
        mysqli_query($db, 'ROLLBACK');
        responder(array('ok' => false, 'error' => 'Error al guardar horas lectivas.', 'detalle' => $resultado['error']), 500);
    }

    registrarResultadoTabla($resumen, 'horas_lectivas_docente', $resultado);
    registrarResultadoFuncionario($funcionariosEstado, obtenerClaveFuncionario($idFuncionario, isset($fila['rut']) ? $fila['rut'] : ''), $resultado);
}

foreach ($horasNoLectivas as $fila) {
    $idFuncionario = isset($fila['id_funcionario']) ? (int)$fila['id_funcionario'] : 0;
    $idColegio = $idColegioActivo > 0 ? $idColegioActivo : (isset($fila['id_colegio']) ? (int)$fila['id_colegio'] : 0);

    if ($idFuncionario <= 0 || $idColegio <= 0) {
        $resumen['omitidos']++;
        continue;
    }

    $resultado = upsertCampos($db, 'horas_no_lectivas_docente', $idFuncionario, $idColegio, $ano, array(
        'planificacion' => escapeFloatOrZero(isset($fila['planificacion']) ? $fila['planificacion'] : ''),
        'jefatura_curso' => escapeFloatOrZero(isset($fila['jefatura_curso']) ? $fila['jefatura_curso'] : ''),
        'tutoria' => resolverTutoriaCarga(
            $db,
            $idColegio,
            $ano,
            isset($asignaturaPrincipalPorFuncionario[$idFuncionario . '_' . $idColegio]) ? $asignaturaPrincipalPorFuncionario[$idFuncionario . '_' . $idColegio] : 0,
            isset($profJefePorFuncionario[$idFuncionario . '_' . $idColegio]) ? $profJefePorFuncionario[$idFuncionario . '_' . $idColegio] : 0,
            isset($fila['tutoria']) ? $fila['tutoria'] : ''
        ),
        'perfeccionamiento_martes' => resolverPerfeccionamientoMartesCarga($db, $idColegio, $ano, isset($fila['perfeccionamiento_martes']) ? $fila['perfeccionamiento_martes'] : ''),
        'academia_contrato' => escapeFloatOrZero(isset($fila['academia']) ? $fila['academia'] : ''),
        'extra_programaticas' => escapeFloatOrZero(isset($fila['extraprogramaticas']) ? $fila['extraprogramaticas'] : ''),
        'laboratorio' => escapeFloatOrZero(isset($fila['laboratorio']) ? $fila['laboratorio'] : ''),
        'encargado_epc' => escapeFloatOrZero(isset($fila['encargado_epc']) ? $fila['encargado_epc'] : ''),
        'turno_almuerzo' => escapeFloatOrZero(isset($fila['turno_almuerzo']) ? $fila['turno_almuerzo'] : ''),
        'turno_patio' => escapeFloatOrZero(isset($fila['turno_patio']) ? $fila['turno_patio'] : ''),
        'turno_entrada_salida' => escapeFloatOrZero(isset($fila['entrada_salida']) ? $fila['entrada_salida'] : ''),
        'otras_horas' => escapeFloatOrZero(isset($fila['otras_hnl']) ? $fila['otras_hnl'] : ''),
        'descripcion_otras' => normalizeText(isset($fila['descripcion_otras_hnl']) ? $fila['descripcion_otras_hnl'] : ''),
        'total' => escapeFloatOrZero(isset($fila['total_horas_no_lectivas']) ? $fila['total_horas_no_lectivas'] : '')
    ));

    if (!$resultado['ok']) {
        mysqli_query($db, 'ROLLBACK');
        responder(array('ok' => false, 'error' => 'Error al guardar horas no lectivas.', 'detalle' => $resultado['error']), 500);
    }

    registrarResultadoTabla($resumen, 'horas_no_lectivas_docente', $resultado);
    registrarResultadoFuncionario($funcionariosEstado, obtenerClaveFuncionario($idFuncionario, isset($fila['rut']) ? $fila['rut'] : ''), $resultado);
}

foreach ($horasTecnicoPedagogicas as $fila) {
    $idFuncionario = isset($fila['id_funcionario']) ? (int)$fila['id_funcionario'] : 0;
    $idColegio = $idColegioActivo > 0 ? $idColegioActivo : (isset($fila['id_colegio']) ? (int)$fila['id_colegio'] : 0);

    if ($idFuncionario <= 0 || $idColegio <= 0) {
        $resumen['omitidos']++;
        continue;
    }

    $resultado = upsertCampos($db, 'horas_tecnico_pedagogicas_docente', $idFuncionario, $idColegio, $ano, array(
        'coordinacion' => escapeFloatOrZero(isset($fila['coordinacion']) ? $fila['coordinacion'] : ''),
        'jefe_departamento' => escapeFloatOrZero(isset($fila['jefe_depto']) ? $fila['jefe_depto'] : ''),
        'encargado_utp' => escapeFloatOrZero(isset($fila['encargado_utp']) ? $fila['encargado_utp'] : ''),
        'otras_horas' => escapeFloatOrZero(isset($fila['otras_horas_tecnico_pedagogicas']) ? $fila['otras_horas_tecnico_pedagogicas'] : ''),
        'descripcion_otras' => normalizeText(isset($fila['descripcion']) ? $fila['descripcion'] : ''),
        'total' => escapeFloatOrZero(isset($fila['total_horas_tecnico_pedagogicas']) ? $fila['total_horas_tecnico_pedagogicas'] : '')
    ));

    if (!$resultado['ok']) {
        mysqli_query($db, 'ROLLBACK');
        responder(array('ok' => false, 'error' => 'Error al guardar horas técnico pedagógicas.', 'detalle' => $resultado['error']), 500);
    }

    registrarResultadoTabla($resumen, 'horas_tecnico_pedagogicas_docente', $resultado);
    registrarResultadoFuncionario($funcionariosEstado, obtenerClaveFuncionario($idFuncionario, isset($fila['rut']) ? $fila['rut'] : ''), $resultado);
}

foreach ($otrasNoDocentes as $fila) {
    $idFuncionario = isset($fila['id_funcionario']) ? (int)$fila['id_funcionario'] : 0;
    $idColegio = $idColegioActivo > 0 ? $idColegioActivo : (isset($fila['id_colegio']) ? (int)$fila['id_colegio'] : 0);

    if ($idFuncionario <= 0 || $idColegio <= 0) {
        $resumen['omitidos']++;
        continue;
    }

    $resultado = upsertCampos($db, 'horas_no_docentes_docente', $idFuncionario, $idColegio, $ano, array(
        'horas' => escapeFloatOrZero(isset($fila['otras_no_docentes']) ? $fila['otras_no_docentes'] : ''),
        'descripcion' => normalizeText(isset($fila['descripcion_horas_no_docentes']) ? $fila['descripcion_horas_no_docentes'] : ''),
        'total_horas_no_docentes' => escapeFloatOrZero(isset($fila['total_horas_no_docentes']) ? $fila['total_horas_no_docentes'] : '')
    ));

    if (!$resultado['ok']) {
        mysqli_query($db, 'ROLLBACK');
        responder(array('ok' => false, 'error' => 'Error al guardar horas no docentes.', 'detalle' => $resultado['error']), 500);
    }

    registrarResultadoTabla($resumen, 'horas_no_docentes_docente', $resultado);
    registrarResultadoFuncionario($funcionariosEstado, obtenerClaveFuncionario($idFuncionario, isset($fila['rut']) ? $fila['rut'] : ''), $resultado);
}

foreach ($totalHoras as $fila) {
    $idFuncionario = isset($fila['id_funcionario']) ? (int)$fila['id_funcionario'] : 0;
    $idColegio = $idColegioActivo > 0 ? $idColegioActivo : (isset($fila['id_colegio']) ? (int)$fila['id_colegio'] : 0);

    if ($idFuncionario <= 0 || $idColegio <= 0) {
        $resumen['omitidos']++;
        continue;
    }

    $horasContrato = '0';
    foreach ($clasificacionProfesor as $filaClasificacion) {
        $idFuncionarioClas = isset($filaClasificacion['id_funcionario']) ? (int)$filaClasificacion['id_funcionario'] : 0;
        $idColegioClas = $idColegioActivo > 0 ? $idColegioActivo : (isset($filaClasificacion['id_colegio']) ? (int)$filaClasificacion['id_colegio'] : 0);
        if ($idFuncionarioClas === $idFuncionario && $idColegioClas === $idColegio) {
            $horasContrato = escapeFloatOrZero(isset($filaClasificacion['horas_totales']) ? $filaClasificacion['horas_totales'] : '');
            break;
        }
    }

    $horasLectivasTotal = '0';
    foreach ($horasLectivas as $filaLectivas) {
        $idFuncionarioLect = isset($filaLectivas['id_funcionario']) ? (int)$filaLectivas['id_funcionario'] : 0;
        $idColegioLect = $idColegioActivo > 0 ? $idColegioActivo : (isset($filaLectivas['id_colegio']) ? (int)$filaLectivas['id_colegio'] : 0);
        if ($idFuncionarioLect === $idFuncionario && $idColegioLect === $idColegio) {
            $horasLectivasTotal = escapeFloatOrZero(isset($filaLectivas['total_horas_lectivas']) ? $filaLectivas['total_horas_lectivas'] : '');
            break;
        }
    }

    $horasNoDocentesTotal = '0';
    foreach ($otrasNoDocentes as $filaNoDoc) {
        $idFuncionarioNoDoc = isset($filaNoDoc['id_funcionario']) ? (int)$filaNoDoc['id_funcionario'] : 0;
        $idColegioNoDoc = $idColegioActivo > 0 ? $idColegioActivo : (isset($filaNoDoc['id_colegio']) ? (int)$filaNoDoc['id_colegio'] : 0);
        if ($idFuncionarioNoDoc === $idFuncionario && $idColegioNoDoc === $idColegio) {
            $horasNoDocentesTotal = escapeFloatOrZero(isset($filaNoDoc['total_horas_no_docentes']) ? $filaNoDoc['total_horas_no_docentes'] : '');
            break;
        }
    }

    $horasTecnicoPedagogicasTotal = '0';
    foreach ($horasTecnicoPedagogicas as $filaHtp) {
        $idFuncionarioHtp = isset($filaHtp['id_funcionario']) ? (int)$filaHtp['id_funcionario'] : 0;
        $idColegioHtp = $idColegioActivo > 0 ? $idColegioActivo : (isset($filaHtp['id_colegio']) ? (int)$filaHtp['id_colegio'] : 0);
        if ($idFuncionarioHtp === $idFuncionario && $idColegioHtp === $idColegio) {
            $horasTecnicoPedagogicasTotal = escapeFloatOrZero(isset($filaHtp['total_horas_tecnico_pedagogicas']) ? $filaHtp['total_horas_tecnico_pedagogicas'] : '');
            break;
        }
    }

    $jornadaCronologica = '0';
    foreach ($turnosLecturasHorasLectivas as $filaTurnos) {
        $idFuncionarioTurno = isset($filaTurnos['id_funcionario']) ? (int)$filaTurnos['id_funcionario'] : 0;
        $idColegioTurno = $idColegioActivo > 0 ? $idColegioActivo : (isset($filaTurnos['id_colegio']) ? (int)$filaTurnos['id_colegio'] : 0);
        if ($idFuncionarioTurno === $idFuncionario && $idColegioTurno === $idColegio) {
            $jornadaCronologica = escapeFloatOrZero(isset($filaTurnos['jornada_cronologica']) ? $filaTurnos['jornada_cronologica'] : '');
            break;
        }
    }

    $resultado = upsertCampos($db, 'resumen_distribucion_docente', $idFuncionario, $idColegio, $ano, array(
        'horas_contrato' => $horasContrato,
        'horas_lectivas_total' => $horasLectivasTotal,
        'horas_no_docentes_total' => $horasNoDocentesTotal,
        'horas_tecnico_pedagogicas_total' => $horasTecnicoPedagogicasTotal,
        'total_horas_distribuidas' => escapeFloatOrZero(isset($fila['total_horas_distribuidas']) ? $fila['total_horas_distribuidas'] : ''),
        'diferencia_con_ht' => escapeFloatOrZero(isset($fila['diferencia']) ? $fila['diferencia'] : ''),
        'jornada_cronologica' => $jornadaCronologica
    ));

    if (!$resultado['ok']) {
        mysqli_query($db, 'ROLLBACK');
        responder(array('ok' => false, 'error' => 'Error al guardar resumen distribucion docente.', 'detalle' => $resultado['error']), 500);
    }

    registrarResultadoTabla($resumen, 'resumen_distribucion_docente', $resultado);
    registrarResultadoFuncionario($funcionariosEstado, obtenerClaveFuncionario($idFuncionario, isset($fila['rut']) ? $fila['rut'] : ''), $resultado);
}

foreach ($turnosLecturasHorasLectivas as $fila) {
    $idFuncionario = isset($fila['id_funcionario']) ? (int)$fila['id_funcionario'] : 0;
    $idColegio = $idColegioActivo > 0 ? $idColegioActivo : (isset($fila['id_colegio']) ? (int)$fila['id_colegio'] : 0);

    if ($idFuncionario <= 0 || $idColegio <= 0) {
        $resumen['omitidos']++;
        continue;
    }

    $resultado = upsertCampos($db, 'turnos_lectura_en_horas_lectivas', $idFuncionario, $idColegio, $ano, array(
        'hl_cronologica' => escapeFloatOrZero(isset($fila['hl_cronologica']) ? $fila['hl_cronologica'] : ''),
        'htp_cronologica' => escapeFloatOrZero(isset($fila['htp_cronologica']) ? $fila['htp_cronologica'] : ''),
        'otras_no_doc_cronologica' => escapeFloatOrZero(isset($fila['otras_no_doc_cronologica']) ? $fila['otras_no_doc_cronologica'] : ''),
        'hnl_cronologica' => escapeFloatOrZero(isset($fila['hnl_cronologica']) ? $fila['hnl_cronologica'] : ''),
        'hl_ht_pct' => escapeFloatOrZero(isset($fila['hl_ht']) ? $fila['hl_ht'] : ''),
        'hnl_ht_pct' => escapeFloatOrZero(isset($fila['hnl_ht']) ? $fila['hnl_ht'] : '')
    ));

    if (!$resultado['ok']) {
        mysqli_query($db, 'ROLLBACK');
        responder(array('ok' => false, 'error' => 'Error al guardar turnos lectura en horas lectivas.', 'detalle' => $resultado['error']), 500);
    }

    registrarResultadoTabla($resumen, 'turnos_lectura_en_horas_lectivas', $resultado);
    registrarResultadoFuncionario($funcionariosEstado, obtenerClaveFuncionario($idFuncionario, isset($fila['rut']) ? $fila['rut'] : ''), $resultado);
}

$datosPersonalesActualizados = array();
foreach ($datosPersonales as $filaPersonal) {
    $claveFuncionario = obtenerClaveFuncionario(
        isset($filaPersonal['id']) ? $filaPersonal['id'] : 0,
        isset($filaPersonal['rut']) ? $filaPersonal['rut'] : ''
    );

    $estadoFuncionario = isset($funcionariosEstado[$claveFuncionario]) ? $funcionariosEstado[$claveFuncionario] : null;
    if ($estadoFuncionario !== null) {
        if ((int)$estadoFuncionario['operaciones_insertadas'] > 0) {
            $filaPersonal['estado_bd'] = !empty($filaPersonal['es_provisorio_nn']) ? 'Funcionario NN / Provisorio' : 'Ya existe en BD';
            $filaPersonal['estado_insercion'] = 'Insertado correctamente';
            $resumen['funcionarios_insertados']++;
        } elseif ((int)$estadoFuncionario['operaciones_actualizadas'] > 0) {
            $filaPersonal['estado_bd'] = !empty($filaPersonal['es_provisorio_nn']) ? 'Funcionario NN / Provisorio' : 'Ya existe en BD';
            $filaPersonal['estado_insercion'] = 'Actualizado correctamente';
            $resumen['funcionarios_actualizados']++;
        } else {
            $filaPersonal['estado_insercion'] = 'Sin cambios';
        }
    }

    $datosPersonalesActualizados[] = $filaPersonal;
}

mysqli_query($db, 'COMMIT');

if ($soloEncontrados || !empty($mapaSeleccionados)) {
    $mapaSeleccionMultiple = construirMapaSeleccionMultiple($datosPersonalesActualizados);
    $payload['datos_personales'] = excluirFilasPorMapaSeleccion(isset($payload['datos_personales']) ? $payload['datos_personales'] : array(), $mapaSeleccionMultiple);
    $payload['clasificacion_profesor'] = excluirFilasPorMapaSeleccion(isset($payload['clasificacion_profesor']) ? $payload['clasificacion_profesor'] : array(), $mapaSeleccionMultiple);
    $payload['horas_lectivas'] = excluirFilasPorMapaSeleccion(isset($payload['horas_lectivas']) ? $payload['horas_lectivas'] : array(), $mapaSeleccionMultiple);
    $payload['horas_no_lectivas'] = excluirFilasPorMapaSeleccion(isset($payload['horas_no_lectivas']) ? $payload['horas_no_lectivas'] : array(), $mapaSeleccionMultiple);
    $payload['horas_tecnico_pedagogicas'] = excluirFilasPorMapaSeleccion(isset($payload['horas_tecnico_pedagogicas']) ? $payload['horas_tecnico_pedagogicas'] : array(), $mapaSeleccionMultiple);
    $payload['otras_no_docentes'] = excluirFilasPorMapaSeleccion(isset($payload['otras_no_docentes']) ? $payload['otras_no_docentes'] : array(), $mapaSeleccionMultiple);
    $payload['total_horas'] = excluirFilasPorMapaSeleccion(isset($payload['total_horas']) ? $payload['total_horas'] : array(), $mapaSeleccionMultiple);
    $payload['turnos_lecturas_horas_lectivas'] = excluirFilasPorMapaSeleccion(isset($payload['turnos_lecturas_horas_lectivas']) ? $payload['turnos_lecturas_horas_lectivas'] : array(), $mapaSeleccionMultiple);
    $payload['remuneraciones'] = excluirFilasPorMapaSeleccion(isset($payload['remuneraciones']) ? $payload['remuneraciones'] : array(), $mapaSeleccionMultiple);
    $_SESSION['carga_masiva_presupuesto'] = $payload;
} elseif ($idFuncionarioSeleccionado > 0 || $rutSeleccionado !== '') {
    $payload['datos_personales'] = excluirFilasPorSeleccion(isset($payload['datos_personales']) ? $payload['datos_personales'] : array(), $idFuncionarioSeleccionado, $rutSeleccionado);
    $payload['clasificacion_profesor'] = excluirFilasPorSeleccion(isset($payload['clasificacion_profesor']) ? $payload['clasificacion_profesor'] : array(), $idFuncionarioSeleccionado, $rutSeleccionado);
    $payload['horas_lectivas'] = excluirFilasPorSeleccion(isset($payload['horas_lectivas']) ? $payload['horas_lectivas'] : array(), $idFuncionarioSeleccionado, $rutSeleccionado);
    $payload['horas_no_lectivas'] = excluirFilasPorSeleccion(isset($payload['horas_no_lectivas']) ? $payload['horas_no_lectivas'] : array(), $idFuncionarioSeleccionado, $rutSeleccionado);
    $payload['horas_tecnico_pedagogicas'] = excluirFilasPorSeleccion(isset($payload['horas_tecnico_pedagogicas']) ? $payload['horas_tecnico_pedagogicas'] : array(), $idFuncionarioSeleccionado, $rutSeleccionado);
    $payload['otras_no_docentes'] = excluirFilasPorSeleccion(isset($payload['otras_no_docentes']) ? $payload['otras_no_docentes'] : array(), $idFuncionarioSeleccionado, $rutSeleccionado);
    $payload['total_horas'] = excluirFilasPorSeleccion(isset($payload['total_horas']) ? $payload['total_horas'] : array(), $idFuncionarioSeleccionado, $rutSeleccionado);
    $payload['turnos_lecturas_horas_lectivas'] = excluirFilasPorSeleccion(isset($payload['turnos_lecturas_horas_lectivas']) ? $payload['turnos_lecturas_horas_lectivas'] : array(), $idFuncionarioSeleccionado, $rutSeleccionado);
    $payload['remuneraciones'] = excluirFilasPorSeleccion(isset($payload['remuneraciones']) ? $payload['remuneraciones'] : array(), $idFuncionarioSeleccionado, $rutSeleccionado);
    $_SESSION['carga_masiva_presupuesto'] = $payload;
} else {
    unset($_SESSION['carga_masiva_presupuesto']);
}

responder(array(
    'ok' => true,
    'mensaje' => 'La carga base fue guardada correctamente.',
    'resumen' => $resumen,
    'datos_personales' => $datosPersonalesActualizados
));
