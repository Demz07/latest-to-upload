<?php
require __DIR__ . '/../_bootstrap.php';
$u = tt_require_auth();
$from = $_GET['from'] ?? date('Y-m-d', strtotime('-6 days'));
$to   = $_GET['to']   ?? date('Y-m-d');

$db = tt_db();
$args = [$u['store_id'], $from . ' 00:00:00', $to . ' 23:59:59'];

// KPIs (exclude cancelled)
$kpi = $db->prepare("SELECT
    COUNT(*) AS orders_count,
    COALESCE(SUM(subtotal),0) AS subtotal_sum,
    COALESCE(SUM(vat),0)      AS vat_sum,
    COALESCE(SUM(total),0)    AS total_sum,
    COALESCE(AVG(total),0)    AS avg_ticket
  FROM orders WHERE store_id = ? AND status <> 'cancelled' AND created_at BETWEEN ? AND ?");
$kpi->execute($args);
$k = $kpi->fetch();

// Per day
$pd = $db->prepare("SELECT DATE(created_at) AS day,
    COUNT(*) AS orders_count,
    COALESCE(SUM(total),0) AS total_sum
  FROM orders WHERE store_id = ? AND status <> 'cancelled' AND created_at BETWEEN ? AND ?
  GROUP BY DATE(created_at) ORDER BY day");
$pd->execute($args);
$daily = $pd->fetchAll();

// Top items
$top = $db->prepare("SELECT oi.name_snapshot AS name,
    SUM(oi.quantity) AS qty,
    SUM(oi.line_total) AS revenue
  FROM order_items oi
  JOIN orders o ON o.id = oi.order_id
  WHERE o.store_id = ? AND o.status <> 'cancelled' AND o.created_at BETWEEN ? AND ?
  GROUP BY oi.name_snapshot
  ORDER BY qty DESC LIMIT 10");
$top->execute($args);
$top_items = $top->fetchAll();

// Payment split
$pay = $db->prepare("SELECT payment_kind, COUNT(*) AS orders_count, COALESCE(SUM(total),0) AS total_sum
  FROM orders WHERE store_id = ? AND status <> 'cancelled' AND created_at BETWEEN ? AND ?
  GROUP BY payment_kind");
$pay->execute($args);
$pay_split = $pay->fetchAll();

tt_ok([
    'from' => $from,
    'to'   => $to,
    'kpi'  => $k,
    'daily'      => $daily,
    'top_items'  => $top_items,
    'pay_split'  => $pay_split,
]);
