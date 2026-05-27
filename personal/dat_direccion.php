<?php
	require("../class/persona.php");
	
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
	
	$tipo="funcionario";
	
	$id = isset($id) ? $id : 0;
	$run = isset($run) ? $run : "";
	$dat_persona= new persona($tipo,$id,$run,"direccion");
	
	$db = new MySQL("base","","");
	$sql="SELECT * FROM comuna WHERE id_comuna ='".$dat_persona->comuna."'";
	$consulta = $db->consulta($sql);
	if($db->num_rows($consulta)>0)
	{
		$row = $db->fetch_array($consulta);
		$region=$row["id_region"];
		$provincia=$row["relacion"];
	}
	else
	{
		$region=0;
		$provincia=0;
	}
	$db->LimpiarConsulta();
	$per_guardar=$funcion->permiso_usuario("guardar_funcionario");
?>
	<script type="text/javascript" src="../js/validar.js" ></script>
	<script type="text/javascript" src="../js/comun.js" ></script>	
	<script type="text/javascript" src="../js/select03.js"></script>
	<script type="text/javascript" src="http://ajax.googleapis.com/ajax/libs/jquery/1.3.2/jquery.min.js"></script>
	<script type="text/javascript">		
		function valida()
		{
			var error="";
			
			if(valida_texto("direccion"))								error+="\n- Falta dirección";
			
			if(document.getElementById("select3").value.length==0)		error+="\n- Falta comuna";
			
			if(document.getElementById("email").value.length==0)
				error+="\n- Falta email personal";
			else
				if(!val_email(document.getElementById("email").value))
					error+="\n- Email personal no valido";
			
			if(document.getElementById("email_institucional").value.length!=0)
				if(!val_email(document.getElementById("email_institucional").value))
					error+="\n- Email institucional no valido";

			if(document.getElementById("celular").value.length!=9)
				error+="\n- Falta o error en celular";
			
			if(document.getElementById("telefono01").value.length!=0)
				if(document.getElementById("telefono01").value.length!=9)
					error+="\n- Error Teléfono Casa";

			if(document.getElementById("telefono02").value.length!=0)
				if(document.getElementById("telefono02").value.length!=9)
					error+="\n- Error Teléfono oficina";
			
			if(error!="")
			{
				alert("Hay errores en el formulario"+error);
				return false;
			}
			else
			{
				document.frm_direccion.submit();
				return true;
			}
		}
	</script>
	
	<div style="border: 1px solid #000000; padding: 16px;">
		<div style="text-align: center; font-size: 18px;  font-weight: bold;">
			<span>
				<?php echo htmlentities($dat_persona->nombre.' '.$dat_persona->apaterno.' '.$dat_persona->amaterno,ENT_HTML5,"ISO-8859-1");?>
			</span>
		</div>
		<div>
			<form method="post" action="../personal/grabar.php" name="frm_direccion">
				<table class="tabla_centrada">
					<tr class="celdaing">
						<td colspan="2">
							<span class="txtcampo">Direcci&oacute;n</span><br />
							<input type="text" name="direccion" id="direccion" value="<?php echo htmlentities($dat_persona->direccion,ENT_HTML5,"ISO-8859-1");?>" 
								class="input_dat_g" maxlength="50" tabindex="1" onkeypress="return ingtexto(event,this)" />
						</td>
						<td>
							<span class="txtcampo">Villa/Poblaci&oacute;n</span><br />
							<input type="text" name="villa_p" id="villa_p" value="<?php echo htmlentities($dat_persona->villa_p,ENT_HTML5,"ISO-8859-1");?>" 
								class="input_dat_c" maxlength="35" tabindex="2" onkeypress="return ingtexto(event,this)" />
						</td>
					</tr>
					<tr>
						<td>
							<span class="txtcampo">Regi&oacute;n</span><br />
							<select name="select1" id="select1" class="semi-square blanco" tabindex="3">
<?php
								$funcion->esc_select("id_region","nom_region","",0,$region,"region","base");
?>
							</select>
						</td>
						<td>
							<span class="txtcampo">Provincia</span><br />
							<select name="select2" id="select2" class="semi-square blanco" tabindex="4" >
<?php
								$funcion->esc_select("id_provincia","nom_provincia","relacion",$region,$provincia,"provincia","base");
?>
							</select>
						</td>
						<td>
							<span class="txtcampo">Comuna</span><br />
							<select name="select3" id="select3" class="semi-square blanco" tabindex="5">
<?php
								$funcion->esc_select("id_comuna","nom_comuna","relacion",$provincia,$dat_persona->comuna,"comuna","base");
?>
							</select>
						</td>
					</tr>
					<tr>
						<td colspan="2">
							<span class="txtcampo">Email Personal</span><br />
							<input type="text" name="email" id="email" value="<?php echo htmlentities($dat_persona->email,ENT_HTML5,"ISO-8859-1");?>" 
								class="input_dat_g" maxlength="50" tabindex="6" onkeypress="return ingtexto(event,this)" />
						</td>
						<td>
							<span class="txtcampo">C&oacute;digo Postal</span><br />
							<input type="text" name="cod_postal" id="cod_postal" value="<?php echo htmlentities($dat_persona->cod_postal,ENT_HTML5,"ISO-8859-1");?>" 
								class="input_dat_c" maxlength="10" tabindex="7" onkeypress="return ingentero(event,this)"/>
						</td>
					</tr>
					<tr>
						<td colspan="2">
							<span class="txtcampo">Email Institucional</span><br />
							<input type="text" name="email_institucional" id="email_institucional" value="<?php echo htmlentities($dat_persona->email_institucional,ENT_HTML5,"ISO-8859-1");?>" 
								class="input_dat_g" maxlength="50" tabindex="8" onkeypress="return ingtexto(event,this)" />
						</td>
						<td>&nbsp;
							
						</td>
					</tr>
					<tr>
						<td>
							<span class="txtcampo">Tel&eacute;fono Casa</span><br />
							<input type="text" name="telefono01" id="telefono01" value="<?php echo htmlentities($dat_persona->telefono01,ENT_HTML5,"ISO-8859-1");?>"
								class="input_dat_c" maxlength="9" tabindex="9" onkeypress="return ingentero(event,this)" />
						</td>
						<td>
							<span class="txtcampo">Tel&eacute;fono Oficina</span><br />
							<input type="text" name="telefono02" id="telefono02" value="<?php echo htmlentities($dat_persona->telefono02,ENT_HTML5,"ISO-8859-1");?>" 
								class="input_dat_c" maxlength="9" tabindex="10" onkeypress="return ingentero(event,this)" />
						</td>
						<td>
							<span class="txtcampo">Celular</span><br />
							<input type="text" name="celular" id="celular" value="<?php echo htmlentities($dat_persona->celular,ENT_HTML5,"ISO-8859-1");?>" 
								class="input_dat_c" maxlength="9" tabindex="11" onkeypress="return ingentero(event,this)" /> 
						</td>
					</tr>
					<tr class="tr_button">
						<td colspan="3" class="celdaing2">
<?php
								if($per_guardar)
									{
?>
										<span class="button">
											<a href="#" class="txt_button" onClick="valida()">
												<i class="fa fa-floppy-o" aria-hidden="true"></i>&nbsp;Guardar&nbsp;
											</a>
										</span>
<?php
								}
?>
						</td>
					</tr>
				</table>
				<input type="hidden" name="id" value="<?php echo $id?>" />
				<input type="hidden" name="tipo" value="<?php echo $tipo?>" />
				<input type="hidden" name="area" value="direccion" />
			</form>
		</div>
	</div>
