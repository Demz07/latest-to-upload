<?php
require __DIR__ . '/../_bootstrap.php';
tt_require_method('POST');
$u = tt_require_auth();
$in = tt_input();
$id     = (int)($in['id'] ?? 0);
$status = tt_str($in['status'] ?? '', 20);
$allowed = ['pending','paid','preparing','ready','completed','cancelled'];
if (!$id || !in_array($status, $allowed, true)) tt_fail('invalid_input', 'Bad order or status.', 422);

$set = ['status = ?'];
$args = [$status];
if ($status === 'paid')      { $set[] = 'paid_at = NOW()'; }
if ($status === 'completed') { $set[] = 'completed_at = NOW()'; }
$args[] = $id; $args[] = $u['store_id'];
tt_db()->prepare('UPDATE orders SET ' . implode(', ', $set) . ' WHERE id = ? AND store_id = ?')->execute($args);

$r = tt_db()->prepare('SELECT * FROM orders WHERE id = ?');
$r->execute([$id]);
tt_ok($r->fetch());
