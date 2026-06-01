<?php
/**
 * Create order — called by the customer kiosk (no auth required).
 * Payload:
 *   {
 *     "store_id": 1,
 *     "channel": "kiosk" | "byod",
 *     "customer_name": "Juan",
 *     "customer_phone": "+63...",
 *     "dine_option": "dine_in" | "take_out",
 *     "notes": "...",
 *     "payment_kind": "cash"|"gcash"|"maya"|"bank"|"other",
 *     "payment_ref": "GC-xxxx",  // user-typed reference / receipt number
 *     "items": [
 *        { "product_id": 1, "variants_text": "Medium, Hot", "quantity": 2, "unit_price": 105 }
 *     ]
 *   }
 */
require __DIR__ . '/../_bootstrap.php';
tt_require_method('POST');

$in = tt_input();
$store_id = (int)($in['store_id'] ?? tt_store_id());

$channel_in = (string)($in['channel'] ?? 'kiosk');
$channel    = in_array($channel_in, ['kiosk','byod'], true) ? $channel_in : 'kiosk';
$device_key = tt_str($in['device_key'] ?? '', 80);

$customer_name  = tt_str($in['customer_name']  ?? '', 120);
if ($customer_name === '') $customer_name = 'Guest';
$customer_phone = tt_str($in['customer_phone'] ?? '', 40);

// Only process dine_option if the store has order types enabled
$storeConfig = tt_db()->prepare('SELECT order_type_enabled, order_type_label_1, order_type_label_2 FROM stores WHERE id = ?');
$storeConfig->execute([$store_id]);
$sc = $storeConfig->fetch();
$orderTypeEnabled = $sc && (int)$sc['order_type_enabled'] === 1;
$dine_option = null;
if ($orderTypeEnabled) {
    $dine_in_raw = (string)($in['dine_option'] ?? 'dine_in');
    $dine_option = in_array($dine_in_raw, ['dine_in','take_out'], true) ? $dine_in_raw : 'dine_in';
}

$notes        = tt_str($in['notes'] ?? '', 500);
$payment_kind  = tt_str($in['payment_kind'] ?? 'custom', 40);
$payment_label = tt_str($in['payment_label'] ?? '', 100);
$payment_ref   = tt_str($in['payment_ref'] ?? '', 120);
$items        = (array)($in['items'] ?? []);

if (!$items) tt_fail('empty_cart', 'Order has no items.', 422);

$db = tt_db();
$db->beginTransaction();

try {
    // Load store for VAT
    $st = $db->prepare('SELECT vat_enabled, vat_rate FROM stores WHERE id = ? FOR UPDATE');
    $st->execute([$store_id]);
    $store = $st->fetch();
    if (!$store) throw new RuntimeException('Store not found.');

    // Compute totals server-side (never trust client prices) — re-fetch product price
    $subtotal = 0.0;
    $lines = [];
    foreach ($items as $it) {
        $pid    = (int)($it['product_id'] ?? 0);
        $qty    = max(1, (int)($it['quantity'] ?? 1));
        $vtext  = tt_str($it['variants_text'] ?? '', 500);
        $vprice = (float)($it['variant_price'] ?? 0);

        if (!$pid) throw new RuntimeException('Item missing product_id.');
        $pst = $db->prepare('SELECT id, name, price, stock, track_stock, is_available FROM products WHERE id = ? AND store_id = ? FOR UPDATE');
        $pst->execute([$pid, $store_id]);
        $p = $pst->fetch();
        if (!$p || !$p['is_available']) throw new RuntimeException("Product unavailable: $pid");
        if ($p['track_stock'] && $p['stock'] < $qty) {
            throw new RuntimeException("Not enough stock for {$p['name']} (have {$p['stock']}, need $qty).");
        }
        $unit = $vprice > 0 ? $vprice : (float)$p['price'];
        $line = round($unit * $qty, 2);
        $subtotal += $line;
        $lines[] = [
            'product_id'    => $pid,
            'name_snapshot' => $p['name'],
            'variants_text' => $vtext,
            'unit_price'    => $unit,
            'quantity'      => $qty,
            'line_total'    => $line,
        ];
    }

    $vat = 0.0;
    if ((int)$store['vat_enabled'] === 1) {
        $vat = round($subtotal * (float)$store['vat_rate'], 2);
    }
    $total = round($subtotal + $vat, 2);

    // Order number: per store, per day, monotonic. Format: YYMMDD-#### e.g. 260526-0001
    $day = date('Y-m-d');
    $oc = $db->prepare('INSERT INTO order_counter (store_id, business_day, last_no) VALUES (?,?,1)
                         ON DUPLICATE KEY UPDATE last_no = last_no + 1');
    $oc->execute([$store_id, $day]);
    $ns = $db->prepare('SELECT last_no FROM order_counter WHERE store_id = ? AND business_day = ?');
    $ns->execute([$store_id, $day]);
    $n  = (int)$ns->fetchColumn();
    $order_no = date('ymd') . '-' . str_pad((string)$n, 4, '0', STR_PAD_LEFT);

    $status = ($payment_kind === 'cash') ? 'pending' : 'pending'; // staff confirms after seeing proof

    $ins = $db->prepare('INSERT INTO orders
        (store_id, order_no, channel, device_key, customer_name, customer_phone, dine_option, notes,
         subtotal, vat, total, payment_kind, payment_label, payment_ref, status, paid_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    $paid_at = ($payment_kind === 'cash') ? null : date('Y-m-d H:i:s');
    $ins->execute([$store_id, $order_no, $channel, $device_key ?: null, $customer_name, $customer_phone, $dine_option ?: null, $notes,
                   tt_decimal($subtotal), tt_decimal($vat), tt_decimal($total),
                   $payment_kind, $payment_label, $payment_ref, $status, $paid_at]);
    $order_id = (int)$db->lastInsertId();

    $li = $db->prepare('INSERT INTO order_items (order_id, product_id, name_snapshot, variants_text, unit_price, quantity, line_total)
                        VALUES (?,?,?,?,?,?,?)');
    foreach ($lines as $L) {
        $li->execute([$order_id, $L['product_id'], $L['name_snapshot'], $L['variants_text'],
                      tt_decimal($L['unit_price']), $L['quantity'], tt_decimal($L['line_total'])]);
        // Decrement stock for tracked products
        $db->prepare('UPDATE products SET stock = GREATEST(0, stock - ?) WHERE id = ? AND track_stock = 1')
           ->execute([$L['quantity'], $L['product_id']]);
    }

    $db->commit();

    // Return the freshly created order
    $od = $db->prepare('SELECT * FROM orders WHERE id = ?');
    $od->execute([$order_id]);
    $order = $od->fetch();
    $items_st = $db->prepare('SELECT * FROM order_items WHERE order_id = ?');
    $items_st->execute([$order_id]);
    $order['items'] = $items_st->fetchAll();

    // Send push notification to admin(s)
    require_once __DIR__ . '/../push/send.php';
    tt_send_push($store_id,
        'New Order #' . $order_no,
        $customer_name . ' — ' . ucfirst($channel) . ' | ' . number_format($total, 2) . ' PHP',
        ['data' => ['order_id' => $order_id, 'url' => '/admin/orders.html']]
    );

    tt_ok($order);

} catch (Throwable $e) {
    $db->rollBack();
    tt_fail('order_failed', $e->getMessage(), 400);
}
