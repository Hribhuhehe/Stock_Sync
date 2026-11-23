<?php
/**
 * Optional local mail configuration.
 * Set credentials and recipient addresses in the ignored .env file instead
 * of storing secrets in source control.
 */
return [
    'MAIL_HOST'       => getenv('MAIL_HOST') ?: '',
    'MAIL_PORT'       => getenv('MAIL_PORT') ?: '587',
    'MAIL_ENCRYPTION' => getenv('MAIL_ENCRYPTION') ?: 'tls',
    'MAIL_USERNAME'   => getenv('MAIL_USERNAME') ?: '',
    'MAIL_PASSWORD'   => getenv('MAIL_PASSWORD') ?: '',
    'MAIL_FROM_EMAIL' => getenv('MAIL_FROM_EMAIL') ?: '',
    'MAIL_FROM_NAME'  => getenv('MAIL_FROM_NAME') ?: 'StockSync',
    'ADMIN_EMAIL'     => getenv('ADMIN_EMAIL') ?: '',
];
