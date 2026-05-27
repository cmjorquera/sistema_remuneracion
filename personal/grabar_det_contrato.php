<?php
	session_start();	
	require("../class/mysql.php");
	require('../class/funciones.php');
	$funcion=new funciones();

	foreach($_POST as $nombre_campo => $valor)
	{
		$valor=str_replace("'","''",$valor);
		$asignacion = "\$".$nombre_campo."='".addslashes($valor)."';";
		eval($asignacion);
		
		$tipo_d=substr($nombre_campo,0,4);
		$fil=(int)substr($nombre_campo,4,2);
		$col=(int)substr($nombre_campo,6,2);
		
		if($tipo_d=="asig")
			$d_asig[$fil][$col]=addslashes($valor);
		
		if($tipo_d=="carg")
			$d_carg[$fil][$col]=addslashes($valor);
		
		if($tipo_d=="honl")
			$d_honl[$fil][$col]=addslashes($valor);
		
		if($tipo_d=="nodo")
			$d_nodo[$fil][$col]=addslashes($valor);
	}
	
	$db = new MySQL("personal","","");
	
	if($seccion=="asig")
	{
		if($borrar==0)
		{
			$sql="DELETE FROM funcionario_asignacion ";
			$sql.="WHERE id_funcionario='$id' and id_colegio='".$_SESSION["id_colegio"]."' and ano='$ano'";
			$bl=$db->guardar($sql);
			
			$orden=1;
			
			foreach($d_asig as $fil => $valores)
			{
				if($valores[1]!=0)
				{
					$sql="INSERT INTO funcionario_asignacion ";
					$sql.="(id, id_funcionario, id_colegio, ano, ";
					$sql.="id_asignacion, fecha_ini, ";
					$sql.="fecha_fin, monto_cole, monto_seduc, hora_peda, orden) VALUES ";
					$sql.="(NULL, '$id', '".$_SESSION["id_colegio"]."', '$ano', ";
					$sql.="'".$valores[1]."', '".$valores[2]."', ";
					$sql.="'".$valores[3]."', '".$valores[4]."', '".$valores[5]."', '".$valores[6]."', '$orden')";
					$bl=$db->guardar($sql);
					
					$orden++;
					//echo "<br/>".$sql;
				}
			}
		}
		else
		{
			$sql="DELETE FROM funcionario_asignacion ";
			$sql.="WHERE id='$borrar'";
			$bl=$db->guardar($sql);
		}
	}

	if($seccion=="gab_hl")
	{
		$sql="DELETE FROM funcionario_hlectivas WHERE id_funcionario='$id' and ano='$ano' and id_colegio='".$_SESSION["id_colegio"]."'";
		$bl=$db->guardar($sql);
		
		$sql="INSERT INTO funcionario_hlectivas (id_hlectivas, id_funcionario, ano, ";
		$sql.="hl_01, hl_02, hl_03, hl_04, id_colegio) VALUES ";
		$sql.="(NULL, '$id', '$ano', '$hlectiva01', '$hlectiva02', '$hlectiva03', '$hlectiva04', '".$_SESSION["id_colegio"]."')";
		$bl=$db->guardar($sql);
	}

	if($seccion=="carg")
	{
		if($borrar==0)
		{
			$sql="DELETE FROM funcionario_cargo ";
			$sql.="WHERE id_funcionario='$id' and id_colegio='".$_SESSION["id_colegio"]."' and ano='$ano'";
			$bl=$db->guardar($sql);
			
			$orden=1;
			
			foreach($d_carg as $fil => $valores)
			{
				if($valores[1]!=0)
				{
					$sql="INSERT INTO funcionario_cargo ";
					$sql.="(id, id_funcionario, ano, id_colegio, ";
					$sql.="id_cargo, hl, hnl, ht, orden) VALUES ";
					$sql.="(NULL, '$id', '$ano', '".$_SESSION["id_colegio"]."', ";
					$sql.="'".$valores[1]."', '".$valores[2]."', '".$valores[3]."', '".$valores[4]."', '$orden')";
					
					$bl=$db->guardar($sql);
					
					$orden++;
					//echo "<br/>".$sql;
				}
			}
		}
		else
		{
			$sql="DELETE FROM funcionario_cargo ";
			$sql.="WHERE id='$borrar'";
			$bl=$db->guardar($sql);
		}
	}

	if($seccion=="honl")
	{
		if($borrar==0)
		{
			$sql="DELETE FROM funcionario_hora_no_lectiva ";
			$sql.="WHERE id_funcionario='$id' and id_colegio='".$_SESSION["id_colegio"]."' and ano='$ano'";
			$bl=$db->guardar($sql);
			
			$orden=1;
			
			foreach($d_honl as $fil => $valores)
			{
				if($valores[1]!=0)
				{
					$sql="INSERT INTO funcionario_hora_no_lectiva ";
					$sql.="(id, id_funcionario, ano, id_colegio, ";
					$sql.="id_hora_no_lectiva, horas, orden) VALUES ";
					$sql.="(NULL, '$id', '$ano', '".$_SESSION["id_colegio"]."', ";
					$sql.="'".$valores[1]."', '".$valores[2]."', '$orden')";
					
					$bl=$db->guardar($sql);
					
					$orden++;
					//echo "<br/>".$sql;
				}
			}
		}
		else
		{
			$sql="DELETE FROM funcionario_hora_no_lectiva ";
			$sql.="WHERE id='$borrar'";
			$bl=$db->guardar($sql);
		}
	}
	
	if($seccion=="nodo")
	{
		if($borrar==0)
		{
			$sql="DELETE FROM funcionario_cargo_no_docente ";
			$sql.="WHERE id_funcionario='$id' and id_colegio='".$_SESSION["id_colegio"]."' and ano='$ano'";
			$bl=$db->guardar($sql);
			
			$orden=1;
			
			foreach($d_nodo as $fil => $valores)
			{
				if($valores[1]!=0)
				{
					$sql="INSERT INTO funcionario_cargo_no_docente ";
					$sql.="(id, id_funcionario, ano, id_colegio, ";
					$sql.="id_cargo, valor_hora, ht, sueldo_base, orden) VALUES ";
					$sql.="(NULL, '$id', '$ano', '".$_SESSION["id_colegio"]."', ";
					$sql.="'".$valores[1]."', '".$valores[2]."', '".$valores[3]."', '".$valores[4]."', '$orden')";
					
					$bl=$db->guardar($sql);
					
					$orden++;
					//echo "<br/>".$sql;
				}
			}
		}
		else
		{
			$sql="DELETE FROM funcionario_cargo_no_docente ";
			$sql.="WHERE id='$borrar'";
			$bl=$db->guardar($sql);
		}
	}

?>
<!doctype html>
<html>
<head>
	<meta charset="utf-8">
	<title>Guardar Datos</title>
</head>
<body>
<?php
	

	$ano=date("Y");
	$bl=0;
	
	$mensaje=$borrar!=0 ? "Dato Borrado Correctamente" : "Datos Grabados Correctamente";
	
?>
	<script type="text/javascript">
	<!--
		bl=<?php echo $bl?>;
		
		function dospag()
			{
				if(bl==1062)
					{
						var error='Error de Guardado\n';
						alert(error);
						history.back(1);
					}
				else
					{
						alert('<?php echo $mensaje;?>');
						parent.trabajo.location.href="../tab/tab.php?grupo=<?php echo $tipo ?>&activo=7&id=<?php echo $id ?>";
					}
			}
		dospag();
	//-->
	</script>
</body>
</html>