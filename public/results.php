<?php
session_start();
require_once '../src/config.php';
require_once '../src/db.php';
require_once '../src/auth.php';

// Pull any generation errors from session
$genErrors = $_SESSION['gen_errors'] ?? [];
unset($_SESSION['gen_errors']);

if (!isLoggedIn()) { header('Location: login.php'); exit; }

$jobId = (int) ($_GET['job_id'] ?? 0);
if (!$jobId) { header('Location: index.php'); exit; }

$db  = getDB();
$job = $db->prepare("SELECT j.*, b.name as brand_name FROM generation_jobs j LEFT JOIN brands b ON j.brand_id = b.id WHERE j.id = ?");
$job->execute([$jobId]);
$job = $job->fetch();
if (!$job) { header('Location: index.php'); exit; }

$creatives = $db->prepare("SELECT gc.*, d.name as dealer_name FROM generated_creatives gc JOIN dealerships d ON gc.dealership_id = d.id WHERE gc.job_id = ?");
$creatives->execute([$jobId]);
$creatives = $creatives->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Results – Dealership Creative Studio</title>
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=DM+Sans:wght@300;400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/app.css">
</head>
<body>
<div class="shell">
    <aside class="sidebar">
        <div class="brand-mark">
            <span class="brand-icon">◈</span>
            <span class="brand-name">Creative<br>Studio</span>
        </div>
        <nav class="sidebar-nav">
            <a href="index.php" class="nav-item">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/></svg>
                Generate
            </a>
            <a href="jobs.php" class="nav-item active">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
                Job History
            </a>
            <a href="admin.php" class="nav-item">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="4"/><path d="M20 21a8 8 0 10-16 0"/></svg>
                Admin
            </a>
        </nav>
        <div class="sidebar-footer">
            <span><?= htmlspecialchars($_SESSION['username'] ?? 'Admin') ?></span>
            <a href="logout.php" class="logout-btn">Sign out</a>
        </div>
    </aside>

    <main class="main">
        <header class="page-header" style="display:flex;align-items:center;justify-content:space-between">
            <div>
                <h1 class="page-title">Results</h1>
                <p class="page-sub"><?= count($creatives) ?> creative<?= count($creatives) !== 1 ? 's' : '' ?> generated · <?= htmlspecialchars($job['brand_name']) ?> · <?= htmlspecialchars($job['output_format']) ?></p>
            </div>
            <a href="index.php" class="dl-btn">← New Job</a>
        </header>

        <?php if (!empty($genErrors)): ?>
        <div class="card" style="border:1px solid #e55;margin-bottom:24px;padding:20px;">
            <p style="color:#e55;font-weight:600;margin-bottom:10px;">⚠ Some creatives failed to generate:</p>
            <ul style="color:var(--text-muted);font-size:13px;margin:0;padding-left:20px;">
                <?php foreach ($genErrors as $err): ?>
                <li><?= htmlspecialchars($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>

        <?php if (!empty($creatives)): ?>
        <div class="results-grid">
            <?php foreach ($creatives as $c):
                // BASE_PATH is realpath()-normalized; strip it to get a web-relative path
                $rel = ltrim(str_replace(BASE_PATH, '', $c['output_path']), '/\\');
                $rel = str_replace('\\', '/', $rel); // ensure forward slashes for URL
            ?>
            <div class="result-card">
                <img class="result-img" src="<?= htmlspecialchars($rel) ?>" alt="<?= htmlspecialchars($c['dealer_name']) ?>">
                <div class="result-info">
                    <div class="result-name"><?= htmlspecialchars($c['dealer_name']) ?></div>
                    <div class="result-size"><?= htmlspecialchars($c['format']) ?></div>
                    <a href="download.php?file=<?= urlencode(basename($c['output_path'])) ?>&type=image" class="dl-btn" style="margin-top:10px;display:inline-block;font-size:12px">Download</a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <?php if ($job['output_zip']): ?>
        <div style="text-align:center;padding:24px 0">
            <a href="download.php?file=<?= urlencode(basename($job['output_zip'])) ?>&type=zip" class="dl-zip-btn">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                Download All (ZIP)
            </a>
        </div>
        <?php endif; ?>

        <?php else: ?>
        <div class="card" style="text-align:center;padding:60px">
            <p style="color:var(--text-muted)">No creatives were generated. Please try again.</p>
            <a href="index.php" class="submit-btn" style="display:inline-flex;margin-top:24px;text-decoration:none">Try Again</a>
        </div>
        <?php endif; ?>
    </main>
</div>
</body>
</html>
