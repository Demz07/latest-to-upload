<?php
require __DIR__ . '/../_bootstrap.php';
$u = tt_require_auth();

$status = $_GET['status'] ?? '';
$since  = (int)($_GET['since_id'] ?? 0); // for polling: only newer rows
$limit  = max(1, min(200, (int)($_GET['limit'] ?? 50)));
$from   = $_GET['from'] ?? null;
$to     = $_GET['to']   ?? null;

$where = ['store_id = ?'];
$args  = [$u['store_id']];
if ($status) {
    $statuses = explode(',', $status);
    $place = implode(',', array_fill(0, count($statuses), '?'));
    $where[] = "status IN ($place)";
    foreach ($statuses as $s) $args[] = $s;
}
if ($since) { $where[] = 'id > ?'; $args[] = $since; }
if ($from) { $where[] = 'created_at >= ?'; $args[] = $from . ' 00:00:00'; }
if ($to)   { $where[] = 'created_at <= ?'; $args[] = $to   . ' 23:59:59'; }

$sql = 'SELECT * FROM orders WHERE ' . implode(' AND ', $where) . ' ORDER BY id DESC LIMIT ' . $limit;
$st = tt_db()->prepare($sql);
$st->execute($args);
$orders = $st->fetchAll();

if ($orders) {
    $ids = array_column($orders, 'id');
    $place = implode(',', array_fill(0, count($ids), '?'));
    $items = tt_db()->prepare("SELECT * FROM order_items WHERE order_id IN ($place) ORDER BY id");
    $items->execute($ids);
    $byOrder = [];
    foreach ($items->fetchAll() as $it) $byOrder[$it['order_id']][] = $it;
    foreach ($orders as &$o) $o['items'] = $byOrder[$o['id']] ?? [];
}

tt_ok($orders);
