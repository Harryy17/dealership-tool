# Dealership Creative Automation Tool

A web-based tool for automating the generation of dealership marketing creatives.

## Features

- **Brand → Dealership Mapping** — Select a brand and dynamically load its dealerships
- **Multi-select Bulk Generation** — Generate creatives for multiple dealerships at once
- **3 Output Formats** — Square (1080×1080), Portrait (1080×1350), Story (1080×1920)
- **Logo Toggle** — Include/exclude dealer logo with dark or light variant
- **Background Upload** — Upload any JPG/PNG background or pick from sample images
- **ZIP Download** — Download all generated creatives in one click
- **Admin Panel** — Add/edit/delete brands and dealerships, upload panel & logo assets via UI
- **AI Smart Placement** — See AI Features section below

---

## Tech Stack

- **Backend**: PHP 7.4+ with GD image library
- **Database**: MySQL 5.7+ / MariaDB 10+
- **Frontend**: Vanilla HTML / CSS / JS (no framework)
- **Server**: Apache / Nginx (XAMPP supported)

---

## Setup Instructions

### Requirements

- PHP 7.4+ with extensions: `gd`, `pdo_mysql`, `zip`
- MySQL 5.7+ or MariaDB 10+
- Apache or Nginx web server (XAMPP works perfectly)

### 1. Extract the project

Place the folder inside your web root:
```
C:\xampp\htdocs\dealership-tool\
```

### 2. Enable GD in php.ini

Open XAMPP → Apache → Config → PHP (php.ini)  
Find and uncomment:
```ini
extension=gd
```
Then restart Apache.

### 3. Set up the database

- Open **http://localhost/phpmyadmin**
- Create a database named `dealership_tool`
- Click the **SQL** tab, paste the contents of `sql/database.sql`, click **Go**

### 4. Configure credentials (if needed)

Edit `src/config.php`:
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'dealership_tool');
define('DB_USER', 'root');
define('DB_PASS', '');      // default XAMPP has no password
```

### 5. Open the app

**http://localhost/dealership-tool/public/**

---

## Default Admin Credentials

| Field    | Value      |
|----------|------------|
| Username | `admin`    |
| Password | `password` |

> **Important:** Change the password immediately after first login.

---

## AI / Automation Features

### 🤖 Feature 1 — Smart Panel Placement (Text & Subject Avoidance)

**The problem:** Placing the dealership panel at a fixed bottom position often covers
the car, a person's face, or any promotional text already in the background photo.

**The solution** (`src/generator.php` → `aiSmartPanelY()`):

The engine evaluates **10+ candidate Y positions** across the lower half of the image
and assigns each a **composite score**:

```
score = (brightness × 0.4) + (edge_density × 0.6)
```

- **Brightness score** — darker regions score lower (preferred). Dark areas
  are typically sky, floor, or shadow — safe regions for panel overlay.

- **Edge density score** — computed using a **Sobel gradient operator**
  (`regionEdgeDensity()`). This detects high-frequency regions: text, faces,
  car bodywork details, logos. These regions are *penalised* with a 60 % weight.

The panel is placed at the Y coordinate with the **lowest combined score** —
meaning the **darkest and smoothest** strip of the image — so it never
obscures text or the main photographic subject.

```
regionEdgeDensity() — Sobel edge detection:
  Gx = pixelLuma(x+1, y) − pixelLuma(x−1, y)   ← horizontal gradient
  Gy = pixelLuma(x, y+1) − pixelLuma(x, y−1)   ← vertical gradient
  magnitude = √(Gx² + Gy²)                       ← edge strength
  High magnitude → text or object boundary → panel placement penalised
```

### 🤖 Feature 2 — Smart Cover Background Scaling

Background is scaled using a **"cover" strategy**: scaled uniformly so neither
dimension is smaller than the output canvas, then centre-cropped.  
No white space, no letter-boxing, no distortion — regardless of input aspect ratio.

### 🤖 Feature 3 — Auto Logo Scaling & Placement

The logo is proportionally scaled to fit a `18% × 10%` bounding box of the
canvas, then anchored **top-right with a 24px margin** — always clear of the
panel area. PNG alpha transparency is preserved for clean blending.

---

## Asset Structure

```
public/assets/
├── Dealership-panels/
│   ├── Tata-dealers/
│   │   └── Bellad-tata/
│   │       ├── template.png      ← 1080×1080 square panel
│   │       ├── template1.png     ← 1080×1350 / 1080×1920 portrait panel
│   │       ├── logo-dark.png
│   │       └── logo-light.png
│   └── Vw-dealers/
│       ├── VW-Autobhan/
│       └── VW-Hubli/
├── Logos/
└── Sample-input-images/
```

> **Tip:** You don't need to manually copy assets. Use the **Admin → Edit Dealership**
> UI to upload panel and logo files directly through the browser. Files are
> automatically saved to the correct folder and paths updated in the database.

---

## Admin Panel — Managing Assets

1. Go to **Admin** in the sidebar
2. **Add a Brand** (e.g. Honda, Kia)
3. **Add a Dealership** under that brand
4. Click **Edit** next to the dealership
5. Upload:
   - Square Panel (1080×1080) — used for Instagram Post square format
   - Portrait Panel — used for Portrait (1080×1350) and Story (1080×1920)
   - Dark Logo — displayed on light backgrounds
   - Light Logo — displayed on dark backgrounds
6. Click **Save Changes** — files are saved and the database is updated instantly

---

## Project Structure

```
dealership-tool/
├── public/                  ← Web root
│   ├── index.php            ← Main generator UI
│   ├── login.php / logout.php
│   ├── generate.php         ← Form handler + image composition engine
│   ├── results.php          ← Output preview + download
│   ├── jobs.php             ← Job history
│   ├── admin.php            ← Brand/dealer/asset management
│   ├── download.php         ← Secure file download
│   ├── api/
│   │   └── dealerships.php  ← JSON API: dynamic dealer load by brand
│   ├── css/app.css
│   ├── js/app.js
│   ├── assets/              ← Panels, logos, sample images
│   ├── uploads/             ← User-uploaded background images
│   └── generated/           ← Output images + ZIP bundles
├── src/
│   ├── config.php           ← DB credentials + path constants
│   ├── db.php               ← PDO connection
│   ├── auth.php             ← Session-based login
│   └── generator.php        ← AI image composition engine (GD)
└── sql/
    └── database.sql         ← Full schema + seed data
```

---

## Output Formats

| Format | Dimensions | Use Case |
|--------|-----------|----------|
| Square | 1080 × 1080 | Instagram Feed Post |
| Portrait | 1080 × 1350 | Instagram Feed Post (tall) |
| Story | 1080 × 1920 | Instagram / Facebook Story |
"# dealership-tool" 
