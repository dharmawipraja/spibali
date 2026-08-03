<?php
/**
 * Copy to config.php on the server (same directory). Never commit config.php.
 *
 * Resend: https://resend.com — create an API key and verify your sending domain.
 *
 * Testing: resend_from MUST be onboarding@resend.dev (not @gmail.com — Resend rejects
 * unverified domains). resend_to must be the email address on your Resend account.
 *
 * Production: verify spibali.id in Resend, then use e.g. "SPI Bali <notify@spibali.id>".
 */
return [
    'resend_api_key' => 're_xxxxxxxxxxxxxxxxxxxxxxxxxx',
    'resend_from' => 'Sekolah Perhotelan Internasional <onboarding@resend.dev>',
    'resend_to' => ['your-inbox@example.com'],
];
