<?php
class persona
	{
		var $id;
		var $nombre;
		var $apaterno;
		var $amaterno;
		var $trun;
		var $run;
		var $sexo; 
		var $fnacimiento;
		var $lugar_nac;
		var $nacionalidad;
		var $nom_pila;
		var $ecivil;
		var $vivo;
		var $fecha_falle;
		var $cod_01;
		var $cod_02;
		var $tutor_aca;
		var $tutor_eco;
		var $foto;
		var $usuario;
		var $tipo_usu;
		var $fallecido;
		var $villa_p ;
		var $cod_postal;
		var $direccion;
		var $comuna;
		var $telefono01;
		var $telefono02;
		var $celular;
		var $email_institucional;
		var $email;
		var $nuevo;

		
		var $sueldo,$cargo,$bh_planta,$for_contrato,$articulo_22,$tip_contrato,$fec_inicio,$fec_fin;
		public $fec_ingreso,$fec_firma,$tip_reemplazo,$reemplazo;
		
		function dat_personal($tipo,$id,$run)
			{
				if($id<>0)
					$st="SELECT * FROM $tipo WHERE id_$tipo='$id'";
				else
					$st="SELECT * FROM $tipo WHERE run='$run'";
				
				$db = new MySQL("personal","","");
				$consulta = $db->consulta($st);
				if($db->num_rows($consulta)>0)
					{
						$row = $db->fetch_array($consulta);
						$this->nombre=$row["nombre"];
						$this->nom_pila=$row["nom_pila"];
						$this->apaterno=$row["ape_paterno"];
						$this->amaterno=$row["ape_materno"];
						$this->trun=$row["id_trun"];
						$this->run=$row["run"];
						$this->sexo=$row["id_sexo"]; 	
						$this->fnacimiento=$row["fnacimiento"];
						$this->lugar_nac=$row["lugar_nac"];
						$this->nacionalidad=$row["id_nacionalidad"];
						// $this->nom_pila=$row["nom_pila"];
						$this->ecivil=$row["id_ecivil"];
						$this->fallecido=$row["fallecido"];
						$this->fecha_falle=$row["ffallecimiento"];
						$this->cod_01=$row["cod1_propio"];
						$this->cod_02=$row["cod2_propio"];
						$this->tutor_aca="n";
						$this->tutor_eco="n";
						$this->id=$row["id_".$tipo];
						$this->foto=$row["foto"];
					}
				else
					{
						$this->valores_default($tipo,$id,$run);
						$this->nombre="";
						$this->apaterno="";
						$this->amaterno="";
						$this->run="";
						$this->fnacimiento="";
						$this->lugar_nac="";
						$this->nom_pila="";
						$this->fallecido="no";
						$this->fecha_falle="";
						$this->cod_01="";
						$this->cod_02="";
						$this->tutor_aca="no";
						$this->tutor_eco="no";
						$this->nom_pila="";
						$this->foto="sin_foto.jpg";
					}
				$db->LimpiarConsulta();
			}

		function dat_direccion($tipo,$id,$run)
			{
				if($id<>0)
					$st="SELECT * FROM $tipo WHERE id_$tipo='$id'";
				else
					$st="SELECT * FROM $tipo WHERE run='$run'";
				
				$db = new MySQL("personal","","");
				$consulta = $db->consulta($st);
				if($db->num_rows($consulta)>0)
					{
						$row = $db->fetch_array($consulta);
						$this->nombre=$row["nombre"];
						$this->apaterno=$row["ape_paterno"];
						$this->amaterno=$row["ape_materno"];
						$this->nom_pila=$row["nom_pila"];
						$id=$row["id_$tipo"];
					}
						
				if($id<>0)
					$st="SELECT * FROM ".$tipo."_direccion WHERE id_$tipo='$id'";
				else
					$st="SELECT * FROM ".$tipo."_direccion WHERE id_$tipo='0'";
				
				$db = new MySQL("personal","","");  
				$consulta = $db->consulta($st);  
				if($db->num_rows($consulta)>0)
					{
						$row = $db->fetch_array($consulta);
						$this->comuna				=$row["id_comuna"];
						$this->direccion			=$row["direccion"];
						$this->villa_p				=$row["villa_poblacion"];
						$this->email				=$row["email"];
						$this->email_institucional	=$row["email_institucional"];
						$this->cod_postal			=$row["cod_postal"];
						$this->telefono01			=$row["telefono_01"];
						$this->telefono02			=$row["telefono_02"];
						$this->celular				=$row["celular"];
						$this->id					=$row["id_".$tipo];
						$this->nuevo				="no";
					}
				else
					{
						$this->valores_default($tipo,$id,$run);
						$this->direccion			="";
						$this->villa_p				="";
						$this->email				="";
						$this->email_institucional	="";
						$this->cod_postal			="";
						$this->telefono01			="";
						$this->telefono02			="";
						$this->celular				="";
						$this->nuevo				="si";
					}
				$db->LimpiarConsulta(); 
			}

		function dat_contrato($tipo,$id,$run)
			{
				if($id<>0)
					$st="SELECT * FROM $tipo WHERE id_$tipo='$id'";
				else
					$st="SELECT * FROM $tipo WHERE run='$run'";
				
				$db = new MySQL("personal","","");
				$consulta = $db->consulta($st);
				if($db->num_rows($consulta)>0)
					{
						$row = $db->fetch_array($consulta);
						$this->nombre=$row["nombre"];
						$this->apaterno=$row["ape_paterno"];
						$this->amaterno=$row["ape_materno"];
						$this->nom_pila=$row["nom_pila"];
						$id=$row["id_$tipo"];
					}
						
				if($id<>0)
					$st="SELECT * FROM ".$tipo."_contrato WHERE id_$tipo='$id'";
				else
					$st="SELECT * FROM ".$tipo."_direccion WHERE id_$tipo='0'";
				
				$db = new MySQL("personal","","");  
				$consulta = $db->consulta($st);  
				if($db->num_rows($consulta)>0)
					{
						$row = $db->fetch_array($consulta);
					}
				else
					{
						$this->sueldo="";
						$this->cargo=0;
						$this->bh_planta="no";
						$this->for_contrato="";
						
		/*
							$sueldo,$cargo,$bh_planta,$for_contrato,$articulo_22,$tip_contrato,$fec_inicio,$fec_fin;
		public $fec_ingreso,$fec_firma,$tip_reemplazo,$reemplazo;
						
						id_funcionario
id_colegio
id_ccosto
id_cargo
fec_ingreso
fec_firma_contrato
fec_inicio_contrato
sueldo
articulo_22
bh_planta
id_contrato_tipo
fec_fin_contrato
id_contrato_formato
id_contrato_reemplazo
reemplazo

*/
					}
				$db->LimpiarConsulta(); 
			}
		
		function dat_traedu($tipo,$id,$run)
			{
				if($id<>0)
					$st="SELECT * FROM $tipo WHERE id_$tipo='$id'";
				else
					$st="SELECT * FROM $tipo WHERE run='$run'";
				$db = new MySQL("personal","","");
				$consulta = $db->consulta($st);
				if($db->num_rows($consulta)>0)
					{
						$row = $db->fetch_array($consulta);
						$this->nombre=$row["nombre"];
						$this->apaterno=$row["ape_paterno"];
						$this->amaterno=$row["ape_materno"];
						$this->nom_pila=$row["nom_pila"];
					}
				
				if($id<>0)
					$st="SELECT * FROM ".$tipo."_trabajo WHERE id_$tipo='$id'";
				else
					$st="SELECT * FROM ".$tipo."_trabajo WHERE id_$tipo='0'";
				
				$db = new MySQL("personal","","");  
				$consulta = $db->consulta($st);  
				if($db->num_rows($consulta)>0)
					{
						$row = $db->fetch_array($consulta);
						$this->trabajo=$row["trabajo"];
						$this->cargo=$row["cargo"];
						$this->trabajo_dir=$row["direccion"];
						$this->trabajo_tel=$row["telefono_01"];
						$this->id=$row["id_".$tipo];
						$this->nuevo="no";
					}
				else
					{
						$this->valores_default($tipo,$id,$run);
						$this->trabajo="";
						$this->cargo="";
						$this->trabajo_dir="";
						$this->trabajo_tel="";
						$this->nuevo="si";
					}
				
				if($id<>0)
					$st="SELECT * FROM ".$tipo."_neducacional WHERE id_$tipo='$id'";
				else
					$st="SELECT * FROM ".$tipo."_neducacional WHERE id_$tipo='0'";
				
				$db = new MySQL("personal","","");  
				$consulta = $db->consulta($st);  
				
				if($db->num_rows($consulta)>0)
					{
						$row = $db->fetch_array($consulta);
						$this->neducacional=$row["id_neducacional"];
						$this->eeducacional=$row["id_eeducacional"];
						$this->basica=$row["basica"];
						$this->media=$row["media"];
						$this->superior=$row["universidad"];
						$this->prof_oficio=$row["profesion_oficio"];
						$this->id=$row["id_".$tipo];
						$this->nuevo="no";
					}
				else
					{
						$this->valores_default($tipo,$id,$run);
						$this->basica="";
						$this->media="";
						$this->superior="";
						$this->prof_oficio="";
						$this->nuevo="si";
					}
				$db->LimpiarConsulta();
			}

		function dat_religion($tipo,$id,$run)
			{
				if($id<>0)
					$st="SELECT * FROM $tipo WHERE id_$tipo='$id'";
				else
					$st="SELECT * FROM $tipo WHERE run='$run'";
				$db = new MySQL("personal","","");
				$consulta = $db->consulta($st);
				if($db->num_rows($consulta)>0)
					{
						$row = $db->fetch_array($consulta);
						$this->nombre=$row["nombre"];
						$this->apaterno=$row["ape_paterno"];
						$this->amaterno=$row["ape_materno"];
						$this->nom_pila=$row["nom_pila"];
					}

				if($id<>0)
					$st="SELECT * FROM ".$tipo."_religion WHERE id_$tipo='$id'";
				else
					$st="SELECT * FROM ".$tipo."_religion WHERE id_$tipo='0'";
				
				$db = new MySQL("personal","","");
				$consulta = $db->consulta($st);
				if($db->num_rows($consulta)>0)
					{
						$row = $db->fetch_array($consulta);
						$this->religion=$row["id_religion"];
						$this->obs_religion=$row["comentario"];
						$this->bautismo=$row["bautismo"];
						$this->fec_bautismo=$row["fecha_bautismo"];
						$this->obs_bautismo=$row["obs_bautismo"];
						$this->comunion=$row["comunion"];
						$this->fec_comunion=$row["fecha_comunion"];
						$this->obs_comunion=$row["obs_comunion"];
						$this->confirmacion=$row["confirmacion"];
						$this->fec_confirmacion=$row["fecha_confirmacion"];
						$this->obs_confirmacion=$row["obs_confirmacion"];
						$this->id=$row["id_".$tipo];
						$this->nuevo="no";
					}
				else
					{
						$this->valores_default($tipo,$id,$run);
						$this->obs_religion="";
						$this->bautismo="no";
						$this->fec_bautismo="";
						$this->obs_bautismo="";
						$this->comunion="no";
						$this->fec_comunion="";
						$this->obs_comunion="";
						$this->confirmacion="no";
						$this->fec_confirmacion="";
						$this->obs_confirmacion="";
						$this->nuevo="si";
					}
			}

		function valores_default($tipo,$id,$run)
			{
				$st="SELECT * FROM d_persona WHERE rbd_colegio='".$_SESSION['rbd_colegio']."' and tipo='$tipo'"; //Datos por defecto
				$db = new MySQL("personal","","");
				$consulta = $db->consulta($st);
				if($db->num_rows($consulta)>0)
					{
						$row = $db->fetch_array($consulta);
						$this->trun=$row["trun"];
						$this->sexo=$row["sexo"];
						$this->nacionalidad=$row["nacionalidad"];
						$this->ecivil=$row["ecivil"];
						$this->comuna=$row["comuna"];
						$this->neducacional=$row["neducacional"];
						$this->eeducacional=$row["eeducacional"];
						$this->religion=$row["religion"];
						$this->run=$run;  
						$this->id=$id;
						$this->foto=0;
					}
			}

		function dat_usuario($tipo,$id,$run)
			{
				if($id<>0)
					$st="SELECT * FROM $tipo WHERE id_$tipo='$id'";
				else
					$st="SELECT * FROM $tipo WHERE run='$run'";
			
				$db = new MySQL("personal","","");
				$consulta = $db->consulta($st);  
				if($db->num_rows($consulta)>0)
					{
						$row = $db->fetch_array($consulta);
						$this->nombre=$row["nombre"];
						$this->apaterno=$row["ape_paterno"];
						$this->amaterno=$row["ape_materno"];
						$this->nom_pila=$row["nom_pila"];
						$id=$row["id_$tipo"];
					}
				$db->LimpiarConsulta();
		
				$sql="SELECT * FROM perfil_usuario WHERE id_colegio='".$_SESSION['id_colegio']."' AND id_funcionario='$id'";
				$consulta = $db->consulta($sql);  
				if($db->num_rows($consulta)>0)
					{
						$row = $db->fetch_array($consulta);
						$this->tipo_usu=$row["id_pusuario"];
					}
				else
					$this->tipo_usu=4;
				$db->LimpiarConsulta();	

				$st="SELECT * FROM usuario WHERE rbd_colegio='".$_SESSION['rbd_colegio']."' AND id_funcionario='$id'";
				$db = new MySQL("base","","");
				$consulta = $db->consulta($st);
				if($db->num_rows($consulta)>0)
					{
						$row = $db->fetch_array($consulta);
						$this->usuario=$row["usuario"];
					}
				else
					{
						$this->usuario="usuario";
					}
			}

		public function __construct($tipo,$id,$run,$datos)
			{
				switch($datos)
					{
						case "personal":
							$this->dat_personal($tipo,$id,$run);
						break;
						case "direccion":
							$this->dat_direccion($tipo,$id,$run);
							break;
						case "tra_edu":
							$this->dat_traedu($tipo,$id,$run);
						break;
						case "religion":
							$this->dat_religion($tipo,$id,$run);
						break;
						case "usuario":
							$this->dat_usuario($tipo,$id,$run);
							break; 
					}
			}
	}//fin clase
?>