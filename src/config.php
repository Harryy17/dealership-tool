<?php
// Application Configuration

define('DB_HOST', 'localhost');
define('DB_NAME', 'dealership_tool');
define('DB_USER', 'root');        // Change in production
define('DB_PASS', '');            // Change in production

// Resolve real absolute path (handles Windows backslash vs forward slash consistently)
define('BASE_PATH',  realpath(dirname(__DIR__) . DIRECTORY_SEPARATOR . 'public'));
define('UPLOAD_DIR', BASE_PATH . DIRECTORY_SEPARATOR . 'uploads'    . DIRECTORY_SEPARATOR);
define('OUTPUT_DIR', BASE_PATH . DIRECTORY_SEPARATOR . 'generated'  . DIRECTORY_SEPARATOR);
define('ASSETS_DIR', BASE_PATH . DIRECTORY_SEPARATOR . 'assets'     . DIRECTORY_SEPARATOR);

define('MAX_UPLOAD_SIZE', 20 * 1024 * 1024); // 20MB
define('ALLOWED_MIME', ['image/jpeg', 'image/png']);

// Output dimensions [width, height]
define('FORMATS', [
    '1080x1080' => [1080, 1080],
    '1080x1350' => [1080, 1350],
    '1080x1920' => [1080, 1920],
]);
