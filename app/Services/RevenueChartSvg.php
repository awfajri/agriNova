<?php

namespace App\Services;

class RevenueChartSvg
{
    public static function render(array $points): string
    {
        $width = 760;
        $height = 250;
        $left = 52;
        $right = 16;
        $top = 16;
        $bottom = 42;
        $plotWidth = $width - $left - $right;
        $plotHeight = $height - $top - $bottom;
        $max = max(1, ...array_map(fn (array $point) => (float) $point['amount'], $points));
        $coordinates = [];

        foreach ($points as $index => $point) {
            $x = $left + ($points === [] ? 0 : $index * $plotWidth / max(1, count($points) - 1));
            $y = $top + $plotHeight - ((float) $point['amount'] / $max * $plotHeight);
            $coordinates[] = [$x, $y];
        }

        $line = implode(' ', array_map(fn (array $position) => round($position[0], 1) . ',' . round($position[1], 1), $coordinates));
        $firstX = $coordinates[0][0] ?? $left;
        $lastX = $coordinates[count($coordinates) - 1][0] ?? $left;
        $area = $line === ''
            ? ''
            : 'M ' . $firstX . ' ' . ($top + $plotHeight) . ' L ' . str_replace(' ', ' L ', $line) . ' L ' . $lastX . ' ' . ($top + $plotHeight) . ' Z';

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="' . $width . '" height="' . $height . '" viewBox="0 0 ' . $width . ' ' . $height . '">';
        for ($i = 0; $i <= 3; $i++) {
            $y = $top + $plotHeight * $i / 3;
            $svg .= '<line x1="' . $left . '" y1="' . $y . '" x2="' . ($width - $right) . '" y2="' . $y . '" stroke="#e5ece8" stroke-width="1"/>';
        }
        if ($area !== '') {
            $svg .= '<path d="' . $area . '" fill="#d9ede3" opacity="0.8"/>';
            $svg .= '<polyline points="' . $line . '" fill="none" stroke="#1b6b4a" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>';
        }
        $stride = max(1, (int) ceil(count($points) / 6));
        foreach ($points as $index => $point) {
            if ($index % $stride !== 0 && $index !== count($points) - 1) {
                continue;
            }
            $x = $coordinates[$index][0] ?? $left;
            $label = htmlspecialchars((string) $point['label'], ENT_QUOTES, 'UTF-8');
            $svg .= '<text x="' . $x . '" y="' . ($height - 12) . '" text-anchor="middle" fill="#62736c" font-family="DejaVu Sans, sans-serif" font-size="11">' . $label . '</text>';
        }
        $svg .= '</svg>';

        return $svg;
    }
}
