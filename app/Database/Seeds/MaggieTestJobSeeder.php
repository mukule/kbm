<?php

namespace App\Database\Seeds;

use App\Models\EdgingModel;
use App\Models\JobModel;
use App\Models\ProjectModel;
use App\Models\SheetsModel;
use CodeIgniter\Database\Seeder;

/**
 * Test job built from the "MAGGIE" MaxCut cutting list (127 sheets, 1056 panels in MaxCut).
 * Needs the boards/edging from CuttingListMaterialsSeeder (it is run first).
 *
 *   php spark db:seed MaggieTestJobSeeder
 *
 * Target: the job with ref MAGGIE_JOB_REF (default 848205, nelmasibo's "Malaa Kitchen
 * Cabinet"), renamed to "Maggie". Its pieces are REPLACED by the list. If that job is gone,
 * a "Maggie" job is used/created for the owner (MAGGIE_OWNER email or username, default
 * nelmasibo). Ordered/confirmed jobs are never touched.
 *
 * Rows: [part code, length, width, qty, edging L1 L2 W1 W2 (1 = the board's edging), note]
 * MaxCut lists edging as L-L-W-W, which maps to edging_length1, _length2, _width1, _width2.
 */
class MaggieTestJobSeeder extends Seeder
{
    private const JOB_NAME = 'Maggie';

    /** The customer's existing job the list is loaded into (override with MAGGIE_JOB_REF). */
    private const JOB_REF = '848205';

    private const G = 'ONE LENGTH GROOVE';

    /** board name => [edging name, rows] */
    private function boards(): array
    {
        $g = self::G;

        return [
            'WHITE TIMSALES' => ['WHITE TIMSALES 1MM', [
                ['BENDER', 1264, 100, 4, '0000'], ['BENDER', 1064, 100, 3, '0000'], ['BENDER', 1014, 100, 2, '0000'],
                ['BENDER', 964, 100, 38, '0000'], ['BENDER', 944, 100, 12, '0000'], ['BENDER', 864, 100, 54, '0000'],
                ['BENDER', 814, 100, 4, '0000'], ['BENDER', 764, 100, 8, '0000'], ['BENDER', 564, 100, 7, '0000'],
                ['BENDER', 514, 100, 3, '0000'], ['BENDER', 464, 100, 6, '0000'], ['BENDER', 414, 100, 4, '0000'],
                ['BENDER', 364, 100, 4, '0000'], ['BENDER', 314, 100, 2, '0000'], ['BENDER', 114, 100, 4, '0000'],
                ['BLIND PANEL', 780, 500, 1, '0000'],
                ['BTM', 1014, 580, 1, '1000', $g], ['BTM', 864, 580, 7, '1000', $g], ['BTM', 864, 580, 1, '1100'],
                ['BTM', 864, 430, 4, '1000', $g], ['BTM', 814, 480, 2, '1000', $g], ['BTM', 764, 580, 2, '1000', $g],
                ['BTM', 564, 580, 2, '1000', $g], ['BTM', 414, 580, 1, '1000', $g], ['BTM', 364, 580, 2, '1000', $g],
                ['BTM', 314, 580, 1, '1000', $g], ['BTM', 114, 580, 2, '1000', $g],
                ['DRAWER BACK', 502, 250, 8, '1100'], ['DRAWER BACKS', 802, 250, 4, '1100'],
                ['DRAWER FACES', 195, 845, 7, '1111'], ['DRAWER FACES', 195, 745, 6, '1111'],
                ['DRAWER FILLERS', 600, 54, 4, '1100'], ['DRAWER FILLERS', 600, 54, 6, '1000'],
                ['DRAWER FILLERS', 400, 55, 4, '1000'], ['DRAWER FILLERS', 400, 54, 4, '1000'],
                ['DRAWER FLOORING', 802, 364, 2, '0000'], ['DRAWER FLOORING', 752, 414, 5, '0000'],
                ['DRAWER FLOORING', 752, 364, 2, '0000'], ['DRAWER FLOORING', 652, 414, 6, '0000'],
                ['DRAWER FLOORING', 502, 414, 4, '0000'],
                ['DRAWER FRONT', 752, 150, 14, '1100'], ['DRAWER FRONT', 652, 150, 12, '1100'],
                ['DRAWER SIDES', 600, 457, 6, '1011'], ['DRAWER SIDES', 450, 250, 8, '1111'],
                ['DRAWER SIDES', 450, 150, 22, '1111'], ['DRAWER SIDES', 400, 457, 2, '1011'],
                ['DRAWER SIDES', 400, 420, 2, '1011'], ['DRAWER SIDES', 400, 250, 4, '1111'],
                ['DRAWER SIDES', 400, 150, 4, '1111'],
                ['DRAWER TOP', 814, 100, 12, '1100'], ['DRAWER TOP/BTM', 714, 100, 8, '1100'],
                ['FASCIA', 1600, 180, 2, '1111'], ['FASCIA', 1500, 180, 1, '1111'],
                ['FILLER', 2240, 90, 2, '1111'], ['FILLER', 2240, 70, 2, '1111'],
                ['PARTITION', 1346, 556, 3, '1000'],
                ['SHELVES', 1264, 328, 4, '1000'], ['SHELVES', 1062, 548, 5, '1111'], ['SHELVES', 1012, 548, 1, '1111'],
                ['SHELVES', 964, 556, 11, '1000'], ['SHELVES', 964, 516, 7, '1000'], ['SHELVES', 962, 298, 1, '1111'],
                ['SHELVES', 944, 328, 15, '1000'], ['SHELVES', 864, 556, 12, '1000'], ['SHELVES', 862, 548, 5, '1111'],
                ['SHELVES', 862, 400, 3, '1111'], ['SHELVES', 862, 298, 3, '1111'], ['SHELVES', 862, 206, 4, '1111'],
                ['SHELVES', 814, 456, 6, '1000'], ['SHELVES', 762, 548, 2, '1111'], ['SHELVES', 564, 580, 3, '1000'],
                ['SHELVES', 512, 548, 5, '1111'], ['SHELVES', 473, 556, 4, '1000'], ['SHELVES', 464, 556, 1, '1000'],
                ['SHELVES', 462, 298, 1, '1111'], ['SHELVES', 423, 556, 6, '1000'], ['SHELVES', 412, 548, 1, '1111'],
                ['SHELVES', 412, 298, 1, '1111'], ['SHELVES', 312, 548, 1, '1111'], ['SHELVES', 112, 548, 2, '1111'],
                ['SIDES', 2240, 350, 8, '1011', $g], ['SIDES', 2220, 580, 6, '1011', $g], ['SIDES', 2000, 580, 16, '1011', $g],
                ['SIDES', 1950, 580, 6, '1011', $g], ['SIDES', 1950, 540, 6, '1011', $g], ['SIDES', 1200, 580, 4, '1011', $g],
                ['SIDES', 850, 230, 4, '1011', $g], ['SIDES', 800, 330, 12, '1011', $g], ['SIDES', 780, 580, 36, '1011', $g],
                ['SIDES', 780, 580, 2, '1111'], ['SIDES', 780, 480, 4, '1011', $g], ['SIDES', 780, 430, 8, '1011', $g],
                ['SIDES', 610, 330, 6, '1011', $g], ['SIDES', 600, 330, 2, '1011', $g], ['SIDES', 500, 580, 6, '1011', $g],
                ['SIDES', 500, 540, 6, '1011', $g], ['SIDES', 450, 580, 12, '1011', $g], ['SIDES', 420, 580, 2, '1011', $g],
                ['SKIRTING', 1600, 100, 2, '1111'], ['SKIRTING', 1500, 100, 1, '1111'],
                ['TOP', 1014, 100, 2, '1100'], ['TOP', 864, 100, 16, '1100'], ['TOP', 814, 100, 4, '1100'],
                ['TOP', 764, 100, 4, '1100'], ['TOP', 564, 100, 4, '1100'], ['TOP', 414, 100, 2, '1100'],
                ['TOP', 314, 100, 2, '1100'],
                ['TOP/BTM', 1264, 350, 2, '1000', $g], ['TOP/BTM', 1064, 580, 2, '1000', $g], ['TOP/BTM', 964, 580, 22, '1000', $g],
                ['TOP/BTM', 964, 540, 12, '1000', $g], ['TOP/BTM', 964, 330, 4, '1000', $g], ['TOP/BTM', 944, 350, 6, '1000', $g],
                ['TOP/BTM', 864, 580, 20, '1000', $g], ['TOP/BTM', 864, 330, 8, '1000', $g], ['TOP/BTM', 864, 230, 4, '1000', $g],
                ['TOP/BTM', 764, 330, 4, '1000', $g], ['TOP/BTM', 564, 580, 2, '1000', $g], ['TOP/BTM', 514, 580, 2, '1000', $g],
                ['TOP/BTM', 464, 580, 4, '1000', $g], ['TOP/BTM', 464, 330, 2, '1000', $g], ['TOP/BTM', 414, 330, 2, '1000', $g],
                ['TOPS', 864, 100, 10, '1100'], ['TOPS', 364, 100, 4, '1100'], ['TOPS', 114, 100, 4, '1100'],
            ]],
            'WHITE PLY 3MM' => [null, [
                ['PLY', 2220, 1000, 1, '0000'], ['PLY', 2220, 960, 3, '0000'], ['PLY', 2220, 280, 1, '0000'],
                ['PLY', 2200, 1080, 1, '0000'], ['PLY', 2200, 580, 1, '0000'], ['PLY', 1980, 980, 2, '0000'],
                ['PLY', 1980, 880, 5, '0000'], ['PLY', 1980, 480, 1, '0000'], ['PLY', 1930, 980, 6, '0000'],
                ['PLY', 1180, 880, 2, '0000'], ['PLY', 830, 880, 2, '0000'], ['PLY', 780, 980, 1, '0000'],
                ['PLY', 780, 880, 3, '0000'], ['PLY', 780, 480, 1, '0000'], ['PLY', 780, 430, 1, '0000'],
                ['PLY', 770, 1030, 1, '0000'], ['PLY', 770, 880, 11, '0000'], ['PLY', 770, 830, 2, '0000'],
                ['PLY', 770, 780, 2, '0000'], ['PLY', 770, 580, 2, '0000'], ['PLY', 770, 430, 1, '0000'],
                ['PLY', 770, 380, 2, '0000'], ['PLY', 770, 330, 1, '0000'], ['PLY', 770, 130, 2, '0000'],
                ['PLY', 610, 580, 1, '0000'], ['PLY', 590, 880, 1, '0000'], ['PLY', 590, 780, 2, '0000'],
                ['PLY', 590, 580, 1, '0000'], ['PLY', 580, 980, 1, '0000'], ['PLY', 480, 980, 6, '0000'],
                ['PLY', 430, 980, 2, '0000'], ['PLY', 430, 880, 3, '0000'], ['PLY', 430, 480, 1, '0000'],
                ['PLY', 400, 980, 1, '0000'],
            ]],
            'WHITE MDF 16MM' => ['WHITE TIMSALES 1MM', [
                ['DRAWER BACKS', 774, 150, 3, '1111'], ['DRAWER BACKS', 774, 70, 2, '1111'],
                ['DRAWER BACKS', 274, 150, 2, '1111'], ['DRAWER BACKS', 274, 70, 4, '1111'],
                ['DRAWER FLOORING', 784, 500, 5, '1111'], ['DRAWER FLOORING', 284, 500, 6, '1111'],
            ]],
            'DUNBLANE GREY' => ['DUNBLANE GREY', [
                ['BACK', 1964, 464, 1, '0000'], ['BACK', 1164, 464, 1, '0000'], ['BACK', 204, 1564, 1, '0000'],
                ['BACK', 204, 864, 1, '0000'], ['BACK PANELS', 2414, 364, 2, '0000'],
                ['DOOR', 2445, 495, 5, '1111'], ['DOOR', 2445, 445, 6, '1111'], ['DOOR', 1995, 445, 4, '1111'],
                ['DOOR', 1195, 445, 4, '1111'], ['DOOR', 775, 445, 14, '1111'],
                ['DOOR', 775, 420, 4, '1111', 'CNC HOLES FOR BREATHERS'],
                ['DOORS', 845, 445, 4, '1111'], ['DOORS', 615, 445, 2, '1111'],
                ['DRAWER FACES', 385, 895, 2, '1111'], ['DRAWER FACES', 385, 595, 4, '1111'],
                ['FASCIA', 2700, 150, 4, '1111'], ['FASCIA', 2550, 160, 2, '1111'], ['FASCIA', 1800, 300, 2, '1111'],
                ['FASCIA', 1600, 180, 2, '1111'], ['FASCIA', 1050, 350, 3, '1111'], ['FASCIA', 600, 280, 1, '1111'],
                ['FILLER', 2700, 150, 2, '1111'], ['FILLER', 2450, 50, 2, '1111'], ['FILLER', 2000, 60, 2, '1111'],
                ['FILLER', 1200, 60, 2, '1111'], ['FILLER', 860, 180, 4, '1111'], ['FILLER', 850, 60, 6, '1111'],
                ['FILLER', 780, 60, 6, '1111'], ['FILLER', 780, 50, 4, '1111'],
                ['FIXED PANEL', 2740, 600, 1, '1111'], ['FIXED PANEL', 2700, 600, 2, '1111'],
                ['FIXED PANEL', 2100, 600, 2, '1111'], ['FIXED PANEL', 1500, 600, 2, '1111'],
                ['FIXED PANEL', 1010, 250, 2, '1111'], ['FIXED PANEL', 960, 180, 2, '1111'],
                ['FIXED PANEL', 870, 600, 3, '1111'], ['FIXED PANEL', 615, 395, 4, '1111'],
                ['FLOATING SHELVES', 1800, 250, 4, '1111', '40MM LIPPING'], ['FLOATING SHELVES', 1760, 250, 1, '1111'],
                ['SHELVES', 464, 380, 6, '1000'], ['SHELVES', 364, 380, 10, '1000'],
                ['SIDE FILLER', 2450, 85, 8, '1111'], ['SIDE PANEL', 240, 350, 4, '1011'],
                ['SIDES', 2450, 400, 4, '1011'], ['SIDES', 2000, 400, 2, '1011'], ['SIDES', 1200, 400, 2, '1011'],
                ['SKIRTING', 2700, 100, 4, '1111'], ['SKIRTING', 2550, 100, 1, '1111'],
                ['SKIRTING', 1800, 100, 2, '1111'], ['SKIRTING', 600, 100, 1, '1111'],
                ['TOP', 1800, 500, 2, '1111', '40MM LIPPING TOGETHER'], ['TOP', 464, 400, 4, '1000'],
                ['TOP STRIPS', 614, 100, 4, '1100'],
                ['TOP/BTM', 1564, 350, 2, '1000'], ['TOP/BTM', 864, 350, 2, '1000'], ['TOP/BTM', 364, 400, 4, '1000'],
            ]],
            'BLOCK BOARD WHITE' => ['WHITE TIMSALES 1MM', [
                ['BTM', 864, 580, 1, '1100'], ['SIDES', 780, 580, 2, '1111'], ['TOP STRIPS', 864, 100, 4, '1100'],
            ]],
            'HARVARD CHERRY' => ['HARVARD CHERRY 1MM', [
                ['BACK', 2264, 464, 1, '0000'], ['BACK', 1964, 464, 1, '0000'],
                ['FASCIA', 600, 300, 2, '1111'], ['FASCIA', 600, 160, 2, '1111'],
                ['FILLER', 2300, 50, 4, '1111'], ['FILLER', 2000, 50, 4, '1111'],
                ['SIDES', 2300, 400, 2, '1011'], ['SIDES', 2000, 400, 2, '1011'],
                ['SKIRTING', 600, 100, 1, '1111'], ['TOP/BTM', 464, 400, 4, '1000'],
            ]],
        ];
    }

    /** Cutting-list board name => names it may have in KBM (see CuttingListMaterialsSeeder). */
    private const BOARD_ALIASES = [
        'HARVARD CHERRY' => ['HARVARD CHERRY', 'Harvard Cherry particle boards'],
    ];

    public function run()
    {
        $this->call(CuttingListMaterialsSeeder::class);

        $db       = $this->db;
        $sheets   = model(SheetsModel::class);
        $edgings  = model(EdgingModel::class);
        $jobs     = model(JobModel::class);
        $projects = model(ProjectModel::class);

        $owner = $this->owner();
        if (!$owner) {
            echo "  No owner found (set MAGGIE_OWNER to an email or username).\n";
            return;
        }

        // Resolve boards and edging first, and check every piece fits before writing anything.
        $plan = [];
        $problems = [];
        foreach ($this->boards() as $boardName => [$edgingName, $rows]) {
            $names = array_map('strtolower', self::BOARD_ALIASES[$boardName] ?? [$boardName]);
            $sheet = $sheets->whereIn('LOWER(name)', $names)->first();
            if (!$sheet) {
                $problems[] = "board {$boardName} not found";
                continue;
            }
            $edging = $edgingName ? $edgings->where('LOWER(name)', strtolower($edgingName))->first() : null;
            if ($edgingName && !$edging) {
                $problems[] = "edging {$edgingName} not found";
                continue;
            }

            $allowed = SheetsModel::allowedOrientations(SheetsModel::grainDirection($sheet));
            foreach ($rows as $row) {
                [$code, $length, $width, $qty, $edges] = $row;
                $fits = ($allowed['normal'] && $length <= $sheet['length'] && $width <= $sheet['width'])
                     || ($allowed['turned'] && $length <= $sheet['width'] && $width <= $sheet['length']);
                if (!$fits) {
                    $problems[] = "{$boardName}: {$code} {$length}x{$width} does not fit {$sheet['length']}x{$sheet['width']} (grain {$sheet['grain_direction']})";
                }
                $plan[] = [$sheet, $edging, $row];
            }
        }
        if ($problems) {
            echo "  Not created:\n    - " . implode("\n    - ", $problems) . "\n";
            return;
        }

        $db->transStart();

        // The target job: by ref, else an earlier "Maggie" job of the owner.
        $old = $jobs->where('ref_number', getenv('MAGGIE_JOB_REF') ?: self::JOB_REF)->first()
            ?: $jobs->where('name', self::JOB_NAME)->where('created_by', $owner['id'])->first();
        if ($old) {
            $owner = $this->db->table('users')->where('id', $old['created_by'])->get()->getRowArray();
            if (JobModel::isLocked($old)) {
                echo "  '{$old['name']}' is already ordered/confirmed: left as it is.\n";
                $db->transComplete();
                return;
            }
            $db->table('optimize_boards')->where('job_id', $old['id'])->delete();
            $db->table('optimizations')->where('job_id', $old['id'])->delete();
            $db->table('projects')->where('job_id', $old['id'])->delete();
            $jobs->update($old['id'], ['name' => self::JOB_NAME, 'status' => 'draft']);
            $jobId = (int) $old['id'];
        } else {
            $jobId = (int) $jobs->insert(['name' => self::JOB_NAME, 'status' => 'draft', 'created_by' => $owner['id']]);
        }

        $pieces = 0;
        foreach ($plan as [$sheet, $edging, $row]) {
            [$code, $length, $width, $qty, $edges] = $row;
            $note = $code . (isset($row[5]) ? ' - ' . $row[5] : '');
            $e = static fn (int $i) => ($edging && $edges[$i] === '1') ? (int) $edging['id'] : null;

            $projects->insert([
                'job_id'         => $jobId,
                'sheet_id'       => (int) $sheet['id'],
                'sheet_length'   => $length,
                'sheet_width'    => $width,
                'quantity'       => $qty,
                'edging_length1' => $e(0),
                'edging_length2' => $e(1),
                'edging_width1'  => $e(2),
                'edging_width2'  => $e(3),
                'other_details'  => $note,
                'created_by'     => $owner['id'],
            ]);
            $pieces += $qty;
        }
        $projects->reassignLabels($jobId);

        $db->transComplete();

        $job = $jobs->find($jobId);
        echo '  Job "' . self::JOB_NAME . "\" for {$owner['username']}: " . count($plan) . " rows, {$pieces} pieces.\n";
        echo "  Open: /jobs/manage-projects/{$job['slug']}\n";
    }

    /** MAGGIE_OWNER (email or username), else nelmasibo. */
    private function owner(): ?array
    {
        $who = getenv('MAGGIE_OWNER') ?: 'nelmasibo';

        return $this->db->table('users')
            ->groupStart()->where('email', $who)->orWhere('username', $who)->groupEnd()
            ->get()->getRowArray();
    }
}
