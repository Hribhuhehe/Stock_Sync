<?php
require_once '../includes/auth.php';
require_once '../includes/helpers.php';
require_once '../includes/mailer.php';
ensure_security_schema();

$message = '';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid($_POST['csrf_token'] ?? '')) {
        $error = 'Your form expired. Please try again.';
    } else {
        $submittedEmail = $_POST['email'] ?? '';
        $email = is_string($submittedEmail) ? trim($submittedEmail) : '';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Enter a valid email address.';
        } else {
            $stmt = $conn->prepare('SELECT id, name, email FROM users WHERE email = ? LIMIT 1');
            $stmt->bind_param('s', $email);
            $stmt->execute();
            $user = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            // Keep the response the same whether or not the account exists.
            if ($user) {
                $userId = (int)$user['id'];
                $code = (string)random_int(100000, 999999);
                $codeHash = hash('sha256', $code);

                $conn->begin_transaction();
                try {
                    $stmt = $conn->prepare('DELETE FROM password_reset_tokens WHERE user_id = ?');
                    $stmt->bind_param('i', $userId);
                    $stmt->execute();
                    $stmt->close();

                    $stmt = $conn->prepare('INSERT INTO password_reset_tokens (user_id, token_hash, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 10 MINUTE))');
                    $stmt->bind_param('is', $userId, $codeHash);
                    $stmt->execute();
                    $stmt->close();
                    $conn->commit();
                } catch (Throwable $e) {
                    $conn->rollback();
                    error_log('Password reset code could not be created: ' . $e->getMessage());
                    $user = null;
                }

                if ($user) {
                    $body = '<p>Hello ' . e($user['name']) . ',</p><p>Your password reset verification code is:</p>'
                        . '<p style="font-size:28px;font-weight:bold;letter-spacing:4px">' . e($code) . '</p>'
                        . '<p>This code expires in 10 minutes. If you did not request it, ignore this email.</p>';
                    $emailId = queue_email($user['email'], 'Your StockSync password reset code', email_html('Password reset code', $body));
                    if ($emailId) {
                        deliver_queued_email($emailId);
                    }
                }
            }
            $message = 'If an account matches that address, a verification code will be sent. Check your inbox and spam folder. If it does not arrive, the mail service may need administrator attention.';
        }
    }
}
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Forgot password | StockSync</title><style>body{font-family:Segoe UI,sans-serif;background:#f5f7fb;display:grid;place-items:center;min-height:100vh;margin:0}.card{background:#fff;padding:35px;border-radius:18px;width:min(500px,90%)}input,button{box-sizing:border-box;width:100%;padding:13px;margin:8px 0;border-radius:9px;border:1px solid #ddd;font-size:16px}button{background:#f4c20d;border:0;font-weight:bold;cursor:pointer}.error{color:#b91c1c}.ok{color:#166534}.card>a{color:#6b21a8}</style></head><body><main class="card"><h1>Forgot password</h1><?php if($error):?><p class="error"><?=e($error)?></p><?php endif;?><?php if($message):?><p class="ok"><?=e($message)?></p><?php endif;?><form method="post"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><input type="email" name="email" required autocomplete="email" placeholder="Email address"><button type="submit">Send verification code</button></form><a href="reset-password.php">I have a verification code</a><p><a href="userlogin.php">Back to sign in</a></p></main></body></html>
