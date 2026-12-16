<?php

namespace App\Libraries;

/**
 * Cutting size of a piece from its finished size (the size the customer enters).
 *
 * Each edged side takes that edging's allowance (edging.optimize_thickness, mm) off the
 * size it runs across: edging on the length sides (L1 top, L2 bottom) makes the piece
 * wider, so it comes off the width; edging on the width sides (W1, W2) comes off the length.
 * Sides without edging take nothing off.
 *
 * Example: 200 x 200 with 0.5 mm allowance on all four sides is cut at 199 x 199.
 */
class EdgeAllowance
{
    /**
     * @param array<string, int|null> $sides     edging id per side: length1, length2, width1, width2
     * @param array<int, float>       $allowance edging id => mm taken off per edged side
     *
     * @return array{length: float, width: float}
     */
    public static function cutSize(float $length, float $width, array $sides, array $allowance): array
    {
        $off = static fn (string $side): float => ! empty($sides[$side]) ? max(0.0, (float) ($allowance[(int) $sides[$side]] ?? 0)) : 0.0;

        $cutLength = $length - $off('width1') - $off('width2');
        $cutWidth  = $width - $off('length1') - $off('length2');

        // Never cut a piece to nothing because of a mistyped allowance.
        return [
            'length' => round($cutLength > 0 ? $cutLength : $length, 2),
            'width'  => round($cutWidth > 0 ? $cutWidth : $width, 2),
        ];
    }
}
