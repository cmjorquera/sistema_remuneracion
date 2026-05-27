<?php
session_start();
require("../class/mysql.php");
require('../class/funciones.php');
require('../class/persona.php');

$funcion = new funciones();
$db      = new MySQL("personal", "", "");
?>
<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <title>Guardar Datos</title>
</head>
<body>
<?php
// PHP 8: reemplaza eval() con extract() seguro
$datos_post = [];
foreach ($_POST as $nombre_campo => $valor) {
    $datos_post[$nombre_campo] = addslashes(str_replace("'", "''", $valor));
}
extract($datos_post);

$area  = isset($area)  ? $area  : "";
$tipo  = isset($tipo)  ? $tipo  : "funcionario";
$id    = isset($id)    ? $id    : 0;
$run   = isset($run)   ? $run   : "";
$bl    = 0;

if ($area == "personal") {
    $chfallecio = isset($_POST['chfallecio']) ? $_POST['chfallecio'] : "no";
    $ffa        = isset($_POST['ffa'])  ? $funcion->fecha_bd($_POST['ffa']) : "0000-00-00";
    $fna        = isset($fna)           ? $funcion->fecha_bd($fna)          : "0000-00-00";

    if ($id == 0) {
        $sql  = "INSERT INTO $tipo (fallecido,ffallecimiento,run,id_trun,nombre,ape_paterno,ape_materno,fnacimiento,";
        $sql .= "lugar_nac,nom_pila,cod1_propio,cod2_propio,id_nacionalidad,id_ecivil,id_sexo) VALUES ";
        $sql .= "('$chfallecio','$ffa','$run','$trun','".mb_convert_encoding($nom,'ISO-8859-1','UTF-8')."','".mb_convert_encoding($apa,'ISO-8859-1','UTF-8')."','".mb_convert_encoding($ama,'ISO-8859-1','UTF-8')."',";
        $sql .= "'$fna','".mb_convert_encoding($lnac,'ISO-8859-1','UTF-8')."','".mb_convert_encoding($npila,'ISO-8859-1','UTF-8')."','".mb_convert_encoding($cod1,'ISO-8859-1','UTF-8')."','".mb_convert_encoding($cod2,'ISO-8859-1','UTF-8')."',";
        $sql .= "'$nac','$ecivil','$sexo')";
        $bl   = $db->guardar($sql);
        $dat_persona = new persona($tipo, 0, $run, "personal");
        $id   = $dat_persona->id;
    } else {
        $sql  = "UPDATE $tipo SET fallecido='$chfallecio',ffallecimiento='$ffa',";
        $sql .= "run='$run',id_trun='$trun',nombre='".mb_convert_encoding($nom,'ISO-8859-1','UTF-8')."',";
        $sql .= "ape_paterno='".mb_convert_encoding($apa,'ISO-8859-1','UTF-8')."',ape_materno='".mb_convert_encoding($ama,'ISO-8859-1','UTF-8')."',";
        $sql .= "fnacimiento='$fna',lugar_nac='".mb_convert_encoding($lnac,'ISO-8859-1','UTF-8')."',";
        $sql .= "nom_pila='".mb_convert_encoding($npila,'ISO-8859-1','UTF-8')."',cod1_propio='".mb_convert_encoding($cod1,'ISO-8859-1','UTF-8')."',";
        $sql .= "cod2_propio='".mb_convert_encoding($cod2,'ISO-8859-1','UTF-8')."',";
        $sql .= "id_nacionalidad='$nac',id_ecivil='$ecivil',id_sexo='$sexo' WHERE id_$tipo=$id";
        $bl   = $db->guardar($sql);
    }

    // Funcionario colegio
    $sql_fc   = "SELECT * FROM funcionario_colegio WHERE id_colegio='".$_SESSION['id_colegio']."' AND id_funcionario='$id'";
    $res_fc   = $db->consulta($sql_fc);
    if ($db->num_rows($res_fc) == 0) {
        $sql_ins = "INSERT INTO funcionario_colegio (id_funcionario,id_colegio,nom_corto) VALUES ('$id','".$_SESSION['id_colegio']."','')";
        $db->guardar($sql_ins);
    }

    // Bitácora
    $hoy  = date("Y-m-d");
    $hora = date("H:i:s");
    $sql_bt  = "INSERT INTO bt_funcionario (id,id_funcionario,fallecido,ffallecimiento,run,id_trun,nombre,ape_paterno,";
    $sql_bt .= "ape_materno,fnacimiento,lugar_nac,nom_pila,cod1_propio,cod2_propio,id_nacionalidad,id_ecivil,id_sexo,";
    $sql_bt .= "foto,identificador,fecha,hora,usuario,desde) VALUES ";
    $sql_bt .= "(NULL,'$id','$chfallecio','$ffa','$run','$trun','".mb_convert_encoding($nom,'ISO-8859-1','UTF-8')."','".mb_convert_encoding($apa,'ISO-8859-1','UTF-8')."',";
    $sql_bt .= "'".mb_convert_encoding($ama,'ISO-8859-1','UTF-8')."','$fna','".mb_convert_encoding($lnac,'ISO-8859-1','UTF-8')."','".mb_convert_encoding($npila,'ISO-8859-1','UTF-8')."',";
    $sql_bt .= "'".mb_convert_encoding($cod1,'ISO-8859-1','UTF-8')."','".mb_convert_encoding($cod2,'ISO-8859-1','UTF-8')."','$nac','$ecivil','$sexo','0','',";
    $sql_bt .= "'$hoy','$hora','".mb_convert_encoding($_SESSION['usuario'],'ISO-8859-1','UTF-8')."','dpersonales')";
    $db->guardar($sql_bt);
}

if ($area == "direccion") {
    $st      = "SELECT * FROM ".$tipo."_direccion WHERE id_$tipo='$id'";
    $res_dir = $db->consulta($st);

    if ($db->num_rows($res_dir) > 0) {
        $sql  = "UPDATE ".$tipo."_direccion SET direccion='".mb_convert_encoding($direccion,'ISO-8859-1','UTF-8')."',villa_poblacion='".mb_convert_encoding($villa_p,'ISO-8859-1','UTF-8')."'";
        $sql .= ",telefono_01='$telefono01',telefono_02='$telefono02'";
        $sql .= ",celular='$celular',email='".mb_convert_encoding($email,'ISO-8859-1','UTF-8')."',cod_postal='$cod_postal',id_comuna='$select3' WHERE id_$tipo='$id'";
    } else {
        $sql  = "INSERT INTO ".$tipo."_direccion (direccion,villa_poblacion,telefono_01,telefono_02,celular,email,cod_postal,id_$tipo,id_comuna) VALUES ";
        $sql .= "('".mb_convert_encoding($direccion,'ISO-8859-1','UTF-8')."','".mb_convert_encoding($villa_p,'ISO-8859-1','UTF-8')."','$telefono01','$telefono02','$celular','";
        $sql .= mb_convert_encoding($email,'ISO-8859-1','UTF-8')."','$cod_postal','$id','$select3')";
    }
    $bl = $db->guardar($sql);

    $hoy  = date("Y-m-d");
    $hora = date("H:i:s");
    $sql_bt  = "INSERT INTO bt_funcionario_direccion (id,direccion,villa_poblacion,telefono_01,telefono_02,celular,email,cod_postal,id_funcionario,id_comuna,usuario,fecha,hora,desde) VALUES ";
    $sql_bt .= "(NULL,'".mb_convert_encoding($direccion,'ISO-8859-1','UTF-8')."','".mb_convert_encoding($villa_p,'ISO-8859-1','UTF-8')."','$telefono01','$telefono02','$celular','";
    $sql_bt .= mb_convert_encoding($email,'ISO-8859-1','UTF-8')."','$cod_postal','$id','$select3','";
    $sql_bt .= mb_convert_encoding($_SESSION['usuario'],'ISO-8859-1','UTF-8')."','$hoy','$hora','ddireccion')";
    $db->guardar($sql_bt);
}

$error = "";
if ($bl == 1062) {
    $dat_persona = new persona($tipo, 0, $run, "personal");
    $error = "El R.U.N. $run ya esta ingresado con ";
    $error .= $dat_persona->nombre.' '.$dat_persona->apaterno.' '.$dat_persona->amaterno;
}

$db->LimpiarConsulta();
$db->CerrarConexion();
?>
<script>
var area = "<?= $area ?>";
var bl   = <?= (int)$bl ?>;
var error = <?= json_encode($error) ?>;

(function() {
    if (bl === 1062) {
        alert('Error de Guardado\n' + error);
        history.back(1);
    } else {
        alert('Datos Grabados Correctamente');
        if (area === "personal")
            parent.trabajo.location.href = "../tab/tab.php?grupo=<?= $tipo ?>&activo=1&id=<?= $id ?>";
        if (area === "direccion")
            parent.trabajo.location.href = "../tab/tab.php?grupo=<?= $tipo ?>&activo=2&id=<?= $id ?>";
        if (area === "traedu")
            parent.trabajo.location.href = "ing_dat_traedu.php?id=<?= $id ?>&tipo=<?= $tipo ?>";
        if (area === "religion")
            parent.trabajo.location.href = "ing_dat_religion.php?id=<?= $id ?>&tipo=<?= $tipo ?>";
    }
})();
</script>
</body>
</html>
