<?php
require __DIR__ . '/../_bootstrap.php';
tt_require_method('POST');
$u = tt_require_auth();

$in = tt_input();
$endpoint  = tt_str($in['endpoint'] ?? '', 500);
$auth_key  = tt_str($in['auth_key'] ?? '', 255);
$p256dh    = tt_str($in['p256dh_key'] ?? '', 255);

if (!$endpoint || !$auth_key || !$p256dh) {
    tt_fail('invalid_subscription', 'Missing endpoint, auth_key, or p256dh_key.', 422);
}

$store_id = (int)$_SESSION['store_id'];
$account_id = (int)$u['account_id'];

$db = tt_db();
$stmt = $db->prepare('INSERT INTO push_subscriptions (store_id, account_id, endpoint, auth_key, p256dh_key)
    VALUES (?, ?, ?, ?, ?)
    ON DUPLICATE KEY UPDATE auth_key = VALUES(auth_key), p256dh_key = VALUES(p256dh_key)');
$stmt->execute([$store_id, $account_id, $endpoint, $auth_key, $p256dh]);

tt_ok(['saved' => true]);
