<?php
session_start();
require_once '../src/config.php';
require_once '../src/db.php';
require_once '../src/auth.php';
if (!isLoggedIn()) { header('Location: login.php'); exit; }

$db   = getDB();
$jobs = $db->query("
    SELECT j.*, b.name as brand_name,
           COUNT(gc.id) as creative_count
    FROM generation_jobs j
    LEFT JOIN brands b ON j.brand_id = b.id
    LEFT JOIN generated_creatives gc ON gc.job_id = j.id
    GROUP BY j.id
    ORDER BY j.created_at DESC
    LIMIT 50
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Jobs – Dealership Creative Studio</title>
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=DM+Sans:wght@300;400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/app.css">
</head>
<body>
<div class="shell">
    <aside class="sidebar">
        <div class="brand-mark"><span class="brand-icon">◈</span><span class="brand-name">Creative<br>Studio</span></div>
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
        <header class="page-header">
            <h1 class="page-title">Job History</h1>
            <p class="page-sub">Recent generation jobs</p>
        </header>

        <div class="card">
            <table class="jobs-table">
                <thead>
                    <tr>
                        <th>Job ID</th>
                        <th>Brand</th>
                        <th>Format</th>
                        <th>Creatives</th>
                        <th>Status</th>
                        <th>Created</th>
                        <th>Download</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($jobs as $j): ?>
                    <tr>
                        <td>#<?= $j['id'] ?></td>
                        <td><?= htmlspecialchars($j['brand_name'] ?? '-') ?></td>
                        <td><?= htmlspecialchars($j['output_format']) ?></td>
                        <td><?= $j['creative_count'] ?></td>
                        <td><span class="status-pill status-<?= $j['status'] ?>"><?= $j['status'] ?></span></td>
                        <td style="color:var(--text-muted);font-size:13px"><?= date('d M y, H:i', strtotime($j['created_at'])) ?></td>
                        <td>
                            <?php if ($j['status'] === 'done'): ?>
                                <a href="results.php?job_id=<?= $j['id'] ?>" class="dl-btn">View</a>
                                <?php if ($j['output_zip']): ?>
                                <a href="download.php?file=<?= urlencode(basename($j['output_zip'])) ?>&type=zip" class="dl-btn">ZIP</a>
                                <?php endif; ?>
                            <?php else: ?>
                                —
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($jobs)): ?>
                    <tr><td colspan="7" style="text-align:center;color:var(--text-muted);padding:40px">No jobs yet.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>
</body>
</html>
