<?php
class datos
{
	public function __construct()
	{
		return 0;
	}//fin construcct
	
	public function carga_afp_isapre($id)
	{
		$sql="SELECT id_funcionario, id_afp, id_isapre, id_valor_isapre, valor_isapre, apv_misma, ";
		$sql.="apv_otro, apv_otro_valor, isapre_adicional ";
		$sql.="FROM funcionario_afp_isapre ";
		$sql.="WHERE id_funcionario = '$id'";
		
		$sql="SELECT `id_funcionario`, `id_colegio`, `id_afp`, `id_isapre`, `id_valor_isapre`, `valor_isapre` ";
		$sql.="FROM `funcionario_afp_isapre` ";
		$sql.="WHERE id_funcionario = '$id'";
		
		$db = new MySQL("personal","","");
		$consulta = $db->consulta($sql);
		if($db->num_rows($consulta)==1)
		{
			$row = $db->fetch_array($consulta);
			$dato["id_afp"]				=$row["id_afp"];
			$dato["id_isapre"]			=$row["id_isapre"];
			$dato["id_valor_isapre"]	=$row["id_valor_isapre"];
			$dato["valor_isapre"]		=$row["valor_isapre"];
		}
		else
		{
			$dato["id_afp"]				=0;
			$dato["id_isapre"]			=0;
			$dato["id_valor_isapre"]	=0;
			$dato["valor_isapre"]		=0;
		}
		$db->LimpiarConsulta();
		$db->CerrarConexion();
		return $dato;
	}
	
	public function carga_contrato($id)
	{
		$sql="SELECT id_funcionario, id_colegio, id_centro_costo, id_tipo_contrato, id_cargo, ";
		$sql.="ano_ingreso, fec_inicio_contrato, fec_termino_contrato, sueldo, ";
		$sql.="id_contrato_reemplazo, reemplazo, carrera_docente, brp_titulo, brp_mencion, ";
		$sql.="titulo, mencion, horas_sep, horas_fen,horas_pie ";
		$sql.="FROM funcionario_contrato ";
		$sql.="WHERE id_funcionario='$id'";
		
		$db = new MySQL("personal","","");
		$consulta = $db->consulta($sql);
		if($db->num_rows($consulta)==1)
		{
			$row = $db->fetch_array($consulta);
			$dato["id_colegio"]				=$row["id_colegio"];
			$dato["id_centro_costo"]		=$row["id_centro_costo"];
			$dato["id_tipo_contrato"]		=$row["id_tipo_contrato"];
			$dato["id_cargo"]				=$row["id_cargo"];
			$dato["ano_ingreso"]			=$row["ano_ingreso"];
			$dato["fec_inicio_contrato"]	=$row["fec_inicio_contrato"];
			$dato["fec_termino_contrato"]	=$row["fec_termino_contrato"];
			$dato["sueldo"]					=$row["sueldo"];
			$dato["id_contrato_reemplazo"]	=$row["id_contrato_reemplazo"];
			$dato["reemplazo"]				=$row["reemplazo"];
			$dato["carrera_docente"]		=$row["carrera_docente"];
			$dato["brp_titulo"]				=$row["brp_titulo"];
			$dato["brp_mencion"]			=$row["brp_mencion"];
			$dato["titulo"]					=$row["titulo"];
			$dato["mencion"]				=$row["mencion"];
			$dato["horas_sep"]				=$row["horas_sep"];
			$dato["horas_fen"]				=$row["horas_fen"];
			$dato["horas_pie"]				=$row["horas_pie"];
		}
		else
		{
			$dato["id_colegio"]				=0;
			$dato["id_centro_costo"]		=0;
			$dato["id_tipo_contrato"]		=0;
			$dato["id_cargo"]				=0;
			$dato["ano_ingreso"]			=0;
			$dato["fec_inicio_contrato"]	=date("Y-m-d");
			$dato["fec_termino_contrato"]	=date("Y-m-d");
			$dato["sueldo"]					="";
			$dato["id_contrato_reemplazo"]	=0;
			$dato["reemplazo"]				=0;
			$dato["carrera_docente"]		=0;
			$dato["brp_titulo"]				=0;
			$dato["brp_mencion"]			=0;
			$dato["titulo"]					="";
			$dato["mencion"]				="";
			$dato["horas_sep"]				="";
			$dato["horas_fen"]				="";
			$dato["horas_pie"]				="";
		}
		$db->LimpiarConsulta();
		$db->CerrarConexion();
		return $dato;
	}
	
	public function carga_pago($id)
	{
		$sql="SELECT `id_funcionario`, `id_banco`, `id_tipo_cuenta`, `numero` FROM `funcionario_pago` WHERE `id_funcionario`='$id'";
		
		$db = new MySQL("personal","","");
		$consulta = $db->consulta($sql);
		if($db->num_rows($consulta)==1)
		{
			$row = $db->fetch_array($consulta);
			$dato["id_banco"]			=$row["id_banco"];
			$dato["id_tipo_cuenta"]		=$row["id_tipo_cuenta"];
			$dato["numero"]				=$row["numero"];
		}
		else
		{
			$dato["id_banco"]			=1;
			$dato["id_tipo_cuenta"]		=1;
			$dato["numero"]				="";
		}
		$db->LimpiarConsulta();
		$db->CerrarConexion();
		return $dato;
	}
	
	public function buscar($base,$tabla,$cmp_buscado,$cmp_respuesta,$valor)
	{
		$buscar="";
		$st="select * from $tabla where $cmp_buscado='$valor'";
		$db = new MySQL($base,"","");
		$consulta = $db->consulta($st);
		if($db->num_rows($consulta)>0)
		{
			$row = $db->fetch_array($consulta);
			$buscar=$row[$cmp_respuesta];
		}
		$db->LimpiarConsulta();
		$db->CerrarConexion();
		return $buscar;
	}
	
	function webget($num) //genera codigo para web
	{
		$num_l="";
		for($i=1;$i<=$num;$i++)
		{
			$paso=mt_rand(1,3);
			if($paso==1)	$num_l.=mt_rand(0,9);
			if($paso==2)	$num_l.=chr(mt_rand(65,90));
			if($paso==3)	$num_l.=chr(mt_rand(97,122));
		}
		return $num_l;
	}//webget
	
	public function nuevo_ident($tabla,$bd,$num_caracteres=20) // genera un nuevo codigo web para tabla 
	{
		$bl=0;
		while($bl==0)
		{
			$id_web=$this->webget($num_caracteres);
			if($this->buscar($bd,$tabla,"identificador","identificador",$id_web)=="")
				$bl=1;
		}
		return $id_web;
	}//nuevo_ident
	
}//fin clase
