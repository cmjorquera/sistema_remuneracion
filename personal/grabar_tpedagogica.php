<?php
	session_start();
	require("../class/mysql.php");
	require('../class/funciones.php');
	require('../class/persona.php');
	$funcion=new funciones();
	$db = new MySQL("personal","","");
?>
<!doctype html>
<html>
<head>
	<meta charset="utf-8">
	<title>Guardar Datos</title>
</head>
<body>
<?php
	foreach($_POST as $nombre_campo => $valor)
	{
		$valor=str_replace("'","''",$valor);
		$asignacion = "\$".$nombre_campo."='".addslashes($valor)."';";
		eval($asignacion);
	}	
	
	
	$sql="DELETE FROM funcionario_tpedagogica ";
	$sql.="WHERE id_funcionario = '$id' AND id_colegio = '".$_SESSION["id_colegio"]."' AND ano = '$ano'";
	$db->borrar($sql);
	
	$sql="INSERT INTO funcionario_tpedagogica (id_funcionario, id_colegio, ano, tpedagogica01, tpedagogica02, tpedagogica03, detalle) VALUES ";
	$sql.="('$id', '".$_SESSION["id_colegio"]."', '$ano', '$tpedagogica01', '$tpedagogica02', '$tpedagogica03', '".utf8_decode($txt_tpedagogica)."')";
	
	$bl=$db->guardar($sql);
	
	$error="";
	if($bl==1062)
	{
		$dat_persona= new persona($tipo,0,$run,"personal");
		$error="El R.U.N. $run ya esta ingresado con ";
		$error.=$dat_persona->nombre.' '.$dat_persona->apaterno.' '.$dat_persona->amaterno;
	}
	$db->LimpiarConsulta();
	$db->CerrarConexion();
?>
	<script type="text/javascript">
		<!--
		var area="<?php echo $area?>";
		bl=<?php echo $bl?>; 
		function dospag()
		{
			if(bl==1062)
			{
				var error='Error de Guardado\n<?php echo $error?>';
				alert(error);
				history.back(1);
			}
			else
			{
				alert('Datos Grabados Correctamente');
				parent.trabajo.location.href="../tab/tab.php?grupo=<?php echo $tipo ?>&activo=7&id=<?php echo $id ?>";				
			}
		}
		dospag();
		//-->
	</script>
</body>
</html>