<?php
session_start();
require_once '../src/config.php';
require_once '../src/auth.php';

if (!isLoggedIn()) { http_response_code(403); exit; }

$file = basename($_GET['file'] ?? '');
$type = $_GET['type'] ?? 'image';

if (!$file) { http_response_code(400); exit; }

$path = ($type === 'zip') ? OUTPUT_DIR . $file : OUTPUT_DIR . $file;

// Security: ensure file is inside OUTPUT_DIR
$real = realpath($path);
$dir  = realpath(OUTPUT_DIR);

if (!$real || strpos($real, $dir) !== 0 || !file_exists($real)) {
    http_response_code(404);
    echo 'File not found.';
    exit;
}

$mime = ($type === 'zip') ? 'application/zip' : (str_ends_with($file, '.png') ? 'image/png' : 'image/jpeg');

header('Content-Type: ' . $mime);
header('Content-Disposition: attachment; filename="' . $file . '"');
header('Content-Length: ' . filesize($real));
header('Cache-Control: no-cache');
readfile($real);
exit;
