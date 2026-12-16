<?php

namespace App\Libraries;

/**
 * One cutting layout as MaxCut presents it: panels in cutting order, a symbol per
 * part (A, B, C... starting again on every layout), the sheet cut length, and a
 * vector drawing (SVG) for the screen and the Job Layout PDF. No images are made.
 *
 * Cutting order and cut length come from the layout's guillotine cut tree, built
 * the way MaxCut cuts: alternating stages (rip, crosscut, rip...), each cut running
 * the full width of the piece it splits, waste at the end of a strip trimmed off at
 * the deepest stage. Checked on MaxCut's own MAGGIE layouts: total cut length
 * within 0.8% of MaxCut's figure.
 *
 * Board co-ordinates: x across the board width, y along its length. A piece that is
 * not rotated has its width across and its length along.
 */
final class LayoutSheet
{
    /** Gap (mm) under which two edges count as the same line. */
    private const TOL = 0.6;

    /**
     * @param array $board one entry of optimizeBoardUsage(): width, length, pieces
     *                     (optimize rows with x, y, rotated, length, width, edging flags)
     * @return array{pieces: list<array>, parts: list<array>, cut_length: float,
     *               used_area: float, waste_pct: float}
     */
    public static function describe(array $board): array
    {
        $W = (float) $board['width'];
        $L = (float) $board['length'];

        $rects = [];
        foreach (array_values($board['pieces']) as $i => $p) {
            [$dx, $dy] = self::drawnSize($p);
            $rects[] = [(float) $p['x'], (float) $p['y'], (float) $p['x'] + $dx, (float) $p['y'] + $dy, $i];
        }

        // Cut tree both ways round (rip first / crosscut first); keep the shorter.
        $best = null;
        foreach (['x', 'y'] as $first) {
            $order = [];
            $len = $rects ? self::node($rects, 0.0, 0.0, $W, $L, $first, $order) : 0.0;
            if ($best === null || $len < $best[0]) {
                $best = [$len, $order];
            }
        }
        [$cutLength, $order] = $best;

        // Symbols by first appearance in cutting order; one symbol per part (cutting-list row).
        $pieces = array_values($board['pieces']);
        $symbols = [];
        $parts = [];
        $inOrder = [];
        $used = 0.0;
        foreach ($order as $i) {
            $p = $pieces[$i];
            $key = (string) ($p['id'] ?? ($p['length'] . 'x' . $p['width']));
            if (!isset($symbols[$key])) {
                $symbols[$key] = self::symbol(count($symbols));
                $parts[$key] = [
                    'symbol'  => $symbols[$key],
                    'length'  => self::num($p['length']),
                    'width'   => self::num($p['width']),
                    'qty'     => 0,
                    'label'   => $p['project_label'] ?? '',
                    'edging_id' => $p['edging_id'] ?? null,
                    'edges'   => self::edges($p),
                ];
            }
            $parts[$key]['qty']++;
            [$dx, $dy] = self::drawnSize($p);
            $inOrder[] = $p + ['symbol' => $symbols[$key], 'dx' => $dx, 'dy' => $dy];
            $used += (float) $p['length'] * (float) $p['width'];
        }

        $area = $W * $L;

        return [
            'pieces'     => $inOrder,
            'parts'      => array_values($parts),
            'cut_length' => round($cutLength),
            'used_area'  => $used,
            'waste_pct'  => $area > 0 ? round((1 - $used / $area) * 100, 2) : 0.0,
        ];
    }

    /**
     * Vector drawing of a layout, MaxCut style: sheet with its size, each panel with
     * its symbol and the sizes as drawn, edged sides as dashed lines inside the panel.
     */
    public static function svg(array $described, float $W, float $L): string
    {
        $fs = max($W, $L) * 0.0165;           // text size, in board mm
        $sw = max($W, $L) * 0.0012;           // line width
        $mx = $fs * 1.9;                      // room for the length label on the left
        $my = $fs * 1.9;                      // and the width label on top
        $vw = $W + $mx + $fs * 0.6;
        $vh = $L + $my + $fs * 0.6;

        $out = sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 %s %s" width="%s" height="%s" font-family="DejaVu Sans, Arial, sans-serif">',
            self::f($vw), self::f($vh), self::f($vw), self::f($vh)
        );
        $out .= sprintf('<rect x="%s" y="%s" width="%s" height="%s" fill="#ffffff" stroke="#333333" stroke-width="%s"/>',
            self::f($mx), self::f($my), self::f($W), self::f($L), self::f($sw * 1.6));
        $out .= self::text($mx + $W / 2, $my - $fs * 0.55, self::num($W) . ' mm', $fs, '#333333');
        $out .= self::text($mx - $fs * 0.55, $my + $L / 2, self::num($L) . ' mm', $fs, '#333333', true);

        foreach ($described['pieces'] as $p) {
            $x = $mx + (float) $p['x'];
            $y = $my + (float) $p['y'];
            $dx = $p['dx'];
            $dy = $p['dy'];
            $out .= sprintf('<rect x="%s" y="%s" width="%s" height="%s" fill="#EAF6FB" stroke="#333333" stroke-width="%s"/>',
                self::f($x), self::f($y), self::f($dx), self::f($dy), self::f($sw));

            // Edging: dashed line just inside each edged side.
            $o = min($fs * 0.35, $dx / 4, $dy / 4);
            $dash = sprintf(' stroke="#646464" stroke-width="%s" stroke-dasharray="%s,%s"', self::f($sw * 0.9), self::f($fs * 0.5), self::f($fs * 0.35));
            foreach (self::drawnEdges($p) as $side) {
                [$x1, $y1, $x2, $y2] = match ($side) {
                    'top'    => [$x + $o, $y + $o, $x + $dx - $o, $y + $o],
                    'bottom' => [$x + $o, $y + $dy - $o, $x + $dx - $o, $y + $dy - $o],
                    'left'   => [$x + $o, $y + $o, $x + $o, $y + $dy - $o],
                    'right'  => [$x + $dx - $o, $y + $o, $x + $dx - $o, $y + $dy - $o],
                };
                $out .= sprintf('<line x1="%s" y1="%s" x2="%s" y2="%s"%s/>', self::f($x1), self::f($y1), self::f($x2), self::f($y2), $dash);
            }

            // Symbol in the middle (turned on tall narrow panels), sizes where they fit.
            $cx = $x + $dx / 2;
            $cy = $y + $dy / 2;
            $sym = $fs * 1.15;
            $narrow = $dx < $sym * 1.6;
            if (($narrow ? $dy : $dx) >= $sym * 1.2 && ($narrow ? $dx : $dy) >= $sym * 0.9) {
                $out .= self::text($cx, $cy + ($narrow ? 0 : $sym * 0.35), $p['symbol'], $sym, '#089DD5', $narrow, true);
            }
            $wText = self::num($dx) . ' mm';
            $hText = self::num($dy) . ' mm';
            if ($dx >= self::textWidth($wText, $fs) + $fs && $dy >= $fs * 4.2) {
                $out .= self::text($cx, $y + $fs * 1.7, $wText, $fs * 0.85, '#333333');
            }
            if ($dy >= self::textWidth($hText, $fs) + $fs && $dx >= $fs * 4.2) {
                $out .= self::text($x + $fs * 1.3, $cy, $hText, $fs * 0.85, '#333333', true);
            }
        }

        return $out . '</svg>';
    }

    /** Grain box picture: arrow along the length, across, or a cross for no grain. */
    public static function grainSvg(string $direction): string
    {
        $arrowV = '<line x1="50" y1="12" x2="50" y2="88" stroke="#333333" stroke-width="2.5"/>'
            . '<polygon points="50,4 43,16 57,16" fill="#333333"/><polygon points="50,96 43,84 57,84" fill="#333333"/>';
        $arrowH = '<line x1="12" y1="50" x2="88" y2="50" stroke="#333333" stroke-width="2.5"/>'
            . '<polygon points="4,50 16,43 16,57" fill="#333333"/><polygon points="96,50 84,43 84,57" fill="#333333"/>';
        $inner = match ($direction) {
            'length' => $arrowV,
            'width'  => $arrowH,
            default  => $arrowV . $arrowH,
        };
        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100" width="100" height="100">' . $inner . '</svg>';
    }

    /** Sample of the dashed edging line, for the legend. */
    public static function edgingSampleSvg(): string
    {
        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 60 8" width="60" height="8">'
            . '<line x1="0" y1="4" x2="60" y2="4" stroke="#646464" stroke-width="2" stroke-dasharray="6,4"/></svg>';
    }

    // ---------------------------------------------------------------- cut tree

    /**
     * Cut length of rects within region [X0,Y0,X1,Y1], splitting on $ax first, and the
     * rect indexes appended to $order in cutting order.
     * $ax 'x' = cuts along the length at x positions (rip); 'y' = cuts across (crosscut).
     */
    private static function node(array $rs, float $X0, float $Y0, float $X1, float $Y1, string $ax, array &$order, bool $passed = false): float
    {
        $other = $ax === 'y' ? 'x' : 'y';
        [$lo, $hi] = $ax === 'y' ? [1, 3] : [0, 2];
        $groups = self::groups($rs, $lo, $hi);
        $cross = $ax === 'y' ? $X1 - $X0 : $Y1 - $Y0;   // length of a cut on this axis
        $end = $ax === 'y' ? $Y1 : $X1;

        if (count($groups) === 1) {
            $e = max(array_column($groups[0], $hi));
            $waste = $end - $e > self::TOL;
            $reg = $ax === 'y' ? [$X0, $Y0, $X1, $e] : [$X0, $Y0, $e, $Y1];

            if (count($rs) === 1) {
                $r = $rs[0];
                $order[] = $r[4];
                $otherWaste = ($other === 'y' ? $reg[3] - $r[3] : $reg[2] - $r[2]) > self::TOL;
                $otherCross = $other === 'y' ? $reg[2] - $reg[0] : $reg[3] - $reg[1];
                return ($waste ? $cross : 0.0) + ($otherWaste ? $otherCross : 0.0);
            }
            if ($passed) {
                // Not splittable either way (not a guillotine layout): list top-left first.
                usort($rs, fn ($a, $b) => [$a[1], $a[0]] <=> [$b[1], $b[0]]);
                foreach ($rs as $r) {
                    $order[] = $r[4];
                }
                return 1e12;
            }
            return ($waste ? $cross : 0.0) + self::node($rs, $reg[0], $reg[1], $reg[2], $reg[3], $other, $order, true);
        }

        $len = $cross * (count($groups) - 1);
        $last = count($groups) - 1;
        foreach ($groups as $i => $g) {
            $s = min(array_column($g, $lo));
            $e = $i === $last ? $end : max(array_column($g, $hi));   // waste after the last group is trimmed deeper
            $reg = $ax === 'y' ? [$X0, $s, $X1, $e] : [$s, $Y0, $e, $Y1];
            $len += self::node($g, $reg[0], $reg[1], $reg[2], $reg[3], $other, $order);
        }
        return $len;
    }

    /** Split rects into runs along one axis, separated wherever a full cut fits. */
    private static function groups(array $rs, int $lo, int $hi): array
    {
        usort($rs, fn ($a, $b) => $a[$lo] <=> $b[$lo]);
        $groups = [[array_shift($rs)]];
        $end = $groups[0][0][$hi];
        foreach ($rs as $r) {
            if ($r[$lo] >= $end - self::TOL) {
                $groups[] = [$r];
            } else {
                $groups[count($groups) - 1][] = $r;
            }
            $end = max($end, $r[$hi]);
        }
        return $groups;
    }

    // ---------------------------------------------------------------- helpers

    /** [size across, size along] as the piece lies on the board. */
    private static function drawnSize(array $p): array
    {
        $w = (float) $p['width'];
        $l = (float) $p['length'];
        return !empty($p['rotated']) ? [$l, $w] : [$w, $l];
    }

    /** Edged sides of a part: L1, L2 (long sides), W1, W2. */
    private static function edges(array $p): array
    {
        return array_values(array_filter(
            ['L1' => 'edging_length1', 'L2' => 'edging_length2', 'W1' => 'edging_width1', 'W2' => 'edging_width2'],
            fn ($field) => !empty($p[$field])
        ));
    }

    /** Edged sides as drawn: a length side is left/right, or top/bottom when rotated. */
    private static function drawnEdges(array $p): array
    {
        $map = !empty($p['rotated'])
            ? ['edging_length1' => 'top', 'edging_length2' => 'bottom', 'edging_width1' => 'left', 'edging_width2' => 'right']
            : ['edging_length1' => 'left', 'edging_length2' => 'right', 'edging_width1' => 'top', 'edging_width2' => 'bottom'];
        $sides = [];
        foreach ($map as $field => $side) {
            if (!empty($p[$field])) {
                $sides[] = $side;
            }
        }
        return $sides;
    }

    /** A, B, ... Z, AA, AB, ... */
    public static function symbol(int $i): string
    {
        $s = '';
        do {
            $s = chr(65 + $i % 26) . $s;
            $i = intdiv($i, 26) - 1;
        } while ($i >= 0);
        return $s;
    }

    /** 964, 548.5 — no trailing zeros. */
    public static function num($v): string
    {
        $s = number_format((float) $v, 1, '.', '');
        return str_ends_with($s, '.0') ? substr($s, 0, -2) : $s;
    }

    private static function text(float $x, float $y, string $t, float $size, string $fill, bool $turned = false, bool $bold = false): string
    {
        $weight = $bold ? ' font-weight="bold"' : '';
        $t = htmlspecialchars($t, ENT_XML1);
        if ($turned) {
            return sprintf('<text transform="translate(%s,%s) rotate(-90)" font-size="%s" fill="%s" text-anchor="middle" dominant-baseline="middle"%s>%s</text>',
                self::f($x), self::f($y), self::f($size), $fill, $weight, $t);
        }
        return sprintf('<text x="%s" y="%s" font-size="%s" fill="%s" text-anchor="middle"%s>%s</text>',
            self::f($x), self::f($y), self::f($size), $fill, $weight, $t);
    }

    private static function textWidth(string $t, float $size): float
    {
        return mb_strlen($t) * $size * 0.56;
    }

    private static function f(float $v): string
    {
        return rtrim(rtrim(number_format($v, 2, '.', ''), '0'), '.');
    }
}
