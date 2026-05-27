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
			
			$tipo_d=substr($nombre_campo,0,3);
			$fil=(int)substr($nombre_campo,3,2);
			$col=(int)substr($nombre_campo,5,2);
		
			if($tipo_d=="hor")
				$d_hor[$fil][$col]=addslashes($valor);
			
			if($tipo_d=="min")
				$d_min[$fil][$col]=addslashes($valor);
		}

	$ano=date("Y");
	
	$sql="DELETE FROM funcionario_horario WHERE id_funcionario ='$id'  AND id_colegio = '".$_SESSION["id_colegio"]."'  AND ano = '$ano'";
	$db->borrar($sql);
	
	for($fil=1;$fil<=7;$fil++)
		{
			$sql="INSERT INTO funcionario_horario (id_funcionario, dia, m_inicio, m_fin, t_inicio, t_fin, id_colegio,ano) VALUES ";
			$sql.="('$id', '$fil', ";
			$sql.="'".$d_hor[$fil][1].":".$d_min[$fil][1].":00', '".$d_hor[$fil][2].":".$d_min[$fil][2].":00', ";
			$sql.="'".$d_hor[$fil][3].":".$d_min[$fil][3].":00', '".$d_hor[$fil][4].":".$d_min[$fil][4].":00', '".$_SESSION["id_colegio"]."','$ano')";
			$bl=$db->guardar($sql);
		}
	
	$sql="DELETE FROM funcionario_anexo WHERE id_funcionario = '$id' AND id_colegio = '".$_SESSION["id_colegio"]."' AND ano = '$ano'";
	$db->borrar($sql);
	
	$sql="INSERT INTO funcionario_anexo (id_funcionario, htotal, hpl_num, hpl_cro, hpnl_num, hpnl_cro, id_colegio, colacion, ano) VALUES ";
	$sql.="('$id', '$hsemanal:00', '$hpl_num', '$hpl_cro:00', '$hpnl_num', '$hpnl_cro:00', '".$_SESSION["id_colegio"]."', '$colacion', '$ano')";
	$bl=$db->guardar($sql);
	
	//guarda cambios bitacora
	$hoy=date("Y")."-".date("m")."-".date("d");	
	$hora=date("H").":".date("i").":".date("s");
	for($fil=1;$fil<=7;$fil++)
		{
			$sql="INSERT INTO bt_funcionario_horario (id_funcionario, dia, m_inicio, m_fin, t_inicio, t_fin, id_colegio,ano,usuario,fecha,hora) VALUES ";
			$sql.="('$id', '$fil', ";
			$sql.="'".$d_hor[$fil][1].":".$d_min[$fil][1].":00', '".$d_hor[$fil][2].":".$d_min[$fil][2].":00', ";
			$sql.="'".$d_hor[$fil][3].":".$d_min[$fil][3].":00', '".$d_hor[$fil][4].":".$d_min[$fil][4].":00', '".$_SESSION["id_colegio"]."','$ano'";
			$sql.=",'".utf8_decode($_SESSION['usuario'])."','$hoy', '$hora')";
			$bl=$db->guardar($sql);
		}
	
	$sql="INSERT INTO bt_funcionario_anexo (id_funcionario, htotal, hpl_num, hpl_cro, hpnl_num, hpnl_cro, id_colegio, colacion, ano,usuario,fecha,hora) VALUES ";
	$sql.="('$id', '$hsemanal:00', '$hpl_num', '$hpl_cro:00', '$hpnl_num', '$hpnl_cro:00', '".$_SESSION["id_colegio"]."', '$colacion', '$ano'";
	$sql.=",'".utf8_decode($_SESSION['usuario'])."','$hoy', '$hora')";
	$bl=$db->guardar($sql);
	
	$bl=0;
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
						alert('Datos Grabados Correctamente');
						parent.trabajo.location.href="../tab/tab.php?grupo=<?php echo $tipo ?>&activo=4&id=<?php echo $id ?>";
					}
			}
		dospag();
	//-->
	</script>
</body>
</html>