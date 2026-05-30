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

// payment_label — display name of the selected payment method on orders
try {
    $cols = $db->query("SHOW COLUMNS FROM orders")->fetchAll(PDO::FETCH_COLUMN, 0);
    if (!in_array('payment_label', $cols, true)) {
        $db->exec("ALTER TABLE orders ADD COLUMN `payment_label` VARCHAR(100) NOT NULL DEFAULT '' AFTER `payment_kind`");
        $ran[] = 'Added payment_label column to orders';
    } else {
        $ran[] = 'Skipped: payment_label already exists in orders';
    }
} catch (Throwable $e) {
    $ran[] = 'Note: payment_label column check skipped - ' . $e->getMessage();
}

// push_subscriptions — Web Push notification subscriptions
try {
    $db->exec("CREATE TABLE IF NOT EXISTS push_subscriptions (
        id          INT AUTO_INCREMENT PRIMARY KEY,
        store_id    INT NOT NULL,
        account_id  INT NOT NULL,
        endpoint    TEXT NOT NULL,
        auth_key    VARCHAR(255) NOT NULL,
        p256dh_key  VARCHAR(255) NOT NULL,
        created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uq_push (store_id, account_id, endpoint(255))
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $ran[] = 'Created push_subscriptions table';
} catch (Throwable $e) {
    $ran[] = 'Note: push_subscriptions table skipped - ' . $e->getMessage();
}

tt_ok(['message' => 'Migration complete.', 'actions' => $ran]);
