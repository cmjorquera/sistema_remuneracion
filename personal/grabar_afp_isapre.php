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
	
	$st="SELECT * FROM funcionario_afp_isapre WHERE id_funcionario='$id'";
	$db = new MySQL("personal","","");
	$consulta = $db->consulta($st);
	if($db->num_rows($consulta)==0)
	{
		$sql="INSERT INTO funcionario_afp_isapre (id_funcionario, id_afp, id_isapre, ";
		$sql.="id_valor_isapre, valor_isapre, id_colegio) VALUES ";
		$sql.="('$id', '$afp', '$isapre', '$isapre_tipo', ";
		$sql.="'$isapre_valor', '".$_SESSION["id_colegio"]."')";
		
	}
	else
	{
		$sql="UPDATE funcionario_afp_isapre SET id_afp = '$afp', id_isapre = '$isapre', id_valor_isapre = '$isapre_tipo', ";
		$sql.="valor_isapre = '$isapre_valor' ";
		$sql.="WHERE id_funcionario = '$id' and id_colegio='".$_SESSION["id_colegio"]."'";
	}
	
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
				parent.trabajo.location.href="../tab/tab.php?grupo=<?php echo $tipo ?>&activo=6&id=<?php echo $id ?>";
			}
		}
		dospag();
		//-->
	</script>
</body>
</html>