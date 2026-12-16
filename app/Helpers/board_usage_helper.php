<?php

use App\Libraries\CutOptimizer;
use App\Models\SheetsModel;

if (!function_exists('optimizeBoardUsage')) {
    /**
     * Cutting layouts for one board of a job: one entry per physical board to cut.
     *
     * The layouts come from App\Libraries\CutOptimizer (guillotine, MaxCut-style):
     * saw kerf from Blade Size, grain respected (grained boards never rotate a piece),
     * fewest boards first, identical layouts grouped as patterns.
     *
     * Each board: id, board_id, width, length, pieces (the optimize rows, one per
     * piece, with x, y and rotated added), pattern, occurrence, occurrences, and
     * the wastage figures. Drawings: App\Libraries\LayoutSheet. x runs across the board width, y along its length; a rotated
     * piece has its length across the board.
     *
     * Layouts are cached by their inputs, so the many pages that call this for the
     * same job reuse one result until something about the cutting list changes.
     */
    function optimizeBoardUsage($jobId, $boardName)
    {
        static $memo = [];

        $optimizeModel  = model('App\Models\OptimizeModel');
        $bladeSizeModel = model('App\Models\BladeSizeModel');
        $projectModel   = model('App\Models\ProjectModel');
        $sheetsModel    = model(SheetsModel::class);

        $cuttingList = $optimizeModel
            ->where('job_id', $jobId)
            ->where('board_name', $boardName)
            ->orderBy('id', 'ASC')
            ->findAll();

        if (empty($cuttingList)) {
            return [];
        }

        // Project labels & names, in one query.
        $projectIds = array_values(array_filter(array_unique(array_column($cuttingList, 'project_id'))));
        $projects = $projectIds
            ? array_column($projectModel->select('id, label, name')->whereIn('id', $projectIds)->findAll(), null, 'id')
            : [];
        foreach ($cuttingList as &$piece) {
            $project = $projects[$piece['project_id'] ?? 0] ?? null;
            $piece['project_label'] = $project['label'] ?? 'Unknown';
            $piece['project_name']  = $project['name'] ?? 'Unknown';
        }
        unset($piece);

        $bladeRow  = $bladeSizeModel->first();
        $bladeSize = (float) ($bladeRow['size'] ?? 0);

        // Group pieces by board.
        $groups = [];
        foreach ($cuttingList as $piece) {
            $groups[$piece['board_id']][] = $piece;
        }

        $finalBoards = [];

        foreach ($groups as $boardId => $pieces) {
            $boardWidth  = (float) $pieces[0]['actual_width'];
            $boardLength = (float) $pieces[0]['actual_length'];

            $sheet = $sheetsModel->find($boardId);
            $grain = $sheet ? SheetsModel::grainDirection($sheet) : SheetsModel::GRAIN_NONE;
            $allowed = SheetsModel::allowedOrientations($grain);

            // Slots: the same pieces at their finished size, where edging makes the cutting size smaller.
            $items = $slots = [];
            foreach ($pieces as $piece) {
                $items[] = [
                    'w'   => (float) $piece['width'],
                    'l'   => (float) $piece['length'],
                    'qty' => (int) $piece['quantity'],
                    'ref' => (int) $piece['id'],
                ];
                $slots[] = [
                    'w'   => max((float) $piece['width'], (float) ($piece['product_width'] ?? 0)),
                    'l'   => max((float) $piece['length'], (float) ($piece['product_length'] ?? 0)),
                    'qty' => (int) $piece['quantity'],
                    'ref' => (int) $piece['id'],
                ];
            }
            $hasMargins = $slots !== $items;

            $inputs = [CutOptimizer::VERSION, $boardWidth, $boardLength, $bladeSize, $grain, $items];
            if ($hasMargins) {
                $inputs[] = $slots;
            }
            $key = 'cutopt_' . md5(json_encode($inputs));

            if (isset($memo[$key])) {
                $result = $memo[$key];
            } else {
                $result = cache($key);
                if (!is_array($result)) {
                    if (function_exists('set_time_limit')) {
                        @set_time_limit(180);
                    }
                    $optimizer = new CutOptimizer(
                        $boardWidth,
                        $boardLength,
                        $bladeSize,
                        !empty($allowed['normal']),
                        !empty($allowed['turned'])
                    );
                    $result = $optimizer->run($items);

                    // Edging margins split equal sizes into near-equal ones (580, 579.5, 579), which can
                    // break up strips and cost a sheet. Any plan for the finished sizes also holds the
                    // smaller pieces, so use that one when it needs fewer sheets.
                    if ($hasMargins) {
                        $bySlot = $optimizer->run($slots);
                        if (count($bySlot['unplaced']) <= count($result['unplaced'])
                            && count($bySlot['sheets']) < count($result['sheets'])) {
                            $result = $bySlot;
                        }
                    }
                    cache()->save($key, $result, 30 * DAY);
                }
                $memo[$key] = $result;
            }

            if (!empty($result['unplaced'])) {
                log_message('error', 'Job {job}, board {board}: {n} piece(s) do not fit the board (size or grain) and were left out of the layout.', [
                    'job' => $jobId, 'board' => $boardId, 'n' => count($result['unplaced']),
                ]);
            }

            $rows = array_column($pieces, null, 'id');

            foreach ($result['sheets'] as $i => $sheetLayout) {
                $placed = [];
                foreach ($sheetLayout['placements'] as $p) {
                    $placed[] = array_merge($rows[$p['ref']], [
                        'x'       => $p['x'],
                        'y'       => $p['y'],
                        'rotated' => $p['rotated'],
                    ]);
                }

                $board = [
                    'id'          => $i + 1,
                    'board_id'    => $boardId,
                    'width'       => $boardWidth,
                    'length'      => $boardLength,
                    'pieces'      => $placed,
                    'pattern'     => $sheetLayout['pattern'],
                    'occurrence'  => $sheetLayout['occurrence'],
                    'occurrences' => $sheetLayout['occurrences'],
                ];

                $wastage = calculateWastage($board, $bladeSize);
                $totalWastage = $wastage['blade_wastage'] + $wastage['unused_area'];

                $finalBoards[] = array_merge($board, [
                    'board_area'         => $wastage['board_area'],
                    'used_area'          => $wastage['used_area'],
                    'blade_wastage'      => $wastage['blade_wastage'],
                    'unused_area'        => $wastage['unused_area'],
                    'total_wastage'      => $totalWastage,
                    'percentage_wastage' => $wastage['board_area'] > 0
                        ? round($totalWastage / $wastage['board_area'] * 100, 2)
                        : 0,
                    'total_pieces'       => count($placed),
                ]);
            }
        }

        return $finalBoards;
    }
}

if (!function_exists('calculateWastage')) {
    /**
     * Board area, panel area and waste for one laid-out board (mm²). Blade waste is
     * an estimate: one kerf along a length and a width of each piece.
     */
    function calculateWastage(array $board, float $bladeSize): array
    {
        $boardArea = $board['width'] * $board['length'];
        $usedArea = 0;
        $bladeWastage = 0;

        foreach ($board['pieces'] as $piece) {
            $usedArea += $piece['width'] * $piece['length'];
            $bladeWastage += $bladeSize * ($piece['width'] + $piece['length']);
        }

        $unusedArea = $boardArea - $usedArea - $bladeWastage;

        return [
            'board_area'    => $boardArea,
            'used_area'     => $usedArea,
            'blade_wastage' => $bladeWastage,
            'unused_area'   => max($unusedArea, 0),
        ];
    }
}
