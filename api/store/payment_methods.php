<?php
// GET (list) and POST (upsert/delete one) for payment methods.
require __DIR__ . '/../_bootstrap.php';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    $sid = (int)($_GET['store_id'] ?? tt_store_id());
    $stmt = tt_db()->prepare('SELECT * FROM payment_methods WHERE store_id = ? ORDER BY sort_order, id');
    $stmt->execute([$sid]);
    tt_ok($stmt->fetchAll());
}

$u = tt_require_auth();
$in = tt_input();
$action = $in['action'] ?? 'upsert';

if ($action === 'delete') {
    $id = (int)($in['id'] ?? 0);
    tt_db()->prepare('DELETE FROM payment_methods WHERE id = ? AND store_id = ?')->execute([$id, $u['store_id']]);
    tt_ok(['deleted' => $id]);
}

// upsert
$id           = (int)($in['id'] ?? 0);
$kind         = tt_str($in['kind'] ?? 'custom', 40);
$display_name = tt_str($in['display_name'] ?? ucfirst($kind), 100);
$account_name = tt_str($in['account_name'] ?? '', 255);
$account_no   = tt_str($in['account_no']   ?? '', 100);
$qr_url       = tt_str($in['qr_url']       ?? '', 500);
$instructions = tt_str($in['instructions'] ?? '', 500);
$is_active    = (int)!!($in['is_active']   ?? 1);
$sort_order   = (int)($in['sort_order']    ?? 0);

if ($kind === '') $kind = 'custom';

if ($id) {
    tt_db()->prepare('UPDATE payment_methods SET kind=?, display_name=?, account_name=?, account_no=?, qr_url=?, instructions=?, is_active=?, sort_order=? WHERE id=? AND store_id=?')
           ->execute([$kind, $display_name, $account_name, $account_no, $qr_url, $instructions, $is_active, $sort_order, $id, $u['store_id']]);
} else {
    tt_db()->prepare('INSERT INTO payment_methods (store_id, kind, display_name, account_name, account_no, qr_url, instructions, is_active, sort_order)
                      VALUES (?,?,?,?,?,?,?,?,?)')
           ->execute([$u['store_id'], $kind, $display_name, $account_name, $account_no, $qr_url, $instructions, $is_active, $sort_order]);
    $id = (int)tt_db()->lastInsertId();
}
$row = tt_db()->prepare('SELECT * FROM payment_methods WHERE id = ?');
$row->execute([$id]);
tt_ok($row->fetch());
