<?php
/**
 * Minimal SMTP client for HTML mail (Gmail / Google Workspace).
 */

declare(strict_types=1);

/**
 * @param array{
 *   smtp_host: string,
 *   smtp_port: int,
 *   smtp_user: string,
 *   smtp_pass: string,
 *   mail_from: string,
 * } $config
 * @return array{ok: bool, status: int, message: string}
 */
function send_smtp_mail(
    array $config,
    string $to,
    string $subject,
    string $html,
    ?string $replyTo = null,
): array {
    $host = trim($config['smtp_host'] ?? '');
    $port = (int) ($config['smtp_port'] ?? 587);
    $user = trim($config['smtp_user'] ?? '');
    $pass = (string) ($config['smtp_pass'] ?? '');
    $from = trim($config['mail_from'] ?? '');

    if ($host === '' || $user === '' || $pass === '' || $from === '') {
        return ['ok' => false, 'status' => 503, 'message' => 'SMTP is not configured correctly in config.php'];
    }

    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'status' => 400, 'message' => 'Invalid recipient email address'];
    }

    $fromEmail = smtp_extract_email($from);
    if ($fromEmail === null) {
        return ['ok' => false, 'status' => 503, 'message' => 'Invalid mail_from address in config.php'];
    }

    // Timeouts must stay well below PHP's max_execution_time (default 30s),
    // otherwise a blocked SMTP port kills the script with a fatal error
    // before the graceful JSON error below can be returned.
    $socket = @stream_socket_client(
        'tcp://' . $host . ':' . $port,
        $errno,
        $errstr,
        10,
        STREAM_CLIENT_CONNECT,
    );

    if ($socket === false) {
        return ['ok' => false, 'status' => 500, 'message' => 'Could not connect to mail server: ' . $errstr];
    }

    stream_set_timeout($socket, 15);

    try {
        smtp_expect($socket, [220]);

        smtp_command($socket, 'EHLO ' . smtp_client_hostname());
        smtp_expect($socket, [250]);

        smtp_command($socket, 'STARTTLS');
        smtp_expect($socket, [220]);

        if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
            throw new RuntimeException('Could not enable TLS');
        }

        smtp_command($socket, 'EHLO ' . smtp_client_hostname());
        smtp_expect($socket, [250]);

        smtp_command($socket, 'AUTH LOGIN');
        smtp_expect($socket, [334]);
        smtp_command($socket, base64_encode($user));
        smtp_expect($socket, [334]);
        smtp_command($socket, base64_encode($pass));
        smtp_expect($socket, [235]);

        smtp_command($socket, 'MAIL FROM:<' . $fromEmail . '>');
        smtp_expect($socket, [250]);

        smtp_command($socket, 'RCPT TO:<' . $to . '>');
        smtp_expect($socket, [250, 251]);

        smtp_command($socket, 'DATA');
        smtp_expect($socket, [354]);

        $headers = [
            'Date: ' . gmdate('D, d M Y H:i:s') . ' +0000',
            'From: ' . $from,
            'To: ' . $to,
            'Subject: ' . smtp_encode_header($subject),
            'MIME-Version: 1.0',
            'Content-Type: text/html; charset=UTF-8',
            'Content-Transfer-Encoding: 8bit',
        ];

        if ($replyTo !== null && $replyTo !== '' && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
            $headers[] = 'Reply-To: ' . $replyTo;
        }

        $message = implode("\r\n", $headers) . "\r\n\r\n" . smtp_normalize_body($html) . "\r\n.";
        fwrite($socket, $message . "\r\n");
        smtp_expect($socket, [250]);

        smtp_command($socket, 'QUIT');
        smtp_expect($socket, [221]);
    } catch (Throwable $e) {
        fclose($socket);

        return ['ok' => false, 'status' => 502, 'message' => 'Email delivery failed: ' . $e->getMessage()];
    }

    fclose($socket);

    return ['ok' => true, 'status' => 200, 'message' => 'sent'];
}

function smtp_client_hostname(): string
{
    $host = gethostname();

    return is_string($host) && $host !== '' ? $host : 'localhost';
}

function smtp_extract_email(string $from): ?string
{
    if (preg_match('/<([^>]+)>/', $from, $matches) === 1) {
        $email = trim($matches[1]);

        return filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : null;
    }

    $email = trim($from);

    return filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : null;
}

function smtp_encode_header(string $value): string
{
    if (preg_match('/[^\x20-\x7E]/', $value) === 1) {
        return '=?UTF-8?B?' . base64_encode($value) . '?=';
    }

    return $value;
}

function smtp_normalize_body(string $html): string
{
    return str_replace(["\r\n", "\r", "\n"], ["\n", "\n", "\r\n"], $html);
}

/** @param resource $socket */
function smtp_command($socket, string $command): void
{
    if (fwrite($socket, $command . "\r\n") === false) {
        throw new RuntimeException('SMTP write failed');
    }
}

/** @param resource $socket */
function smtp_expect($socket, array $codes): void
{
    $response = '';

    while (($line = fgets($socket, 515)) !== false) {
        $response .= $line;
        if (isset($line[3]) && $line[3] === ' ') {
            break;
        }
    }

    if ($response === '') {
        throw new RuntimeException('SMTP server did not respond');
    }

    $code = (int) substr($response, 0, 3);
    if (!in_array($code, $codes, true)) {
        throw new RuntimeException(trim($response));
    }
}
