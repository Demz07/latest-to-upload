<?php
require __DIR__ . '/../_bootstrap.php';
tt_require_method('POST');

if (empty($_SESSION['account_id'])) {
    tt_fail('unauthorized', 'Please sign in.', 401);
}

$in = tt_input();
$store_id = (int)($in['store_id'] ?? 0);

if ($store_id === 0) {
    tt_fail('invalid_input', 'Store ID is required.', 422);
}

$db = tt_db();

// Verify the user owns this store and is the owner (not just staff)
$check = $db->prepare('SELECT role FROM account_stores WHERE account_id = ? AND store_id = ? LIMIT 1');
$check->execute([$_SESSION['account_id'], $store_id]);
$link = $check->fetch();

if (!$link) {
    tt_fail('not_found', 'Business not found.', 404);
}

if ($link['role'] !== 'owner') {
    tt_fail('forbidden', 'Only the business owner can delete it.', 403);
}

// Check if this store is the user's active store — if so, clear it
if (($_SESSION['store_id'] ?? 0) === $store_id) {
    unset($_SESSION['store_id']);
}

// Delete the store — cascades via FK to all related tables
$del = $db->prepare('DELETE FROM stores WHERE id = ?');
$del->execute([$store_id]);

tt_ok(['deleted' => true]);