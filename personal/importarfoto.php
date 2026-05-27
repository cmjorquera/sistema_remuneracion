<?php 
	session_start();
	$run=$_GET["run"];
	$tipo=$_GET["tipo"];
	$id=$_GET["id"];
	
	require("../class/mysql.php");
	require('../class/persona.php');
	require('../class/funciones.php');
	$funcion=new funciones();
?>
<!doctype html>
<html>
<head>
	<meta charset="utf-8">
	<title>Importar Foto </title>
	<link href="../css/estilo.css" rel="stylesheet" type="text/css" /> 
	</head>
<body>
<?php
	$perso= new persona($tipo,0,$run,"personal");
?> 
	<form action="subirfoto.php" method="post" name="form1" enctype="multipart/form-data">
		<table frame="border" rules="none" style="width:100%">
			<tr>
				<th colspan="2" class="nomtabla">Importaci&oacute;n de Foto<br />
					<?php echo htmlentities($perso->nombre).' '.htmlentities($perso->apaterno).' '.htmlentities($perso->amaterno);?></th>
			</tr>
			<tr>
				<td>R.U.N.:</td>
				<td><input type="text" name="run" readonly="readonly" value="<?php echo $run;?>" class="input_dat_c" /></td>
			</tr>
			<tr>
				<td>Archivo:</td>
				<td><input type="file" name="archivo" size="60" id="archivo" /></td>
			</tr>
			<tr>
				<td>&nbsp;</td>
				<td> <input type="hidden" name="tipo" value="<?php echo $tipo;?>" /><input type="submit" value="Subir Foto" class="textbox" /></td>
			</tr>
			<tr>
				<td colspan="2" style="text-align:right" class="txtcampo">Formato foto JPG dimensiones 410x480 pixeles</td>
			</tr>
		</table>
		<input type="hidden" name="id" value="<?php echo $id;?>" />
	</form>
</body>
</html>