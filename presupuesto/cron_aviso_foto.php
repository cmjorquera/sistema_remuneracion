<?php
/**
 * CRON AVISO MENSUAL PRESUPUESTO SEDUC
 */

date_default_timezone_set('America/Santiago');

ini_set('display_errors', 1);
error_reporting(E_ALL);

$basePath = __DIR__;

/**
 * LOG
 */
$logDir = $basePath . '/logs';
$logFile = $logDir . '/cron_aviso_snapshot.log';

if (!is_dir($logDir)) {
    mkdir($logDir, 0775, true);
}

function logAviso($msg)
{
    global $logFile;
    file_put_contents($logFile, "[" . date("Y-m-d H:i:s") . "] $msg\n", FILE_APPEND);
}

logAviso("===== INICIO CRON AVISO =====");

/**
 * INCLUDES
 */
require_once __DIR__ . '/../class/mysql.php';
require_once __DIR__ . '/../class/PHPMailer/PHPMailerAutoload.php';

try {

    $db = new MySQL('personal', '', '');
    logAviso("DB OK");

    /**
     * CONSULTA DE PRUEBA
     * Solo envía al usuario id_usuario = 4
     */
    $sqlUsuarios = "
        SELECT 
            id_usuario,
            nombre,
            email
        FROM usuario 
        WHERE id_usuario = 4
        LIMIT 1
    ";

    /**
     * CONSULTA OFICIAL
     * Cuando confirmes que funciona bien:
     * 1. Comenta la consulta de prueba.
     * 2. Descomenta esta consulta.
     */
    /*
    $sqlUsuarios = "
        SELECT 
            id_usuario,
            nombre,
            email
        FROM usuario
        WHERE email IS NOT NULL
          AND email <> ''
          AND TRIM(LOWER(estado)) = 'activo'
    ";
    */

    $resUsuarios = $db->consulta($sqlUsuarios);

    /**
     * MES ACTUAL Y SIGUIENTE
     */
    $mesActual = (int)date('n');
    $anoActual = (int)date('Y');

    $mesSiguiente = $mesActual + 1;
    $anoSiguiente = $anoActual;

    if ($mesSiguiente == 13) {
        $mesSiguiente = 1;
        $anoSiguiente++;
    }

    /**
     * NOMBRE MESES DESDE TABLA
     */
    $sqlMes1 = "SELECT nombre FROM meses WHERE id_mes = {$mesActual}";
    $sqlMes2 = "SELECT nombre FROM meses WHERE id_mes = {$mesSiguiente}";

    $mes1 = $db->fetch_array($db->consulta($sqlMes1));
    $mes2 = $db->fetch_array($db->consulta($sqlMes2));

    $nombreMesActual = $mes1['nombre'];
    $nombreMesSiguiente = $mes2['nombre'];

    $totalEnviados = 0;
    $totalErrores = 0;

    while ($user = $db->fetch_array($resUsuarios)) {

        $idUsuario = $user['id_usuario'];
        $nombre = $user['nombre'];
        $email = $user['email'];

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            logAviso("Correo inválido usuario {$idUsuario}: {$email}");
            $totalErrores++;
            continue;
        }

        /**
         * EMAIL
         */
        $asunto = "Recordatorio mensual - Actualización de horas docentes";

        $html = "
        <html>
        <body style='margin:0;background:#edf4fb;font-family:Arial'>

        <div style='max-width:650px;margin:auto;background:#fff;border-radius:16px;overflow:hidden'>

            <div style='background:#004E8C;color:#fff;padding:25px'>
                <table width='100%' cellpadding='0' cellspacing='0' border='0'>
                    <tr>
                        <td style='vertical-align:middle'>
                            <h2 style='margin:0'>Presupuesto SEDUC</h2>
                            <small>Sistema de Presupuesto Docente</small>
                        </td>
                        <td style='text-align:right;vertical-align:middle'>
                            <img src='https://personas.seduc.cl/imagen/seduc.png'
                                 alt='SEDUC'
                                 style='max-height:70px;display:block;margin-left:auto'>
                        </td>
                    </tr>
                </table>
            </div>

            <div style='padding:25px;color:#333'>

                <p>Hola <b>{$nombre}</b>,</p>

                <p>
                    Te recordamos que durante el mes de <b>{$nombreMesActual} {$anoActual}</b>
                    es importante mantener actualizadas las horas de los funcionarios docentes en el sistema.
                </p>

                <p>
                    El día <b>1 de {$nombreMesSiguiente} {$anoSiguiente}</b>, el sistema guardará automáticamente
                    un registro mensual de la información ingresada.
                </p>

                <div style='background:#eef6ff;border:1px solid #cde2ff;padding:15px;border-radius:10px;margin:15px 0'>
                    <b>¿Para qué sirve este registro?</b><br>
                    Permite llevar un historial mensual de las horas docentes de cada colegio, facilitando la revisión,
                    comparación y seguimiento de la información en el tiempo.
                </div>

                <div style='background:#e8f5e9;border:1px solid #b7dfbb;padding:15px;border-radius:10px;margin:15px 0'>
                    <b>Recomendación</b><br>
                    Revisar y actualizar las horas antes de finalizar el mes de <b>{$nombreMesActual}</b>.
                </div>

                <div style='background:#fff3cd;border:1px solid #f0d58c;padding:12px;border-radius:10px'>
                    Este aviso se enviará todos los meses como recordatorio preventivo.
                </div>

                <p style='font-size:12px;color:#888;margin-top:20px'>
                    Correo automático SEDUC
                </p>

            </div>

        </div>

        </body>
        </html>
        ";

        /**
         * SMTP (TU CONFIG)
         */
        $mail = new PHPMailer();
        $mail->IsSMTP();
        $mail->SMTPDebug = 0;

        $mail->Host = "smtp.itdchile.cl";
        $mail->Port = 46500;
        $mail->SMTPAuth = true;
        $mail->Username = "m.gutierrez";
        $mail->Password = "Seduc2024.,";
        $mail->SMTPSecure = "tcp";
        $mail->Timeout = 20;

        $mail->CharSet = "UTF-8";
        $mail->isHTML(true);

        $mail->setFrom("seduc.informa@seduc.cl", "SeducSPA");
        $mail->AddAddress($email, $nombre);

        $mail->Subject = $asunto;
        $mail->Body = $html;

        logAviso("Enviando correo a usuario {$idUsuario}: {$email}");

        if (!$mail->Send()) {
            logAviso("ERROR usuario {$idUsuario}: " . $mail->ErrorInfo);
            $totalErrores++;
        } else {
            logAviso("Correo enviado correctamente usuario {$idUsuario}");
            $totalEnviados++;
        }
    }

    logAviso("Total enviados: {$totalEnviados}");
    logAviso("Total errores: {$totalErrores}");
    logAviso("===== FIN CRON AVISO =====");

} catch (Throwable $e) {
    logAviso("ERROR GENERAL: " . $e->getMessage());
}