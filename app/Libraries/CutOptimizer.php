<?php

namespace App\Libraries;

/**
 * Panel-saw cutting optimizer (guillotine), modelled on how MaxCut lays out a job.
 *
 * What MaxCut does (measured from its "Job Layout" report for the MAGGIE job:
 * 105 layouts, 127 sheets, 1056 panels):
 *  - every layout is guillotine: each cut runs edge to edge of the board or of the
 *    piece already cut off it, so it can be cut on a panel saw;
 *  - the saw kerf (5 mm) is left between panels, but not at the board edges, and
 *    the board edges are not trimmed;
 *  - it builds one sheet at a time and keeps the fullest layout it can find, then
 *    repeats that layout ("occurrences") while the quantities allow;
 *  - boards with grain keep every panel's length along the grain (never rotated);
 *    plain boards rotate panels freely.
 *
 * This class does the same:
 *  - For each new sheet it builds many candidate layouts (different piece orders,
 *    placement rules and cut-direction rules, plus "fill each gap with the best
 *    piece" layouts) and keeps the one that uses the most board.
 *  - That layout is repeated while every piece in it is still needed.
 *  - Kerf is handled by growing each piece and the usable sheet by one kerf, so a
 *    panel at the far edge needs no kerf and panels side by side are a kerf apart.
 *
 * Co-ordinates: x runs across the board width, y along the board length. A piece
 * that is not rotated has its width across (x) and its length along (y).
 *
 * Pure PHP, no framework calls: see App\Helpers\board_usage_helper for the app glue.
 */
final class CutOptimizer
{
    /** Bump when the algorithm changes, so cached layouts are rebuilt. */
    public const VERSION = 'guillotine-1';

    private const SORTS  = ['area', 'short', 'long', 'perimeter', 'along', 'across'];
    private const FITS   = ['baf', 'blsf'];
    private const SPLITS = ['sas', 'llas', 'slas', 'minas', 'las', 'maxas'];
    private const GAP_SCORES = ['area', 'across', 'along'];

    /** After this many seconds only the core strategies are tried, so a huge job still finishes. */
    private const TIME_BUDGET = 20.0;

    /**
     * Whole-job passes; the one needing the fewest sheets wins. Picking the fullest
     * sheet each time does not always give the fewest sheets overall, so passes differ
     * in how many shuffled orders they try per sheet and in how much they favour big
     * pieces (value = area ^ weight: above 1, a sheet that gets rid of big pieces wins
     * over one of the same fill made of small fillers, which are kept for later gaps).
     */
    private const PASSES = [
        ['shuffles' => 0, 'weight' => 1.0],
        ['shuffles' => 0, 'weight' => 1.3],
    ];

    private int $shuffles = 0;

    /** @var array<int,float> per type: area ^ weight of the current pass */
    private array $value = [];

    /** Strip layouts look at this many strip sizes (the ones with the most panel area waiting). */
    private const STRIP_CANDIDATES = 6;

    /** Strip levels inside strips before falling back to piece-by-piece filling. */
    private const STRIP_DEPTH = 3;

    /** Bits per word in the subset-sum bitsets (keeps PHP ints positive). */
    private const BITS = 62;

    /** @var array<string,array> strip fills already worked out, by strip and what was available */
    private array $stripCache = [];

    /** Small deterministic random generator state (keeps results repeatable). */
    private int $seed = 1;

    private float $W;  // usable width incl. one kerf
    private float $L;  // usable length incl. one kerf

    /** @var array<int,array{w:float,l:float,area:float,normal:bool,turned:bool}> */
    private array $types = [];

    private float $deadline = 0.0;

    /**
     * @param float $sheetWidth  board width (across)
     * @param float $sheetLength board length (along)
     * @param float $kerf        saw blade width
     * @param bool  $canNormal   pieces may go unrotated (length along the board)
     * @param bool  $canTurn     pieces may be rotated (length across the board)
     * @param float $trim        edge trim on every side (MaxCut default: 0)
     */
    public function __construct(
        private float $sheetWidth,
        private float $sheetLength,
        private float $kerf = 5.0,
        private bool $canNormal = true,
        private bool $canTurn = true,
        private float $trim = 0.0,
    ) {
        $this->W = $sheetWidth - 2 * $trim + $kerf;
        $this->L = $sheetLength - 2 * $trim + $kerf;
    }

    /**
     * @param array<int,array{w:float,l:float,qty:int,ref:mixed}> $items
     *        w = piece width, l = piece length, qty = how many, ref = anything (returned per piece)
     *
     * @return array{
     *   sheets: list<array{pattern:int, occurrence:int, occurrences:int, used_area:float,
     *     placements: list<array{ref:mixed, x:float, y:float, w:float, l:float, rotated:bool}>}>,
     *   unplaced: list<mixed>,
     *   patterns: int,
     *   lower_bound: int
     * }
     */
    public function run(array $items): array
    {
        $this->deadline = microtime(true) + self::TIME_BUDGET;
        $this->seed = 12345;
        $this->stripCache = [];

        // Group identical sizes into types; keep each piece's ref in order.
        $this->types = [];
        $refs = [];
        $index = [];
        $unplaced = [];
        $totalArea = 0.0;

        foreach ($items as $item) {
            $w = (float) $item['w'];
            $l = (float) $item['l'];
            $qty = max(0, (int) $item['qty']);
            if ($qty === 0) {
                continue;
            }
            [$normal, $turned] = $this->orientations($w, $l);
            if (!$normal && !$turned) {
                for ($i = 0; $i < $qty; $i++) {
                    $unplaced[] = $item['ref'];
                }
                continue;
            }
            $key = $w . 'x' . $l;
            if (!isset($index[$key])) {
                $index[$key] = count($this->types);
                $this->types[] = ['w' => $w, 'l' => $l, 'area' => $w * $l, 'normal' => $normal, 'turned' => $turned];
                $refs[] = [];
            }
            $t = $index[$key];
            for ($i = 0; $i < $qty; $i++) {
                $refs[$t][] = $item['ref'];
            }
            $totalArea += $w * $l * $qty;
        }

        $counts = array_map('count', $refs);
        $orders = $this->sortOrders();
        $sheetArea = $this->sheetWidth * $this->sheetLength;

        // Run the passes, keep the plan with the fewest sheets (then fewest layouts).
        $plan = null;
        foreach (self::PASSES as $i => $pass) {
            if ($i > 0 && microtime(true) > $this->deadline) {
                break;
            }
            $this->seed = 12345;
            $this->shuffles = $pass['shuffles'];
            $this->value = array_map(fn ($t) => $t['area'] ** $pass['weight'], $this->types);

            $try = $this->plan($counts, $orders);
            if ($plan === null || [$try['sheets'], count($try['layouts'])] < [$plan['sheets'], count($plan['layouts'])]) {
                $plan = $try;
            }
            if ($plan['sheets'] <= ceil($totalArea / $sheetArea - 1e-9)) {
                break; // cannot use fewer sheets than the panel area needs
            }
        }

        $sheets = [];

        foreach ($plan['layouts'] as [$best, $repeat]) {
            for ($r = 1; $r <= $repeat; $r++) {
                $placements = [];
                foreach ($best['placed'] as [$t, $x, $y, $rot]) {
                    $type = $this->types[$t];
                    $placements[] = [
                        'ref'     => array_shift($refs[$t]),
                        'x'       => $x + $this->trim,
                        'y'       => $y + $this->trim,
                        'w'       => $type['w'],
                        'l'       => $type['l'],
                        'rotated' => $rot,
                    ];
                    $counts[$t]--;
                }
                $sheets[] = [
                    'used_area'  => $best['used'],
                    'placements' => $placements,
                    'free'       => $best['free'],
                ];
            }
        }

        $sheets = $this->eliminateSheets($sheets);
        [$sheets, $pattern] = $this->numberPatterns($sheets);

        foreach ($refs as $left) {
            foreach ($left as $ref) {
                $unplaced[] = $ref;
            }
        }

        return [
            'sheets'      => $sheets,
            'unplaced'    => $unplaced,
            'patterns'    => $pattern,
            'lower_bound' => $sheetArea > 0 ? (int) ceil($totalArea / $sheetArea - 1e-9) : 0,
        ];
    }

    /**
     * Empty the least-used sheet into the gaps left on the other sheets, and drop it
     * if every piece found a gap. Repeats while it works. Gaps are the guillotine
     * free spaces each layout left, so the layouts stay cuttable.
     */
    private function eliminateSheets(array $sheets): array
    {
        $k = $this->kerf;

        while (count($sheets) > 1) {
            $emptiest = 0;
            foreach ($sheets as $i => $sh) {
                if ($sh['used_area'] < $sheets[$emptiest]['used_area']) {
                    $emptiest = $i;
                }
            }
            $pieces = $sheets[$emptiest]['placements'];
            usort($pieces, fn ($a, $b) => $b['w'] * $b['l'] <=> $a['w'] * $a['l']);

            $trial = $sheets;
            foreach ($pieces as $p) {
                [$normal, $turned] = $this->orientations($p['w'], $p['l']);
                $ways = [];
                if ($normal) {
                    $ways[] = [false, $p['w'] + $k, $p['l'] + $k];
                }
                if ($turned) {
                    $ways[] = [true, $p['l'] + $k, $p['w'] + $k];
                }

                $choice = null;
                $bestScore = null;
                foreach ($trial as $si => $sh) {
                    if ($si === $emptiest) {
                        continue;
                    }
                    foreach ($sh['free'] as $fi => $r) {
                        foreach ($ways as [$rot, $a, $b]) {
                            if ($a > $r[2] + 1e-6 || $b > $r[3] + 1e-6) {
                                continue;
                            }
                            $score = $this->fitScore('baf', $r, $a, $b);
                            if ($bestScore === null || $score < $bestScore) {
                                $bestScore = $score;
                                $choice = [$si, $fi, $rot, $a, $b];
                            }
                        }
                    }
                }
                if ($choice === null) {
                    return $sheets; // this sheet cannot be emptied: stop here
                }

                [$si, $fi, $rot, $a, $b] = $choice;
                $r = $trial[$si]['free'][$fi];
                array_splice($trial[$si]['free'], $fi, 1);
                $this->split($trial[$si]['free'], $r, $a, $b, 'slas');
                $trial[$si]['placements'][] = [
                    'ref' => $p['ref'], 'x' => $r[0] + $this->trim, 'y' => $r[1] + $this->trim,
                    'w' => $p['w'], 'l' => $p['l'], 'rotated' => $rot,
                ];
                $trial[$si]['used_area'] += $p['w'] * $p['l'];
            }

            array_splice($trial, $emptiest, 1);
            $sheets = $trial;
        }

        return $sheets;
    }

    /**
     * Fullest sheets first, identical layouts next to each other, numbered as
     * patterns with their occurrences (as on MaxCut's "Layout n (x3)").
     */
    private function numberPatterns(array $sheets): array
    {
        foreach ($sheets as &$sh) {
            $sig = array_map(fn ($p) => [$p['x'], $p['y'], $p['w'], $p['l'], $p['rotated']], $sh['placements']);
            sort($sig);
            $sh['sig'] = md5(json_encode($sig));
            unset($sh['free']);
        }
        unset($sh);

        $first = [];
        foreach ($sheets as $i => $sh) {
            $first[$sh['sig']] ??= $i;
        }
        usort($sheets, fn ($a, $b) => [$b['used_area'], $first[$a['sig']]] <=> [$a['used_area'], $first[$b['sig']]]);

        $count = array_count_values(array_column($sheets, 'sig'));
        $number = [];
        $seen = [];
        $pattern = 0;
        foreach ($sheets as &$sh) {
            $number[$sh['sig']] ??= ++$pattern;
            $seen[$sh['sig']] = ($seen[$sh['sig']] ?? 0) + 1;
            $sh = [
                'pattern'     => $number[$sh['sig']],
                'occurrence'  => $seen[$sh['sig']],
                'occurrences' => $count[$sh['sig']],
                'used_area'   => $sh['used_area'],
                'placements'  => $sh['placements'],
            ];
        }
        unset($sh);

        return [$sheets, $pattern];
    }

    /**
     * One whole-job pass: fill sheets one at a time with the best layout and repeat it
     * while the quantities allow. Returns the layouts with their repeat counts.
     */
    private function plan(array $counts, array $orders): array
    {
        $layouts = [];
        $sheets = 0;

        while (array_sum($counts) > 0) {
            $best = $this->bestLayout($counts, $orders);
            if ($best === null || empty($best['placed'])) {
                break; // nothing left fits (cannot happen: unfit pieces were removed in run())
            }

            $use = array_fill(0, count($counts), 0);
            foreach ($best['placed'] as [$t]) {
                $use[$t]++;
            }
            $repeat = PHP_INT_MAX;
            foreach ($use as $t => $n) {
                if ($n > 0) {
                    $repeat = min($repeat, intdiv($counts[$t], $n));
                }
            }
            foreach ($use as $t => $n) {
                $counts[$t] -= $n * $repeat;
            }

            $layouts[] = [$best, $repeat];
            $sheets += $repeat;
        }

        return ['layouts' => $layouts, 'sheets' => $sheets];
    }

    /** Which ways round a w × l piece fits the board: [unrotated, rotated]. */
    private function orientations(float $w, float $l): array
    {
        $W = $this->sheetWidth - 2 * $this->trim;
        $L = $this->sheetLength - 2 * $this->trim;
        return [
            $this->canNormal && $w <= $W && $l <= $L,
            $this->canTurn && $l <= $W && $w <= $L,
        ];
    }

    /** Type orders to try, each a list of type indexes (largest first by some measure). */
    private function sortOrders(): array
    {
        $orders = [];
        foreach (self::SORTS as $sort) {
            $keys = array_keys($this->types);
            usort($keys, function ($a, $b) use ($sort) {
                $A = $this->types[$a];
                $B = $this->types[$b];
                $ka = $this->sortKey($sort, $A);
                $kb = $this->sortKey($sort, $B);
                return [$kb, $B['area'], max($B['w'], $B['l'])] <=> [$ka, $A['area'], max($A['w'], $A['l'])];
            });
            $orders[$sort] = $keys;
        }
        return $orders;
    }

    private function sortKey(string $sort, array $t): float
    {
        return match ($sort) {
            'area'      => $t['area'],
            'long'      => max($t['w'], $t['l']),
            'short'     => min($t['w'], $t['l']),
            'perimeter' => $t['w'] + $t['l'],
            'along'     => $t['normal'] ? $t['l'] : $t['w'],  // size along the board as it would usually sit
            'across'    => $t['normal'] ? $t['w'] : $t['l'],
        };
    }

    /** Try every strategy on an empty sheet and keep the fullest layout. */
    private function bestLayout(array $counts, array $orders): ?array
    {
        $best = null;
        $remainingArea = 0.0;
        foreach ($counts as $t => $n) {
            $remainingArea += $n * $this->types[$t]['area'];
        }
        $maxUsable = min($remainingArea, $this->sheetWidth * $this->sheetLength);

        $consider = function (?array $layout) use (&$best): void {
            if ($layout === null) {
                return;
            }
            $layout['value'] = 0.0;
            foreach ($layout['placed'] as [$t]) {
                $layout['value'] += $this->value[$t];
            }
            if ($best === null
                || $layout['value'] > $best['value'] * (1 + 1e-9)
                || (abs($layout['value'] - $best['value']) <= $best['value'] * 1e-9 && $layout['offcut'] > $best['offcut'])) {
                $best = $layout;
            }
        };

        // Core strategies first (always run), then the rest while time allows.
        $core = [
            ['strip', 'rip', 1.0, 'plan'], ['strip', 'cross', 1.0, 'plan'],
            ['strip', 'rip', 0.85, 'plan'], ['strip', 'cross', 0.85, 'plan'],
            ['strip', 'rip', 0.5, 'plan'], ['strip', 'cross', 0.5, 'plan'],
            ['strip', 'rip', 0.5, 'greedy'], ['strip', 'cross', 0.5, 'greedy'],
            ['strip', 'rip', 1.0, 'greedy'], ['strip', 'cross', 1.0, 'greedy'],
            ['strip', 'rip', 0.85, 'greedy'], ['strip', 'cross', 0.85, 'greedy'],
            ['seq', 'area', 'baf', 'slas'], ['seq', 'long', 'bssf', 'slas'], ['seq', 'along', 'baf', 'las'],
            ['seq', 'across', 'baf', 'sas'], ['gap', 'area', null, 'slas'], ['gap', 'across', null, 'minas'],
        ];
        $all = $core;
        foreach (self::SORTS as $s) {
            foreach (self::FITS as $f) {
                foreach (self::SPLITS as $sp) {
                    $all[] = ['seq', $s, $f, $sp];
                }
            }
        }
        foreach (self::GAP_SCORES as $g) {
            foreach (self::SPLITS as $sp) {
                $all[] = ['gap', $g, null, $sp];
            }
        }

        $seen = [];
        foreach ($all as $i => [$kind, $a, $fit, $split]) {
            $id = "$kind|$a|$fit|$split";
            if (isset($seen[$id])) {
                continue;
            }
            $seen[$id] = true;
            if ($i >= count($core) && microtime(true) > $this->deadline) {
                break;
            }

            $consider(match ($kind) {
                'seq'   => $this->layoutSequential($counts, $orders[$a], $fit, $split),
                'gap'   => $this->layoutFillGaps($counts, $a, $split),
                'strip' => $this->layoutStrips($counts, $a === 'rip', $fit, $split === 'plan'),
            });

            if ($best !== null && $best['used'] >= $maxUsable - 1e-6) {
                return $best; // cannot do better than placing everything that is left
            }
        }

        // Shuffled orders: start from the area order and swap nearby pieces, with a
        // random placement and split rule. Finds fuller sheets the fixed rules miss.
        $base = $orders['area'];
        $n = count($base);
        for ($i = 0; $i < $this->shuffles && $n > 1; $i++) {
            if (microtime(true) > $this->deadline) {
                break;
            }
            $order = $base;
            $swaps = 1 + $this->rand(max(1, intdiv($n, 3)));
            for ($s = 0; $s < $swaps; $s++) {
                $a = $this->rand($n);
                $b = min($n - 1, $a + 1 + $this->rand(4));
                [$order[$a], $order[$b]] = [$order[$b], $order[$a]];
            }
            $consider($this->layoutSequential(
                $counts,
                $order,
                self::FITS[$this->rand(count(self::FITS))],
                self::SPLITS[$this->rand(count(self::SPLITS))]
            ));
            if ($best['used'] >= $maxUsable - 1e-6) {
                break;
            }
        }

        return $best;
    }

    /**
     * Place types in the given order; each piece goes into the free space chosen by
     * $fit, and the space left over is split by $split.
     */
    private function layoutSequential(array $counts, array $order, string $fit, string $split): array
    {
        $free = [[0.0, 0.0, $this->W, $this->L]];
        $placed = [];
        $used = 0.0;
        $k = $this->kerf;

        foreach ($order as $t) {
            $type = $this->types[$t];
            while ($counts[$t] > 0) {
                $bestScore = null;
                $choice = null;
                foreach ($free as $fi => $r) {
                    foreach ($this->ways($type) as [$rot, $a, $b]) {
                        $a += $k;
                        $b += $k;
                        if ($a > $r[2] + 1e-6 || $b > $r[3] + 1e-6) {
                            continue;
                        }
                        $score = $this->fitScore($fit, $r, $a, $b);
                        if ($bestScore === null || $score < $bestScore) {
                            $bestScore = $score;
                            $choice = [$fi, $rot, $a, $b];
                        }
                    }
                }
                if ($choice === null) {
                    break; // free space only shrinks, so this type will not fit later either
                }
                [$fi, $rot, $a, $b] = $choice;
                $r = $free[$fi];
                array_splice($free, $fi, 1);
                $this->split($free, $r, $a, $b, $split);
                $placed[] = [$t, $r[0], $r[1], $rot];
                $used += $type['area'];
                $counts[$t]--;
            }
        }

        return ['placed' => $placed, 'used' => $used, 'offcut' => $this->largest($free), 'free' => $free];
    }

    /**
     * Take free spaces bottom-left first and put in each the piece that fills it best
     * ($score: biggest area, or the one filling most of its width / length).
     */
    private function layoutFillGaps(array $counts, string $score, string $split): array
    {
        $free = [[0.0, 0.0, $this->W, $this->L]];
        $waste = [];
        $placed = [];
        $used = 0.0;
        $k = $this->kerf;

        while ($free) {
            // bottom-left free space
            $fi = 0;
            foreach ($free as $i => $r) {
                if ($r[1] < $free[$fi][1] - 1e-6 || (abs($r[1] - $free[$fi][1]) <= 1e-6 && $r[0] < $free[$fi][0])) {
                    $fi = $i;
                }
            }
            $r = $free[$fi];

            $choice = null;
            $bestKey = null;
            foreach ($counts as $t => $n) {
                if ($n <= 0) {
                    continue;
                }
                $type = $this->types[$t];
                foreach ($this->ways($type) as [$rot, $a, $b]) {
                    $a += $k;
                    $b += $k;
                    if ($a > $r[2] + 1e-6 || $b > $r[3] + 1e-6) {
                        continue;
                    }
                    $key = match ($score) {
                        'area'   => [$type['area'], $a / $r[2], $b / $r[3]],
                        'across' => [round($a / $r[2], 4), $type['area']],
                        'along'  => [round($b / $r[3], 4), $type['area']],
                    };
                    if ($bestKey === null || $key > $bestKey) {
                        $bestKey = $key;
                        $choice = [$t, $rot, $a, $b];
                    }
                }
            }

            array_splice($free, $fi, 1);
            if ($choice === null) {
                $waste[] = $r; // nothing fits this space now (a later sheet's piece still might)
                continue;
            }
            [$t, $rot, $a, $b] = $choice;
            $this->split($free, $r, $a, $b, $split);
            $placed[] = [$t, $r[0], $r[1], $rot];
            $used += $this->types[$t]['area'];
            $counts[$t]--;
        }

        return ['placed' => $placed, 'used' => $used, 'offcut' => $this->largest($waste), 'free' => $waste];
    }

    /**
     * Strip layout (how MaxCut's sheets look): the first cuts split the board into
     * strips (rip: strips along the length, side by side across the width; cross:
     * bands across the width, one above the other). Each strip is filled end to end
     * with the combination of pieces that uses the most of its length (a knapsack,
     * solved exactly), choosing pieces whose width is at least $window of the strip.
     * Planned: the strip sizes are chosen together to fill the board (see planStrips);
     * otherwise each new strip is the one with the most panel area per mm.
     * Spaces left over (beside narrower pieces, strip ends, the last edge) are filled
     * the same way, with their own strips, up to STRIP_DEPTH levels (MaxCut goes up to
     * 6 cut stages), then piece by piece.
     */
    private function layoutStrips(array $counts, bool $rip, float $window, bool $planned = false): array
    {
        $placed = [];
        $used = 0.0;
        $waste = [];
        $this->fillRegion($counts, [0.0, 0.0, $this->W, $this->L], $rip, $window, $planned, 1, $placed, $used, $waste);

        return ['placed' => $placed, 'used' => $used, 'offcut' => $this->largest($waste), 'free' => $waste];
    }

    /** Fill region $r = [x, y, size across, size along] with strips, leftovers recursively. */
    private function fillRegion(array &$counts, array $r, bool $rip, float $window, bool $planned, int $depth, array &$placed, float &$used, array &$waste): void
    {
        $k = $this->kerf;
        [$ox, $oy, $rw, $rh] = $r;
        $A = $rip ? $rw : $rh;   // strips are stacked in this direction
        $B = $rip ? $rh : $rw;   // and run this long
        $pos = 0.0;
        $free = [];

        $queue = $planned ? $this->planStrips($counts, $rip, $window, $A, $B) : null;

        while (true) {
            $room = $A - $pos;
            $best = null;
            if ($queue !== null) {
                $sd = array_shift($queue);
                if ($sd === null || $sd > $room + 1e-6) {
                    $queue = null;   // plan used up: finish greedily
                    continue;
                }
                $strip = $this->fillStrip($counts, $rip, $sd, $B, $window);
                if ($strip === null) {
                    continue;
                }
                $best = $strip + ['sd' => $sd];
            } else {
                $cands = [];
                foreach ($counts as $t => $n) {
                    if ($n <= 0) {
                        continue;
                    }
                    foreach ($this->ways($this->types[$t]) as [, $a, $b]) {
                        $sd = ($rip ? $a : $b) + $k;
                        $rd = ($rip ? $b : $a) + $k;
                        if ($sd <= $room + 1e-6 && $rd <= $B + 1e-6) {
                            $key = (string) $sd;
                            $cands[$key] = ($cands[$key] ?? 0) + $n * $this->types[$t]['area'];
                        }
                    }
                }
                if (!$cands) {
                    break;
                }
                arsort($cands);
                foreach (array_slice(array_keys($cands), 0, self::STRIP_CANDIDATES) as $sd) {
                    $sd = (float) $sd;
                    $strip = $this->fillStrip($counts, $rip, $sd, $B, $window);
                    if ($strip === null) {
                        continue;
                    }
                    $score = $strip['used'] / $sd;
                    if ($best === null || $score > $best['score'] + 1e-9) {
                        $best = $strip + ['score' => $score, 'sd' => $sd];
                    }
                }
                if ($best === null) {
                    break;
                }
            }

            $run = 0.0;
            foreach ($best['items'] as [$t, $rot, $sdi, $rdi]) {
                $placed[] = $rip ? [$t, $ox + $pos, $oy + $run, $rot] : [$t, $ox + $run, $oy + $pos, $rot];
                $used += $this->types[$t]['area'];
                $counts[$t]--;
                if ($best['sd'] - $sdi >= $k + 1) {   // beside a narrower piece
                    $free[] = $rip
                        ? [$ox + $pos + $sdi, $oy + $run, $best['sd'] - $sdi, $rdi]
                        : [$ox + $run, $oy + $pos + $sdi, $rdi, $best['sd'] - $sdi];
                }
                $run += $rdi;
            }
            if ($B - $run >= $k + 1) {                 // end of the strip
                $free[] = $rip
                    ? [$ox + $pos, $oy + $run, $best['sd'], $B - $run]
                    : [$ox + $run, $oy + $pos, $B - $run, $best['sd']];
            }
            $pos += $best['sd'];
        }
        if ($A - $pos >= $k + 1) {                     // last edge of the region
            $free[] = $rip ? [$ox + $pos, $oy, $A - $pos, $B] : [$ox, $oy + $pos, $B, $A - $pos];
        }

        // Leftover spaces, biggest first.
        usort($free, fn ($a, $b) => $b[2] * $b[3] <=> $a[2] * $a[3]);
        while ($free) {
            $f = array_shift($free);
            if (!$this->anyFits($counts, $f)) {
                $waste[] = $f;
                continue;
            }

            if ($depth < self::STRIP_DEPTH) {
                // Own strips, both directions tried; keep the fuller.
                $bestTry = null;
                foreach ([true, false] as $dir) {
                    $c = $counts;
                    $p = [];
                    $u = 0.0;
                    $w = [];
                    $this->fillRegion($c, $f, $dir, $window, false, $depth + 1, $p, $u, $w);
                    if ($bestTry === null || $u > $bestTry[2] + 1e-6) {
                        $bestTry = [$c, $p, $u, $w];
                    }
                }
                [$counts, $p, $u, $w] = $bestTry;
                foreach ($p as $x) {
                    $placed[] = $x;
                }
                foreach ($w as $x) {
                    $waste[] = $x;
                }
                $used += $u;
                continue;
            }

            // Deepest level: biggest piece that fits, rest of the space back in the list.
            $choice = null;
            $bestKey = null;
            foreach ($counts as $t => $n) {
                if ($n <= 0) {
                    continue;
                }
                foreach ($this->ways($this->types[$t]) as [$rot, $a, $b]) {
                    $a += $k;
                    $b += $k;
                    if ($a > $f[2] + 1e-6 || $b > $f[3] + 1e-6) {
                        continue;
                    }
                    $key = [$this->types[$t]['area'], -$this->fitScore('bssf', $f, $a, $b)];
                    if ($bestKey === null || $key > $bestKey) {
                        $bestKey = $key;
                        $choice = [$t, $rot, $a, $b];
                    }
                }
            }
            [$t, $rot, $a, $b] = $choice;   // anyFits() said something fits
            $placed[] = [$t, $f[0], $f[1], $rot];
            $used += $this->types[$t]['area'];
            $counts[$t]--;
            $this->split($free, $f, $a, $b, 'slas');
            usort($free, fn ($a, $b) => $b[2] * $b[3] <=> $a[2] * $a[3]);
        }
    }

    /** Does any remaining piece fit free space $r (kerf included)? */
    private function anyFits(array $counts, array $r): bool
    {
        $k = $this->kerf;
        foreach ($counts as $t => $n) {
            if ($n <= 0) {
                continue;
            }
            foreach ($this->ways($this->types[$t]) as [, $a, $b]) {
                if ($a + $k <= $r[2] + 1e-6 && $b + $k <= $r[3] + 1e-6) {
                    return true;
                }
            }
        }
        return false;
    }

    /**
     * Which strip sizes to cut, as a list (best value per mm first): the combination
     * of strips that puts the most panel area on the board. Each size's value is its
     * best fill now; a size is allowed as many times as its pieces could fill it.
     */
    private function planStrips(array $counts, bool $rip, float $window, float $A, float $B): array
    {
        $k = $this->kerf;
        $areaBySd = [];
        foreach ($counts as $t => $n) {
            if ($n <= 0) {
                continue;
            }
            foreach ($this->ways($this->types[$t]) as [, $a, $b]) {
                $sd = ($rip ? $a : $b) + $k;
                $rd = ($rip ? $b : $a) + $k;
                if ($sd <= $A + 1e-6 && $rd <= $B + 1e-6) {
                    $key = (string) $sd;
                    $areaBySd[$key] = ($areaBySd[$key] ?? 0) + $n * $this->types[$t]['area'];
                }
            }
        }
        arsort($areaBySd);

        $sizes = [];
        $values = [];
        $labels = [];
        foreach (array_slice(array_keys($areaBySd), 0, 2 * self::STRIP_CANDIDATES) as $key) {
            $sd = (float) $key;
            $fill = $this->fillStrip($counts, $rip, $sd, $B, $window);
            if ($fill === null || $fill['used'] <= 0) {
                continue;
            }
            $copies = max(1, min((int) floor(($A + 1e-6) / $sd), (int) floor($areaBySd[$key] / $fill['used'])));
            $m = 1;
            while ($copies > 0) {
                $take = min($m, $copies);
                $sizes[] = (int) ceil($sd * $take - 1e-6);
                $values[] = $fill['used'] * $take;
                $labels[] = [$sd, $take, $fill['used'] / $sd];
                $copies -= $take;
                $m *= 2;
            }
        }
        if (!$sizes) {
            return [];
        }

        // 0/1 knapsack on whole mm, by value.
        $cap = (int) floor($A + 1e-6);
        $best = array_fill(0, $cap + 1, 0.0);
        $take = [];
        foreach ($sizes as $i => $s) {
            $row = [];
            for ($c = $cap; $c >= $s; $c--) {
                $v = $best[$c - $s] + $values[$i];
                if ($v > $best[$c] + 1e-9) {
                    $best[$c] = $v;
                    $row[$c] = true;
                }
            }
            $take[$i] = $row;
        }
        $c = $cap;
        $chosen = [];
        for ($i = count($sizes) - 1; $i >= 0; $i--) {
            if (isset($take[$i][$c])) {
                $chosen[] = $labels[$i];
                $c -= $sizes[$i];
            }
        }

        usort($chosen, fn ($a, $b) => $b[2] <=> $a[2]);
        $queue = [];
        foreach ($chosen as [$sd, $n]) {
            for ($j = 0; $j < $n; $j++) {
                $queue[] = $sd;
            }
        }
        return $queue;
    }

    /**
     * Best way to fill one strip of size $sd (kerf included) and run $B: pieces whose
     * size across the strip is between $window × $sd and $sd, end to end, using as much
     * of the run as possible (bounded subset sum over whole mm, done with bitsets).
     *
     * @return array{items: list<array{int,bool,float,float}>, used: float}|null
     */
    private function fillStrip(array $counts, bool $rip, float $sd, float $B, float $window): ?array
    {
        $k = $this->kerf;
        $opts = [];   // per type: [t, rot, sdi, rdi, copies]
        foreach ($counts as $t => $n) {
            if ($n <= 0) {
                continue;
            }
            $pick = null;
            foreach ($this->ways($this->types[$t]) as [$rot, $a, $b]) {
                $sdi = ($rip ? $a : $b) + $k;
                $rdi = ($rip ? $b : $a) + $k;
                if ($sdi > $sd + 1e-6 || $sdi < $window * $sd - 1e-6 || $rdi > $B + 1e-6) {
                    continue;
                }
                if ($pick === null || $sdi > $pick[2]) {
                    $pick = [$t, $rot, $sdi, $rdi];
                }
            }
            if ($pick) {
                $pick[] = min($n, (int) floor(($B + 1e-6) / $pick[3]));
                $opts[] = $pick;
            }
        }
        if (!$opts) {
            return null;
        }

        $cacheKey = ($rip ? 'r' : 'c') . "|$sd|$B|$window|" . implode(',', array_map(fn ($o) => $o[0] . ':' . $o[4], $opts));
        if (isset($this->stripCache[$cacheKey])) {
            return $this->stripCache[$cacheKey];
        }

        // Binary-split the copies into bundles for a 0/1 subset sum.
        $sizes = [];
        $bundles = [];
        foreach ($opts as $oi => $o) {
            $left = $o[4];
            $m = 1;
            while ($left > 0) {
                $take = min($m, $left);
                $sizes[] = (int) ceil($o[3] * $take - 1e-6);
                $bundles[] = [$oi, $take];
                $left -= $take;
                $m *= 2;
            }
        }
        // Longest first, so ties are filled with fewer, larger pieces.
        $idx = array_keys($sizes);
        usort($idx, fn ($a, $b) => $sizes[$b] <=> $sizes[$a]);

        $cap = (int) floor($B + 1e-6);
        if ($window >= 0.8) {
            // Pieces nearly as wide as the strip: filling the length is filling the area.
            $chosen = $this->subsetSum(array_map(fn ($i) => $sizes[$i], $idx), $cap);
        } else {
            // Mixed widths: maximise panel area (5 mm steps, sizes rounded up: safe).
            $values = [];
            foreach ($idx as $i) {
                [$oi, $take] = $bundles[$i];
                $values[] = $this->types[$opts[$oi][0]]['area'] * $take;
            }
            $chosen = $this->knapsackValue(
                array_map(fn ($i) => (int) ceil($sizes[$i] / 5), $idx),
                $values,
                intdiv($cap, 5)
            );
        }

        $items = [];
        $used = 0.0;
        foreach ($chosen as $j) {
            [$oi, $take] = $bundles[$idx[$j]];
            [$t, $rot, $sdi, $rdi] = $opts[$oi];
            for ($c = 0; $c < $take; $c++) {
                $items[] = [$t, $rot, $sdi, $rdi];
                $used += $this->types[$t]['area'];
            }
        }
        // Longest pieces first along the strip.
        usort($items, fn ($a, $b) => [$b[3], $b[2]] <=> [$a[3], $a[2]]);

        return $this->stripCache[$cacheKey] = $items ? ['items' => $items, 'used' => $used] : null;
    }

    /** 0/1 knapsack by value: which items to take for the most value within $cap. */
    private function knapsackValue(array $sizes, array $values, int $cap): array
    {
        $best = array_fill(0, $cap + 1, 0.0);
        $take = [];
        foreach ($sizes as $i => $s) {
            $row = [];
            if ($s <= $cap) {
                $v = $values[$i];
                for ($c = $cap; $c >= $s; $c--) {
                    $n = $best[$c - $s] + $v;
                    if ($n > $best[$c] + 1e-9) {
                        $best[$c] = $n;
                        $row[$c] = true;
                    }
                }
            }
            $take[$i] = $row;
        }
        $chosen = [];
        $c = $cap;
        for ($i = count($sizes) - 1; $i >= 0; $i--) {
            if (isset($take[$i][$c])) {
                $chosen[] = $i;
                $c -= $sizes[$i];
            }
        }
        return $chosen;
    }

    /**
     * 0/1 subset sum: which of $sizes (whole mm) to take for the largest total <= $cap.
     * Bitset DP, one bit per mm. Returns the chosen indexes.
     */
    private function subsetSum(array $sizes, int $cap): array
    {
        $W = self::BITS;
        $mask = (1 << $W) - 1;
        $words = intdiv($cap, $W) + 1;
        $bits = array_fill(0, $words, 0);
        $bits[0] = 1;
        $lastMask = (1 << (($cap % $W) + 1)) - 1;
        $hist = [];

        foreach ($sizes as $i => $s) {
            $hist[$i] = $bits;
            if ($s > $cap || $s <= 0) {
                continue;
            }
            $ws = intdiv($s, $W);
            $bs = $s % $W;
            for ($w = $words - 1; $w >= $ws; $w--) {
                $src = $w - $ws;
                $v = $bs ? (($hist[$i][$src] << $bs) & $mask) : $hist[$i][$src];
                if ($bs && $src > 0) {
                    $v |= $hist[$i][$src - 1] >> ($W - $bs);
                }
                $bits[$w] |= $v;
            }
            $bits[$words - 1] &= $lastMask;
        }

        // Highest reachable total.
        $best = 0;
        for ($w = $words - 1; $w >= 0; $w--) {
            if ($bits[$w]) {
                $b = $W - 1;
                while ((($bits[$w] >> $b) & 1) === 0) {
                    $b--;
                }
                $best = $w * $W + $b;
                break;
            }
        }

        // Walk back: if the total was not reachable before item i, item i is in it.
        $chosen = [];
        for ($i = count($sizes) - 1; $i >= 0 && $best > 0; $i--) {
            $before = $hist[$i];
            if ((($before[intdiv($best, $W)] >> ($best % $W)) & 1) === 0) {
                $chosen[] = $i;
                $best -= $sizes[$i];
            }
        }

        return $chosen;
    }

    /** Allowed ways round for a type: [rotated?, size across, size along]. */
    private function ways(array $type): array
    {
        $ways = [];
        if ($type['normal']) {
            $ways[] = [false, $type['w'], $type['l']];
        }
        if ($type['turned'] && $type['w'] != $type['l']) {
            $ways[] = [true, $type['l'], $type['w']];
        }
        return $ways;
    }

    /** Lower is better. */
    private function fitScore(string $fit, array $r, float $a, float $b): float
    {
        $dw = $r[2] - $a;
        $dh = $r[3] - $b;
        return match ($fit) {
            'baf'  => ($r[2] * $r[3] - $a * $b) + min($dw, $dh) * 1e-6,
            'bssf' => min($dw, $dh) + max($dw, $dh) * 1e-6,
            'blsf' => max($dw, $dh) + min($dw, $dh) * 1e-6,
        };
    }

    /**
     * Guillotine split of free space $r after an $a × $b piece (kerf included) is put
     * in its corner. Either the first cut runs across the full space (keeping a full
     * band on top) or along it (keeping a full strip at the side).
     */
    private function split(array &$free, array $r, float $a, float $b, string $rule): void
    {
        $dw = $r[2] - $a;   // left over across
        $dh = $r[3] - $b;   // left over along

        $horizontal = match ($rule) {
            'slas'  => $dw <= $dh,
            'llas'  => $dw > $dh,
            'minas' => $a * $dh > $dw * $b,
            'maxas' => $a * $dh <= $dw * $b,
            'sas'   => $r[2] <= $r[3],
            'las'   => $r[2] > $r[3],
        };

        if ($horizontal) {
            $side = [$r[0] + $a, $r[1], $dw, $b];
            $top  = [$r[0], $r[1] + $b, $r[2], $dh];
        } else {
            $side = [$r[0] + $a, $r[1], $dw, $r[3]];
            $top  = [$r[0], $r[1] + $b, $a, $dh];
        }

        $min = $this->kerf + 1;
        foreach ([$side, $top] as $n) {
            if ($n[2] >= $min && $n[3] >= $min) {
                $free[] = $n;
            }
        }
    }

    /** Deterministic random integer in [0, $max). */
    private function rand(int $max): int
    {
        $this->seed = ($this->seed * 1103515245 + 12345) & 0x7fffffff;
        return $max > 0 ? $this->seed % $max : 0;
    }

    private function largest(array $free): float
    {
        $m = 0.0;
        foreach ($free as $r) {
            $m = max($m, $r[2] * $r[3]);
        }
        return $m;
    }
}
