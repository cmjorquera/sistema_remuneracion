<?php
$min_espera = 30;

function permiso_tiempo()
{
    date_default_timezone_set("America/Santiago");

    global $min_espera;
    $fh_actual = date("d/m/Y H:i:s");
    $f_actual  = substr($fh_actual, 6, 4)."-".substr($fh_actual, 3, 2)."-".substr($fh_actual, 0, 2);
    $h_actual  = substr($fh_actual, 11, 8);
    $fecha_s   = SumarMinutosFechaStr($fh_actual, $min_espera);
    $f_final   = substr($fecha_s, 6, 4)."-".substr($fecha_s, 3, 2)."-".substr($fecha_s, 0, 2);
    $h_final   = substr($fecha_s, 11, 8);
    $salida["f_actual"] = $f_actual;
    $salida["h_actual"] = $h_actual;
    $salida["f_final"]  = $f_final;
    $salida["h_final"]  = $h_final;
    return $salida;
}

function encriptar($usu, $pas, $rb)
{
    $pase = "";
    for ($i = 0; $i < strlen($pas); $i++) {
        $ch   = substr($pas, $i, 1);
        $paso = $i * (strlen($usu) - 1) + substr($rb, strlen($rb) - 1, 1) + ord($ch);
        $p    = intval(log10($paso) * 1000) % 127;
        if ($p < 40) $p += 40;
        $pase .= chr($p);
    }
    return $pase;
}

function SumarMinutosFechaStr($FechaStr, $MinASumar) // FechaStr dd/mm/aaaa hh:mm:ss
{
    $FechaStr  = str_replace("/", " ", $FechaStr);
    $FechaStr  = str_replace(":", " ", $FechaStr);
    $FechaOrigen = explode(" ", $FechaStr);

    $Dia      = $FechaOrigen[0];
    $Mes      = $FechaOrigen[1];
    $Anyo     = $FechaOrigen[2];
    $Horas    = $FechaOrigen[3];
    $Minutos  = $FechaOrigen[4];
    $Segundos = $FechaOrigen[5];

    $Minutos  = ((int)$Minutos) + ((int)$MinASumar);

    $FechaNueva = date("d/m/Y H:i:s", mktime($Horas, $Minutos, $Segundos, $Mes, $Dia, $Anyo));
    return $FechaNueva;
}
