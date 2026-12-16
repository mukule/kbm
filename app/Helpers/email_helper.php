<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

function sendEmail($to, $subject, $body, $attachmentPath = null)
{
    require_once APPPATH . 'libs/phpmailer/Exception.php';
    require_once APPPATH . 'libs/phpmailer/PHPMailer.php';
    require_once APPPATH . 'libs/phpmailer/SMTP.php';

    // Validate email address
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
        return 'Invalid recipient email address.';
    }

    // All email settings are in .env
    $host       = trim((string) env('EMAIL_HOST', ''));
    $port       = (int) env('EMAIL_PORT', 465);
    $encryption = strtolower(trim((string) env('EMAIL_ENCRYPTION', 'ssl')));
    $username   = trim((string) env('EMAIL_USERNAME', ''));
    $password   = (string) env('EMAIL_PASSWORD', '');
    $bccEmail   = trim((string) env('EMAIL_BCC', ''));

    if ($host === '' || $username === '' || $password === '') {
        log_message('error', 'Email not sent: set EMAIL_HOST, EMAIL_USERNAME and EMAIL_PASSWORD in .env.');
        return 'Email credentials not configured.';
    }

    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = $host;
        $mail->SMTPAuth   = true;
        $mail->Username   = $username;
        $mail->Password   = $password;
        $mail->SMTPSecure = $encryption === 'tls' ? PHPMailer::ENCRYPTION_STARTTLS : PHPMailer::ENCRYPTION_SMTPS;
        $mail->Port       = $port;

        $mail->setFrom($username, function_exists('company') ? company()->name : 'KBM');
        $mail->addAddress($to);
        $mail->addReplyTo($username, (function_exists('company') ? company()->shortName : 'KBM') . ' Support');

        if ($bccEmail) {
            $mail->addBCC($bccEmail);
        }

        if ($attachmentPath && file_exists($attachmentPath)) {
            $mail->addAttachment($attachmentPath);
        }

        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $body;

        if ($mail->send()) {
            return 'Email sent successfully!';
        } else {
            return 'Email could not be sent: ' . $mail->ErrorInfo;
        }
    } catch (Exception $e) {
        return 'Email could not be sent. Mailer Error: ' . $mail->ErrorInfo;
    }
}
