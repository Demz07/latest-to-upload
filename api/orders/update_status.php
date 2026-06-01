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
$order = $r->fetch();

$cfg = [];
try {
    $sc = tt_db()->prepare('SELECT status_config FROM stores WHERE id = ?');
    $sc->execute([$u['store_id']]);
    $raw = $sc->fetchColumn();
    if ($raw) $cfg = json_decode($raw, true) ?: [];
} catch (Throwable $e) {}
$labels = $cfg['labels'] ?? [];
$status_label = $labels[$status] ?? ucfirst($status);

require_once __DIR__ . '/../push/send.php';
$store_id = (int)$u['store_id'];
$title = 'Order #' . $order['order_no'] . ' — ' . $status_label;
$body = ($order['customer_name'] ?: 'Guest') . ' | ₱' . number_format($order['total'], 2);
tt_send_push($store_id, $title, $body, [
  'data' => ['order_id' => $id, 'url' => '/admin/orders.html'],
  'tag' => 'tt-order-' . $id,
  'requireInteraction' => false,
]);

tt_ok($order);
