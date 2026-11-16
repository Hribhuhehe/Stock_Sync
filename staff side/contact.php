<?php
require_once '../includes/auth.php';
require_once '../includes/helpers.php';

require_login('userlogin.php');
ensure_security_schema();
$currentUser = current_user();

if (!isset($_SESSION['contact_form_token'])) {
    $_SESSION['contact_form_token'] = bin2hex(random_bytes(32));
}

function contact_text_length($value) {
    if (function_exists('mb_strlen')) {
        return mb_strlen($value, 'UTF-8');
    }
    $count = preg_match_all('/./us', $value);
    return $count === false ? 0 : $count;
}

$errors = [];
$success = $_SESSION['contact_flash'] ?? '';
unset($_SESSION['contact_flash']);
$old = [
    'name' => $currentUser['name'] ?? '',
    'email' => $currentUser['email'] ?? '',
    'subject' => '',
    'message' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid($_POST['csrf_token'] ?? '')) {
        http_response_code(403);
        $errors['form'] = 'Your form expired. Please refresh the page and try again.';
    } elseif (!empty($_POST['website'] ?? '')) {
        // Silently discard bot submissions caught by the honeypot.
        http_response_code(400);
        $errors['form'] = 'The message could not be submitted. Please try again.';
    } else {
        foreach ($old as $key => $_) {
            $value = $_POST[$key] ?? '';
            $old[$key] = is_string($value) ? trim($value) : '';
        }

        $requestToken = $_POST['request_token'] ?? '';
        $tokenIsValid = is_string($requestToken)
            && preg_match('/\A[a-f0-9]{64}\z/', $requestToken)
            && hash_equals($_SESSION['contact_form_token'], $requestToken);

        if (!$tokenIsValid && is_string($requestToken) && preg_match('/\A[a-f0-9]{64}\z/', $requestToken)) {
            // The browser may have retried a POST after the original was saved.
            // The unique token prevents both a second row and a second email.
            $duplicate = $conn->prepare('SELECT id FROM contact_messages WHERE request_token = ?');
            $duplicate->bind_param('s', $requestToken);
            $duplicate->execute();
            $wasReceived = (bool)$duplicate->get_result()->fetch_assoc();
            $duplicate->close();
            if ($wasReceived) {
                $_SESSION['contact_flash'] = 'This message was already received. Thank you.';
                header('Location: contact.php');
                exit;
            }
        }

        if (!$tokenIsValid) {
            $errors['form'] = 'This form has already been submitted or has expired. Please review it and submit again.';
        }
        foreach (['name', 'subject', 'message'] as $textField) {
            if (!preg_match('//u', $old[$textField])) {
                $errors[$textField] = 'Please enter valid text.';
            }
        }
        if ($old['name'] === '' || contact_text_length($old['name']) > 100) {
            $errors['name'] = 'Please enter your name (max 100 characters).';
        }
        if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL) || strlen($old['email']) > 254) {
            $errors['email'] = 'Please enter a valid email address.';
        }
        if ($old['subject'] === '' || contact_text_length($old['subject']) > 150) {
            $errors['subject'] = 'Please enter a subject (max 150 characters).';
        }
        if (contact_text_length($old['message']) < 10 || contact_text_length($old['message']) > 2000) {
            $errors['message'] = 'Message must be 10 to 2000 characters.';
        }

        if (!$errors) {
            try {
                $ip = $_SERVER['REMOTE_ADDR'] ?? '';
                $rateLimit = $conn->prepare('SELECT COUNT(*) AS total FROM contact_messages WHERE ip = ? AND created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)');
                $rateLimit->bind_param('s', $ip);
