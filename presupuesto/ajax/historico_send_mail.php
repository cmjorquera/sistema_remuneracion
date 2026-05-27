<?php
session_start();

header('Content-Type: application/json; charset=UTF-8');

require_once __DIR__ . '/../class/HistoricoHorasDocentes.php';
require_once __DIR__ . '/historico_export_pdf.php';
require_once __DIR__ . '/../../PHPMailer/src/Exception.php';
require_once __DIR__ . '/../../PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/../../PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\PHPMailer;

try {
    $correoDestino = isset($_POST['correo_destino']) ? trim((string)$_POST['correo_destino']) : '';
    $asunto = isset($_POST['asunto']) ? trim((string)$_POST['asunto']) : 'Reporte histórico de horas docentes';
    $mensaje = isset($_POST['mensaje']) ? trim((string)$_POST['mensaje']) : '';

    if ($correoDestino === '' || !filter_var($correoDestino, FILTER_VALIDATE_EMAIL)) {
        throw new RuntimeException('Correo destino inválido.');
    }

    $historico = new HistoricoHorasDocentes();
    $filters = $historico->sanitizeFilters($_POST);
    $binaryPdf = historico_pdf_binary($historico, $filters);

    $tmpFile = tempnam(sys_get_temp_dir(), 'hist_pdf_');
    if ($tmpFile === false) {
        throw new RuntimeException('No fue posible generar archivo temporal.');
    }

    $pdfPath = $tmpFile . '.pdf';
    rename($tmpFile, $pdfPath);
    file_put_contents($pdfPath, $binaryPdf);

    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host = 'smtp.itdchile.cl';
    $mail->SMTPAuth = true;
    $mail->Username = 'm.gutierrez';
    $mail->Password = 'Seduc2024.,';
    $mail->SMTPSecure = 'ssl';
    $mail->Port = 465;
    $mail->CharSet = 'UTF-8';

    $mail->setFrom('seduc.informa@seduc.cl', 'SeducSPA');
    $mail->addAddress($correoDestino);
    $mail->Subject = $asunto;

    $body = '<p>Adjuntamos el reporte solicitado desde el módulo Histórico de Horas Docentes.</p>';
    if ($mensaje !== '') {
        $body .= '<p>' . nl2br(htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8')) . '</p>';
    }
    $mail->isHTML(true);
    $mail->Body = $body;
    $mail->addAttachment($pdfPath, 'historico_' . $filters['tab'] . '_' . $filters['ano'] . '.pdf');
    $mail->send();

    if (file_exists($pdfPath)) {
        unlink($pdfPath);
    }

    echo json_encode(array(
        'ok' => true,
        'message' => 'Correo enviado correctamente.',
    ));
} catch (Throwable $e) {
    if (isset($pdfPath) && file_exists($pdfPath)) {
        unlink($pdfPath);
    }

    http_response_code(500);
    echo json_encode(array(
        'ok' => false,
        'error' => $e->getMessage(),
    ));
}
