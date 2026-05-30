<?php
/**
 * TapTapos Database Migration
 * Run once by visiting /api/migrate.php as an admin.
 * Creates/updates tables needed by the current version.
 */
require __DIR__ . '/_bootstrap.php';
tt_require_method('GET');
$u = tt_require_auth();

$db = tt_db();
$ran = [];

// product_variants — variant/size options for products
// Rename price_delta → price (absolute price per option, not a delta)
try {
    $cols = $db->query("SHOW COLUMNS FROM product_variants")->fetchAll(PDO::FETCH_COLUMN, 0);
    if (in_array('price_delta', $cols, true)) {
        $db->exec("ALTER TABLE product_variants CHANGE COLUMN `price_delta` `price` DECIMAL(10,2) NOT NULL DEFAULT 0.00");
        $ran[] = 'Renamed price_delta → price in product_variants';
    } else {
        $ran[] = 'Skipped: price column already exists in product_variants';
    }
} catch (Throwable $e) {
    $ran[] = 'Note: product_variants table check skipped - ' . $e->getMessage();
}

try {
    $cols = $db->query("SHOW COLUMNS FROM product_variants")->fetchAll(PDO::FETCH_COLUMN, 0);
    if (!in_array('price', $cols, true)) {
        $db->exec("ALTER TABLE product_variants ADD COLUMN `price` DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER `option_label`");
        $ran[] = 'Added price column to product_variants';
    }
} catch (Throwable $e) {
    $ran[] = 'Note: ' . $e->getMessage();
}

tt_ok(['message' => 'Migration complete.', 'actions' => $ran]);
