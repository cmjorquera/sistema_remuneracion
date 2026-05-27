<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

require("../class/mysql.php");
require('../class/funciones.php');
require('../class/persona.php');

try {
    if (empty($_SESSION['bd'])) {
        throw new Exception('Sesión sin base de datos activa.');
    }

    $db = new MySQL("personal", "", "");
    if (!$db) {
        throw new Exception('No fue posible conectar a la base de datos.');
    }

    // -------- Parámetros --------
    $id_funcionario = isset($_POST['id_funcionario']) ? (int)$_POST['id_funcionario'] : 0;
    $descripcion    = isset($_POST['descripcion']) ? trim((string)$_POST['descripcion']) : '';

    if ($id_funcionario === 0) {
        throw new Exception('Falta id_funcionario.');
    }
    if ($descripcion === '') {
        throw new Exception('La descripción no puede estar vacía.');
    }
    if (strlen($descripcion) > 2000) {
        $descripcion = substr($descripcion, 0, 2000);
    }

    // NOTA: Asumimos que el resto de columnas aceptan NULL o tienen default.
    // Si no es así, ajusta el INSERT para incluir id_colegio/ano u otros campos requeridos.

    // ¿Existe registro para ese funcionario?
    $existe = false;
    $rs = $db->consulta("SELECT id_funcionario FROM horas_tecnico_pedagogicas_docente WHERE id_funcionario = {$id_funcionario} LIMIT 1");
    if ($rs && $db->num_rows($rs) === 1) { $existe = true; }
    if (method_exists($db,'LimpiarConsulta')) { $db->LimpiarConsulta(); }

    if ($existe) {
        $sql = "
            UPDATE horas_tecnico_pedagogicas_docente
            SET descripcion_otras = '{$descripcion}', updated_at = NOW()
            WHERE id_funcionario = {$id_funcionario}
            LIMIT 1
        ";
    } else {
        $sql = "
            INSERT INTO horas_tecnico_pedagogicas_docente
              (id_funcionario, descripcion_otras, created_at, updated_at)
            VALUES
              ({$id_funcionario}, '{$descripcion}', NOW(), NOW())
        ";
    }

    $ok = $db->consulta($sql);
    if (!$ok) {
        $err = method_exists($db,'error') ? $db->error() : 'Error SQL';
        throw new Exception($err);
    }

    echo json_encode(['status'=>'ok']);
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['status'=>'error','msg'=>$e->getMessage()]);
}
