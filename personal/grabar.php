<?php
	session_start();
	require("../class/mysql.php");
	require('../class/funciones.php');
	require('../class/persona.php');
	require('../class/datos.php');
	$funcion=new funciones();
	$dat_datos= new datos();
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
	
	if($area=="personal")
		{
			$chfallecio = isset($_POST['chfallecio']) ? $_POST['chfallecio'] : "no";
			$ffa = isset($_POST['ffa']) ? $funcion->fecha_bd($_POST['ffa']) : "0000-00-00";
			$fna=$funcion->fecha_bd($fna);
			if($id==0)
				{
					$web_id=$dat_datos->nuevo_ident("funcionario","personal",30);
					$sql="INSERT INTO $tipo (fallecido,ffallecimiento,run,id_trun,nombre,ape_paterno,ape_materno,fnacimiento,";
					$sql.="lugar_nac,nom_pila,";
					$sql.="cod1_propio,cod2_propio,id_nacionalidad,id_ecivil,id_sexo,identificador) VALUES ";
					$sql.="('$chfallecio','$ffa','$run','$trun','".utf8_decode($nom)."','".utf8_decode($apa)."','".utf8_decode($ama)."',";
					$sql.="'$fna','".utf8_decode($lnac)."','".utf8_decode($npila)."','".utf8_decode($cod1)."','".utf8_decode($cod2)."',";
					$sql.="'$nac','$ecivil','$sexo','$web_id')";
					$bl=$db->guardar($sql);
					$dat_persona= new persona($tipo,0,$run,"personal");
					$id=$dat_persona->id;
				}
			else
				{
					$sql="UPDATE $tipo SET fallecido='$chfallecio',ffallecimiento='$ffa',";
					$sql.="run='$run',id_trun='$trun',nombre='".utf8_decode($nom)."',";
					$sql.="ape_paterno='".utf8_decode($apa)."',ape_materno='".utf8_decode($ama)."',";
					$sql.="fnacimiento='$fna',lugar_nac='".utf8_decode($lnac)."',";
					$sql.="nom_pila='".utf8_decode($npila)."',cod1_propio='".utf8_decode($cod1)."',";
					$sql.="cod2_propio='".utf8_decode($cod2)."',";
					$sql.="id_nacionalidad='$nac',id_ecivil='$ecivil',id_sexo='$sexo' WHERE id_$tipo=$id";
					$bl=$db->guardar($sql);
				}
			
			//funcionario colegio
			$sql="SELECT * FROM funcionario_colegio WHERE id_colegio='".$_SESSION['id_colegio']."' AND id_funcionario='$id'";
			$consulta = $db->consulta($sql);
			if($db->num_rows($consulta)==0)
				{
					$sql="INSERT INTO funcionario_colegio (id_funcionario,id_colegio,vigente) VALUES ";
					$sql.="('$id', '".$_SESSION['id_colegio']."', 'si');";
					$bl=$db->guardar($sql);
				}
			
			//guarda cambios bitacora
			$hoy=date("Y")."-".date("m")."-".date("d");	
			$hora=date("H").":".date("i").":".date("s");
			
			$sql="INSERT INTO bt_funcionario (id, id_funcionario, fallecido, ffallecimiento, run, id_trun, nombre, ape_paterno, ";
			$sql.="ape_materno, fnacimiento, lugar_nac, nom_pila, cod1_propio, cod2_propio, id_nacionalidad, id_ecivil, id_sexo, ";
			$sql.="foto, identificador, fecha, hora, usuario,desde) VALUES ";
			$sql.="(NULL, '$id', '$chfallecio', '$ffa', '$run', '$trun', '".utf8_decode($nom)."', '".utf8_decode($apa)."', ";
			$sql.="'".utf8_decode($ama)."', '$fna', '".utf8_decode($lnac)."', '".utf8_decode($npila)."', ";
			$sql.="'".utf8_decode($cod1)."', '".utf8_decode($cod2)."', '$nac', '$ecivil', '$sexo', '', '', ";
			$sql.="'$hoy', '$hora','".utf8_decode($_SESSION['usuario'])."','dpersonales')";
			$bl=$db->guardar($sql);
			
			//direccion
			$st="SELECT * FROM ".$tipo."_direccion WHERE id_$tipo='$id'";
		
			$db = new MySQL("personal","","");
			$consulta = $db->consulta($st);
			if($db->num_rows($consulta)>0)
				{
					$row = $db->fetch_array($consulta);
					
					$sql="UPDATE ".$tipo."_direccion SET direccion='".utf8_decode($direccion)."',villa_poblacion='".utf8_decode($villa_p)."'";
					$sql.=",telefono_01='$telefono01',telefono_02='$telefono02',email_institucional='".utf8_decode($email_institucional)."'";
					$sql.=",celular='$celular',email='".utf8_decode($email)."',cod_postal='0',id_comuna='$select3' WHERE id_$tipo='$id'";
				}
			else
				{
					$sql="INSERT INTO ".$tipo."_direccion (direccion,villa_poblacion,telefono_01,telefono_02,celular,email,cod_postal,";
					$sql.="id_$tipo,id_comuna,email_institucional) VALUES ";
					$sql.="('".utf8_decode($direccion)."','".utf8_decode($villa_p)."','$telefono01','$telefono02','$celular','";
					$sql.=utf8_decode($email)."','0','$id','$select3','".utf8_decode($email_institucional)."')";
				}
		
			$bl=$db->guardar($sql);
			
			//guarda cambios bitacora
			$hoy=date("Y")."-".date("m")."-".date("d");	
			$hora=date("H").":".date("i").":".date("s");
			
			$sql="INSERT INTO bt_funcionario_direccion (id, direccion, villa_poblacion, telefono_01, telefono_02, ";
			$sql.="celular, email, cod_postal, id_funcionario, id_comuna, usuario, fecha, hora, desde) VALUES ";
			$sql.="(NULL, '".utf8_decode($direccion)."','".utf8_decode($villa_p)."','$telefono01','$telefono02','$celular','";
			$sql.=utf8_decode($email)."','$cod_postal','$id','$select3', ";
			$sql.="'".utf8_decode($_SESSION['usuario'])."','$hoy', '$hora','ddireccion')";
			$bl=$db->guardar($sql);
			//direccion
			
			
		}

	if($area=="direccion")
		{
			$st="SELECT * FROM ".$tipo."_direccion WHERE id_$tipo='$id'";
		
			$db = new MySQL("personal","","");
			$consulta = $db->consulta($st);
			if($db->num_rows($consulta)>0)
				{
					$row = $db->fetch_array($consulta);
					
					$sql="UPDATE ".$tipo."_direccion SET direccion='".utf8_decode($direccion)."',villa_poblacion='".utf8_decode($villa_p)."'";
					$sql.=",telefono_01='$telefono01',telefono_02='$telefono02',email_institucional='".utf8_decode($email_institucional)."'";
					$sql.=",celular='$celular',email='".utf8_decode($email)."',cod_postal='$cod_postal',id_comuna='$select3' WHERE id_$tipo='$id'";
				}
			else
				{
					$sql="INSERT INTO ".$tipo."_direccion (direccion,villa_poblacion,telefono_01,telefono_02,celular,email,cod_postal,";
					$sql.="id_$tipo,id_comuna,email_institucional) VALUES ";
					$sql.="('".utf8_decode($direccion)."','".utf8_decode($villa_p)."','$telefono01','$telefono02','$celular','";
					$sql.=utf8_decode($email)."','$cod_postal','$id','$select3','".utf8_decode($email_institucional)."')";
				}
		
			$bl=$db->guardar($sql);
			
			//guarda cambios bitacora
			$hoy=date("Y")."-".date("m")."-".date("d");	
			$hora=date("H").":".date("i").":".date("s");
			
			$sql="INSERT INTO bt_funcionario_direccion (id, direccion, villa_poblacion, telefono_01, telefono_02, ";
			$sql.="celular, email, cod_postal, id_funcionario, id_comuna, usuario, fecha, hora, desde) VALUES ";
			$sql.="(NULL, '".utf8_decode($direccion)."','".utf8_decode($villa_p)."','$telefono01','$telefono02','$celular','";
			$sql.=utf8_decode($email)."','$cod_postal','$id','$select3', ";
			$sql.="'".utf8_decode($_SESSION['usuario'])."','$hoy', '$hora','ddireccion')";
			$bl=$db->guardar($sql);
		}
	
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
					if(area=="personal")
						parent.trabajo.location.href="../tab/tab.php?grupo=<?php echo $tipo ?>&activo=1&id=<?php echo $id ?>";
					if(area=="direccion")
						parent.trabajo.location.href="../tab/tab.php?grupo=<?php echo $tipo ?>&activo=2&id=<?php echo $id ?>";
					if(area=="traedu")
						parent.trabajo.location.href="ing_dat_traedu.php?id=<?php echo $id ?>& tipo=<?php echo $tipo ?>";
					if(area=="religion")
						parent.trabajo.location.href="ing_dat_religion.php?id=<?php echo $id ?>& tipo=<?php echo $tipo ?>";
				}
		}
	
	dospag();
	//-->
</script>

</body>
</html>