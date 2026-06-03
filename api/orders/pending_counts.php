<?php
require __DIR__ . '/../_bootstrap.php';
if (empty($_SESSION['account_id'])) tt_fail('unauthorized', 'Please sign in.', 401);

$st = tt_db()->prepare('
  SELECT s.id, COUNT(o.id) AS pending_count
  FROM account_stores ast
  JOIN stores s ON s.id = ast.store_id
  LEFT JOIN orders o ON o.store_id = s.id AND o.status = \'pending\'
  WHERE ast.account_id = ?
  GROUP BY s.id
');
$st->execute([$_SESSION['account_id']]);
$result = $st->fetchAll();

tt_ok($result);