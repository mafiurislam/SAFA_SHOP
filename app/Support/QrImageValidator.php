<?php

namespace App\Support;

class QrImageValidator
{
    /**
     * Determine whether binary image contents contain a valid QR code finder structure.
     */
    public static function isValidQrImage(string $binary, string $decodedPayload = ''): bool
    {
        if ($binary === '' || ! function_exists('imagecreatefromstring')) {
            return false;
        }

        $src = @imagecreatefromstring($binary);
        if (! $src) {
            return false;
        }

        $origW = imagesx($src);
        $origH = imagesy($src);
        if ($origW < 40 || $origH < 40) {
            return false;
        }

        $maxDim = 800;
        $scale = min(1.0, $maxDim / max($origW, $origH));
        $w = max(40, (int) round($origW * $scale));
        $h = max(40, (int) round($origH * $scale));

        $img = imagecreatetruecolor($w, $h);
        imagefill($img, 0, 0, imagecolorallocate($img, 255, 255, 255));
        imagecopyresampled($img, $src, 0, 0, 0, 0, $w, $h, $origW, $origH);

        $gray = self::toGrayscaleGrid($img, $w, $h);

        // Try local block-adaptive threshold first (handles PhonePe/GPay/Paytm posters with colored headers),
        // then fallback to global Otsu threshold.
        $localThresholds = self::computeBlockThresholds($gray, $w, $h, 16);
        $centers = self::findFinderCenters($gray, $w, $h, $localThresholds, null);
        if (self::hasValidFinderTriangle($centers)) {
            return true;
        }

        $globalThreshold = self::otsuThreshold($gray, $w, $h);
        $globalCenters = self::findFinderCenters($gray, $w, $h, null, $globalThreshold);
        if (self::hasValidFinderTriangle($globalCenters)) {
            return true;
        }

        // Stylized/colored GPay or Paytm QR codes decoded in browser by jsQR may expose 2 classic corners in grayscale
        return trim($decodedPayload) !== '' && max(count($centers), count($globalCenters)) >= 2;
    }

    /**
     * Extract UPI ID and payee name from a decoded QR payload if present.
     *
     * @return array{upi_id: string, payee_name: string}
     */
    public static function parseUpiPayload(string $payload): array
    {
        $payload = trim($payload);
        if ($payload === '' || stripos($payload, 'upi://pay') !== 0) {
            return ['upi_id' => '', 'payee_name' => ''];
        }

        $query = parse_url($payload, PHP_URL_QUERY);
        if (! is_string($query) || $query === '') {
            return ['upi_id' => '', 'payee_name' => ''];
        }

        parse_str($query, $params);

        return [
            'upi_id' => trim((string) ($params['pa'] ?? '')),
            'payee_name' => trim((string) ($params['pn'] ?? '')),
        ];
    }

    /**
     * @return array<int, array<int, int>>
     */
    private static function toGrayscaleGrid(\GdImage $img, int $w, int $h): array
    {
        $grid = [];
        for ($y = 0; $y < $h; $y++) {
            $row = [];
            for ($x = 0; $x < $w; $x++) {
                $rgb = imagecolorat($img, $x, $y);
                $r = ($rgb >> 16) & 0xFF;
                $g = ($rgb >> 8) & 0xFF;
                $b = $rgb & 0xFF;
                $row[] = (int) (($r * 299 + $g * 587 + $b * 114) / 1000);
            }
            $grid[] = $row;
        }

        return $grid;
    }

    /**
     * Compute per-block midpoint thresholds using min/max luminance in each block neighborhood.
     *
     * @param  array<int, array<int, int>>  $gray
     * @return array{block: int, cols: int, rows: int, map: array<int, array<int, int>>}
     */
    private static function computeBlockThresholds(array $gray, int $w, int $h, int $blockSize): array
    {
        $cols = max(1, (int) ceil($w / $blockSize));
        $rows = max(1, (int) ceil($h / $blockSize));
        $blockAvg = [];

        for ($by = 0; $by < $rows; $by++) {
            $y0 = $by * $blockSize;
            $y1 = min($h, $y0 + $blockSize);
            for ($bx = 0; $bx < $cols; $bx++) {
                $x0 = $bx * $blockSize;
                $x1 = min($w, $x0 + $blockSize);

                $min = 255;
                $max = 0;
                $sum = 0;
                $cnt = 0;
                for ($y = $y0; $y < $y1; $y += 2) {
                    $row = $gray[$y];
                    for ($x = $x0; $x < $x1; $x += 2) {
                        $v = $row[$x];
                        if ($v < $min) {
                            $min = $v;
                        }
                        if ($v > $max) {
                            $max = $v;
                        }
                        $sum += $v;
                        $cnt++;
                    }
                }
                $avg = $cnt > 0 ? (int) ($sum / $cnt) : 128;
                $blockAvg[$by][$bx] = ($max - $min > 24) ? (int) (($min + $max) / 2) : $avg;
            }
        }

        $map = [];
        for ($by = 0; $by < $rows; $by++) {
            for ($bx = 0; $bx < $cols; $bx++) {
                $sum = 0;
                $cnt = 0;
                for ($dy = -1; $dy <= 1; $dy++) {
                    for ($dx = -1; $dx <= 1; $dx++) {
                        $ny = $by + $dy;
                        $nx = $bx + $dx;
                        if (isset($blockAvg[$ny][$nx])) {
                            $sum += $blockAvg[$ny][$nx];
                            $cnt++;
                        }
                    }
                }
                $map[$by][$bx] = $cnt > 0 ? (int) ($sum / $cnt) : 128;
            }
        }

        return ['block' => $blockSize, 'cols' => $cols, 'rows' => $rows, 'map' => $map];
    }

    /**
     * @param  array<int, array<int, int>>  $gray
     */
    private static function otsuThreshold(array $gray, int $w, int $h): int
    {
        $hist = array_fill(0, 256, 0);
        for ($y = 0; $y < $h; $y++) {
            for ($x = 0; $x < $w; $x++) {
                $hist[$gray[$y][$x]]++;
            }
        }

        $total = $w * $h;
        $sum = 0;
        for ($i = 0; $i < 256; $i++) {
            $sum += $i * $hist[$i];
        }

        $sumB = 0;
        $wB = 0;
        $maxVar = -1.0;
        $threshold = 128;

        for ($t = 0; $t < 256; $t++) {
            $wB += $hist[$t];
            if ($wB === 0) {
                continue;
            }
            $wF = $total - $wB;
            if ($wF === 0) {
                break;
            }

            $sumB += $t * $hist[$t];
            $mB = $sumB / $wB;
            $mF = ($sum - $sumB) / $wF;
            $var = (float) $wB * (float) $wF * ($mB - $mF) * ($mB - $mF);

            if ($var > $maxVar) {
                $maxVar = $var;
                $threshold = (int) round(($mB + $mF) / 2.0);
            }
        }

        return $threshold;
    }

    /**
     * Detect 2D QR finder pattern centers matching 1:1:3:1:1 horizontally and vertically.
     *
     * @param  array<int, array<int, int>>  $gray
     * @param  array{block: int, cols: int, rows: int, map: array<int, array<int, int>>}|null  $local
     * @return array<int, array{x: float, y: float, module: float}>
     */
    private static function findFinderCenters(array $gray, int $w, int $h, ?array $local, ?int $globalThreshold): array
    {
        $centers = [];
        $step = ($w > 450 || $h > 450) ? 3 : 2;
        $block = $local['block'] ?? 16;
        $map = $local['map'] ?? [];

        for ($y = 0; $y < $h; $y += $step) {
            $counts = [0, 0, 0, 0, 0];
            $state = 0;
            $row = $gray[$y];
            $by = intdiv($y, $block);

            for ($x = 0; $x < $w; $x++) {
                $th = $local !== null ? ($map[$by][intdiv($x, $block)] ?? 128) : ($globalThreshold ?? 128);
                $isDark = $row[$x] <= $th;

                if ($isDark) {
                    if (($state & 1) === 1) {
                        $state++;
                    }
                    $counts[$state]++;
                } else {
                    if (($state & 1) === 0) {
                        if ($state === 4) {
                            if (self::matchesFinderRatio($counts)) {
                                $centerX = $x - $counts[4] - $counts[3] - ($counts[2] / 2.0);
                                $moduleSize = array_sum($counts) / 7.0;
                                if (self::verifyVerticalCross($gray, $h, (int) round($centerX), $y, $local, $globalThreshold, $moduleSize)) {
                                    $centers = self::mergeCenter($centers, $centerX, (float) $y, $moduleSize);
                                }
                            }
                            $counts = [$counts[2], $counts[3], $counts[4], 1, 0];
                            $state = 3;
                        } else {
                            $state++;
                            $counts[$state]++;
                        }
                    } else {
                        $counts[$state]++;
                    }
                }
            }

            if ($state === 4 && self::matchesFinderRatio($counts)) {
                $centerX = $w - $counts[4] - $counts[3] - ($counts[2] / 2.0);
                $moduleSize = array_sum($counts) / 7.0;
                if (self::verifyVerticalCross($gray, $h, (int) round($centerX), $y, $local, $globalThreshold, $moduleSize)) {
                    $centers = self::mergeCenter($centers, $centerX, (float) $y, $moduleSize);
                }
            }
        }

        return $centers;
    }

    /**
     * @param  array<int, int>  $counts
     */
    private static function matchesFinderRatio(array $counts): bool
    {
        $total = array_sum($counts);
        if ($total < 14) {
            return false;
        }

        $module = $total / 7.0;
        $maxVar = $module * 0.55;

        return abs($module - $counts[0]) < $maxVar
            && abs($module - $counts[1]) < $maxVar
            && abs(3.0 * $module - $counts[2]) < (3.0 * $maxVar)
            && abs($module - $counts[3]) < $maxVar
            && abs($module - $counts[4]) < $maxVar;
    }

    /**
     * @param  array<int, array<int, int>>  $gray
     * @param  array{block: int, cols: int, rows: int, map: array<int, array<int, int>>}|null  $local
     */
    private static function verifyVerticalCross(array $gray, int $h, int $cx, int $cy, ?array $local, ?int $globalThreshold, float $module): bool
    {
        if ($cx < 0 || ! isset($gray[$cy][$cx])) {
            return false;
        }

        $block = $local['block'] ?? 16;
        $map = $local['map'] ?? [];
        $bx = intdiv($cx, $block);
        $isDarkAt = static function (int $y) use ($gray, $cx, $local, $map, $block, $bx, $globalThreshold): bool {
            $th = $local !== null ? ($map[intdiv($y, $block)][$bx] ?? 128) : ($globalThreshold ?? 128);

            return $gray[$y][$cx] <= $th;
        };

        if (! $isDarkAt($cy)) {
            return false;
        }

        $counts = [0, 0, 0, 0, 0];
        $i = $cy;
        while ($i >= 0 && $isDarkAt($i)) {
            $counts[2]++;
            $i--;
        }
        while ($i >= 0 && ! $isDarkAt($i)) {
            $counts[1]++;
            $i--;
        }
        while ($i >= 0 && $isDarkAt($i)) {
            $counts[0]++;
            $i--;
        }

        $i = $cy + 1;
        while ($i < $h && $isDarkAt($i)) {
            $counts[2]++;
            $i++;
        }
        while ($i < $h && ! $isDarkAt($i)) {
            $counts[3]++;
            $i++;
        }
        while ($i < $h && $isDarkAt($i)) {
            $counts[4]++;
            $i++;
        }

        if ($counts[0] === 0 || $counts[1] === 0 || $counts[3] === 0 || $counts[4] === 0) {
            return false;
        }

        if (! self::matchesFinderRatio($counts)) {
            return false;
        }

        $vModule = array_sum($counts) / 7.0;

        return abs($vModule - $module) <= max(2.5, $module * 0.5);
    }

    /**
     * @param  array<int, array{x: float, y: float, module: float}>  $centers
     * @return array<int, array{x: float, y: float, module: float}>
     */
    private static function mergeCenter(array $centers, float $x, float $y, float $module): array
    {
        foreach ($centers as $idx => $c) {
            $dist = hypot($c['x'] - $x, $c['y'] - $y);
            if ($dist < max(12.0, $module * 3.5)) {
                $centers[$idx]['x'] = ($c['x'] + $x) / 2.0;
                $centers[$idx]['y'] = ($c['y'] + $y) / 2.0;
                $centers[$idx]['module'] = ($c['module'] + $module) / 2.0;

                return $centers;
            }
        }

        $centers[] = ['x' => $x, 'y' => $y, 'module' => $module];

        return $centers;
    }

    /**
     * Verify at least three detected centers form a consistent QR L-triangle.
     *
     * @param  array<int, array{x: float, y: float, module: float}>  $centers
     */
    private static function hasValidFinderTriangle(array $centers): bool
    {
        $n = count($centers);
        if ($n < 3) {
            return false;
        }

        for ($i = 0; $i < $n - 2; $i++) {
            for ($j = $i + 1; $j < $n - 1; $j++) {
                for ($k = $j + 1; $k < $n; $k++) {
                    $mods = [$centers[$i]['module'], $centers[$j]['module'], $centers[$k]['module']];
                    $minMod = min($mods);
                    if ($minMod <= 0 || (max($mods) / $minMod) > 1.6) {
                        continue;
                    }

                    $d = [
                        hypot($centers[$i]['x'] - $centers[$j]['x'], $centers[$i]['y'] - $centers[$j]['y']),
                        hypot($centers[$j]['x'] - $centers[$k]['x'], $centers[$j]['y'] - $centers[$k]['y']),
                        hypot($centers[$i]['x'] - $centers[$k]['x'], $centers[$i]['y'] - $centers[$k]['y']),
                    ];
                    sort($d);

                    if ($d[0] < $minMod * 12) {
                        continue;
                    }

                    $legRatio = $d[1] / $d[0];
                    $hypRatio = $d[2] / ($d[0] * 1.41421356);
                    if ($legRatio <= 1.25 && $hypRatio >= 0.80 && $hypRatio <= 1.25) {
                        return true;
                    }
                }
            }
        }

        return false;
    }
}
