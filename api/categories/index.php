<?php
require __DIR__ . '/../_bootstrap.php';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    $sid = (int)($_GET['store_id'] ?? tt_store_id());
    $only_active = !empty($_GET['active_only']);
    $sql = 'SELECT * FROM categories WHERE store_id = ?';
    if ($only_active) $sql .= ' AND is_active = 1';
    $sql .= ' ORDER BY sort_order, id';
    $st = tt_db()->prepare($sql);
    $st->execute([$sid]);
    tt_ok($st->fetchAll());
}

$u = tt_require_auth();
$in = tt_input();
$action = $in['action'] ?? 'upsert';

if ($action === 'delete') {
    $id = (int)($in['id'] ?? 0);
    tt_db()->prepare('DELETE FROM categories WHERE id = ? AND store_id = ?')->execute([$id, $u['store_id']]);
    tt_ok(['deleted' => $id]);
}

$id         = (int)($in['id'] ?? 0);
$name       = tt_str($in['name'] ?? '', 100);
$emoji      = tt_str($in['emoji'] ?? '', 16);
$icon_key   = tt_str($in['icon_key'] ?? '', 60);
$image_url  = tt_str($in['image_url'] ?? '', 500);
$sort_order = (int)($in['sort_order'] ?? 0);
$is_active  = (int)!!($in['is_active'] ?? 1);
if ($name === '') tt_fail('invalid_input', 'Category name is required.', 422);

if ($id) {
    tt_db()->prepare('UPDATE categories SET name=?, emoji=?, icon_key=?, image_url=?, sort_order=?, is_active=? WHERE id=? AND store_id=?')
           ->execute([$name, $emoji, $icon_key, $image_url, $sort_order, $is_active, $id, $u['store_id']]);
} else {
    tt_db()->prepare('INSERT INTO categories (store_id, name, emoji, icon_key, image_url, sort_order, is_active) VALUES (?,?,?,?,?,?,?)')
           ->execute([$u['store_id'], $name, $emoji, $icon_key, $image_url, $sort_order, $is_active]);
    $id = (int)tt_db()->lastInsertId();
}
$row = tt_db()->prepare('SELECT * FROM categories WHERE id = ?');
$row->execute([$id]);
tt_ok($row->fetch());
