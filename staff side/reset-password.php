<?php
require_once '../includes/auth.php';
require_once '../includes/helpers.php';
require_once '../includes/security-schema.php';
ensure_security_schema();

$error = '';
$success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $emailInput = $_POST['email'] ?? '';
    $codeInput = $_POST['code'] ?? '';
    $passwordInput = $_POST['password'] ?? '';
    $confirmInput = $_POST['confirm_password'] ?? '';
    $email = is_string($emailInput) ? trim($emailInput) : '';
    $code = is_string($codeInput) ? trim($codeInput) : '';
    $password = is_string($passwordInput) ? $passwordInput : '';
    $confirm = is_string($confirmInput) ? $confirmInput : '';

    if (!csrf_valid($_POST['csrf_token'] ?? '')) {
        $error = 'Your form expired. Please try again.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || !preg_match('/^\d{6}$/', $code)) {
        $error = 'Enter the email address and six-digit code from the message.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters.';
    } elseif (!hash_equals($password, $confirm)) {
        $error = 'Passwords do not match.';
    } else {
        $conn->begin_transaction();
        try {
            $stmt = $conn->prepare('SELECT t.id, t.user_id, t.token_hash, t.attempts FROM password_reset_tokens t JOIN users u ON u.id = t.user_id WHERE u.email = ? AND t.used_at IS NULL AND t.expires_at > NOW() ORDER BY t.id DESC LIMIT 1 FOR UPDATE');
            $stmt->bind_param('s', $email);
            $stmt->execute();
            $reset = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$reset || (int)$reset['attempts'] >= 5) {
                $conn->commit();
                $error = 'The code is invalid or expired. Request a new code and try again.';
            } elseif (!hash_equals($reset['token_hash'], hash('sha256', $code))) {
                $stmt = $conn->prepare('UPDATE password_reset_tokens SET attempts = attempts + 1 WHERE id = ?');
                $stmt->bind_param('i', $reset['id']);
                $stmt->execute();
                $stmt->close();
                $conn->commit();
                $error = 'The code is invalid or expired. Request a new code and try again.';
            } else {
                $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare('UPDATE users SET password = ? WHERE id = ?');
                $stmt->bind_param('si', $passwordHash, $reset['user_id']);
                $stmt->execute();
                $stmt->close();
                $stmt = $conn->prepare('DELETE FROM password_reset_tokens WHERE user_id = ?');
                $stmt->bind_param('i', $reset['user_id']);
                $stmt->execute();
                $stmt->close();
                $conn->commit();
                $success = 'Your password has been reset. You can now sign in.';
            }
        } catch (Throwable $e) {
            $conn->rollback();
            error_log('Password reset failed: ' . $e->getMessage());
            $error = 'Could not reset password. Please request a new code.';
        }
    }
}
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Reset password | StockSync</title><style>body{font-family:Segoe UI,sans-serif;background:#f5f7fb;display:grid;place-items:center;min-height:100vh;margin:0}.card{background:#fff;padding:35px;border-radius:18px;width:min(500px,90%)}input,button{box-sizing:border-box;width:100%;padding:13px;margin:8px 0;border-radius:9px;border:1px solid #ddd;font-size:16px}button{background:#f4c20d;border:0;font-weight:bold;cursor:pointer}.error{color:#b91c1c}.ok{color:#166534}a{color:#6b21a8}</style></head><body><main class="card"><h1>Reset password</h1><?php if($error):?><p class="error"><?=e($error)?></p><?php endif;?><?php if($success):?><p class="ok"><?=e($success)?></p><a href="userlogin.php">Sign in</a><?php else:?><form method="post"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><input type="email" name="email" required autocomplete="email" value="<?=e($_POST['email'] ?? '')?>" placeholder="Email address"><input name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="\d{6}" required placeholder="Six-digit code"><input type="password" name="password" minlength="8" required autocomplete="new-password" placeholder="New password"><input type="password" name="confirm_password" minlength="8" required autocomplete="new-password" placeholder="Confirm new password"><button type="submit">Reset password</button></form><a href="forgot-password.php">Request a new code</a><?php endif;?></main></body></html>
