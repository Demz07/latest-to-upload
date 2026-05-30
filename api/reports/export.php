<?php
/**
 * Export endpoints for CSV download.
 * ?type=orders|items|inventory|sales_daily
 * ?from=YYYY-MM-DD&to=YYYY-MM-DD
 */
require __DIR__ . '/../_bootstrap.php';
$u = tt_require_auth();
$type = $_GET['type'] ?? 'orders';
$from = $_GET['from'] ?? date('Y-m-d', strtotime('-30 days'));
$to   = $_GET['to']   ?? date('Y-m-d');
$args = [$u['store_id'], $from . ' 00:00:00', $to . ' 23:59:59'];

$fname = "taptapos_{$type}_{$from}_to_{$to}.csv";

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $fname . '"');
$out = fopen('php://output', 'w');
// UTF-8 BOM so Excel reads emoji correctly
fwrite($out, "\xEF\xBB\xBF");

function w($out, $row) { fputcsv($out, $row); }

if ($type === 'orders') {
    w($out, ['Order No','Date','Channel','Customer','Phone','Dine','Status','Payment','Subtotal','VAT','Total']);
    $st = tt_db()->prepare("SELECT order_no, created_at, channel, customer_name, customer_phone, dine_option, status, payment_kind, subtotal, vat, total
      FROM orders WHERE store_id = ? AND created_at BETWEEN ? AND ? ORDER BY created_at");
    $st->execute($args);
    while ($r = $st->fetch()) w($out, array_values($r));
}
elseif ($type === 'items') {
    w($out, ['Order No','Date','Item','Variants','Qty','Unit Price','Line Total']);
    $st = tt_db()->prepare("SELECT o.order_no, o.created_at, oi.name_snapshot, oi.variants_text, oi.quantity, oi.unit_price, oi.line_total
      FROM order_items oi
      JOIN orders o ON o.id = oi.order_id
      WHERE o.store_id = ? AND o.created_at BETWEEN ? AND ?
      ORDER BY o.created_at, oi.id");
    $st->execute($args);
    while ($r = $st->fetch()) w($out, array_values($r));
}
elseif ($type === 'inventory') {
    w($out, ['Product','Category','Price','Stock','Stock Alert','Available']);
    $st = tt_db()->prepare("SELECT p.name, COALESCE(c.name,''), p.price, p.stock, p.stock_alert, p.is_available
      FROM products p LEFT JOIN categories c ON c.id = p.category_id
      WHERE p.store_id = ? ORDER BY c.sort_order, p.sort_order");
    $st->execute([$u['store_id']]);
    while ($r = $st->fetch()) w($out, array_values($r));
}
elseif ($type === 'sales_daily') {
    w($out, ['Day','Orders','Subtotal','VAT','Total']);
    $st = tt_db()->prepare("SELECT DATE(created_at) AS day, COUNT(*) AS orders_count,
        COALESCE(SUM(subtotal),0), COALESCE(SUM(vat),0), COALESCE(SUM(total),0)
      FROM orders WHERE store_id = ? AND status <> 'cancelled' AND created_at BETWEEN ? AND ?
      GROUP BY DATE(created_at) ORDER BY day");
    $st->execute($args);
    while ($r = $st->fetch()) w($out, array_values($r));
}
else {
    fclose($out);
    tt_fail('unknown_type', 'Unknown export type.', 422);
}
fclose($out);
exit;
