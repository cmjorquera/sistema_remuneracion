<?php
class funciones
	{
		public $min_espera=30;
		public $fila_hoja=30;
		public $permiso_gab=false;
		public $messt=array("-","Enero","Febrero","Marzo","Abril","Mayo","Junio","Julio","Agosto","Septiembre","Octubre","Noviembre","Diciembre");
		public $diast=array("-","Lunes","Martes","Miércoles","Jueves","Viernes","Sábado","Domingo");
		public $filtro=array("Todos","Igual","Empieza","Contiene","Termina");
		public $filtro_num=array("Todos","=",">",">=","<","<=","<>","Entre");

		public function __construct()
			{
				setlocale(LC_CTYPE,"es_ES");
				date_default_timezone_set("America/Santiago");
				setlocale(LC_TIME, 'spanish');
			}
		
		public function SumarMinutosFechaStr($FechaStr, $MinASumar) //  FechaStr dd/mm/aaaa hh:mm:ss
			{
				$FechaStr = str_replace("/", " ", $FechaStr);
				$FechaStr = str_replace(":", " ", $FechaStr);
				$FechaOrigen = explode(" ", $FechaStr);
				
				$dia = $FechaOrigen[0];
				$mes = $FechaOrigen[1];
				$ano = $FechaOrigen[2];
				
				$hor = $FechaOrigen[3];
				$min = $FechaOrigen[4];
				$seg = $FechaOrigen[5];
				
				// Sumo los minutos
				$min = ((int)$min) + ((int)$MinASumar); 
				
				// Asigno la fecha modificada a una nueva variable
				$FechaNueva = date("d/m/Y H:i:s",mktime($hor,$min,$seg,$mes,$dia,$ano));
				return $FechaNueva;
			}

		public function permiso_tiempo($min) //calculo sumar hora + fecha para seguir seccion abierta
			{
				$fh_actual=date("d/m/Y H:i:s");
				$f_actual=substr($fh_actual,6,4)."-".substr($fh_actual,3,2)."-".substr($fh_actual,0,2);
				$h_actual=substr($fh_actual,11,8);
				$fecha_s=$this->SumarMinutosFechaStr($fh_actual, $min);
			
				$f_final=substr($fecha_s,6,4)."-".substr($fecha_s,3,2)."-".substr($fecha_s,0,2);
				$h_final=substr($fecha_s,11,8);
				$salida["f_actual"]=$f_actual;
				$salida["h_actual"]=$h_actual;
				$salida["f_final"]=$f_final;
				$salida["h_final"]=$h_final;
				return $salida;
			}//fin permiso_tiempo
		
		//valida fecha de ingreso este en rango guardado en BD
		public function validahf_ingreso($hora,$fecha,$hora_ini,$fecha_ini,$hora_fin,$fecha_fin)
			{
				echo $hora."<br/>";
				echo $fecha."<br/>";
				echo $hora_ini."<br/>";
				echo $fecha_ini."<br/>";
				echo $hora_fin."<br/>";
				echo $fecha_fin."<br/>"; 
				
				$bl=false;
				if($fecha_ini==$fecha_fin)
					{
						if(($hora>=$hora_ini) && ($hora<=$hora_fin))
							$bl=true;
						else
							$bl=false;
					}
				else
					{
						if($fecha==$fecha_ini)
							$bl=$hora>=$hora_ini ? true : false;
					
						if($fecha==$fecha_fin)
							$bl=$hora<=$hora_fin ? true : false;
					}
				return $bl;
			}//validahf_ingreso
		
		public function aplica_filtro_txt($sel_filtro,$campo,$valor)  //aplica filtro texto 
			{
				$st="";
				if($valor!="")
				switch ($sel_filtro)
					{
						case 0:   //sin Filtro
							$st="";
						break;
						case 1:  //valor igual
							$st=" and $campo='".utf8_decode($valor)."'";
						break;
						case 2:  //Empieza
							$st=" and $campo  like '".utf8_decode($valor)."%'";
						break;
						case 3:   //contiene
							$st=" and $campo  like '%".utf8_decode($valor)."%'";
						break;
						case 4:   //termina
							$st=" and $campo  like '%".utf8_decode($valor)."'";
						break;
					}
				return $st;
			}//fin aplica_filtro

		public function aplica_filtro_num($sel_filtro,$campo,$ini,$fin)//aplica filtro numero
			{
				switch ($sel_filtro)
					{
						case 0:   //sin Filtro
							$st="";
						break;
						case 1:  //=
						case 3:  //>=
						case 5:  //<=
							$st=" and $campo".$this->filtro_num[$sel_filtro]."'$ini'";
							if($ini==0)
								$st.=" or pos is NULL";
						break;
						case 2:  //>
						case 4:  //<
							$st=" and $campo".$this->filtro_num[$sel_filtro]."'$ini'";
						break;
						case 6:  //<>
							$st=" and $campo!='$ini'";
						break;
						case 7:   //entre
							$st=" and $campo BETWEEN '$ini' and '$fin'";
							if($ini<=$fin)
								if($ini==0)
									$st.=" or pos is NULL";
						break;
					}
				return $st;
			}//fin aplica_filtro_num
		
		public function esc_filtro_num($default)
			{
				for($i=0;$i<sizeof($this->filtro_num);$i++)
					{
						echo '<option value="'.$i.'"';
						if($default==$i)
							echo ' selected="selected"';
						echo '>'.$this->filtro_num[$i].'</option>'."\n";
					}
			}//fin esc_filtro_num
		
		public function esc_filtro($default)
			{
				for($i=0;$i<sizeof($this->filtro);$i++)
					{
						echo '<option value="'.$i.'"';
						if($default==$i)
							echo ' selected="selected"';
						echo '>'.$this->filtro[$i].'</option>'."\n";
					}
			}//fin esc_filtro
		
		public function carga_array_tabla($tabla,$bd) // carga tabla en array formato tabla id_tabla:id num   nom_tabla: valor dato
			{
				$campo_id="id_$tabla";
				$campo_nom="nom_$tabla";
				$sql="select * from $tabla order by nom_$tabla";

				$db = new MySQL($bd,"","");
				$consulta = $db->consulta($sql);
				if($db->num_rows($consulta)>0)
					{
						while($row = $db->fetch_array($consulta))
							{
								$lista[$row["$campo_id"]]=$row["$campo_nom"];
							}
					}
				$db->LimpiarConsulta();
				$db->CerrarConexion();
				return $lista;
			}//fin carga_array
		
		public function carga_array_campos($tabla,$bd,$campo_id,$campo_nom) // carga tabla en array formato tabla id_tabla:id num   nom_tabla: valor dato
			{
				$sql="select * from $tabla order by nom_$tabla";

				$db = new MySQL($bd,"","");
				$consulta = $db->consulta($sql);
				if($db->num_rows($consulta)>0)
					{
						while($row = $db->fetch_array($consulta))
							{
								$lista[$row["$campo_id"]]=$row["$campo_nom"];
							}
					}
				$db->LimpiarConsulta();
				$db->CerrarConexion();
				return $lista;
			}//fin carga_array
		
		public function nomfotopersona($num,$tipo) // nombre para foto
			{
				if($num!="0")
					{
						$archivo="../imagen/".$tipo."/p_";
						if(($tipo=="alumno") || ($tipo=="postulante"))
							$archivo.=substr($_SESSION['rbd_colegio'] ?? '',0,max(0,strlen($_SESSION['rbd_colegio'] ?? '')-2));
						$archivo.=str_repeat("0",8-strlen($num)).$num."_g.jpg";
					}
				else
					$archivo="../imagen/".$tipo."/sin_imagen.jpeg";
				return $archivo;
		}

		
		public function permiso_usuario($permiso) //permiso para grabar ver por usuario
			{
				$db = new MySQL("personal","","");
				$sql="SELECT * FROM permiso_usuario ";
				$sql.="WHERE id_usuario='".$_SESSION["id_usuario"]."' and id_colegio='".$_SESSION["id_colegio"]."' ";
				$sql.="and id_permiso=(SELECT id_permiso FROM permiso WHERE nom_permiso='$permiso')";
				$consulta = $db->consulta($sql);
				if($db->num_rows($consulta)>0)
					{
						$row = $db->fetch_array($consulta);
						$bl=$row["permiso"]=="si" ? true : false;
					}
				else
					$bl=false;
				$db->LimpiarConsulta();
				$db->CerrarConexion();
				return $bl;
			}//fin permiso_usuario
		
		public function cargalista($tabla,$defaul,$bd,$orden="no")	//carga tabla de BD base en select de form  
																	//$tabla nombre tabla   $defaul valor seleccionado
			{
				$campo_id="id_$tabla";
				$campo_nom="nom_$tabla";
				if($orden=="no")
					$st="select * from $tabla order by nom_$tabla";
				else
					$st="select * from $tabla order by orden";

				$db = new MySQL($bd,"","");
				$consulta = $db->consulta($st);
				if($db->num_rows($consulta)>0)
					{
						while($row = $db->fetch_array($consulta))
							{
								echo '<option value="'.$row["$campo_id"].'"';
								if($row[$campo_id]==$defaul)
									echo ' selected="selected" ';
								echo '>'.htmlentities($row[$campo_nom],ENT_HTML5,"ISO-8859-1").'</option>'."\n";
							}
					}
				$db->LimpiarConsulta();
				$db->CerrarConexion();
			}
		
		public function esc_fecha($fecha,$forma)					//0 dd-mm-aaaa      fecha aaaa-mm-dd
			{														//1 dd-mmm-aaaa
				if($fecha<>"")										//2 dd-mmmm-aaaa
					{
						$dia=substr($fecha,8,2);
						$mes=substr($fecha,5,2);
						$ano=substr($fecha,0,4);

						if($forma==0)			$fe=$dia."-".$mes."-".$ano;
						if($forma==1)			$fe=$dia."-".substr($this->messt[$mes+0],0,3)."-".$ano;
						if($forma==2)			$fe=$dia."-".$this->messt[$mes+0]."-".$ano;
						if($fe=="--")			$fe='';
						if($fe=="00-00-0000")	$fe='';
					}
				else
					$fe="";
				return $fe;
			}
		
		public function redondeado($numero, $decimales)				//redondear numero a posiciones decimales
			{
				$factor = pow(10, $decimales);
				return (round($numero*$factor)/$factor);
			}
		
		public function fecha_bd($fecha)    //cambia formato de fecha dd-mm-aaaa ---> aaaa-mm-dd
			{
			$fe="0000-00-00";
			if($fecha<>"")
				{
					$dia=substr($fecha,0,2);
					$mes=substr($fecha,3,2);
					$ano=substr($fecha,6,4);
				$fe=$ano."-".$mes."-".$dia;
				}
			return $fe;
		}
		
		public function redimensionar_jpeg($img_original, $img_nueva, $img_max_altura, $img_max_anchura, $img_nueva_calidad)
			{
				// crear una imagen desde el original
				$img = ImageCreateFromJPEG($img_original);		

				$x=ImageSX($img);
				$y=ImageSY($img);

				if($x>$y)
					$n=1-(1-$img_max_anchura/$x);
				else
					$n=1-(1-$img_max_altura/$y);

				$x=$this->redondeado($x*$n,0);
				$y=$this->redondeado($y*$n,0);

				$img_nueva_anchura=$x;
				$img_nueva_altura=$y;

				// crear una imagen nueva
				$thumb = @imagecreatetruecolor($img_nueva_anchura,$img_nueva_altura);
				// redimensiona la imagen original copiandola en la imagen
				ImageCopyResized($thumb,$img,0,0,0,0,$img_nueva_anchura,$img_nueva_altura,ImageSX($img),ImageSY($img));
 				// guardar la nueva imagen redimensionada donde indicia $img_nueva
				ImageJPEG($thumb,$img_nueva,$img_nueva_calidad);
				ImageDestroy($img);
			}//fin redimensionar_jpeg
		
		public function esc_select($campo01,$campo02,$cam_bus,$val_bus,$default,$tabla,$bd)
			{
				if($cam_bus!="")
					$bus="WHERE $cam_bus='$val_bus'";
				else
					$bus="";	
				$db = new MySQL($bd,"","");
				$sql="SELECT $campo01,$campo02 FROM $tabla $bus order by $campo02";
				$consulta = $db->consulta($sql);
				if($db->num_rows($consulta)>0)
					{
						while($row = $db->fetch_array($consulta))
							{
								echo '<option value="'.$row["$campo01"].'"';
								if($default==$row["$campo01"])
									echo ' selected="selected"';
								echo '>'.htmlentities($row["$campo02"],ENT_HTML5,"ISO-8859-1")."</option>"."\n";	//,ENT_HTML5,"ISO-8859-1"
							}
					}
				$db->LimpiarConsulta();
				echo $sql;
			}//fin esc_select
		
		public function carga_array($tabla,$bd) // carga tabla en array formato tabla id_tabla:id num   nom_tabla: valor dato
			{
				$campo_id="id_$tabla";
				$campo_nom="nom_$tabla";
				$sql="select * from $tabla order by nom_$tabla";

				$db = new MySQL($bd,"","");
				$consulta = $db->consulta($sql);
				if($db->num_rows($consulta)>0)
					{
						while($row = $db->fetch_array($consulta))
							{
								$lista[$row["$campo_id"]]=$row["$campo_nom"];
							}
					}
				$db->LimpiarConsulta();
				$db->CerrarConexion();
				return $lista;
			}//fin carga_array
		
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
		}//fin buscar
		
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
		}

		function nuevo_ident($tabla,$bd,$campo,$num_caracteres=20) // genera un nuevo codigo web para tabla 
		{
			$bl=0;
			while($bl==0)
			{
				$id_web=$this->webget($num_caracteres);
				if($this->buscar($bd,$tabla,$campo,$campo,$id_web)=="")
					$bl=1;
			}
			return $id_web;
		}
		
		
		
       public function run_a_rp($run)//toma run 12589176-4 y lo pasa a 12.589.176-4
			{
				$prun=substr($run,0,strlen($run)-2);
				$lr=strlen($prun);
				$npuntos=(int)strlen($prun)/3;
				$npuntos=(int)$npuntos;
				$p=substr($run,strlen($run)-2,2);
				for($j=1;$j<=$npuntos;$j++)
					{
						$lr-=3;
						$p=".".substr($prun,$lr,3).$p;
					}
				$p=substr($prun,0,$lr).$p;
				return $p;
			}
		
		
// 	**********************************************

    public function obtenerNacionalidades()
    {
        $db = new MySQL("base", "", "");
        $db->consulta("SET NAMES 'utf8mb4'");
    
        $sql = "SELECT id_nacionalidad, nom_nacionalidad FROM nacionalidad";
        $res = $db->consulta($sql);
    
        $nacionalidades = [];
        while ($row = $db->fetch_array($res)) {
            $nacionalidades[$row['id_nacionalidad']] = $row['nom_nacionalidad'];
        }
    
        $db->LimpiarConsulta();
        $db->CerrarConexion();
    
        return $nacionalidades;
    }
    
    public function obtenerEstadosCiviles()
    {
        $db = new MySQL("base", "", "");
        $db->consulta("SET NAMES 'utf8mb4'");
    
        $sql = "SELECT id_estado_matrimonio, nom_estado_matrimonio FROM estado_matrimonio";
        $res = $db->consulta($sql);
    
        $estados = [];
        while ($row = $db->fetch_array($res)) {
            $estados[$row['id_estado_matrimonio']] = $row['nom_estado_matrimonio'];
        }
    
        $db->LimpiarConsulta();
        $db->CerrarConexion();
    
        return $estados;
    }
    
    public function obtenerSexos()
    {
        $db = new MySQL("base", "", "");
        $db->consulta("SET NAMES 'utf8mb4'");
    
        $sql = "SELECT id_sexo, nom_sexo FROM sexo";
        $res = $db->consulta($sql);
    
        $sexos = [];
        while ($row = $db->fetch_array($res)) {
            $sexos[$row['id_sexo']] = $row['nom_sexo'];
        }
    
        $db->LimpiarConsulta();
        $db->CerrarConexion();
    
        return $sexos;
    }


    
    public function obtenerFuncionarios($id_colegio)
    {
        $db = new MySQL("personal", "", "");
        $db->consulta("SET NAMES 'utf8mb4'");
        
        $sql = "
            SELECT 
                f.id_funcionario, 
                f.run, 
                f.nombre, 
                f.ape_paterno, 
                f.ape_materno, 
                f.fnacimiento, 
                f.fallecido, 
                f.ffallecimiento, 
                f.lugar_nac, 
                f.id_nacionalidad,
                f.id_ecivil,
                f.id_sexo,
                f.identificador
            FROM funcionario f
            INNER JOIN funcionario_colegio fc 
                ON f.id_funcionario = fc.id_funcionario
            WHERE fc.id_colegio = $id_colegio 
              AND fc.vigente = 1
        ";
        
        $res = $db->consulta($sql);
        
        $funcionarios = [];
        while ($row = $db->fetch_array($res)) {
            $funcionarios[] = $row;
        }
    
        $db->LimpiarConsulta();
        $db->CerrarConexion();
    
        return $funcionarios;
    }
    public function obtenerDepartamentos()
        {
            // Conexión a la misma BD que usas en obtenerFuncionarios
            $db = new MySQL("personal", "", "");
            $db->consulta("SET NAMES 'utf8mb4'");

            $sql = "
                SELECT 
                    id,
                    codigo,
                    nombre,
                    cod_payroll,
                    nombre_corto
                FROM departamentos
                ORDER BY nombre ASC
            ";

            $res = $db->consulta($sql);

            $departamentos = [];
            while ($row = $db->fetch_array($res)) {
                $departamentos[] = $row;
            }

            $db->LimpiarConsulta();
            $db->CerrarConexion();

            return $departamentos;
        }
public function obtenerParametrosHorasNoLectivas($ano, $idColegio)
{
    // Aseguramos tipos
    $ano       = (int)$ano;
    $idColegio = (int)$idColegio;

    $db = new MySQL("personal", "", "");
    $db->consulta("SET NAMES 'utf8mb4'");

        $sql = "
            SELECT 
                d.id                  AS id_departamento,
                d.nombre              AS nombre_departamento,
                d.nombre_corto        AS nombre_corto,
                j.valor_jefatura      AS jefatura_curso,
                t.valor_tutoria       AS tutoria,
                a.valor_asamblea      AS horas_asamblea,
                p.h_planificacion     AS horas_planificacion

            FROM departamentos d

            LEFT JOIN calculo_jefatura j
                ON j.id_asignatura = d.id
            AND j.ano          = $ano
            AND j.id_colegio   = $idColegio

            LEFT JOIN calculo_tutoria t
                ON t.id_asignatura = d.id
            AND t.ano          = $ano
            AND t.id_colegio   = $idColegio

            LEFT JOIN calculo_asamblea a
                ON a.id_asignatura = d.id
            AND a.ano          = $ano
            AND a.id_colegio   = $idColegio

            LEFT JOIN calculo_planificacion p
                ON p.id_asignatura = d.id
            AND p.ano          = $ano
            AND p.id_colegio   = $idColegio

            WHERE d.id NOT IN (17,18,19,20,21,22,23)

            ORDER BY d.id ASC
        ";


    // echo $sql; // para depurar si quieres

    $res  = $db->consulta($sql);
    $data = [];

    while ($row = $db->fetch_array($res)) {
        $data[] = [
            'id_departamento' => (int)$row['id_departamento'],
            'nombre'          => $row['nombre_departamento'],
            'nombre_corto'    => $row['nombre_corto'],       //  AQUÍ FALTABA
            'jefatura'        => $row['jefatura_curso'],
            'tutoria'         => $row['tutoria'],
            'asamblea'        => $row['horas_asamblea'],
            'planificacion'   => $row['horas_planificacion'],
        ];
    }

    $db->LimpiarConsulta();

    return $data;
}

public function obtenerFactorPlanificacionAsamblea($ano)
{
    $ano       = (int)$ano;

    if ($ano <= 0) {
        return 0.5;
    }

    $db = new MySQL("personal", "", "");
    $db->consulta("SET NAMES 'utf8mb4'");

    $sql = "
        SELECT valor
        FROM calculo_factor_planificacion
        WHERE ano = $ano
        LIMIT 1
    ";

    $res = $db->consulta($sql);
    if ($res && $db->num_rows($res) > 0) {
        $row = $db->fetch_array($res);
        $db->LimpiarConsulta();
        $db->CerrarConexion();
        return is_numeric($row['valor']) ? (float)$row['valor'] : 0.5;
    }

    $db->LimpiarConsulta();
    $db->CerrarConexion();
    return 0.5;
}

/**
 * Rescata los valores configurados para Perfeccionamiento Martes.
 *
 * Esta función obtiene, por año y colegio, los valores usados por el mantenedor
 * de cálculos particulares. Devuelve la lista de departamentos/asignaturas junto
 * al valor de perfeccionamiento martes configurado para cada uno.
 *
 * Nota etapa 1: la tabla calculo_perfeccionamiento_martes guarda un valor por
 * año/colegio, por eso el mismo valor se muestra para cada departamento.
 *
 * @param int $ano Año de configuración.
 * @param int $idColegio Colegio sobre el cual se consultan los valores.
 * @return array Lista de departamentos/asignaturas con su valor configurado.
 */
public function obtenerCalculoPerfeccionamientoMartes($ano, $idColegio)
{
    $ano = (int)$ano;
    $idColegio = (int)$idColegio;

    $db = new MySQL("personal", "", "");
    $db->consulta("SET NAMES 'utf8mb4'");

    $sql = "
        SELECT
            d.id AS id_departamento,
            d.nombre AS nombre_departamento,
            d.nombre_corto AS nombre_corto,
            cpm.valor_perfeccionamiento_martes AS perfeccionamiento_martes
        FROM departamentos d
        LEFT JOIN calculo_perfeccionamiento_martes cpm
            ON cpm.ano = $ano
           AND cpm.id_colegio = $idColegio
        WHERE d.id NOT IN (17,18,19,20,21,22,23)
        ORDER BY d.id ASC
    ";

    $res = $db->consulta($sql);
    $data = [];

    while ($row = $db->fetch_array($res)) {
        $data[] = [
            'id_departamento' => (int)$row['id_departamento'],
            'nombre' => $row['nombre_departamento'],
            'nombre_corto' => $row['nombre_corto'],
            'perfeccionamiento_martes' => $row['perfeccionamiento_martes'],
        ];
    }

    $db->LimpiarConsulta();
    $db->CerrarConexion();

    return $data;
}

/**
 * Rescata los colegios activos disponibles para filtros administrativos.
 *
 * Esta función se utiliza en mantenedores donde un Super Admin o Administrador SEDUC
 * puede seleccionar el colegio sobre el cual desea trabajar. Los administradores de
 * colegio no deben usar este listado para cambiar su alcance.
 *
 * @return array Lista de colegios activos con id y nombre.
 */
public function listarColegiosActivos()
{
    $db = new MySQL("comun", "", "");
    $db->consulta("SET NAMES 'utf8mb4'");

    $sql = "
        SELECT
            id_colegio,
            nom_colegio
        FROM colegio
        ORDER BY nom_colegio ASC
    ";

    $res = $db->consulta($sql);
    $colegios = [];

    while ($res && ($row = $db->fetch_array($res))) {
        $colegios[] = [
            'id_colegio' => (int)$row['id_colegio'],
            'nombre' => $row['nom_colegio'],
        ];
    }

    $db->LimpiarConsulta();
    $db->CerrarConexion();

    return $colegios;
}

/**
 * Registra una auditoría de cambios en parámetros de cálculo.
 *
 * Guarda quién modificó un parámetro, sobre qué colegio y año, qué tabla/campo
 * fue afectado y cuál fue el valor anterior y nuevo. Esta auditoría permite
 * revisar cambios realizados en mantenedores críticos del módulo de presupuesto.
 *
 * @param int $idUsuario Usuario que realiza el cambio.
 * @param int $idUsuarioTipo Tipo de usuario al momento del cambio.
 * @param int $idColegio Colegio afectado.
 * @param int $ano Año afectado.
 * @param string $tablaAfectada Tabla modificada.
 * @param string|null $campoAfectado Campo modificado.
 * @param int|null $idReferencia Identificador relacionado, si aplica.
 * @param string|null $valorAnterior Valor antes del cambio.
 * @param string|null $valorNuevo Valor después del cambio.
 * @param string $accion Acción realizada: INSERT, UPDATE o DELETE.
 * @return bool
 */
public function registrarLogParametroCalculo($idUsuario, $idUsuarioTipo, $idColegio, $ano, $tablaAfectada, $campoAfectado, $idReferencia, $valorAnterior, $valorNuevo, $accion)
{
    $db = new MySQL("personal", "", "");
    $db->consulta("SET NAMES 'utf8mb4'");

    $ipUsuario = isset($_SERVER["REMOTE_ADDR"]) ? $_SERVER["REMOTE_ADDR"] : "";
    $userAgent = isset($_SERVER["HTTP_USER_AGENT"]) ? $_SERVER["HTTP_USER_AGENT"] : "";

    $valores = [
        "id_usuario" => (int)$idUsuario,
        "id_usuario_tipo" => (int)$idUsuarioTipo,
        "id_colegio" => (int)$idColegio,
        "ano" => (int)$ano,
        "tabla_afectada" => $tablaAfectada,
        "campo_afectado" => $campoAfectado,
        "id_referencia" => $idReferencia,
        "valor_anterior" => $valorAnterior,
        "valor_nuevo" => $valorNuevo,
        "accion" => $accion,
        "ip_usuario" => $ipUsuario,
        "user_agent" => $userAgent,
    ];

    $campos = [];
    $datos = [];

    foreach ($valores as $campo => $valor) {
        if (!$db->columnExists("log_parametros_calculo", $campo)) {
            continue;
        }

        $campos[] = "`" . $campo . "`";
        if ($valor === null) {
            $datos[] = "NULL";
        } elseif (in_array($campo, ["id_usuario", "id_usuario_tipo", "id_colegio", "ano", "id_referencia"])) {
            $datos[] = (string)(int)$valor;
        } else {
            $datos[] = "'" . $db->escape($valor) . "'";
        }
    }

    if (empty($campos)) {
        return false;
    }

    $sql = "INSERT INTO log_parametros_calculo (" . implode(", ", $campos) . ") VALUES (" . implode(", ", $datos) . ")";
    $db->consulta($sql);

    return true;
}


public function cabeceras_distribucion()
{
    $db = new MySQL("personal", "", "");
    $db->consulta("SET NAMES 'utf8mb4'");

    $sql = "
        SELECT 
            id, 
            nombre, 
            descripcion, 
            titulo, 
            grupo,
            orden
        FROM cabeceras_distribucion
        ORDER BY orden ASC
    ";

    $consulta = $db->consulta($sql);

    $cabeceras = [];

    // Si la consulta falló, devolvemos vacío (y opcional: log)
    if (!$consulta) {
        // Para depuración rápida (puedes comentar después):
        // echo "Error SQL cabeceras_distribucion: " . $sql;
        $db->LimpiarConsulta();
        $db->CerrarConexion();
        return $cabeceras;
    }

    while ($row = $db->fetch_array($consulta)) {
        $cabeceras[] = $row;
    }

    $db->LimpiarConsulta();
    $db->CerrarConexion();

    return $cabeceras;
}

public function obtenerColegioPorIP($ip)
{
    $db = new MySQL("personal", "", "");

    $ip = addslashes(trim($ip));

    $rs = $db->consulta("
        SELECT 
            id_colegio,
            nom_colegio,
            color_principal,
            color_secundario
        FROM colegio
        WHERE ip = '{$ip}'
        LIMIT 1
    ");

    if ($rs && $db->num_rows($rs) > 0) {
        return $db->fetch_array($rs);
    }

    return null;
}
public function obtenerColegiosActivos()
{
    $db = new MySQL("personal", "", "");

    $datos = [];

    $rs = $db->consulta("
        SELECT 
            id_colegio,
            nom_colegio,
            web_colegio,
            email_entrevista,
            email_comunicaciones,
            color_principal,
            color_secundario
        FROM colegio
        WHERE estado = 1
        ORDER BY nom_colegio ASC
    ");

    if ($rs) {
        while ($row = $db->fetch_array($rs)) {
            $datos[] = $row;
        }
    }

    return $datos;
}
	}//fin clase
?>
