<?php
require __DIR__ . '/../_bootstrap.php';
$device_key = tt_str($_GET['device_key'] ?? '', 80);
$sid = (int)($_GET['store_id'] ?? tt_store_id());
$limit = max(1, min(20, (int)($_GET['limit'] ?? 8)));
if ($device_key === '') tt_fail('invalid_input', 'device_key required.', 422);

$db = tt_db();
$st = $db->prepare("SELECT * FROM orders WHERE store_id = ? AND device_key = ? ORDER BY id DESC LIMIT $limit");
$st->execute([$sid, $device_key]);
$orders = $st->fetchAll();

tt_ok($orders);
