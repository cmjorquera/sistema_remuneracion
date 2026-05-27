<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

require("../../class/mysql.php");
require('../../class/funciones.php');
require('../../class/persona.php');

try {
    if (empty($_SESSION['bd'])) {
        throw new Exception('Sesión sin base de datos activa.');
    }
    $db = new MySQL("personal", "", "");
    if (!$db) throw new Exception('No fue posible conectar a la base de datos.');

    $id_funcionario = isset($_POST['id_funcionario']) ? (int)$_POST['id_funcionario'] : 0;
    if ($id_funcionario === 0) throw new Exception('id_funcionario es requerido.');

    $sql = "
      SELECT descripcion_otras
        AS descripcion
      FROM horas_no_lectivas_docente
      WHERE id_funcionario = {$id_funcionario}
      LIMIT 1
    ";
    $rs = $db->consulta($sql);
    if ($rs === false) throw new Exception(method_exists($db,'error') ? $db->error() : 'Error SQL');

    if ($db->num_rows($rs) === 1) {
      $row = $db->fetch_array($rs);
      echo json_encode(['status'=>'ok', 'descripcion'=>(string)$row['descripcion']]); exit;
    }

    // Si no hay fila, devolvemos ok con descripción vacía (para que abras el panel en blanco)
    echo json_encode(['status'=>'ok', 'descripcion'=>'']); exit;

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['status'=>'error','msg'=>$e->getMessage()]);
}
