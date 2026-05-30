<?php
require __DIR__ . '/../_bootstrap.php';
// Public: anyone (kiosk + admin) can read store branding.
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
if (!empty($_GET['slug'])) {
    $st = tt_db()->prepare('SELECT id FROM stores WHERE store_slug = ?');
    $st->execute([trim($_GET['slug'])]);
    $row = $st->fetch();
    if (!$row) tt_fail('not_found', 'Store not found.', 404);
    $sid = (int)$row['id'];
} else {
    $sid = (int)($_GET['store_id'] ?? tt_store_id());
}
$stmt = tt_db()->prepare('SELECT * FROM stores WHERE id = ?');
$stmt->execute([$sid]);
$store = $stmt->fetch();
if (!$store) tt_fail('not_found', 'Store not found.', 404);
$pm = tt_db()->prepare('SELECT id, kind, display_name, account_name, account_no, qr_url, instructions, is_active, sort_order
                       FROM payment_methods WHERE store_id = ? ORDER BY sort_order, id');
$pm->execute([$sid]);
$store['payment_methods'] = $pm->fetchAll();
tt_ok($store);
