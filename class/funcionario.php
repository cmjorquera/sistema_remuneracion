<?php
	class funcionario
		{
			var $ubi_titulo="../images/funcionarios/titulo/";
			var $matrimonio;
			var $conyugue;
			var $hijo;
			var $n_hijo=0;
			var $sel_hijo=0;
			var $ingles;
			
			var $editar;
			
			public function __construct()
				{
				}
			
			function carga_capacitacion($id_capacitacion)
				{
					$sql="SELECT * FROM funcionario_capacitacion WHERE id='$id_capacitacion'";
					$db = new MySQL("personal","","");
					$consulta = $db->consulta($sql);
					if($db->num_rows($consulta)>0)
						{
							$row = $db->fetch_array($consulta);
							$capa["funcionario"]	=$row["id_funcionario"];
							$capa["tipo"]			=$row["id_titulo_fun"];
							$capa["duracion"]		=$row["duracion"];
							$capa["tipo_dur"]		=$row["id_tipo_dur"];
							$capa["titulo"]			=$row["titulo"];
							$capa["ano"]			=$row["ano"];
							$capa["institucion"]	=$row["institucion"];
							$capa["estado"]			=$row["id_eeducacional"];
							$capa["archivo"]		=$this->ubi_titulo.$row["identificador"].".jpg";
							$capa["identificador"]	=$row["identificador"];
						}
					else
						{
							$capa["funcionario"]	=0;
							$capa["tipo"]			=0;
							$capa["duracion"]		="";
							$capa["tipo_dur"]		=0;
							$capa["titulo"]			="";
							$capa["ano"]			=0;
							$capa["institucion"]	="";
							$capa["estado"]			=1;
							$capa["archivo"]		="";
							$capa["identificador"]	="";
						}
					$db->LimpiarConsulta();
					$db->CerrarConexion();
					return $capa;
				}//carga_capacitacion
				
			function carga_matrimonio($id)
				{
					$sql="SELECT * FROM funcionario_matrimonio WHERE id_funcionario='$id'";
					$db = new MySQL("personal","","");
					$consulta = $db->consulta($sql);
    				if($db->num_rows($consulta)>0)
						{
							$row = $db->fetch_array($consulta);
							$this->matrimonio["fecha"]=$row["fecha"];
						}
					else
						{
							$this->matrimonio["fecha"]="0000-00-00";
						}
					$db->LimpiarConsulta();
				}//fin carga_matrimonio
				
			function carga_familia($id,$id_f)
				{
					$this->conyugue["id_familia"]=0;
					$this->conyugue["id_funcionario"]=$id;
					$this->conyugue["rut"]="";
					$this->conyugue["sexo"]=1;
					$this->conyugue["id_parentesco"]=1;
					$this->conyugue["fnacimiento"]="0000-00-00";
					$this->conyugue["nombre"]="";
					$this->conyugue["paterno"]="";
					$this->conyugue["materno"]="";
					$this->conyugue["carga_seguro"]="no";
					$this->conyugue["fecha_seguro"]="0000-00-00";
					
					$this->hijo[0]["id_familia"]=0;
					$this->hijo[0]["id_funcionario"]=$id;
					$this->hijo[0]["rut"]="";
					$this->hijo[0]["sexo"]=1;
					$this->hijo[0]["id_parentesco"]=2;
					$this->hijo[0]["fnacimiento"]="0000-00-00";
					$this->hijo[0]["nombre"]="";
					$this->hijo[0]["paterno"]="";
					$this->hijo[0]["materno"]="";
					$this->hijo[0]["carga_seguro"]="no";
					$this->hijo[0]["fecha_seguro"]="0000-00-00";
					
					$this->sel_hijo=0;
					
					$sql="SELECT * FROM funcionario_familia WHERE id_funcionario='$id' ORDER BY id_parentesco,fnacimiento asc";
					$db = new MySQL("personal","","");
					$consulta = $db->consulta($sql);
					if($db->num_rows($consulta)>0)
						{							
							while($row = $db->fetch_array($consulta))
								{
									if($row["id_parentesco"]==1)
										{
											$this->conyugue["id_familia"]=$row["id_familia"];
											$this->conyugue["id_funcionario"]=$row["id_funcionario"];
											$this->conyugue["rut"]=$row["rut"];
											$this->conyugue["sexo"]=$row["sexo"];
											$this->conyugue["id_parentesco"]=$row["id_parentesco"];
											$this->conyugue["fnacimiento"]=$row["fnacimiento"];
											$this->conyugue["nombre"]=$row["nombre"];
											$this->conyugue["paterno"]=$row["paterno"];
											$this->conyugue["materno"]=$row["materno"];
											$this->conyugue["carga_seguro"]=$row["carga_seguro"];
											$this->conyugue["fecha_seguro"]=$row["fecha_seguro"];
										}
										
									if($row["id_parentesco"]==2)
										{
											$this->n_hijo++;
											$this->hijo[$this->n_hijo]["id_familia"]=$row["id_familia"];
											$this->hijo[$this->n_hijo]["id_funcionario"]=$row["id_funcionario"];
											$this->hijo[$this->n_hijo]["rut"]=$row["rut"];
											$this->hijo[$this->n_hijo]["sexo"]=$row["sexo"];
											$this->hijo[$this->n_hijo]["id_parentesco"]=$row["id_parentesco"];
											$this->hijo[$this->n_hijo]["fnacimiento"]=$row["fnacimiento"];
											$this->hijo[$this->n_hijo]["nombre"]=$row["nombre"];
											$this->hijo[$this->n_hijo]["paterno"]=$row["paterno"];
											$this->hijo[$this->n_hijo]["materno"]=$row["materno"];
											$this->hijo[$this->n_hijo]["carga_seguro"]=$row["carga_seguro"];
											$this->hijo[$this->n_hijo]["fecha_seguro"]=$row["fecha_seguro"];
											if($id_f==$row["id_familia"])
												$this->sel_hijo=$this->n_hijo;
										}
								}
						}
					$db->LimpiarConsulta();
					$db->CerrarConexion();
					
					if($id_f>0)
						{
							if($this->sel_hijo!=0)
								{
									$this->editar["id_familia"]=$this->hijo[$this->sel_hijo]["id_familia"];
									$this->editar["id_funcionario"]=$this->hijo[$this->sel_hijo]["id_funcionario"];
									$this->editar["rut"]=$this->hijo[$this->sel_hijo]["rut"];
									$this->editar["sexo"]=$this->hijo[$this->sel_hijo]["sexo"];
									$this->editar["id_parentesco"]=$this->hijo[$this->sel_hijo]["id_parentesco"];
									$this->editar["fnacimiento"]=$this->hijo[$this->sel_hijo]["fnacimiento"];
									$this->editar["nombre"]=$this->hijo[$this->sel_hijo]["nombre"];
									$this->editar["paterno"]=$this->hijo[$this->sel_hijo]["paterno"];
									$this->editar["materno"]=$this->hijo[$this->sel_hijo]["materno"];
									$this->editar["carga_seguro"]=$this->hijo[$this->sel_hijo]["carga_seguro"];
									$this->editar["fecha_seguro"]=$this->hijo[$this->sel_hijo]["fecha_seguro"];
								}
							else
								{
									$this->editar["id_familia"]=$this->conyugue["id_familia"];
									$this->editar["id_funcionario"]=$this->conyugue["id_funcionario"];
									$this->editar["rut"]=$this->conyugue["rut"];
									$this->editar["sexo"]=$this->conyugue["sexo"];
									$this->editar["id_parentesco"]=$this->conyugue["id_parentesco"];
									$this->editar["fnacimiento"]=$this->conyugue["fnacimiento"];
									$this->editar["nombre"]=$this->conyugue["nombre"];
									$this->editar["paterno"]=$this->conyugue["paterno"];
									$this->editar["materno"]=$this->conyugue["materno"];
									$this->editar["carga_seguro"]=$this->conyugue["carga_seguro"];
									$this->editar["fecha_seguro"]=$this->conyugue["fecha_seguro"];
								}
						}
					else
						{
							$this->editar["id_familia"]=0;
							$this->editar["id_funcionario"]=$id;
							$this->editar["rut"]="";
							$this->editar["sexo"]=1;
							$this->editar["id_parentesco"]=$id_f==-1 ? 2 : 1;
							$this->editar["fnacimiento"]="0000-00-00";
							$this->editar["nombre"]="";
							$this->editar["paterno"]="";
							$this->editar["materno"]="";
							$this->editar["carga_seguro"]="no";
							$this->editar["fecha_seguro"]="0000-00-00";
						}
				}//fin carga_familia(
			
			function carga_ingles($id)
				{
					$this->ingles["ingles"]=false;
					$this->ingles["certificado"]=0;
					$this->ingles["nivel"]=0;
					$this->ingles["otro"]="";
					$this->ingles["identificador"]="";
							
					$st="SELECT * FROM funcionario_ingles WHERE id_funcionario='$id'";
					$db = new MySQL("personal","","");
					$consulta = $db->consulta($st);
					if($db->num_rows($consulta)>0)
						{
							$row = $db->fetch_array($consulta);
							$this->ingles["ingles"]=true;
							$this->ingles["certificado"]=$row["certificado"];
							$this->ingles["nivel"]=$row["nivel"];
							$this->ingles["otro"]=$row["otro"];
							$this->ingles["identificador"]=$row["identificador"];
						}
					$db->LimpiarConsulta();	
				}
		}//fin clase
?>