<?php
require __DIR__ . '/../_bootstrap.php';
tt_require_method('POST');
if (empty($_SESSION['account_id'])) tt_fail('unauthorized', 'Please sign in.', 401);
$in = tt_input();
$store_id = (int)($in['store_id'] ?? 0);
$st = tt_db()->prepare('SELECT role FROM account_stores WHERE account_id = ? AND store_id = ? LIMIT 1');
$st->execute([$_SESSION['account_id'], $store_id]);
$link = $st->fetch();
if (!$link) tt_fail('not_allowed', 'Business not found for this account.', 403);
$_SESSION['store_id'] = $store_id;
tt_ok(['store_id' => $store_id, 'role' => $link['role']]);
