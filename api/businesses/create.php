<?php
require __DIR__ . '/../_bootstrap.php';
tt_require_method('POST');
if (empty($_SESSION['account_id'])) tt_fail('unauthorized', 'Please sign in.', 401);
$in = tt_input();
$name = tt_str($in['business_name'] ?? '', 255);
if ($name === '') tt_fail('invalid_input', 'Business name is required.', 422);
function tt_slugify_business(string $s): string {
    $s = strtolower(trim($s));
    $s = preg_replace('/[^a-z0-9]+/i', '-', $s);
    return trim($s, '-') ?: 'store';
}
$db = tt_db();
$base = tt_slugify_business($name); $slug = $base; $i = 2;
while (true) { $q=$db->prepare('SELECT id FROM stores WHERE store_slug=?'); $q->execute([$slug]); if(!$q->fetch()) break; $slug=$base.'-'.$i++; }
$db->beginTransaction();
try {
  $st = $db->prepare("INSERT INTO stores (store_slug, store_name, tagline, platform_name, platform_tagline, theme_primary, theme_accent, theme_bg, theme_style, font_family, font_size_base, login_hero_headline, login_hero_accent, login_hero_subtitle, login_hero_feature_1, login_hero_feature_2, login_hero_feature_3, login_hero_feature_4, btn_hover_color, btn_glow_color, receipt_footer, is_open) VALUES (?, ?, 'Fresh orders, faster service', 'TapTapos', 'Self-service kiosk system', '#C53030', '#F59E0B', '#FAFAF7', 'clean', 'Inter', 14, 'Pre-order, pay, and pick up —', 'tapos.', 'Self-service ordering for local food and beverage businesses.', '', '', '', '', '#9B2222', '#C53030', 'Salamat po! Come again.', 1)");
  $st->execute([$slug, $name]);
  $sid = (int)$db->lastInsertId();
  $link = $db->prepare("INSERT INTO account_stores (account_id, store_id, role) VALUES (?, ?, 'owner')");
  $link->execute([$_SESSION['account_id'], $sid]);
  $cat = $db->prepare('INSERT INTO categories (store_id, name, emoji, sort_order) VALUES (?, ?, ?, ?)');
  foreach ([['Meals','🍽️',1], ['Drinks','🥤',2], ['Snacks','🍟',3]] as $c) $cat->execute([$sid,$c[0],$c[1],$c[2]]);
  $pay = $db->prepare('INSERT INTO payment_methods (store_id, kind, display_name, is_active, sort_order) VALUES (?, "custom", ?, 1, ?)');
  foreach ([['Cash / Pay at Counter',1], ['QR Payment',2]] as $p) $pay->execute([$sid,$p[0],$p[1]]);
  $_SESSION['store_id'] = $sid;
  $db->commit();
  tt_ok(['store_id'=>$sid,'store_slug'=>$slug,'store_name'=>$name]);
} catch(Throwable $e) { $db->rollBack(); throw $e; }
