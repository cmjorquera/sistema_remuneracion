<?php
session_start();

if (!isset($_SESSION['id_usuario'])) {
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode(['ok' => false, 'mensaje' => 'Sesión no iniciada.']);
    exit;
}

require_once '../class/mysql.php';

header('Content-Type: application/json; charset=utf-8');

function json_out(bool $ok, string $msg, array $extra = []): void {
    $resp = ['ok' => $ok, 'mensaje' => $msg];
    foreach ($extra as $k => $v) $resp[$k] = $v;
    echo json_encode($resp, JSON_UNESCAPED_UNICODE);
    exit;
}

function norm_grupo(string $g): string {
    $g = trim($g);
    if ($g === '') return '';
    return strtoupper(preg_replace('/[^A-Z0-9\-_]/i', '_', $g));
}

$raw = file_get_contents('php://input');
if (!$raw) json_out(false, 'No se recibió body (JSON).');

$payload = json_decode($raw, true);
if (!is_array($payload)) json_out(false, 'JSON inválido.');
if (!isset($payload['data']) || !is_array($payload['data'])) json_out(false, 'Formato inválido: falta data[].');

$data = $payload['data'];
if (count($data) === 0) json_out(false, 'No hay filas para guardar.');

try {
    $db = new MySQL('personal', '', '');
    $db->consulta("SET NAMES 'utf8mb4'");
    $ins = 0; $upd = 0; $err = 0; $errores = [];

    for ($i = 0; $i < count($data); $i++) {
        $row = $data[$i];
        if (!is_array($row)) continue;
        $id          = isset($row['id'])          ? (int)$row['id']                     : 0;
        $nombre      = isset($row['nombre'])      ? trim((string)$row['nombre'])        : '';
        $titulo      = isset($row['titulo'])      ? trim((string)$row['titulo'])        : '';
        $descripcion = isset($row['descripcion']) ? trim((string)$row['descripcion'])   : '';
        $orden       = isset($row['orden'])       ? (int)$row['orden']                  : 1;
        $grupo       = isset($row['grupo'])       ? norm_grupo((string)$row['grupo'])   : '';
        if ($nombre === '') { $err++; $errores[] = 'Fila #' . ($i + 1) . ': nombre vacío.'; continue; }
        if ($orden <= 0) $orden = 1;
        $nombre_e      = $db->escape($nombre);
        $titulo_e      = $db->escape($titulo);
        $descripcion_e = $db->escape($descripcion);
        $grupo_e       = $db->escape($grupo);
        $grupo_sql     = $grupo === '' ? 'NULL' : "'$grupo_e'";
        if ($id <= 0) {
            $r = $db->consulta("INSERT INTO cabeceras_distribucion (nombre, titulo, descripcion, orden, grupo) VALUES ('$nombre_e', '$titulo_e', '$descripcion_e', $orden, $grupo_sql)");
            if ($r) { $ins++; } else { $err++; $errores[] = 'Insert falló en fila #' . ($i + 1) . '.'; }
        } else {
            $r = $db->consulta("UPDATE cabeceras_distribucion SET nombre='$nombre_e', titulo='$titulo_e', descripcion='$descripcion_e', orden=$orden, grupo=$grupo_sql WHERE id=$id LIMIT 1");
            if ($r) { $upd++; } else { $err++; $errores[] = "Update falló en id=$id."; }
        }
    }
    $db->LimpiarConsulta();
    $msg = "Guardado: $ins insertados, $upd actualizados.";
    if ($err > 0) $msg .= " Con $err error(es).";
    json_out(true, $msg, ['insertados' => $ins, 'actualizados' => $upd, 'errores' => $errores]);
} catch (\Throwable $e) {
    json_out(false, 'Error servidor: ' . $e->getMessage());
}
