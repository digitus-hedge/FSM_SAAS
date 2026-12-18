<?php

namespace App\Support;

/** Small inline SVG charts of the platform console dashboard. Numbers only go into the markup, text is escaped. */
class PlatformCharts
{
    /** A line chart with an area, y ticks and a few x labels. */
    public static function line(array $values, array $labels, int $w = 700, int $h = 220, int $ticks = 4): string
    {
        $max = max(1, max($values));
        $step = self::niceStep($max / $ticks);
        $top = $step * $ticks;
        $l = 34; $r = 10; $t = 10; $b = 24;
        $iw = $w - $l - $r; $ih = $h - $t - $b;
        $n = max(1, count($values) - 1);
        $pts = [];
        foreach ($values as $i => $v) {
            $pts[] = [round($l + $iw * $i / $n, 1), round($t + $ih - $ih * $v / $top, 1)];
        }
        $d = 'M' . implode(' L', array_map(fn ($p) => $p[0] . ' ' . $p[1], $pts));
        $area = $d . ' L' . end($pts)[0] . ' ' . ($t + $ih) . ' L' . $pts[0][0] . ' ' . ($t + $ih) . ' Z';
        $svg = '<svg class="pfch" viewBox="0 0 ' . $w . ' ' . $h . '" preserveAspectRatio="none" role="img">';
        for ($k = 0; $k <= $ticks; $k++) {
            $y = round($t + $ih - $ih * $k / $ticks, 1);
            $svg .= '<line x1="' . $l . '" x2="' . ($w - $r) . '" y1="' . $y . '" y2="' . $y . '" class="g"/><text x="' . ($l - 6) . '" y="' . ($y + 3) . '" text-anchor="end">' . (int) round($step * $k) . '</text>';
        }
        $cnt = count($labels);
        foreach ([0, intdiv($cnt - 1, 3), intdiv(2 * ($cnt - 1), 3), $cnt - 1] as $i) {
            if (isset($labels[$i], $pts[$i])) {
                $svg .= '<text x="' . $pts[$i][0] . '" y="' . ($h - 6) . '" text-anchor="' . ($i === 0 ? 'start' : ($i === $cnt - 1 ? 'end' : 'middle')) . '">' . e($labels[$i]) . '</text>';
            }
        }
        $svg .= '<path d="' . $area . '" class="ar"/><path d="' . $d . '" class="ln"/>';
        $last = end($pts);
        $svg .= '<circle cx="' . $last[0] . '" cy="' . $last[1] . '" r="3.5" class="dt"/></svg>';

        return $svg;
    }

    public static function spark(array $values, int $w = 290, int $h = 46): string
    {
        $min = min($values); $max = max($values); $span = max(0.0001, $max - $min);
        $n = max(1, count($values) - 1);
        $pts = [];
        foreach ($values as $i => $v) {
            $pts[] = [round(4 + ($w - 8) * $i / $n, 1), round(4 + ($h - 8) - ($h - 8) * ($v - $min) / $span, 1)];
        }
        $d = 'M' . implode(' L', array_map(fn ($p) => $p[0] . ' ' . $p[1], $pts));
        $last = end($pts);

        return '<svg class="pfsp" viewBox="0 0 ' . $w . ' ' . $h . '" preserveAspectRatio="none"><path d="' . $d . ' L' . $last[0] . ' ' . $h . ' L' . $pts[0][0] . ' ' . $h . ' Z" class="ar"/><path d="' . $d . '" class="ln"/><circle cx="' . $last[0] . '" cy="' . $last[1] . '" r="3" class="dt"/></svg>';
    }

    /** A ring of a percentage with text in the middle. */
    public static function ring(float $pct, string $text, int $size = 100, string $color = '#8FA8F0'): string
    {
        $r = $size / 2 - 8; $c = 2 * M_PI * $r; $pct = max(0, min(100, $pct));

        return '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 ' . $size . ' ' . $size . '"><circle cx="' . $size / 2 . '" cy="' . $size / 2 . '" r="' . $r . '" fill="none" stroke="var(--xs3)" stroke-width="9"/><circle cx="' . $size / 2 . '" cy="' . $size / 2 . '" r="' . $r . '" fill="none" stroke="' . $color . '" stroke-width="9" stroke-linecap="round" stroke-dasharray="' . round($c * $pct / 100, 1) . ' ' . round($c, 1) . '" transform="rotate(-90 ' . $size / 2 . ' ' . $size / 2 . ')"/><text x="' . $size / 2 . '" y="' . ($size / 2 + 5) . '" text-anchor="middle" class="rt">' . e($text) . '</text></svg>';
    }

    /** @param array<int,array{name:string,count:int,color:string}> $segs */
    public static function donut(array $segs, int $size = 120, int $th = 15): string
    {
        $total = max(1, array_sum(array_column($segs, 'count')));
        $r = ($size - $th) / 2; $c = 2 * M_PI * $r; $off = 0;
        $svg = '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 ' . $size . ' ' . $size . '"><circle cx="' . $size / 2 . '" cy="' . $size / 2 . '" r="' . $r . '" fill="none" stroke="var(--xs2)" stroke-width="' . $th . '"/>';
        foreach ($segs as $s) {
            $len = $c * $s['count'] / $total;
            $svg .= '<circle cx="' . $size / 2 . '" cy="' . $size / 2 . '" r="' . $r . '" fill="none" stroke="' . e($s['color']) . '" stroke-width="' . $th . '" stroke-dasharray="' . round($len, 1) . ' ' . round($c - $len, 1) . '" stroke-dashoffset="' . round(-$off, 1) . '" transform="rotate(-90 ' . $size / 2 . ' ' . $size / 2 . ')"/>';
            $off += $len;
        }

        return $svg . '<text x="' . $size / 2 . '" y="' . ($size / 2 + 2) . '" text-anchor="middle" class="rt">' . array_sum(array_column($segs, 'count')) . '</text><text x="' . $size / 2 . '" y="' . ($size / 2 + 16) . '" text-anchor="middle" class="rs">tenants</text></svg>';
    }

    private static function niceStep(float $raw): float
    {
        $raw = max($raw, 1);
        $p = 10 ** floor(log10($raw));
        foreach ([1, 2, 2.5, 5, 10] as $m) {
            if ($m * $p >= $raw) {
                return $m * $p;
            }
        }

        return 10 * $p;
    }
}
