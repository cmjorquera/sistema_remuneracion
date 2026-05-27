<?php
	session_start();
	require("../class/mysql.php");

	header("Content-Type: application/json; charset=utf-8");

	if (!isset($_SESSION["bd"])) {
		echo json_encode(array("ok" => false, "msg" => "Sin sesion activa."));
		exit;
	}

	$run = isset($_GET["run"]) ? strtoupper(trim((string)$_GET["run"])) : "";
	$run = str_replace(array(".", " "), "", $run);

	if ($run === "") {
		echo json_encode(array("ok" => false, "msg" => "R.U.N. vacio."));
		exit;
	}

	$db = new MySQL("personal", "", "");
	$runSql = $db->escape($run);
	$sql = "SELECT id_funcionario, run, nombre, ape_paterno, ape_materno ";
	$sql .= "FROM funcionario ";
	$sql .= "WHERE REPLACE(UPPER(run), '.', '') = '$runSql' ";
	$sql .= "LIMIT 1";
	$res = $db->consulta($sql);

	$payload = array("ok" => true, "existe" => false);
	if ($db->num_rows($res) > 0) {
		$row = $db->fetch_array($res);
		$nombre = trim($row["nombre"] . " " . $row["ape_paterno"] . " " . $row["ape_materno"]);
		$payload = array(
			"ok" => true,
			"existe" => true,
			"id_funcionario" => (int)$row["id_funcionario"],
			"run" => $row["run"],
			"nombre" => $nombre
		);
	}

	$db->LimpiarConsulta($res);
	$db->CerrarConexion();

	echo json_encode($payload, JSON_UNESCAPED_UNICODE);
?>
