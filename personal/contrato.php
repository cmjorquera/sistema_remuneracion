<?php
	session_start();
	require("../class/mysql.php");
	require('../class/funciones.php');
	require("../class/pagina.php");
	$funcion = new funciones();

	foreach ($_POST as $nombre_campo => $valor) {
		$valor = str_replace("'", "''", $valor);
		$asignacion = "\$" . $nombre_campo . "='" . addslashes($valor) . "';";
		eval($asignacion);

		$nombre = substr($nombre_campo, 0, 7);
		$numero = (int)substr($nombre_campo, 7, 2);

		if ($nombre == "f_valor")
			$filtro_val[$numero] = addslashes($valor);

		if ($nombre == "ffiltro")
			$filtro_fil[$numero] = addslashes($valor);
	}

	foreach ($_GET as $nombre_campo => $valor) {
		$valor = str_replace("'", "''", $valor);
		$asignacion = "\$" . $nombre_campo . "='" . addslashes($valor) . "';";
		eval($asignacion);
	}

	$campo_orden = array("id_contrato", "nombre");
	$campo_nombre = array("ID", "Nombre");
	$campo_numtxt = array("txt", "txt");
	$lcampo = sizeof($campo_nombre);

	$num_pagina = isset($num_pagina) ? $num_pagina : 1;
	$orden = isset($orden) ? $orden : 1;
	$orden_da = isset($orden_da) ? $orden_da : "ASC";
	$foco = isset($foco) ? $foco : 0;
	$sel_filtro = isset($sel_filtro) ? $sel_filtro : 0;

	for ($i = 1; $i <= $lcampo; $i++) {
		$filtro_val[$i] = isset($filtro_val[$i]) ? $filtro_val[$i] : "";
		$filtro_fil[$i] = isset($filtro_fil[$i]) ? $filtro_fil[$i] : 3;
	}

	$pagina = new pagina(0);
	$pagina->cabeza();
?>
<meta charset="UTF-8">
<link rel="stylesheet" href="../css/bootstrap.min.css" />
<script src="../js/bootstrap.bundle.min.js"></script>
<script src="https://ajax.googleapis.com/ajax/libs/jquery/2.1.1/jquery.min.js"></script>
<script type="text/javascript">
	function mostrar(id) {
		event.preventDefault();
		$.ajax({
			url: 'documento.php',
			type: 'post',
			data: { id: id },
			success: function (response) {
				$('.nuevo01').html(response);
				$('#nuevo01Modal').modal('show');
			}
		});
	}

	function lista_as(accion, campo, otro, otro2) {
		let form = document.getElementById("form_lista");
		form.orden.value = campo;
		form.orden_da.value = (form.orden_da.value === "ASC") ? "DESC" : "ASC";
		form.submit();
	}
</script>

<form action="" method="post" name="form_lista" id="form_lista">
	<input type="hidden" name="orden" value="<?php echo $orden; ?>">
	<input type="hidden" name="orden_da" value="<?php echo $orden_da; ?>">
	<table class="tabla_lista">
		<tr class="tab_titulo">
			<th colspan="<?php echo $lcampo + 1 ?>" style="height: 23px">Listado Contratos</th>
		</tr>
		<tr class="titlista">
			<td colspan="<?php echo $lcampo + 1 ?>">
				<table style="width:100%; background-color: #cccccc;">
					<tr>
						<th style="text-align:left; width: 20%;">
<?php if ($num_pagina > 1): ?>
							<span class="button">
								<a href="#" class="txt_button" onClick="lista_as('ant',0,0,0)">
									&nbsp;<i class="fa fa-angle-left" aria-hidden="true"></i>&nbsp;Anterior
								</a>
							</span>
<?php else: echo "&nbsp;"; endif; ?>
						</th>
						<th colspan="<?php echo $lcampo - 1 ?>" class="txtcampo" style="text-align:center; width: 60%">
							<div>Contratos</div>
							<div>Pagina <?php echo "$num_pagina" ?></div>
						</th>
						<th style="text-align:right; width: 20%">
							<span class="button">
								<a href="#" class="txt_button" onClick="lista_as('sig',0,0,0)">
									&nbsp;Siguiente&nbsp;<i class="fa fa-angle-right" aria-hidden="true"></i>
								</a>
							</span>
						</th>
					</tr>
				</table>
			</td>
		</tr>
		<tr class="titlista">
			<td style="width:5%">ID</td>
			<td style="width:10%">Acciones</td>
<?php for ($i = 1; $i < $lcampo; $i++): ?>
			<td>
				<a href="javascript:lista_as('filtro',<?php echo $i; ?>,0,0)" class="txtlink">
					<?php echo $campo_nombre[$i]; ?>
				</a>
				<span style="color: #FF0000">
<?php if ($orden == $i): ?>
					<?php echo ($orden_da == "ASC") ? '<i class="fa fa-caret-up"></i>' : '<i class="fa fa-caret-down"></i>'; ?>
<?php endif; ?>
				</span>
			</td>
<?php endfor; ?>
		</tr>
<?php
	$db = new MySQL("personal", "", "");
	$db->consulta("SET NAMES 'utf8'");
	$campoOrden = isset($campo_orden[$orden]) ? $campo_orden[$orden] : "nombre";
	$sql = "SELECT id_contrato, nombre FROM contrato ORDER BY $campoOrden $orden_da";
	$consulta = $db->consulta($sql);

	if ($db->num_rows($consulta) > 0) {
		$i = 1;
		while ($row = $db->fetch_array($consulta)) {
			$clase = $i % 2 ? "lista01" : "lista02";
?>
			<tr class="<?php echo $clase; ?>">
				<td style='text-align:right'><?php echo $row["id_contrato"]; ?></td>
				<td style="text-align:center">
					<a href="#" onClick="mostrar(<?php echo $row["id_contrato"]; ?>)" class="txtlink">
						<i class="fa fa-trash-o" aria-hidden="true"></i>
					</a>
					<a href="#" onClick="mostrar(<?php echo $row["id_contrato"]; ?>)" class="txtlink">
						<i class="fa fa-pencil-square-o" aria-hidden="true"></i>
					</a>
				</td>
				<td><?php echo $row["nombre"]; ?></td>
			</tr>
<?php
			$i++;
		}
	}
	$db->LimpiarConsulta();
	$db->CerrarConexion();
?>
		<tr>
			<td colspan="<?php echo $lcampo + 1; ?>" class="lista01" style="text-align:center; padding: 10px 0px;">
				<span class="button">
					<a href="#" class="txt_button" onClick="mostrar('0')">
						<i class="fa fa-plus-square-o" aria-hidden="true"></i>&nbsp;Nuevo contrato
					</a>
				</span>
			</td>
		</tr>
	</table>
</form>

<div class="modal fade" id="nuevo01Modal" aria-hidden="true" aria-labelledby="exampleModalToggleLabel" tabindex="-1">
	<div class="modal-dialog modal-lg modal-xl">
		<div class="modal-content nuevo01">
			<div class="modal-header">
				<h3 class="modal-title" id="titulomodal01">Nuevo contrato</h3>
				<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
			</div>
		</div>
	</div>
</div>

<script src="../js/jquery-3.6.0.min.js"></script>
<script src="../js/bootstrap.bundle.min.js"></script>
</body>
</html>