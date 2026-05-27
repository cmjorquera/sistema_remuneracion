<?php
	class lib_clase
		{
			public $periodo;
			public $sub_periodo;
			public $inf_periodo;
			public $num_alumno;
			
			function lib_clase($cursando,$periodo)
				{
					$sql="SELECT * FROM periodo_anual WHERE ";
					$sql.="id_periodo_anual=(SELECT id_periodo_anual FROM cursando WHERE id_cursando='$cursando')";
						
					$db = new MySQL("personal","","");
					$consulta = $db->consulta($sql);
					if($db->num_rows($consulta)>0)
						{
							$row = $db->fetch_array($consulta);
							$this->periodo=$row;
							$p_periodo=$row["id_periodo_anual"];
						}
					else
						{
							$row["id_periodo_anual"]=0;
							$row["nom_periodo_anual"]="";
							$row["ano"]=0;
							$row["id_periodo"]=0;
							$row["id_colegio"]=0;
							$p_periodo=0;
							$this->periodo=$row;
						}
					$db->LimpiarConsulta();
					$this->d_sub_periodo($row["id_periodo_anual"]);

					$sql="SELECT * FROM periodo_sub WHERE id_pediodo_anual='$p_periodo' and periodo='$periodo'";
				
					$db = new MySQL("personal","","");
					$consulta = $db->consulta($sql);
					if($db->num_rows($consulta)>0)
						{
							$row = $db->fetch_array($consulta);
							$p_periodo=$row["id_periodo_sub"];
						}
					else
						$p_periodo=0;
					
					$this->d_inf_periodo($p_periodo);
					
					$sql="SELECT * FROM alumno_cursando WHERE id_cursando='$cursando'";
								
					$db = new MySQL("personal","","");
					$consulta = $db->consulta($sql);
					$this->num_alumno=$db->num_rows($consulta);
					return 1;
				}//fin lib_clase
			
			function d_sub_periodo($periodo)
				{
					$sql="SELECT * FROM periodo_sub WHERE id_periodo_sub='$periodo'";
					$db = new MySQL("personal","","");
					$consulta = $db->consulta($sql);
					if($db->num_rows($consulta)>0)
						{
							$row = $db->fetch_array($consulta);
							$this->sub_periodo=$row;
						}
					else
						{
							$row["id_periodo_sub"]=0;
							$row["id_pediodo_anual"]="";
							$row["periodo"]=0;
							$row["desde"]="0000-00-00";
							$row["hasta"]="0000-00-00";
							$this->sub_periodo=$row;
						}
					$db->LimpiarConsulta();
				}//fin d_sub_periodo
			
			function d_inf_periodo($periodo)
				{
					$i=0;
					$sql="SELECT * FROM periodo_informativas WHERE id_periodo_sub='$periodo' order by orden";
				
					$db = new MySQL("personal","","");
					$consulta = $db->consulta($sql);
					if($db->num_rows($consulta)>0)
						{
							$total=0;
							$n_periodo=0;
							while($row = $db->fetch_array($consulta))
								{
									$i++;
									$dip[$i]["id_periodo_sub"]=$row["id_periodo_sub"];
									$dip[$i]["nombre"]=$row["nombre"];
									$dip[$i]["num_notas"]=$row["num_notas"];
									$dip[$i]["color"]=$row["color"];
									$dip[$i]["desde"]=$row["desde"];
									$dip[$i]["hasta"]=$row["hasta"];
									$dip[$i]["orden"]=$row["orden"];
									$dip[$i]["id_periodo_inf"]=$row["id_periodo_inf"];
									$dip[$i]["editar"]=$row["editar"];
									$total+=$row["num_notas"];
									$n_periodo++;
								}
							$dip[0]["num_notas"]=$total;
						}
					$dip[0]["id_periodo_sub"]=$i;
					$this->inf_periodo=$dip;
					$db->LimpiarConsulta();
				}//fin d_sub_periodo
			
			function inasistencia($cursando)
				{
					$sql="SELECT * FROM inasistencia WHERE id_cursando='$cursando'";
     				$db = new MySQL("personal","","");
					$consulta = $db->consulta($sql);
					if($db->num_rows($consulta)>0)
 	  					{
 							while($row = $db->fetch_array($consulta))
 								{  	 	 	
 									$dato[$row["id_alumno"]][$row["id_periodo_inf"]]=$row["inasistencia"]; 									
 								}
 						}
 					$dato[0][0]=0;	
					$db->LimpiarConsulta();
					return $dato;
				}
				
			function tutoria($cursando)
				{
					$sql="SELECT * FROM tutoria WHERE id_cursando='$cursando'";
					$db = new MySQL("personal","","");
					$consulta = $db->consulta($sql);
					if($db->num_rows($consulta)>0)
						{
							while($row = $db->fetch_array($consulta))
								{
									$dato[$row["id_alumno"]][$row["id_periodo_inf"]]=$row["tutoria"];
								}
						}
					$dato[0][0]=0;	
					$db->LimpiarConsulta();
					return $dato;
				}
			
			function tutoria_resumen_fec_rango($cursando,$in_curso,$periodo,$fdesde="",$fhasta="")
				{
					$db = new MySQL("personal","","");
					if(($fdesde=="") && ($fhasta==""))
						{
							$sql="SELECT periodo_sub.* FROM periodo_sub,periodo_anual ";
							$sql.="WHERE periodo_sub.id_pediodo_anual=periodo_anual.id_periodo_anual ";
							$sql.="and periodo='$periodo' and id_colegio='".$_SESSION['id_colegio']."' ";
							$sql.="and YEAR(desde)='".date("Y")."'";
							$consulta = $db->consulta($sql);
							if($db->num_rows($consulta)>0)
								{
									$row = $db->fetch_array($consulta);
									$periodo_sub=$row["id_periodo_sub"];
									$desde=$row["desde"];
									$hasta=$row["hasta"];
								}
							$db->LimpiarConsulta();
						}
					else
						{
							$desde=$fdesde;
							$hasta=$fhasta;
						}
					
					//total de tutorias
					$sql="SELECT id_cursando,count(id_alumno) as total FROM tutorias_alumno_det ";
					$sql.="WHERE id_cursando in ($in_curso) ";
					if($periodo!=0)
						$sql.="and fecha>='$desde' and fecha<='$hasta' ";
					$sql.="group by id_cursando";
					
					$db = new MySQL("personal","","");
					$consulta = $db->consulta($sql);
					if($db->num_rows($consulta)>0)
						{
							while($row = $db->fetch_array($consulta))
								{
									$dato[$row["id_cursando"]]["tutorias"]=$row["total"];
								}
						}
					$db->LimpiarConsulta();
					

					
					//total alumnos
					$sql="SELECT id_cursando,count(id_alumno) as total ";
					$sql.="FROM alumno_cursando WHERE id_cursando in ($in_curso) GROUP BY id_cursando";
					$db = new MySQL("personal","","");
					$consulta = $db->consulta($sql);
					if($db->num_rows($consulta)>0)
						{
 							while($row = $db->fetch_array($consulta))
 								{  	 	 	
 									$dato[$row["id_cursando"]]["alumnos"]=$row["total"];
 								}
 						}
					$db->LimpiarConsulta();
					
					
					//alumnos con 0, 1 y mas 1
					for($ncur=1;$ncur<=count($cursando);$ncur++)
						{
							
							
							$sql="SELECT id_cursando,id_alumno,count(id_alumno_tut) as total FROM tutorias_alumno_det ";
							$sql.="WHERE id_cursando in (".$cursando[$ncur]["id"].") ";
							if($periodo!=0)
								$sql.="and fecha>='$desde' and fecha<='$hasta' ";
							$sql.="group by id_cursando,id_alumno ";
							$sql.="having total>='1' and total<='3'";
							$db = new MySQL("personal","","");
							$consulta = $db->consulta($sql);
							$dato[$cursando[$ncur]["idd"]]["alumno_13"]=$db->num_rows($consulta);
							$db->LimpiarConsulta();
							
							$sql="SELECT id_cursando,id_alumno,count(id_alumno_tut) as total FROM tutorias_alumno_det ";
							$sql.="WHERE id_cursando in (".$cursando[$ncur]["id"].") ";
							if($periodo!=0)
								$sql.="and fecha>='$desde' and fecha<='$hasta' ";
							$sql.="group by id_cursando,id_alumno ";
							$sql.="having total>='4' and total<='6'";
							
							$db = new MySQL("personal","","");
							$consulta = $db->consulta($sql);
							$dato[$cursando[$ncur]["idd"]]["alumno_46"]=$db->num_rows($consulta);
							$db->LimpiarConsulta();
							
							$sql="SELECT id_cursando,id_alumno,count(id_alumno_tut) as total FROM tutorias_alumno_det ";
							$sql.="WHERE id_cursando in (".$cursando[$ncur]["id"].") ";
							if($periodo!=0)
								$sql.="and fecha>='$desde' and fecha<='$hasta' ";
							$sql.="group by id_cursando,id_alumno ";
							$sql.="having total>='7'";
							
							$db = new MySQL("personal","","");
							$consulta = $db->consulta($sql);
							$dato[$cursando[$ncur]["idd"]]["alumno_7m"]=$db->num_rows($consulta);
							$db->LimpiarConsulta();
							
							$dato[$cursando[$ncur]["idd"]]["alumno_0"]=$dato[$cursando[$ncur]["idd"]]["alumnos"];
							$dato[$cursando[$ncur]["idd"]]["alumno_0"]-=$dato[$cursando[$ncur]["idd"]]["alumno_13"];
							$dato[$cursando[$ncur]["idd"]]["alumno_0"]-=$dato[$cursando[$ncur]["idd"]]["alumno_46"];
							$dato[$cursando[$ncur]["idd"]]["alumno_0"]-=$dato[$cursando[$ncur]["idd"]]["alumno_7m"];
						}
					return $dato;
				}
			
			function tutoria_resumen_fec($cursando,$in_curso,$periodo,$fdesde="",$fhasta="",$mas_uno="si")
				{
					$db = new MySQL("personal","","");
					if(($fdesde=="") && ($fhasta==""))
						{
							$sql="SELECT periodo_sub.* FROM periodo_sub,periodo_anual ";
							$sql.="WHERE periodo_sub.id_pediodo_anual=periodo_anual.id_periodo_anual ";
							$sql.="and periodo='$periodo' and id_colegio='".$_SESSION['id_colegio']."' ";
							$sql.="and YEAR(desde)='".date("Y")."'";
							$consulta = $db->consulta($sql);
							if($db->num_rows($consulta)>0)
								{
									$row = $db->fetch_array($consulta);
									$periodo_sub=$row["id_periodo_sub"];
									$desde=$row["desde"];
									$hasta=$row["hasta"];
								}
							$db->LimpiarConsulta();
						}
					else
						{
							$desde=$fdesde;
							$hasta=$fhasta;
						}
					
					//total de tutorias
					$sql="SELECT id_cursando,count(id_alumno) as total FROM tutorias_alumno_det ";
					$sql.="WHERE id_cursando in ($in_curso) ";
					if($periodo!=0)
						$sql.="and fecha>='$desde' and fecha<='$hasta' ";
					$sql.="group by id_cursando";
					
					$db = new MySQL("personal","","");
					$consulta = $db->consulta($sql);
					if($db->num_rows($consulta)>0)
						{
							while($row = $db->fetch_array($consulta))
								{
									$dato[$row["id_cursando"]]["tutorias"]=$row["total"];
								}
						}
					$db->LimpiarConsulta();
					

					
					//total alumnos
					$sql="SELECT id_cursando,count(id_alumno) as total ";
					$sql.="FROM alumno_cursando WHERE id_cursando in ($in_curso) GROUP BY id_cursando";
					$db = new MySQL("personal","","");
					$consulta = $db->consulta($sql);
					if($db->num_rows($consulta)>0)
						{
 							while($row = $db->fetch_array($consulta))
 								{  	 	 	
 									$dato[$row["id_cursando"]]["alumnos"]=$row["total"];
 								}
 						}
					$db->LimpiarConsulta();
					
					
					//alumnos con 0, 1 y mas 1
					for($ncur=1;$ncur<=count($cursando);$ncur++)
						{
							
							
							$sql="SELECT id_cursando,id_alumno,count(id_alumno_tut) as total FROM tutorias_alumno_det ";
							$sql.="WHERE id_cursando in (".$cursando[$ncur]["id"].") ";
							if($periodo!=0)
								$sql.="and fecha>='$desde' and fecha<='$hasta' ";
							$sql.="group by id_cursando,id_alumno ";
							if($mas_uno=="si")
								$sql.="having total='1'";
							else
								$sql.="having total>='1' and total<='7'";
							$db = new MySQL("personal","","");
							$consulta = $db->consulta($sql);
							$dato[$cursando[$ncur]["idd"]]["alumno_1"]=$db->num_rows($consulta);
							$db->LimpiarConsulta();
							
							$sql="SELECT id_cursando,id_alumno,count(id_alumno_tut) as total FROM tutorias_alumno_det ";
							$sql.="WHERE id_cursando in (".$cursando[$ncur]["id"].") ";
							if($periodo!=0)
								$sql.="and fecha>='$desde' and fecha<='$hasta' ";
							$sql.="group by id_cursando,id_alumno ";
							if($mas_uno=="si")
								$sql.="having total>'1'";
							else
								$sql.="having total>'7'";
							
							$db = new MySQL("personal","","");
							$consulta = $db->consulta($sql);
							$dato[$cursando[$ncur]["idd"]]["alumno_m"]=$db->num_rows($consulta);
							$db->LimpiarConsulta();
							
							$dato[$cursando[$ncur]["idd"]]["alumno_0"]=$dato[$cursando[$ncur]["idd"]]["alumnos"];
							$dato[$cursando[$ncur]["idd"]]["alumno_0"]-=$dato[$cursando[$ncur]["idd"]]["alumno_1"];
							$dato[$cursando[$ncur]["idd"]]["alumno_0"]-=$dato[$cursando[$ncur]["idd"]]["alumno_m"];
						}
					return $dato;
				}
			
			function tutoria_resumen($cursando,$in_curso,$periodo,$mas_uno="si")	//$mas_uno para 1 tutoria si	para 8 tutoria no 
				{
					//tutorias total
					/*$sql="SELECT id_cursando, sum(tutoria) AS total ";
					$sql.="FROM tutoria ";
					$sql.="WHERE id_cursando in ($in_curso) ";
					$sql.="GROUP BY id_cursando";
					*/
					$sql="SELECT periodo_sub.* FROM periodo_sub,periodo_anual ";
					$sql.="WHERE periodo_sub.id_pediodo_anual=periodo_anual.id_periodo_anual ";
					$sql.="and periodo='$periodo' and id_colegio='".$_SESSION['id_colegio']."' ";
					$sql.="and YEAR(desde)='".date("Y")."'";
					$db = new MySQL("personal","","");
					$consulta = $db->consulta($sql);
					if($db->num_rows($consulta)>0)
						{
							$row = $db->fetch_array($consulta);
							$periodo_sub=$row["id_periodo_sub"]; 
						}
					$db->LimpiarConsulta();
					 
					$st_periodo=$periodo==0 ? "" : "and id_periodo_sub='$periodo_sub' ";
					
					$sql="SELECT id_cursando,sum(tutoria) as total ";
					$sql.="FROM tutoria,periodo_informativas ";
					$sql.="WHERE id_cursando in ($in_curso) ";
					$sql.="and tutoria.id_periodo_inf=periodo_informativas.id_periodo_inf ";
					$sql.=$st_periodo;
					$sql.="group by id_cursando";
					
					$db = new MySQL("personal","","");
					$consulta = $db->consulta($sql);
					if($db->num_rows($consulta)>0)
						{
							while($row = $db->fetch_array($consulta))
								{  	 	 	
									$dato[$row["id_cursando"]]["tutorias"]=$row["total"];
								}
						}
					$db->LimpiarConsulta();

					//total alumnos
					$sql="SELECT id_cursando,count(id_alumno) as total ";
					$sql.="FROM alumno_cursando WHERE id_cursando in ($in_curso) GROUP BY id_cursando";
					$db = new MySQL("personal","","");
					$consulta = $db->consulta($sql);
					if($db->num_rows($consulta)>0)
						{
							while($row = $db->fetch_array($consulta))
								{  	 	 	
									$dato[$row["id_cursando"]]["alumnos"]=$row["total"];
								}
						}
					$db->LimpiarConsulta();
					
					//alumnos con 0, 1 y mas 1
					for($ncur=1;$ncur<=count($cursando);$ncur++)
						{							
						/*	$sql="SELECT id_cursando,id_alumno, sum(tutoria) AS total ";
							$sql.="FROM tutoria WHERE id_cursando in (".$cursando[$ncur]["id"].") GROUP BY id_cursando,id_alumno ";
							$sql.="having total=0";
						*/	
							$sql="SELECT id_cursando,id_alumno,sum(tutoria) as total ";
							$sql.="FROM tutoria,periodo_informativas ";
							$sql.="WHERE id_cursando in (".$cursando[$ncur]["id"].") ";
							$sql.="and tutoria.id_periodo_inf=periodo_informativas.id_periodo_inf ";
							$sql.=$st_periodo;
							$sql.="group by id_cursando,id_alumno ";
							$sql.="having total=0";
							
							$db = new MySQL("personal","","");
							$consulta = $db->consulta($sql);
							$dato[$cursando[$ncur]["idd"]]["alumno_0"]=$db->num_rows($consulta);
							$db->LimpiarConsulta();
							
						/*	$sql="SELECT id_cursando,id_alumno, sum(tutoria) AS total ";
							$sql.="FROM tutoria WHERE id_cursando in (".$cursando[$ncur]["id"].") GROUP BY id_cursando,id_alumno ";
							$sql.="having total=1";
						*/	
							$sql="SELECT id_cursando,id_alumno,sum(tutoria) as total ";
							$sql.="FROM tutoria,periodo_informativas ";
							$sql.="WHERE id_cursando in (".$cursando[$ncur]["id"].") ";
							$sql.="and tutoria.id_periodo_inf=periodo_informativas.id_periodo_inf ";
							$sql.=$st_periodo;
							$sql.="group by id_cursando,id_alumno ";
							if($mas_uno=="si")
								$sql.="having total=1";
							else
								$sql.="having total>=1 and total<=7";
							
							$db = new MySQL("personal","","");
							$consulta = $db->consulta($sql);
							$dato[$cursando[$ncur]["idd"]]["alumno_1"]=$db->num_rows($consulta);
							$db->LimpiarConsulta();
							
						/*	$sql="SELECT id_cursando,id_alumno, sum(tutoria) AS total ";
							$sql.="FROM tutoria WHERE id_cursando in (".$cursando[$ncur]["id"].") GROUP BY id_cursando,id_alumno ";
							$sql.="having total>1";
						*/	
							$sql="SELECT id_cursando,id_alumno,sum(tutoria) as total ";
							$sql.="FROM tutoria,periodo_informativas ";
							$sql.="WHERE id_cursando in (".$cursando[$ncur]["id"].") ";
							$sql.="and tutoria.id_periodo_inf=periodo_informativas.id_periodo_inf ";
							$sql.=$st_periodo;
							$sql.="group by id_cursando,id_alumno ";
							if($mas_uno=="si")
								$sql.="having total>1";
							else
								$sql.="having total>7";
							
							$db = new MySQL("personal","","");
							$consulta = $db->consulta($sql);
							$dato[$cursando[$ncur]["idd"]]["alumno_m"]=$db->num_rows($consulta);
							$db->LimpiarConsulta();
						}
					
					return $dato;
				}
			
			function atraso($cursando)
				{
					$sql="SELECT * FROM atraso WHERE id_cursando='$cursando'";
					$db = new MySQL("personal","","");
					$consulta = $db->consulta($sql);
					if($db->num_rows($consulta)>0)
						{
							while($row = $db->fetch_array($consulta))
								{  	 	 	
									$dato[$row["id_alumno"]][$row["id_periodo_inf"]]=$row["atraso"];
								}
						}
 					$dato[0][0]=0;	
					$db->LimpiarConsulta();
					return $dato;
				}
			
			function aformativo($cursando,$aformativo,$periodo)
				{
					$sql="SELECT * FROM aformativo_alumno ";
					$sql.="WHERE id_cursando='$cursando' and id_aformativo='$aformativo' ";
					$sql.="and id_periodo_sub='$periodo'";
     				$db = new MySQL("personal","","");
					$consulta = $db->consulta($sql);
					if($db->num_rows($consulta)>0)
 	  					{
 							while($row = $db->fetch_array($consulta))
 								{  	 	 	
 									$dato[$row["id_alumno"]][$row["id_periodo_inf"]][0]=$row["aformativo"];
 									$dato[$row["id_alumno"]][$row["id_periodo_inf"]][1]=$row["concepto"];
 								}
 						}
 					$dato[0][0][0]=0;	
					$db->LimpiarConsulta();
					return $dato;
				}
			
			function notas($alumno,$id_det,$periodo)
				{
					$sql="SELECT * FROM notas WHERE id_alumno='$alumno' AND id_plan_detalle='$id_det' AND id_periodo_sub='$periodo'";
					$db = new MySQL("personal","","");  
					$consulta = $db->consulta($sql);      
			    	if($db->num_rows($consulta)>0)
				   		$row = $db->fetch_array($consulta);
				   	else
				   		{
				   			for($i=1;$i<=24;$i++)
				   				$row[$i]="0";
			   				for($i=1;$i<=9;$i++)
				   				$row["pi0".$i]="0";
				   			$row["promedio"]="0";
				   		}	
					$db->LimpiarConsulta();
			
					return $row;			
				}
				
			function distribucion($id_det)  // carga  lista de alumnos por distribucion
				{
					$sql="SELECT alumno_distribucion.* FROM plan_distribucion,alumno_distribucion ";
					$sql.="WHERE plan_distribucion.id_plan_distribucion=alumno_distribucion.id_plan_distribucion ";
					$sql.="and id_plan_detalle='$id_det'";
					$db = new MySQL("personal","","");  
					$consulta = $db->consulta($sql);      
			    	if($db->num_rows($consulta)>0)
				   		{
				   		 	while($row = $db->fetch_array($consulta))
				   		 		{
				   		 			$lalu_d[$row["id_alumno"]]=$row["id_plan_distribucion"];
				   		 		}
				   		} 	
				   	else
				   		$lalu_d[0]=0;				   		
					$db->LimpiarConsulta();
					return $lalu_d;			
				}
			
			function electivo($lista)  // carga  lista de alumnos por distribucion
				{
					$sql="SELECT * FROM alumno_electivo WHERE id_plan_detalle in ($lista)";
				
					$db = new MySQL("personal","","");  
					$consulta = $db->consulta($sql);      
			    	if($db->num_rows($consulta)>0)
				   		{
				   		 	while($row = $db->fetch_array($consulta))
				   		 		{
				   		 			$lalu_d[$row["id_alumno"]]=$row["id_plan_detalle"];
				   		 		}
				   		} 	
				   	else
				   		$lalu_d[0]=0;				   		
					$db->LimpiarConsulta();
					return $lalu_d;			
				}
			
			function num_alumno_asig($id_det,$id_funcionario,$cursando,$funcion)
				{
					$dist=$funcion->buscar("no","plan_detalle","id_plan_detalle","distribucionxgrupo",$id_det);
					
					$inscribir=$funcion->buscar("no","plan_detalle","id_plan_detalle","inscribir",$id_det);
			
					if($inscribir=="si")
						$st_ins="and alumno.id_alumno in (SELECT id_alumno FROM alumno_inscrito WHERE id_plan_detalle='$id_det') ";
					else	
						$st_ins="";
					
		  			if($dist=="no")
		  				{
				  			$ele=$funcion->buscar("no","plan_detalle","id_plan_detalle","id_electivo",$id_det);
				  			if($ele==0)
				  				{
									$sql="SELECT alumno.*,id_cursando FROM alumno,alumno_cursando ";
									$sql.="WHERE alumno.id_alumno=alumno_cursando.id_alumno and id_cursando='$cursando' ";  
									$sql.=$st_ins;
									//$sql.="order by orden";
								}
							else
								{	
									$sql="SELECT alumno.* FROM alumno,alumno_electivo,plan_detalle WHERE alumno.id_alumno=alumno_electivo.id_alumno ";
									$sql.="and alumno_electivo.id_plan_detalle=plan_detalle.id_plan_detalle ";
									$sql.="and alumno_electivo.id_plan_detalle='$id_det' ";
									$sql.=$st_ins;
									//$sql.="order by orden";

								}					
						}
					else
						{
							if($_SESSION['tipo_usu']<=2)
								{
										$sql="SELECT alumno.*,id_cursando FROM alumno,alumno_cursando ";
									$sql.="WHERE alumno.id_alumno=alumno_cursando.id_alumno and id_cursando='$cursando' ";  
									$sql.=$st_ins;
								}
							else
								{	
							$sql="SELECT * FROM alumno WHERE id_alumno in ";
							$sql.="(SELECT id_alumno FROM alumno_distribucion WHERE id_plan_distribucion=";
							$sql.="(SELECT id_plan_distribucion FROM plan_distribucion WHERE id_plan_detalle='$id_det' AND id_funcionario='$id_funcionario')) ";
								}
							//$sql.="order by orden";
						}
						
						

						
					$db = new MySQL("personal","","");  
					$consulta = $db->consulta($sql);      
			    	$na=$db->num_rows($consulta);
					$db->LimpiarConsulta();
					return $na;
				}
			
			function permiso_nota($periodo_inf)	//permiso para ingresar notas en periodo cerrados
				{
					$sql="SELECT * FROM permiso_periodo WHERE id_periodo_inf='$periodo_inf' ";
					$sql.="and id_funcionario='".$_SESSION['id_funcionario']."' and id_colegio='".$_SESSION['id_colegio']."'";

					$db = new MySQL("personal","","");  
					$consulta = $db->consulta($sql);      
			    	if($db->num_rows($consulta)>0)
				   		{
				   		 	$row = $db->fetch_array($consulta);
				   		 	$editar=$row["editar"];				   		 		
				   		} 	
				   	else
				   		$editar="no";				   		
					$db->LimpiarConsulta();
			//echo "<br/>$sql - $editar";
					return $editar;		
				
				}
			
			function notas_anual($cursando)
				{
					$sql="SELECT alumno_anual.* FROM alumno_anual,plan_detalle ";
					$sql.="WHERE alumno_anual.id_plan_detalle=plan_detalle.id_plan_detalle and id_cursando='$cursando'";
					$db = new MySQL("personal","","");
					$consulta = $db->consulta($sql);
					if($db->num_rows($consulta)>0)
						{
							while($row = $db->fetch_array($consulta))
								$nota_a[$row["id_alumno"]][$row["id_plan_detalle"]]=$row["final"];
						}
				
					$db->LimpiarConsulta();
					
					$sql="SELECT * FROM alumno_anual_resumen WHERE id_cursando='$cursando'";
					$db = new MySQL("personal","","");
					$consulta = $db->consulta($sql);
					if($db->num_rows($consulta)>0)
						{
							while($row = $db->fetch_array($consulta))
								{
									$nota_a[$row["id_alumno"]]["pg"]=$row["promedio_g"];
									$nota_a[$row["id_alumno"]]["pch"]=$row["promedio_ch"];
									$nota_a[$row["id_alumno"]]["pta"]=$row["promedio_ta"];
								}
						}
				
					$db->LimpiarConsulta();
					
					$sql="SELECT id_cursando,round(avg(promedio_g),1) as nota FROM alumno_anual_resumen ";
					$sql.="WHERE id_cursando='$cursando' group by id_cursando";
					$db = new MySQL("personal","","");
					$consulta = $db->consulta($sql);
					if($db->num_rows($consulta)>0)
						{
							$row = $db->fetch_array($consulta);
							$nota_a[0]["pro"]=$row["nota"];
						}
					else
						$nota_a[0]["pro"]=0;
					$db->LimpiarConsulta();

					$sql="SELECT id_cursando, max( promedio_g ) AS nota FROM alumno_anual_resumen ";
					$sql.="WHERE id_cursando='$cursando' group by id_cursando";
					$db = new MySQL("personal","","");
					$consulta = $db->consulta($sql);
					if($db->num_rows($consulta)>0)
						{
							$row = $db->fetch_array($consulta);
							$nota_a[0]["max"]=$row["nota"];
						}
					else
						$nota_a[0]["max"]=0;
					$db->LimpiarConsulta();
					
					return $nota_a;
				}
			
			function lista_n_anual($id_pd) // carga notas finales por alumno
				{
					$sql="SELECT id_alumno,id_periodo_sub,promedio FROM notas WHERE id_plan_detalle='$id_pd'";
					$db = new MySQL("personal","","");
					$consulta = $db->consulta($sql);
					if($db->num_rows($consulta)>0)
						{
							while($row = $db->fetch_array($consulta))
								{
									$nota_a[$row["id_alumno"]][$row["id_periodo_sub"]]=$row["promedio"];
								}
						}
					$db->LimpiarConsulta();
					$sql="SELECT * FROM alumno_anual WHERE id_plan_detalle='$id_pd'";
					$db = new MySQL("personal","","");
					$consulta = $db->consulta($sql);
					if($db->num_rows($consulta)>0)
						{
							while($row = $db->fetch_array($consulta))
								{
									$nota_a[$row["id_alumno"]]["anual"]=$row["anual"];
									$nota_a[$row["id_alumno"]]["por_anual"]=$row["porcentaje_anual"];
									
									$nota_a[$row["id_alumno"]]["examen"]=$row["examen"];
									$nota_a[$row["id_alumno"]]["por_examen"]=$row["porcentaje_ex"];
									
									$nota_a[$row["id_alumno"]]["final"]=$row["final"];
									
									$nota_a[$row["id_alumno"]]["p_especial"]=$row["p_especial"];
								}
						}
					$db->LimpiarConsulta();
					return $nota_a;
				}
			
			function nota_alu_anual($id,$cursando)
				{
					$i=0;
					$suma=0;
					$sql="SELECT alumno_anual.* FROM alumno_anual,plan_detalle ";
					$sql.="WHERE alumno_anual.id_plan_detalle=plan_detalle.id_plan_detalle ";
					$sql.="and id_cursando='$cursando' and id_alumno='$id'";
					$db = new MySQL("personal","","");
					$consulta = $db->consulta($sql);
					if($db->num_rows($consulta)>0)
						{
							while($row = $db->fetch_array($consulta))
								{
									$nota_a[$row["id_plan_detalle"]]["anual"]=$row["anual"];
									$nota_a[$row["id_plan_detalle"]]["por_anual"]=$row["porcentaje_anual"];
								
									$nota_a[$row["id_plan_detalle"]]["examen"]=$row["examen"];
									$nota_a[$row["id_plan_detalle"]]["por_examen"]=$row["porcentaje_ex"];
								
									$nota_a[$row["id_plan_detalle"]]["final"]=$row["final"];
									
									$i++;
									$suma+=$row["final"];
								}
						}
					$db->LimpiarConsulta();
					
					if($i!=0)
						$suma=$suma/$i;

					$nota_a[0]["final"]=$suma;

					return $nota_a;	
						
					
				}
			
			function atraso_anual($cursando)	//atraso anual
				{
					$sql="SELECT id_alumno,id_periodo_sub,sum(atraso) as total FROM atraso,periodo_informativas ";
					$sql.="WHERE atraso.id_periodo_inf=periodo_informativas.id_periodo_inf ";
					$sql.="and id_cursando='$cursando' group by id_alumno,id_periodo_sub";

     				$db = new MySQL("personal","","");
					$consulta = $db->consulta($sql);
					if($db->num_rows($consulta)>0)
 	  					{
 							while($row = $db->fetch_array($consulta))
 								{	
									
									$sql="SELECT * FROM periodo_sub WHERE id_periodo_sub='".$row["id_periodo_sub"]."'";
									$consulta1 = $db->consulta($sql);
									if($db->num_rows($consulta1)>0)
 	  									{
 											$reg = $db->fetch_array($consulta1);
											$periodo = $reg["periodo"];
										}							
																
 									$dato[$row["id_alumno"]][$periodo]=$row["total"];

									$sql="INSERT INTO atraso_anual (id_alumno,id_cursando,periodo,atraso) ";
									$sql.="VALUES ('".$row["id_alumno"]."', '$cursando', '".$row["id_periodo_sub"]."', '".$row["total"]."')";
									$bl=$db->guardar($sql);
 								}
 						}
 					$dato[0][0]=0;	
					$db->LimpiarConsulta();

					$sql="SELECT id_alumno,sum(atraso) as total FROM atraso,periodo_informativas ";
					$sql.="WHERE atraso.id_periodo_inf=periodo_informativas.id_periodo_inf ";
					$sql.="and id_cursando='$cursando' group by id_alumno";

     				$db = new MySQL("personal","","");
					$consulta = $db->consulta($sql);
					if($db->num_rows($consulta)>0)
 	  					{
 							while($row = $db->fetch_array($consulta))
 								{									
 									$dato[$row["id_alumno"]][0]=$row["total"];
									
									$sql="INSERT INTO atraso_anual (id_alumno,id_cursando,periodo,atraso) ";
									$sql.="VALUES ('".$row["id_alumno"]."', '$cursando', '0', '".$row["total"]."')";
									$bl=$db->guardar($sql);
								}
 						}
 					$dato[0][0]=0;	
					$db->LimpiarConsulta();

					return $dato;
				}
			
			function inasistencia_amual($cursando)
				{
					$sql="SELECT id_alumno,id_periodo_sub,sum(inasistencia) as total ";
					$sql.="FROM inasistencia,periodo_informativas ";
					$sql.="WHERE inasistencia.id_periodo_inf=periodo_informativas.id_periodo_inf ";
					$sql.="and id_cursando='$cursando' group by id_alumno,id_periodo_sub";

					$db = new MySQL("personal","","");
					$consulta = $db->consulta($sql);
					if($db->num_rows($consulta)>0)
 	  					{
 							while($row = $db->fetch_array($consulta))
 								{				
									$sql="SELECT * FROM periodo_sub WHERE id_periodo_sub='".$row["id_periodo_sub"]."'";
									$consulta1 = $db->consulta($sql);
									if($db->num_rows($consulta1)>0)
 	  									{
 											$reg = $db->fetch_array($consulta1);
											$periodo = $reg["periodo"];
										}								
									
													
 									$dato[$row["id_alumno"]][$periodo]=$row["total"];

									$sql="INSERT INTO inasistencia_anual (id_alumno,id_cursando,periodo,inasistencia) ";
									$sql.="VALUES ('".$row["id_alumno"]."', '$cursando', '".$row["id_periodo_sub"]."', '".$row["total"]."')";
									$bl=$db->guardar($sql);
 								}
 						}
 					$dato[0][0]=0;	
					$db->LimpiarConsulta();

					$sql="SELECT id_alumno,sum(inasistencia) as total ";
					$sql.="FROM inasistencia,periodo_informativas ";
					$sql.="WHERE inasistencia.id_periodo_inf=periodo_informativas.id_periodo_inf ";
					$sql.="and id_cursando='$cursando' group by id_alumno";

     				$db = new MySQL("personal","","");
					$consulta = $db->consulta($sql);
					if($db->num_rows($consulta)>0)
 	  					{
 							while($row = $db->fetch_array($consulta))
 								{									
 									$dato[$row["id_alumno"]][0]=$row["total"];
									
									$sql="INSERT INTO inasistencia_anual (id_alumno,id_cursando,periodo,inasistencia) ";
									$sql.="VALUES ('".$row["id_alumno"]."', '$cursando', '0', '".$row["total"]."')";
									$bl=$db->guardar($sql);
								}
 						}
 					$dato[0][0]=0;	
					$db->LimpiarConsulta();

					return $dato;
				}
			
			function carga_det_prueba($id_det,$n_nota,$periodo)
				{
					$sql="SELECT * FROM nota_detalle WHERE id_plan_detalle ='$id_det' AND num_nota ='$n_nota' AND periodo ='$periodo'";
					
					$db = new MySQL("personal","","");
					$consulta = $db->consulta($sql);
					if($db->num_rows($consulta)>0)
 	  					{
 							$row = $db->fetch_array($consulta);
							$row["editar"]="si";
 						}
					else
						{
							$row["id_plan_detalle"]=$id_det;
							$row["num_nota"]=$n_nota;
							$row["fecha"]="";
							$row["id_actividad"]=1;
							$row["obs"]="";
							$row["periodo"]=$periodo;
							$row["id_calendario"]=0;
							$row["editar"]="no";
						}	
					$db->LimpiarConsulta();
					return $row;
				}
			
			function lista_inscrito($id_det)
				{
					$alu_insc[0]="";
					$sql="SELECT * FROM alumno_inscrito WHERE id_plan_detalle='$id_det'";
					$db = new MySQL("personal","","");
					$consulta = $db->consulta($sql);
	    			if($db->num_rows($consulta)>0)
						while($row = $db->fetch_array($consulta))      
							$alu_insc[$row["id_alumno"]]="si";
					$db->LimpiarConsulta();
					return $alu_insc;						
				}
			
			function inscrito($cursando)
				{
					$alu_insc[0]="";
					$sql="SELECT * FROM alumno_inscrito WHERE id_plan_detalle in ";
					$sql.="(SELECT id_plan_detalle FROM plan_detalle WHERE id_cursando='$cursando' AND inscribir='si')";
					$db = new MySQL("personal","","");
					$consulta = $db->consulta($sql);
					if($db->num_rows($consulta)>0)
						while($row = $db->fetch_array($consulta))
							$alu_insc[$row["id_plan_detalle"]][$row["id_alumno"]]="si";
					$db->LimpiarConsulta();
					return $alu_insc;
				}
				
			function hijas($id_pd) //carga array de asig. hijas
				{
					$l_hijas[0]=0;
					$sql="SELECT * FROM plan_detalle WHERE a_padre='$id_pd' ORDER BY orden";
					$db = new MySQL("personal","","");
					$consulta = $db->consulta($sql);
					if($db->num_rows($consulta)>0)
						{
							while($row = $db->fetch_array($consulta))
								{
									$l_hijas[++$l_hijas[0]]=$row["id_plan_detalle"];
								}
						}
					$db->LimpiarConsulta();
					return $l_hijas;
				}//fin carga array de asig. hijas
			
			function hijas_porcentaje($id_pd) //carga array de asig. hijas porcentaje
				{
					$sql="SELECT * FROM plan_detalle WHERE a_padre='$id_pd' ORDER BY orden";
					$db = new MySQL("personal","","");
					$consulta = $db->consulta($sql);
					if($db->num_rows($consulta)>0)
						{
							while($row = $db->fetch_array($consulta))
								{
									$l_hijas_por[$row["id_plan_detalle"]]=0;
								}
						}
					$db->LimpiarConsulta();
					
					$sql="SELECT * FROM plan_subordinado WHERE padre='".$id_pd."'";
					$consulta = $db->consulta($sql);
					if($db->num_rows($consulta)>0)
						{
							while($row = $db->fetch_array($consulta))
								{
									$l_hijas_por[$row["hija"]]=$row["valor"];
								}
						}
					$db->LimpiarConsulta();
					return $l_hijas_por;
				}//fin carga array de asig. hijas
				
			function num_notas($id_pd,$periodo) //carga array con columnas con notas 
				{
					for($i=0;$i<=24;$i++)
						$col[$i]=0;
					$sql="SELECT * FROM notas WHERE id_plan_detalle='$id_pd' AND id_periodo_sub='$periodo'";
					$db = new MySQL("personal","","");
					$consulta = $db->consulta($sql);
					if($db->num_rows($consulta)>0)
						{
							while($row = $db->fetch_array($consulta))
								{
									for($i=1;$i<=24;$i++)
										if($row[$i]!=0)
											$col[$i]=1;
								}
						}
					$db->LimpiarConsulta();
					$col_nota[0]=0;
					for($i=1;$i<=24;$i++)
						if($col[$i]!=0)
							$col_nota[++$col_nota[0]]=$i;
					return $col_nota;
				}//fin carga array con columnas con notas 
		}//fin class
?>