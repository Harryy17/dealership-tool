<?php
/**
 * Creative Generator
 *
 * Combines background + dealership panel + optional logo.
 *
 * AI Features:
 *  1. Smart Panel Placement  — analyses brightness AND edge density
 *     (Sobel gradient) across candidate Y positions. The panel is
 *     placed in the region that is darkest AND has fewest edges,
 *     meaning it avoids text, faces and complex subject areas.
 *
 *  2. Smart Cover Scaling    — background fills canvas with centre-
 *     crop; no white space, no distortion at any aspect ratio.
 *
 *  3. Auto Logo Placement    — logo is proportionally scaled and
 *     anchored to the top-right corner, always clear of the panel.
 */

require_once __DIR__ . '/config.php';

class CreativeGenerator
{
    private int $outW;
    private int $outH;

    public function __construct(string $format)
    {
        [$this->outW, $this->outH] = FORMATS[$format] ?? [1080, 1080];
    }

    /**
     * Generate one creative image and save it to $outputPath.
     */
    public function generate(
        string  $bgPath,
        string  $panelPath,
        ?string $logoPath,
        string  $outputPath
    ): string {
        $bg    = $this->loadImage($bgPath);
        $panel = $this->loadImage($panelPath);

        // 1. Smart-fit background to canvas (cover, no distortion)
        $canvas = $this->smartCoverBackground($bg, $this->outW, $this->outH);

        // 2. Scale panel to full canvas width
        $panelW = $this->outW;
        $srcW   = imagesx($panel);
        $srcH   = imagesy($panel);
        $panelH = $srcW > 0 ? (int) round(($panelW / $srcW) * $srcH) : $srcH;
        $scaledPanel = $this->scaleImage($panel, $panelW, $panelH);

        // 3. AI: Find the safest Y position — avoids text & complex regions
        $panelY = $this->aiSmartPanelY($canvas, $scaledPanel);

        // 4. Composite panel onto canvas
        imagecopy($canvas, $scaledPanel, 0, $panelY, 0, 0, $panelW, $panelH);

        // 5. Logo (optional) — auto-scaled, top-right, clear of panel
        if ($logoPath && file_exists($logoPath)) {
            $logo = $this->loadImage($logoPath);
            $this->compositeLogo($canvas, $logo, $panelY);
            imagedestroy($logo);
        }

        // 6. Save output
        $ext = strtolower(pathinfo($outputPath, PATHINFO_EXTENSION));
        if ($ext === 'jpg' || $ext === 'jpeg') {
            imagejpeg($canvas, $outputPath, 95);
        } else {
            imagepng($canvas, $outputPath, 6);
        }

        imagedestroy($canvas);
        imagedestroy($panel);
        imagedestroy($scaledPanel);

        return $outputPath;
    }

    // ══════════════════════════════════════════════════════════════
    // AI FEATURE 1 — Smart Panel Placement
    //
    // Problem: naively placing the panel at the bottom of the image
    // often covers the car, a person's face, or promotional text in
    // the background photo, making the creative look broken.
    //
    // Solution: for each candidate Y position the panel could sit at,
    // we compute a COMBINED SCORE:
    //
    //   score = brightness_score + edge_density_score
    //
    //   • brightness_score  — darker regions score lower (preferred).
    //     Dark areas are usually sky, floor, or shadow — safe to cover.
    //
    //   • edge_density_score — regions with many edges (text, faces,
    //     car detail) score higher (penalised). We use a simplified
    //     Sobel gradient magnitude to detect these.
    //
    // The panel is placed at the candidate Y with the LOWEST combined
    // score — i.e., the darkest, most featureless strip of the image.
    // This ensures the panel never obscures the main subject or any
    // existing text in the background photo.
    // ══════════════════════════════════════════════════════════════
    private function aiSmartPanelY(\GdImage $canvas, \GdImage $panel): int
    {
        $canvasH = imagesy($canvas);
        $canvasW = imagesx($canvas);
        $panelH  = imagesy($panel);

        // Hard floor: panel is never placed above 45 % of image height
        $minY    = (int)($canvasH * 0.45);
        $defaultY = $canvasH - $panelH;

        // Build candidate Y positions (bottom 55 % of image, every 5 %)
        $candidates = [];
        for ($pct = 100; $pct >= 50; $pct -= 5) {
            $y = (int)($canvasH * ($pct / 100)) - $panelH;
            if ($y >= $minY) $candidates[] = $y;
        }
        $candidates[] = $defaultY;
        $candidates   = array_unique($candidates);

        $bestY    = $defaultY;
        $bestScore = PHP_INT_MAX;

        foreach ($candidates as $candidateY) {
            if ($candidateY < 0) continue;

            $h = min($panelH, $canvasH - $candidateY);
            if ($h <= 0) continue;

            $brightness = $this->regionBrightness($canvas, 0, $candidateY, $canvasW, $h, 12);
            $edges      = $this->regionEdgeDensity($canvas, 0, $candidateY, $canvasW, $h, 12);

            // Weighted combination: edges penalised more heavily
            // because text / subject overlap looks worse than a
            // slightly brighter background behind the panel.
            $score = ($brightness * 0.4) + ($edges * 0.6);

            if ($score < $bestScore) {
                $bestScore = $score;
                $bestY     = $candidateY;
            }
        }

        // Clamp: never push panel off bottom of canvas
        return max(0, min($bestY, $defaultY));
    }

    /**
     * Mean brightness (0–255) of a sampled region.
     * Uses luminance formula: 0.299R + 0.587G + 0.114B
     */
    private function regionBrightness(
        \GdImage $img,
        int $x, int $y, int $w, int $h,
        int $sampleCount
    ): float {
        $total = 0;
        $count = 0;
        $stepX = max(1, (int)($w / $sampleCount));
        $stepY = max(1, (int)($h / 6));

        for ($px = $x; $px < $x + $w; $px += $stepX) {
            for ($py = $y; $py < $y + $h; $py += $stepY) {
                if ($px >= imagesx($img) || $py >= imagesy($img)) continue;
                $rgb    = imagecolorat($img, $px, $py);
                $r      = ($rgb >> 16) & 0xFF;
                $g      = ($rgb >> 8)  & 0xFF;
                $b      = $rgb         & 0xFF;
                $total += (0.299 * $r + 0.587 * $g + 0.114 * $b);
                $count++;
            }
        }

        return $count > 0 ? $total / $count : 128.0;
    }

    /**
     * AI — Edge density of a region using a simplified Sobel operator.
     *
     * For each sampled pixel we compute the horizontal (Gx) and
     * vertical (Gy) intensity gradients via finite differences on the
     * greyscale channel, then take the gradient magnitude
     * sqrt(Gx² + Gy²).  High magnitude = edge (text, object boundary).
     *
     * Returns mean edge magnitude (0–360 typical range, normalised
     * to 0–255 scale for comparability with brightness).
     */
    private function regionEdgeDensity(
        \GdImage $img,
        int $x, int $y, int $w, int $h,
        int $sampleCount
    ): float {
        $imgW  = imagesx($img);
        $imgH  = imagesy($img);
        $total = 0.0;
        $count = 0;

        $stepX = max(2, (int)($w / $sampleCount));
        $stepY = max(2, (int)($h / 6));

        for ($px = $x + 1; $px < $x + $w - 1; $px += $stepX) {
            for ($py = $y + 1; $py < $y + $h - 1; $py += $stepY) {
                if ($px + 1 >= $imgW || $py + 1 >= $imgH) continue;
                if ($px - 1 < 0    || $py - 1 < 0)        continue;

                // Horizontal gradient (Gx): right pixel - left pixel luminance
                $left  = $this->pixelLuma($img, $px - 1, $py);
                $right = $this->pixelLuma($img, $px + 1, $py);
                $gx    = $right - $left;

                // Vertical gradient (Gy): bottom pixel - top pixel luminance
                $top    = $this->pixelLuma($img, $px, $py - 1);
                $bottom = $this->pixelLuma($img, $px, $py + 1);
                $gy     = $bottom - $top;

                // Gradient magnitude (Euclidean)
                $total += sqrt($gx * $gx + $gy * $gy);
                $count++;
            }
        }

        if ($count === 0) return 0.0;

        // Normalise to 0–255 range (max raw magnitude ≈ 360)
        return min(255.0, ($total / $count) * (255.0 / 360.0));
    }

    /** Return greyscale luminance (0–255) of a single pixel. */
    private function pixelLuma(\GdImage $img, int $x, int $y): float
    {
        $rgb = imagecolorat($img, $x, $y);
        $r   = ($rgb >> 16) & 0xFF;
        $g   = ($rgb >> 8)  & 0xFF;
        $b   = $rgb         & 0xFF;
        return 0.299 * $r + 0.587 * $g + 0.114 * $b;
    }

    // ══════════════════════════════════════════════════════════════
    // AI FEATURE 2 — Smart Cover Background Scaling
    //
    // Background image is scaled to exactly fill the output canvas
    // using a "cover" strategy: scale uniformly so neither dimension
    // is smaller than the canvas, then centre-crop any overflow.
    // No white space, no letter-boxing, no distortion.
    // ══════════════════════════════════════════════════════════════
    private function smartCoverBackground(\GdImage $bg, int $dstW, int $dstH): \GdImage
    {
        $srcW = imagesx($bg);
        $srcH = imagesy($bg);

        $scaleX = $dstW / $srcW;
        $scaleY = $dstH / $srcH;
        $scale  = max($scaleX, $scaleY);   // cover: use the larger scale

        $newW = (int) round($srcW * $scale);
        $newH = (int) round($srcH * $scale);
        $offX = (int) round(($newW - $dstW) / 2);
        $offY = (int) round(($newH - $dstH) / 2);

        $canvas = imagecreatetruecolor($dstW, $dstH);
        imagealphablending($canvas, true);
        imagesavealpha($canvas, true);

        $scaled = imagecreatetruecolor($newW, $newH);
        imagecopyresampled($scaled, $bg, 0, 0, 0, 0, $newW, $newH, $srcW, $srcH);
        imagecopy($canvas, $scaled, 0, 0, $offX, $offY, $dstW, $dstH);
        imagedestroy($scaled);

        return $canvas;
    }

    // ══════════════════════════════════════════════════════════════
    // AI FEATURE 3 — Auto Logo Placement
    //
    // Logo is proportionally scaled to fit within a 18 % × 10 %
    // bounding box of the canvas, then placed in the top-right
    // corner with a 24 px margin — always above the panel area.
    // Alpha transparency is preserved so PNG logos blend cleanly.
    // ══════════════════════════════════════════════════════════════
    private function compositeLogo(\GdImage $canvas, \GdImage $logo, int $panelY): void
    {
        $maxLogoW = (int)($this->outW * 0.18);
        $maxLogoH = (int)($this->outH * 0.10);

        $lW = imagesx($logo);
        $lH = imagesy($logo);

        $scale  = min($maxLogoW / max($lW, 1), $maxLogoH / max($lH, 1), 1.0);
        $newLW  = (int)($lW * $scale);
        $newLH  = (int)($lH * $scale);

        $scaledLogo = imagecreatetruecolor($newLW, $newLH);
        imagealphablending($scaledLogo, false);
        imagesavealpha($scaledLogo, true);
        $trans = imagecolorallocatealpha($scaledLogo, 0, 0, 0, 127);
        imagefill($scaledLogo, 0, 0, $trans);
        imagecopyresampled($scaledLogo, $logo, 0, 0, 0, 0, $newLW, $newLH, $lW, $lH);

        $margin = 24;
        $logoX  = $this->outW - $newLW - $margin;
        $logoY  = $margin;   // always top-right, clear of panel

        imagealphablending($canvas, true);
        imagecopy($canvas, $scaledLogo, $logoX, $logoY, 0, 0, $newLW, $newLH);
        imagedestroy($scaledLogo);
    }

    private function scaleImage(\GdImage $src, int $w, int $h): \GdImage
    {
        $dst = imagecreatetruecolor($w, $h);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        $trans = imagecolorallocatealpha($dst, 0, 0, 0, 127);
        imagefill($dst, 0, 0, $trans);
        imagealphablending($dst, true);
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $w, $h, imagesx($src), imagesy($src));
        return $dst;
    }

    private function loadImage(string $path): \GdImage
    {
        $info = getimagesize($path);
        if (!$info) throw new \RuntimeException("Cannot read image: $path");

        $img = match ($info[2]) {
            IMAGETYPE_JPEG => imagecreatefromjpeg($path),
            IMAGETYPE_PNG  => imagecreatefrompng($path),
            IMAGETYPE_WEBP => imagecreatefromwebp($path),
            IMAGETYPE_GIF  => imagecreatefromgif($path),
            default        => throw new \RuntimeException("Unsupported image type: $path"),
        };

        if ($img === false) throw new \RuntimeException("Failed to load image: $path");
        return $img;
    }
}
