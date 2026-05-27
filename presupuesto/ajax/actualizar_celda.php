<?php
// actualizar_celda.php
header('Content-Type: application/json; charset=UTF-8');

session_start();
require_once __DIR__ . '/../../class/mysql.php';

$db = new MySQL("personal", "", "");

// -------- Entrada básica --------
$id      = isset($_POST['id'])      ? (int)$_POST['id']      : 0; // id_funcionario
$table   = isset($_POST['table'])   ? trim($_POST['table'])  : '';
$field   = isset($_POST['field'])   ? trim($_POST['field'])  : '';
$value   = isset($_POST['value'])   ? $_POST['value']        : null;
$colegio = isset($_POST['colegio']) ? (int)$_POST['colegio'] : 0;

// Año: usa el que viene del front si existe; si no, año actual
$ano = isset($_POST['ano']) ? (int)$_POST['ano'] : (int)date('Y');

if (!$id || !$table || !$field) {
    echo json_encode(['ok' => false, 'error' => 'Parámetros incompletos']);
    exit;
}

// -------- Solo trabajamos con esta tabla --------
if ($table !== 'clasificacion_docente') {
    echo json_encode(['ok' => false, 'error' => 'Tabla no permitida']);
    exit;
}

// Campos permitidos y su tipo lógico (según tu tabla real)
$ALLOWED_FIELDS = [
    // Asignaturas y electivo (id de departamento)
    'asignatura_1'        => 'int',
    'asignatura_2'        => 'int',
    'asignatura_3'        => 'int',
    'electivo_depto'      => 'int',

    // SI/NO -> 1/2
    'prof_jefe'           => 'bin12', // 1=SI, 2=NO
    'jefe_departamento'   => 'bin12', // 1=SI, 2=NO
    'coordinador'         => 'bin12', // 1=SI, 2=NO

    // Selects por id
    'id_tipo_coordinador' => 'int',
    'id_nivel_educativo'  => 'int',

    // Horas totales
    'horas_total'         => 'float',
];

if (!isset($ALLOWED_FIELDS[$field])) {
    echo json_encode(['ok' => false, 'error' => 'Campo no permitido']);
    exit;
}

$type   = $ALLOWED_FIELDS[$field];
$rawVal = $value;
$valSQL = 'NULL';
$value  = null;

// -------- Normalizar según tipo --------
switch ($type) {

    // 1=SI, 2=NO (solo para prof_jefe / jefe_departamento / coordinador)
    case 'bin12': {
        $v = trim((string)$rawVal);

        // Solo "1" es SI; todo lo demás -> NO (2)
        if ($v === '1') {
            $value  = 1;
            $valSQL = 1;
        } else {
            $value  = 2;
            $valSQL = 2;
        }
        break;
    }

    case 'int': {
        $v = trim((string)$rawVal);
        if ($v === '' || $v === '0') {
            $value  = null;
            $valSQL = 'NULL';
        } else {
            $value  = (int)$v;
            $valSQL = (string)$value;
        }
        break;
    }

    case 'float': {
        $v = trim((string)$rawVal);
        if ($v === '') {
            $value  = null;
            $valSQL = 'NULL';
        } else {
            $v      = str_replace(',', '.', $v);
            $value  = (float)$v;
            $valSQL = str_replace(',', '.', (string)$value);
        }
        break;
    }

    default:
        echo json_encode(['ok' => false, 'error' => 'Tipo de campo no soportado']);
        exit;
}

// -------- UPDATE --------
$fieldEsc = '`' . $field . '`';

$sql = "
    UPDATE clasificacion_docente
       SET $fieldEsc = $valSQL
     WHERE id_funcionario = $id
       AND id_colegio     = $colegio
       AND ano            = $ano
     LIMIT 1
";

// Si necesitas depurar, descomenta:
// echo "DEBUG SQL: $sql\n"; die();

if (!$db->consulta($sql)) {
    echo json_encode(['ok' => false, 'error' => 'No se pudo actualizar el registro', 'sql' => $sql]);
    exit;
}

// -------- Armamos el label para que el JS sepa qué mostrar --------
$label = '';

// 1) SI/NO para prof_jefe / jefe_departamento / coordinador
if (in_array($field, ['prof_jefe','jefe_departamento','coordinador'], true)) {
    $label = ((int)$value === 1) ? 'SI' : 'NO';
}

// 2) Asignaturas / electivo -> nombre corto desde departamentos
if (in_array($field, ['asignatura_1','asignatura_2','asignatura_3','electivo_depto'], true)) {
    $idDepto = (int)$value;
    if ($idDepto > 0) {
        $rs = $db->consulta("SELECT nombre_corto FROM departamentos WHERE id = $idDepto LIMIT 1");
        if ($rs) {
            $r = $db->fetch_array($rs);
            $label = ($r && isset($r['nombre_corto'])) ? $r['nombre_corto'] : '';
        } else {
            // si falla la tabla o consulta, no rompemos
            $label = (string)$idDepto;
        }
    } else {
        $label = '';
    }
}

// 3) Tipo coordinador -> nombre desde tipo_coordinador
if ($field === 'id_tipo_coordinador') {
    $idTC = (int)$value;
    if ($idTC > 0) {
        $rs = $db->consulta("SELECT nombre FROM tipo_coordinador WHERE id = $idTC LIMIT 1");
        if ($rs) {
            $r = $db->fetch_array($rs);
            $label = ($r && isset($r['nombre'])) ? $r['nombre'] : (string)$idTC;
        } else {
            $label = (string)$idTC;
        }
    } else {
        $label = '';
    }
}

// 4) Ciclo -> nombre desde nivel_educativo
if ($field === 'id_nivel_educativo') {
    $idNE = (int)$value;
    if ($idNE > 0) {
        $rs = $db->consulta("SELECT nom_nivel_educativo FROM nivel_educativo WHERE id_nivel_educativo = $idNE LIMIT 1");
        if ($rs) {
            $r = $db->fetch_array($rs);
            $label = ($r && isset($r['nom_nivel_educativo'])) ? $r['nom_nivel_educativo'] : (string)$idNE;
        } else {
            $label = (string)$idNE;
        }
    } else {
        $label = '';
    }
}

// 5) horas_total
if ($field === 'horas_total') {
    $label = ($value === null) ? '' : number_format((float)$value, 2, ',', '.');
}

echo json_encode([
    'ok'    => true,
    'label' => $label,
    'field' => $field,
    'value' => $value
]);
