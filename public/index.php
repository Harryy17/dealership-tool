<?php
session_start();
require_once '../src/config.php';
require_once '../src/db.php';
require_once '../src/auth.php';

// Redirect to login if not authenticated
if (!isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$db = getDB();
$brands = $db->query("SELECT * FROM brands ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dealership Creative Studio</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=DM+Sans:ital,wght@0,300;0,400;0,500;0,700;1,400&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/app.css">
</head>
<body>
<div class="shell">
    <!-- Sidebar -->
    <aside class="sidebar">
        <div class="brand-mark">
            <span class="brand-icon">◈</span>
            <span class="brand-name">Creative<br>Studio</span>
        </div>
        <nav class="sidebar-nav">
            <a href="index.php" class="nav-item active">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/></svg>
                Generate
            </a>
            <a href="jobs.php" class="nav-item">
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

    <!-- Main content -->
    <main class="main">
        <header class="page-header">
            <div>
                <h1 class="page-title">Generate Creatives</h1>
                <p class="page-sub">Compose dealership ads for any format in seconds</p>
            </div>
        </header>

        <form id="generateForm" action="generate.php" method="POST" enctype="multipart/form-data">
            <div class="grid-layout">

                <!-- Step 1: Brand & Dealerships -->
                <section class="card" id="step-brand">
                    <div class="card-label">01</div>
                    <h2 class="card-title">Brand & Dealerships</h2>

                    <div class="field">
                        <label class="field-label">Select Brand</label>
                        <div class="select-wrap">
                            <select name="brand_id" id="brandSelect" class="field-select" required>
                                <option value="">— Choose a brand —</option>
                                <?php foreach ($brands as $brand): ?>
                                <option value="<?= $brand['id'] ?>"><?= htmlspecialchars($brand['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="field" id="dealershipField" style="display:none">
                        <label class="field-label">Select Dealerships <span class="badge-pill">Multi-select</span></label>
                        <div id="dealershipList" class="dealer-list"></div>
                        <div class="select-actions">
                            <button type="button" class="text-btn" onclick="selectAllDealers()">Select all</button>
                            <button type="button" class="text-btn" onclick="clearDealers()">Clear</button>
                        </div>
                    </div>
                </section>

                <!-- Step 2: Background -->
                <section class="card" id="step-bg">
                    <div class="card-label">02</div>
                    <h2 class="card-title">Background Image</h2>

                    <div class="upload-zone" id="uploadZone">
                        <input type="file" name="background" id="bgInput" accept="image/jpeg,image/png" hidden>
                        <div class="upload-inner" id="uploadInner">
                            <div class="upload-icon">⬆</div>
                            <p class="upload-text">Drop JPG or PNG here</p>
                            <button type="button" class="upload-btn" onclick="document.getElementById('bgInput').click()">Browse File</button>
                        </div>
                        <img id="bgPreview" class="bg-preview" style="display:none" alt="preview">
                    </div>

                    <div class="sample-images">
                        <p class="field-label" style="margin-bottom:8px">Or use a sample:</p>
                        <div class="sample-row">
                            <?php
                            $samples = glob(__DIR__ . '/assets/Sample-input-images/*.{jpg,jpeg,png}', GLOB_BRACE);
                            foreach ($samples as $s):
                                $fname = basename($s);
                            ?>
                            <button type="button" class="sample-thumb" onclick="useSample('assets/Sample-input-images/<?= $fname ?>')">
                                <img src="assets/Sample-input-images/<?= $fname ?>" alt="<?= $fname ?>">
                                <span><?= pathinfo($fname, PATHINFO_FILENAME) ?></span>
                            </button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <input type="hidden" name="sample_image" id="sampleImageInput">
                </section>

                <!-- Step 3: Logo -->
                <section class="card" id="step-logo">
                    <div class="card-label">03</div>
                    <h2 class="card-title">Logo Options</h2>

                    <div class="toggle-row">
                        <span class="toggle-label">Include logo overlay</span>
                        <label class="toggle">
                            <input type="checkbox" name="include_logo" id="logoToggle" value="1">
                            <span class="toggle-track"></span>
                        </label>
                    </div>

                    <div id="logoOptions" style="display:none;margin-top:20px">
                        <div class="field">
                            <label class="field-label">Logo style</label>
                            <div class="radio-group">
                                <label class="radio-card">
                                    <input type="radio" name="logo_style" value="dark" checked>
                                    <span>Dark</span>
                                </label>
                                <label class="radio-card">
                                    <input type="radio" name="logo_style" value="light">
                                    <span>Light</span>
                                </label>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Step 4: Output Format -->
                <section class="card" id="step-format">
                    <div class="card-label">04</div>
                    <h2 class="card-title">Output Format</h2>

                    <div class="format-grid">
                        <label class="format-card">
                            <input type="radio" name="output_format" value="1080x1080" checked>
                            <div class="format-visual sq"></div>
                            <span class="format-name">Square</span>
                            <span class="format-size">1080 × 1080</span>
                            <span class="format-use">Instagram Post</span>
                        </label>
                        <label class="format-card">
                            <input type="radio" name="output_format" value="1080x1350">
                            <div class="format-visual port"></div>
                            <span class="format-name">Portrait</span>
                            <span class="format-size">1080 × 1350</span>
                            <span class="format-use">Instagram Post</span>
                        </label>
                        <label class="format-card">
                            <input type="radio" name="output_format" value="1080x1920">
                            <div class="format-visual story"></div>
                            <span class="format-name">Story</span>
                            <span class="format-size">1080 × 1920</span>
                            <span class="format-use">Instagram Story</span>
                        </label>
                    </div>
                </section>

            </div>

            <!-- Submit bar -->
            <div class="submit-bar">
                <div class="submit-summary" id="submitSummary">
                    Select brand and dealerships to generate
                </div>
                <button type="submit" class="submit-btn" id="submitBtn" disabled>
                    <span>Generate Creatives</span>
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
                </button>
            </div>
        </form>
    </main>
</div>

<div id="processingOverlay" class="overlay" style="display:none">
    <div class="overlay-box">
        <div class="spinner"></div>
        <p class="overlay-title">Generating Creatives</p>
        <p class="overlay-sub" id="overlayStatus">Processing your request…</p>
    </div>
</div>

<script src="js/app.js"></script>
</body>
</html>
