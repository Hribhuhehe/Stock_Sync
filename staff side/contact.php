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
                $rateLimit->execute();
                $recent = (int)$rateLimit->get_result()->fetch_assoc()['total'];
                $rateLimit->close();

                if ($recent >= 3) {
                    $errors['form'] = 'Too many messages have been submitted from this network. Please try again later.';
                } else {
                    $adminEmail = app_config('ADMIN_EMAIL', get_setting('admin_email', ''));
                    if (!filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) {
                        $errors['form'] = 'Contact notifications are not configured. Please contact your system administrator.';
                    } else {
                        $userId = (int)($currentUser['id'] ?? 0);
                        $insert = $conn->prepare('INSERT INTO contact_messages (user_id, request_token, name, email, subject, message, ip) VALUES (?, ?, ?, ?, ?, ?, ?)');
                        $insert->bind_param('issssss', $userId, $requestToken, $old['name'], $old['email'], $old['subject'], $old['message'], $ip);
                        try {
                            $insert->execute();
                        } catch (mysqli_sql_exception $e) {
                            $insert->close();
                            if ($e->getCode() === 1062) {
                                $_SESSION['contact_flash'] = 'This message was already received. Thank you.';
                                $_SESSION['contact_form_token'] = bin2hex(random_bytes(32));
                                header('Location: contact.php');
                                exit;
                            }
                            throw $e;
                        }
                        $insert->close();

                        $body = '<p>A staff member submitted a message through the Contact page.</p>'
                            . '<ul><li><strong>Name:</strong> ' . e($old['name']) . '</li>'
                            . '<li><strong>Email:</strong> ' . e($old['email']) . '</li>'
                            . '<li><strong>Subject:</strong> ' . e($old['subject']) . '</li></ul>'
                            . '<p><strong>Message:</strong><br>' . nl2br(e($old['message'])) . '</p>';
                        $emailId = queue_email($adminEmail, 'Contact form: ' . $old['subject'], email_html('New contact message', $body));

                        if ($emailId && deliver_queued_email($emailId)) {
                            $_SESSION['contact_flash'] = 'Thanks! Your message has been sent.';
                        } elseif ($emailId) {
                            $_SESSION['contact_flash'] = 'Your message was saved. The email notification could not be delivered just now; the system will retry it.';
                        } else {
                            $_SESSION['contact_flash'] = 'Your message was saved, but its email notification could not be queued. Please contact your system administrator.';
                        }

                        $_SESSION['contact_form_token'] = bin2hex(random_bytes(32));
                        header('Location: contact.php');
                        exit;
                    }
                }
            } catch (Throwable $e) {
                error_log('StockSync contact submission failed: ' . $e->getMessage());
                http_response_code(500);
                $errors['form'] = 'We could not save your message right now. Please try again later.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Contact Us</title>
  <style>
    body { font-family: system-ui, sans-serif; background: #f5f6f8; margin: 0; }
    main { max-width: 480px; margin: 24px auto; background: #fff; padding: 24px; border-radius: 8px; }
    h1 { font-size: 22px; margin-top: 0; }
    label { display: block; margin-top: 16px; font-weight: 600; }
    input, textarea { width: 100%; padding: 10px; margin-top: 6px; box-sizing: border-box;
                      border: 1px solid #ccc; border-radius: 6px; font: inherit; }
    button { margin-top: 20px; padding: 10px 20px; border: 0; border-radius: 6px;
             background: #2563eb; color: #fff; font: inherit; cursor: pointer; }
    .error { color: #b91c1c; font-size: 14px; margin: 4px 0 0; }
    .success { background: #dcfce7; color: #166534; padding: 10px; border-radius: 6px; }
    button:disabled { opacity: .65; cursor: wait; }
    .hp { position: absolute; left: -9999px; }
    @media (max-width: 600px) { main { margin: 20px 16px; } }
  </style>
</head>
<body>
<?php $activePage = 'contact'; include '../includes/staff-sidebar.php'; ?>
<main>
  <h1>Contact Us</h1>

  <?php if ($success !== ''): ?>
    <p class="success" role="status"><?= e($success) ?></p>
  <?php endif; ?>
  <?php if (isset($errors['form'])): ?>
    <p class="error" role="alert"><?= e($errors['form']) ?></p>
  <?php endif; ?>

  <form id="contactForm" method="post" action="contact.php">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="request_token" value="<?= e($_SESSION['contact_form_token']) ?>">
    <input class="hp" type="text" name="website" tabindex="-1" autocomplete="off">

    <label for="name">Name</label>
    <input id="name" name="name" maxlength="100" required value="<?= e($old['name']) ?>">
    <?php if (isset($errors['name'])): ?><p class="error"><?= e($errors['name']) ?></p><?php endif; ?>

    <label for="email">Email</label>
    <input id="email" type="email" name="email" maxlength="254" required value="<?= e($old['email']) ?>">
    <?php if (isset($errors['email'])): ?><p class="error"><?= e($errors['email']) ?></p><?php endif; ?>

    <label for="subject">Subject</label>
    <input id="subject" name="subject" maxlength="150" required value="<?= e($old['subject']) ?>">
    <?php if (isset($errors['subject'])): ?><p class="error"><?= e($errors['subject']) ?></p><?php endif; ?>

    <label for="message">Message</label>
    <textarea id="message" name="message" rows="5" minlength="10" maxlength="2000" required><?= e($old['message']) ?></textarea>
    <?php if (isset($errors['message'])): ?><p class="error"><?= e($errors['message']) ?></p><?php endif; ?>

    <button type="submit">Send Message</button>
  </form>
</main>
<script>
  document.getElementById('contactForm').addEventListener('submit', function () {
    const button = this.querySelector('button[type="submit"]');
    if (button && this.checkValidity()) {
      button.disabled = true;
      button.textContent = 'Sending…';
    }
  });
</script>
</body>
</html>
