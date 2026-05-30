<?php
/**
 * TapTapos — Request bootstrap
 * Loaded at the top of every endpoint.
 */

declare(strict_types=1);

$CONFIG = require __DIR__ . '/_config.php';

// Composer autoload (PHPMailer etc.)
$autoload = __DIR__ . '/../vendor/autoload.php';
if (file_exists($autoload)) require $autoload;

// --- Error handling ---------------------------------------------------
ini_set('display_errors', $CONFIG['app']['debug'] ? '1' : '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

set_error_handler(function ($severity, $message, $file, $line) {
    if (!(error_reporting() & $severity)) return false;
    throw new ErrorException($message, 0, $severity, $file, $line);
});

set_exception_handler(function (Throwable $e) use ($CONFIG) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    $payload = ['ok' => false, 'error' => 'server_error', 'message' => 'Something went wrong.'];
    if ($CONFIG['app']['debug']) {
        $payload['debug'] = [
            'class'   => get_class($e),
            'message' => $e->getMessage(),
            'file'    => $e->getFile(),
            'line'    => $e->getLine(),
        ];
    }
    error_log('[TapTapos] ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
});

// --- CORS (only if cross-origin is configured) ------------------------
if (!empty($CONFIG['app']['cors_origins'])) {
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    if (in_array($origin, $CONFIG['app']['cors_origins'], true)) {
        header("Access-Control-Allow-Origin: $origin");
        header('Access-Control-Allow-Credentials: true');
        header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization');
        header('Vary: Origin');
    }
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
        http_response_code(204);
        exit;
    }
}

// --- Session (for admin auth) -----------------------------------------
session_set_cookie_params([
    'lifetime' => $CONFIG['app']['session_ttl'],
    'path'     => '/',
    'httponly' => true,
    'samesite' => 'Lax',
    'secure'   => (($_SERVER['HTTPS'] ?? '') === 'on'),
]);
session_name('TT_SESSION');
session_start();

// --- DB connection (PDO) ---------------------------------------------
function tt_db(): PDO {
    global $CONFIG;
    $d = $CONFIG['db'];
    $dsn = "mysql:host={$d['host']};port={$d['port']};dbname={$d['name']};charset={$d['charset']}";
    $pdo = new PDO($dsn, $d['user'], $d['pass'], [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
    return $pdo;
}

// --- Helpers ----------------------------------------------------------
function tt_json($data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function tt_fail(string $error, string $message = '', int $code = 400, array $extra = []): void {
    tt_json(array_merge(['ok' => false, 'error' => $error, 'message' => $message], $extra), $code);
}

function tt_ok($data = null): void {
    tt_json(['ok' => true, 'data' => $data]);
}

function tt_input(): array {
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET') return $_GET;
    $ctype = $_SERVER['CONTENT_TYPE'] ?? '';
    if (stripos($ctype, 'application/json') !== false) {
        $raw = file_get_contents('php://input') ?: '';
        $data = json_decode($raw, true);
        return is_array($data) ? $data : [];
    }
    return $_POST;
}

function tt_require_method(string ...$methods): void {
    if (!in_array($_SERVER['REQUEST_METHOD'] ?? '', $methods, true)) {
        tt_fail('method_not_allowed', 'Use ' . implode('/', $methods), 405);
    }
}

function tt_store_id(): int {
    global $CONFIG;
    if (!empty($_SESSION['store_id'])) return (int)$_SESSION['store_id'];
    return (int)$CONFIG['app']['store_id'];
}

function tt_current_user(): ?array {
    if (empty($_SESSION['account_id'])) return null;
    $stmt = tt_db()->prepare('SELECT id, email, full_name FROM accounts WHERE id = ?');
    $stmt->execute([$_SESSION['account_id']]);
    $a = $stmt->fetch();
    if (!$a) return null;
    $storeId = !empty($_SESSION['store_id']) ? (int)$_SESSION['store_id'] : null;
    $role = 'owner';
    if ($storeId) {
        $r = tt_db()->prepare('SELECT role FROM account_stores WHERE account_id = ? AND store_id = ? LIMIT 1');
        $r->execute([(int)$a['id'], $storeId]);
        $link = $r->fetch();
        if (!$link) return null;
        $role = $link['role'];
    }
    return [
        'id' => (int)$a['id'],
        'account_id' => (int)$a['id'],
        'store_id' => $storeId,
        'email' => $a['email'],
        'full_name' => $a['full_name'],
        'role' => $role,
    ];
}

function tt_require_auth(): array {
    $u = tt_current_user();
    if (!$u) tt_fail('unauthorized', 'Please sign in.', 401);
    return $u;
}

function tt_str(?string $s, int $max = 255): string {
    $s = trim((string)($s ?? ''));
    if (strlen($s) > $max) $s = substr($s, 0, $max);
    return $s;
}

function tt_decimal($v): string {
    return number_format((float)$v, 2, '.', '');
}
