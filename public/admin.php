<?php
session_start();
require_once '../src/config.php';
require_once '../src/db.php';
require_once '../src/auth.php';
if (!isLoggedIn()) { header('Location: login.php'); exit; }

$db  = getDB();
$msg = '';
$msgType = 'success';

/* ── Helpers ────────────────────────────────────────────── */
function saveAsset(array $fileArr, string $destDir, string $baseName): ?string
{
    if (empty($fileArr['tmp_name']) || $fileArr['error'] !== UPLOAD_ERR_OK) return null;
    $mime = mime_content_type($fileArr['tmp_name']);
    if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'image/gif'])) return null;
    $ext  = match($mime) { 'image/jpeg' => 'jpg', 'image/webp' => 'webp', 'image/gif' => 'gif', default => 'png' };
    if (!is_dir($destDir)) mkdir($destDir, 0775, true);
    $filename = $baseName . '.' . $ext;
    move_uploaded_file($fileArr['tmp_name'], $destDir . $filename);
    return $filename;
}

/* ── POST Handlers ───────────────────────────────────────── */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    /* Add brand */
    if ($action === 'add_brand') {
        $name = trim($_POST['brand_name'] ?? '');
        $slug = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $name));
        if ($name) {
            $db->prepare("INSERT INTO brands (name, slug) VALUES (?,?)")->execute([$name, $slug]);
            $msg = "Brand added: $name";
        }

    /* Add dealership (basic — no files yet, use Edit to upload assets) */
    } elseif ($action === 'add_dealership') {
        $brandId = (int) $_POST['brand_id'];
        $name    = trim($_POST['dealer_name'] ?? '');
        $slug    = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $name));
        if ($brandId && $name) {
            $db->prepare("INSERT INTO dealerships (brand_id, name, slug, panel_path_square, panel_path_portrait, logo_dark_path, logo_light_path) VALUES (?,?,?,?,?,?,?)")
               ->execute([$brandId, $name, $slug, '', '', '', '']);
            $msg = "Dealership added: $name — now click Edit to upload its panel & logo assets.";
        }

    /* Edit dealership (name, brand, panel + logo uploads) */
    } elseif ($action === 'edit_dealership') {
        $id      = (int) $_POST['id'];
        $brandId = (int) $_POST['brand_id'];
        $name    = trim($_POST['dealer_name'] ?? '');
        $slug    = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $name));

        // Fetch brand for folder naming
        $brand = $db->prepare("SELECT slug, name FROM brands WHERE id=?");
        $brand->execute([$brandId]);
        $brand = $brand->fetch(PDO::FETCH_ASSOC);

        // Fetch existing paths so unchanged files keep their path
        $existing = $db->prepare("SELECT * FROM dealerships WHERE id=?");
        $existing->execute([$id]);
        $existing = $existing->fetch(PDO::FETCH_ASSOC);

        $paths = [
            'panel_path_square'   => $existing['panel_path_square']   ?? '',
            'panel_path_portrait' => $existing['panel_path_portrait'] ?? '',
            'logo_dark_path'      => $existing['logo_dark_path']      ?? '',
            'logo_light_path'     => $existing['logo_light_path']     ?? '',
        ];

        if ($brand) {
            // Build folder: assets/Dealership-panels/{Brand}-dealers/{Dealer-slug}/
            $brandFolder  = ucfirst($brand['slug']) . '-dealers';
            $dealerFolder = preg_replace('/[^a-zA-Z0-9_\-]/', '-', $name);
            $relDir       = 'assets' . DIRECTORY_SEPARATOR . 'Dealership-panels' . DIRECTORY_SEPARATOR . $brandFolder . DIRECTORY_SEPARATOR . $dealerFolder . DIRECTORY_SEPARATOR;
            $absDir       = BASE_PATH . DIRECTORY_SEPARATOR . $relDir;

            // Upload each asset if provided
            $uploads = [
                'panel_square'   => ['db' => 'panel_path_square',   'base' => 'template'],
                'panel_portrait' => ['db' => 'panel_path_portrait', 'base' => 'template1'],
                'logo_dark'      => ['db' => 'logo_dark_path',      'base' => 'logo-dark'],
                'logo_light'     => ['db' => 'logo_light_path',     'base' => 'logo-light'],
            ];

            foreach ($uploads as $field => $cfg) {
                if (!empty($_FILES[$field]['tmp_name'])) {
                    $saved = saveAsset($_FILES[$field], $absDir, $cfg['base']);
                    if ($saved) {
                        // Store as web-relative path (forward slashes)
                        $paths[$cfg['db']] = str_replace('\\', '/', $relDir) . $saved;
                    }
                }
            }
        }

        $db->prepare("UPDATE dealerships SET brand_id=?, name=?, slug=?, panel_path_square=?, panel_path_portrait=?, logo_dark_path=?, logo_light_path=? WHERE id=?")
           ->execute([$brandId, $name, $slug, $paths['panel_path_square'], $paths['panel_path_portrait'], $paths['logo_dark_path'], $paths['logo_light_path'], $id]);

        $msg = "Dealership updated: $name";

    /* Delete brand */
    } elseif ($action === 'delete_brand') {
        $id = (int) $_POST['id'];
        $db->prepare("DELETE FROM brands WHERE id=?")->execute([$id]);
        $msg = 'Brand deleted.';

    /* Delete dealership */
    } elseif ($action === 'delete_dealer') {
        $id = (int) $_POST['id'];
        $db->prepare("DELETE FROM dealerships WHERE id=?")->execute([$id]);
        $msg = 'Dealership deleted.';
    }

    header('Location: admin.php?msg=' . urlencode($msg));
    exit;
}

$msg     = htmlspecialchars($_GET['msg'] ?? '');
$brands  = $db->query("SELECT * FROM brands ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
$dealers = $db->query("SELECT d.*, b.name as brand_name, b.slug as brand_slug FROM dealerships d JOIN brands b ON d.brand_id = b.id ORDER BY b.name, d.name")->fetchAll(PDO::FETCH_ASSOC);

// For edit modal: which dealer is being edited?
$editId = (int)($_GET['edit'] ?? 0);
$editDealer = null;
if ($editId) {
    foreach ($dealers as $d) { if ((int)$d['id'] === $editId) { $editDealer = $d; break; } }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin – Dealership Creative Studio</title>
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=DM+Sans:wght@300;400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/app.css">
    <style>
        /* ── Modal ───────────────────────────────────────── */
        .modal-backdrop{position:fixed;inset:0;background:rgba(0,0,0,.72);z-index:1000;display:flex;align-items:center;justify-content:center;padding:20px}
        .modal-box{background:var(--surface);border:1px solid var(--border);border-radius:16px;width:100%;max-width:600px;max-height:90vh;overflow-y:auto;padding:32px}
        .modal-title{font-size:20px;font-weight:700;color:var(--text);margin-bottom:24px}
        .modal-grid{display:grid;grid-template-columns:1fr 1fr;gap:16px}
        .upload-field{background:var(--bg);border:1px solid var(--border);border-radius:10px;padding:14px;transition:.2s}
        .upload-field:hover{border-color:var(--accent)}
        .upload-field label{display:block;font-size:11px;font-weight:600;color:var(--accent);text-transform:uppercase;letter-spacing:.06em;margin-bottom:8px}
        .upload-field input[type=file]{width:100%;font-size:12px;color:var(--text-muted);cursor:pointer}
        .upload-field input[type=file]::file-selector-button{background:var(--accent);color:#000;border:none;border-radius:6px;padding:5px 12px;font-size:11px;font-weight:700;cursor:pointer;margin-right:10px}
        .asset-status{font-size:11px;margin-top:6px;padding:4px 8px;border-radius:4px;display:inline-block}
        .asset-ok{background:rgba(198,241,53,.12);color:var(--accent)}
        .asset-missing{background:rgba(239,68,68,.12);color:#f87171}
        .modal-actions{display:flex;gap:12px;margin-top:24px;justify-content:flex-end}
        .cancel-btn{background:transparent;border:1px solid var(--border);color:var(--text-muted);padding:10px 20px;border-radius:8px;cursor:pointer;font-size:14px;text-decoration:none;display:inline-flex;align-items:center}
        .cancel-btn:hover{border-color:var(--text-muted)}

        /* ── Table improvements ──────────────────────────── */
        .asset-dot{width:8px;height:8px;border-radius:50%;display:inline-block;margin-right:4px}
        .dot-ok{background:#4ade80}
        .dot-miss{background:#f87171}
        .edit-btn{background:transparent;border:1px solid var(--accent);color:var(--accent);padding:5px 14px;border-radius:6px;font-size:12px;font-weight:600;cursor:pointer;text-decoration:none;display:inline-block;transition:.2s}
        .edit-btn:hover{background:var(--accent);color:#000}
        .admin-note{background:rgba(198,241,53,.08);border:1px solid rgba(198,241,53,.25);border-radius:8px;padding:12px 16px;font-size:13px;color:var(--text-muted);margin-bottom:20px}
        .admin-note strong{color:var(--accent)}
    </style>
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
            <a href="jobs.php" class="nav-item">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
                Job History
            </a>
            <a href="admin.php" class="nav-item active">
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
            <h1 class="page-title">Admin Panel</h1>
            <p class="page-sub">Manage brands, dealerships and their assets</p>
        </header>

        <?php if ($msg): ?>
        <div style="background:var(--accent-dim);border:1px solid var(--accent);border-radius:8px;color:var(--accent);padding:12px 18px;margin-bottom:24px;font-size:14px">
            <?= $msg ?>
        </div>
        <?php endif; ?>

        <!-- ── Brands ──────────────────────────────────────── -->
        <div class="admin-section">
            <div class="card">
                <h2 class="card-title">Brands</h2>
                <table class="admin-table">
                    <thead><tr><th>ID</th><th>Name</th><th>Slug</th><th>Dealers</th><th></th></tr></thead>
                    <tbody>
                        <?php foreach ($brands as $b):
                            $count = 0;
                            foreach ($dealers as $d) { if ($d['brand_id'] == $b['id']) $count++; }
                        ?>
                        <tr>
                            <td><?= $b['id'] ?></td>
                            <td><?= htmlspecialchars($b['name']) ?></td>
                            <td style="color:var(--text-muted);font-size:12px;font-family:monospace"><?= htmlspecialchars($b['slug']) ?></td>
                            <td style="color:var(--text-muted)"><?= $count ?></td>
                            <td>
                                <form method="POST" onsubmit="return confirm('Delete this brand and all its dealerships?')">
                                    <input type="hidden" name="action" value="delete_brand">
                                    <input type="hidden" name="id" value="<?= $b['id'] ?>">
                                    <button type="submit" class="delete-btn">Delete</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <form method="POST" class="add-form">
                    <input type="hidden" name="action" value="add_brand">
                    <input type="text" name="brand_name" class="login-input" placeholder="Brand name (e.g. Honda)" required>
                    <button type="submit" class="add-btn">Add Brand</button>
                </form>
            </div>
        </div>

        <!-- ── Dealerships ────────────────────────────────── -->
        <div class="admin-section">
            <div class="card">
                <h2 class="card-title">Dealerships</h2>
                <div class="admin-note">
                    <strong>💡 How to set up assets:</strong> After adding a dealership, click <strong>Edit</strong> to upload its panel images and logos. Without assets, creatives cannot be generated.
                </div>
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>ID</th><th>Brand</th><th>Name</th>
                            <th>Square Panel</th><th>Portrait Panel</th><th>Dark Logo</th><th>Light Logo</th>
                            <th colspan="2"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($dealers as $d):
                            function assetBadge(string $path): string {
                                if (!$path) return '<span class="asset-dot dot-miss"></span><span style="color:#f87171;font-size:11px">Missing</span>';
                                $full = BASE_PATH . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path);
                                $ok   = file_exists($full);
                                return $ok
                                    ? '<span class="asset-dot dot-ok"></span><span style="color:#4ade80;font-size:11px">OK</span>'
                                    : '<span class="asset-dot dot-miss"></span><span style="color:#f87171;font-size:11px">No file</span>';
                            }
                        ?>
                        <tr>
                            <td><?= $d['id'] ?></td>
                            <td><?= htmlspecialchars($d['brand_name']) ?></td>
                            <td><?= htmlspecialchars($d['name']) ?></td>
                            <td><?= assetBadge($d['panel_path_square']) ?></td>
                            <td><?= assetBadge($d['panel_path_portrait']) ?></td>
                            <td><?= assetBadge($d['logo_dark_path']) ?></td>
                            <td><?= assetBadge($d['logo_light_path']) ?></td>
                            <td>
                                <a href="admin.php?edit=<?= $d['id'] ?>" class="edit-btn">Edit</a>
                            </td>
                            <td>
                                <form method="POST" onsubmit="return confirm('Delete this dealership?')">
                                    <input type="hidden" name="action" value="delete_dealer">
                                    <input type="hidden" name="id" value="<?= $d['id'] ?>">
                                    <button type="submit" class="delete-btn">Delete</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($dealers)): ?>
                        <tr><td colspan="9" style="text-align:center;color:var(--text-muted);padding:30px">No dealerships yet.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>

                <form method="POST" class="add-form">
                    <input type="hidden" name="action" value="add_dealership">
                    <div class="select-wrap">
                        <select name="brand_id" class="field-select" required>
                            <option value="">Select Brand</option>
                            <?php foreach ($brands as $b): ?>
                            <option value="<?= $b['id'] ?>"><?= htmlspecialchars($b['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <input type="text" name="dealer_name" class="login-input" placeholder="Dealership name (e.g. VW Apple)" required>
                    <button type="submit" class="add-btn">Add Dealership</button>
                </form>
            </div>
        </div>
    </main>
</div>

<!-- ── Edit Dealership Modal ────────────────────────────── -->
<?php if ($editDealer): ?>
<div class="modal-backdrop" id="editModal">
    <div class="modal-box">
        <div class="modal-title">✏️ Edit Dealership — <?= htmlspecialchars($editDealer['name']) ?></div>

        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="action" value="edit_dealership">
            <input type="hidden" name="id" value="<?= $editDealer['id'] ?>">

            <!-- Basic info -->
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:20px">
                <div>
                    <label class="field-label">Brand</label>
                    <div class="select-wrap">
                        <select name="brand_id" class="field-select" required>
                            <?php foreach ($brands as $b): ?>
                            <option value="<?= $b['id'] ?>" <?= $b['id'] == $editDealer['brand_id'] ? 'selected' : '' ?>><?= htmlspecialchars($b['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="field-label">Dealership Name</label>
                    <input type="text" name="dealer_name" class="login-input" style="width:100%;margin:0" value="<?= htmlspecialchars($editDealer['name']) ?>" required>
                </div>
            </div>

            <!-- Asset uploads -->
            <p class="field-label" style="margin-bottom:12px">Panel & Logo Assets <span style="color:var(--text-muted);font-weight:400">(upload to replace; leave blank to keep existing)</span></p>
            <div class="modal-grid">

                <div class="upload-field">
                    <label>📐 Square Panel (1080×1080)</label>
                    <?php if ($editDealer['panel_path_square']): ?>
                    <span class="asset-status asset-ok">✅ File exists</span>
                    <?php else: ?>
                    <span class="asset-status asset-missing">❌ Not uploaded yet</span>
                    <?php endif; ?>
                    <input type="file" name="panel_square" accept="image/png,image/jpeg" style="margin-top:8px">
                </div>

                <div class="upload-field">
                    <label>📏 Portrait Panel (1080×1350 / Story)</label>
                    <?php if ($editDealer['panel_path_portrait']): ?>
                    <span class="asset-status asset-ok">✅ File exists</span>
                    <?php else: ?>
                    <span class="asset-status asset-missing">❌ Not uploaded yet</span>
                    <?php endif; ?>
                    <input type="file" name="panel_portrait" accept="image/png,image/jpeg" style="margin-top:8px">
                </div>

                <div class="upload-field">
                    <label>🌑 Dark Logo (for light backgrounds)</label>
                    <?php if ($editDealer['logo_dark_path']): ?>
                    <span class="asset-status asset-ok">✅ File exists</span>
                    <?php else: ?>
                    <span class="asset-status asset-missing">❌ Not uploaded yet</span>
                    <?php endif; ?>
                    <input type="file" name="logo_dark" accept="image/png,image/jpeg,image/webp" style="margin-top:8px">
                </div>

                <div class="upload-field">
                    <label>🌕 Light Logo (for dark backgrounds)</label>
                    <?php if ($editDealer['logo_light_path']): ?>
                    <span class="asset-status asset-ok">✅ File exists</span>
                    <?php else: ?>
                    <span class="asset-status asset-missing">❌ Not uploaded yet</span>
                    <?php endif; ?>
                    <input type="file" name="logo_light" accept="image/png,image/jpeg,image/webp" style="margin-top:8px">
                </div>

            </div>

            <!-- Current paths info -->
            <details style="margin-top:16px">
                <summary style="font-size:12px;color:var(--text-muted);cursor:pointer">Current file paths (click to expand)</summary>
                <div style="margin-top:8px;font-size:11px;font-family:monospace;color:var(--text-muted);line-height:2">
                    Square: <?= $editDealer['panel_path_square'] ?: '<em>empty</em>' ?><br>
                    Portrait: <?= $editDealer['panel_path_portrait'] ?: '<em>empty</em>' ?><br>
                    Logo Dark: <?= $editDealer['logo_dark_path'] ?: '<em>empty</em>' ?><br>
                    Logo Light: <?= $editDealer['logo_light_path'] ?: '<em>empty</em>' ?>
                </div>
            </details>

            <div class="modal-actions">
                <a href="admin.php" class="cancel-btn">Cancel</a>
                <button type="submit" class="add-btn" style="margin:0">💾 Save Changes</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

</body>
</html>
