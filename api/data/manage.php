<?php
require __DIR__ . '/../_bootstrap.php';
tt_require_method('POST');
$u = tt_require_auth();

$action = $_POST['action'] ?? $_GET['action'] ?? '';
$table  = $_POST['table'] ?? '';
$sid    = (int)$u['store_id'];

$hasStoreId = ['categories','products','payment_methods','orders'];
$allowed    = array_merge($hasStoreId, ['stores','order_items']);
if ($table && !in_array($table, $allowed, true)) tt_fail('forbidden', 'Table not allowed.', 403);

$db = tt_db();

if ($action === 'list_tables') {
  $out = [];
  foreach ($allowed as $t) {
    $col = $db->prepare("SHOW COLUMNS FROM `$t`");
    $col->execute();
    $cols = $col->fetchAll(PDO::FETCH_ASSOC);
    $pk = '';
    foreach ($cols as $c) if ($c['Key'] === 'PRI') { $pk = $c['Field']; break; }
    $out[] = ['name' => $t, 'pk' => $pk, 'columns' => $cols];
  }
  tt_ok($out);
}

if ($action === 'get_rows') {
  if (!$table) tt_fail('invalid', 'Table required.', 422);

  $pk = '';
  $st = $db->prepare("SHOW COLUMNS FROM `$table`");
  $st->execute();
  while ($r = $st->fetch(PDO::FETCH_ASSOC)) if ($r['Key'] === 'PRI') { $pk = $r['Field']; break; }

  if ($table === 'stores') {
    $rows = $db->prepare("SELECT * FROM stores WHERE id = ?");
    $rows->execute([$sid]);
  } elseif (in_array($table, $hasStoreId, true)) {
    $rows = $db->prepare("SELECT * FROM `$table` WHERE store_id = ? ORDER BY $pk");
    $rows->execute([$sid]);
  } elseif ($table === 'order_items') {
    $rows = $db->prepare("SELECT oi.* FROM order_items oi JOIN orders o ON oi.order_id = o.id WHERE o.store_id = ? ORDER BY oi.id");
    $rows->execute([$sid]);
  } else {
    $rows = $db->query("SELECT * FROM `$table` ORDER BY $pk");
  }
  tt_ok(['rows' => $rows->fetchAll(PDO::FETCH_ASSOC), 'pk' => $pk]);
}

function col_val($v, array $m) {
  if ($v !== '') return $v;
  if ($m['null'] === 'YES') return null;
  $type = strtolower($m['type']);
  if (str_starts_with($type, 'int') || str_starts_with($type, 'tinyint') || str_starts_with($type, 'bigint')) return 0;
  if (str_starts_with($type, 'decimal') || str_starts_with($type, 'float') || str_starts_with($type, 'double')) return 0;
  if (str_starts_with($type, 'timestamp') || str_starts_with($type, 'datetime')) return null;
  return '';
}

if ($action === 'save') {
  if (!$table) tt_fail('invalid', 'Table required.', 422);
  $fields = $_POST['fields'] ?? '';
  $pk_val = $_POST['pk_val'] ?? '';
  $data = json_decode($fields, true);
  if (!$data) tt_fail('invalid', 'Invalid fields.', 422);

  $st = $db->prepare("SHOW COLUMNS FROM `$table`");
  $st->execute();
  $meta = []; // field => ['null'=>'YES'|'NO', 'type'=>..., 'extra'=>...]
  $pk = '';
  while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
    $meta[$r['Field']] = ['null' => $r['Null'], 'type' => $r['Type'], 'extra' => $r['Extra'] ?? ''];
    if ($r['Key'] === 'PRI') $pk = $r['Field'];
  }

  if ($pk_val) {
    $set = [];
    $args = [];
    foreach ($data as $k => $v) {
      if ($k === $pk) continue;
      if (!isset($meta[$k])) continue;
      $set[] = "`$k` = ?";
      $args[] = $v === '' ? null : $v;
    }
    if ($table === 'stores') {
      $args[] = $sid;
      $db->prepare("UPDATE stores SET " . implode(', ', $set) . " WHERE id = ?")->execute($args);
    } elseif (in_array($table, $hasStoreId, true)) {
      $args[] = $pk_val; $args[] = $sid;
      $db->prepare("UPDATE `$table` SET " . implode(', ', $set) . " WHERE `$pk` = ? AND store_id = ?")->execute($args);
    } else {
      $args[] = $pk_val;
      $db->prepare("UPDATE `$table` SET " . implode(', ', $set) . " WHERE `$pk` = ?")->execute($args);
    }
  } else {
    if (in_array($table, $hasStoreId, true)) $data['store_id'] = $sid;
    $ins_cols = [];
    $place = [];
    $args = [];
    foreach ($data as $k => $v) {
      if (!isset($meta[$k])) continue;
      if (str_contains($meta[$k]['extra'] ?? '', 'auto_increment')) continue;
      $ins_cols[] = "`$k`";
      $place[] = '?';
      $args[] = col_val($v, $meta[$k]);
    }
    $db->prepare("INSERT INTO `$table` (" . implode(', ', $ins_cols) . ") VALUES (" . implode(', ', $place) . ")")->execute($args);
  }
  tt_ok(['saved' => true]);
}

if ($action === 'bulk_delete') {
  if (!$table) tt_fail('invalid', 'Table required.', 422);
  $pks = json_decode($_POST['pks'] ?? '[]', true);
  if (!is_array($pks) || !count($pks)) tt_fail('invalid', 'Row IDs required.', 422);
  $st = $db->prepare("SHOW COLUMNS FROM `$table`");
  $st->execute();
  $pk = '';
  while ($r = $st->fetch(PDO::FETCH_ASSOC)) if ($r['Key'] === 'PRI') { $pk = $r['Field']; break; }
  if (!$pk) tt_fail('invalid', 'No primary key found.', 422);
  $placeholders = implode(',', array_fill(0, count($pks), '?'));
  if ($table === 'stores') {
    $db->prepare("DELETE FROM stores WHERE id IN ($placeholders)")->execute($pks);
  } elseif (in_array($table, $hasStoreId, true)) {
    $params = $pks;
    $params[] = $sid;
    $db->prepare("DELETE FROM `$table` WHERE `$pk` IN ($placeholders) AND store_id = ?")->execute($params);
  } else {
    $db->prepare("DELETE FROM `$table` WHERE `$pk` IN ($placeholders)")->execute($pks);
  }
  tt_ok(['deleted' => count($pks)]);
}

if ($action === 'delete') {
  if (!$table) tt_fail('invalid', 'Table required.', 422);
  $pk_val = $_POST['pk_val'] ?? '';
  if (!$pk_val) tt_fail('invalid', 'Row ID required.', 422);
  $st = $db->prepare("SHOW COLUMNS FROM `$table`");
  $st->execute();
  $pk = '';
  while ($r = $st->fetch(PDO::FETCH_ASSOC)) if ($r['Key'] === 'PRI') { $pk = $r['Field']; break; }

  if ($table === 'stores') {
    $db->prepare("DELETE FROM stores WHERE id = ?")->execute([$sid]);
  } elseif (in_array($table, $hasStoreId, true)) {
    $st = $db->prepare("DELETE FROM `$table` WHERE `$pk` = ? AND store_id = ?");
    $st->execute([$pk_val, $sid]);
  } else {
    $db->prepare("DELETE FROM `$table` WHERE `$pk` = ?")->execute([$pk_val]);
  }
  tt_ok(['deleted' => true]);
}

tt_fail('invalid_action', 'Unknown action.', 422);
