<?php
/**
 * Copy to config.php on the server (same directory). Never commit config.php.
 *
 * Gmail SMTP: enable 2FA on the Google account, then create an App Password at
 * https://myaccount.google.com/apppasswords and paste it as smtp_pass.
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
];
