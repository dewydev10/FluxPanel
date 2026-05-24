<?php

declare(strict_types=1);

namespace Flux\Services;

final class Mail
{
    public static function send(string $to, string $subject, string $body): bool
    {
        $from = Settings::get('mail_from', 'noreply@fluxpanel.local');
        $name = Settings::get('app_name', 'FluxPanel');
        $smtpHost = Settings::get('smtp_host');

        if ($smtpHost) {
            return self::sendSmtp($to, $subject, $body, $from, $name);
        }

        $headers = [
            'MIME-Version: 1.0',
            'Content-type: text/html; charset=utf-8',
            'From: ' . self::encodeHeader($name) . " <{$from}>",
        ];
        return @mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $body, implode("\r\n", $headers));
    }

    private static function sendSmtp(string $to, string $subject, string $body, string $from, string $name): bool
    {
        $host = Settings::get('smtp_host');
        $port = (int)(Settings::get('smtp_port') ?: 587);
        $user = Settings::get('smtp_user');
        $pass = Settings::get('smtp_pass');
        $encryption = Settings::get('smtp_encryption', 'tls');

        $socket = @fsockopen(
            ($encryption === 'ssl' ? 'ssl://' : '') . $host,
            $port,
            $errno,
            $errstr,
            10
        );
        if (!$socket) {
            return false;
        }

        $read = fn () => fgets($socket, 512);
        $write = fn (string $cmd) => fputs($socket, $cmd . "\r\n");

        $read();
        $write('EHLO fluxpanel.local');
        $read();
        if ($encryption === 'tls') {
            $write('STARTTLS');
            $read();
            stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
            $write('EHLO fluxpanel.local');
            $read();
        }
        if ($user && $pass) {
            $write('AUTH LOGIN');
            $read();
            $write(base64_encode($user));
            $read();
            $write(base64_encode($pass));
            $read();
        }
        $write('MAIL FROM:<' . $from . '>');
        $read();
        $write('RCPT TO:<' . $to . '>');
        $read();
        $write('DATA');
        $read();
        $msg = "From: {$name} <{$from}>\r\nTo: {$to}\r\nSubject: {$subject}\r\nMIME-Version: 1.0\r\nContent-Type: text/html; charset=utf-8\r\n\r\n{$body}\r\n.";
        $write($msg);
        $read();
        $write('QUIT');
        fclose($socket);
        return true;
    }

    private static function encodeHeader(string $s): string
    {
        return '=?UTF-8?B?' . base64_encode($s) . '?=';
    }

    public static function template(string $title, string $content): string
    {
        $app = Settings::get('app_name', 'FluxPanel');
        return <<<HTML
<!DOCTYPE html><html><head><meta charset="utf-8"></head>
<body style="font-family:sans-serif;background:#0b0b0b;color:#fff;padding:24px">
<div style="max-width:560px;margin:0 auto;background:#161616;border-radius:12px;padding:24px;border:1px solid #2a2a2a">
<h2 style="color:#e63946;margin:0 0 16px">{$app}</h2>
<h3 style="margin:0 0 12px">{$title}</h3>
<div style="color:#ccc;line-height:1.6">{$content}</div>
</div></body></html>
HTML;
    }
}
