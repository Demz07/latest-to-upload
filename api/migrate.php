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

// order_type_enabled — configurable order type labels for non-F&B stores
try {
    $cols = $db->query("SHOW COLUMNS FROM stores")->fetchAll(PDO::FETCH_COLUMN, 0);
    if (!in_array('order_type_enabled', $cols, true)) {
        $db->exec("ALTER TABLE stores ADD COLUMN `order_type_enabled` tinyint(1) NOT NULL DEFAULT 0 AFTER `is_open`");
        $ran[] = 'Added order_type_enabled column to stores';
    } else {
        $ran[] = 'Skipped: order_type_enabled already exists in stores';
    }
    if (!in_array('order_type_label_1', $cols, true)) {
        $db->exec("ALTER TABLE stores ADD COLUMN `order_type_label_1` varchar(60) NOT NULL DEFAULT 'Dine in' AFTER `order_type_enabled`");
        $ran[] = 'Added order_type_label_1 column to stores';
    }
    if (!in_array('order_type_label_2', $cols, true)) {
        $db->exec("ALTER TABLE stores ADD COLUMN `order_type_label_2` varchar(60) NOT NULL DEFAULT 'Take out' AFTER `order_type_label_1`");
        $ran[] = 'Added order_type_label_2 column to stores';
    }
} catch (Throwable $e) {
    $ran[] = 'Note: order_type columns check skipped - ' . $e->getMessage();
}

// Make dine_option nullable for non-F&B stores
try {
    $cols = $db->query("SHOW COLUMNS FROM orders")->fetchAll(PDO::FETCH_COLUMN, 0);
    $colInfo = $db->query("SHOW COLUMNS FROM orders LIKE 'dine_option'")->fetch();
    if ($colInfo && strtoupper($colInfo['Null'] ?? 'NO') === 'NO') {
        $db->exec("ALTER TABLE orders MODIFY COLUMN `dine_option` varchar(60) DEFAULT NULL");
        $ran[] = 'Made dine_option nullable in orders';
    } else {
        $ran[] = 'Skipped: dine_option already nullable in orders';
    }
} catch (Throwable $e) {
    $ran[] = 'Note: dine_option alter skipped - ' . $e->getMessage();
}

// status_config — configurable status flow and labels per business type
try {
    $cols = $db->query("SHOW COLUMNS FROM stores")->fetchAll(PDO::FETCH_COLUMN, 0);
    if (!in_array('status_config', $cols, true)) {
        $def = json_encode([
            'flow' => ['pending','paid','preparing','ready','completed'],
            'labels' => ['pending'=>'Pending','paid'=>'Paid','preparing'=>'Preparing','ready'=>'Ready','completed'=>'Completed','cancelled'=>'Cancelled'],
            'btn_labels' => ['paid'=>'Mark Paid','preparing'=>'Start Preparing','ready'=>'Mark Ready','completed'=>'Mark Completed'],
            'msgs' => [
                'pending'=>'Please complete payment to start preparation.',
                'paid'=>'Payment received. Your order will be processed shortly.',
                'preparing'=>'We are processing your order. Hang tight!',
                'ready'=>'Your order is ready!',
                'completed'=>'Order completed. Thank you — come again!',
                'cancelled'=>'This order was cancelled.'
            ]
        ]);
        $db->exec("ALTER TABLE stores ADD COLUMN `status_config` TEXT NOT NULL DEFAULT ('$def') AFTER `order_type_label_2`");
        $ran[] = 'Added status_config column to stores';
    } else {
        $ran[] = 'Skipped: status_config already exists in stores';
    }
} catch (Throwable $e) {
    $ran[] = 'Note: status_config column check skipped - ' . $e->getMessage();
}

tt_ok(['message' => 'Migration complete.', 'actions' => $ran]);
