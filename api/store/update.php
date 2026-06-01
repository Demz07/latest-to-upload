<?php
require __DIR__ . '/../_bootstrap.php';
tt_require_method('POST');
$u = tt_require_auth();
$in = tt_input();

$fields = [
    'store_name'     => fn($v) => tt_str($v, 255),
    'store_address'  => fn($v) => tt_str($v, 500),
    'store_phone'    => fn($v) => tt_str($v, 40),
    'tagline'        => fn($v) => tt_str($v, 255),
    'platform_name'  => fn($v) => tt_str($v, 80),
    'platform_logo_url' => fn($v) => tt_str($v, 500),
    'platform_tagline'  => fn($v) => tt_str($v, 160),
    'logo_url'       => fn($v) => tt_str($v, 500),
    'theme_primary'  => fn($v) => tt_str($v, 9),
    'theme_accent'   => fn($v) => tt_str($v, 9),
    'theme_bg'       => fn($v) => tt_str($v, 9),
    'theme_style'    => fn($v) => in_array((string)$v, ['clean','neomorphism','minimalist'], true) ? (string)$v : 'clean',
    'font_family'    => fn($v) => tt_str($v, 80),
    'font_size_base' => fn($v) => max(12, min(20, (int)$v)),
    'login_button_color' => fn($v) => tt_str($v, 9),
    'login_button_hover_color' => fn($v) => tt_str($v, 9),
    'login_hero_bg_color' => fn($v) => tt_str($v, 9),
    'login_hero_image_url' => fn($v) => tt_str($v, 255),
    'login_hero_image_blur' => fn($v) => max(0, min(30, (int)$v)),
    'login_hero_image_scale' => fn($v) => max(1, min(2, (float)$v)),
    'login_hero_headline' => fn($v) => tt_str($v, 180),
    'login_hero_accent' => fn($v) => tt_str($v, 80),
    'login_hero_subtitle' => fn($v) => tt_str($v, 400),
    'login_hero_feature_1' => fn($v) => tt_str($v, 255),
    'login_hero_feature_2' => fn($v) => tt_str($v, 255),
    'login_hero_feature_3' => fn($v) => tt_str($v, 255),
    'login_hero_feature_4' => fn($v) => tt_str($v, 255),
    'btn_hover_color' => fn($v) => tt_str($v, 9),
    'btn_glow' => fn($v) => (int)!!$v,
    'btn_glow_color' => fn($v) => tt_str($v, 9),
    'loading_text' => fn($v) => tt_str($v, 120),
    'loading_subtext' => fn($v) => tt_str($v, 180),
    'loading_logo_url' => fn($v) => tt_str($v, 255),
    'loading_bg_color' => fn($v) => tt_str($v, 9),
    'loading_accent_color' => fn($v) => tt_str($v, 9),
    'vat_enabled'    => fn($v) => (int)!!$v,
    'vat_rate'       => fn($v) => max(0, min(1, (float)$v)),
    'currency'       => fn($v) => tt_str($v, 8),
    'receipt_footer' => fn($v) => tt_str($v, 255),
    'kiosk_url'      => fn($v) => tt_str($v, 500),
    'is_open'              => fn($v) => (int)!!$v,
    'order_type_enabled'   => fn($v) => (int)!!$v,
    'order_type_label_1'   => fn($v) => tt_str($v, 60),
    'order_type_label_2'   => fn($v) => tt_str($v, 60),
    'status_config'        => fn($v) => is_string($v) ? $v : json_encode($v),
];

$set = [];
$args = [];
foreach ($fields as $col => $caster) {
    if (array_key_exists($col, $in)) {
        $set[]  = "`$col` = ?";
        $args[] = $caster($in[$col]);
    }
}
if (!$set) tt_fail('invalid_input', 'No fields to update.', 422);

$args[] = $u['store_id'];
$sql = 'UPDATE stores SET ' . implode(', ', $set) . ' WHERE id = ?';
tt_db()->prepare($sql)->execute($args);

$row = tt_db()->prepare('SELECT * FROM stores WHERE id = ?');
$row->execute([$u['store_id']]);
tt_ok($row->fetch());
