<?php
require __DIR__ . '/../_bootstrap.php';
tt_require_method('GET');
$u = tt_require_auth();

$db = tt_db();
$st = $db->query("SHOW TABLES");
$tables = [];
while ($r = $st->fetch(PDO::FETCH_NUM)) $tables[] = $r[0];

$sql = "-- TapTapos Backup\n-- Generated: " . date('Y-m-d H:i:s') . "\n-- Store: " . ($u['store_name'] ?? '') . "\n\nSET FOREIGN_KEY_CHECKS = 0;\n\n";

foreach ($tables as $t) {
  $col = $db->prepare("SHOW COLUMNS FROM `$t`");
  $col->execute();
  $cols = $col->fetchAll(PDO::FETCH_ASSOC);
  $pk = '';
  foreach ($cols as $c) if ($c['Key'] === 'PRI') { $pk = $c['Field']; break; }

  $sql .= "DROP TABLE IF EXISTS `$t`;\n";
  $st2 = $db->prepare("SHOW CREATE TABLE `$t`");
  $st2->execute();
  $cr = $st2->fetch(PDO::FETCH_NUM);
  $sql .= $cr[1] . ";\n\n";

  $rows = $db->query("SELECT * FROM `$t`")->fetchAll(PDO::FETCH_ASSOC);
  if (!$rows) continue;

  $ins_cols = array_map(fn($c) => "`{$c['Field']}`", $cols);
  $placeholders = '(' . implode(',', array_fill(0, count($cols), '?')) . ')';
  $batch = [];
  $batchArgs = [];
  foreach ($rows as $row) {
    $args = [];
    foreach ($cols as $c) {
      $v = $row[$c['Field']];
      $args[] = $v === null ? 'NULL' : ($c['Type'] !== 'timestamp' ? "'" . addslashes($v) . "'" : "'$v'");
    }
    $batch[] = '(' . implode(',', $args) . ')';
    if (count($batch) >= 50) {
      $sql .= "INSERT INTO `$t` (" . implode(', ', $ins_cols) . ") VALUES\n" . implode(",\n", $batch) . ";\n";
      $batch = [];
    }
  }
  if ($batch) $sql .= "INSERT INTO `$t` (" . implode(', ', $ins_cols) . ") VALUES\n" . implode(",\n", $batch) . ";\n";
  $sql .= "\n";
}

$sql .= "SET FOREIGN_KEY_CHECKS = 1;\n";

header('Content-Type: application/sql');
header('Content-Disposition: attachment; filename="taptapos_backup_' . date('Y-m-d') . '.sql"');
echo $sql;
