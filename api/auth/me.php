<?php
require __DIR__ . '/../_bootstrap.php';
if (empty($_SESSION['account_id'])) tt_json(['ok' => true, 'data' => null]);
$st = tt_db()->prepare('SELECT id, email, full_name FROM accounts WHERE id = ? LIMIT 1');
$st->execute([$_SESSION['account_id']]);
$a = $st->fetch();
if (!$a) tt_json(['ok' => true, 'data' => null]);
$role = 'owner';
if (!empty($_SESSION['store_id'])) {
  $r = tt_db()->prepare('SELECT role FROM account_stores WHERE account_id = ? AND store_id = ? LIMIT 1');
  $r->execute([$_SESSION['account_id'], $_SESSION['store_id']]);
  $row = $r->fetch();
  $role = $row['role'] ?? 'owner';
}
tt_ok(['id'=>(int)$a['id'], 'account_id'=>(int)$a['id'], 'store_id'=>$_SESSION['store_id'] ?? null, 'email'=>$a['email'], 'full_name'=>$a['full_name'], 'role'=>$role]);
