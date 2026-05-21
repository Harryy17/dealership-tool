<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Show any fatal/uncaught errors as readable text instead of blank page
set_exception_handler(function(Throwable $e) {
    http_response_code(500);
    echo '<h2 style="color:red;font-family:monospace">Generation Error</h2>';
    echo '<pre style="color:#c00">' . htmlspecialchars($e->getMessage()) . "\n\n" . htmlspecialchars($e->getTraceAsString()) . '</pre>';
    echo '<p><a href="index.php">← Go back and try again</a></p>';
    exit;
});
session_start();
require_once '../src/config.php';
require_once '../src/db.php';
require_once '../src/auth.php';
require_once '../src/generator.php';

if (!isLoggedIn()) { header('Location: login.php'); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: index.php'); exit; }

// ── Validate inputs ────────────────────────────────────────
$brandId      = (int) ($_POST['brand_id'] ?? 0);
$dealerIds    = array_map('intval', $_POST['dealership_ids'] ?? []);
$format       = $_POST['output_format'] ?? '1080x1080';
$includeLogo  = !empty($_POST['include_logo']);
$logoStyle    = in_array($_POST['logo_style'] ?? '', ['dark','light']) ? $_POST['logo_style'] : 'dark';
$sampleImage  = $_POST['sample_image'] ?? '';

if (!$brandId || empty($dealerIds) || !isset(FORMATS[$format])) {
    die('Invalid request: missing brand, dealerships, or format.');
}

// ── Handle background ─────────────────────────────────────
$bgPath = '';

if (!empty($_FILES['background']['tmp_name']) && $_FILES['background']['error'] === UPLOAD_ERR_OK) {
    $file = $_FILES['background'];
    $mime = mime_content_type($file['tmp_name']);
    if (!in_array($mime, ALLOWED_MIME)) die('Invalid image type. Only JPG and PNG allowed.');
    if ($file['size'] > MAX_UPLOAD_SIZE)  die('Image too large (max 20MB).');

    $ext    = $mime === 'image/png' ? 'png' : 'jpg';
    $fname  = 'bg_' . uniqid() . '.' . $ext;
    $bgPath = UPLOAD_DIR . $fname;
    if (!move_uploaded_file($file['tmp_name'], $bgPath)) {
        die('Failed to save uploaded file. Check uploads/ folder permissions.');
    }

} elseif ($sampleImage) {
    // Build full path — BASE_PATH is realpath()-normalized, slashes are OS-consistent
    $sampleRelative = ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $sampleImage), DIRECTORY_SEPARATOR);
    $candidate      = realpath(BASE_PATH . DIRECTORY_SEPARATOR . $sampleRelative);

    // Use strpos instead of str_starts_with() for PHP 7 compatibility
    if ($candidate && strpos($candidate, BASE_PATH) === 0 && file_exists($candidate)) {
        $bgPath = $candidate;
    } else {
        die('Sample image not found. Path tried: ' . htmlspecialchars(BASE_PATH . DIRECTORY_SEPARATOR . $sampleRelative));
    }
}

if (!$bgPath || !file_exists($bgPath)) {
    die('Background image required. Please upload a file or select a sample.');
}

// ── Load dealerships from DB ──────────────────────────────
$db         = getDB();
$in         = implode(',', array_fill(0, count($dealerIds), '?'));
$stmt       = $db->prepare("SELECT * FROM dealerships WHERE id IN ($in) AND brand_id = ?");
$params     = array_merge($dealerIds, [$brandId]);
$stmt->execute($params);
$dealerships = $stmt->fetchAll();

if (empty($dealerships)) die('No valid dealerships found for the selected brand.');

// ── Create job ─────────────────────────────────────────────
$jobKey  = bin2hex(random_bytes(16));
$jobStmt = $db->prepare("INSERT INTO generation_jobs
    (job_key, brand_id, dealership_ids, output_format, include_logo, logo_style, background_path, status)
    VALUES (?, ?, ?, ?, ?, ?, ?, 'processing')");
$jobStmt->execute([
    $jobKey,
    $brandId,
    json_encode($dealerIds),
    $format,
    $includeLogo ? 1 : 0,
    $logoStyle,
    $bgPath,
]);
$jobId = $db->lastInsertId();

// ── Generate creatives ────────────────────────────────────
$generator = new CreativeGenerator($format);
$generated = [];
$errors    = [];

// Determine which panel file to use based on format
$panelKey = ($format === '1080x1080') ? 'panel_path_square' : 'panel_path_portrait';

foreach ($dealerships as $dealer) {
    try {
        // DB paths are relative to public/ — combine with BASE_PATH (already realpath-normalized)
        $panelRelative = ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $dealer[$panelKey] ?? ''), DIRECTORY_SEPARATOR);
        $panelPath = BASE_PATH . DIRECTORY_SEPARATOR . $panelRelative;

        if (!file_exists($panelPath)) {
            // Fallback to square panel
            $sqRelative = ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $dealer['panel_path_square'] ?? ''), DIRECTORY_SEPARATOR);
            $panelPath  = BASE_PATH . DIRECTORY_SEPARATOR . $sqRelative;
        }
        if (!file_exists($panelPath)) {
            throw new \RuntimeException("Panel image not found. Path checked: $panelPath");
        }

        $logoPath = null;
        if ($includeLogo) {
            $logoField    = 'logo_' . $logoStyle . '_path';
            $logoRelative = ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $dealer[$logoField] ?? ''), DIRECTORY_SEPARATOR);
            $lp = BASE_PATH . DIRECTORY_SEPARATOR . $logoRelative;
            if (file_exists($lp)) $logoPath = $lp;
        }

        $slug    = preg_replace('/[^a-z0-9]+/', '-', strtolower($dealer['name']));
        $outFile = OUTPUT_DIR . "job{$jobId}_{$slug}_{$format}.jpg";

        $generator->generate($bgPath, $panelPath, $logoPath, $outFile);

        if (!file_exists($outFile)) {
            throw new \RuntimeException("Generator ran but output file was not created: $outFile");
        }

        // Record in DB
        $db->prepare("INSERT INTO generated_creatives (job_id, dealership_id, output_path, format) VALUES (?,?,?,?)")
           ->execute([$jobId, $dealer['id'], $outFile, $format]);

        $generated[] = [
            'dealer' => $dealer['name'],
            'path'   => $outFile,
            'file'   => basename($outFile),
        ];

    } catch (\Throwable $e) {
        $errors[] = $dealer['name'] . ': ' . $e->getMessage();
        error_log('[Dealership Tool] Creative generation error: ' . $e->getMessage() . ' | Trace: ' . $e->getTraceAsString());
    }
}

// ── ZIP all outputs ────────────────────────────────────────
$zipPath = null;
if (!empty($generated) && class_exists('ZipArchive')) {
    $zipName = OUTPUT_DIR . "creatives_job{$jobId}.zip";
    $zip     = new ZipArchive();
    if ($zip->open($zipName, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true) {
        foreach ($generated as $g) {
            $zip->addFile($g['path'], $g['file']);
        }
        $zip->close();
        $zipPath = $zipName;
    }
}

// ── Update job status ──────────────────────────────────────
$finalStatus = empty($generated) ? 'failed' : 'done';
$db->prepare("UPDATE generation_jobs SET status=?, output_zip=?, completed_at=NOW() WHERE id=?")
   ->execute([$finalStatus, $zipPath, $jobId]);

// ── Store errors in session to show on results page ────────
if (!empty($errors)) {
    $_SESSION['gen_errors'] = $errors;
}

// ── Redirect to results ────────────────────────────────────
header("Location: results.php?job_id={$jobId}");
exit;
