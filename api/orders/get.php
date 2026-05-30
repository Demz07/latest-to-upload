<?php
// Public read by order_no — used by BYOD customers tracking their order.
require __DIR__ . '/../_bootstrap.php';
$order_no = tt_str($_GET['order_no'] ?? '', 20);
$sid      = (int)($_GET['store_id']  ?? tt_store_id());
if ($order_no === '') tt_fail('invalid_input', 'order_no required.', 422);

$db = tt_db();
$st = $db->prepare('SELECT * FROM orders WHERE store_id = ? AND order_no = ? LIMIT 1');
$st->execute([$sid, $order_no]);
$o = $st->fetch();
if (!$o) {
  // Fallback: try lookup without store_id (for public status page manual search)
  $st = $db->prepare('SELECT * FROM orders WHERE order_no = ? LIMIT 1');
  $st->execute([$order_no]);
  $o = $st->fetch();
}
if (!$o) tt_fail('not_found', 'Order not found.', 404);

$it = $db->prepare('SELECT * FROM order_items WHERE order_id = ? ORDER BY id');
$it->execute([$o['id']]);
$o['items'] = $it->fetchAll();
tt_ok($o);
