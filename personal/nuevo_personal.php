<?php
	session_start();
	require("../class/mysql.php");
	require('../class/funciones.php');
	require("../class/pagina.php");
	$funcion=new funciones();
	
	foreach($_POST as $nombre_campo => $valor) 
		{
			$valor=str_replace("'","''",$valor);
			$asignacion = "\$".$nombre_campo."='".addslashes($valor)."';";
			eval($asignacion);
			
			$nombre=substr($nombre_campo,0,7);
			$numero=(int)substr($nombre_campo,7,2);
		
			if($nombre=="f_valor")
				$filtro_val[$numero]=addslashes($valor);
			
			if($nombre=="ffiltro")
				$filtro_fil[$numero]=addslashes($valor);
		}
	
	foreach ($_GET as $nombre_campo => $valor) 
		{
			$valor=str_replace("'","''",$valor);
			$asignacion = "\$".$nombre_campo."='".addslashes($valor)."';";
			eval($asignacion);
		}
	
	//carga array con colegios
	$l_colegio=$funcion->carga_array_tabla("colegio","comun");	
	
	//datos tabla
	$campo_orden=array("id_funcionario",  "run", "ape_paterno", "ape_materno","nom_pila","id_colegio");
	$campo_nombre=array(             "","R.U.N","Ape. Paterno","Ape. Materno", "Nombres",   "Colegio");
	$campo_numtxt=array(             "",  "txt",         "txt",         "txt",     "txt",       "txt");
	$lcampo=sizeof($campo_nombre)-1; 

	//inicializacion de variables
	$num_pagina=isset($num_pagina) ? $num_pagina: 1;
	$orden=isset($orden) ? $orden: 1;
	$orden_da=isset($orden_da) ? $orden_da : "ASC";
	$foco=isset($foco) ? $foco : 0;
	$sel_filtro=isset($sel_filtro) ? $sel_filtro: 0;

	for($i=1;$i<=$lcampo;$i++)
		{
			$filtro_val[$i]=isset($filtro_val[$i]) ? $filtro_val[$i] : "";
			$filtro_fil[$i]=isset($filtro_fil[$i]) ? $filtro_fil[$i] : 3;
		}

	
	$alu_ini=$funcion->fila_hoja*$num_pagina-$funcion->fila_hoja;
	
	//consulta sql a mostrar
	$sql="SELECT funcionario.id_funcionario,nom_pila,ape_paterno,ape_materno,run,id_colegio ";
	$sql.="FROM funcionario,funcionario_colegio ";
	$sql.="WHERE funcionario.id_funcionario=funcionario_colegio.id_funcionario ";
	$sql.="and id_colegio='".$_SESSION["id_colegio"]."'";
	
	//carga filtro
	for($i=1;$i<=$lcampo;$i++)
		if($campo_numtxt[$i]=="txt")
			$sql.=$funcion->aplica_filtro_txt($filtro_fil[$i],$campo_orden[$i],$filtro_val[$i]);
		else
			$sql.=$funcion->aplica_filtro_txt($filtro_fil[$i],$campo_orden[$i],$filtro_val[$i]);

	$st=$sql;
	
	$db = new MySQL("personal","","");  
	$consulta = $db->consulta($st);
	
	$fin_pagina=0;
	$n_postulante=$db->num_rows($consulta);
	$paso=$db->num_rows($consulta);
	while($paso>0)
		{
			$fin_pagina++;
			$paso-=$funcion->fila_hoja;
		}
	$pagina = new pagina(0);
	$pagina->cabeza();
?>
	<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
	<style>
		* { box-sizing: border-box; }
		body {
			background: #eef5fb;
			margin: 0;
			color: #0b2f5b;
		}
		.np-wrap {
			padding: 26px;
		}
		.np-hero {
			background: linear-gradient(135deg, #0b3a66, #1d75b9);
			color: #fff;
			border-radius: 18px;
			padding: 26px 30px;
			margin-bottom: 22px;
			box-shadow: 0 15px 35px rgba(11,58,102,.18);
		}
		.np-hero h2 {
			margin: 0;
			font-size: 28px;
			line-height: 1.15;
			font-weight: 800;
			color: #fff;
		}
		.np-hero p {
			margin: 8px 0 0;
			color: rgba(255,255,255,.9);
			font-size: 16px;
		}
		.np-card {
			background: #fff;
			border-radius: 16px;
			border: 1px solid #dce8f5;
			box-shadow: 0 8px 24px rgba(11,58,102,.08);
			overflow: hidden;
			width: 100%;
		}
		.np-card__header {
			padding: 18px 20px;
			border-bottom: 1px solid #eaf0f6;
		}
		.np-card__header h3 {
			margin: 0 0 5px;
			color: #0b2f5b;
			font-size: 20px;
			font-weight: 800;
		}
		.np-card__header p {
			margin: 0;
			color: #5d6f86;
			font-size: 14px;
		}
		.np-form {
			padding: 22px 20px 24px;
		}
		.np-alert {
			display: none;
			align-items: flex-start;
			gap: 10px;
			margin-bottom: 18px;
			padding: 13px 14px;
			border: 1px solid #f5c2c7;
			border-radius: 10px;
			background: #f8d7da;
			color: #842029;
			font-size: 14px;
			font-weight: 700;
		}
		.np-alert--danger {
			border-color: #f5c2c7;
			background: #f8d7da;
			color: #842029;
		}
		.np-alert--warning {
			border-color: #ffecb5;
			background: #fff3cd;
			color: #664d03;
		}
		.np-alert--info {
			border-color: #b6effb;
			background: #cff4fc;
			color: #055160;
		}
		.np-alert.is-visible {
			display: flex;
		}
		.np-alert i {
			font-size: 18px;
			line-height: 1.2;
		}
		.np-field {
			max-width: 360px;
			margin-bottom: 18px;
		}
		.np-label {
			display: block;
			margin-bottom: 8px;
			color: #5d6f86;
			font-size: 14px;
			font-weight: 800;
			text-transform: uppercase;
		}
		.np-input {
			width: 100%;
			padding: 12px 13px;
			border: 1px solid #cfdbea;
			border-radius: 10px;
			font: inherit;
			font-size: 15px;
			background: #fff;
			color: #1f2a37;
			outline: none;
			transition: border-color .18s, box-shadow .18s;
		}
		.np-input:focus {
			border-color: #1369ab;
			box-shadow: 0 0 0 3px rgba(19,105,171,.12);
		}
		.np-actions {
			display: flex;
			gap: 12px;
			flex-wrap: wrap;
		}
		.np-btn {
			background: #0b3a66;
			color: #fff;
			border: 0;
			border-radius: 10px;
			padding: 12px 18px;
			cursor: pointer;
			font-weight: 800;
			display: inline-flex;
			align-items: center;
			justify-content: center;
			gap: 8px;
			text-decoration: none;
			min-width: 128px;
		}
		.np-btn:hover {
			background: #124f82;
			color: #fff;
			text-decoration: none;
		}
		.np-help {
			display: block;
			margin-top: 7px;
			color: #6d7f93;
			font-size: 13px;
		}
		@media (max-width: 1000px) {
			.np-wrap { padding: 18px; }
		}
	</style>
	<script type="text/javascript" src="../js/validar.js" ></script>
	<script type="text/javascript">
		var error_rut=false;
		var consultaRunActual = "";

		function normalizarRun(valor) {
			return (valor || "").toUpperCase().replace(/\./g, "").replace(/\s+/g, "");
		}

		function mostrarAviso(tipo, mensaje) {
			var alerta = document.getElementById("np-alert");
			var textoAlerta = document.getElementById("np-alert-text");
			var iconoAlerta = document.getElementById("np-alert-icon");
			if (!alerta || !textoAlerta) return;

			alerta.className = "np-alert np-alert--" + tipo + " is-visible";
			textoAlerta.innerHTML = mensaje;
			if (iconoAlerta) {
				iconoAlerta.className = tipo == "danger"
					? "bi bi-exclamation-triangle-fill"
					: (tipo == "warning" ? "bi bi-info-circle-fill" : "bi bi-check-circle-fill");
			}
		}

		function ocultarAviso() {
			var alerta = document.getElementById("np-alert");
			if (alerta) alerta.classList.remove("is-visible");
		}

		function revisarRunFuncionario() {
			var campo = document.formulario.run;
			if (!campo) return;

			error_rut = validarun(campo.value, 1);
			ocultarAviso();

			if (!error_rut) {
				mostrarAviso("danger", "Hay errores en el formulario<br>R.U.N. no valido");
				return;
			}

			var run = normalizarRun(campo.value);
			if (!run) return;

			consultaRunActual = run;
			fetch("ajax_validar_run.php?run=" + encodeURIComponent(run))
				.then(function (resp) { return resp.json(); })
				.then(function (data) {
					if (consultaRunActual !== run) return;
					if (!data || !data.ok) return;

					if (data.existe) {
						var nombre = data.nombre ? " (" + data.nombre + ")" : "";
						mostrarAviso("info", "Este R.U.N. ya existe en el sistema" + nombre + ". Al guardar se abrirá su ficha.");
					} else {
						mostrarAviso("warning", "Funcionario no existe. Si quieres agregarlo, presiona <strong>Guardar</strong> para abrir la ficha de nuevo funcionario.");
					}
				})
				.catch(function () {});
		}

		function enviar()
		{
			var error="";
			if (document.formulario.run) error_rut = validarun(document.formulario.run.value, 1);
			if(!error_rut)		error+="\n- R.U.N. no valido";
			ocultarAviso();
			if(error!="")
			{
				mostrarAviso("danger", "Hay errores en el formulario<br>R.U.N. no valido");
				if (document.formulario.run) document.formulario.run.focus();
				return false;
			}
			else
			{
				document.formulario.submit();
				return true;
			}
		}

	</script>
	<div class="np-wrap">
		<section class="np-hero">
			<h2><i class="bi bi-person-plus-fill"></i> Nuevo Funcionario</h2>
			<p>Ingresa el R.U.N. para iniciar el registro de un funcionario en el sistema.</p>
		</section>

		<form action="../tab/tab.php" method="post" name="formulario" class="np-card">
			<input type="hidden" name="grupo" value="funcionario"/>
			<input type="hidden" name="id" value="0"/>

			<div class="np-card__header">
				<h3>Datos iniciales</h3>
				<p>El R.U.N. se validará antes de continuar con la ficha del funcionario.</p>
			</div>

			<div class="np-form">
				<div class="np-alert np-alert--danger" id="np-alert" role="alert">
					<i class="bi bi-exclamation-triangle-fill" id="np-alert-icon"></i>
					<span id="np-alert-text">Hay errores en el formulario</span>
				</div>

				<div class="np-field">
					<label class="np-label" for="run">R.U.N.</label>
					<input type="text"
						   name="run"
						   id="run"
						   value=""
						   maxlength="10"
						   class="np-input"
						   placeholder="12345678-9"
						   onkeypress="return ingrun(event,this);"
						   onblur="revisarRunFuncionario();"
						   onkeyup="formulario.run.value=formulario.run.value.toUpperCase(); ocultarAviso();"/>
					<small class="np-help">Ejemplo: 12345678-9</small>
				</div>

				<div class="np-actions">
					<a href="#" class="np-btn" onClick="enviar(); return false;">
						<i class="bi bi-save"></i> Guardar
					</a>
				</div>
			</div>
		</form>
	</div>
</body>
</html>
