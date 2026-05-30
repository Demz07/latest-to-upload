<?php
require __DIR__ . '/../_bootstrap.php';
tt_require_method('POST');
$u = tt_require_auth();

if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
  tt_fail('upload_failed', 'No file uploaded.', 400);
}
$f = $_FILES['file'];
$max = 50 * 1024 * 1024;
if ($f['size'] > $max) tt_fail('too_large', 'Max 50MB.', 413);

$sql = file_get_contents($f['tmp_name']);
if (!$sql) tt_fail('empty', 'Empty file.', 422);

$statements = explode(';', $sql);
$db = tt_db();
$db->exec('SET FOREIGN_KEY_CHECKS = 0');
$count = 0;
foreach ($statements as $stmt) {
  $s = trim($stmt);
  if (!$s || str_starts_with($s, '--')) continue;
  try { $db->exec($s); $count++; } catch (Throwable $e) { /* skip failed statements */ }
}
$db->exec('SET FOREIGN_KEY_CHECKS = 1');
tt_ok(['restored' => true, 'statements' => $count]);
