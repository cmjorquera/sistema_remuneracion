<?php 
	session_start();
	$run=$_POST["run"];
	$tipo=$_POST["tipo"];
	$id=$_POST["id"];
	$archivo= $_FILES["archivo"]["tmp_name"];
	require("../class/mysql.php");
	require('../class/funciones.php');
	$funcion=new funciones();
?>
<!doctype html>
<html>
<head>
	<meta charset="utf-8">
	<title>Subir Archivo </title>
	<link rel="stylesheet" type="text/css" href="../css/font-awesome.min.css">
	<link rel="stylesheet" type="text/css" href="../css/estilo.css">
	<link rel="stylesheet" type="text/css" href="../css/menu.css">
</head>
<body>
<div style="text-align: center;">
<?php
	if($_FILES["archivo"]["type"]=="image/jpeg")
		{
			$db = new MySQL("personal","","");
			$sql="SELECT max(foto) as nmax FROM $tipo";
			$consulta = $db->consulta($sql); 
			$row = $db->fetch_array($consulta);
			$max=$row["nmax"]+1;
			$arc=$funcion->nomfotopersona($max,$tipo);
			
			$origen=$archivo;
			$destino=$arc;
			$destino_temporal=tempnam("tmp/","tmp");
			
			$funcion->redimensionar_jpeg($origen, $destino_temporal,410,480, 100);
		
			// guardamos la imagen
			$fp=fopen($destino,"w");
			fputs($fp,fread(fopen($destino_temporal,"r"),filesize($destino_temporal)));
			fclose($fp);
			
			$sql="UPDATE $tipo SET foto='$max' WHERE run='$run'";
			$bl=$db->guardar($sql);
			
			
			$hoy=date("Y")."-".date("m")."-".date("d");	
			$hora=date("H").":".date("i").":".date("s");
			
			$sql="INSERT INTO bt_funcionario (id, id_funcionario, fallecido, ffallecimiento, run, id_trun, nombre, ape_paterno, ";
			$sql.="ape_materno, fnacimiento, lugar_nac, nom_pila, cod1_propio, cod2_propio, id_nacionalidad, id_ecivil, id_sexo, ";
			$sql.="foto, identificador, fecha, hora, usuario,desde) VALUES ";
			$sql.="(NULL, '$id', '', '0000-00-00', '$run', '0', '', '', '', '0000-00-00', '', '', ";
			$sql.="'', '', '0', '0', '0', '$max', '', ";
			$sql.="'$hoy', '$hora','".utf8_decode($_SESSION['usuario'])."','foto')";
			$bl=$db->guardar($sql);
		
			
			
			$db->LimpiarConsulta();
			$db->CerrarConexion();
?>
			<script type="text/javascript">
				<!--
					window.opener.document.getElementById("foto").src="";
					window.opener.document.getElementById("foto").src="<?php echo $arc;?>";
					window.close();
				//-->
			</script>
<?php
		}
	else
		{
			echo '<hr/><p class="error">Error: archivo <b>'.$_FILES["archivo"]["name"].'</b> no tiene formato JPG<br></p><hr/>';
		}
?>
	<span class="button">
		<a href="importarfoto.php?run=<?php echo $run."& tipo=$tipo"; ?>" class="txt_button">
			<i class="fa fa-arrow-left" aria-hidden="true"></i>&nbsp;Volver
		</a>
	</span>
	</div>
</body>
</html>