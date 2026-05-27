<?php
	session_start();
	require("../class/mysql.php");
	require('../class/funciones.php');
	
	$funcion=new funciones();
	
	$db = new MySQL("personal","","");

	foreach($_POST as $nombre_campo => $valor)
	{
		$valor=str_replace("'","''",$valor);
		$asignacion = "\$".$nombre_campo."='".addslashes($valor)."';";
		eval($asignacion);
	}
	$id_usuario_tipo = isset($_SESSION["id_usuario_tipo"])
		? (int)$_SESSION["id_usuario_tipo"]
		: (isset($_SESSION["tipo_usuario"]) ? (int)$_SESSION["tipo_usuario"] : 0);
	$id_colegio = isset($_SESSION['id_colegio']) ? (int)$_SESSION['id_colegio'] : 0;
	if ($id_usuario_tipo === 1 && isset($no_vigente_colegio) && (int)$no_vigente_colegio > 0) {
		$id_colegio = (int)$no_vigente_colegio;
	}
	$sql="UPDATE funcionario_colegio SET vigente = 'no' ";
	$sql.="WHERE id_funcionario = '$no_vigente' AND id_colegio = '$id_colegio'";
	$bl=$db->guardar($sql);
	$db->CerrarConexion();
	header('Location: personal_lista.php?vig=no');
?>
