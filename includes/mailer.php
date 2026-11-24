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
        throw new RuntimeException('SMTP sender settings contain invalid line breaks.');
    }
    $target = $encryption === 'ssl' ? 'ssl://' . $host : $host;
    $socket = stream_socket_client($target . ':' . $port, $errno, $errstr, 15, STREAM_CLIENT_CONNECT);
    if (!$socket) throw new RuntimeException('Could not connect to SMTP server: ' . $errstr);
    stream_set_timeout($socket, 15);
    try {
        smtp_expect($socket, 220);
        smtp_command($socket, 'EHLO localhost', 250);
        if ($encryption === 'tls') {
            smtp_command($socket, 'STARTTLS', 220);
            if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) throw new RuntimeException('Could not enable SMTP TLS.');
            smtp_command($socket, 'EHLO localhost', 250);
        }
        smtp_command($socket, 'AUTH LOGIN', 334);
        smtp_command($socket, base64_encode($username), 334);
        smtp_command($socket, base64_encode($password), 235);
        smtp_command($socket, 'MAIL FROM:<' . $from . '>', 250);
        smtp_command($socket, 'RCPT TO:<' . $to . '>', [250, 251]);
        smtp_command($socket, 'DATA', 354);
        $headers = 'From: ' . $fromName . ' <' . $from . ">\r\n"
            . 'To: <' . $to . ">\r\n"
            . 'Subject: =?UTF-8?B?' . base64_encode($subject) . "?=\r\n"
            . "MIME-Version: 1.0\r\nContent-Type: text/html; charset=UTF-8\r\n";
        smtp_command($socket, $headers . "\r\n" . str_replace("\n.", "\n..", $html) . "\r\n.", 250);
        smtp_command($socket, 'QUIT', 221);
    } finally { fclose($socket); }
}

/**
 * Delivers one queued message and records the exact result in email_queue.
 * The caller receives false on failure; the underlying SMTP/database error is
 * always written to PHP's error log and retained in last_error for debugging.
 */
function deliver_queued_email($id) {
    global $conn;
    $id = (int)$id;
    if ($id < 1) return false;

    try {
        $claim = $conn->prepare("UPDATE email_queue SET status = 'processing', attempts = attempts + 1 WHERE id = ? AND status = 'pending' AND available_at <= NOW()");
        $claim->bind_param('i', $id);
        $claim->execute();
        $claimed = $claim->affected_rows === 1;
        $claim->close();
        if (!$claimed) return false;

        $select = $conn->prepare('SELECT recipient_email, subject, html_body FROM email_queue WHERE id = ?');
        $select->bind_param('i', $id);
        $select->execute();
        $email = $select->get_result()->fetch_assoc();
        $select->close();
        if (!$email) throw new RuntimeException('Queued email disappeared before delivery.');

        send_smtp_email($email['recipient_email'], $email['subject'], $email['html_body']);
        $done = $conn->prepare("UPDATE email_queue SET status = 'sent', sent_at = NOW(), last_error = NULL WHERE id = ?");
        $done->bind_param('i', $id);
        $done->execute();
        $done->close();
        return true;
    } catch (Throwable $e) {
        $error = substr($e->getMessage(), 0, 1000);
        error_log('StockSync email delivery failed for queue #' . $id . ': ' . $error);
        try {
            $fail = $conn->prepare("UPDATE email_queue SET status = IF(attempts >= 3, 'failed', 'pending'), available_at = DATE_ADD(NOW(), INTERVAL 5 MINUTE), last_error = ? WHERE id = ?");
            $fail->bind_param('si', $error, $id);
            $fail->execute();
            $fail->close();
        } catch (Throwable $updateError) {
            error_log('StockSync email failure could not be recorded for queue #' . $id . ': ' . $updateError->getMessage());
        }
        return false;
    }
}

function process_email_queue($limit = 20) {
    global $conn;
    $limit = max(1, min((int)$limit, 100));
    $conn->query("UPDATE email_queue SET status = 'pending' WHERE status = 'processing' AND created_at < DATE_SUB(NOW(), INTERVAL 15 MINUTE)");
    $rows = $conn->query("SELECT id FROM email_queue WHERE status = 'pending' AND available_at <= NOW() ORDER BY id ASC LIMIT $limit");
    while ($email = $rows->fetch_assoc()) {
        deliver_queued_email((int)$email['id']);
    }
}
