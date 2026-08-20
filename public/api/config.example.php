<?php
/**
 * Copy to config.php on the server (same directory). Never commit config.php.
 *
 * Gmail SMTP: enable 2FA on the Google account, then create an App Password.
 * Full guide: docs/gmail-app-password.md
 *
 * mail_from should match smtp_user (Gmail requires the authenticated account).
 */
return [
    'smtp_host' => 'smtp.gmail.com',
    'smtp_port' => 587,
    'smtp_user' => 'info.spibali@gmail.com',
    'smtp_pass' => 'your-16-char-app-password',
    'mail_from' => 'Sekolah Perhotelan Internasional <info.spibali@gmail.com>',
    'mail_to' => ['info.spibali@gmail.com'],
    // Optional, local dev only: skip SMTP entirely and return the success
    // state directly (useful when the network blocks outbound SMTP).
    // 'skip_send' => true,
];
