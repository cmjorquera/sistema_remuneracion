<?php
class pagina
{
	var $titulo;
	var $id_colegio;
	var $pag_tab="";
	var $menu_h_visibles=array();
	var $permisos_usuario=array();
	var $permisos_definidos=array();
	var $menu_v_tipo=array();
	
	public function __construct($id_pagina)
	{
		$this->titulo="";
	}//fin pagina
	
	public function tab($num)
	{
		$st="";
		for($i=1;$i<=$num;$i++)
			$st.="\t";
		return $st;
	}//fin tab
	
	public function cabeza($tab=0)
	{
		echo $this->tab(0).'<!doctype html>'."\n";
		echo $this->tab(0).'<html>'."\n";
		echo $this->tab(0).'<head>'."\n";
		echo $this->tab(1).'<meta charset="utf-8">'."\n";
		echo $this->tab(1).'<link rel="icon" type="image/png" href="imagen/favicon.png" />'."\n";
		echo $this->tab(1).'<title>'.$this->titulo.'</title>'."\n";
		
		//echo $this->tab(1).'<script src="http://code.jquery.com/jquery-latest.min.js" type="text/javascript"></script>'."\n";
		echo $this->tab(1).'<script src="../js/jquery-3.6.0.min.js"></script>'."\n";
		echo $this->tab(1).'<script src="../js/validar.js"></script>'."\n";
		echo $this->tab(1).'<link rel="stylesheet" type="text/css" href="../css/font-awesome.min.css">'."\n";
		echo $this->tab(1).'<link rel="stylesheet" type="text/css" href="../css/estilo.css">'."\n";
		echo $this->tab(1).'<link rel="stylesheet" type="text/css" href="../css/tab.css">'."\n";
		
		if($tab!=7)
			echo $this->tab(1).'<link rel="stylesheet" type="text/css" href="../css/form.css">'."\n";
		
		echo $this->tab(0).'</head>'."\n";
		echo $this->tab(0).'<body>'."\n";
	}// fin cabeza
	
	public function menu_h($activo)
	{
		$db = new MySQL("sistema_personal", "", "");
		
		$id_usuario = isset($_SESSION["id_usuario"]) ? (int)$_SESSION["id_usuario"] : 0;
		$ver = array_fill(1, 20, 1); // por defecto todos visibles
		$sql="select * from menu_h_usu where id_usuario='$id_usuario'";
		$consulta = $db->consultaSafe($sql);
		if($consulta !== false && $db->num_rows($consulta)>0)
		{
			$ver = array();
			$row = $db->fetch_array($consulta);
			for($i=1;$i<=20;$i++)
				$ver[$i]=$row["m".str_repeat("0",2-strlen($i)).$i];
		}
		if($consulta !== false) $db->LimpiarConsulta();

		echo $this->tab(2).'<div id="menu_h">'."\n";
		echo $this->tab(3).'<ul>'."\n";
		$sql="select * from menu_h order by orden";
		$consulta = $db->consulta($sql);
		if($db->num_rows($consulta)>0)
		{
			while($row = $db->fetch_array($consulta))
			{
				$mostrar_menu = isset($ver[$row["id_menu_h"]]) && (int)$ver[$row["id_menu_h"]] === 1;
				
				if($mostrar_menu)
				{
					if($row["final"]=="si")
					{
						echo $this->tab(4).'<li class="menu_h_final">';
                    echo '<a href="https://personas.seduc.cl/index.php" target="_top">'
                    . $row['icono'] . '&nbsp;'
                    . htmlspecialchars($row['menu'], ENT_QUOTES | ENT_HTML5, 'ISO-8859-1')
                    . '</a>' . "\n";
					}
					else
					{
						echo $this->tab(4).'<li>';
						echo '<a href="#"';
						if($activo==$row["id_menu_h"])
							echo ' class="active_h"';
						echo ' onclick="cambiopag('.$row["id_menu_h"].')">'.$row["icono"].'&nbsp;'.htmlentities($row["menu"],ENT_HTML5,"ISO-8859-1").'</a></li>'."\n";
					}
				}
			}
		}
		$db->LimpiarConsulta();
		$db->CerrarConexion();
		echo $this->tab(3).'</ul>'."\n";
		echo $this->tab(2).'</div>'."\n";
	}
	
	public function menu_v($menu)
	{
		$db = new MySQL("sistema_personal", "", "");
		$sql="SELECT * FROM menu_v WHERE id_menu_h='$menu' ORDER BY nivel_1, nivel_2, nivel_3, id_menu_v";
		$consulta = $db->consulta($sql);
		
		$nivel_1=array();
		$nivel_2=array();
		$nivel_3=array();
		
		if($db->num_rows($consulta)>0)
		{
			while($row = $db->fetch_array($consulta))
			{
				if($row["nivel_2"]=="0" && $row["nivel_3"]=="0")
					$nivel_1[$row["nivel_1"]]=$row;
				elseif($row["nivel_2"]!="0" && $row["nivel_3"]=="0")
					$nivel_2[$row["nivel_1"]][$row["nivel_2"]]=$row;
				else
					$nivel_3[$row["nivel_1"]][$row["nivel_2"]][]=$row;
			}
		}
		$db->LimpiarConsulta();
		$db->CerrarConexion();
		
		echo $this->tab(1).'<div id="cssmenu">'."\n";
		echo $this->tab(2).'<ul>'."\n";
		
		if(sizeof($nivel_1)>0)
		{
			$ini01=1;
			$fin01=sizeof($nivel_1);
			foreach($nivel_1 as $row01)
			{
				$submenu_nivel_2 = isset($nivel_2[$row01["nivel_1"]]) ? $nivel_2[$row01["nivel_1"]] : array();
				$ramas_nivel_2 = array();
				$tiene_hijos_visibles = false;
				
				if(sizeof($submenu_nivel_2)>0)
				{
					foreach($submenu_nivel_2 as $row02)
					{
						$submenu_nivel_3 = isset($nivel_3[$row01["nivel_1"]][$row02["nivel_2"]]) ? $nivel_3[$row01["nivel_1"]][$row02["nivel_2"]] : array();
						$items_nivel_3_visibles = array();
						
						if(sizeof($submenu_nivel_3)>0)
						{
							foreach($submenu_nivel_3 as $row03)
							{
								if($this->menu_v_item_visible($row03))
									$items_nivel_3_visibles[] = $row03;
							}
						}
						
						$visible_row02 = $this->menu_v_item_visible($row02);
						if($visible_row02 || sizeof($items_nivel_3_visibles)>0)
						{
							$ramas_nivel_2[] = array(
								"row" => $row02,
								"hijos" => $items_nivel_3_visibles
							);
							$tiene_hijos_visibles = true;
						}
					}
				}
				
				$visible_row01 = $this->menu_v_item_visible($row01);
				if(!$visible_row01 && !$tiene_hijos_visibles)
				{
					$ini01++;
					continue;
				}
				
				$clase="";
				$clase = $tiene_hijos_visibles ? " class='has-sub'" : $clase;
				$clase = $ini01 == $fin01 ? " class='last'" : $clase;
				
				echo $this->tab(3)."<li$clase>"."\n";
				$ico1 = !empty($row01["icono"]) ? $row01["icono"] : "circle-o";

				echo $this->tab(4).'<a href="JavaScript:cambiopag('.$menu.','.$row01["nivel_1"].",'".$row01["pagina"]."'".',0)">';
				echo '<i class="fa fa-'.$ico1.' menu-ico"></i> ';
				echo '<span class="label">'.htmlentities($row01["menu"],ENT_HTML5,"ISO-8859-1").'</span>';
				echo "</a>\n";

				
				if(sizeof($ramas_nivel_2)>0)
				{
					$ini02=1;
					$fin02=sizeof($ramas_nivel_2);
					echo $this->tab(4)."<ul>\n";
					foreach($ramas_nivel_2 as $rama02)
					{
						$row02=$rama02["row"];
						$hijos03=$rama02["hijos"];
						$fin03=sizeof($hijos03);
						
						$clase="";
						$clase = $fin03 != 0 ? " class='has-sub'" : $clase;
						$clase = $ini02 == $fin02 ? " class='last'" : $clase;
						
						echo $this->tab(5)."<li$clase>"."\n";
						$ico2 = !empty($row02["icono"]) ? $row02["icono"] : "angle-right";

						echo $this->tab(6).'<a href="JavaScript:cambiopag('.$menu.','.$row01["nivel_1"].",'".$row02["pagina"]."'".',0)">';
						echo '<i class="fa fa-'.$ico2.' menu-ico"></i> ';
						echo '<span class="label">'.htmlentities($row02["menu"],ENT_HTML5,"ISO-8859-1").'</span>';
						echo "</a>\n";

						
						if($fin03>0)
						{
							$ini03=1;
							echo $this->tab(7)."<ul>\n";
							foreach($hijos03 as $row03)
							{
								$clase="";
								$clase = $ini03 == $fin03 ? " class='last'" : $clase;
								echo $this->tab(8)."<li$clase>"."\n";

								$ico3 = !empty($row03["icono"]) ? $row03["icono"] : "angle-double-right";

								echo '<a href="JavaScript:cambiopag('.$menu.','.$row01["nivel_1"].",'".$row03["pagina"]."'".',0)">';
								echo '<i class="fa fa-'.$ico3.' menu-ico"></i> ';
								echo '<span class="label">'.htmlentities($row03["menu"],ENT_HTML5,"ISO-8859-1").'</span>';
								echo "</a>\n";

								echo $this->tab(8)."</li>"."\n";
								$ini03++;
							}
							echo $this->tab(7)."</ul>\n";
						}
						echo $this->tab(6)."</li>"."\n";
						$ini02++;
					}//fin while 2
					echo $this->tab(5)."</ul>\n";
				}
				echo $this->tab(3)."</li>"."\n";
				$ini01++;
			}//fin while nivel 1
		}
		echo $this->tab(2).'</ul>'."\n";
		echo $this->tab(1).'</div>'."\n";
	}//fin menu_v

	public function cargar_permisos_usuario()
	{
		if(sizeof($this->permisos_usuario)>0)
			return;
		
		if(!isset($_SESSION["id_usuario"]) || !isset($_SESSION["id_colegio"]))
			return;
		
		$db = new MySQL("sistema_personal", "", "");
		$sql="SELECT pu.id_permiso, pu.permiso, p.nom_permiso ";
		$sql.="FROM permiso_usuario pu ";
		$sql.="INNER JOIN permiso p ON p.id_permiso=pu.id_permiso ";
		$sql.="WHERE pu.id_usuario='".$_SESSION["id_usuario"]."' ";
		$sql.="AND pu.id_colegio='".$_SESSION["id_colegio"]."'";
		$consulta = $db->consultaSafe($sql);
		if($consulta !== false && $db->num_rows($consulta)>0)
		{
			while($row=$db->fetch_array($consulta))
			{
				$this->permisos_usuario[$row["id_permiso"]]=$row["permiso"];
			}
		}
		if($consulta !== false) $db->LimpiarConsulta();
		$db->CerrarConexion();
	}

	public function cargar_menu_v_tipo()
	{
		if(sizeof($this->menu_v_tipo)>0)
			return;

		if(!isset($_SESSION["id_usuario"]))
			return;

		$db = new MySQL("sistema_personal", "", "");
		$id_usuario = (int)$_SESSION["id_usuario"];
		$sql="SELECT id_menu_v, permiso FROM menu_v_usu WHERE id_usuario='$id_usuario'";
		$consulta = $db->consultaSafe($sql);
		if($consulta !== false && $db->num_rows($consulta)>0)
		{
			while($row=$db->fetch_array($consulta))
			{
				$this->menu_v_tipo[(int)$row["id_menu_v"]]=$row["permiso"];
			}
		}
		if($consulta !== false) $db->LimpiarConsulta();
		$db->CerrarConexion();
	}

	public function normaliza_clave_permiso($texto)
	{
		$texto=strtoupper((string)$texto);
		$texto=preg_replace('/[^A-Z0-9]+/','_',$texto);
		$texto=trim($texto,'_');
		return $texto;
	}

	public function obtener_claves_permiso_menu_v($row)
	{
		$claves=array();
		$claves[]="MENU_V_ID_".$row["id_menu_v"];
		$claves[]="MENU_V_".$row["id_menu_h"]."_".$row["nivel_1"]."_".$row["nivel_2"]."_".$row["nivel_3"];
		if(isset($row["pagina"]) && $row["pagina"]!="")
			$claves[]="PAGINA_".$this->normaliza_clave_permiso($row["pagina"]);
		return array_unique($claves);
	}

	public function obtener_permiso_definido($clave)
	{
		if(isset($this->permisos_definidos[$clave]))
			return $this->permisos_definidos[$clave];
		
		$db = new MySQL("sistema_personal", "", "");
		$clave_sql = $db->escape($clave);
		$sql="SELECT id_permiso FROM permiso WHERE nom_permiso='$clave_sql' LIMIT 1";
		$consulta = $db->consultaSafe($sql); // no exit si la tabla no existe
		$id_permiso = 0;
		if($consulta !== false && $db->num_rows($consulta)>0)
		{
			$row=$db->fetch_array($consulta);
			$id_permiso=(int)$row["id_permiso"];
		}
		if($consulta !== false) $db->LimpiarConsulta();
		$db->CerrarConexion();

		$this->permisos_definidos[$clave]=$id_permiso;
		return $id_permiso;
	}

	public function menu_v_item_visible($row)
	{
		$this->cargar_permisos_usuario();
		$this->cargar_menu_v_tipo();
		
		$claves=$this->obtener_claves_permiso_menu_v($row);
		$hay_permiso_definido=false;
		$permiso_usuario_definido=false;
		foreach($claves as $clave)
		{
			$id_permiso=$this->obtener_permiso_definido($clave);
			if($id_permiso>0)
			{
				$hay_permiso_definido=true;
				if(isset($this->permisos_usuario[$id_permiso]))
				{
					$permiso_usuario_definido=true;
					if($this->permisos_usuario[$id_permiso]=="si")
						return true;
				}
			}
		}

		if($permiso_usuario_definido)
			return false;

		$id_menu_v=isset($row["id_menu_v"]) ? (int)$row["id_menu_v"] : 0;
		if($id_menu_v>0 && isset($this->menu_v_tipo[$id_menu_v]))
			return (int)$this->menu_v_tipo[$id_menu_v] === 1;
		
		if(!$hay_permiso_definido)
			return true;
		
		return false;
	}

	public function menu_h_tiene_hijos_visibles($id_menu_h)
	{
		if(isset($this->menu_h_visibles[$id_menu_h]))
			return $this->menu_h_visibles[$id_menu_h];
		
		$db = new MySQL("sistema_personal","","");
		$sql="SELECT * FROM menu_v WHERE id_menu_h='$id_menu_h' ORDER BY nivel_1, nivel_2, nivel_3";
		$consulta=$db->consultaSafe($sql);
		$visible=false;
		if($consulta !== false && $db->num_rows($consulta)>0)
		{
			while($row=$db->fetch_array($consulta))
			{
				if($this->menu_v_item_visible($row))
				{
					$visible=true;
					break;
				}
			}
		}
		if($consulta !== false) $db->LimpiarConsulta();
		$db->CerrarConexion();
		
		$this->menu_h_visibles[$id_menu_h]=$visible;
		return $visible;
	}
	
	public function menu_all_seduc($menu_activo = 1)
	{
		$db = new MySQL("sistema_personal", "", "");

		$id_usuario = isset($_SESSION["id_usuario"]) ? (int)$_SESSION["id_usuario"] : 0;
		$ver = array_fill(1, 20, 1);
		$sql = "SELECT * FROM menu_h_usu WHERE id_usuario='$id_usuario'";
		$res = $db->consultaSafe($sql);
		if ($res !== false && $db->num_rows($res) > 0) {
			$ver = [];
			$row = $db->fetch_array($res);
			for ($i = 1; $i <= 20; $i++)
				$ver[$i] = $row["m" . str_pad($i, 2, '0', STR_PAD_LEFT)];
		}
		if ($res !== false) $db->LimpiarConsulta($res);

		$res_h = $db->consulta("SELECT * FROM menu_h ORDER BY orden");
		$grupos = []; $salir_item = null;
		while ($row_h = $db->fetch_array($res_h)) {
			$id_h = (int)$row_h['id_menu_h'];
			if (!isset($ver[$id_h]) || (int)$ver[$id_h] !== 1) continue;
			if ($row_h['final'] === 'si') { $salir_item = $row_h; continue; }
			$grupos[] = $row_h;
		}
		$db->LimpiarConsulta($res_h);

		foreach ($grupos as $row_h) {
			$id_h = (int)$row_h['id_menu_h'];
			$res_v = $db->consultaSafe("SELECT * FROM menu_v WHERE id_menu_h='$id_h' ORDER BY nivel_1, nivel_2, nivel_3, id_menu_v");
			$n1 = []; $n2 = []; $n3 = [];
			if ($res_v !== false && $db->num_rows($res_v) > 0) {
				while ($rv = $db->fetch_array($res_v)) {
					if ($rv['nivel_2'] == '0' && $rv['nivel_3'] == '0')
						$n1[$rv['nivel_1']] = $rv;
					elseif ($rv['nivel_2'] != '0' && $rv['nivel_3'] == '0')
						$n2[$rv['nivel_1']][$rv['nivel_2']] = $rv;
					else
						$n3[$rv['nivel_1']][$rv['nivel_2']][] = $rv;
				}
			}
			if ($res_v !== false) $db->LimpiarConsulta($res_v);
			if (empty($n1)) continue;

			$items = [];
			foreach ($n1 as $r1) {
				$vis1 = $this->menu_v_item_visible($r1);
				$subs = [];
				if (isset($n2[$r1['nivel_1']])) {
					foreach ($n2[$r1['nivel_1']] as $r2) {
						$kids = [];
						if (isset($n3[$r1['nivel_1']][$r2['nivel_2']])) {
							foreach ($n3[$r1['nivel_1']][$r2['nivel_2']] as $r3)
								if ($this->menu_v_item_visible($r3)) $kids[] = $r3;
						}
						if ($this->menu_v_item_visible($r2) || !empty($kids))
							$subs[] = ['row' => $r2, 'children' => $kids];
					}
				}
				if ($vis1 || !empty($subs)) $items[] = ['row' => $r1, 'subs' => $subs];
			}
			if (empty($items)) continue;

			echo '<div class="sp-group is-closed">';
			echo '<div class="sp-group__label">';
			echo '<span class="sp-group__icon">' . $row_h['icono'] . '</span>';
			echo '<span class="sp-group__text">' . htmlentities($row_h['menu'], ENT_HTML5, 'ISO-8859-1') . '</span>';
			echo '<i class="sp-group-arrow fa fa-chevron-down"></i>';
			echo '</div>';
			echo '<ul class="sp-list">';
			$this->_render_sp_items($items);
			echo '</ul></div>';
		}

		if ($salir_item) {
			$ico = !empty($salir_item['icono']) ? htmlspecialchars($salir_item['icono']) : 'sign-out';
			$lbl = htmlentities($salir_item['menu'], ENT_HTML5, 'ISO-8859-1');
			echo '<div class="sp-group sp-group--salir"><ul class="sp-list">';
			echo '<li class="sp-item"><a class="sp-link sp-link--danger" href="salir.php" target="_top">';
			echo '<i class="sp-icon fa fa-' . $ico . '"></i><span class="sp-label">' . $lbl . '</span></a></li>';
			echo '</ul></div>';
		}
		$db->CerrarConexion();
	}

	private function _render_sp_items($items)
	{
		foreach ($items as $item) {
			$r1 = $item['row']; $subs = $item['subs'];
			$ico1 = !empty($r1['icono']) ? htmlspecialchars($r1['icono']) : 'circle-o';
			$lbl1 = htmlentities($r1['menu'], ENT_HTML5, 'ISO-8859-1');
			$pag1 = htmlspecialchars($r1['pagina'], ENT_QUOTES);
			$has  = !empty($subs);
			echo '<li class="sp-item' . ($has ? ' sp-has-sub' : '') . '">';
			echo '<a class="sp-link" href="' . ($has ? '#' : 'JavaScript:void(0)') . '"';
			if (!$has && $r1['pagina']) echo ' onclick="spNavegar(\'' . $pag1 . '\')"';
			echo '><i class="sp-icon fa fa-' . $ico1 . '"></i><span class="sp-label">' . $lbl1 . '</span>';
			if ($has) echo '<i class="sp-arrow fa fa-chevron-right"></i>';
			echo '</a>';
			if ($has) {
				echo '<ul class="sp-submenu">';
				foreach ($subs as $sub) {
					$r2 = $sub['row']; $kids = $sub['children'];
					$ico2 = !empty($r2['icono']) ? htmlspecialchars($r2['icono']) : 'angle-right';
					$lbl2 = htmlentities($r2['menu'], ENT_HTML5, 'ISO-8859-1');
					$pag2 = htmlspecialchars($r2['pagina'], ENT_QUOTES);
					$has2 = !empty($kids);
					echo '<li class="sp-item' . ($has2 ? ' sp-has-sub' : '') . '">';
					echo '<a class="sp-link" href="' . ($has2 ? '#' : 'JavaScript:void(0)') . '"';
					if (!$has2 && $r2['pagina']) echo ' onclick="spNavegar(\'' . $pag2 . '\')"';
					echo '><i class="sp-icon fa fa-' . $ico2 . '"></i><span class="sp-label">' . $lbl2 . '</span>';
					if ($has2) echo '<i class="sp-arrow fa fa-chevron-right"></i>';
					echo '</a>';
					if ($has2) {
						echo '<ul class="sp-submenu">';
						foreach ($kids as $r3) {
							$ico3 = !empty($r3['icono']) ? htmlspecialchars($r3['icono']) : 'angle-double-right';
							$lbl3 = htmlentities($r3['menu'], ENT_HTML5, 'ISO-8859-1');
							$pag3 = htmlspecialchars($r3['pagina'], ENT_QUOTES);
							echo '<li class="sp-item"><a class="sp-link" href="JavaScript:void(0)"';
							if ($r3['pagina']) echo ' onclick="spNavegar(\'' . $pag3 . '\')"';
							echo '><i class="sp-icon fa fa-' . $ico3 . '"></i><span class="sp-label">' . $lbl3 . '</span></a></li>';
						}
						echo '</ul>';
					}
					echo '</li>';
				}
				echo '</ul>';
			}
			echo '</li>';
		}
	}

	public function header()
	{
		echo $this->tab(1).'<header>'."\n";
		echo $this->tab(2).'<div class="div_cabeza">'."\n";
		echo $this->tab(3).'<div style="width: 10%; text-align: center; float: left; padding-top: 5px">'."\n";
		echo $this->tab(4).'<img src="imagen/escudo/'.$_SESSION["id_colegio"].'.png" alt="'.htmlentities($_SESSION["nom_colegio"],ENT_HTML5,"ISO-8859-1").'"/>'."\n";
		echo $this->tab(3).'</div>'."\n";
		echo $this->tab(3).'<div style="width: 75%; text-align: left; float: left; padding-top: 5px;">'."\n";
		echo $this->tab(4).'<strong>'.htmlentities($_SESSION["nom_usuario"],ENT_HTML5,"ISO-8859-1").'</strong><br/>'."\n";
		echo $this->tab(4).'<span style="font-size: 12px">'."\n";
		echo $this->tab(5).'ID usuario '.(isset($_SESSION["id_usuario"]) ? (int)$_SESSION["id_usuario"] : 0).' · '.htmlentities($_SESSION["nom_colegio"],ENT_HTML5,"ISO-8859-1")."\n";
		echo $this->tab(4).'</span>'."\n";
		echo $this->tab(3).'</div>'."\n";
		echo $this->tab(3).'<div style="width: 12%; text-align: right; float: left; padding-top: 5px; padding-right: 5px">'."\n";
		echo $this->tab(4).'<img src="imagen/siae-vestical.png" height="50" alt=""/>'."\n";
		echo $this->tab(3).'</div>'."\n";
		echo $this->tab(2).'</div>'."\n";
		echo $this->tab(2).'<div style="clear:both"></div>'."\n";
		$this->menu_h($_SESSION["menu"]);
		echo $this->tab(1).'</header>'."\n";
	}
	
	public function tabs($grupo,$activo,$id)
	{
		$db=new MySQL("personal","","");
		echo $this->tab(3).'<ul>'."\n";
		$sql="select * from tab where grupo='$grupo' order by orden";
		$consulta = $db->consulta($sql);
		if($db->num_rows($consulta)>0)
		{
			while($row = $db->fetch_array($consulta))
			{
				echo $this->tab(4).'<li>';
				echo '<a href="tab.php?grupo='.$grupo.'&activo='.$row["id_tab"]."&id=".$id.'"';
				if($activo==$row["id_tab"])
				{
					echo ' class="active_t"';
					$this->pag_tab=$row["pagina"];
				}
				echo '>'.$row["icono"].'&nbsp;'.htmlentities($row["tab"],ENT_HTML5,"ISO-8859-1").'</a></li>'."\n";
				
				
			}
		}
		$db->LimpiarConsulta();
		$db->CerrarConexion();
		echo $this->tab(3).'</ul>'."\n";
	}
	
}//fin pagina
?>
