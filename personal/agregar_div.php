<?php
	session_start();
	require("../class/mysql.php");
	require('../class/funciones.php');
	
	$funcion=new funciones();
	
	$i=$_POST["nhnl"];
	
	$st_i=str_repeat("0",2-strlen($i)).$i;
	
	$st='<tr>
			<td style="text-align: center">'.$i.'</td>
			<td> 
				<input type="hidden" name="honl'.$st_i.'00" id="honl0'.$i.'" value=""/>';
	$st.='	</td>
			<td>
				<select name="honl'.$st_i.'01" id="honl1'.$i.'"  class="semi-square blanco">';
	$st.='			<option value="0" selected>&nbsp;</option>';
	$db = new MySQL("personal","","");
	$sql="select * from hora_no_lectiva order by nom_hora_no_lectiva";
	$consulta = $db->consulta($sql);
	if($db->num_rows($consulta)>0)
	{
		while($row = $db->fetch_array($consulta))
		{
			$st.='<option value="'.$row["id_hora_no_lectiva"].'" >'.htmlentities($row["nom_hora_no_lectiva"],ENT_HTML5,"ISO-8859-1").'</option>'."\n";
		}
	}
	$db->LimpiarConsulta();
	$db->CerrarConexion();



	$st.='		</select>
			</td>
			<td style="text-align: center;">
				<input type="text" name="honl'.$st_i.'02" id="honl2'.$i.'" ';
	$st.='			value="" maxlength="5" class="input_dat_xs" style="text-align: center" onKeyPress="return ingdecimal(event,this)" onBlur="suma_hnl()"/>
			</td>
		</tr>';
	echo $st;
?>