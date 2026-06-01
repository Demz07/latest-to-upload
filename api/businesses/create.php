<?php
require __DIR__ . '/../_bootstrap.php';
tt_require_method('POST');
if (empty($_SESSION['account_id'])) tt_fail('unauthorized', 'Please sign in.', 401);
$in = tt_input();
$name = tt_str($in['business_name'] ?? '', 255);
if ($name === '') tt_fail('invalid_input', 'Business name is required.', 422);

$template = $in['template'] ?? 'fnb';
$TEMPLATES = [
  'fnb' => [
    'tagline' => 'Simple ordering for your business',
    'receipt_footer' => 'Thank you! Come again.',
    'status_config' => json_encode([
      'flow' => ['pending','paid','preparing','ready','completed'],
      'labels' => ['pending'=>'Pending','paid'=>'Paid','preparing'=>'Preparing','ready'=>'Ready','completed'=>'Completed','cancelled'=>'Cancelled'],
      'btn_labels' => ['paid'=>'Mark Paid','preparing'=>'Start Preparing','ready'=>'Mark Ready','completed'=>'Mark Completed'],
      'msgs' => ['pending'=>'Please complete payment to start preparation.','paid'=>'Payment received. Your order will be processed shortly.','preparing'=>'We are processing your order. Hang tight!','ready'=>'Your order is ready!','completed'=>'Order completed. Thank you — come again!','cancelled'=>'This order was cancelled.']
    ]),
    'categories' => [['General','📦',1], ['Featured','⭐',2]]
  ],
  'spa' => [
    'tagline' => 'Book your appointment in seconds',
    'receipt_footer' => 'Thank you for your visit!',
    'status_config' => json_encode([
      'flow' => ['pending','paid','completed'],
      'labels' => ['pending'=>'Pending','paid'=>'Paid','completed'=>'Completed','cancelled'=>'Cancelled'],
      'btn_labels' => ['paid'=>'Mark Paid','completed'=>'Mark Completed'],
      'msgs' => ['pending'=>'Please complete payment to confirm your appointment.','paid'=>'Payment received. Your appointment is confirmed.','completed'=>'Service completed. Thank you!','cancelled'=>'This appointment was cancelled.']
    ]),
    'categories' => [['Services','💆',1], ['Packages','✨',2]]
  ],
  'retail' => [
    'tagline' => 'Quick checkout for your store',
    'receipt_footer' => 'Thank you for shopping with us!',
    'status_config' => json_encode([
      'flow' => ['pending','paid','ready','completed'],
      'labels' => ['pending'=>'Pending','paid'=>'Paid','ready'=>'For Pickup','completed'=>'Completed','cancelled'=>'Cancelled'],
      'btn_labels' => ['paid'=>'Mark Paid','ready'=>'Mark Ready','completed'=>'Mark Completed'],
      'msgs' => ['pending'=>'Please complete payment to process your order.','paid'=>'Payment received. We are preparing your items.','ready'=>'Your order is ready for pickup!','completed'=>'Order completed. Thank you!','cancelled'=>'This order was cancelled.']
    ]),
    'categories' => [['General','📦',1], ['Featured','⭐',2]]
  ],
  'service' => [
    'tagline' => 'Streamline your service workflow',
    'receipt_footer' => 'Thank you for your business!',
    'status_config' => json_encode([
      'flow' => ['pending','paid','preparing','ready','completed'],
      'labels' => ['pending'=>'Pending','paid'=>'Paid','preparing'=>'In Progress','ready'=>'For Pickup','completed'=>'Completed','cancelled'=>'Cancelled'],
      'btn_labels' => ['paid'=>'Mark Paid','preparing'=>'Start Work','ready'=>'Mark Ready','completed'=>'Mark Completed'],
      'msgs' => ['pending'=>'Please complete payment to start service.','paid'=>'Payment received. Work is in progress.','preparing'=>'We are working on your service.','ready'=>'Your service is complete — ready for pickup!','completed'=>'Service completed. Thank you!','cancelled'=>'This service was cancelled.']
    ]),
    'categories' => [['Services','🔧',1], ['Products','📦',2]]
  ],
  'parcel' => [
    'tagline' => 'Fast and efficient delivery',
    'receipt_footer' => 'Thank you for your order!',
    'status_config' => json_encode([
      'flow' => ['pending','paid','ready','completed'],
      'labels' => ['pending'=>'Pending','paid'=>'Paid','ready'=>'For Delivery','completed'=>'Completed','cancelled'=>'Cancelled'],
      'btn_labels' => ['paid'=>'Mark Paid','ready'=>'Mark Ready','completed'=>'Mark Completed'],
      'msgs' => ['pending'=>'Please complete payment to process.','paid'=>'Payment received. Preparing for delivery.','ready'=>'Out for delivery!','completed'=>'Delivered. Thank you!','cancelled'=>'This order was cancelled.']
    ]),
    'categories' => [['General','📦',1], ['Featured','⭐',2]]
  ]
];
if (!isset($TEMPLATES[$template])) $template = 'fnb';
$tpl = $TEMPLATES[$template];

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
  $st = $db->prepare("INSERT INTO stores (store_slug, store_name, tagline, platform_name, platform_tagline, theme_primary, theme_accent, theme_bg, theme_style, font_family, font_size_base, login_hero_headline, login_hero_accent, login_hero_subtitle, login_hero_feature_1, login_hero_feature_2, login_hero_feature_3, login_hero_feature_4, btn_hover_color, btn_glow_color, receipt_footer, status_config, is_open) VALUES (?, ?, ?, 'TapTapos', 'Self-service made simple', '#C53030', '#F59E0B', '#FAFAF7', 'clean', 'Inter', 14, 'Order, pay, and go —', 'tapos.', 'Self-service ordering for your business.', '', '', '', '', '#9B2222', '#C53030', ?, ?, 1)");
  $st->execute([$slug, $name, $tpl['tagline'], $tpl['receipt_footer'], $tpl['status_config']]);
  $sid = (int)$db->lastInsertId();
  $link = $db->prepare("INSERT INTO account_stores (account_id, store_id, role) VALUES (?, ?, 'owner')");
  $link->execute([$_SESSION['account_id'], $sid]);
  $cat = $db->prepare('INSERT INTO categories (store_id, name, emoji, sort_order) VALUES (?, ?, ?, ?)');
  foreach ($tpl['categories'] as $c) $cat->execute([$sid,$c[0],$c[1],$c[2]]);
  $pay = $db->prepare('INSERT INTO payment_methods (store_id, kind, display_name, is_active, sort_order) VALUES (?, "custom", ?, 1, ?)');
  foreach ([['Cash / Pay at Counter',1], ['QR Payment',2]] as $p) $pay->execute([$sid,$p[0],$p[1]]);
  $_SESSION['store_id'] = $sid;
  $db->commit();
  tt_ok(['store_id'=>$sid,'store_slug'=>$slug,'store_name'=>$name]);
} catch(Throwable $e) { $db->rollBack(); throw $e; }
