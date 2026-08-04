<?php
/**
 * POST /api/pendaftaran.php — registration form handler (Resend HTML email).
 */

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

function json_response(int $status, array $body): never
{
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

/** @var array{resend_api_key: string, resend_from: string, resend_to: list<string>} $config */
$config = require $configPath;

if (
    ($config['resend_api_key'] ?? '') === ''
    || ($config['resend_from'] ?? '') === ''
    || empty($config['resend_to'])
) {
    json_response(503, ['success' => false, 'message' => 'Resend is not configured correctly in config.php']);
}

$raw = file_get_contents('php://input');
if ($raw === false || $raw === '') {
    json_response(400, ['success' => false, 'message' => 'Empty request body']);
}

/** @var mixed $data */
$data = json_decode($raw, true);
if (!is_array($data)) {
    json_response(400, ['success' => false, 'message' => 'Invalid JSON']);
}

require_once __DIR__ . '/build-pendaftaran-email.php';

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

$html = build_pendaftaran_email_html($data);
$subject = build_pendaftaran_email_subject($data);

/**
 * @param array<string, mixed> $payload
 * @return array{ok: bool, status: int, message: string}
 */
function send_resend_email(string $apiKey, array $payload): array
{
    $ch = curl_init('https://api.resend.com/emails');
    if ($ch === false) {
        return ['ok' => false, 'status' => 500, 'message' => 'Could not connect to email service'];
    }

    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . $apiKey,
            'Content-Type: application/json',
        ],
        CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
    ]);

    $responseBody = curl_exec($ch);
    $curlError = curl_error($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);

    if ($responseBody === false) {
        return ['ok' => false, 'status' => 500, 'message' => 'Email delivery failed: ' . $curlError];
    }

    /** @var array<string, mixed>|null $resendJson */
    $resendJson = json_decode($responseBody, true);

    if ($httpCode < 200 || $httpCode >= 300) {
        $detail = null;
        if (is_array($resendJson)) {
            $detail = $resendJson['message'] ?? $resendJson['error'] ?? null;
            if ($detail === null && isset($resendJson['name']) && is_string($resendJson['name'])) {
                $detail = $resendJson['name'];
            }
        }

        return [
            'ok' => false,
            'status' => 502,
            'message' => is_string($detail) && $detail !== ''
                ? $detail
                : 'Email delivery failed (HTTP ' . $httpCode . ')',
        ];
    }

    return ['ok' => true, 'status' => 200, 'message' => 'sent'];
}

// Email 1/2 — notification to the SPI Bali inbox(es).
$adminResult = send_resend_email($config['resend_api_key'], [
    'from' => $config['resend_from'],
    'to' => array_values($config['resend_to']),
    'subject' => $subject,
    'html' => $html,
    'reply_to' => $email,
]);

if (!$adminResult['ok']) {
    json_response($adminResult['status'], ['success' => false, 'message' => $adminResult['message']]);
}

// Email 2/2 — formulir to the applicant, with the pendaftaran-ulang intro.
// Non-fatal: SPI already has the data, so a bad applicant inbox must not
// turn the registration into an error.
send_resend_email($config['resend_api_key'], [
    'from' => $config['resend_from'],
    'to' => [$email],
    'subject' => $subject,
    'html' => build_pendaftaran_email_applicant_html($data),
    'reply_to' => $config['resend_to'][0],
]);

json_response(200, [
    'success' => true,
    'message' => 'Email sent successfully!',
    'success_message' => build_pendaftaran_success_message_html($data),
]);
