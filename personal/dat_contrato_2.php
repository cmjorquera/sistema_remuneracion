<?php
	require('../class/persona.php');

	foreach($_POST as $nombre_campo => $valor) 
		{
			$valor=str_replace("'","''",$valor);
			$asignacion = "\$".$nombre_campo."='".addslashes($valor)."';";
			eval($asignacion);
		}
	
	foreach ($_GET as $nombre_campo => $valor) 
		{
			$valor=str_replace("'","''",$valor);
			$asignacion = "\$".$nombre_campo."='".addslashes($valor)."';";
			eval($asignacion);
		}

	//$run="";
	$tipo="funcionario";
	//$id=1;

	$id = isset($id) ? $id : 0;
	$run = isset($run) ? $run : "";
	$dat_persona= new persona($tipo,$id,$run,"personal");
	$brun=($dat_persona->run=="") ? "false" : "true";

	$bfna=($dat_persona->fnacimiento=="") ? "false":"true";
	$bfal=($dat_persona->fallecido=="no") ? "false":"true";

	if(isset($_POST["trun"]))
		$dat_persona->trun=$_POST["trun"];

	if($dat_persona->run<>"")
		$run=$dat_persona->run;
	 
	$brun=($run=="") ? "false" : "true";

	$per_guardar=$funcion->permiso_usuario("guardar_funcionario");

?>
	<script type="text/javascript" src="../js/validar.js" ></script>
	<script type="text/javascript">
		var error_rut=<?php echo $brun?>;
		var error_fnac=<?php echo $bfna?>;
		var error_ffal=<?php echo $bfal?>;

		function valida()
			{
				var error="";
				if(document.formulario.nom.value.length==0)		error+="\n- Falta nombre";
				if(document.formulario.apa.value.length==0)		error+="\n- Falta apellido paterno";
				if(document.formulario.ama.value.length==0)		error+="\n- Falta apellido materno";
				if(document.formulario.run.value.length==0)		error+="\n- Falta R.U.N.";
				if(!error_rut)									error+="\n- R.U.N. no valido";
				if(!error_fnac)									error+="\n- Fecha de nacimiento no valida";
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
				document.formulario.ffa.value="";
			}

		function cambio_formato()
			{
				var bl=true;
				var valor=document.getElementById("fcontrato").value;
				
				if(valor==2 || valor==3)
					bl=false;
				else
					{
						document.getElementById("reemplazo").value=0;
						document.getElementById("treemplazo").value=0;
					}
				
				document.getElementById("reemplazo").disabled=bl;
				document.getElementById("treemplazo").disabled=bl;
			}
		
		function cambio_tcontrato()
			{
				if(valor=document.getElementById("tcontrato").value==1)
					{
						document.getElementById("ffin").value="";
						document.getElementById("ffin").disabled=true;
					}
				else
					document.getElementById("ffin").disabled=false;
				
			}
	</script>

	<div style="border: 1px solid #000000; padding: 16px;">
		<div style="text-align: center; font-size: 18px;  font-weight: bold;">
			<span>
				<?php echo htmlentities($dat_persona->nombre,ENT_HTML5,"ISO-8859-1").' '.htmlentities($dat_persona->apaterno,ENT_HTML5,"ISO-8859-1").' '.htmlentities($dat_persona->amaterno,ENT_HTML5,"ISO-8859-1");?>
			</span>
		</div>
		<div>
			<form action="../personal/grabar.php" name="formulario" method="post">
				<table class="tabla_centrada">
					<tr class="celdaing">
						<td>
							<span class="txtcampo" id="nombre">Categoria</span><br />
							<select name="cargo" class="semi-square blanco" tabindex="2">
								<option value="0">Elegir Opción</option>
								<option value="1">ASISTENTE DE LA EDUCACIÓN</option>
								<option value="2">DOCENTE</option>
								<option value="3">DOCENTE DIRECTIVO</option>
							</select>
						</td>
						<td>
							<span class="txtcampo">Cargo</span><br/>
							<select name="cargo" class="semi-square blanco" tabindex="2">
<?php
								$funcion->cargalista("cargo",$dat_persona->sexo,"personal");
?>
							</select>
						</td>
						<td>
							<span class="txtcampo">&nbsp;</span><br /></td>
						
					</tr>
					<tr class="celdaing">
						<td><span class="txtcampo">Carrera Docente</span><br />
							<select name="fcontrato" id="fcontrato" tabindex="4" class="semi-square blanco" onChange="cambio_formato()">
								<option value="0">Elegir Opción</option>
								<option value="si">Si</option>
								<option value="No">No</option>

							</select>
						</td>
						<td>
							<span class="txtcampo">Año Ingreso</span><br/>
								<input type="text" name="ingreso" value="<?php echo $funcion->esc_fecha($dat_persona->fnacimiento,0);?>" maxlength="10" class="input_dat_c"
									onkeypress="return ingfecha(this,event)" onblur="error_fnac=validafecha(fna.value)" tabindex="7"/>
						</td>
						<td>
						
						</td>
						</tr>
						<tr class="celdaing">
							<td>
								
							<span class="txtcampo">Fecha de Ingreso</span><br />
								<input type="text" name="finicio" value="<?php echo $funcion->esc_fecha($dat_persona->fnacimiento,0);?>" maxlength="10" class="input_dat_c"
									onkeypress="return ingfecha(this,event)" onblur="error_fnac=validafecha(fna.value)" tabindex="7"/>
							</td>
							<td>
								<span class="txtcampo">Fecha de Térmiono Contrato</span><br/>
								<input type="text" name="finicio" value="<?php echo $funcion->esc_fecha($dat_persona->fnacimiento,0);?>" maxlength="10" class="input_dat_c"
									onkeypress="return ingfecha(this,event)" onblur="error_fnac=validafecha(fna.value)" tabindex="7"/>
							</td>
							<td>
								
							</td>
						</tr>
						<tr class="celdaing">
							<td>
								<span class="txtcampo">R.B.M.N.</span><br/>
								<input type="text" name="fingreso" value="<?php echo $funcion->esc_fecha($dat_persona->fnacimiento,0);?>" maxlength="10" class="input_dat_c"
									onkeypress="return ingfecha(this,event)" onblur="error_fnac=validafecha(fna.value)" tabindex="9"/>
							</td>
							<td>
								<span class="txtcampo">Tiene BRP Titulo</span><br/>
								<select name="">
									<option value="0">Elegir Opción</option>
									<option value="si">Si</option>
									<option value="No">No</option>
								</select>
							</td>
							<td>
								<span class="txtcampo">Tiene BRP Mencion</span><br/>
								<select name="">
									<option value="0">Elegir Opción</option>
									<option value="si">Si</option>
									<option value="No">No</option>
								</select>
							</td>
						</tr>
						<tr class="celdaing">
							<td colspan="3">
								<span class="txtcampo">Título Profesional</span><br/>
								<input type="text" name="fingreso" value="" maxlength="10" class="input_dat_m"
									onkeypress="return ingfecha(this,event)" onblur="error_fnac=validafecha(fna.value)" tabindex="9"/>
							</td>
						</tr>
						<tr class="celdaing">
							<td colspan="3">
								<span class="txtcampo">Mencion</span><br/>
								<input type="text" name="fingreso" value="" maxlength="10" class="input_dat_m"
									onkeypress="return ingfecha(this,event)" onblur="error_fnac=validafecha(fna.value)" tabindex="9"/>
							</td>
						</tr>
						<tr>
							<td colspan="3" style="border-bottom: 1px solid #000000; ">
								<span >Contrato de Reemplazo</span>
							</td>
						</tr>
						<tr>
							<td>
								<span class="txtcampo">Tipo de Reemplazo</span><br />
							<select name="treemplazo" id="treemplazo" tabindex="11" class="semi-square blanco" disabled="disabled">
								<option value="0">&nbsp;</option>
<?php
								$funcion->cargalista("contrato_reemplazo",$dat_persona->trun,"personal");
?>
							</select>
							</td>
							<td colspan="2">
								<span class="txtcampo">Reemplaza a</span><br />
								<select name="reemplazo" id="reemplazo" tabindex="12" class="semi-square blanco ancho_300" disabled="disabled">
									<option value="0">&nbsp;</option>
<?php
									$defaul=0;
									$sql="SELECT funcionario.id_funcionario,nom_pila,ape_paterno,ape_materno ";
									$sql.="FROM funcionario,funcionario_colegio ";
									$sql.="WHERE funcionario.id_funcionario=funcionario_colegio.id_funcionario and id_colegio='".$_SESSION["id_colegio"]."' ";
									$sql.="and vigente='si' ";
									$sql.="order by ape_paterno,ape_materno,nom_pila";
									
									$db = new MySQL("personal","","");
									$consulta = $db->consulta($sql);
									if($db->num_rows($consulta)>0)
										{
											while($row = $db->fetch_array($consulta))
												{
													echo '<option value="'.$row["id_funcionario"].'"';
													if($row["id_funcionario"]==$defaul)
														echo ' selected="selected" ';
													echo '>'.htmlentities($row["ape_paterno"]." ".$row["ape_materno"]." ".$row["nom_pila"],ENT_HTML5,"ISO-8859-1").'</option>'."\n";
												}
										}
									$db->LimpiarConsulta();
									$db->CerrarConexion();

?>
						
							</select>
							</td>
						</tr>
						<tr class="tr_button">
							<td class="celdaing2" colspan="3">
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
					<input type="hidden" name="id" value="<?php echo $dat_persona->id?>" />
					<input type="hidden" name="tipo" value="<?php echo $tipo?>" />
					<input type="hidden" name="area" value="personal" />
	 			</form>
		</div>
	</div>