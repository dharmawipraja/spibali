<?php
/**
 * POST /api/pendaftaran.php — registration form handler (Gmail SMTP HTML email).
 */

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

// Log one level above public_html: never web-readable (it holds applicant
// data) and untouched by the FTP deploy. PHP warnings/fatals land here too.
// ponytail: no rotation, ~1 line per registration; add when the file gets big.
ini_set('log_errors', '1');
ini_set('error_log', dirname(__DIR__, 2) . '/pendaftaran.log');

function json_response(int $status, array $body): never
{
    if ($status >= 400) {
        error_log("pendaftaran {$status}: {$body['message']}");
    }
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(405, ['success' => false, 'message' => 'Method not allowed']);
}

$configPath = null;
foreach (['config.php', 'config.example.php'] as $configFile) {
    $candidate = __DIR__ . '/' . $configFile;
    if (is_readable($candidate)) {
        $configPath = $candidate;
        break;
    }
}

if ($configPath === null) {
    json_response(503, [
        'success' => false,
        'message' => 'Email service is not configured. Create public/api/config.php on the server (copy from config.example.php).',
    ]);
}

/** @var array{
 *   smtp_host: string,
 *   smtp_port: int,
 *   smtp_user: string,
 *   smtp_pass: string,
 *   mail_from: string,
 *   mail_to: list<string>,
 * } $config
 */
$config = require $configPath;

if (
    ($config['smtp_host'] ?? '') === ''
    || ($config['smtp_user'] ?? '') === ''
    || ($config['smtp_pass'] ?? '') === ''
    || ($config['mail_from'] ?? '') === ''
    || empty($config['mail_to'])
) {
    json_response(503, ['success' => false, 'message' => 'SMTP is not configured correctly in config.php']);
}

require_once __DIR__ . '/send-smtp-mail.php';
require_once __DIR__ . '/build-pendaftaran-email.php';

$raw = file_get_contents('php://input');
if ($raw === false || $raw === '') {
    json_response(400, ['success' => false, 'message' => 'Empty request body']);
}

/** @var mixed $data */
$data = json_decode($raw, true);
if (!is_array($data)) {
    json_response(400, ['success' => false, 'message' => 'Invalid JSON']);
}

// Honeypot — silently accept so bots do not retry.
if (!empty($data['botcheck'])) {
    json_response(200, [
        'success' => true,
        'message' => 'Email sent successfully!',
        'success_message' => build_pendaftaran_success_message_html($data),
    ]);
}

$required = [
    'email',
    'nama_lengkap',
    'jenis_kelamin',
    'tempat_lahir',
    'tanggal_lahir',
    'alamat',
    'telepon',
    'whatsapp',
    'agama',
    'tinggi_badan',
    'berat_badan',
    'program',
    'jurusan',
    'pendidikan_terakhir',
    'nama_sekolah',
    'nama_ayah',
    'nama_ibu',
    'alamat_ortu',
    'pekerjaan_ortu',
    'telepon_ortu',
    'whatsapp_ortu',
    'sumber_informasi',
    'orientasi_kerja',
];

foreach ($required as $field) {
    if (pendaf_str($data[$field] ?? '') === '') {
        json_response(400, ['success' => false, 'message' => 'Missing required field: ' . $field]);
    }
}

$email = pendaf_str($data['email']);
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    json_response(400, ['success' => false, 'message' => 'Invalid email address']);
}

// Two sequential SMTP conversations follow; give them more headroom than
// the default 30s so a slow server degrades to a JSON error, not a fatal.
set_time_limit(90);

$html = build_pendaftaran_email_html($data);
$subject = build_pendaftaran_email_subject($data);
$adminInbox = (string) $config['mail_to'][0];

// Local-dev bypass: 'skip_send' => true in config.php (gitignored) returns the
// success state without opening any SMTP connection. Never set in production.
if (!empty($config['skip_send'])) {
    json_response(200, [
        'success' => true,
        'message' => 'skip_send enabled — no email was sent',
        'success_message' => build_pendaftaran_success_message_html($data),
    ]);
}

// Email 1/2 — notification to the SPI Bali inbox(es).
foreach (array_values($config['mail_to']) as $adminTo) {
    $adminResult = send_smtp_mail($config, $adminTo, $subject, $html, $email);
    error_log("pendaftaran {$email}: admin {$adminTo} {$adminResult['message']}");
    if (!$adminResult['ok']) {
        // Keep the payload so the registration can be recovered by hand.
        // Re-encode instead of logging $raw: json_encode escapes newlines,
        // so client input cannot forge extra log lines.
        error_log("pendaftaran {$email}: data " . json_encode($data, JSON_UNESCAPED_UNICODE));
        json_response($adminResult['status'], ['success' => false, 'message' => $adminResult['message']]);
    }
}

// Email 2/2 — formulir to the applicant, with the pendaftaran-ulang intro.
// Non-fatal: SPI already has the data, so a bad applicant inbox must not
// turn the registration into an error.
$applicantResult = send_smtp_mail(
    $config,
    $email,
    $subject,
    build_pendaftaran_email_applicant_html($data),
    $adminInbox,
);
error_log("pendaftaran {$email}: applicant {$applicantResult['message']}");

json_response(200, [
    'success' => true,
    'message' => 'Email sent successfully!',
    'success_message' => build_pendaftaran_success_message_html($data),
]);
