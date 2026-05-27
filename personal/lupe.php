<?php
	require('../class/persona.php');
	require('../class/contrato.php');



	$num_cargo=1;
	$sql="SELECT id, id_funcionario, ano, id_colegio, id_cargo, hl, hnl, ht, orden ";
	$sql.="FROM funcionario_cargo ";
	$sql.="WHERE id_funcionario='1250' and id_colegio='9' and ano='2025'";
// 	echo $sql;

	$consulta = $db->consulta($sql);
	if($db->num_rows($consulta)>0)
	{
		
		while($row = $db->fetch_array($consulta))
		{
			$num_cargo++;
			$dat_cargo[$row["orden"]]["id"]			=$row["id"];
			$dat_cargo[$row["orden"]]["id_cargo"]	=$row["id_cargo"];
			$dat_cargo[$row["orden"]]["hl"]			=$row["hl"];
			$dat_cargo[$row["orden"]]["hnl"]		=$row["hnl"];
			$dat_cargo[$row["orden"]]["ht"]			=$row["ht"];
		}
	}
	$db->LimpiarConsulta();

	//horas lectivas
	$num_hn_lectiva=1;
	$sql="SELECT id, id_funcionario, ano, id_hora_no_lectiva, horas, id_colegio, orden ";
	$sql.="FROM funcionario_hora_no_lectiva ";
	$sql.="WHERE id_funcionario='$id' and id_colegio='".$_SESSION["id_colegio"]."' and ano='$ano'";
	$consulta = $db->consulta($sql);
	if($db->num_rows($consulta)>0)
	{
		
		while($row = $db->fetch_array($consulta))
		{
			$num_hn_lectiva++;
			$dat_hn_lectiva[$row["orden"]]["id"]					=$row["id"];
			$dat_hn_lectiva[$row["orden"]]["id_hora_no_lectiva"]	=$row["id_hora_no_lectiva"];
			$dat_hn_lectiva[$row["orden"]]["horas"]					=$row["horas"];
		}
	}
	$db->LimpiarConsulta();

	if($num_hn_lectiva<5)
		$num_hn_lectiva=5;
	//fn horas lectivas

	//no docentes
	$num_no_docente=1;
	$sql="SELECT id, id_funcionario, ano, id_colegio, id_cargo, ht, sueldo_base, orden, valor_hora ";
	$sql.="FROM funcionario_cargo_no_docente ";
	$sql.="WHERE id_funcionario='$id' and id_colegio='".$_SESSION["id_colegio"]."' and ano='$ano'";
	$consulta = $db->consulta($sql);
	if($db->num_rows($consulta)>0)
	{
		
		while($row = $db->fetch_array($consulta))
		{
			$num_no_docente++;
			$dat_no_docente[$row["orden"]]["id"]			=$row["id"];
			$dat_no_docente[$row["orden"]]["id_cargo"]		=$row["id_cargo"];
			$dat_no_docente[$row["orden"]]["valor_hora"]	=$row["valor_hora"];
			$dat_no_docente[$row["orden"]]["ht"]			=$row["ht"];
			$dat_no_docente[$row["orden"]]["sueldo_base"]	=$row["sueldo_base"];
		}
	}
	$db->LimpiarConsulta();

	if($num_no_docente<5)
		$num_no_docente=5;
	//no docentes

	$sql="SELECT `id_funcionario`, `id_colegio`, `id_ccosto`, `id_cargo`, `fec_ingreso`, `fec_firma_contrato`, ";
	$sql.="`fec_inicio_contrato`, `sueldo`, `articulo_22`, `bh_planta`, `id_contrato_tipo`, `fec_fin_contrato`, ";
	$sql.="`id_contrato_formato`, `id_contrato_reemplazo`, `reemplazo` ";
	$sql.="FROM `funcionario_contrato` ";
	$sql.="WHERE id_funcionario = '$id' AND id_colegio = '".$_SESSION["id_colegio"]."'"; 
	
	$db = new MySQL("personal","","");
	$consulta = $db->consulta($sql);
	if($db->num_rows($consulta)==1)
	{
		$row = $db->fetch_array($consulta);
		
		$dato["sueldo"]					=$row["sueldo"];
	}
	else
	{
		$dato["sueldo"]					="0";
	}

	$sql="SELECT `id_funcionario`, `id_colegio`, `ano`, `turno01`, `turno02`, `turno03`, `turno04`, `detalle` ";
	$sql.="FROM `funcionario_turnos` ";
	$sql.="WHERE `id_funcionario`='$id' and `id_colegio`='".$_SESSION["id_colegio"]."' and `ano`='$ano'";
	$consulta = $db->consulta($sql);
	if($db->num_rows($consulta)==1)
	{
		$row = $db->fetch_array($consulta);
		
		$dato["turno01"]=$row["turno01"];
		$dato["turno02"]=$row["turno02"];
		$dato["turno03"]=$row["turno03"];
		$dato["turno04"]=$row["turno04"];
		$dato["detalle_turno"]=$row["detalle"];
		$dato["turnoto"]=$row["turno01"]+$row["turno02"]+$row["turno03"]+$row["turno03"];
	}
	else
	{
		$dato["turno01"]=0;
		$dato["turno02"]=0;
		$dato["turno03"]=0;
		$dato["turno04"]=0;
		$dato["detalle_turno"]="";
		$dato["turnoto"]=0;
	}

$sql="SELECT `id_funcionario`, `id_colegio`, `ano`, `tpedagogica01`, `tpedagogica02`, `tpedagogica03`, `detalle` ";
	$sql.="FROM `funcionario_tpedagogica` ";
	$sql.="WHERE `id_funcionario`='$id' and `id_colegio`='".$_SESSION["id_colegio"]."' and `ano`='$ano'";
	$consulta = $db->consulta($sql);
	if($db->num_rows($consulta)==1)
	{
		$row = $db->fetch_array($consulta);
		
		$dato["tpedagogica01"]=$row["tpedagogica01"];
		$dato["tpedagogica02"]=$row["tpedagogica02"];
		$dato["tpedagogica03"]=$row["tpedagogica03"];
		$dato["detalle"]=$row["detalle"];
		$dato["turnoto"]=$row["tpedagogica01"]+$row["tpedagogica02"]+$row["tpedagogica03"];
	}
	else
	{
		$dato["tpedagogica01"]=0;
		$dato["tpedagogica02"]=0;
		$dato["tpedagogica03"]=0;
		$dato["detalle"]="";
		$dato["tpedagogicato"]=0;
	}

	$sql="SELECT id_hlectivas, id_funcionario, ano, hl_01, hl_02, hl_03, hl_04 ";
	$sql.="FROM funcionario_hlectivas ";
	$sql.="WHERE id_funcionario='$id' and ano='$ano' and id_colegio='".$_SESSION["id_colegio"]."'";
	$consulta = $db->consulta($sql);
	if($db->num_rows($consulta)==1)
	{
		$row = $db->fetch_array($consulta);
		
		$dato_hl[1]=$row["hl_01"];
		$dato_hl[2]=$row["hl_02"];
		$dato_hl[3]=$row["hl_03"];
		$dato_hl[4]=$row["hl_04"];
		$dato_hl[99]=$row["hl_01"]+$row["hl_02"]+$row["hl_03"]+$row["hl_04"];
	}
	else
	{
		$dato_hl[1]=0;
		$dato_hl[2]=0;
		$dato_hl[3]=0;
		$dato_hl[4]=0;
		$dato_hl[99]=0;
	}

	$db->CerrarConexion();

?>
	<!--<link rel="stylesheet" href="../css/bootstrap.min.css" />-->

	<link rel="stylesheet" href="../css/bootstrap.min.css" />
	<script src="../js/bootstrap.bundle.min.js"></script>
	<script src="https://ajax.googleapis.com/ajax/libs/jquery/2.1.1/jquery.min.js"></script>

	<script type="text/javascript" src="../js/validar.js" ></script>
	<script type="text/javascript" src="../js/ccosto_cargo.js"></script>
	<script type="text/javascript">
		var agregar=1;
		var num_hn_lectiva=<?php echo $num_hn_lectiva;?>;
		
		function valida()
			{
				var error="";
				/*
				if(document.formulario.nom.value.length==0)		error+="\n- Falta nombre";
				if(document.formulario.apa.value.length==0)		error+="\n- Falta apellido paterno";
				if(document.formulario.ama.value.length==0)		error+="\n- Falta apellido materno";
				if(document.formulario.run.value.length==0)		error+="\n- Falta R.U.N.";
				if(!error_rut)									error+="\n- R.U.N. no valido";
				if(!error_fnac)									error+="\n- Fecha de nacimiento no valida";
				if(document.formulario.chfallecio.checked)
				if(!error_ffal)
					error+="\n- Fecha de fallecimiento no valida";
					*/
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
		
		function suma_hnl()
		{
			var total=0;
			
			for(i=1;i<=num_hn_lectiva;i++)
				total+=Number(document.getElementById("honl2" + i).value);
			
			document.getElementById("v_hnl0").value=total;
		}
		
		function borrar_hnl(fila)
		{
			var combo = document.getElementById("honl1" + fila);
			var selected = combo.options[combo.selectedIndex].text;
			var opcion = confirm("Horas no Lectivas \nConfirma borrar " + selected);
			if(opcion == true)
			{
				document.getElementById("seccion").value	="honl";
				document.getElementById("borrar").value		=document.getElementById("honl0" + fila).value;
				document.getElementById("formulario").submit();
			}
		}
		
		function valida_hnl()
		{
			if(document.getElementById("hpnl").value==document.getElementById("v_hnl0").value)
			{
				document.getElementById("seccion").value	="honl";
				document.getElementById("borrar").value		=0;
				document.getElementById("formulario").submit();
			}
			else
				alert("Total de horas no lectivas no coincide con lo informado en horario");
		}
		
		function borrar_asignacion(fila)
		{
			var combo = document.getElementById("asig1" + fila);
			var selected = combo.options[combo.selectedIndex].text;
			var opcion = confirm("Funciones Complementarias y Asignaciones \nConfirma borrar " + selected);
			if(opcion == true)
			{
				document.getElementById("seccion").value	="asig";
				document.getElementById("borrar").value		=document.getElementById("asig0" + fila).value;
				document.getElementById("formulario").submit();
			}
		}
		
		function valida_asig()
		{
			document.getElementById("seccion").value	="asig";
			document.getElementById("borrar").value		=0;
			document.getElementById("formulario").submit();
		}
		
		function borrar_nodo(fila)
		{
			var combo = document.getElementById("nodo1" + fila);
			var selected = combo.options[combo.selectedIndex].text;
			var opcion = confirm("Otros cargos No Docentes\nConfirma borrar " + selected);
			if(opcion == true)
			{
				document.getElementById("seccion").value	="nodo";
				document.getElementById("borrar").value		=document.getElementById("nodo0" + fila).value;
				document.getElementById("formulario").submit();
			}
		}
		
		function valida_nodo()
		{
			document.getElementById("seccion").value	="nodo";
			document.getElementById("borrar").value		=0;
			document.getElementById("formulario").submit();
		}
		
		function borrar_cargo(fila)
		{
			var combo = document.getElementById("carg1" + fila);
			var selected = combo.options[combo.selectedIndex].text;
			var opcion = confirm("Otros Cargos Docentes\nConfirma borrar " + selected);
			if(opcion == true)
			{
				document.getElementById("seccion").value	="carg";
				document.getElementById("borrar").value		=document.getElementById("carg0" + fila).value;
				document.getElementById("formulario").submit();
			}
		}
		
		function cr_cal_vhora(fila)
		{
			var ht,sb;
			var total_ht=0;
			var total_sb=0;
			var i;
			var vh	=Number(document.getElementById("nodo2" + fila).value);
			var ht	=Number(document.getElementById("nodo3" + fila).value);
			var paso=vh * ht;
			document.getElementById("nodo4" + fila).value=paso;
			document.getElementById("ndmu4" + fila).value=paso;
			
			for(i=1;i<=<?php echo $num_no_docente;?>;i++)
			{
				ht	=Number(document.getElementById("nodo3" + i).value);
				sb	=Number(document.getElementById("nodo4" + i).value);
				
				total_ht+=ht;
				total_sb+=sb;
			}
			
			document.getElementById("cr_t_ht").value		=total_ht;
			document.getElementById("cr_t_sbase").value		=total_sb;
		}
		
		function valida_cargo()
		{
			document.getElementById("seccion").value	="carg";
			document.getElementById("borrar").value		=0;
			document.getElementById("formulario").submit();
		}
		
		function gab_hl()
		{
			document.getElementById("seccion").value	="gab_hl";
			document.getElementById("borrar").value		=0;
			document.getElementById("formulario").submit();
		}
		
		function cal_vhora()
		{
			var hl=0;
			var hnl=0;
			var ht=0;
			var sb=0;
<?php
			$pl=$hor_tra["hpl_num"] + $hor_tra["hpnl_num"];
			$pv=round($dato["sueldo"]/$pl, 0);
?>
			var sueldo=<?php echo $pv;?>;
			
			var total_hl=0;
			var total_hnl=0;
			var total_ht=0;
			var total_sbase=0;
			
			for(i=1;i<=<?php echo $num_cargo;?>;i++)
			{
				hl	=Number(document.getElementById("carg2" + i).value);
				hnl	=Number(document.getElementById("carg3" + i).value);
				ht	=hl + hnl;
				sb	=Math.round(ht * sueldo);
				
				document.getElementById("carg4" + i).value=ht;
				document.getElementById("carg5" + i).value=sb;
				
				total_hl+=hl;
				total_hnl+=hnl;
				total_ht+=ht;
				total_sbase+=sb;
			}
			
			document.getElementById("t_hl").value		=total_hl;
			document.getElementById("t_hnl").value		=total_hnl;
			document.getElementById("t_ht").value		=total_ht;
			document.getElementById("t_sbase").value	= Math.round(total_sbase);
		}
		
		function cal_hl()
		{
			var total=0;
			var i,paso;
			for(i=1;i<=4;i++)
			{
				total+=Number(document.getElementById("hlectiva0" + i).value);
			}
			
			document.getElementById("hlectiva_t").value=total;
		}
		
		function agregar_fila()
		{
			num_hn_lectiva++;
			
			event.preventDefault();
			$.ajax({
				url: '../personal/agregar_div.php',
				type: 'post',
				data: {nhnl: num_hn_lectiva},
				success: function(response){
					$("#hnl tbody:last-child").before(response);
				}
			});
			
			agregar++;
		}
		
		function guarda_turnos()
		{
			document.getElementById("formulario").action="../personal/grabar_turnos.php";
			document.getElementById("formulario").submit();
		}
		
		function suma_turno()
		{
			var i;
			var total=0;
			for(i=1;i<=4;i++)
				total+=Number(document.getElementById("turno0" + i).value);
			document.getElementById("turno_total").value=total;
		}
		
		function guarda_tpedagogica()
		{
			document.getElementById("formulario").action="../personal/grabar_tpedagogica.php";
			document.getElementById("formulario").submit();
		}
		
		function suma_tpedagogica()
		{
			var total=0;			
			total=Number(document.getElementById("tpedagogica01").value) + Number(document.getElementById("tpedagogica02").value) + Number(document.getElementById("tpedagogica03").value);			
			document.getElementById("tpedagogicato").value=total;
		}
		
function SumahlAcordeonPrueba(num_cargo, sufijo) {
  let total_hl = 0;
  for (let i = 1; i <= num_cargo + 2; i++) {
    const input = document.getElementById("carg2" + i);
    if (input) {
      const valor = parseFloat(input.value) || 0;
      total_hl += valor;
    }
  }

  const inputTotal = document.getElementById("t_hl" + sufijo);
  if (inputTotal) {
    inputTotal.value = total_hl;
  }
}
	</script>

	<style type="text/css">
		.tabla{
			
			margin: 0px auto;
			width: 95%;
			background-color: #EAEAFF;
		}
		
		.tabla th{
			background-color: #6633CC;
			text-align: center;
			color: #FFFFFF;
			vertical-align: middle;
			font-size: 12px;
		}
			
		}
	</style>

	<div style="border: 1px solid #000000; padding: 16px;">
		<div style="text-align: center; font-size: 18px;  font-weight: bold;">
			<span>
				<?php echo htmlentities($dat_persona->nombre,ENT_HTML5,"ISO-8859-1").' '.htmlentities($dat_persona->apaterno,ENT_HTML5,"ISO-8859-1").' '.htmlentities($dat_persona->amaterno,ENT_HTML5,"ISO-8859-1");?>
			</span>
		</div>
		<div>
			<form action="../personal/grabar_det_contrato.php" name="formulario" id="formulario" method="post">
				<input type="hidden" name="seccion" id="seccion" value=""/>
				<input type="hidden" name="borrar" id="borrar" value=""/>
				
				<div class="row mt-3">
					<div class="col-md-4">
						<label for="ano" class="form-label">Año</label>
						<select name="ano" id="ano" tabindex="4" class="form-select">
<?php
							for($i=2023;$i<=2025;$i++)
							{
								echo '<option value="'.$i.'"';
								if($ano==$i)
									echo ' selected';
								echo '>'.$i.'</option>';
							}
?>
						</select>
					</div>
					
					<div class="col-md-4">
						<label for="hpl" class="form-label">Horas Pedagógicas Lectivas</label>
						<input type="text" name="hpl" id="hpl" maxlength="8" readonly 
							value="<?php echo $hor_tra["hpl_num"];?>" class="form-control"/>
					</div>
					
					<div class="col-md-4">
						<label for="hpnl" class="form-label">Horas no Lectivas</label>
						<input type="text" name="hpnl" id="hpnl" maxlength="8" readonly 
							value="<?php echo $hor_tra["hpnl_num"];?>" class="form-control"/>
					</div>
					
				</div>
				
				<div class="row mt-3">
					<!-- Default Accordion -->
					<div class="accordion" id="accordionExample">
						
						
						<!--//05***************************************************************************************-->
						<!--//05***************************************************************************************-->
						
						
						<!--01***************************************************************************************-->
                        <!--01***************************************************************************************-->
						<!--02***************************************************************************************-->
						
                            <div class="accordion-item">
                              <h2 class="accordion-header" id="heading_8">
                                <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_8" aria-expanded="true" aria-controls="collapse_8">
                                  Acordeón de ejemplo
                                </button>
                              </h2>
                              <div id="collapse_8" class="accordion-collapse collapse show" aria-labelledby="heading_8" data-bs-parent="#accordionExample">
                                <div class="accordion-body">
                                  <div class="card-body" style="background-color: #EBEBEB">
                                    <table class="table table-striped" style="width: 100%">
                                      <thead>
                                        <tr class="text-center">
                                          <th>#</th>
                                          <th></th>
                                          <th>Cargo</th>
                                          <th>Valor por hora</th>
                                          <th>HL</th>
                                          <th>ELC</th>
                                          <th>PJ</th>
                                          <th>JD</th>
                                          <th>COR</th>
                                          <th>TC</th>
                                          <th>CICLO</th>
                                          <th>HNL</th>
                                        </tr>
                                      </thead>
                                      <tbody>
                            <?php
                            for($i=1; $i <= $num_cargo + 2; $i++) {
                              $st_i = str_repeat("0", 2 - strlen($i)) . $i;
                            
                              if (!isset($dat_cargo[$i]["id"]))        $dat_cargo[$i]["id"] = 0;
                              if (!isset($dat_cargo[$i]["id_cargo"]))  $dat_cargo[$i]["id_cargo"] = 0;
                              if (!isset($dat_cargo[$i]["hl"]))        $dat_cargo[$i]["hl"] = "";
                              if (!isset($dat_cargo[$i]["hnl"]))       $dat_cargo[$i]["hnl"] = "";
                              if (!isset($dat_cargo[$i]["ht"]))        $dat_cargo[$i]["ht"] = "";
                            ?>
                                        <tr>
                                          <td><?= $i ?></td>
                                          <td>
                                            <input type="hidden" name="carg<?php echo $st_i;?>00" id="carg0<?php echo $i;?>" value="<?php echo $dat_cargo[$i]["id"];?>" />
                                          </td>
                                          <td>
                                            <select name="carg<?php echo $st_i;?>01" id="carg1<?php echo $i;?>" class="form-select">
                                              <option value="0">&nbsp;</option>
                            <?php
                            $sql = "SELECT id_cargo, nom_cargo FROM cargo WHERE ccosto='2811' ORDER BY nom_cargo";
                            $db = new MySQL("personal", "", "");
                            $consulta = $db->consulta($sql);
                            if ($db->num_rows($consulta) > 0) {
                              while ($row = $db->fetch_array($consulta)) {
                                $selected = ($dat_cargo[$i]["id_cargo"] == $row["id_cargo"]) ? "selected" : "";
                                echo "<option value='{$row["id_cargo"]}' $selected>" . htmlentities($row["nom_cargo"], ENT_HTML5, "ISO-8859-1") . "</option>";
                              }
                            }
                            $db->LimpiarConsulta();
                            ?>
                                            </select>
                                          </td>
                                          <td class="text-center">
                                            <input type="text" name="vhor<?php echo $st_i;?>02" id="carg6<?php echo $i;?>" value="<?php echo number_format($pv, 0, ',', '.');?>"
                                              readonly class="form-control text-center" style="width: 70px;" />
                                          </td>
                                          <td class="text-center">
                                            <input type="text" name="carg<?php echo $st_i;?>02" id="carg2<?php echo $i;?>" value="<?php echo $dat_cargo[$i]["hl"];?>"
                                              onKeyPress="return ingdecimal(event,this)"
                                              onblur="SumahlAcordeonPrueba(<?php echo $num_cargo; ?>, '_8')"
                                              class="form-control text-center" style="width: 70px;" />
                                          </td>
                                          <td class="text-center"><input type="text" class="form-control text-center" style="width: 70px;" /></td>
                                          <td class="text-center"><input type="text" class="form-control text-center" style="width: 70px;" /></td>
                                          <td class="text-center"><input type="text" class="form-control text-center" style="width: 70px;" /></td>
                                          <td class="text-center"><input type="text" class="form-control text-center" style="width: 70px;" /></td>
                                          <td class="text-center"><input type="text" class="form-control text-center" style="width: 70px;" /></td>
                                          <td class="text-center"><input type="text" class="form-control text-center" style="width: 70px;" /></td>
                                          <td class="text-center">
                                            <input type="text" name="carg<?php echo $st_i;?>03" id="carg3<?php echo $i;?>" value="<?php echo $dat_cargo[$i]["hnl"]; ?>"
                                              onKeyPress="return ingdecimal(event,this)" class="form-control text-center" style="width: 70px;" />
                                          </td>
                                        </tr>
                            <?php } ?>
                                      </tbody>
                                      <tfoot>
                                        <tr>
                                          <td colspan="3">
                                            <span style="font-size:10px;">
                                              <i class="fa fa-trash-o"></i> Borrar Cargo
                                            </span>
                                          </td>
                                          <td style="text-align:right;">Total</td>
                                          <td>
                                            <input name="t_hl" id="t_hl_8" type="text" readonly value="0" class="form-control text-center" style="width: 70px;" />
                                          </td>
                                          <td colspan="7"></td>
                                        </tr>
                                        <tr>
                                          <td colspan="12" style="text-align: center; padding: 10px 0px;">
                                            <button type="button" class="btn btn-primary" onClick="valida_cargo()">Guardar</button>
                                          </td>
                                        </tr>
                                      </tfoot>
                                    </table>
                                  </div>
                                </div>
                              </div>
                            </div>
						
						
						
						
						
						
						
						
						
					</div>
					<!-- End Default Accordion Example -->
				</div>
				
				
				<input type="hidden" name="id" value="<?php echo $dat_persona->id?>" />
				<input type="hidden" name="tipo" value="<?php echo $tipo?>" />
				<input type="hidden" name="area" value="personal" />
			</form>
		</div>
	</div>
	<script type="application/javascript">
		cal_vhora();
		suma_hnl();
		cr_cal_vhora(1);
		suma_turno();
		suma_tpedagogica();
	</script>

	<!--JS propios-->
	<script src="../js/jquery-3.6.0.min.js"></script>
	<script src="../js/bootstrap.bundle.min.js"></script>
	<script src="../assets/js/validar_formulario.js"></script>
	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.bundle.min.js" integrity="sha384-MrcW6ZMFYlzcLA8Nl+NtUVF0sA7MsXsP1UyJoMp4YLEuNSfAP+JcXn/tWtIaxVXM" crossorigin="anonymous"></script>
