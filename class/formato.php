<?php
class formato
	{
		public $menu=array("","Inicio","Sobre Nosotros","Características","Módulos","Contacto","Ingreso al Sistema");
		public $pagina=array("","index.php","snosotros.php","caracteristicas.php","modulo.php","contact.php","index.php");
		
		function cabeza($op)
			{
				echo '<!doctype html>
<html>
<head>
	<meta charset="utf-8">
	<title>Siae Ltda.</title>
	<meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
	<link rel="shortcut icon" href="favicon.png" type="image/png">'."\n";
	
	switch($op)
		{
			case 1:
				echo '<meta name="description" content="Sistema de administración académica para colegios, con módulo: de postulación alumnos, de planes de estudios, familias, calificaciones y apoderados.">'."\n";
			break;
			case 2:
				echo '<meta name="description" content="Sistema de administración académica para colegios, respaldo de 15 años de experiencia en colegio y desarrollado de software">'."\n";
			break;
			case 3:
				echo '<meta name="description" content="Sistema de administración académica para colegios, módulos integrados y intuitivos en su uso">'."\n";
			break;
			case 4:
				echo '<meta name="description" content="Sistema de administración académica para colegios, catátanos para saber más de nosotros">'."\n";
			break;
			case 5:
				echo '<meta name="description" content="Sistema de administración académica para colegios, ingreso al sistema">'."\n";
			break;
		}
	
	echo '<meta name="keywords" content="Sistema Académico, Calificaciones, Colegio, Sistema de Notas, Email para Apoderados, Libreta de notas, Informe académicos, Concentración de Notas, Anotaciones, Libro de clases">'."\n";
	
	echo '<meta name="author" content="Siae ltda.">'."\n";
	echo '<link href="style.css" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="js/cufon-yui.js"></script>
	<script type="text/javascript" src="js/arial.js"></script>
	<script type="text/javascript" src="js/cuf_run.js"></script>
</head>

<body>
<div class="main">
	<div class="header">
		<div class="header_resize">
			<div class="logo">
				<img src="images/siae/siae_v.png" width="140" height="58" alt=""/>
			</div>
			<div class="menu">
				
			</div>
			<div class="clr"></div>
		</div>
	</div>';
			}//fin cabeza
			
	function pie()
		{
			echo '	<div class="footer">
		<div class="footer_resize">
			<p class="lf">&copy; Copyright 2016 Siae Ltda. Diseñado por Siae Ltda.</p>
		</div>
		<div class="clr"></div>
	</div>
</div>
</body>
</html>';
		}//fin pie
	}//fin Clase
?>
