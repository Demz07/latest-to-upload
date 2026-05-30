<?php
require __DIR__ . '/../_bootstrap.php';
tt_require_method('POST');
$u = tt_require_auth();

global $CONFIG;
$in = tt_input();
$url = trim($in['url'] ?? '');
if ($url === '') tt_fail('missing_url', 'URL is required.', 422);

$uploadsUrl = rtrim($CONFIG['app']['uploads_url'], '/');
$uploadsDir = rtrim($CONFIG['app']['uploads_dir'], '/');

if (strpos($url, $uploadsUrl) !== 0) tt_fail('invalid_url', 'URL is not within uploads.', 422);

$relPath = substr($url, strlen($uploadsUrl));
$relPath = ltrim($relPath, '/');
$parts = explode('/', $relPath);

if (count($parts) !== 2) tt_fail('invalid_path', 'URL must be bucket/filename.', 422);
[$bucket, $filename] = $parts;

$allowed_buckets = ['logos', 'qr', 'products', 'receipts', 'categories'];
if (!in_array($bucket, $allowed_buckets, true)) tt_fail('bad_bucket', 'Invalid bucket.', 422);

$filePath = $uploadsDir . '/' . $bucket . '/' . basename($filename);

if (!file_exists($filePath)) tt_ok(['deleted' => false, 'message' => 'File not found.']);
if (!unlink($filePath)) tt_fail('delete_failed', 'Could not delete file.', 500);

tt_ok(['deleted' => true, 'path' => "$bucket/$filename"]);
