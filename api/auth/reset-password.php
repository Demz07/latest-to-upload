<?php
require __DIR__ . '/../_bootstrap.php';
tt_require_method('POST');
$in = tt_input();
$token = trim($in['token'] ?? '');
$email = strtolower(tt_str($in['email'] ?? '', 255));
$password = (string)($in['password'] ?? '');
if ($token === '' || $email === '' || $password === '') tt_fail('invalid_input', 'Token, email, and new password are required.', 422);
if (strlen($password) < 6) tt_fail('weak_password', 'Password must be at least 6 characters.', 422);

$db = tt_db();
$stmt = $db->prepare('SELECT id, email, expires_at FROM password_reset_tokens WHERE token = ? AND email = ? AND used = 0 AND expires_at > NOW() LIMIT 1');
$stmt->execute([$token, $email]);
$row = $stmt->fetch();
if (!$row) tt_fail('invalid_token', 'This reset link is invalid or has expired.', 422);

// Update password
$db->prepare('UPDATE accounts SET password_hash = ? WHERE email = ?')
   ->execute([password_hash($password, PASSWORD_DEFAULT), $email]);

// Mark token as used
$db->prepare('UPDATE password_reset_tokens SET used = 1 WHERE id = ?')->execute([$row['id']]);

// Invalidate all other tokens for this email
$db->prepare('UPDATE password_reset_tokens SET used = 1 WHERE email = ? AND id != ?')->execute([$email, $row['id']]);

tt_ok(['reset' => true]);
