<?php
require __DIR__ . '/../_bootstrap.php';
tt_require_method('POST');
$in = tt_input();
$email = strtolower(tt_str($in['email'] ?? '', 255));
if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) tt_fail('invalid_input', 'Valid email is required.', 422);

$db = tt_db();
$stmt = $db->prepare('SELECT id FROM accounts WHERE email = ? LIMIT 1');
$stmt->execute([$email]);
$account = $stmt->fetch();
if (!$account) tt_ok(['sent' => true]); // Don't reveal if email exists

// Expire old tokens
$db->prepare('UPDATE password_reset_tokens SET used = 1 WHERE email = ? AND expires_at < NOW()')->execute([$email]);

// Generate token
$token = bin2hex(random_bytes(32));
$expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
$db->prepare('INSERT INTO password_reset_tokens (email, token, expires_at) VALUES (?, ?, ?)')->execute([$email, $token, $expires]);

// Send email via PHPMailer
global $CONFIG;
$smtp = $CONFIG['app']['smtp'];
if (empty($smtp['user']) || empty($smtp['pass'])) {
  tt_fail('smtp_not_configured', 'Password reset email cannot be sent because SMTP is not configured. Please contact the administrator.', 500);
}

$mail = new PHPMailer\PHPMailer\PHPMailer(true);
try {
  $mail->isSMTP();
  $mail->Host       = $smtp['host'];
  $mail->SMTPAuth   = true;
  $mail->Username   = $smtp['user'];
  $mail->Password   = $smtp['pass'];
  $mail->SMTPSecure = $smtp['port'] === 465 ? PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS : PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
  $mail->Port       = $smtp['port'];
  $mail->setFrom($smtp['from'], $smtp['from_name']);
  $mail->addAddress($email);
  $mail->Subject = 'Reset your TapTapos password';
  $baseUrl = rtrim((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . dirname(dirname($_SERVER['SCRIPT_NAME'])), '/');
  $resetLink = $baseUrl . '/reset-password.html?token=' . urlencode($token) . '&email=' . urlencode($email);
  $mail->isHTML(true);
  $mail->Body = '
    <div style="font-family:Inter,Helvetica,sans-serif;max-width:480px;margin:0 auto;padding:32px;">
      <h2 style="color:#C53030;">Reset your TapTapos password</h2>
      <p style="color:#374151;font-size:15px;line-height:1.6;">We received a request to reset the password for your TapTapos admin account associated with <strong>' . htmlspecialchars($email) . '</strong>.</p>
      <p style="text-align:center;margin:32px 0;">
        <a href="' . $resetLink . '" style="display:inline-block;background:#C53030;color:#fff;padding:14px 32px;border-radius:10px;text-decoration:none;font-weight:700;font-size:16px;">Reset password</a>
      </p>
      <p style="color:#6B7280;font-size:13px;">This link expires in 1 hour. If you did not request this, you can safely ignore this email.</p>
      <hr style="border:none;border-top:1px solid #E5E7EB;margin:24px 0;" />
      <p style="color:#9CA3AF;font-size:12px;">TapTapos &middot; Self-service kiosk for Filipino food businesses</p>
    </div>';
  $mail->AltBody = 'Reset your TapTapos password. Visit: ' . $resetLink;
  $mail->send();
} catch (Exception $e) {
  tt_fail('email_failed', 'Failed to send reset email: ' . $mail->ErrorInfo, 500);
}

tt_ok(['sent' => true]);
