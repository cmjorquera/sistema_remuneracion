<?php
	session_start();
	$pagina=7;
	require("../class/mysql.php");
	require('../class/persona.php');
	require('../class/funciones.php');
	$funcion=new funciones($pagina);

	foreach($_POST as $nombre_campo => $valor)
		{
			$valor=str_replace("'","''",$valor);
			$asignacion = "\$".$nombre_campo."='".addslashes($valor)."';";
			eval($asignacion);  
		}
		
	foreach($_GET as $nombre_campo => $valor)
		{
			$valor=str_replace("'","''",$valor);
			$asignacion = "\$".$nombre_campo."='".addslashes($valor)."';";
			eval($asignacion);
		}

	$run="12589176-4";
	$tipo="funcionario";
	$id=0;

	$id = isset($id) ? $id : 0;
	$run = isset($run) ? $run : "";
/*
	$op = isset($_GET["op"]) ? $_GET["op"] : "datos personales";
	$id = isset($_GET["id"]) ? $_GET["id"] : 0;
	$run = isset($_POST["run"]) ? $_POST["run"] : "";
	$run = isset($_GET["run"]) ? $_GET["run"] : $run;
	$tipo = isset($_POST["tipo"]) ? $_POST["tipo"] : "";
	$tipo = isset($_GET["tipo"]) ? $_GET["tipo"]:$tipo;
	*/
	//$_SESSION['id_colegio'] = isset($_GET["id_colegio"]) ? $_GET["id_colegio"]:$_SESSION['id_colegio'];
	$dat_persona= new persona($tipo,$id,$run,"personal");
	$brun=($dat_persona->run=="") ? "false" : "true";

	$bfna=($dat_persona->fnacimiento=="") ? "false":"true";
	$bfal=($dat_persona->fallecido=="no") ? "false":"true";
	if(isset($_POST["trun"]))
		$dat_persona->trun=$_POST["trun"];

	if($dat_persona->run<>"")
		$run=$dat_persona->run;
	 
	$brun=($run=="") ? "false" : "true";
	//$_SESSION["menu"]=$tipo;

	$per_guardar=$funcion->permiso_usuario("guardar_funcionario");


?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
	<meta content="text/html; charset=utf-8" http-equiv="Content-Type" />
	<meta http-equiv="Cache-Control" content="no-cache" />
	<meta http-equiv="Pragma" content="no-cache/cache" />
	<title>Ingreso datos</title>
	<script type="text/javascript" src="../js/validar.js" ></script>
	<script type="text/javascript" src="../js/comun.js" ></script>
	<script type="text/javascript" src="select3.js"></script>
	<link type="text/css" href="../css/estilo.css" rel="stylesheet"  />
	<script type="text/javascript">
		var error_rut=<?php echo $brun?>;
		var error_fnac=<?php echo $bfna?>;
		var error_ffal=<?php echo $bfal?>;

		function valida()
			{
				var error="";
				if(document.formulario.nom.value.length==0)   error+="\n- Falta nombre";
				if(document.formulario.apa.value.length==0)   error+="\n- Falta apellido paterno";
				if(document.formulario.ama.value.length==0)   error+="\n- Falta apellido materno";
				if(document.formulario.run.value.length==0)   error+="\n- Falta R.U.N.";
				if(!error_rut)                                error+="\n- R.U.N. no valido";
				if(!error_fnac)                               error+="\n- Fecha de nacimiento no valida";
				if(document.formulario.chfallecio.checked)
				if(!error_ffal)
					error+="\n- Fecha de fallecimiento no valida";
				if(error!="")
					{
						alert("Hay errores en el formulario"+error);
						return false;
					}
				else
					{
						document.formulario.submit();
						return true;
					}
			}

		function fallecido()
			{
				document.formulario.ffa.disabled=!document.formulario.ffa.disabled;
				document.formulario.chtutora.disabled=!document.formulario.chtutora.disabled;
				document.formulario.chtutore.disabled=!document.formulario.chtutore.disabled;
				document.formulario.chtutora.checked=document.formulario.chtutore.checked=0;
				document.formulario.ffa.value="";
			}

		function cargaimagen()
			{
				var img=document.getElementById("foto");
				img.src="";
				var pagina="importarfoto.php?run=<?php echo $dat_persona->run."& tipo=$tipo"?>";
				window.open(pagina,"cargafoto","height=160,width=560,scrollbars=NO,resizable=NO,location=NO");
			}

		function borrar_select()
			{
				var largo=document.frm_direccion.select3.length-1;
				while(largo!=0)
					{
						document.frm_direccion.select3.options[largo]=null;
						largo=document.frm_direccion.select3.length-1;
					}
				document.frm_direccion.select3.disabled=true;
			}

		function limpiar_select3(id)
			{
				cargaContenido(id,id_region);
				borrar_select();
			}

		function seleccionar(elemento,sele)
			{
				var combo
				if(sele==1) combo = document.frm_direccion.select1;
				if(sele==2) combo = document.frm_direccion.select2;
				if(sele==3) combo = document.frm_direccion.select3;
				var cantidad = combo.length;
				for(i = 0; i < cantidad; i++)
					if(combo[i].value == elemento)
						combo[i].selected = true;
			}

		function cargar1()
			{
				cargaContenido("select2",id_comuna);
			}

		function cargar()
			{
				limpiar_select3("select1");
				seleccionar(id_region,1);
				cargaContenido("select1",id_provincia);
				seleccionar(id_provincia,2);
				var t=setTimeout("cargar1()",800);
			}
	</script>
</head>
<body>
	<div>
		<table class="tabla" cellpadding="0" cellspacing="0">
			<tr>
				<td colspan="5" class="nomtabla">
					<?php echo htmlentities($dat_persona->nombre).' '.htmlentities($dat_persona->apaterno).' '.htmlentities($dat_persona->amaterno);?>
				</td>
			</tr>
			<tr>
			<td colspan="5" class="celdadat">
				<form action="grabar.php" name="formulario" method="post">
					<table class="tabla_centrada">
						<tr class="celdaing">
							<td>
								<span class="txtcampo" id="nombre">Nombre</span><br />
								<input type="text" name="nom" value="<?php echo htmlentities($dat_persona->nombre);?>" 
									maxlength="30" class="input_dat_c" tabindex="1" onkeypress="return ingtexto(event,this)"/>
							</td>
							<td>
								<span class="txtcampo">Apellido Paterno</span><br />
								<input type="text" name="apa" value="<?php echo htmlentities($dat_persona->apaterno);?>" 
									maxlength="30" class="input_dat_c" tabindex="2" onkeypress="return ingtexto(event,this)"/>
							</td>
							<td>
								<span class="txtcampo">Apellido Materno</span><br />
								<input type="text" name="ama" value="<?php echo htmlentities($dat_persona->amaterno);?>" 
									maxlength="30" class="input_dat_c" tabindex="3" onkeypress="return ingtexto(event,this)"/>
							</td>
							<td rowspan="4" class="celdaing2">
								<img alt="Cargar Foto" id="foto" src="<?php echo $funcion->nomfotopersona($dat_persona->foto,$tipo);?>" /><br />
<?php
								if($per_guardar)
									{
?>
										<input name="Button1" type="button" value="Cargar Foto" class="botonfoto" onclick="cargaimagen()" />
<?php
									}
?>
							</td>
						</tr>
						<tr class="celdaing">
							<td>
								<span class="txtcampo">R.U.T. Tipo</span><br />
								<select name="trun" class="input_dat_c" tabindex="4" onchange="error_rut=validarun(run.value,trun.value);">
<?php
									$funcion->cargalista("trun",$dat_persona->trun,"base");
?>
								</select>
							</td>
							<td>
								<span class="txtcampo">R.U.T. (Eje: 12345678-9)</span><br />
								<input type="text" name="run" value="<?php echo htmlentities($run);?>" maxlength="10" class="input_dat_c" 
									onkeypress="return ingrun(event,this);" onblur="error_rut=validarun(run.value,trun.value);" 
									onkeyup="formulario.run.value=formulario.run.value.toUpperCase();" tabindex="5"/>
							</td>
							<td>
								<span class="txtcampo">Sexo</span><br/>
								<select name="sexo" class="input_dat_c" tabindex="6">
<?php
									$funcion->cargalista("sexo",$dat_persona->sexo,"base");
?>
								</select>
							</td>
						</tr>
						<tr class="celdaing">
							<td>
								<span class="txtcampo">Fecha de Nacimiento (dd-mm-aaaa)</span><br/>
								<input type="text" name="fna" value="<?php echo $funcion->esc_fecha($dat_persona->fnacimiento,0);?>" maxlength="10" class="input_dat_c"
									onkeypress="return ingfecha(this,event)" onblur="error_fnac=validafecha(fna.value)" tabindex="7"/>
							</td>
							<td>
								<span class="txtcampo">Lugar de Nacimiento</span><br/>
								<input type="text" name="lnac" value="<?php echo htmlentities($dat_persona->lugar_nac);?>" maxlength="30" class="input_dat_c" tabindex="8"/>
							</td>
							<td>
								<span class="txtcampo">Nacionalidad</span><br />
								<select name="nac" class="input_dat_c" tabindex="9">
<?php
									$funcion->cargalista("nacionalidad",$dat_persona->nacionalidad,"base");
?>
								</select>
							</td>
						</tr>
						<tr class="celdaing">
							<td>
								<span class="txtcampo">Nombre de Pila</span><br />
								<input type="text" name="npila" value="<?php echo htmlentities($dat_persona->nom_pila);?>" class="input_dat_c" 
									maxlength="30" tabindex="10" onkeypress="return accepttxt(event,this)" />
							</td>
							<td>
								<span class="txtcampo">Estado Civil</span><br />
								<select name="ecivil" class="input_dat_c" tabindex="11">
<?php
									$funcion->cargalista("ecivil",$dat_persona->ecivil,"base");
?>
								</select>
							</td>
							<td>
								<span class="txtcampo">Fallecido - Fecha(dd-mm-aaaa)</span><br />
								<input name="chfallecio" type="checkbox" tabindex="12" value="si"
									<?php if($dat_persona->fallecido=="si") echo 'checked="checked"'; ?> onclick="fallecido(this.form)" />
									<input name="ffa" type="text" value="<?php echo $funcion->esc_fecha($dat_persona->fecha_falle,0);?>" 
										<?php if($bfal=="false") echo 'disabled="disabled"'?> class="input_dat_c" maxlength="10"
										onkeypress="return ingfecha(this,event)" onblur="error_ffal=validafecha(ffa.value)" tabindex="13" style="width: 174px" />
							</td>
						</tr>
						<tr class="celdaing">
							<td>
								<span class="txtcampo">C&oacute;digo Propio 01</span><br />
								<input type="text" name="cod1" value="<?php echo htmlentities($dat_persona->cod_01);?>" class="input_dat_c" 
									maxlength="10" tabindex="14" onkeypress="return accepttxt(event,this)" />
							</td>
							<td>
								<span class="txtcampo">C&oacute;digo Propio 02</span><br />
								<input type="text" name="cod2" value="<?php echo htmlentities($dat_persona->cod_02);?>" class="input_dat_c" maxlength="10" 
									tabindex="15" onkeypress="return accepttxt(event,this)" />
							</td>
							<td class="celdaing2" colspan="2" rowspan="2">
<?php
								if($per_guardar)
									{
?>
										<input name="Button2" type="button" value="Guardar" onclick="valida()" />
<?php
									}
?>
							</td>
						</tr>
					</table>
					<input type="hidden" name="id" value="<?php echo $dat_persona->id?>" />
					<input type="hidden" name="tipo" value="<?php echo $tipo?>" />
					<input type="hidden" name="area" value="personal" />
	 			</form>
			</td>
		</tr>
	</table>
	</div>
</body>
</html>