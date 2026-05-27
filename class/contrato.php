<?php
class contrato
	{
		public function __construct()
			{
			}//fin funcion contrato
		
		function carga_horario($id_funcionario,$ano) //carga array con horario de empleado
			{
				$db = new MySQL("personal","","");
				$sql="SELECT * FROM funcionario_horario WHERE id_funcionario='$id_funcionario' and id_colegio='".$_SESSION["id_colegio"]."' and ano='$ano'";
				$consulta = $db->consulta($sql);
				if($db->num_rows($consulta)>0)
					{
						while($row = $db->fetch_array($consulta))
							{
								$horario[$row["dia"]][1]=substr($row["m_inicio"],0,5);
								$horario[$row["dia"]][2]=substr($row["m_fin"],0,5);
								$horario[$row["dia"]][3]=substr($row["t_inicio"],0,5);
								$horario[$row["dia"]][4]=substr($row["t_fin"],0,5);
							}
					}
				else
					{
						for($dia=1;$dia<=7;$dia++)
							for($col=1;$col<=4;$col++)
								$horario[$dia][$col]="00:00";
					}
				$db->LimpiarConsulta();
				$db->CerrarConexion();
				return $horario;
			}//fin carga_horario
		
		function carga_horas_trabajo($id_funcionario,$ano) //carga array con hora de trabajo
			{
				$db = new MySQL("personal","","");
				$sql="SELECT * FROM funcionario_anexo WHERE id_funcionario='$id_funcionario' and id_colegio='".$_SESSION["id_colegio"]."' and ano='$ano'";
				$consulta = $db->consulta($sql);
				if($db->num_rows($consulta)>0)
					{
						while($row = $db->fetch_array($consulta))
							{
								$hor_tra["htotal"]=substr($row["htotal"],0,5);
								$hor_tra["hpl_num"]=$row["hpl_num"];
								$hor_tra["hpl_cro"]=substr($row["hpl_cro"],0,5);
								$hor_tra["hpnl_num"]=$row["hpnl_num"];
								$hor_tra["hpnl_cro"]=substr($row["hpnl_cro"],0,5);
								$hor_tra["colacion"]=$row["colacion"];
							}
					}
				else
					{
						$hor_tra["htotal"]="00:00";
						$hor_tra["hpl_num"]="";
						$hor_tra["hpl_cro"]="00:00";
						$hor_tra["hpnl_num"]="";
						$hor_tra["hpnl_cro"]="00:00";
						$hor_tra["colacion"]=0;
					}
				$db->LimpiarConsulta();
				$db->CerrarConexion();
				return $hor_tra;
			}//fin carga_horas_trabajo
		
		function carga_contrato($id_funcionario)	//carga array contrato
			{
				//id_funcionario 	id_colegio 	id_ccosto 	id_cargo 	fec_ingreso 	fec_firma_contrato 	fec_inicio_contrato 	sueldo 	articulo_22 	bh_planta 	id_contrato_tipo 	fec_fin_contrato 	id_contrato_formato 	id_contrato_reemplazo 	reemplazo 
				
				$db = new MySQL("personal","","");
				$sql="SELECT * FROM funcionario_contrato WHERE id_funcionario ='$id_funcionario' AND id_colegio ='".$_SESSION["id_colegio"]."'";
				$consulta = $db->consulta($sql);
				if($db->num_rows($consulta)>0)
					{
						while($row = $db->fetch_array($consulta))
							{
								/*
								$contrato_dat["id_funcionario"]
									
								$contrato_dat["id_colegio"]
								
								$contrato_dat["id_ccosto"]
								
								$contrato_dat["id_cargo"]
									
								$contrato_dat["fec_ingreso"]
									
								$contrato_dat["fec_firma_contrato"]
								
								$contrato_dat["fec_inicio_contrato"]
									
								$contrato_dat["sueldo"]
									
								$contrato_dat["articulo_22"]
									
								$contrato_dat["bh_planta"]
									
								$contrato_dat["id_contrato_tipo"]
									
								$contrato_dat["fec_fin_contrato"]
								
								$contrato_dat["id_contrato_formato 	id_contrato_reemplazo 	reemplazo "]
									
								$contrato_dat["id_contrato_formato 	id_contrato_reemplazo 	reemplazo "]
								*/
								
							}
					}
				else
					{
						$hor_tra["htotal"]="00:00";
						$hor_tra["hpl_num"]="";
						$hor_tra["hpl_cro"]="00:00";
						$hor_tra["hpnl_num"]="";
						$hor_tra["hpnl_cro"]="00:00";
						$hor_tra["colacion"]=0;
					}
				$db->LimpiarConsulta();
				$db->CerrarConexion();
			}//fin carga array contrato
			
			
			
			
			
            function obtenerContratosCombo() {
                    $db = new MySQL("personal", "", "");
                
                    $id_funcionario = isset($GLOBALS['id']) ? (int)$GLOBALS['id'] : 0;
                    $id_colegio = isset($_SESSION['id_colegio']) ? (int)$_SESSION['id_colegio'] : 0;
                
                    $sqlCcosto = "SELECT id_ccosto FROM funcionario_contrato WHERE id_funcionario = '$id_funcionario' AND id_colegio = '$id_colegio'";
                    $resCcosto = $db->consulta($sqlCcosto);
                    $rowCcosto = $db->fetch_array($resCcosto);
                
                    if (!$rowCcosto) {
                        echo '<option value="">No hay centro de costo asignado</option>';
                        return;
                    }
                
                    $id_ccosto = (int)$rowCcosto['id_ccosto'];
                
                    $sqlContratos = "SELECT c.id_contrato, c.nombre_contrato 
                                     FROM contrato c
                                     INNER JOIN contrato_ccosto cc ON c.id_contrato = cc.id_contrato
                                     WHERE cc.id_ccosto = '$id_ccosto' AND c.eliminado = 0
                                     ORDER BY c.nombre_contrato ASC";
                
                    $resContratos = $db->consulta($sqlContratos);
                
                    echo '<option value="">-- Selecciona un contrato --</option>';
                
                    if ($db->num_rows($resContratos) > 0) {
                        $valorSeleccionado = isset($GLOBALS["dato"]["id_contrato"]) ? (int)$GLOBALS["dato"]["id_contrato"] : 0;
                
                        while ($row = $db->fetch_array($resContratos)) {
                            $id_contrato = (int)$row['id_contrato'];
                            $nombre_contrato = htmlspecialchars($row['nombre_contrato'], ENT_QUOTES | ENT_HTML5, 'ISO-8859-1');
                            $selected = ($id_contrato == $valorSeleccionado) ? ' selected' : '';
                            echo "<option value=\"$id_contrato\"$selected>$nombre_contrato</option>";
                        }
                    } else {
                        echo '<option value="">No hay contratos disponibles</option>';
                    }
                
                    $db->LimpiarConsulta();
                    $db->CerrarConexion();
                }

		
		
			
			
			     //   function cargalistaContratos() {
        //                 $db = new MySQL("personal", "", "");
        //                 // Recuperar valor seleccionado si existe
        //                 $valorSeleccionado = isset($GLOBALS["dato"]["id_contrato"]) ? $GLOBALS["dato"]["id_contrato"] : '';
                    
        //                 $sql = "SELECT id_contrato, nombre_contrato FROM contrato ORDER BY id_contrato ASC";
                        
        //                 $resultado = $db->consulta($sql);
                    
        //                 echo '<option value="">-- Selecciona un contrato --</option>';
                    
        //                 if ($db->num_rows($resultado) > 0) {
        //                     while ($row = $db->fetch_array($resultado)) {
        //                         $id = (int)$row['id_contrato'];
        //                         $nombre = htmlspecialchars($row['nombre_contrato'], ENT_QUOTES | ENT_HTML5, 'ISO-8859-1');
                    
        //                         $selected = ($id == $valorSeleccionado) ? ' selected' : '';
        //                         echo "<option value=\"$id\"$selected>$nombre</option>";
        //                     }
        //                 } else {
        //                     echo '<option value="">No hay contratos disponibles</option>';
        //                 }
        //             }

	}
?>