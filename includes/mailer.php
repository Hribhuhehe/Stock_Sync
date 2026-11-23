<?php
/** Durable SMTP email queue. Gmail settings live in gmail-config.php. */
require_once __DIR__ . '/db.php';

function app_config($key, $default = '') {
    static $phpConfig = null;
    if ($phpConfig === null) {
        $file = __DIR__ . '/gmail-config.php';
        $phpConfig = is_file($file) ? require $file : [];
    }
    // Environment variables (including values loaded from .env by db.php)
    // take precedence over the optional local PHP config file.
    $value = getenv($key);
    if ($value !== false && $value !== '') {
        return $value;
    }
    if (is_array($phpConfig) && array_key_exists($key, $phpConfig) && $phpConfig[$key] !== '') {
        return $phpConfig[$key];
    }
    return $default;
}

function queue_email($recipient, $subject, $html) {
    global $conn;
    if (!filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
        error_log('StockSync email not queued: invalid recipient');
        return false;
    }
    try {
        $stmt = $conn->prepare('INSERT INTO email_queue (recipient_email, subject, html_body) VALUES (?, ?, ?)');
        $stmt->bind_param('sss', $recipient, $subject, $html);
        $stmt->execute();
        $id = (int)$conn->insert_id;
        $stmt->close();
        return $id;
    } catch (Throwable $e) {
        error_log('StockSync email queue failed: ' . $e->getMessage());
        return false;
    }
}

function email_html($title, $body) {
    return '<!doctype html><html><body style="font-family:Arial,sans-serif;color:#1f2937">'
        . '<h2>' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</h2><div>' . $body
        . '</div><p style="color:#6b7280;font-size:12px">StockSync Inventory Management System</p></body></html>';
}

function smtp_read($socket) {
    $response = '';
    do {
        $line = fgets($socket, 515);
        if ($line === false) throw new RuntimeException('SMTP server closed the connection.');
        $response .= $line;
    } while (isset($line[3]) && $line[3] === '-');
    return $response;
}

function smtp_expect($socket, $expected) {
    $response = smtp_read($socket);
    if (!in_array((int)substr($response, 0, 3), (array)$expected, true)) {
        throw new RuntimeException('SMTP rejected command: ' . trim($response));
    }
    return $response;
}

function smtp_command($socket, $command, $expected) {
    if (fwrite($socket, $command . "\r\n") === false) {
        throw new RuntimeException('Could not write to SMTP server.');
    }
    return smtp_expect($socket, $expected);
}

function send_smtp_email($to, $subject, $html) {
    $host = app_config('MAIL_HOST');
    $username = app_config('MAIL_USERNAME');
    $password = app_config('MAIL_PASSWORD');
    $from = app_config('MAIL_FROM_EMAIL');
    if ($host === '' || $username === '' || $password === '' || !filter_var($from, FILTER_VALIDATE_EMAIL)) {
        throw new RuntimeException('SMTP configuration is incomplete.');
    }
    $port = (int)app_config('MAIL_PORT', '587');
    $encryption = strtolower(app_config('MAIL_ENCRYPTION', 'tls'));
    if ($port < 1 || $port > 65535) {
        throw new RuntimeException('SMTP port must be between 1 and 65535.');
    }
    if (!in_array($encryption, ['tls', 'ssl'], true)) {
        throw new RuntimeException('SMTP encryption must be tls or ssl.');
    }
    $fromName = app_config('MAIL_FROM_NAME', 'StockSync');
    if (preg_match('/[\\r\\n]/', $fromName) || preg_match('/[\\r\\n]/', $from)) {
