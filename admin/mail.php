<?php

declare(strict_types=1);

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;

function admin_send_mail(
    string $subject,
    string $htmlBody,
    string $textBody = '',
    ?int $smtpTimeout = null,
    ?string $recipient = null
): bool {
    $config = require __DIR__ . '/config.php';
    $to = $recipient ?? ($config['mail']['to'] ?? '');
    if ($recipient !== null && !filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
        return false;
    }

    if ($to === '') {
        return false;
    }

    $autoload = __DIR__ . '/vendor/autoload.php';
    if (!is_file($autoload)) {
        $headers = [];
        $fromEmail = $config['mail']['from_email'] ?? 'no-reply@halibizhomes.com';
        $fromName = $config['mail']['from_name'] ?? 'Halibiz Homes';
        $headers[] = 'MIME-Version: 1.0';
        $headers[] = 'Content-type: text/html; charset=utf-8';
        $headers[] = 'From: ' . $fromName . ' <' . $fromEmail . '>';

        return @mail($to, $subject, $htmlBody, implode("\r\n", $headers));
    }

    require_once $autoload;

    $mail = new PHPMailer(true);

    try {
        $mail->CharSet = 'UTF-8';
        $fromEmail = $config['mail']['from_email'] ?? 'no-reply@halibizhomes.com';
        $fromName = $config['mail']['from_name'] ?? 'Halibiz Homes';
        $mail->setFrom($fromEmail, $fromName);
        $mail->addAddress($to);

        if (!empty($config['mail']['use_smtp'])) {
            $mail->isSMTP();
            if ($smtpTimeout !== null) {
                $mail->Timeout = $smtpTimeout;
            }
            $mail->Host = (string)($config['mail']['smtp']['host'] ?? '');
            $mail->SMTPAuth = true;
            $mail->Username = (string)($config['mail']['smtp']['username'] ?? '');
            $mail->Password = (string)($config['mail']['smtp']['password'] ?? '');
            $mail->Port = (int)($config['mail']['smtp']['port'] ?? 587);
            $secure = (string)($config['mail']['smtp']['secure'] ?? 'tls');
            if ($secure === 'ssl') {
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            } else {
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            }
        }

        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $htmlBody;
        $mail->AltBody = $textBody !== '' ? $textBody : strip_tags($htmlBody);

        return $mail->send();
    } catch (Throwable $e) {
        return false;
    }
}
