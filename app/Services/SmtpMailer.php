<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Helpers;
use RuntimeException;

/**
 * Cliente SMTP nativo compatible con HostingSSI / cPanel (SSL/TLS/STARTTLS).
 * Si existe vendor/autoload.php con PHPMailer instalado, lo utiliza automaticamente;
 * de lo contrario usa sockets PHP nativos sin dependencias externas.
 */
class SmtpMailer
{
    public static function send(string $toEmail, string $toName, string $subject, string $htmlBody, ?string $attachmentPath = null, ?string $attachmentName = null): void
    {
        $cfg = Helpers::config('smtp', []);
        if (empty($cfg['enabled'])) {
            throw new RuntimeException('Envío SMTP deshabilitado en config/config.php.');
        }

        // Opcion 1: Si el servidor cuenta con PHPMailer via Composer
        $vendorAutoload = dirname(__DIR__, 2) . '/vendor/autoload.php';
        if (is_file($vendorAutoload)) {
            require_once $vendorAutoload;
            if (class_exists('\\PHPMailer\\PHPMailer\\PHPMailer')) {
                self::sendWithPhpMailer($cfg, $toEmail, $toName, $subject, $htmlBody, $attachmentPath, $attachmentName);
                return;
            }
        }

        // Opcion 2: Cliente SMTP nativo por sockets (SSL/STARTTLS)
        self::sendWithNativeSocket($cfg, $toEmail, $toName, $subject, $htmlBody, $attachmentPath, $attachmentName);
    }

    private static function sendWithPhpMailer(array $cfg, string $toEmail, string $toName, string $subject, string $htmlBody, ?string $attachmentPath, ?string $attachmentName): void
    {
        $className = '\\PHPMailer\\PHPMailer\\PHPMailer';
        $mail = new $className(true);
        $mail->CharSet = 'UTF-8';
        $mail->isSMTP();
        $mail->Host = (string) $cfg['host'];
        $mail->SMTPAuth = !empty($cfg['username']);
        $mail->Username = (string) ($cfg['username'] ?? '');
        $mail->Password = (string) ($cfg['password'] ?? '');
        $enc = strtolower((string) ($cfg['encryption'] ?? 'ssl'));
        if ($enc === 'ssl') {
            $mail->SMTPSecure = 'ssl';
        } elseif ($enc === 'tls') {
            $mail->SMTPSecure = 'tls';
        }
        $mail->Port = (int) ($cfg['port'] ?? 465);
        $mail->Timeout = (int) ($cfg['timeout'] ?? 15);
        $mail->setFrom((string) $cfg['from_email'], (string) ($cfg['from_name'] ?? 'Cantera Granate Carabobo FC'));
        $mail->addAddress($toEmail, $toName);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $htmlBody;
        if ($attachmentPath && is_file($attachmentPath)) {
            $mail->addAttachment($attachmentPath, $attachmentName ?: basename($attachmentPath));
        }
        $mail->send();
    }

    private static function sendWithNativeSocket(array $cfg, string $toEmail, string $toName, string $subject, string $htmlBody, ?string $attachmentPath, ?string $attachmentName): void
    {
        $host = (string) ($cfg['host'] ?? '');
        $port = (int) ($cfg['port'] ?? 465);
        $enc = strtolower((string) ($cfg['encryption'] ?? 'ssl'));
        $timeout = (int) ($cfg['timeout'] ?? 15);
        $username = (string) ($cfg['username'] ?? '');
        $password = (string) ($cfg['password'] ?? '');
        $fromEmail = (string) ($cfg['from_email'] ?? $username);
        $fromName = (string) ($cfg['from_name'] ?? 'Cantera Granate Carabobo FC');

        if ($host === '' || $fromEmail === '') {
            throw new RuntimeException('Configuración SMTP incompleta.');
        }

        $remote = ($enc === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port;
        $ctx = stream_context_create([
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true,
                'allow_self_signed' => false,
            ],
        ]);

        $fp = @stream_socket_client($remote, $errno, $errstr, $timeout, STREAM_CLIENT_CONNECT, $ctx);
        if (!$fp) {
            throw new RuntimeException("No se pudo conectar al servidor SMTP ({$errstr}).");
        }
        stream_set_timeout($fp, $timeout);

        try {
            self::expectCode($fp, 220);
            $ehloHost = $_SERVER['SERVER_NAME'] ?? 'localhost';
            self::command($fp, "EHLO {$ehloHost}", 250);

            if ($enc === 'tls') {
                self::command($fp, 'STARTTLS', 220);
                if (!@stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT)) {
                    throw new RuntimeException('Falló la negociación STARTTLS con el servidor SMTP.');
                }
                self::command($fp, "EHLO {$ehloHost}", 250);
            }

            if ($username !== '') {
                self::command($fp, 'AUTH LOGIN', 334);
                self::command($fp, base64_encode($username), 334);
                self::command($fp, base64_encode($password), 235);
            }

            self::command($fp, 'MAIL FROM:<' . $fromEmail . '>', 250);
            self::command($fp, 'RCPT TO:<' . $toEmail . '>', 250);
            self::command($fp, 'DATA', 354);

            $mime = self::buildMimeMessage($fromEmail, $fromName, $toEmail, $toName, $subject, $htmlBody, $attachmentPath, $attachmentName);
            fwrite($fp, $mime . "\r\n.\r\n");
            self::expectCode($fp, 250);
            self::command($fp, 'QUIT', 221);
        } finally {
            fclose($fp);
        }
    }

    private static function buildMimeMessage(
        string $fromEmail,
        string $fromName,
        string $toEmail,
        string $toName,
        string $subject,
        string $htmlBody,
        ?string $attachmentPath,
        ?string $attachmentName
    ): string {
        $boundary = '=_CFC_' . bin2hex(random_bytes(12));
        $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
        $encodedFromName = '=?UTF-8?B?' . base64_encode($fromName) . '?=';
        $encodedToName = '=?UTF-8?B?' . base64_encode($toName) . '?=';

        $headers = [
            'Date: ' . date('r'),
            "From: {$encodedFromName} <{$fromEmail}>",
            "To: {$encodedToName} <{$toEmail}>",
            "Subject: {$encodedSubject}",
            'MIME-Version: 1.0',
            "Content-Type: multipart/mixed; boundary=\"{$boundary}\"",
        ];

        $body = "--{$boundary}\r\n";
        $body .= "Content-Type: text/html; charset=UTF-8\r\n";
        $body .= "Content-Transfer-Encoding: base64\r\n\r\n";
        $body .= chunk_split(base64_encode($htmlBody)) . "\r\n";

        if ($attachmentPath && is_file($attachmentPath)) {
            $fileContent = file_get_contents($attachmentPath);
            if ($fileContent !== false) {
                $safeFile = basename($attachmentName ?: $attachmentPath);
                $body .= "--{$boundary}\r\n";
                $body .= "Content-Type: application/pdf; name=\"{$safeFile}\"\r\n";
                $body .= "Content-Transfer-Encoding: base64\r\n";
                $body .= "Content-Disposition: attachment; filename=\"{$safeFile}\"\r\n\r\n";
                $body .= chunk_split(base64_encode($fileContent)) . "\r\n";
            }
        }

        $body .= "--{$boundary}--";
        $raw = implode("\r\n", $headers) . "\r\n\r\n" . $body;
        // Dot-stuffing segun RFC 5321
        return preg_replace('/^\./m', '..', $raw) ?? $raw;
    }

    private static function command($fp, string $cmd, int $expectedCode): void
    {
        fwrite($fp, $cmd . "\r\n");
        self::expectCode($fp, $expectedCode);
    }

    private static function expectCode($fp, int $expectedCode): void
    {
        $response = '';
        while (($line = fgets($fp, 515)) !== false) {
            $response .= $line;
            if (strlen($line) < 4 || $line[3] === ' ') {
                break;
            }
        }
        $code = (int) substr($response, 0, 3);
        if ($code !== $expectedCode) {
            throw new RuntimeException('Error SMTP: ' . trim($response));
        }
    }
}
