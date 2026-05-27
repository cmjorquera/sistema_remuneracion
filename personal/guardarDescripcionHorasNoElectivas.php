<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

require("../class/mysql.php");
require('../class/funciones.php');
require('../class/persona.php');


ini_set('display_errors', 0);
error_reporting(E_ALL);
try {
    if (empty($_SESSION['bd'])) {
        throw new Exception('Sesión sin base de datos activa.');
    }

    $db = new MySQL("personal", "", "");
    if (!$db) {
        throw new Exception('No fue posible conectar a la base de datos.');
    }

    // --- Parámetros mínimos ---
    $id_funcionario = isset($_POST['id_funcionario']) ? (int)$_POST['id_funcionario'] : 0;
    if ($id_funcionario === 0) {
        throw new Exception('id_funcionario es requerido.');
    }

    $descripcion = isset($_POST['descripcion']) ? trim((string)$_POST['descripcion']) : '';
    if (strlen($descripcion) > 2000) {
        $descripcion = substr($descripcion, 0, 2000);
    }

    // --- ¿Existe ya la fila para ese id_funcionario? ---
    $rs = $db->consulta("
        SELECT 1
          FROM horas_no_lectivas_docente
         WHERE id_funcionario = {$id_funcionario}
         LIMIT 1
    ");
    if ($rs === false) {
        throw new Exception(method_exists($db,'error') ? $db->error() : 'Error SQL (SELECT)');
    }

    if ($db->num_rows($rs) > 0) {
        // UPDATE solo esa columna
        $ok = $db->consulta("
            UPDATE horas_no_lectivas_docente
               SET descripcion_otras = '{$descripcion}', updated_at = NOW()
             WHERE id_funcionario = {$id_funcionario}
             LIMIT 1
        ");
        if (!$ok) {
            throw new Exception(method_exists($db,'error') ? $db->error() : 'Error SQL (UPDATE)');
        }
    } else {
        // INSERT mínimo
        $ok = $db->consulta("
            INSERT INTO horas_no_lectivas_docente
                (id_funcionario, descripcion_otras, created_at, updated_at)
            VALUES
                ({$id_funcionario}, '{$descripcion}', NOW(), NOW())
        ");
        if (!$ok) {
            throw new Exception(method_exists($db,'error') ? $db->error() : 'Error SQL (INSERT)');
        }
    }

    echo json_encode(['status' => 'ok']);
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'msg' => $e->getMessage()]);
}
