<?php
require __DIR__ . '/../_bootstrap.php';
if (empty($_SESSION['account_id'])) tt_fail('unauthorized', 'Please sign in.', 401);
$st = tt_db()->prepare('SELECT s.id, s.store_slug, s.store_name, s.logo_url, s.tagline, ast.role FROM account_stores ast JOIN stores s ON s.id = ast.store_id WHERE ast.account_id = ? ORDER BY s.created_at DESC');
$st->execute([$_SESSION['account_id']]);
tt_ok($st->fetchAll());
