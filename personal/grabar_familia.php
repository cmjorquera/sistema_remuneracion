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

	$cseguro=isset($cseguro) ? $cseguro : "no";
	$fseg=isset($fseg) ? $fseg : "00-00-0000";
	
	$st="SELECT * FROM funcionario_familia WHERE id_familia='$id_f'";
	$db = new MySQL("personal","","");
	$consulta = $db->consulta($st);
	if($db->num_rows($consulta)>0)
		{
			$sql="UPDATE funcionario_familia SET ";
			$sql.="rut = '$rut',";
			$sql.="sexo = '$sexo',";						
			$sql.="fnacimiento = '".$funcion->fecha_bd($fnac)."',";
			$sql.="id_parentesco = '$parentesco',";						
			$sql.="nombre = '".utf8_decode($nombre)."',";
			$sql.="paterno = '".utf8_decode($apaterno)."',";
			$sql.="materno = '".utf8_decode($amaterno)."',";
			$sql.="carga_seguro = '$cseguro',";
			$sql.="fecha_seguro = '".$funcion->fecha_bd($fseg)."' ";
			$sql.="WHERE id_familia='$id_f'";
		}
	else
		{
			$sql="INSERT INTO funcionario_familia (id_familia,id_funcionario,rut,sexo,id_parentesco,";
			$sql.="fnacimiento,nombre,paterno,materno,carga_seguro,fecha_seguro) VALUES ";
			$sql.="(NULL, '$id', '$rut', '$sexo', '$parentesco', '".$funcion->fecha_bd($fnac)."',";
			$sql.="'".utf8_decode($nombre)."', '".utf8_decode($apaterno)."', '".utf8_decode($amaterno)."',";
			$sql.="'$cseguro', '".$funcion->fecha_bd($fseg)."')";
		}
	$bl=$db->guardar($sql);
	
	//guarda cambios bitacora
	$desde=$id_f<0 ? "nuevo" : "editar";
	$hoy=date("Y")."-".date("m")."-".date("d");	
	$hora=date("H").":".date("i").":".date("s");
	$sql="INSERT INTO bt_funcionario_familia (id,id_familia,id_funcionario,rut,sexo,id_parentesco,";
	$sql.="fnacimiento,nombre,paterno,materno,carga_seguro,fecha_seguro,usuario,fecha,hora,desde) VALUES ";
	$sql.="(NULL,'$id_f', '$id', '$rut', '$sexo', '$parentesco', '".$funcion->fecha_bd($fnac)."',";
	$sql.="'".utf8_decode($nombre)."', '".utf8_decode($apaterno)."', '".utf8_decode($amaterno)."',";
	$sql.="'$cseguro', '".$funcion->fecha_bd($fseg)."','".utf8_decode($_SESSION['usuario'])."','$hoy', '$hora','$desde')";
	$db->borrar($sql);
	
	
	$error="";
	if($bl==1062)
		{
			$error="Error de Grabado";
		}
?>
	<script type="text/javascript">
	<!--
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
						parent.trabajo.location.href="../tab/tab.php?grupo=<?php echo $tipo ?>&activo=3&id=<?php echo $id ?>";
					}
			}
		dospag();
	//-->
	</script>
</body>
</html>