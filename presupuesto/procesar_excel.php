<?php

session_start();

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../excel/Classes/PHPExcel.php';
require_once __DIR__ . '/../class/mysql.php';
require_once __DIR__ . '/class/datosPresupuesto.php';

/**
 * Extrae el número de fila desde una referencia de celda (ej: A4 => 4).
 */
function obtenerFilaInicio($celdaInicio)
{
    if (preg_match('/(\d+)/', $celdaInicio, $coincidencias) === 1) {
        $fila = (int)$coincidencias[1];
        return $fila > 0 ? $fila : 1;
    }

    return 1;
}

/**
 * Responde en JSON con un código HTTP.
 *
 */
function responderJson($payload, $status = 200)
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function obtenerIdColegioActivo()
{
    $idColegioPost = isset($_POST['id_colegio']) ? (int)$_POST['id_colegio'] : 0;
    if ($idColegioPost > 0) {
        return $idColegioPost;
    }

    return isset($_SESSION['id_colegio']) ? (int)$_SESSION['id_colegio'] : 0;
}

function valorCeldaTexto($hoja, $celda)
{
    return trim((string)$hoja->getCell($celda)->getFormattedValue());
}

/**
 * Lee una celda numérica desde Excel y evita que un campo vacío quede como texto vacío.
 * Esto es importante para la carga masiva: si una columna numérica viene vacía,
 * el sistema debe tratarla como 0.00 y no arrastrar valores de otra columna.
 */
function valorNumericoExcelCarga($hoja, $celda)
{
    $valor = trim((string)$hoja->getCell($celda)->getFormattedValue());
    return $valor === '' ? '0' : $valor;
}

function valorNumericoFilaCarga($fila, $campo)
{
    if (!isset($fila[$campo])) {
        return '0';
    }

    $valor = trim((string)$fila[$campo]);
    return $valor === '' ? '0' : $valor;
}

function filaCargaTieneDatosUtiles($fila)
{
    foreach ($fila as $campo => $valor) {
        if (in_array($campo, array('fila_excel', 'rut', 'clave_carga', 'es_provisorio_nn'), true)) {
            continue;
        }

        $texto = trim((string)$valor);
        $numeroTexto = str_replace(',', '.', str_replace(' ', '', $texto));
        if ($texto === '' || $texto === '--' || (is_numeric($numeroTexto) && abs((float)$numeroTexto) < 0.000001)) {
            continue;
        }

        return true;
    }

    return false;
}

function claveCargaProvisoria($fila)
{
    return 'nn_fila_' . (int)$fila;
}

function normalizarRun($run)
{
    $raw = strtoupper(trim($run));
    $raw = preg_replace('/[^0-9K]/', '', $raw);

    if ($raw === '' || strlen($raw) < 2) {
        return '';
    }

    $dv = substr($raw, -1);
    $num = substr($raw, 0, -1);
    $num = ltrim($num, '0');

    if ($num === '') {
        $num = '0';
    }

    return $num . '-' . $dv;
}

function normalizarEtiquetaExcel($texto)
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

function separarNombreCompleto($texto)
{
    $texto = preg_replace('/\s+/', ' ', trim((string)$texto));
    if ($texto === '') {
        return array(
            'nombre' => '',
            'apellido_paterno' => '',
            'apellido_materno' => ''
        );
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

function buscarHojaPorAlias($spreadsheet, $aliases)
{
    $aliasesNormalizados = array();
    foreach ($aliases as $alias) {
        $aliasNormalizado = normalizarEtiquetaExcel($alias);
        if ($aliasNormalizado !== '') {
            $aliasesNormalizados[] = $aliasNormalizado;
        }
    }

    foreach ($spreadsheet->getWorksheetIterator() as $hoja) {
        $tituloNormalizado = normalizarEtiquetaExcel($hoja->getTitle());
        if (in_array($tituloNormalizado, $aliasesNormalizados, true)) {
            return $hoja;
        }
    }

    foreach ($spreadsheet->getWorksheetIterator() as $hoja) {
        $tituloNormalizado = normalizarEtiquetaExcel($hoja->getTitle());
        foreach ($aliasesNormalizados as $aliasNormalizado) {
            if ($aliasNormalizado !== '' && strpos($tituloNormalizado, $aliasNormalizado) !== false) {
                return $hoja;
            }
        }
    }

    return null;
}

function hojaTieneDatosConsolidados($hoja, $filaInicio)
{
    if (!$hoja) {
        return false;
    }

    $filaMaxima = (int)$hoja->getHighestDataRow();
    $filaLimite = min($filaMaxima, $filaInicio + 10);

    for ($fila = $filaInicio; $fila <= $filaLimite; $fila++) {
        $run = normalizarRun((string)$hoja->getCell("A{$fila}")->getFormattedValue());
        if ($run === '') {
            continue;
        }

        foreach (array('C', 'D', 'E', 'F', 'G', 'H', 'I', 'J', 'K', 'L') as $columna) {
            $valor = trim((string)$hoja->getCell($columna . $fila)->getFormattedValue());
            if ($valor !== '') {
                return true;
            }
        }
    }

    return false;
}

function detectarCabecerasHoja($hoja, $fieldAliases, $maxFilas = 12)
{
    if (!$hoja) {
        return null;
    }

    $filaMaxima = (int)$hoja->getHighestDataRow();
    $maxFilas = min($maxFilas, $filaMaxima);
    $columnaMaxima = PHPExcel_Cell::columnIndexFromString($hoja->getHighestDataColumn());

    $aliasesNormalizados = array();
    foreach ($fieldAliases as $campo => $aliases) {
        $aliasesNormalizados[$campo] = array();
        foreach ($aliases as $alias) {
            $aliasNormalizado = normalizarEtiquetaExcel($alias);
            if ($aliasNormalizado !== '') {
                $aliasesNormalizados[$campo][] = $aliasNormalizado;
            }
        }
    }

    $mejor = array('fila' => 0, 'score' => 0, 'mapa' => array());

    for ($fila = 1; $fila <= $maxFilas; $fila++) {
        $mapa = array();
        $score = 0;

        for ($columna = 0; $columna < $columnaMaxima; $columna++) {
            $letra = PHPExcel_Cell::stringFromColumnIndex($columna);
            $label = normalizarEtiquetaExcel((string)$hoja->getCell($letra . $fila)->getFormattedValue());
            if ($label === '') {
                continue;
            }

            foreach ($aliasesNormalizados as $campo => $aliasesCampo) {
                if (isset($mapa[$campo])) {
                    continue;
                }

                if (in_array($label, $aliasesCampo, true)) {
                    $mapa[$campo] = $columna;
                    $score++;
                    break;
                }
            }
        }

        if ($score > $mejor['score']) {
            $mejor = array(
                'fila' => $fila,
                'score' => $score,
                'mapa' => $mapa
            );
        }
    }

    if ($mejor['score'] >= 2 && isset($mejor['mapa']['rut'])) {
        return $mejor;
    }

    return null;
}

function extraerFilasHojaPorConfig($hoja, $filaInicio, $fieldAliases, $defaultColumns)
{
    if (!$hoja) {
        return array();
    }

    $header = detectarCabecerasHoja($hoja, $fieldAliases);
    $filaMaxima = (int)$hoja->getHighestDataRow();
    $filas = array();

    if ($header !== null) {
        $filaLecturaInicio = $header['fila'] + 1;
        for ($fila = $filaLecturaInicio; $fila <= $filaMaxima; $fila++) {
            $registro = array('fila_excel' => $fila);

            foreach ($fieldAliases as $campo => $aliases) {
                $registro[$campo] = '';
                if (isset($header['mapa'][$campo])) {
                    $letra = PHPExcel_Cell::stringFromColumnIndex($header['mapa'][$campo]);
                    $registro[$campo] = trim((string)$hoja->getCell($letra . $fila)->getFormattedValue());
                }
            }

            $rut = normalizarRun(isset($registro['rut']) ? $registro['rut'] : '');
            if ($rut === '' && !filaCargaTieneDatosUtiles($registro)) {
                continue;
            }

            $registro['rut'] = $rut;
            if ($rut === '') {
                $registro['es_provisorio_nn'] = true;
                $registro['clave_carga'] = claveCargaProvisoria($fila);
            }
            $filas[] = $registro;
        }

        return $filas;
    }

    for ($fila = $filaInicio; $fila <= $filaMaxima; $fila++) {
        $registro = array('fila_excel' => $fila);

        foreach ($fieldAliases as $campo => $aliases) {
            $registro[$campo] = '';
            if (isset($defaultColumns[$campo])) {
                $registro[$campo] = trim((string)$hoja->getCell($defaultColumns[$campo] . $fila)->getFormattedValue());
            }
        }

        $rut = normalizarRun(isset($registro['rut']) ? $registro['rut'] : '');
        if ($rut === '' && !filaCargaTieneDatosUtiles($registro)) {
            continue;
        }

        $registro['rut'] = $rut;
        if ($rut === '') {
            $registro['es_provisorio_nn'] = true;
            $registro['clave_carga'] = claveCargaProvisoria($fila);
        }
        $filas[] = $registro;
    }

    return $filas;
}

function indexarFilasPorRut($filas)
{
    $mapa = array();

    foreach ($filas as $fila) {
        $rut = isset($fila['rut']) ? (string)$fila['rut'] : '';
        if ($rut === '' || isset($mapa[$rut])) {
            continue;
        }

        $mapa[$rut] = $fila;
    }

    return $mapa;
}

function extraerFilasSeccionPorPosicion($hoja, $filaInicio, $columnas)
{
    if (!$hoja) {
        return array();
    }

    $filaMaxima = (int)$hoja->getHighestDataRow();
    $filas = array();

    for ($fila = $filaInicio; $fila <= $filaMaxima; $fila++) {
        $registro = array('fila_excel' => $fila);
        $tieneContenido = false;

        foreach ($columnas as $campo => $columna) {
            $valor = trim((string)$hoja->getCell($columna . $fila)->getFormattedValue());
            $registro[$campo] = $valor;
            if ($valor !== '') {
                $tieneContenido = true;
            }
        }

        if ($tieneContenido) {
            $filas[] = $registro;
        }
    }

    return $filas;
}

function existeClasificacionDocente($db, $idFuncionario, $idColegio)
{
    $idFuncionario = (int)$idFuncionario;
    $idColegio = (int)$idColegio;

    if ($idFuncionario <= 0 || $idColegio <= 0) {
        return false;
    }

    $sql = "
        SELECT id_funcionario
        FROM clasificacion_docente
        WHERE id_funcionario = {$idFuncionario}
          AND id_colegio = {$idColegio}
        LIMIT 1
    ";
    $consulta = $db->consulta($sql);
    return (bool)($consulta && $db->fetch_array($consulta));
}

function claveRegistroTabla($idFuncionario, $idColegio, $ano = 0)
{
    return (int)$idFuncionario . '|' . (int)$idColegio . '|' . (int)$ano;
}

function obtenerMapaDesdeConsulta($db, $sql, $usarAnoEnClave = true)
{
    $mapa = array();
    $consulta = $db->consulta($sql);
    while ($row = $db->fetch_array($consulta)) {
        $clave = claveRegistroTabla(
            isset($row['id_funcionario']) ? $row['id_funcionario'] : 0,
            isset($row['id_colegio']) ? $row['id_colegio'] : 0,
            $usarAnoEnClave && isset($row['ano']) ? $row['ano'] : 0
        );
        if (!isset($mapa[$clave])) {
            $mapa[$clave] = $row;
        }
    }

    return $mapa;
}

function obtenerMapaClasificacionExistente($db, $idsFuncionario, $idsColegio, $ano)
{
    if (empty($idsFuncionario) || empty($idsColegio)) {
        return array();
    }

    $sql = "
        SELECT
            cd.id,
            cd.id_funcionario,
            cd.id_colegio,
            cd.ano,
            COALESCE(d1.nombre_corto, d1.nombre, '') AS asignatura_1,
            COALESCE(d2.nombre_corto, d2.nombre, '') AS asignatura_2,
            COALESCE(d3.nombre_corto, d3.nombre, '') AS asignatura_3,
            COALESCE(de.nombre_corto, de.nombre, '') AS electivo_depto,
            CASE cd.prof_jefe WHEN 1 THEN 'x' WHEN 2 THEN 'No' ELSE '' END AS prof_jefe,
            CASE cd.jefe_departamento WHEN 1 THEN 'x' WHEN 2 THEN 'No' ELSE '' END AS jefe_depto,
            CASE cd.coordinador WHEN 1 THEN 'x' WHEN 2 THEN 'No' ELSE '' END AS coordinador,
            COALESCE(tc.nombre, '') AS tipo_coordinador,
            COALESCE(ne.nom_nivel_educativo, '') AS ciclo,
            COALESCE(cd.horas_total, '') AS horas_totales
        FROM clasificacion_docente cd
        LEFT JOIN departamentos d1 ON d1.id = cd.asignatura_1
        LEFT JOIN departamentos d2 ON d2.id = cd.asignatura_2
        LEFT JOIN departamentos d3 ON d3.id = cd.asignatura_3
        LEFT JOIN departamentos de ON de.id = cd.electivo_depto
        LEFT JOIN tipo_coordinador tc ON tc.id = cd.id_tipo_coordinador
        LEFT JOIN nivel_educativo ne ON ne.id_nivel_educativo = cd.id_nivel_educativo
        WHERE cd.id_funcionario IN (" . implode(',', $idsFuncionario) . ")
          AND cd.id_colegio IN (" . implode(',', $idsColegio) . ")
        ORDER BY cd.id_funcionario ASC, cd.id_colegio ASC, cd.ano DESC, cd.id DESC";

    return obtenerMapaDesdeConsulta($db, $sql, false);
}

function obtenerMapaHorasLectivasExistente($db, $idsFuncionario, $idsColegio, $ano)
{
    if (empty($idsFuncionario) || empty($idsColegio)) {
        return array();
    }

    $ano = (int)$ano;
    $campoTurnoLecturaHl = $db->columnExists('horas_lectivas_docente', 'hl_turno_lectura')
        ? 'hl_turno_lectura'
        : 'turno_lectura';

    $sql = "
        SELECT
            id,
            id_funcionario,
            id_colegio,
            ano,
            COALESCE(hl_asig1, '') AS hl_asig1,
            COALESCE(hl_asig2, '') AS hl_asig2,
            COALESCE(hl_asig3, '') AS hl_asig3,
            COALESCE(hl_electiva, '') AS hl_electivos,
            COALESCE(hl_acomp_coach, '') AS hl_acompa_coteacher,
            COALESCE(hl_form_asamblea, '') AS hl_formacion_asamblea,
            COALESCE({$campoTurnoLecturaHl}, '') AS hl_turno_lectura,
            COALESCE(hl_total, '') AS total_horas_lectivas
        FROM horas_lectivas_docente
        WHERE id_funcionario IN (" . implode(',', $idsFuncionario) . ")
          AND id_colegio IN (" . implode(',', $idsColegio) . ")
          AND ano = {$ano}
        ORDER BY id_funcionario ASC, id_colegio ASC, ano DESC, id DESC";
    return obtenerMapaDesdeConsulta($db, $sql);
}

function obtenerMapaHorasNoLectivasExistente($db, $idsFuncionario, $idsColegio, $ano)
{
    if (empty($idsFuncionario) || empty($idsColegio)) {
        return array();
    }

    $ano = (int)$ano;

    $sql = "
        SELECT
            id,
            id_funcionario,
            id_colegio,
            ano,
            COALESCE(planificacion, '')             AS planificacion,
            COALESCE(jefatura_curso, '')            AS jefatura_curso,
            COALESCE(tutoria, '')                   AS tutoria,
            COALESCE(perfeccionamiento_martes, '')  AS perfeccionamiento_martes,
            COALESCE(academia_contrato, '')         AS academia,
            COALESCE(extra_programaticas, '')       AS extraprogramaticas,
            COALESCE(laboratorio, '')               AS laboratorio,
            COALESCE(encargado_epc, '')             AS encargado_epc,
            COALESCE(turno_almuerzo, '')            AS turno_almuerzo,
            COALESCE(turno_patio, '')               AS turno_patio,
            COALESCE(turno_entrada_salida, '')      AS entrada_salida,
            COALESCE(otras_horas, '')               AS otras_hnl,
            COALESCE(descripcion_otras, '')         AS descripcion_otras_hnl,
            COALESCE(total, '')                     AS total_horas_no_lectivas
        FROM horas_no_lectivas_docente
        WHERE id_funcionario IN (" . implode(',', $idsFuncionario) . ")
          AND id_colegio IN (" . implode(',', $idsColegio) . ")
          AND ano = {$ano}
        ORDER BY id_funcionario ASC, id_colegio ASC, ano DESC, id DESC";

    return obtenerMapaDesdeConsulta($db, $sql);
}

function obtenerMapaHorasTecnicoPedagogicasExistente($db, $idsFuncionario, $idsColegio, $ano)
{
    if (empty($idsFuncionario) || empty($idsColegio)) {
        return array();
    }

    $ano = (int)$ano;

    $sql = "
        SELECT
            id,
            id_funcionario,
            id_colegio,
            ano,
            COALESCE(coordinacion, '')              AS coordinacion,
            COALESCE(jefe_departamento, '')         AS jefe_depto,
            COALESCE(encargado_utp, '')             AS encargado_utp,
            COALESCE(otras_horas, '')               AS otras_horas_tecnico_pedagogicas,
            COALESCE(descripcion_otras, '')         AS descripcion,
            COALESCE(total, '')                     AS total_horas_tecnico_pedagogicas
        FROM horas_tecnico_pedagogicas_docente
        WHERE id_funcionario IN (" . implode(',', $idsFuncionario) . ")
          AND id_colegio IN (" . implode(',', $idsColegio) . ")
          AND ano = {$ano}
        ORDER BY id_funcionario ASC, id_colegio ASC, ano DESC, id DESC";

    return obtenerMapaDesdeConsulta($db, $sql);
}

function obtenerMapaOtrasNoDocentesExistente($db, $idsFuncionario, $idsColegio, $ano)
{
    if (empty($idsFuncionario) || empty($idsColegio)) {
        return array();
    }

    $ano = (int)$ano;

    $sql = "
        SELECT
            id,
            id_funcionario,
            id_colegio,
            ano,
            COALESCE(horas, '') AS otras_no_docentes,
            COALESCE(descripcion, '') AS descripcion_horas_no_docentes,
            COALESCE(total_horas_no_docentes, '') AS total_horas_no_docentes
        FROM horas_no_docentes_docente
        WHERE id_funcionario IN (" . implode(',', $idsFuncionario) . ")
          AND id_colegio IN (" . implode(',', $idsColegio) . ")
          AND ano = {$ano}
        ORDER BY id_funcionario ASC, id_colegio ASC, ano DESC, id DESC";

    return obtenerMapaDesdeConsulta($db, $sql);
}

function obtenerMapaResumenDistribucionExistente($db, $idsFuncionario, $idsColegio, $ano)
{
    if (empty($idsFuncionario) || empty($idsColegio)) {
        return array();
    }

    $ano = (int)$ano;
    $campoTurnoLecturaHl = $db->columnExists('horas_lectivas_docente', 'hl_turno_lectura')
        ? 'hl_turno_lectura'
        : 'turno_lectura';

    $sql = "
        SELECT
            id,
            id_funcionario,
            id_colegio,
            ano
        FROM resumen_distribucion_docente
        WHERE id_funcionario IN (" . implode(',', $idsFuncionario) . ")
          AND id_colegio IN (" . implode(',', $idsColegio) . ")
          AND ano = {$ano}
        ORDER BY id_funcionario ASC, id_colegio ASC, ano DESC, id DESC";

    return obtenerMapaDesdeConsulta($db, $sql);
}

function normalizarValorComparacion($valor, $config = array())
{
    if ($valor === null) {
        if (!empty($config['compare_as_number'])) {
            return number_format(0, 6, '.', '');
        }

        return '';
    }

    $texto = trim(preg_replace('/\s+/u', ' ', str_replace("\xc2\xa0", ' ', (string)$valor)));

    if (!empty($config['compare_as_number'])) {
        if ($texto === '') {
            return number_format(0, 6, '.', '');
        }

        $textoNormalizado = preg_replace('/[^0-9,\.\-]/', '', $texto);
        $textoNormalizado = str_replace(',', '.', $textoNormalizado);

        if (substr_count($textoNormalizado, '.') > 1) {
            $partes = explode('.', $textoNormalizado);
            $decimal = array_pop($partes);
            $textoNormalizado = implode('', $partes) . '.' . $decimal;
        }

        if (is_numeric($textoNormalizado)) {
            $numero = (float)$textoNormalizado;
            return number_format($numero, 6, '.', '');
        }

        return number_format(0, 6, '.', '');
    }

    if (!empty($config['ignore_case'])) {
        $texto = function_exists('mb_strtolower')
            ? mb_strtolower($texto, 'UTF-8')
            : strtolower($texto);
    }

    return $texto;
}

function obtenerNumeroComparacion($valor, $config = array())
{
    $texto = trim(preg_replace('/\s+/u', ' ', str_replace("\xc2\xa0", ' ', (string)$valor)));
    if ($texto === '') {
        return 0.0;
    }

    $textoNormalizado = preg_replace('/[^0-9,\.\-]/', '', $texto);
    $textoNormalizado = str_replace(',', '.', $textoNormalizado);

    if (substr_count($textoNormalizado, '.') > 1) {
        $partes = explode('.', $textoNormalizado);
        $decimal = array_pop($partes);
        $textoNormalizado = implode('', $partes) . '.' . $decimal;
    }

    if (!is_numeric($textoNormalizado)) {
        return 0.0;
    }

    return (float)$textoNormalizado;
}

function normalizarTextoBusquedaCarga($texto)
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

/**
 * Normaliza la marca Profesor Jefe recibida desde Excel o BD.
 *
 * Acepta 1, "1", "SI", "Sí", "S", "true" y "x" como Profesor Jefe.
 * Valores como 0, "0", "NO", "", NULL y equivalentes se tratan como no.
 */
function normalizarProfJefeCarga($valor)
{
    $texto = trim((string)$valor);
    if ($texto === '') {
        return 0;
    }

    if (is_numeric($texto)) {
        $numero = (int)$texto;
        return $numero === 1 ? 1 : 0;
    }

    $normalizado = normalizarTextoBusquedaCarga($texto);
    if (in_array($normalizado, array('x', 'si', 's', 'yes', 'true', 'verdadero'), true)) {
        return 1;
    }

    return 0;
}

function formatearNumeroCarga($valor)
{
    return number_format((float)$valor, 2, '.', '');
}

function resolverDepartamentoIdCarga($db, $texto, &$cacheDepartamentos)
{
    $textoOriginal = trim((string)$texto);
    if ($textoOriginal === '') {
        return 0;
    }

    if (is_numeric($textoOriginal)) {
        return (int)$textoOriginal;
    }

    if ($cacheDepartamentos === null) {
        $cacheDepartamentos = array();
        $sql = "SELECT id, nombre, COALESCE(nombre_corto, '') AS nombre_corto FROM departamentos";
        $consulta = $db->consulta($sql);
        while ($row = $db->fetch_array($consulta)) {
            $cacheDepartamentos[] = array(
                'id' => (int)$row['id'],
                'nombre' => normalizarTextoBusquedaCarga(isset($row['nombre']) ? $row['nombre'] : ''),
                'nombre_corto' => normalizarTextoBusquedaCarga(isset($row['nombre_corto']) ? $row['nombre_corto'] : '')
            );
        }
    }

    $textoNormalizado = normalizarTextoBusquedaCarga($textoOriginal);
    foreach ($cacheDepartamentos as $departamento) {
        foreach (array('nombre', 'nombre_corto') as $campo) {
            $clave = isset($departamento[$campo]) ? $departamento[$campo] : '';
            if ($clave === '') {
                continue;
            }

            if ($clave === $textoNormalizado || strpos($clave, $textoNormalizado) === 0 || strpos($textoNormalizado, $clave) === 0) {
                return (int)$departamento['id'];
            }
        }
    }

    return 0;
}

/**
 * Calcula o rescata el valor de Tutoría para un docente.
 *
 * La tutoría solo aplica cuando el docente está marcado como Profesor Jefe.
 * Si no es Profesor Jefe, retorna 0.00. Si es Profesor Jefe, primero respeta
 * el valor manual guardado en horas_no_lectivas_docente.tutoria y, si no existe,
 * rescata el valor institucional desde calculo_tutoria según colegio, año y
 * asignatura/departamento principal.
 */
function obtenerValorTutoriaDetalleCarga($fnPresupuesto, $idFuncionario, $idColegio, $ano, $idAsignatura, $profJefeRaw)
{
    if (normalizarProfJefeCarga($profJefeRaw) !== 1) {
        return 0.00;
    }

    ob_start();
    $detalle = $fnPresupuesto->obtenerValorTutoriaDetalle($idFuncionario, $idColegio, $ano, $idAsignatura, $profJefeRaw);
    ob_end_clean();

    if (is_array($detalle) && isset($detalle['valor'])) {
        return (float)$detalle['valor'];
    }

    return 0.00;
}

/**
 * Obtiene Hora Form. / Asamblea desde calculo_asamblea.
 *
 * Este valor no se importa desde Excel: se calcula por colegio, año y
 * asignatura/departamento principal. Si no hay parámetro, retorna 0.00.
 */
function obtenerValorAsambleaCarga($db, $idColegio, $ano, $idAsignatura)
{
    $idColegio = (int)$idColegio;
    $ano = (int)$ano;
    $idAsignatura = (int)$idAsignatura;

    if ($idColegio <= 0 || $ano <= 0 || $idAsignatura <= 0) {
        return 0.00;
    }

    $sql = "
        SELECT valor_asamblea
        FROM calculo_asamblea
        WHERE id_colegio = $idColegio
          AND ano = $ano
          AND id_asignatura = $idAsignatura
        LIMIT 1
    ";
    $res = $db->consulta($sql);
    if ($res && $db->num_rows($res) > 0) {
        $row = $db->fetch_array($res);
        return is_numeric($row['valor_asamblea']) ? (float)$row['valor_asamblea'] : 0.00;
    }

    return 0.00;
}

function recalcularCamposCalculadosCarga(&$clasificacionProfesor, &$horasLectivas, &$horasNoLectivas, $db, $ano)
{
    $fnPresupuesto = new DatoPresupuesto();
    $cacheDepartamentos = null;
    $clasificacionPorClave = array();
    $lectivasPorClave = array();
    $observacionesPorClave = array();

    foreach ($clasificacionProfesor as $filaClasificacion) {
        $clave = claveRegistroTabla(
            isset($filaClasificacion['id_funcionario']) ? $filaClasificacion['id_funcionario'] : 0,
            isset($filaClasificacion['id_colegio']) ? $filaClasificacion['id_colegio'] : 0,
            0
        );
        $clasificacionPorClave[$clave] = $filaClasificacion;
    }

    foreach ($horasLectivas as $indice => $filaLectiva) {
        $clave = claveRegistroTabla(
            isset($filaLectiva['id_funcionario']) ? $filaLectiva['id_funcionario'] : 0,
            isset($filaLectiva['id_colegio']) ? $filaLectiva['id_colegio'] : 0,
            0
        );
        $lectivasPorClave[$clave] = $indice;
    }

    foreach ($horasNoLectivas as $indice => &$filaNoLectiva) {
        $idFuncionario = isset($filaNoLectiva['id_funcionario']) ? (int)$filaNoLectiva['id_funcionario'] : 0;
        $idColegio = isset($filaNoLectiva['id_colegio']) ? (int)$filaNoLectiva['id_colegio'] : 0;
        $clave = claveRegistroTabla($idFuncionario, $idColegio, 0);
        $clasificacion = isset($clasificacionPorClave[$clave]) ? $clasificacionPorClave[$clave] : array();
        $indiceLectiva = isset($lectivasPorClave[$clave]) ? $lectivasPorClave[$clave] : null;
        $lectiva = $indiceLectiva !== null ? $horasLectivas[$indiceLectiva] : array();

        $idAsig1 = resolverDepartamentoIdCarga($db, isset($clasificacion['asignatura_1']) ? $clasificacion['asignatura_1'] : '', $cacheDepartamentos);
        $idAsig2 = resolverDepartamentoIdCarga($db, isset($clasificacion['asignatura_2']) ? $clasificacion['asignatura_2'] : '', $cacheDepartamentos);
        $idAsig3 = resolverDepartamentoIdCarga($db, isset($clasificacion['asignatura_3']) ? $clasificacion['asignatura_3'] : '', $cacheDepartamentos);
        $profJefeRaw = normalizarProfJefeCarga(isset($clasificacion['prof_jefe']) ? $clasificacion['prof_jefe'] : '');

        if ($idFuncionario <= 0 || $idColegio <= 0 || $idAsig1 <= 0) {
            $observacionesPorClave[$clave][] = 'No se recalcularon valores institucionales por datos incompletos de funcionario, colegio o asignatura principal.';
        }

        /**
         * Regla de origen de datos:
         * - Horas Acompa / Co-teacher se importa desde el Excel.
         * - Hora Form. / Asamblea no se importa desde Excel; se calcula desde calculo_asamblea.
         */
        $hl1 = isset($lectiva['hl_asig1']) ? $lectiva['hl_asig1'] : '';
        $hl2 = isset($lectiva['hl_asig2']) ? $lectiva['hl_asig2'] : '';
        $hl3 = isset($lectiva['hl_asig3']) ? $lectiva['hl_asig3'] : '';
        $hlElectivos = isset($lectiva['hl_electivos']) ? $lectiva['hl_electivos'] : '';
        $hlAcomp = isset($lectiva['hl_acompa_coteacher']) ? $lectiva['hl_acompa_coteacher'] : '';
        $turnoLectura = isset($lectiva['turno_lectura']) ? $lectiva['turno_lectura'] : '';

        // Campos recalculados: asamblea, planificación, jefatura y tutoría.
        $valorAsamblea = ($idColegio > 0 && $ano > 0 && $idAsig1 > 0)
            ? obtenerValorAsambleaCarga($db, $idColegio, $ano, $idAsig1)
            : 0.00;
        $valorPlanificacion = ($idColegio > 0 && $ano > 0)
            ? (float)$fnPresupuesto->calcular_planificacion_total($idColegio, $ano, $profJefeRaw, $idAsig1, $idAsig2, $idAsig3, $hl1, $hl2, $hl3, $valorAsamblea, $idFuncionario)
            : 0.00;
        $valorJefatura = ($idFuncionario > 0 && $idColegio > 0 && $ano > 0 && $idAsig1 > 0)
            ? (float)$fnPresupuesto->obtenerValorJefaturaCurso($idFuncionario, $idColegio, $ano, $idAsig1, $profJefeRaw)
            : 0.00;
        $valorTutoria = ($idFuncionario > 0 && $idColegio > 0 && $ano > 0 && $idAsig1 > 0)
            ? obtenerValorTutoriaDetalleCarga($fnPresupuesto, $idFuncionario, $idColegio, $ano, $idAsig1, $profJefeRaw)
            : 0.00;

        if ($indiceLectiva !== null) {
            $horasLectivas[$indiceLectiva]['hl_formacion_asamblea'] = formatearNumeroCarga($valorAsamblea);
            $horasLectivas[$indiceLectiva]['total_horas_lectivas'] = formatearNumeroCarga(
                obtenerNumeroComparacion($hl1)
                + obtenerNumeroComparacion($hl2)
                + obtenerNumeroComparacion($hl3)
                + obtenerNumeroComparacion($hlElectivos)
                + $valorAsamblea
                + obtenerNumeroComparacion($hlAcomp)
                + obtenerNumeroComparacion($turnoLectura)
            );
        }

        $filaNoLectiva['planificacion'] = formatearNumeroCarga($valorPlanificacion);
        $filaNoLectiva['jefatura_curso'] = formatearNumeroCarga($valorJefatura);
        $filaNoLectiva['tutoria'] = formatearNumeroCarga($valorTutoria);
        $filaNoLectiva['total_horas_no_lectivas'] = formatearNumeroCarga(
            $valorPlanificacion
            + $valorJefatura
            + $valorTutoria
            + obtenerNumeroComparacion(isset($filaNoLectiva['perfeccionamiento_martes']) ? $filaNoLectiva['perfeccionamiento_martes'] : '')
            + obtenerNumeroComparacion(isset($filaNoLectiva['academia']) ? $filaNoLectiva['academia'] : '')
            + obtenerNumeroComparacion(isset($filaNoLectiva['extraprogramaticas']) ? $filaNoLectiva['extraprogramaticas'] : '')
            + obtenerNumeroComparacion(isset($filaNoLectiva['laboratorio']) ? $filaNoLectiva['laboratorio'] : '')
            + obtenerNumeroComparacion(isset($filaNoLectiva['encargado_epc']) ? $filaNoLectiva['encargado_epc'] : '')
            + obtenerNumeroComparacion(isset($filaNoLectiva['turno_almuerzo']) ? $filaNoLectiva['turno_almuerzo'] : '')
            + obtenerNumeroComparacion(isset($filaNoLectiva['turno_patio']) ? $filaNoLectiva['turno_patio'] : '')
            + obtenerNumeroComparacion(isset($filaNoLectiva['entrada_salida']) ? $filaNoLectiva['entrada_salida'] : '')
            + obtenerNumeroComparacion(isset($filaNoLectiva['otras_hnl']) ? $filaNoLectiva['otras_hnl'] : '')
        );

        if (isset($observacionesPorClave[$clave])) {
            $filaNoLectiva['debug_calculo'] = implode(' ', $observacionesPorClave[$clave]);
        }
    }
    unset($filaNoLectiva);
}

function formatearValorComparacionVisible($valor, $config = array())
{
    if (!empty($config['compare_as_number'])) {
        $texto = trim(preg_replace('/\s+/u', ' ', str_replace("\xc2\xa0", ' ', (string)$valor)));
        if ($texto === '') {
            return '0.00';
        }

        $textoNormalizado = preg_replace('/[^0-9,\.\-]/', '', $texto);
        $textoNormalizado = str_replace(',', '.', $textoNormalizado);

        if (substr_count($textoNormalizado, '.') > 1) {
            $partes = explode('.', $textoNormalizado);
            $decimal = array_pop($partes);
            $textoNormalizado = implode('', $partes) . '.' . $decimal;
        }

        if (is_numeric($textoNormalizado)) {
            return number_format((float)$textoNormalizado, 2, '.', '');
        }
    }

    return trim((string)$valor);
}

function construirComparacionCampos($filaExcel, $filaBd, $campos)
{
    $resultado = array(
        'tiene_diferencias' => false,
        'campos' => array()
    );

    foreach ($campos as $campo) {
        $label = isset($campo['label']) ? (string)$campo['label'] : '';
        $excelKey = isset($campo['excel']) ? (string)$campo['excel'] : '';
        $bdKey = isset($campo['bd']) ? (string)$campo['bd'] : $excelKey;
        $valorExcelOriginal = isset($filaExcel[$excelKey]) ? $filaExcel[$excelKey] : '';
        $valorBdOriginal = isset($filaBd[$bdKey]) ? $filaBd[$bdKey] : '';
        $valorExcel = normalizarValorComparacion($valorExcelOriginal, $campo);
        $valorBd = normalizarValorComparacion($valorBdOriginal, $campo);
        $igual = ($valorExcel === $valorBd);
        $valorExcelVisible = formatearValorComparacionVisible($valorExcelOriginal, $campo);
        $valorBdVisible = formatearValorComparacionVisible($valorBdOriginal, $campo);

        if (
            !$igual &&
            !empty($campo['compare_as_number'])
        ) {
            $numeroExcel = obtenerNumeroComparacion($valorExcelOriginal, $campo);
            $numeroBd = obtenerNumeroComparacion($valorBdOriginal, $campo);
            $tolerancia = 0.000001;

            if (abs(($numeroExcel * 10) - $numeroBd) < $tolerancia) {
                $igual = true;
                $valorBdVisible = number_format($numeroBd / 10, 2, '.', '');
            } elseif (abs($numeroExcel - ($numeroBd * 10)) < $tolerancia) {
                $igual = true;
                $valorExcelVisible = number_format($numeroExcel / 10, 2, '.', '');
            }
        }

        if (!$igual) {
            $resultado['tiene_diferencias'] = true;
        }

        $resultado['campos'][] = array(
            'label' => $label,
            'excel' => $valorExcelVisible,
            'bd' => $valorBdVisible,
            'igual' => $igual
        );
    }

    return $resultado;
}

function enriquecerFilasConExistencia($filas, $mapaExistentes, $definicionComparacion, $titulo, $usarAnoEnClave = true)
{
    $resultado = array();

    foreach ($filas as $fila) {
        $idFuncionario = isset($fila['id_funcionario']) ? (int)$fila['id_funcionario'] : 0;
        $idColegio = isset($fila['id_colegio']) ? (int)$fila['id_colegio'] : 0;
        $ano = $usarAnoEnClave && isset($fila['ano']) ? (int)$fila['ano'] : 0;
        $clave = claveRegistroTabla($idFuncionario, $idColegio, $ano);
        $registroBd = ($idFuncionario > 0 && $idColegio > 0 && isset($mapaExistentes[$clave])) ? $mapaExistentes[$clave] : null;

        $fila['id'] = $idFuncionario;
        $fila['ya_existe_en_tabla'] = ($registroBd !== null);
        $fila['id_registro_tabla'] = ($registroBd !== null && isset($registroBd['id'])) ? (int)$registroBd['id'] : 0;
        $fila['ano_registro_tabla'] = ($registroBd !== null && isset($registroBd['ano'])) ? (int)$registroBd['ano'] : 0;
        $fila['titulo_comparacion'] = $titulo;
        $fila['comparacion'] = array(
            'titulo' => $titulo,
            'tiene_diferencias' => false,
            'campos' => array()
        );

        if ($registroBd !== null) {
            $fila['comparacion'] = array_merge(
                array('titulo' => $titulo),
                construirComparacionCampos($fila, $registroBd, $definicionComparacion)
            );
        }

        $resultado[] = $fila;
    }

    return $resultado;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responderJson(array('error' => 'Método no permitido.'), 405);
}

if (!isset($_FILES['archivo_excel']) || !is_uploaded_file($_FILES['archivo_excel']['tmp_name'])) {
    responderJson(array('error' => 'Debe seleccionar un archivo Excel.'), 400);
}

$celdaInicio = isset($_POST['celda_inicio']) ? (string)$_POST['celda_inicio'] : 'A1';
$filaInicio = obtenerFilaInicio($celdaInicio);

try {
    $bdSesion = 'personal';
    $db = new MySQL($bdSesion, '', '');
    $dbComun = new MySQL('comun', '', '');
    $idColegioActivo = obtenerIdColegioActivo();

    $rutaTemporal = (string)$_FILES['archivo_excel']['tmp_name'];
    $spreadsheet = PHPExcel_IOFactory::load($rutaTemporal);
    $hojaPrincipal = buscarHojaPorAlias($spreadsheet, array('funcionarios', 'datos personales', 'datos_personales', 'personal'));
    if ($hojaPrincipal === null) {
        $hojaPrincipal = $spreadsheet->getActiveSheet();
    }

    $columnaMaxima = $hojaPrincipal->getHighestDataColumn();
    $filaMaxima = (int)$hojaPrincipal->getHighestDataRow();
    $anoActual = (int)date('Y');

    if ($filaMaxima < $filaInicio) {
        responderJson(array(
            'preview' => array(),
            'datos_personales' => array(),
            'clasificacion_profesor' => array(),
            'horas_lectivas' => array(),
            'horas_no_lectivas' => array(),
            'horas_tecnico_pedagogicas' => array(),
            'otras_no_docentes' => array(),
            'total_horas' => array(),
            'turnos_lecturas_horas_lectivas' => array(),
            'remuneraciones' => array(),
            'resumen' => array(
                'filas_leidas' => 0,
                'filas_con_run' => 0,
                'funcionarios_encontrados' => 0,
                'funcionarios_no_encontrados' => 0,
                'docentes_vigentes_en_carga' => 0,
                'faltan_ingresar' => 0,
            ),
            'faltantes_ingreso_docente' => array(),
        ));
    }

    $preview = array();
    $runsNormalizados = array();
    $filasCarga = array();
    $usaFormatoConsolidado = hojaTieneDatosConsolidados($hojaPrincipal, $filaInicio);

    for ($fila = $filaInicio; $fila <= $filaMaxima; $fila++) {
        $rango = "A{$fila}:{$columnaMaxima}{$fila}";
        $filasLeidas = $hojaPrincipal->rangeToArray($rango, null, true, true, false);
        $filaLeida = isset($filasLeidas[0]) ? $filasLeidas[0] : array();

        $filaNormalizada = array();
        $tieneContenido = false;

        foreach ($filaLeida as $celda) {
            $valor = $celda === null ? '' : trim((string)$celda);
            if ($valor !== '') {
                $tieneContenido = true;
            }
            $filaNormalizada[] = $valor;
        }

        if ($tieneContenido) {
            $preview[] = $filaNormalizada;
        }
    }

    if ($usaFormatoConsolidado) {
        for ($fila = $filaInicio; $fila <= $filaMaxima; $fila++) {
            $runExcel = trim((string)$hojaPrincipal->getCell("A{$fila}")->getFormattedValue());
            $runNormalizado = normalizarRun($runExcel);

            $filaCargaConsolidada = array(
                'fila_excel' => $fila,
                'rut' => $runNormalizado,
                'nombre' => valorCeldaTexto($hojaPrincipal, "B{$fila}"),
                'asignatura_1' => trim((string)$hojaPrincipal->getCell("C{$fila}")->getFormattedValue()),
                'asignatura_2' => trim((string)$hojaPrincipal->getCell("D{$fila}")->getFormattedValue()),
                'asignatura_3' => trim((string)$hojaPrincipal->getCell("E{$fila}")->getFormattedValue()),
                'electivo_depto' => trim((string)$hojaPrincipal->getCell("F{$fila}")->getFormattedValue()),
                'prof_jefe' => trim((string)$hojaPrincipal->getCell("G{$fila}")->getFormattedValue()),
                'jefe_depto' => trim((string)$hojaPrincipal->getCell("H{$fila}")->getFormattedValue()),
                'coordinador' => trim((string)$hojaPrincipal->getCell("I{$fila}")->getFormattedValue()),
                'tipo_coordinador' => trim((string)$hojaPrincipal->getCell("J{$fila}")->getFormattedValue()),
                'ciclo' => trim((string)$hojaPrincipal->getCell("K{$fila}")->getFormattedValue()),
                'horas_totales' => valorNumericoExcelCarga($hojaPrincipal, "L{$fila}"),
                'hl_asig1' => valorNumericoExcelCarga($hojaPrincipal, "M{$fila}"),
                'hl_asig2' => valorNumericoExcelCarga($hojaPrincipal, "N{$fila}"),
                'hl_asig3' => valorNumericoExcelCarga($hojaPrincipal, "O{$fila}"),
                'hl_electivos' => valorNumericoExcelCarga($hojaPrincipal, "P{$fila}"),
                'hl_formacion_asamblea' => valorNumericoExcelCarga($hojaPrincipal, "Q{$fila}"),
                'hl_acompa_coteacher' => valorNumericoExcelCarga($hojaPrincipal, "R{$fila}"),
                'turno_lectura' => valorNumericoExcelCarga($hojaPrincipal, "S{$fila}"),
                'total_horas_lectivas' => valorNumericoExcelCarga($hojaPrincipal, "T{$fila}"),
                'planificacion' => valorNumericoExcelCarga($hojaPrincipal, "U{$fila}"),
                'jefatura_curso' => valorNumericoExcelCarga($hojaPrincipal, "V{$fila}"),
                'tutoria' => valorNumericoExcelCarga($hojaPrincipal, "W{$fila}"),
                'perfeccionamiento_martes' => valorNumericoExcelCarga($hojaPrincipal, "X{$fila}"),
                'academia' => valorNumericoExcelCarga($hojaPrincipal, "Y{$fila}"),
                'extraprogramaticas' => valorNumericoExcelCarga($hojaPrincipal, "Z{$fila}"),
                'laboratorio' => valorNumericoExcelCarga($hojaPrincipal, "AA{$fila}"),
                'encargado_epc' => valorNumericoExcelCarga($hojaPrincipal, "AB{$fila}"),
                'turno_almuerzo' => valorNumericoExcelCarga($hojaPrincipal, "AC{$fila}"),
                'turno_patio' => valorNumericoExcelCarga($hojaPrincipal, "AD{$fila}"),
                'entrada_salida' => valorNumericoExcelCarga($hojaPrincipal, "AE{$fila}"),
                'otras_hnl' => valorNumericoExcelCarga($hojaPrincipal, "AF{$fila}"),
                'descripcion_otras_hnl' => trim((string)$hojaPrincipal->getCell("AG{$fila}")->getFormattedValue()),
                'total_horas_no_lectivas' => valorNumericoExcelCarga($hojaPrincipal, "AH{$fila}"),
                // Formato consolidado corregido:
                // AI = Coordinación, AJ = J. Depto., AK = Encargado(a) UTP,
                // AL = Otras HTP, AM = descripción, AN = Total HTP.
                'coordinacion' => valorNumericoExcelCarga($hojaPrincipal, "AI{$fila}"),
                'jefe_depto_htp' => valorNumericoExcelCarga($hojaPrincipal, "AJ{$fila}"),
                'encargado_utp' => valorNumericoExcelCarga($hojaPrincipal, "AK{$fila}"),
                'otras_horas_tecnico_pedagogicas' => valorNumericoExcelCarga($hojaPrincipal, "AL{$fila}"),
                'descripcion' => trim((string)$hojaPrincipal->getCell("AM{$fila}")->getFormattedValue()),
                'total_horas_tecnico_pedagogicas' => valorNumericoExcelCarga($hojaPrincipal, "AN{$fila}"),
                // AO = Otras No Docentes, AP = descripción, AQ = Total No Docentes.
                'otras_no_docentes' => valorNumericoExcelCarga($hojaPrincipal, "AO{$fila}"),
                'descripcion_horas_no_docentes' => trim((string)$hojaPrincipal->getCell("AP{$fila}")->getFormattedValue()),
                'total_horas_no_docentes' => valorNumericoExcelCarga($hojaPrincipal, "AQ{$fila}"),
                'total_horas_distribuidas' => valorNumericoExcelCarga($hojaPrincipal, "AR{$fila}"),
                'diferencia' => valorNumericoExcelCarga($hojaPrincipal, "AS{$fila}"),
                'jornada_cronologica' => valorNumericoExcelCarga($hojaPrincipal, "AT{$fila}"),
                'hl_cronologica' => valorNumericoExcelCarga($hojaPrincipal, "AU{$fila}"),
                'htp_cronologica' => valorNumericoExcelCarga($hojaPrincipal, "AV{$fila}"),
                'otras_no_doc_cronologica' => valorNumericoExcelCarga($hojaPrincipal, "AW{$fila}"),
                'hnl_cronologica' => valorNumericoExcelCarga($hojaPrincipal, "AX{$fila}"),
                'hl_ht_pct' => valorNumericoExcelCarga($hojaPrincipal, "AY{$fila}"),
                'hnl_ht_pct' => valorNumericoExcelCarga($hojaPrincipal, "AZ{$fila}"),
                'sueldo_base' => valorNumericoExcelCarga($hojaPrincipal, "BA{$fila}"),
                'valor_hora' => valorNumericoExcelCarga($hojaPrincipal, "BB{$fila}"),
            );

            if ($runNormalizado === '' && !filaCargaTieneDatosUtiles($filaCargaConsolidada)) {
                continue;
            }

            if ($runNormalizado === '') {
                $filaCargaConsolidada['es_provisorio_nn'] = true;
                $filaCargaConsolidada['clave_carga'] = claveCargaProvisoria($fila);
            }

            $filasCarga[] = $filaCargaConsolidada;
        }
    } else {
        $filasBase = extraerFilasHojaPorConfig(
            $hojaPrincipal,
            $filaInicio,
            array(
                'rut' => array('rut', 'run'),
                'nombre' => array('nombre', 'nombres', 'funcionario')
            ),
            array(
                'rut' => 'A',
                'nombre' => 'B'
            )
        );

        $hojaClasificacion = buscarHojaPorAlias($spreadsheet, array('clasificacion profesor', 'clasificacion', 'cla'));
        $clasificacionFilas = extraerFilasHojaPorConfig(
            $hojaClasificacion,
            $filaInicio,
            array(
                'rut' => array('rut', 'run'),
                'asignatura_1' => array('asig depto 1', 'asignatura depto 1', 'asignatura 1', 'depto 1'),
                'asignatura_2' => array('asig depto 2', 'asignatura depto 2', 'asignatura 2', 'depto 2'),
                'asignatura_3' => array('asig depto 3', 'asignatura depto 3', 'asignatura 3', 'depto 3'),
                'electivo_depto' => array('electivo depto', 'electivo', 'electivos'),
                'prof_jefe' => array('profesor jefe', 'prof jefe'),
                'jefe_depto' => array('jefe depto', 'jefe departamento'),
                'coordinador' => array('coordinador'),
                'tipo_coordinador' => array('tipo coordinador'),
                'ciclo' => array('ciclo', 'nivel educativo'),
                'horas_totales' => array('horas totales', 'ht')
            ),
            array(
                'rut' => 'A',
                'asignatura_1' => 'B',
                'asignatura_2' => 'C',
                'asignatura_3' => 'D',
                'electivo_depto' => 'E',
                'prof_jefe' => 'F',
                'jefe_depto' => 'G',
                'coordinador' => 'H',
                'tipo_coordinador' => 'I',
                'ciclo' => 'J',
                'horas_totales' => 'K'
            )
        );
        if (empty($clasificacionFilas)) {
            $clasificacionFilas = extraerFilasSeccionPorPosicion($hojaClasificacion, $filaInicio, array(
                'asignatura_1' => 'A',
                'asignatura_2' => 'B',
                'asignatura_3' => 'C',
                'electivo_depto' => 'D',
                'prof_jefe' => 'E',
                'jefe_depto' => 'F',
                'coordinador' => 'G',
                'tipo_coordinador' => 'H',
                'ciclo' => 'I',
                'horas_totales' => 'J'
            ));
        }
        $clasificacionPorRut = indexarFilasPorRut($clasificacionFilas);

        $hojaLectivas = buscarHojaPorAlias($spreadsheet, array('horas lectivas', 'lectivas'));
        $lectivasFilas = extraerFilasHojaPorConfig(
            $hojaLectivas,
            $filaInicio,
            array(
                'rut' => array('rut', 'run'),
                'hl_asig1' => array('horas lectivas asignatura 1', 'hl asig 1', 'hl asig1'),
                'hl_asig2' => array('horas lectivas asignatura 2', 'hl asig 2', 'hl asig2'),
                'hl_asig3' => array('horas lectivas asignatura 3', 'hl asig 3', 'hl asig3'),
                'hl_electivos' => array('horas lectivas electivos', 'hl electivos', 'hl electivo'),
                'hl_formacion_asamblea' => array('hora form asamblea', 'formacion asamblea', 'hl formacion asamblea'),
                'hl_acompa_coteacher' => array('horas acompa co teacher', 'horas acompanamiento co teacher', 'horas acompanamiento co teacher', 'acompanamiento co teacher', 'acompa co teacher', 'co teacher'),
                'turno_lectura' => array('turno de lectura', 'turno lectura'),
                'total_horas_lectivas' => array('total horas lectivas', 'hl total')
            ),
            array(
                'rut' => 'A',
                'hl_asig1' => 'B',
                'hl_asig2' => 'C',
                'hl_asig3' => 'D',
                'hl_electivos' => 'E',
                'hl_formacion_asamblea' => 'F',
                'hl_acompa_coteacher' => 'G',
                'turno_lectura' => 'H',
                'total_horas_lectivas' => 'I'
            )
        );
        if (empty($lectivasFilas)) {
            $lectivasFilas = extraerFilasSeccionPorPosicion($hojaLectivas, $filaInicio, array(
                'hl_asig1' => 'A',
                'hl_asig2' => 'B',
                'hl_asig3' => 'C',
                'hl_electivos' => 'D',
                'hl_formacion_asamblea' => 'E',
                'hl_acompa_coteacher' => 'F',
                'turno_lectura' => 'G',
                'total_horas_lectivas' => 'H'
            ));
        }
        $lectivasPorRut = indexarFilasPorRut($lectivasFilas);

        $hojaNoLectivas = buscarHojaPorAlias($spreadsheet, array('horas no lectivas', 'no lectivas'));
        $noLectivasFilas = extraerFilasHojaPorConfig(
            $hojaNoLectivas,
            $filaInicio,
            array(
                'rut' => array('rut', 'run'),
                'planificacion' => array('planificacion'),
                'jefatura_curso' => array('jefatura de curso', 'jefatura curso'),
                'tutoria' => array('tutoria'),
                'perfeccionamiento_martes' => array('perfecc martes', 'perfeccionamiento martes'),
                'academia' => array('academia'),
                'extraprogramaticas' => array('extraprogramaticas', 'extraprogramaticas'),
                'laboratorio' => array('laboratorio'),
                'encargado_epc' => array('encargado epc', 'epc'),
                'turno_almuerzo' => array('turno de almuerzo', 'turno almuerzo'),
                'turno_patio' => array('turno de patio', 'turno patio'),
                'entrada_salida' => array('t entrada salida', 'entrada salida'),
                'otras_hnl' => array('otras hnl'),
                'descripcion_otras_hnl' => array('descripcion de otras hnl', 'descripcion otras hnl'),
                'total_horas_no_lectivas' => array('total horas no lectivas', 'hnl total')
            ),
            array(
                'rut' => 'A',
                'planificacion' => 'B',
                'jefatura_curso' => 'C',
                'tutoria' => 'D',
                'perfeccionamiento_martes' => 'E',
                'academia' => 'F',
                'extraprogramaticas' => 'G',
                'laboratorio' => 'H',
                'encargado_epc' => 'I',
                'turno_almuerzo' => 'J',
                'turno_patio' => 'K',
                'entrada_salida' => 'L',
                'otras_hnl' => 'M',
                'descripcion_otras_hnl' => 'N',
                'total_horas_no_lectivas' => 'O'
            )
        );
        if (empty($noLectivasFilas)) {
            $noLectivasFilas = extraerFilasSeccionPorPosicion($hojaNoLectivas, $filaInicio, array(
                'planificacion' => 'A',
                'jefatura_curso' => 'B',
                'tutoria' => 'C',
                'perfeccionamiento_martes' => 'D',
                'academia' => 'E',
                'extraprogramaticas' => 'F',
                'laboratorio' => 'G',
                'encargado_epc' => 'H',
                'turno_almuerzo' => 'I',
                'turno_patio' => 'J',
                'entrada_salida' => 'K',
                'otras_hnl' => 'L',
                'descripcion_otras_hnl' => 'M',
                'total_horas_no_lectivas' => 'N'
            ));
        }
        $noLectivasPorRut = indexarFilasPorRut($noLectivasFilas);

        $hojaHtp = buscarHojaPorAlias($spreadsheet, array('horas tecnico pedagogicas', 'horas tecnico-pedagogicas', 'tecnico pedagogicas', 'htp'));
        $htpFilas = extraerFilasHojaPorConfig(
            $hojaHtp,
            $filaInicio,
            array(
                'rut' => array('rut', 'run'),
                'coordinacion' => array('coordinacion'),
                'jefe_depto_htp' => array('j depto', 'jefe depto', 'jefe departamento'),
                'encargado_utp' => array('encargado utp', 'utp'),
                'otras_horas_tecnico_pedagogicas' => array('otras horas tecnico pedagogicas', 'otras htp'),
                'descripcion' => array('descripcion'),
                'total_horas_tecnico_pedagogicas' => array('total horas tecnico pedagogicas', 'total htp')
            ),
            array(
                'rut' => 'A',
                'coordinacion' => 'B',
                'jefe_depto_htp' => 'C',
                'encargado_utp' => 'D',
                'otras_horas_tecnico_pedagogicas' => 'E',
                'descripcion' => 'F',
                'total_horas_tecnico_pedagogicas' => 'G'
            )
        );
        if (empty($htpFilas)) {
            $htpFilas = extraerFilasSeccionPorPosicion($hojaHtp, $filaInicio, array(
                'coordinacion' => 'A',
                'jefe_depto_htp' => 'B',
                'encargado_utp' => 'C',
                'otras_horas_tecnico_pedagogicas' => 'D',
                'descripcion' => 'E',
                'total_horas_tecnico_pedagogicas' => 'F'
            ));
        }
        $htpPorRut = indexarFilasPorRut($htpFilas);

        $hojaNoDocentes = buscarHojaPorAlias($spreadsheet, array('otras no docentes', 'no docentes'));
        $noDocentesFilas = extraerFilasHojaPorConfig(
            $hojaNoDocentes,
            $filaInicio,
            array(
                'rut' => array('rut', 'run'),
                'otras_no_docentes' => array('otras no docentes'),
                'descripcion_horas_no_docentes' => array('descripcion horas no docentes', 'descripcion'),
                'total_horas_no_docentes' => array('total horas no docentes')
            ),
            array(
                'rut' => 'A',
                'otras_no_docentes' => 'B',
                'descripcion_horas_no_docentes' => 'C',
                'total_horas_no_docentes' => 'D'
            )
        );
        if (empty($noDocentesFilas)) {
            $noDocentesFilas = extraerFilasSeccionPorPosicion($hojaNoDocentes, $filaInicio, array(
                'otras_no_docentes' => 'A',
                'descripcion_horas_no_docentes' => 'B',
                'total_horas_no_docentes' => 'C'
            ));
        }
        $noDocentesPorRut = indexarFilasPorRut($noDocentesFilas);

        $hojaTotalHoras = buscarHojaPorAlias($spreadsheet, array('total horas', 'resumen horas'));
        $totalHorasFilas = extraerFilasHojaPorConfig(
            $hojaTotalHoras,
            $filaInicio,
            array(
                'rut' => array('rut', 'run'),
                'total_horas_distribuidas' => array('total horas distribuidas'),
                'diferencia' => array('diferencia', 'diferencia con ht')
            ),
            array(
                'rut' => 'A',
                'total_horas_distribuidas' => 'B',
                'diferencia' => 'C'
            )
        );
        if (empty($totalHorasFilas)) {
            $totalHorasFilas = extraerFilasSeccionPorPosicion($hojaTotalHoras, $filaInicio, array(
                'total_horas_distribuidas' => 'A',
                'diferencia' => 'B'
            ));
        }
        $totalHorasPorRut = indexarFilasPorRut($totalHorasFilas);

        $hojaTurnos = buscarHojaPorAlias($spreadsheet, array('turnos lecturas en horas lectivas', 'turnos lecturas', 'turnos'));
        $turnosFilas = extraerFilasHojaPorConfig(
            $hojaTurnos,
            $filaInicio,
            array(
                'rut' => array('rut', 'run'),
                'jornada_cronologica' => array('jornada cronologica'),
                'hl_cronologica' => array('hl cronologicas', 'hl cronologica'),
                'htp_cronologica' => array('htp cronologicas', 'htp cronologica'),
                'otras_no_doc_cronologica' => array('otras no doc cronologicas', 'otras no doc cronologica'),
                'hnl_cronologica' => array('hnl cronologicas', 'hnl cronologica'),
                'hl_ht_pct' => array('hl ht'),
                'hnl_ht_pct' => array('hnl ht')
            ),
            array(
                'rut' => 'A',
                'jornada_cronologica' => 'B',
                'hl_cronologica' => 'C',
                'htp_cronologica' => 'D',
                'otras_no_doc_cronologica' => 'E',
                'hnl_cronologica' => 'F',
                'hl_ht_pct' => 'G',
                'hnl_ht_pct' => 'H'
            )
        );
        if (empty($turnosFilas)) {
            $turnosFilas = extraerFilasSeccionPorPosicion($hojaTurnos, $filaInicio, array(
                'jornada_cronologica' => 'A',
                'hl_cronologica' => 'B',
                'htp_cronologica' => 'C',
                'otras_no_doc_cronologica' => 'D',
                'hnl_cronologica' => 'E',
                'hl_ht_pct' => 'F',
                'hnl_ht_pct' => 'G'
            ));
        }
        $turnosPorRut = indexarFilasPorRut($turnosFilas);

        $hojaRemuneraciones = buscarHojaPorAlias($spreadsheet, array('remuneraciones', 'remuneracion'));
        $remuneracionesFilas = extraerFilasHojaPorConfig(
            $hojaRemuneraciones,
            $filaInicio,
            array(
                'rut' => array('rut', 'run'),
                'sueldo_base' => array('sb', 'sueldo base'),
                'valor_hora' => array('vh', 'valor hora')
            ),
            array(
                'rut' => 'A',
                'sueldo_base' => 'B',
                'valor_hora' => 'C'
            )
        );
        if (empty($remuneracionesFilas)) {
            $remuneracionesFilas = extraerFilasSeccionPorPosicion($hojaRemuneraciones, $filaInicio, array(
                'sueldo_base' => 'A',
                'valor_hora' => 'B'
            ));
        }
        $remuneracionesPorRut = indexarFilasPorRut($remuneracionesFilas);

        if (empty($filasBase)) {
            $rutsUnion = array_unique(array_merge(
                array_keys($clasificacionPorRut),
                array_keys($lectivasPorRut),
                array_keys($noLectivasPorRut),
                array_keys($htpPorRut),
                array_keys($noDocentesPorRut),
                array_keys($totalHorasPorRut),
                array_keys($turnosPorRut),
                array_keys($remuneracionesPorRut)
            ));

            foreach ($rutsUnion as $indice => $rutUnion) {
                $filasBase[] = array(
                    'fila_excel' => $filaInicio + $indice,
                    'rut' => $rutUnion,
                    'nombre' => ''
                );
            }
        }

        foreach ($filasBase as $indiceFilaBase => $filaBase) {
            $rut = isset($filaBase['rut']) ? (string)$filaBase['rut'] : '';

            $clasificacionFila = isset($clasificacionPorRut[$rut]) ? $clasificacionPorRut[$rut] : (isset($clasificacionFilas[$indiceFilaBase]) ? $clasificacionFilas[$indiceFilaBase] : array());
            $lectivasFila = isset($lectivasPorRut[$rut]) ? $lectivasPorRut[$rut] : (isset($lectivasFilas[$indiceFilaBase]) ? $lectivasFilas[$indiceFilaBase] : array());
            $noLectivasFila = isset($noLectivasPorRut[$rut]) ? $noLectivasPorRut[$rut] : (isset($noLectivasFilas[$indiceFilaBase]) ? $noLectivasFilas[$indiceFilaBase] : array());
            $htpFila = isset($htpPorRut[$rut]) ? $htpPorRut[$rut] : (isset($htpFilas[$indiceFilaBase]) ? $htpFilas[$indiceFilaBase] : array());
            $noDocentesFila = isset($noDocentesPorRut[$rut]) ? $noDocentesPorRut[$rut] : (isset($noDocentesFilas[$indiceFilaBase]) ? $noDocentesFilas[$indiceFilaBase] : array());
            $totalHorasFila = isset($totalHorasPorRut[$rut]) ? $totalHorasPorRut[$rut] : (isset($totalHorasFilas[$indiceFilaBase]) ? $totalHorasFilas[$indiceFilaBase] : array());
            $turnosFila = isset($turnosPorRut[$rut]) ? $turnosPorRut[$rut] : (isset($turnosFilas[$indiceFilaBase]) ? $turnosFilas[$indiceFilaBase] : array());
            $remuneracionesFila = isset($remuneracionesPorRut[$rut]) ? $remuneracionesPorRut[$rut] : (isset($remuneracionesFilas[$indiceFilaBase]) ? $remuneracionesFilas[$indiceFilaBase] : array());

            $filaCargaUnificada = array_merge(
                array(
                    'fila_excel' => isset($filaBase['fila_excel']) ? (int)$filaBase['fila_excel'] : $filaInicio,
                    'rut' => $rut,
                    'nombre' => isset($filaBase['nombre']) ? (string)$filaBase['nombre'] : ''
                ),
                $clasificacionFila,
                $lectivasFila,
                $noLectivasFila,
                $htpFila,
                $noDocentesFila,
                $totalHorasFila,
                $turnosFila,
                $remuneracionesFila
            );

            if ($rut === '') {
                if (!filaCargaTieneDatosUtiles($filaCargaUnificada)) {
                    continue;
                }
                $filaCargaUnificada['es_provisorio_nn'] = true;
                $filaCargaUnificada['clave_carga'] = claveCargaProvisoria(isset($filaBase['fila_excel']) ? (int)$filaBase['fila_excel'] : ($filaInicio + $indiceFilaBase));
            }

            $filasCarga[] = $filaCargaUnificada;
        }
    }

    foreach ($filasCarga as $filaCarga) {
        if (!empty($filaCarga['rut'])) {
            $runsNormalizados[$filaCarga['rut']] = true;
        }
    }

    $funcionarios = array();
    $consultaFuncionarios = $db->consulta(
        "SELECT id_funcionario, run, nombre, ape_paterno, ape_materno, fnacimiento, id_nacionalidad, id_ecivil, id_sexo FROM funcionario"
    );

    while ($row = $db->fetch_array($consultaFuncionarios)) {
        $runNormalizado = normalizarRun((string)$row['run']);
        if ($runNormalizado !== '' && isset($runsNormalizados[$runNormalizado])) {
            $funcionarios[$runNormalizado] = $row;
        }
    }

    $idsFuncionario = array();
    foreach ($funcionarios as $funcionario) {
        $idsFuncionario[] = (int)$funcionario['id_funcionario'];
    }

    $docentesVigentesCarga = array();
    $funcionariosColegioActivo = array();
    if (!empty($idsFuncionario) && $idColegioActivo > 0) {
        $sqlFuncionariosColegioActivo = "
            SELECT DISTINCT fc.id_funcionario
            FROM funcionario_colegio fc
            WHERE fc.id_funcionario IN (" . implode(',', $idsFuncionario) . ")
              AND fc.id_colegio = " . (int)$idColegioActivo . "
        ";
        $consultaFuncionariosColegioActivo = $db->consulta($sqlFuncionariosColegioActivo);
        while ($row = $db->fetch_array($consultaFuncionariosColegioActivo)) {
            $funcionariosColegioActivo[(int)$row['id_funcionario']] = true;
        }

        $sqlDocentesVigentesCarga = "
            SELECT DISTINCT fc.id_funcionario
            FROM funcionario_colegio fc
            INNER JOIN funcionario_contrato fct
                ON fct.id_funcionario = fc.id_funcionario
               AND fct.id_colegio = fc.id_colegio
            WHERE fc.id_funcionario IN (" . implode(',', $idsFuncionario) . ")
              AND fc.id_colegio = " . (int)$idColegioActivo . "
              AND fct.id_ccosto = 2811
              AND (
                    LOWER(TRIM(fc.vigente)) = 'si'
                 OR TRIM(fc.vigente) = '1'
                 OR COALESCE(fc.es_provisorio, 0) = 1
              )
        ";
        $consultaDocentesVigentesCarga = $db->consulta($sqlDocentesVigentesCarga);
        while ($row = $db->fetch_array($consultaDocentesVigentesCarga)) {
            $docentesVigentesCarga[(int)$row['id_funcionario']] = true;
        }
    }

    $colegiosPorFuncionario = array();
    if (!empty($idsFuncionario)) {
        $sqlFc = "
            SELECT fc.id_funcionario, fc.id_colegio
            FROM funcionario_colegio fc
            INNER JOIN (
                SELECT id_funcionario, MAX(CASE WHEN UPPER(vigente) = 'SI' THEN 1 ELSE 0 END) AS prioridad_vigente
                FROM funcionario_colegio
                WHERE id_funcionario IN (" . implode(',', $idsFuncionario) . ")
                GROUP BY id_funcionario
            ) pick ON pick.id_funcionario = fc.id_funcionario
            WHERE fc.id_funcionario IN (" . implode(',', $idsFuncionario) . ")
              AND (
                    (pick.prioridad_vigente = 1 AND UPPER(fc.vigente) = 'SI')
                 OR (pick.prioridad_vigente = 0)
              )
            ORDER BY fc.id_funcionario ASC, fc.id_colegio ASC
        ";
        $consultaFc = $db->consulta($sqlFc);
        while ($row = $db->fetch_array($consultaFc)) {
            $idFuncionario = (int)$row['id_funcionario'];
            if (!isset($colegiosPorFuncionario[$idFuncionario])) {
                $colegiosPorFuncionario[$idFuncionario] = (int)$row['id_colegio'];
            }
        }
    }

    $idColegioSesion = $idColegioActivo;
    $colegioIds = array_values(array_unique(array_filter($colegiosPorFuncionario)));
    if ($idColegioSesion > 0) {
        $colegioIds[] = $idColegioSesion;
        $colegioIds = array_values(array_unique($colegioIds));
    }
    $colegios = array();
    if (!empty($colegioIds)) {
        $sqlColegios = "
            SELECT id_colegio, nom_colegio
            FROM colegio
            WHERE id_colegio IN (" . implode(',', $colegioIds) . ")
        ";
        $consultaColegios = $dbComun->consulta($sqlColegios);
        while ($row = $dbComun->fetch_array($consultaColegios)) {
            $colegios[(int)$row['id_colegio']] = (string)$row['nom_colegio'];
        }
    }

    $datosPersonales = array();
    $clasificacionProfesor = array();
    $horasLectivas = array();
    $horasNoLectivas = array();
    $horasTecnicoPedagogicas = array();
    $otrasNoDocentes = array();
    $totalHoras = array();
    $turnosLecturas = array();
    $remuneraciones = array();
    $faltantesIngresoDocente = array();
    $resumen = array(
        'filas_leidas' => count($filasCarga),
        'filas_con_run' => 0,
        'funcionarios_encontrados' => 0,
        'funcionarios_no_encontrados' => 0,
        'docentes_vigentes_en_carga' => 0,
        'faltan_ingresar' => 0,
    );

    foreach ($filasCarga as $filaCarga) {
        $fila = isset($filaCarga['fila_excel']) ? (int)$filaCarga['fila_excel'] : $filaInicio;
        $runNormalizado = isset($filaCarga['rut']) ? (string)$filaCarga['rut'] : '';
        $nombreExcel = isset($filaCarga['nombre']) ? trim((string)$filaCarga['nombre']) : '';

        if ($runNormalizado === '' && empty($filaCarga['es_provisorio_nn'])) {
            continue;
        }

        if ($runNormalizado !== '') {
            $resumen['filas_con_run']++;
        }
        $esProvisorioNn = !empty($filaCarga['es_provisorio_nn']);
        $claveCarga = isset($filaCarga['clave_carga']) ? (string)$filaCarga['clave_carga'] : '';
        $funcionario = (!$esProvisorioNn && isset($funcionarios[$runNormalizado])) ? $funcionarios[$runNormalizado] : null;

        if ($esProvisorioNn) {
            $nombreSeparadoExcel = separarNombreCompleto($nombreExcel !== '' ? $nombreExcel : 'DOCENTE NN');
            $resumen['funcionarios_encontrados']++;
            $idColegio = $idColegioSesion;
            $datosPersonales[] = array(
                'fila_excel' => $fila,
                'id' => 0,
                'id_colegio' => $idColegio,
                'rut' => '',
                'clave_carga' => $claveCarga !== '' ? $claveCarga : claveCargaProvisoria($fila),
                'nombre' => $nombreSeparadoExcel['nombre'],
                'apellido_paterno' => $nombreSeparadoExcel['apellido_paterno'],
                'apellido_materno' => $nombreSeparadoExcel['apellido_materno'],
                'fnacimiento' => '',
                'id_nacionalidad' => 19,
                'id_ecivil' => 0,
                'id_sexo' => 0,
                'colegio' => ($idColegio > 0 && isset($colegios[$idColegio])) ? $colegios[$idColegio] : '',
                'ano' => $anoActual,
                'estado' => 'Encontrado',
                'estado_bd' => 'Funcionario NN / Provisorio',
                'estado_insercion' => 'Pendiente crear NN y cargar datos',
                'nombre_excel' => $nombreExcel,
                'existe_funcionario_global' => false,
                'requiere_asociacion_colegio' => false,
                'es_provisorio_nn' => true,
                'tiene_registros_vigentes' => false
            );
            $idFuncionario = 0;
        } elseif ($funcionario === null) {
            $nombreSeparadoExcel = separarNombreCompleto($nombreExcel);
            $resumen['funcionarios_no_encontrados']++;
            $idColegio = $idColegioSesion;
            if (!isset($faltantesIngresoDocente[$runNormalizado])) {
                $faltantesIngresoDocente[$runNormalizado] = array(
                    'rut' => $runNormalizado,
                    'nombre' => $nombreExcel,
                    'motivo' => 'El RUN no existe en funcionario.'
                );
            }
            $datosPersonales[] = array(
                'fila_excel' => $fila,
                'id' => 0,
                'id_colegio' => $idColegio,
                'rut' => $runNormalizado,
                'nombre' => $nombreSeparadoExcel['nombre'],
                'apellido_paterno' => $nombreSeparadoExcel['apellido_paterno'],
                'apellido_materno' => $nombreSeparadoExcel['apellido_materno'],
                'fnacimiento' => '',
                'id_nacionalidad' => 0,
                'id_ecivil' => 0,
                'id_sexo' => 0,
                'colegio' => ($idColegio > 0 && isset($colegios[$idColegio])) ? $colegios[$idColegio] : '',
                'ano' => $anoActual,
                'estado' => 'No encontrado',
                'estado_bd' => 'Funcionario no existe',
                'estado_insercion' => 'Pendiente crear funcionario',
                'nombre_excel' => $nombreExcel,
                'existe_funcionario_global' => false,
                'requiere_asociacion_colegio' => false,
            );
            $idFuncionario = 0;
        } else {
            $idFuncionario = (int)$funcionario['id_funcionario'];
            $idColegio = $idColegioSesion > 0
                ? $idColegioSesion
                : (isset($colegiosPorFuncionario[$idFuncionario]) ? $colegiosPorFuncionario[$idFuncionario] : 0);

            if ($idColegioSesion > 0 && !isset($funcionariosColegioActivo[$idFuncionario])) {
                $resumen['funcionarios_no_encontrados']++;
                if (!isset($faltantesIngresoDocente[$runNormalizado])) {
                    $faltantesIngresoDocente[$runNormalizado] = array(
                        'rut' => $runNormalizado,
                        'nombre' => $nombreExcel !== '' ? $nombreExcel : trim((string)$funcionario['nombre'] . ' ' . (string)$funcionario['ape_paterno'] . ' ' . (string)$funcionario['ape_materno']),
                        'motivo' => 'El funcionario existe, pero no esta asociado al colegio activo.'
                    );
                }
                $datosPersonales[] = array(
                    'fila_excel' => $fila,
                    'id' => $idFuncionario,
                    'id_colegio' => $idColegio,
                    'rut' => $runNormalizado,
                    'nombre' => (string)$funcionario['nombre'],
                    'apellido_paterno' => (string)$funcionario['ape_paterno'],
                    'apellido_materno' => (string)$funcionario['ape_materno'],
                    'fnacimiento' => (string)$funcionario['fnacimiento'],
                    'id_nacionalidad' => (int)$funcionario['id_nacionalidad'],
                    'id_ecivil' => (int)$funcionario['id_ecivil'],
                    'id_sexo' => (int)$funcionario['id_sexo'],
                    'colegio' => ($idColegio > 0 && isset($colegios[$idColegio])) ? $colegios[$idColegio] : '',
                    'ano' => $anoActual,
                    'estado' => 'No encontrado',
                    'estado_bd' => 'Funcionario existe en otro colegio',
                    'estado_insercion' => 'Pendiente asociar al colegio',
                    'nombre_excel' => $nombreExcel,
                    'existe_funcionario_global' => true,
                    'requiere_asociacion_colegio' => true,
                );
            } else {
                $resumen['funcionarios_encontrados']++;
                if ($idColegioSesion > 0 && isset($docentesVigentesCarga[$idFuncionario])) {
                    $resumen['docentes_vigentes_en_carga']++;
                } else {
                    if (!isset($faltantesIngresoDocente[$runNormalizado])) {
                        $faltantesIngresoDocente[$runNormalizado] = array(
                            'rut' => $runNormalizado,
                            'nombre' => $nombreExcel !== '' ? $nombreExcel : trim((string)$funcionario['nombre'] . ' ' . (string)$funcionario['ape_paterno'] . ' ' . (string)$funcionario['ape_materno']),
                            'motivo' => 'No figura como docente vigente del colegio activo.'
                        );
                    }
                }
                $tieneCargaBase = existeClasificacionDocente($db, $idFuncionario, $idColegio);

                $datosPersonales[] = array(
                    'fila_excel' => $fila,
                    'id' => $idFuncionario,
                    'id_colegio' => $idColegio,
                    'rut' => $runNormalizado,
                    'nombre' => (string)$funcionario['nombre'],
                    'apellido_paterno' => (string)$funcionario['ape_paterno'],
                    'apellido_materno' => (string)$funcionario['ape_materno'],
                    'fnacimiento' => (string)$funcionario['fnacimiento'],
                    'id_nacionalidad' => (int)$funcionario['id_nacionalidad'],
                    'id_ecivil' => (int)$funcionario['id_ecivil'],
                    'id_sexo' => (int)$funcionario['id_sexo'],
                    'colegio' => ($idColegio > 0 && isset($colegios[$idColegio])) ? $colegios[$idColegio] : '',
                    'ano' => $anoActual,
                    'estado' => 'Encontrado',
                    'estado_bd' => $tieneCargaBase ? 'Ya existe en BD' : 'No existe en BD',
                    'estado_insercion' => 'Pendiente',
                    'nombre_excel' => $nombreExcel,
                    'existe_funcionario_global' => true,
                    'requiere_asociacion_colegio' => false,
                );
            }
        }

        $clasificacionProfesor[] = array(
            'fila_excel' => $fila,
            'id_funcionario' => $idFuncionario,
            'id_colegio' => $idColegio,
            'rut' => $runNormalizado,
            'clave_carga' => $claveCarga,
            'es_provisorio_nn' => $esProvisorioNn,
            'asignatura_1' => isset($filaCarga['asignatura_1']) ? trim((string)$filaCarga['asignatura_1']) : '',
            'asignatura_2' => isset($filaCarga['asignatura_2']) ? trim((string)$filaCarga['asignatura_2']) : '',
            'asignatura_3' => isset($filaCarga['asignatura_3']) ? trim((string)$filaCarga['asignatura_3']) : '',
            'electivo_depto' => isset($filaCarga['electivo_depto']) ? trim((string)$filaCarga['electivo_depto']) : '',
            'prof_jefe' => isset($filaCarga['prof_jefe']) ? trim((string)$filaCarga['prof_jefe']) : '',
            'jefe_depto' => isset($filaCarga['jefe_depto']) ? trim((string)$filaCarga['jefe_depto']) : '',
            'coordinador' => isset($filaCarga['coordinador']) ? trim((string)$filaCarga['coordinador']) : '',
            'tipo_coordinador' => isset($filaCarga['tipo_coordinador']) ? trim((string)$filaCarga['tipo_coordinador']) : '',
            'ciclo' => isset($filaCarga['ciclo']) ? trim((string)$filaCarga['ciclo']) : '',
            'horas_totales' => isset($filaCarga['horas_totales']) ? trim((string)$filaCarga['horas_totales']) : '',
        );

        $horasLectivas[] = array(
            'fila_excel' => $fila,
            'id_funcionario' => $idFuncionario,
            'id_colegio' => $idColegio,
            'rut' => $runNormalizado,
            'clave_carga' => $claveCarga,
            'es_provisorio_nn' => $esProvisorioNn,
            'hl_asig1' => valorNumericoFilaCarga($filaCarga, 'hl_asig1'),
            'hl_asig2' => valorNumericoFilaCarga($filaCarga, 'hl_asig2'),
            'hl_asig3' => valorNumericoFilaCarga($filaCarga, 'hl_asig3'),
            'hl_electivos' => valorNumericoFilaCarga($filaCarga, 'hl_electivos'),
            'hl_acompa_coteacher' => valorNumericoFilaCarga($filaCarga, 'hl_acompa_coteacher'),
            'turno_lectura' => valorNumericoFilaCarga($filaCarga, 'turno_lectura'),
            // Hora Form. / Asamblea se ignora desde Excel y se recalcula desde calculo_asamblea.
            'hl_formacion_asamblea' => '',
            'total_horas_lectivas' => '',
        );

        $horasNoLectivas[] = array(
            'fila_excel' => $fila,
            'id_funcionario' => $idFuncionario,
            'id_colegio' => $idColegio,
            'rut' => $runNormalizado,
            'clave_carga' => $claveCarga,
            'es_provisorio_nn' => $esProvisorioNn,
            // Columnas calculadas: se excluyen del mapeo de importación y se recalculan al finalizar.
            'planificacion' => '',
            'jefatura_curso' => '',
            'tutoria' => '',
            'perfeccionamiento_martes'      => valorNumericoFilaCarga($filaCarga, 'perfeccionamiento_martes'),
            'academia'                      => valorNumericoFilaCarga($filaCarga, 'academia'),
            'extraprogramaticas'            => valorNumericoFilaCarga($filaCarga, 'extraprogramaticas'),
            'laboratorio'                   => valorNumericoFilaCarga($filaCarga, 'laboratorio'),
            'encargado_epc'                 => valorNumericoFilaCarga($filaCarga, 'encargado_epc'),
            'turno_almuerzo'                => valorNumericoFilaCarga($filaCarga, 'turno_almuerzo'),
            'turno_patio'                   => valorNumericoFilaCarga($filaCarga, 'turno_patio'),
            'entrada_salida'                => valorNumericoFilaCarga($filaCarga, 'entrada_salida'),
            'otras_hnl'                     => valorNumericoFilaCarga($filaCarga, 'otras_hnl'),
            'descripcion_otras_hnl'         => isset($filaCarga['descripcion_otras_hnl']) ? trim((string)$filaCarga['descripcion_otras_hnl']) : '',
            'total_horas_no_lectivas'       => '',
        );

        $coordinacionHtp = valorNumericoFilaCarga($filaCarga, 'coordinacion');
        $jefeDeptoHtp = valorNumericoFilaCarga($filaCarga, 'jefe_depto_htp');
        $encargadoUtpHtp = valorNumericoFilaCarga($filaCarga, 'encargado_utp');
        $otrasHorasHtp = valorNumericoFilaCarga($filaCarga, 'otras_horas_tecnico_pedagogicas');
        $totalHorasHtp = valorNumericoFilaCarga($filaCarga, 'total_horas_tecnico_pedagogicas');
        $descripcionHtp = isset($filaCarga['descripcion']) ? trim((string)$filaCarga['descripcion']) : '';

        $horasTecnicoPedagogicas[] = array(
            'fila_excel' => $fila,
            'id_funcionario' => $idFuncionario,
            'id_colegio' => $idColegio,
            'rut' => $runNormalizado,
            'clave_carga' => $claveCarga,
            'es_provisorio_nn' => $esProvisorioNn,
            'coordinacion' => $coordinacionHtp,
            'jefe_depto' => $jefeDeptoHtp,
            'encargado_utp' => $encargadoUtpHtp,
            'otras_horas_tecnico_pedagogicas' => $otrasHorasHtp,
            'descripcion' => $descripcionHtp,
            'total_horas_tecnico_pedagogicas' => $totalHorasHtp,
        );

        $otrasNoDocentes[] = array(
            'fila_excel' => $fila,
            'id_funcionario' => $idFuncionario,
            'id_colegio' => $idColegio,
            'rut' => $runNormalizado,
            'clave_carga' => $claveCarga,
            'es_provisorio_nn' => $esProvisorioNn,
            'otras_no_docentes' => valorNumericoFilaCarga($filaCarga, 'otras_no_docentes'),
            'descripcion_horas_no_docentes' => isset($filaCarga['descripcion_horas_no_docentes']) ? trim((string)$filaCarga['descripcion_horas_no_docentes']) : '',
            'total_horas_no_docentes' => valorNumericoFilaCarga($filaCarga, 'total_horas_no_docentes'),
        );

        $totalHoras[] = array(
            'fila_excel' => $fila,
            'id_funcionario' => $idFuncionario,
            'id_colegio' => $idColegio,
            'rut' => $runNormalizado,
            'clave_carga' => $claveCarga,
            'es_provisorio_nn' => $esProvisorioNn,
            'total_horas_distribuidas' => valorNumericoFilaCarga($filaCarga, 'total_horas_distribuidas'),
            'diferencia' => valorNumericoFilaCarga($filaCarga, 'diferencia'),
        );

        $turnosLecturas[] = array(
            'fila_excel' => $fila,
            'id_funcionario' => $idFuncionario,
            'id_colegio' => $idColegio,
            'rut' => $runNormalizado,
            'clave_carga' => $claveCarga,
            'es_provisorio_nn' => $esProvisorioNn,
            'jornada_cronologica' => valorNumericoFilaCarga($filaCarga, 'jornada_cronologica'),
            'hl_cronologica' => valorNumericoFilaCarga($filaCarga, 'hl_cronologica'),
            'htp_cronologica' => valorNumericoFilaCarga($filaCarga, 'htp_cronologica'),
            'otras_no_doc_cronologica' => valorNumericoFilaCarga($filaCarga, 'otras_no_doc_cronologica'),
            'hnl_cronologica' => valorNumericoFilaCarga($filaCarga, 'hnl_cronologica'),
            'hl_ht_pct' => valorNumericoFilaCarga($filaCarga, 'hl_ht_pct'),
            'hnl_ht_pct' => valorNumericoFilaCarga($filaCarga, 'hnl_ht_pct'),
            'hl_ht' => valorNumericoFilaCarga($filaCarga, 'hl_ht_pct'),
            'hnl_ht' => valorNumericoFilaCarga($filaCarga, 'hnl_ht_pct'),
        );

        $remuneraciones[] = array(
            'fila_excel' => $fila,
            'id_funcionario' => $idFuncionario,
            'id_colegio' => $idColegio,
            'rut' => $runNormalizado,
            'clave_carga' => $claveCarga,
            'es_provisorio_nn' => $esProvisorioNn,
            'sueldo_base' => valorNumericoFilaCarga($filaCarga, 'sueldo_base'),
            'valor_hora' => valorNumericoFilaCarga($filaCarga, 'valor_hora'),
        );
    }

    recalcularCamposCalculadosCarga($clasificacionProfesor, $horasLectivas, $horasNoLectivas, $db, $anoActual);

    $meta = array(
        'ano' => $anoActual,
        'id_colegio' => $idColegioActivo,
        'puede_guardar' => (!empty($datosPersonales) && (int)$resumen['funcionarios_no_encontrados'] === 0),
        'secciones_disponibles' => array(
            'clasificacion_profesor' => !empty($clasificacionProfesor),
            'horas_lectivas' => !empty($horasLectivas),
            'horas_no_lectivas' => !empty($horasNoLectivas),
            'horas_tecnico_pedagogicas' => !empty($horasTecnicoPedagogicas),
            'otras_no_docentes' => !empty($otrasNoDocentes),
            'total_horas' => !empty($totalHoras),
            'turnos_lecturas_horas_lectivas' => !empty($turnosLecturas),
            'remuneraciones' => !empty($remuneraciones),
        ),
    );

    $idsFuncionarioCarga = array();
    $idsColegioCarga = array();
    foreach ($datosPersonales as $filaDatos) {
        $idFuncionarioFila = isset($filaDatos['id']) ? (int)$filaDatos['id'] : 0;
        $idColegioFila = isset($filaDatos['id_colegio']) ? (int)$filaDatos['id_colegio'] : 0;

        if ($idFuncionarioFila > 0) {
            $idsFuncionarioCarga[] = $idFuncionarioFila;
        }
        if ($idColegioFila > 0) {
            $idsColegioCarga[] = $idColegioFila;
        }
    }

    $idsFuncionarioCarga = array_values(array_unique($idsFuncionarioCarga));
    $idsColegioCarga = array_values(array_unique($idsColegioCarga));

    $mapaClasificacionExistente = obtenerMapaClasificacionExistente($db, $idsFuncionarioCarga, $idsColegioCarga, $anoActual);
    $mapaHorasLectivasExistente = obtenerMapaHorasLectivasExistente($db, $idsFuncionarioCarga, $idsColegioCarga, $anoActual);
    $mapaHorasNoLectivasExistente = obtenerMapaHorasNoLectivasExistente($db, $idsFuncionarioCarga, $idsColegioCarga, $anoActual);
    $mapaHorasTecnicoPedagogicasExistente = obtenerMapaHorasTecnicoPedagogicasExistente($db, $idsFuncionarioCarga, $idsColegioCarga, $anoActual);
    $mapaOtrasNoDocentesExistente = obtenerMapaOtrasNoDocentesExistente($db, $idsFuncionarioCarga, $idsColegioCarga, $anoActual);
    $mapaResumenDistribucionExistente = obtenerMapaResumenDistribucionExistente($db, $idsFuncionarioCarga, $idsColegioCarga, $anoActual);

    $clasificacionProfesor = enriquecerFilasConExistencia(
        $clasificacionProfesor,
        $mapaClasificacionExistente,
        array(
            array('label' => 'Asig. Depto 1', 'excel' => 'asignatura_1'),
            array('label' => 'Asig. Depto 2', 'excel' => 'asignatura_2'),
            array('label' => 'Asig. Depto 3', 'excel' => 'asignatura_3'),
            array('label' => 'Electivo (Depto)', 'excel' => 'electivo_depto'),
            array('label' => 'Profesor Jefe (x)', 'excel' => 'prof_jefe', 'ignore_case' => true),
            array('label' => 'Jefe Depto. (x)', 'excel' => 'jefe_depto', 'ignore_case' => true),
            array('label' => 'Coordinador (x)', 'excel' => 'coordinador', 'ignore_case' => true),
            array('label' => 'Tipo Coordinador', 'excel' => 'tipo_coordinador'),
            array('label' => 'Ciclo', 'excel' => 'ciclo'),
            array('label' => 'Horas Totales', 'excel' => 'horas_totales', 'compare_as_number' => true)
        ),
        'Comparación clasificación docente',
        false
    );

    $horasLectivas = enriquecerFilasConExistencia(
        $horasLectivas,
        $mapaHorasLectivasExistente,
        array(
            array('label' => 'Horas Lectivas Asignatura 1', 'excel' => 'hl_asig1', 'compare_as_number' => true),
            array('label' => 'Horas Lectivas Asignatura 2', 'excel' => 'hl_asig2', 'compare_as_number' => true),
            array('label' => 'Horas Lectivas Asignatura 3', 'excel' => 'hl_asig3', 'compare_as_number' => true),
            array('label' => 'Horas Lectivas Electivos', 'excel' => 'hl_electivos', 'compare_as_number' => true),
            // Reordenamiento visual: primero la columna calculada, luego la importable.
            array('label' => 'Hora Form. / Asamblea', 'excel' => 'hl_formacion_asamblea', 'compare_as_number' => true),
            array('label' => 'Horas Acompa / Co-teacher', 'excel' => 'hl_acompa_coteacher', 'compare_as_number' => true),
            array('label' => 'Turno de lectura', 'excel' => 'turno_lectura', 'compare_as_number' => true)
        ),
        'Comparación horas lectivas'
    );

    $horasNoLectivas = enriquecerFilasConExistencia(
        $horasNoLectivas,
        $mapaHorasNoLectivasExistente,
        array(
            array('label' => 'Perfecc. - Martes', 'excel' => 'perfeccionamiento_martes', 'compare_as_number' => true),
            array('label' => 'Academia', 'excel' => 'academia', 'compare_as_number' => true),
            array('label' => 'Extraprog.', 'excel' => 'extraprogramaticas', 'compare_as_number' => true),
            array('label' => 'Laboratorio', 'excel' => 'laboratorio', 'compare_as_number' => true),
            array('label' => 'Encargado(a) EPC', 'excel' => 'encargado_epc', 'compare_as_number' => true),
            array('label' => 'Turno de almuerzo', 'excel' => 'turno_almuerzo', 'compare_as_number' => true),
            array('label' => 'Turno de patio', 'excel' => 'turno_patio', 'compare_as_number' => true),
            array('label' => 'T. entrada - salida', 'excel' => 'entrada_salida', 'compare_as_number' => true),
            array('label' => 'Otras HNL', 'excel' => 'otras_hnl', 'compare_as_number' => true),
            array('label' => 'Descripción de otras HNL', 'excel' => 'descripcion_otras_hnl')
        ),
        'Comparación horas no lectivas'
    );

    $horasTecnicoPedagogicas = enriquecerFilasConExistencia(
        $horasTecnicoPedagogicas,
        $mapaHorasTecnicoPedagogicasExistente,
        array(
            array('label' => 'Coordinación', 'excel' => 'coordinacion', 'compare_as_number' => true),
            array('label' => 'J. Depto.', 'excel' => 'jefe_depto', 'compare_as_number' => true),
            array('label' => 'Encargado UTP', 'excel' => 'encargado_utp', 'compare_as_number' => true),
            array('label' => 'Otras Horas Técnico Pedagógicas', 'excel' => 'otras_horas_tecnico_pedagogicas', 'compare_as_number' => true),
            array('label' => 'Descripción', 'excel' => 'descripcion')
        ),
        'Comparación horas técnico pedagógicas'
    );

    $otrasNoDocentes = enriquecerFilasConExistencia(
        $otrasNoDocentes,
        $mapaOtrasNoDocentesExistente,
        array(
            array('label' => 'Otras No Docentes', 'excel' => 'otras_no_docentes', 'compare_as_number' => true),
            array('label' => 'Descripción horas no docentes', 'excel' => 'descripcion_horas_no_docentes')
        ),
        'Comparación otras no docentes'
    );

    foreach ($datosPersonales as &$filaDatosPersonales) {
        $idFuncionarioFila = isset($filaDatosPersonales['id']) ? (int)$filaDatosPersonales['id'] : 0;
        $idColegioFila = isset($filaDatosPersonales['id_colegio']) ? (int)$filaDatosPersonales['id_colegio'] : 0;
        $claveConAno = claveRegistroTabla($idFuncionarioFila, $idColegioFila, $anoActual);
        $claveSinAno = claveRegistroTabla($idFuncionarioFila, $idColegioFila, 0);

        $tieneClasificacion = isset($mapaClasificacionExistente[$claveSinAno]);
        $tieneHorasLectivas = isset($mapaHorasLectivasExistente[$claveConAno]);
        $tieneHorasNoLectivas = isset($mapaHorasNoLectivasExistente[$claveConAno]);
        $tieneHorasTP = isset($mapaHorasTecnicoPedagogicasExistente[$claveConAno]);
        $tieneHorasNoDoc = isset($mapaOtrasNoDocentesExistente[$claveConAno]);
        $tieneResumenDistribucion = isset($mapaResumenDistribucionExistente[$claveConAno]);

        $tieneRegistrosVigentes = (
            ($idFuncionarioFila > 0 && $idColegioFila > 0) && (
                $tieneClasificacion ||
                $tieneHorasLectivas ||
                $tieneHorasNoLectivas ||
                $tieneHorasTP ||
                $tieneHorasNoDoc ||
                $tieneResumenDistribucion
            )
        );

        $filaDatosPersonales['tiene_registros_vigentes'] = $tieneRegistrosVigentes;
        $filaDatosPersonales['tiene_clasificacion_docente'] = $tieneClasificacion;
        $filaDatosPersonales['tiene_horas_lectivas_docente'] = $tieneHorasLectivas;
        $filaDatosPersonales['tiene_horas_no_lectivas_docente'] = $tieneHorasNoLectivas;
        $filaDatosPersonales['tiene_horas_tecnico_pedagogicas_docente'] = $tieneHorasTP;
        $filaDatosPersonales['tiene_horas_no_docentes_docente'] = $tieneHorasNoDoc;
        $filaDatosPersonales['tiene_resumen_distribucion_docente'] = $tieneResumenDistribucion;
    }
    unset($filaDatosPersonales);

    $faltantesIngresoDocente = array_values($faltantesIngresoDocente);
    $resumen['faltan_ingresar'] = count($faltantesIngresoDocente);

    $payload = array(
        'preview' => $preview,
        'datos_personales' => $datosPersonales,
        'clasificacion_profesor' => $clasificacionProfesor,
        'horas_lectivas' => $horasLectivas,
        'horas_no_lectivas' => $horasNoLectivas,
        'horas_tecnico_pedagogicas' => $horasTecnicoPedagogicas,
        'otras_no_docentes' => $otrasNoDocentes,
        'total_horas' => $totalHoras,
        'turnos_lecturas_horas_lectivas' => $turnosLecturas,
        'remuneraciones' => $remuneraciones,
        'faltantes_ingreso_docente' => $faltantesIngresoDocente,
        'meta' => $meta,
        'resumen' => $resumen,
    );

    $_SESSION['carga_masiva_presupuesto'] = $payload;

    responderJson($payload);
} catch (Exception $e) {
    responderJson(array('error' => 'No se pudo leer el Excel: ' . $e->getMessage()), 500);
}

