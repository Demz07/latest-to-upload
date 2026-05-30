<?php
/**
 * Upload endpoint. Accepts multipart/form-data with field "file".
 * ?bucket=logos|qr|products  -> subdir
 * Returns absolute URL path under /uploads/...
 */
require __DIR__ . '/../_bootstrap.php';
tt_require_method('POST');
$u = tt_require_auth();

global $CONFIG;
$bucket = $_GET['bucket'] ?? $_POST['bucket'] ?? 'products';
$allowed_buckets = ['logos','qr','products','receipts','categories'];
if (!in_array($bucket, $allowed_buckets, true)) tt_fail('bad_bucket', 'Invalid bucket.', 422);

if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
    tt_fail('upload_failed', 'No file uploaded.', 400);
}
$f = $_FILES['file'];
$max = 10 * 1024 * 1024; // 10 MB cap for phone screenshots / QR images
if ($f['size'] > $max) tt_fail('too_large', 'Max file size is 10 MB. Please upload a smaller image.', 413);

$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime  = $finfo->file($f['tmp_name']);
$allowed_mimes = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp', 'image/gif' => 'gif'];
if (!isset($allowed_mimes[$mime])) tt_fail('bad_mime', 'Only PNG/JPG/WebP/GIF.', 415);

$ext  = $allowed_mimes[$mime];
$name = bin2hex(random_bytes(8)) . '.' . $ext;
$dirAbs = rtrim($CONFIG['app']['uploads_dir'], '/') . '/' . $bucket;
if (!is_dir($dirAbs)) @mkdir($dirAbs, 0775, true);
$dest = $dirAbs . '/' . $name;
if (!move_uploaded_file($f['tmp_name'], $dest)) tt_fail('save_failed', 'Could not save file.', 500);

$url = rtrim($CONFIG['app']['uploads_url'], '/') . "/$bucket/$name";
tt_ok(['url' => $url, 'bucket' => $bucket, 'mime' => $mime, 'size' => $f['size']]);
