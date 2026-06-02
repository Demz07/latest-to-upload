<?php
declare(strict_types=1);
ini_set('display_errors', '0');
header('Content-Type: application/json');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Expires: 0');

try {
    $config = require __DIR__ . '/../_config.php';
    $pdo = new PDO(
        'mysql:host=' . $config['db']['host'] . ';dbname=' . $config['db']['name'] . ';charset=utf8mb4',
        $config['db']['user'],
        $config['db']['pass'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_SILENT]
    );
} catch (Throwable $e) {
    echo json_encode([
        'name' => 'TapTapos Kiosk',
        'short_name' => 'TapTapos',
        'description' => 'Order from your favorite store.',
        'start_url' => '/kiosk/',
        'display' => 'standalone',
        'background_color' => '#FAFAF7',
        'theme_color' => '#C53030',
        'orientation' => 'portrait-primary',
        'categories' => ['food', 'utilities'],
        'icons' => [
            ['src' => '/icon-192x192.png', 'sizes' => '192x192', 'type' => 'image/png'],
            ['src' => '/icon-512x512.png', 'sizes' => '512x512', 'type' => 'image/png'],
        ],
    ]);
    return;
}

$slug = '';
if (isset($_GET['slug']) && is_string($_GET['slug'])) {
    $slug = preg_replace('/[^a-zA-Z0-9_-]/', '', $_GET['slug']);
}
$bg = '#FAFAF7';
$primary = '#C53030';

if ($slug !== '') {
    $stmt = $pdo->prepare('SELECT theme_bg, theme_primary FROM stores WHERE store_slug = ? LIMIT 1');
    $stmt->execute([$slug]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row) {
        $bg = $row['theme_bg'] ?: '#FAFAF7';
        $primary = $row['theme_primary'] ?: '#C53030';
    }
}

echo json_encode([
    'name' => 'TapTapos Kiosk',
    'short_name' => 'TapTapos',
    'description' => 'Order from your favorite store.',
    'start_url' => '/kiosk/',
    'display' => 'standalone',
    'background_color' => $bg,
    'theme_color' => $primary,
    'orientation' => 'portrait-primary',
    'categories' => ['food', 'utilities'],
    'icons' => [
        ['src' => '/icon-192x192.png', 'sizes' => '192x192', 'type' => 'image/png'],
        ['src' => '/icon-512x512.png', 'sizes' => '512x512', 'type' => 'image/png'],
    ],
]);