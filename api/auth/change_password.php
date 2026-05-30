<?php
require __DIR__ . '/../_bootstrap.php';
tt_require_method('POST');
$u = tt_require_auth();
$in = tt_input();
$current = (string)($in['current_password'] ?? '');
$new     = (string)($in['new_password'] ?? '');
if (strlen($new) < 6) tt_fail('weak_password', 'New password must be at least 6 characters.', 422);
$row = tt_db()->prepare('SELECT password_hash FROM accounts WHERE id = ?');
$row->execute([$u['id']]);
$hash = $row->fetchColumn();
if (!password_verify($current, $hash)) tt_fail('invalid_credentials', 'Current password is incorrect.', 401);
tt_db()->prepare('UPDATE accounts SET password_hash = ? WHERE id = ?')
       ->execute([password_hash($new, PASSWORD_DEFAULT), $u['id']]);
tt_ok(['changed' => true]);
