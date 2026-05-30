<?php
require __DIR__ . '/../_bootstrap.php';
tt_require_method('POST');
$in = tt_input();
$business = tt_str($in['business_name'] ?? '', 255);
$name = tt_str($in['full_name'] ?? '', 255);
$email = strtolower(tt_str($in['email'] ?? '', 255));
$password = (string)($in['password'] ?? '');
if ($business === '' || $name === '' || $email === '' || $password === '') tt_fail('invalid_input', 'Business name, owner name, email, and password are required.', 422);
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) tt_fail('invalid_email', 'Enter a valid email address.', 422);
if (strlen($password) < 8) tt_fail('weak_password', 'Password must be at least 8 characters.', 422);
$db = tt_db();
$q = $db->prepare('SELECT id FROM accounts WHERE email = ? LIMIT 1'); $q->execute([$email]);
if ($q->fetch()) tt_fail('email_exists', 'That email is already registered. Sign in first, then create another business.', 409);
function tt_slugify_register(string $s): string { $s = strtolower(trim($s)); $s = preg_replace('/[^a-z0-9]+/i','-',$s); return trim($s,'-') ?: 'store'; }
$base=tt_slugify_register($business); $slug=$base; $i=2; while(true){$x=$db->prepare('SELECT id FROM stores WHERE store_slug=?');$x->execute([$slug]); if(!$x->fetch()) break; $slug=$base.'-'.$i++;}
$db->beginTransaction();
try {
  $acc=$db->prepare('INSERT INTO accounts (email,password_hash,full_name) VALUES (?,?,?)');
  $acc->execute([$email,password_hash($password,PASSWORD_DEFAULT),$name]);
  $aid=(int)$db->lastInsertId();
  $st=$db->prepare("INSERT INTO stores (store_slug, store_name, tagline, platform_name, platform_tagline, theme_primary, theme_accent, theme_bg, theme_style, font_family, font_size_base, login_hero_headline, login_hero_accent, login_hero_subtitle, login_hero_feature_1, login_hero_feature_2, login_hero_feature_3, login_hero_feature_4, btn_hover_color, btn_glow_color, receipt_footer, is_open) VALUES (?, ?, 'Fresh orders, faster service', 'TapTapos', 'Self-service kiosk system', '#C53030', '#F59E0B', '#FAFAF7', 'clean', 'Inter', 14, 'Pre-order, pay, and pick up —', 'tapos.', 'Self-service ordering for local food and beverage businesses.', '', '', '', '', '#9B2222', '#C53030', 'Salamat po! Come again.', 1)");
  $st->execute([$slug,$business]); $sid=(int)$db->lastInsertId();
  $db->prepare("INSERT INTO account_stores (account_id, store_id, role) VALUES (?, ?, 'owner')")->execute([$aid,$sid]);
  $cat=$db->prepare('INSERT INTO categories (store_id, name, emoji, sort_order) VALUES (?, ?, ?, ?)'); foreach([['Meals','🍽️',1],['Drinks','🥤',2],['Snacks','🍟',3]] as $c) $cat->execute([$sid,$c[0],$c[1],$c[2]]);
  $pay=$db->prepare('INSERT INTO payment_methods (store_id, kind, display_name, is_active, sort_order) VALUES (?, "custom", ?, 1, ?)'); foreach([['Cash / Pay at Counter',1],['QR Payment',2]] as $p) $pay->execute([$sid,$p[0],$p[1]]);
  $db->commit(); session_regenerate_id(true); $_SESSION['account_id']=$aid; $_SESSION['user_id']=$aid; $_SESSION['store_id']=$sid;
  tt_ok(['id'=>$aid,'store_id'=>$sid,'store_slug'=>$slug,'email'=>$email,'full_name'=>$name]);
} catch(Throwable $e){ $db->rollBack(); throw $e; }
