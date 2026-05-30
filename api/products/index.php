<?php
require __DIR__ . '/../_bootstrap.php';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    $sid = (int)($_GET['store_id'] ?? tt_store_id());
    $available_only = !empty($_GET['available_only']);
    $sql = 'SELECT p.*, c.name AS category_name, c.emoji AS category_emoji, c.icon_key AS category_icon_key, c.image_url AS category_image_url
            FROM products p
            LEFT JOIN categories c ON c.id = p.category_id
            WHERE p.store_id = ?';
    if ($available_only) $sql .= ' AND p.is_available = 1';
    $sql .= ' ORDER BY p.sort_order, p.id';
    $st = tt_db()->prepare($sql);
    $st->execute([$sid]);
    $products = $st->fetchAll();
    // Attach variants
    if ($products) {
        $ids = array_column($products, 'id');
        $place = implode(',', array_fill(0, count($ids), '?'));
        $vst = tt_db()->prepare("SELECT * FROM product_variants WHERE product_id IN ($place) ORDER BY group_label, sort_order, id");
        $vst->execute($ids);
        $variants = $vst->fetchAll();
        $byProd = [];
        foreach ($variants as $v) $byProd[$v['product_id']][] = $v;
        foreach ($products as &$p) $p['variants'] = $byProd[$p['id']] ?? [];
        // Attach addons
        $ast = tt_db()->prepare("SELECT * FROM product_addons WHERE product_id IN ($place) ORDER BY sort_order, id");
        $ast->execute($ids);
        $addons = $ast->fetchAll();
        $byProdA = [];
        foreach ($addons as $a) $byProdA[$a['product_id']][] = $a;
        foreach ($products as &$p) $p['addons'] = $byProdA[$p['id']] ?? [];
    }
    tt_ok($products);
}

$u = tt_require_auth();
$in = tt_input();
$action = $in['action'] ?? 'upsert';

if ($action === 'delete') {
    $id = (int)($in['id'] ?? 0);
    tt_db()->prepare('DELETE FROM products WHERE id = ? AND store_id = ?')->execute([$id, $u['store_id']]);
    tt_ok(['deleted' => $id]);
}

function tt_ids_from_input(array $in): array {
    $ids = $in['ids'] ?? [];
    if (!is_array($ids)) $ids = [];
    $ids = array_values(array_unique(array_filter(array_map('intval', $ids), fn($id) => $id > 0)));
    if (!$ids) tt_fail('invalid_input', 'Select at least one product.', 422);
    return $ids;
}

if ($action === 'bulk_delete') {
    $ids = tt_ids_from_input($in);
    $place = implode(',', array_fill(0, count($ids), '?'));
    tt_db()->prepare("DELETE FROM products WHERE store_id = ? AND id IN ($place)")
           ->execute(array_merge([$u['store_id']], $ids));
    tt_ok(['deleted' => count($ids)]);
}

if ($action === 'bulk_set_available') {
    $ids = tt_ids_from_input($in);
    $is_available = (int)!!($in['is_available'] ?? 0);
    $place = implode(',', array_fill(0, count($ids), '?'));
    tt_db()->prepare("UPDATE products SET is_available = ? WHERE store_id = ? AND id IN ($place)")
           ->execute(array_merge([$is_available, $u['store_id']], $ids));
    tt_ok(['updated' => count($ids), 'is_available' => $is_available]);
}

if ($action === 'bulk_set_category') {
    $ids = tt_ids_from_input($in);
    $category_id = !empty($in['category_id']) ? (int)$in['category_id'] : null;
    $place = implode(',', array_fill(0, count($ids), '?'));
    tt_db()->prepare("UPDATE products SET category_id = ? WHERE store_id = ? AND id IN ($place)")
           ->execute(array_merge([$category_id, $u['store_id']], $ids));
    tt_ok(['updated' => count($ids), 'category_id' => $category_id]);
}

if ($action === 'set_stock') {
    $id    = (int)($in['id'] ?? 0);
    $stock = (int)($in['stock'] ?? 0);
    tt_db()->prepare('UPDATE products SET stock = ? WHERE id = ? AND store_id = ?')
           ->execute([$stock, $id, $u['store_id']]);
    tt_ok(['id' => $id, 'stock' => $stock]);
}

if ($action === 'toggle_available') {
    $id = (int)($in['id'] ?? 0);
    tt_db()->prepare('UPDATE products SET is_available = 1 - is_available WHERE id = ? AND store_id = ?')
           ->execute([$id, $u['store_id']]);
    $r = tt_db()->prepare('SELECT id, is_available FROM products WHERE id = ?');
    $r->execute([$id]);
    tt_ok($r->fetch());
}

// upsert
$id           = (int)($in['id'] ?? 0);
$category_id  = !empty($in['category_id']) ? (int)$in['category_id'] : null;
$name         = tt_str($in['name'] ?? '', 200);
$description  = tt_str($in['description'] ?? '', 500);
$price        = tt_decimal($in['price'] ?? 0);
$image_url    = tt_str($in['image_url'] ?? '', 500);
$stock        = (int)($in['stock'] ?? 0);
$stock_alert  = (int)($in['stock_alert'] ?? 5);
$track_stock  = (int)!!($in['track_stock'] ?? 1);
$is_available = (int)!!($in['is_available'] ?? 1);
$sort_order   = (int)($in['sort_order'] ?? 0);
if ($name === '') tt_fail('invalid_input', 'Product name is required.', 422);

if ($id) {
    tt_db()->prepare('UPDATE products SET category_id=?, name=?, description=?, price=?, image_url=?, stock=?, stock_alert=?, track_stock=?, is_available=?, sort_order=? WHERE id=? AND store_id=?')
           ->execute([$category_id, $name, $description, $price, $image_url, $stock, $stock_alert, $track_stock, $is_available, $sort_order, $id, $u['store_id']]);
} else {
    tt_db()->prepare('INSERT INTO products (store_id, category_id, name, description, price, image_url, stock, stock_alert, track_stock, is_available, sort_order) VALUES (?,?,?,?,?,?,?,?,?,?,?)')
           ->execute([$u['store_id'], $category_id, $name, $description, $price, $image_url, $stock, $stock_alert, $track_stock, $is_available, $sort_order]);
    $id = (int)tt_db()->lastInsertId();
}

// Optional: replace variants if provided
if (isset($in['variants']) && is_array($in['variants'])) {
    tt_db()->prepare('DELETE FROM product_variants WHERE product_id = ?')->execute([$id]);
    $ins = tt_db()->prepare('INSERT INTO product_variants (product_id, group_label, option_label, price, is_default, sort_order) VALUES (?,?,?,?,?,?)');
    foreach ($in['variants'] as $i => $v) {
        $ins->execute([
            $id,
            tt_str($v['group_label'] ?? '', 60),
            tt_str($v['option_label'] ?? '', 60),
            tt_decimal($v['price'] ?? 0),
            (int)!!($v['is_default'] ?? 0),
            (int)($v['sort_order'] ?? $i),
        ]);
    }
}

// Optional: replace addons if provided
if (isset($in['addons']) && is_array($in['addons'])) {
    tt_db()->prepare('DELETE FROM product_addons WHERE product_id = ?')->execute([$id]);
    $ins = tt_db()->prepare('INSERT INTO product_addons (product_id, name, price, is_active, sort_order) VALUES (?,?,?,?,?)');
    foreach ($in['addons'] as $i => $a) {
        $ins->execute([
            $id,
            tt_str($a['name'] ?? '', 100),
            tt_decimal($a['price'] ?? 0),
            (int)!!($a['is_active'] ?? 1),
            (int)($a['sort_order'] ?? $i),
        ]);
    }
}

$row = tt_db()->prepare('SELECT * FROM products WHERE id = ?');
$row->execute([$id]);
tt_ok($row->fetch());
