<?php
header('Content-Type: application/json; charset=UTF-8');
session_start();

error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/presupuesto_error.log');

require_once __DIR__ . '/../../../class/mysql.php';

function f2($v){
  $v = str_replace(',', '.', (string)$v);
  return number_format((float)$v, 2, '.', '');
}

function respond($ok, $arr=array()){
  echo json_encode(array_merge(array('ok'=>(bool)$ok), $arr));
  exit;
}

try {

  $dbName = 'personal';
  $db = new MySQL($dbName, "", "");
  $db->consulta("SET NAMES 'utf8mb4'");

  $id      = isset($_POST['id']) ? (int)$_POST['id'] : 0; // id_funcionario
  $colegio = isset($_POST['colegio']) ? (int)$_POST['colegio'] : 0;
  $ano     = isset($_POST['ano']) ? (int)$_POST['ano'] : 0;

  if ($id<=0 || $colegio<=0 || $ano<=0) {
    respond(false, array('error'=>'Parámetros inválidos'));
  }

  // total viene en value
  $total = isset($_POST['value']) ? f2($_POST['value']) : '0.00';

  // también recibimos horas por si quieres actualizar ambas (opcional)
  $horas = isset($_POST['horas']) ? f2($_POST['horas']) : null;

  $setHoras = '';
  if ($horas !== null) {
    $setHoras = ", horas = '$horas'";
  }

  $sql = "
    UPDATE horas_no_docentes_docente
    SET total_horas_no_docentes = '$total'
        $setHoras,
        updated_at = NOW()
    WHERE id_funcionario = '$id'
      AND id_colegio = '$colegio'
      AND ano = '$ano'
    LIMIT 1
  ";

  $ok = $db->consulta($sql);

  $db->LimpiarConsulta();
  $db->CerrarConexion();

  if (!$ok) {
    error_log('NO DOC UPDATE FAIL | id_funcionario='.$id.' colegio='.$colegio.' ano='.$ano.' | sql='.preg_replace('/\s+/', ' ', $sql));
    respond(false, array('error'=>'No se pudo actualizar total no docentes.'));
  }

  respond(true, array('total'=>$total));

} catch (Throwable $e) {
  error_log('NO DOC EXCEPTION: '.$e->getMessage());
  respond(false, array('error'=>'Error interno (ver log).'));
}
