<?php
require __DIR__ . '/../_bootstrap.php';
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

$ip = '';

if (!empty($_SERVER['SERVER_ADDR'])) {
  $addr = $_SERVER['SERVER_ADDR'];
  if (!in_array($addr, ['127.0.0.1', '::1', 'localhost'])) $ip = $addr;
}

if (!$ip) {
  $host = gethostname();
  $resolved = gethostbyname($host);
  if ($resolved !== $host && filter_var($resolved, FILTER_VALIDATE_IP) && !in_array($resolved, ['127.0.0.1', '::1'])) $ip = $resolved;
}

if (!$ip && PHP_OS_FAMILY !== 'Windows' && function_exists('exec')) {
  @exec('hostname -I 2>/dev/null', $out, $code);
  if ($code === 0) {
    $parts = preg_split('/\s+/', trim(implode(' ', $out)));
    foreach ($parts as $p) {
      if (filter_var($p, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) && !in_array($p, ['127.0.0.1', '0.0.0.0'])) { $ip = $p; break; }
    }
  }
}

if (!$ip && PHP_OS_FAMILY === 'Windows' && function_exists('exec')) {
  @exec('ipconfig', $out, $code);
  if ($code === 0) {
    foreach ($out as $line) {
      if (preg_match('/IPv4 Address[^:]+:\s*([0-9]+\.[0-9]+\.[0-9]+\.[0-9]+)/', $line, $m)) {
        if (!in_array($m[1], ['127.0.0.1', '0.0.0.0'])) { $ip = $m[1]; break; }
      }
    }
  }
}

$port = $_SERVER['SERVER_PORT'] ?? '80';
tt_ok(['ip' => $ip ?: '127.0.0.1', 'port' => $port]);
