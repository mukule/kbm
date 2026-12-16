<?php

namespace App\Controllers;

use Mpdf\Mpdf;
use App\Models\OptimizeModel;
use App\Models\JobModel;
use App\Models\ProjectModel;
use App\Models\BoardTypeModel;
use App\Models\SheetsModel;
use App\Models\ColorsModel;
use App\Models\BladeSizeModel;
use App\Models\CuttingRatesModel;
use App\Models\EdgingModel;
use App\Models\UserModel;
use App\Models\BillingAddressModel;
use App\Models\OptimizeBoardModel;
use App\Models\PesapalTransactionsModel;
use App\Models\MpesaPaymentModel;
use App\Libraries\LayoutSheet;

class OptimizeController extends BaseController
{
    protected $jobModel;
    protected $userModel;
    protected $billingAddressModel;
    protected $projectModel;
    protected $optimizeModel;
    protected $boardTypeModel;
    protected $sheetModel;
    protected $colorModel;
    protected $cuttingRatesModel;
    protected $bladeSizeModel;
    protected $edgingModel;
    protected $optimizeBoardModel;
    protected $mpesaPaymentModel;

    public function __construct()
    {
        $this->jobModel = new JobModel();
        $this->userModel = new UserModel();
        $this->billingAddressModel = new BillingAddressModel();
        $this->projectModel = new ProjectModel();
        $this->optimizeModel = new OptimizeModel();
        $this->boardTypeModel = new BoardTypeModel();
        $this->sheetModel = new SheetsModel();
        $this->colorModel = new ColorsModel();
        $this->cuttingRatesModel = new CuttingRatesModel();
        $this->bladeSizeModel = new BladeSizeModel();
        $this->edgingModel = new EdgingModel();
        $this->optimizeBoardModel = new OptimizeBoardModel();
        $this->mpesaPaymentModel = new MpesaPaymentModel();
         helper('email_helper');
        helper('email_helper');
        helper('optimization');
        helper('BoardOptimizer');
        helper('board_usage_helper');


    }

   
public function optimize($jobSlug)
{
    $job = $this->jobModel->findAccessibleBySlug($jobSlug);
    if (!$job) {
        return redirect()->back()->with('error', 'Job not found');
    }

   
    if (\App\Models\JobModel::isLocked($job)) {
        return redirect()->to('/projects/cutting_list/' . $job['slug'])->with('error', \App\Models\JobModel::lockedMessage($job));
    }

    // Delete previous optimizations
    $this->optimizeModel->where('job_id', $job['id'])->delete();

    $projects = $this->projectModel->where('job_id', $job['id'])->findAll();
    if (empty($projects)) {
        return redirect()->back()->with('error', 'No projects found for this job');
    }

    // Process each project
    foreach ($projects as $project) {
        $this->processProject($job, $project);
    }

    // Record the boards (layouts are drawn on demand) and update status
    $this->recordJobLayouts($job);
    $this->jobModel->updateJobStatus($job['id'], 'optimized');

    return redirect()->to(base_url('/jobs/optimizations/' . $jobSlug))
                     ->with('success', 'Optimization completed successfully');
}


private function processProject($job, $project)
{
    $sheet = $this->sheetModel->find($project['sheet_id']);
    $boardType = $this->boardTypeModel->find($project['board_type_id']);

    $boardName = ($boardType ? $boardType['name'] . ' ' : '') . ($sheet ? $sheet['name'] : 'Unknown');
    $boardId = $sheet ? $sheet['id'] : $project['sheet_id'];

    $actualLength = $sheet ? (float) $sheet['length'] : 0;
    $actualWidth = $sheet ? (float) $sheet['width'] : 0;
    

    $color = $this->getColorDetails($sheet);
    $colorName = $color ? trim(($color['color_type'] ?? '') . ' ' . ($color['name'] ?? 'Unknown')) : 'Unknown';

    $boardPrice = $sheet ? (float) $sheet['selling_price'] : 0;
    $boardDiscount = $sheet ? (float) $sheet['discount'] : 0;

    $edgingData = $this->getEdgingData($project);

    // Cutting size: the finished size less each edged side's allowance (EdgeAllowance).
    $cut = \App\Libraries\EdgeAllowance::cutSize(
        (float) ($project['sheet_length'] ?? 0),
        (float) ($project['sheet_width'] ?? 0),
        array_map(static fn ($side) => $side['id'], $edgingData),
        $this->edgeAllowances()
    );

    $selectedEdgingId = null;
    $selectedEdgingPrice = 0;
    $selectedEdgingDiscount = 0;

    $edgingOrder = ['length1', 'length2', 'width1', 'width2'];

    foreach ($edgingOrder as $field) {
        if (isset($edgingData[$field]['id']) && (int) $edgingData[$field]['id'] > 0) {
            $selectedEdgingId = (int) $edgingData[$field]['id'];
            $selectedEdgingPrice = (float) $edgingData[$field]['price'];
            $selectedEdgingDiscount = (float) $edgingData[$field]['discount'];
            break;
        }
    }

    $bladeSize = $this->bladeSizeModel->first();
    $bladeSizeValue = $bladeSize ? $bladeSize['size'] : null;

    $cuttingRates = $this->cuttingRatesModel->first();
    $cuttingCost = $cuttingRates ? (float) $cuttingRates['rate'] : 0;

    $slug = strtolower(url_title($job['name'] . '-' . uniqid(), '-', true));

   
    $edgedDimensions = [];

   
    if (($project['edging_length1'] ?? 0) > 0) {
        $edgedDimensions['Length Side 1'] = $project['sheet_length'];  
    }
    if (($project['edging_length2'] ?? 0) > 0) {
        $edgedDimensions['Length Side 2'] = $project['sheet_length'];
    }
    if (($project['edging_width1'] ?? 0) > 0) {
        $edgedDimensions['Width Side 1'] = $project['sheet_width'];
    }
    if (($project['edging_width2'] ?? 0) > 0) {
        $edgedDimensions['Width Side 2'] = $project['sheet_width'];
    }

  $totalEdging = array_sum($edgedDimensions);
    $quantity = (int) ($project['quantity'] ?? 1); 
    $totalEdgingForAll = $totalEdging * $quantity;

    
    $totalEdgingMeters = $totalEdging / 1000;
    $totalEdgingForAllMeters = $totalEdgingForAll / 1000;

    $edgingTotalPrice = $selectedEdgingPrice * $totalEdgingForAllMeters;



    $optimizationData = [
        'job_id'           => $job['id'],
        'project_id'       => $project['id'],
        'board_id'         => $boardId,
        'created_by'       => $project['created_by'],
        'project_name'     => $project['name'],
        'board_name'       => $boardName,
        'color_name'       => $colorName,
        'color_id'         => $color ? $color['id'] : null,
        'length'           => $cut['length'],              // cutting size (what the saw cuts)
        'width'            => $cut['width'],
        'product_length'   => $project['sheet_length'] ?? 0, // finished size, as entered
        'product_width'    => $project['sheet_width'] ?? 0,
        'actual_length'    => $actualLength,
        'actual_width'     => $actualWidth,
        'quantity'         => $project['quantity'] ?? 1,
        'board_price'      => $boardPrice,
        'board_discount'   => $boardDiscount,
        'edging_id'        => $selectedEdgingId,
        'edging_price'     => $edgingTotalPrice,
        'edging_discount'  => $selectedEdgingDiscount,
        'cutting_cost'     => $cuttingCost,
        'blade_size'       => $bladeSizeValue,
        'slug'             => $slug,
        'edging_length1'   => ($project['edging_length1'] ?? 0) > 0 ? 1 : 0,
        'edging_length2'   => ($project['edging_length2'] ?? 0) > 0 ? 1 : 0,
        'edging_width1'    => ($project['edging_width1'] ?? 0) > 0 ? 1 : 0,
        'edging_width2'    => ($project['edging_width2'] ?? 0) > 0 ? 1 : 0,
        'total_edging_length' => round($totalEdgingForAllMeters, 2),

    ];

    $this->optimizeModel->insert($optimizationData);
}

    private function getColorDetails($sheet)
    {
        if (!$sheet || !$sheet['color_id']) {
            return null;
        }

        return $this->colorModel
            ->select('colors.*, color_types.name as color_type')
            ->join('color_types', 'color_types.id = colors.color_type_id', 'left')
            ->where('colors.id', $sheet['color_id'])
            ->first();
    }

   
    /** @var array<int, float>|null edging id => mm taken off per edged side */
    private ?array $edgeAllowanceMap = null;

    /** Each edging's allowance per edged side (edging.optimize_thickness, mm). */
    private function edgeAllowances(): array
    {
        if ($this->edgeAllowanceMap === null) {
            $this->edgeAllowanceMap = [];
            foreach ($this->edgingModel->select('id, optimize_thickness')->findAll() as $edging) {
                $this->edgeAllowanceMap[(int) $edging['id']] = (float) $edging['optimize_thickness'];
            }
        }

        return $this->edgeAllowanceMap;
    }

    private function getEdgingData($project)
{
    $edgingData = [
        'length1' => ['id' => null, 'name' => '0', 'price' => 0, 'discount' => 0],
        'length2' => ['id' => null, 'name' => '0', 'price' => 0, 'discount' => 0],
        'width1'  => ['id' => null, 'name' => '0', 'price' => 0, 'discount' => 0],
        'width2'  => ['id' => null, 'name' => '0', 'price' => 0, 'discount' => 0]
    ];

    $edgingIDs = [
        'length1' => $project['edging_length1'] ?? null,
        'length2' => $project['edging_length2'] ?? null,
        'width1'  => $project['edging_width1'] ?? null,
        'width2'  => $project['edging_width2'] ?? null
    ];

    foreach ($edgingIDs as $key => $edgingID) {
        if (!empty($edgingID)) {
            $edging = $this->edgingModel->find($edgingID);
            if ($edging) {
                $edgingData[$key] = [
                    'id'       => (int) $edging['id'], 
                    'name'     => $edging['name'],
                    'price'    => (float) $edging['rate'],
                    'discount' => (float) $edging['discount']
                ];
            }
        }
    }

    return $edgingData;
}


public function optimizations($jobSlug)
{
    $job = $this->jobModel->findAccessibleBySlug($jobSlug);
    if (!$job) {
        return redirect()->back()->with('error', 'Job not found');
    }

    $boards = $this->optimizeModel
        ->select('board_name')
        ->where('job_id', $job['id'])
        ->groupBy('board_name')
        ->findAll();

    $totalBoardsUsed = 0;
    $totalPieces = 0;
    $cuttingLists = [];

    foreach ($boards as $board) {
        $boardName = $board['board_name'];
        $cuttingList = getCuttingList($job['id'], $boardName);

        if (empty($cuttingList)) {
            continue;
        }

        // Sort pieces by area (largest first)
        usort($cuttingList, function ($a, $b) {
            return ($b['width'] * $b['length']) <=> ($a['width'] * $a['length']);
        });

        // Ensure each piece has a project label
        foreach ($cuttingList as &$piece) {
            $piece['label'] = $piece['project_label'] ?? null;
        }
        unset($piece);

        $optimizedBoards = optimizeBoardUsage($job['id'], $boardName);
        $numBoardsUsed = count($optimizedBoards);

        $totalBoardsUsed += $numBoardsUsed;
        foreach ($cuttingList as $item) {
            $totalPieces += $item['quantity'];
        }

        // Average board wastage
        $totalBoardWastage = array_sum(array_column($optimizedBoards, 'percentage_wastage'));
        $averageWastage = ($numBoardsUsed > 0) ? ($totalBoardWastage / $numBoardsUsed) : 0;

        $cuttingLists[$boardName] = [
            'cuttingList' => $cuttingList,
            'numBoardsUsed' => $numBoardsUsed,
            'percentageWastage' => round($averageWastage, 2),
        ];
    }

    // Sort the cutting lists by first project label alphabetically
    if (!empty($cuttingLists)) {
        $sortFn = function ($aBoardName, $bBoardName) use ($cuttingLists) {
            $getFirstLabel = function ($boardName) use ($cuttingLists) {
                if (!isset($cuttingLists[$boardName])) return 'ZZZ';
                $labels = array_column($cuttingLists[$boardName]['cuttingList'], 'label');
                sort($labels, SORT_STRING);
                return $labels[0] ?? 'ZZZ';
            };
            return strcmp($getFirstLabel($aBoardName), $getFirstLabel($bBoardName));
        };

        uksort($cuttingLists, $sortFn);
    }

    $overallWastagePercentage = $this->calculateTotalWastage($job['id']);

    // Cutting layouts, drawn as vectors (same drawings as the Job Layout PDF).
    $plan = $this->jobLayouts($job);
    $layouts = [];
    foreach ($plan['layouts'] as $layout) {
        $layouts[] = [
            'title'       => "Layout {$layout['number']} of {$layout['of']} (x{$layout['occurrences']}) - {$layout['sheet_name']}",
            'subtitle'    => LayoutSheet::num($layout['length']) . ' x ' . LayoutSheet::num($layout['width']) . ' mm · '
                . count($layout['pieces']) . ' panels · wastage ' . $layout['waste_pct'] . '% · cut length '
                . number_format($layout['cut_length']) . ' mm',
            'svg'         => LayoutSheet::svg($layout, $layout['width'], $layout['length']),
            'parts'       => $layout['parts'],
            'number'      => $layout['number'],
            'sheet_name'  => $layout['sheet_name'],
            'occurrences' => $layout['occurrences'],
            'panels'      => count($layout['pieces']),
            'waste_pct'   => $layout['waste_pct'],
            'search'      => $this->layoutSearchText($layout),
        ];
    }

    $data = [
        'title' => $job['name'] . ' - Optimization Result',
        'job' => $job,
        'totalBoardsUsed' => $totalBoardsUsed,
        'totalPieces' => $totalPieces,
        'cuttingLists' => $cuttingLists,
        'layouts' => $layouts,
        'boards' => $boards,
        'overallWastage' => $overallWastagePercentage,
    ];

    return view('project/optimizations', $data);
}


    private function getAllBoardsForJob($jobId)
    {
        return $this->optimizeModel
            ->select('board_name, actual_width, actual_length')
            ->where('job_id', $jobId)
            ->groupBy(['board_name', 'actual_width', 'actual_length'])
            ->findAll();
    }

    private function filterCuttingListForBoard($cuttingLists, $board)
    {
        return array_values(array_filter($cuttingLists, function ($cut) use ($board) {
            return $cut['board_name'] === $board['board_name'] &&
                   $cut['actual_width'] === $board['actual_width'] &&
                   $cut['actual_length'] === $board['actual_length'];
        }));
    }


public function generateCuttingList($jobSlug)
{
    $job = $this->reportJob($jobSlug);
    if (!is_array($job)) {
        return $job;
    }

    $plan = $this->jobLayouts($job);
    if (!$plan['layouts']) {
        return redirect()->back()->with('error', 'No cutting list data found');
    }
    @set_time_limit(180);

    $materials = $this->jobMaterials($job, $plan);
    $info = $this->reportInfo($job);
    $t = $plan['totals'];
    $num = fn ($v) => number_format((float) $v, 0, '.', ',');

    $html = $this->reportHeader('Cutting List', [
        'Job Reference' => '#' . $info['ref'] . ' - ' . $job['name'],
        'Client Name'   => $info['client'],
        'Phone Number'  => $info['phone'],
        'Email'         => $info['email'],
        'Date'          => $info['date'],
    ], [
        'Total Sheets'   => $t['sheets'],
        'Job Panels'     => $t['panels'],
        'Job Wastage'    => $t['waste_pct'] . ' %',
        'Job Cut Length' => $num($t['cut']) . ' mm',
        'Materials'      => count($materials),
    ]);

    foreach ($materials as $m) {
        $html .= $this->cuttingListTable($m);
    }
    $html .= $this->accessoriesBlock($job);

    $mpdf = $this->reportPdf('A4-L', 'Cutting List - ' . $job['name']);
    $mpdf->WriteHTML($this->reportCss(), \Mpdf\HTMLParserMode::HEADER_CSS);
    $mpdf->WriteHTML($html, \Mpdf\HTMLParserMode::HTML_BODY);

    return $mpdf->Output('Cutting_List_' . preg_replace('/[^A-Za-z0-9_-]/', '_', $job['name']) . '.pdf', 'D');
}

/** Job for a report, or a redirect response when it is missing or not the user's. */
private function reportJob($jobSlug)
{
    if (empty($jobSlug) || !is_string($jobSlug)) {
        return redirect()->back()->with('error', 'Invalid job slug');
    }
    $job = $this->jobModel->findAccessibleBySlug($jobSlug);

    return $job ?: redirect()->back()->with('error', 'Job not found');
}

/** Client details and date printed in report headers. */
private function reportInfo(array $job): array
{
    $client = $this->userModel->find($job['created_by']);

    return [
        'ref'    => $job['ref_number'] ?? $job['id'],
        'client' => $client ? trim($client['username'] . (!empty($client['company']) ? ' - ' . $client['company'] : '')) : '',
        'phone'  => $client['phone'] ?? '',
        'email'  => $client['email'] ?? '',
        'date'   => date('j/n/Y'),
    ];
}

/** mPDF set up for the MaxCut-style reports. */
private function reportPdf(string $format, string $title): \Mpdf\Mpdf
{
    $mpdf = new \Mpdf\Mpdf([
        'format' => $format,
        'margin_top' => 10, 'margin_bottom' => 16, 'margin_left' => 10, 'margin_right' => 10,
        'margin_footer' => 6,
        'default_font' => 'dejavusanscondensed',
        'whitelistStreamWrappers' => ['file'], // no http(s) fetches from PDF HTML
    ]);
    $mpdf->SetTitle($title);
    $this->companyFooter($mpdf);

    return $mpdf;
}

/** Footer on every PDF: our name and contacts, page number, date. Styles inline (works before any CSS is written). */
private function companyFooter(\Mpdf\Mpdf $mpdf): void
{
    $mpdf->SetHTMLFooter(company()->pdfFooter());
}

private function reportCss(): string
{
    return <<<CSS
body { font-family: dejavusanscondensed; font-size: 8pt; color: #000000; }
div.head { border: 0.3mm solid #333333; margin-bottom: 1mm; }
table.title { border-collapse: collapse; border-bottom: 0.3mm solid #333333; }
table.title td { padding: 1.2mm 2mm; vertical-align: middle; }
table.title td.t { font-size: 13pt; text-align: center; }
table.head { border-collapse: collapse; margin: 1.2mm 0 1mm 0; }
.band { text-align: center; font-size: 13pt; font-weight: bold; letter-spacing: 0.5mm; padding: 1.2mm 2mm; border-bottom: 0.3mm solid #333333; }
table.head td { padding: 0.6mm 2mm; font-size: 8.5pt; vertical-align: top; }
table.head td.k { width: 16%; white-space: nowrap; }
.mat { font-weight: bold; font-size: 8.5pt; padding: 1.5mm 0 0.3mm 0; border-bottom: 0.3mm solid #333333; }
table.cl { width: 100%; border-collapse: collapse; border: 0.3mm solid #333333; margin-bottom: 1mm; }
table.cl th { font-weight: bold; text-align: left; padding: 0.6mm 1.2mm; font-size: 8pt; border-bottom: 0.2mm solid #333333; }
table.cl th.grp { text-align: center; border-bottom: 0.2mm solid #333333; }
table.cl td { padding: 0.6mm 1.2mm; font-size: 8pt; border-bottom: 0.15mm solid #333333; vertical-align: top; }
table.cl td.n { white-space: nowrap; }
.bar { font-weight: bold; font-size: 10pt; border: 0.3mm solid #333333; padding: 0.8mm 2mm; margin: 2mm 0 1mm 0; }
table.blk { border-collapse: collapse; margin: 1.5mm 0 1.5mm 3mm; page-break-inside: avoid; }
table.blk td { padding: 0.15mm 1mm; font-size: 8.5pt; }
table.blk td.name { font-weight: bold; padding-bottom: 0.4mm; }
div.foot { border-top: 0.2mm solid #333333; padding-top: 1mm; }
div.foot td { font-size: 7.5pt; color: #333333; }
CSS;
}

/** The boxed title block at the top of a report: logo, title, two columns of "Label : value". */
private function reportHeader(string $title, array $left, array $right, bool $withCompany = false): string
{
    $e = fn ($v) => esc((string) $v);
    $logo = company()->logoFile();
    $rows = '';
    $l = array_keys($left);
    $r = array_keys($right);
    for ($i = 0, $n = max(count($l), count($r)); $i < $n; $i++) {
        $rows .= '<tr>'
            . (isset($l[$i]) ? "<td class='k'>{$e($l[$i])} :</td><td>{$e($left[$l[$i]])}</td>" : '<td></td><td></td>')
            . (isset($r[$i]) ? "<td class='k'>{$e($r[$i])} :</td><td>{$e($right[$r[$i]])}</td>" : '<td></td><td></td>')
            . '</tr>';
    }

    if ($withCompany) {
        // Customer document: centred letterhead, then the title band.
        return $this->letterhead()
            . "<div class='head'><div class='band'>{$e($title)}</div>"
            . "<table class='head' width='100%'>{$rows}</table></div>";
    }

    return "<div class='head'>
      <table class='title' width='100%'><tr>
        <td width='25%'><img src='{$logo}' style='height:7mm;'></td>
        <td width='50%' class='t'>{$e($title)}</td>
        <td width='25%'></td></tr></table>
      <table class='head' width='100%'>{$rows}</table>
    </div>";
}

/** Centred letterhead for customer documents (quotation, invoice): logo, name, address, contacts. Inline styles so it works in any PDF stylesheet. */
private function letterhead(): string
{
    return company()->pdfLetterhead();
}

/** One material's part rows, as in MaxCut's cutting list (actual size, edging, cutting size, notes). */
private function cuttingListTable(array $m): string
{
    $e = fn ($v) => esc((string) $v);
    $mm = fn ($v) => LayoutSheet::num($v) . ' mm';

    $rows = '';
    foreach ($m['rows'] as $r) {
        $rows .= '<tr>'
            . "<td>{$e($r['code'])}</td>"
            . "<td class='n'>{$mm($r['length'])}</td><td class='n'>{$mm($r['width'])}</td><td>{$r['qty']}</td>"
            . "<td>{$e($r['edging'])}</td>"
            // Cutting size: the actual (finished) size less the edging allowance on edged sides.
            . "<td class='n'>{$mm($r['cut_length'])}</td><td class='n'>{$mm($r['cut_width'])}</td><td>{$r['qty']}</td>"
            . "<td>{$e($r['notes'])}</td>"
            . '</tr>';
    }

    return "<div class='mat'>{$e($m['name'])}</div>
    <table class='cl' repeat_header='1'>
      <thead>
        <tr><th colspan='5' class='grp'>Actual Size</th><th colspan='4' class='grp'>Cutting Size</th></tr>
        <tr><th width='11%'>Code</th><th width='8%'>Length</th><th width='8%'>Width</th><th width='4%'>Qty</th><th width='29%'>Edging (L-L-W-W)</th>
            <th width='8%'>Length</th><th width='8%'>Width</th><th width='4%'>Qty</th><th width='20%'>Notes</th></tr>
      </thead>
      <tbody>{$rows}</tbody>
    </table>";
}

/**
 * The job's materials in name order (as MaxCut lists them): sheet details, the part
 * rows in the order they were entered, and the totals from the cutting plan.
 * Also returns edging totals per edging material.
 */
private function jobMaterials(array $job, array $plan): array
{
    $rows = $this->optimizeModel
        ->select('optimizations.*, projects.label, projects.other_details')
        ->join('projects', 'projects.id = optimizations.project_id', 'left')
        ->where('optimizations.job_id', $job['id'])
        ->orderBy('optimizations.id', 'ASC')
        ->findAll();

    $edgings = [];
    foreach ($this->edgingModel->select('id, name, display_thickness')->findAll() as $edging) {
        $edgings[$edging['id']] = $edging;
    }

    $materials = [];
    foreach ($rows as $row) {
        $id = (int) $row['board_id'];
        if (!isset($materials[$id])) {
            $sheet = $this->sheetModel->find($id) ?? [];
            $materials[$id] = [
                'name'      => $sheet['name'] ?? $row['board_name'],
                'code'      => (string) ($sheet['code'] ?? ''),
                'thickness' => isset($sheet['height']) ? LayoutSheet::num($sheet['height']) : '',
                'length'    => $sheet['length'] ?? $row['actual_length'],
                'width'     => $sheet['width'] ?? $row['actual_width'],
                'grain'     => $sheet ? SheetsModel::grainDirection($sheet) : SheetsModel::GRAIN_NONE,
                'rows'      => [],
                // Prices as recorded at optimize time (all rows of a board carry the same).
                'board_price'    => (float) $row['board_price'],
                'board_discount' => (float) ($row['board_discount'] ?? 0), // percent
                'cutting_rate'   => (float) ($row['cutting_cost'] ?? 0),   // per sheet
                'sheets' => 0, 'panels' => 0, 'cut' => 0.0, 'used' => 0.0, 'area' => 0.0,
            ];
        }

        // Edging per side, MaxCut order L-L-W-W: the edging's name where edged, else 0.
        $edgingName = !empty($row['edging_id']) ? ($edgings[$row['edging_id']]['name'] ?? 'Edging') : 'Edging';
        $sides = [];
        foreach (['edging_length1', 'edging_length2', 'edging_width1', 'edging_width2'] as $col) {
            $sides[] = !empty($row[$col]) ? $edgingName : '0';
        }

        $materials[$id]['rows'][] = [
            // Board code + piece ref (WTIM-A): unique per row and traceable to the board.
            'code'   => implode('-', array_filter([$materials[$id]['code'], (string) ($row['label'] ?? '')], 'strlen')),
            // Actual (finished) size as entered, and the cutting size the plan uses.
            'length' => (float) ($row['product_length'] ?? $row['length']),
            'width'  => (float) ($row['product_width'] ?? $row['width']),
            'cut_length' => (float) $row['length'],
            'cut_width'  => (float) $row['width'],
            'qty'    => (int) $row['quantity'],
            'edging' => implode('-', $sides),
            'notes'  => (string) ($row['other_details'] ?? ''),
            'edging_cost' => (float) ($row['edging_price'] ?? 0),        // rate x metres
            'edging_discount' => (float) ($row['edging_discount'] ?? 0), // percent
            'edging_name' => in_array($edgingName, $sides, true) ? $edgingName : '',
            'edging_m'    => (float) ($row['total_edging_length'] ?? 0),
            'sides'       => array_map(fn ($side) => $side !== '0', $sides),
        ];

        // Edging used: each edged side once per piece, along the finished edge.
        if (!empty($row['edging_id'])) {
            $run = ((int) !empty($row['edging_length1']) + (int) !empty($row['edging_length2'])) * (float) ($row['product_length'] ?? $row['length'])
                 + ((int) !empty($row['edging_width1']) + (int) !empty($row['edging_width2'])) * (float) ($row['product_width'] ?? $row['width']);
            if ($run > 0) {
                $eid = (int) $row['edging_id'];
                $edgings[$eid]['used'] = ($edgings[$eid]['used'] ?? 0) + $run * (int) $row['quantity'];
            }
        }
    }

    foreach ($plan['layouts'] as $layout) {
        $id = (int) $layout['board_id'];
        if (!isset($materials[$id])) {
            continue;
        }
        $k = $layout['occurrences'];
        $materials[$id]['sheets'] += $k;
        $materials[$id]['panels'] += count($layout['pieces']) * $k;
        $materials[$id]['cut']    += $layout['cut_length'] * $k;
        $materials[$id]['used']   += $layout['used_area'] * $k;
        $materials[$id]['area']   += $layout['width'] * $layout['length'] * $k;
    }

    $materials = array_values($materials);
    usort($materials, fn ($a, $b) => strcasecmp($a['name'], $b['name']));

    $this->reportEdgings = array_values(array_filter($edgings, fn ($e) => !empty($e['used'])));
    usort($this->reportEdgings, fn ($a, $b) => strcasecmp($a['name'], $b['name']));

    return $materials;
}

/** Edging totals from the last jobMaterials() call. */
private array $reportEdgings = [];

public function calculateTotals($job, $boards)
{
    $totalBoardsUsed = 0;
    $totalPieces = 0;

    foreach ($boards as $board) {
        $boardName = $board['board_name'];
        $cuttingList = getCuttingList($job['id'], $boardName);

        if (empty($cuttingList)) {
            continue;
        }

        $optimizedBoards = optimizeBoardUsage($job['id'], $boardName);
        $numBoardsUsed = count($optimizedBoards);
        $totalBoardsUsed += $numBoardsUsed;

        foreach ($cuttingList as $item) {
            $totalPieces += $item['quantity'];
        }
    }

    return [
        'totalBoardsUsed' => $totalBoardsUsed,
        'totalPieces' => $totalPieces,
    ];
}

public function downloadJobLayout($jobSlug)
{
    if (empty($jobSlug) || !is_string($jobSlug)) {
        return redirect()->back()->with('error', 'Invalid job slug');
    }

    $job = $this->jobModel->findAccessibleBySlug($jobSlug);
    if (!$job) {
        return redirect()->back()->with('error', 'Job not found');
    }

    $plan = $this->jobLayouts($job);
    if (!$plan['layouts']) {
        return redirect()->back()->with('error', 'No cutting list available for this job.');
    }

    @set_time_limit(180);

    $client = $this->userModel->find($job['created_by']);
    $info = [
        'ref'    => $job['ref_number'] ?? $job['id'],
        'client' => $client ? trim($client['username'] . (!empty($client['company']) ? ' - ' . $client['company'] : '')) : '',
        'phone'  => $client['phone'] ?? '',
        'date'   => date('j/n/Y'),
    ];

    $mpdf = new \Mpdf\Mpdf([
        'format' => 'A4', 'orientation' => 'P',
        'margin_top' => 10, 'margin_bottom' => 14, 'margin_left' => 10, 'margin_right' => 10,
        'default_font' => 'dejavusans',
        'whitelistStreamWrappers' => ['file'],
    ]);
    $mpdf->SetTitle('Job Layout - ' . $job['name']);
    $this->companyFooter($mpdf);
    $mpdf->WriteHTML($this->layoutPdfCss(), \Mpdf\HTMLParserMode::HEADER_CSS);

    foreach ($plan['layouts'] as $i => $layout) {
        if ($i > 0) {
            $mpdf->AddPage();
        }
        $mpdf->WriteHTML($this->layoutPageHtml($job, $info, $layout, $plan['totals']), \Mpdf\HTMLParserMode::HTML_BODY);
    }

    $fileName = 'Job_Layout_' . preg_replace('/[^A-Za-z0-9_-]/', '_', $job['name']) . '.pdf';
    return $mpdf->Output($fileName, 'D');
}

/**
 * Layout drawings are made on the fly as vectors (see LayoutSheet), so nothing is
 * drawn here any more. This keeps one optimize_boards row per board (wastage and
 * piece count; the board-in-use check reads it) and removes old layout images.
 * Kept as a route for old links: records, then shows the results.
 */
public function generateJobLayout($jobSlug)
{
    $job = $this->jobModel->findAccessibleBySlug((string) $jobSlug);
    if (!$job) {
        return redirect()->back()->with('error', 'Job not found');
    }
    $this->recordJobLayouts($job);

    return redirect()->to(base_url('/jobs/optimizations/' . $job['slug']));
}

private function recordJobLayouts(array $job): void
{
    $folder = FCPATH . "assets/optimizations/{$job['id']}/";
    if (is_dir($folder)) {
        array_map('unlink', glob($folder . '*') ?: []);
        @rmdir($folder);
    }

    $this->optimizeBoardModel->where('job_id', $job['id'])->delete();

    $names = array_column($this->optimizeModel->select('board_name')->where('job_id', $job['id'])->groupBy('board_name')->findAll(), 'board_name');
    foreach ($names as $name) {
        foreach (optimizeBoardUsage($job['id'], $name) as $board) {
            $this->optimizeBoardModel->insert([
                'job_id'    => $job['id'],
                'board_id'  => $board['board_id'],
                'board_url' => '',
                'image_id'  => $board['id'],
                'wastage'   => $board['percentage_wastage'],
                'pieces'    => $board['total_pieces'],
            ]);
        }
    }
}

/**
 * Lower-case text the layouts page searches in: layout number, board, sheet size,
 * each part's size (both ways round, as "600x400") and its ref.
 */
private function layoutSearchText(array $layout): string
{
    $words = [
        'layout ' . $layout['number'],
        $layout['sheet_name'],
        LayoutSheet::num($layout['length']) . 'x' . LayoutSheet::num($layout['width']),
    ];
    foreach ($layout['parts'] as $part) {
        $l = LayoutSheet::num($part['length']);
        $w = LayoutSheet::num($part['width']);
        $words[] = "{$l}x{$w} {$w}x{$l}";
        $words[] = (string) ($part['label'] ?? '');
    }

    return mb_strtolower(trim(preg_replace('/\s+/', ' ', implode(' ', $words))));
}

/**
 * Every distinct cutting layout of a job, numbered like MaxCut ("Layout 3 of 105"),
 * with its occurrences, plus job totals. Two boards are the same layout only when
 * the same parts sit in the same places, so a layout's symbol list is right for
 * every board cut from it.
 */
private function jobLayouts(array $job): array
{
    $names = array_column(
        $this->optimizeModel->select('board_name')->where('job_id', $job['id'])->groupBy('board_name')->orderBy('board_name', 'ASC')->findAll(),
        'board_name'
    );

    $edgingNames = array_column($this->edgingModel->select('id, name')->findAll(), 'name', 'id');
    $sheets = [];
    $layouts = [];
    $index = [];
    $totals = ['sheets' => 0, 'panels' => 0, 'used' => 0.0, 'area' => 0.0, 'cut' => 0.0];

    foreach ($names as $name) {
        foreach (optimizeBoardUsage($job['id'], $name) as $board) {
            $totals['sheets']++;
            $totals['panels'] += count($board['pieces']);
            $totals['area'] += $board['width'] * $board['length'];

            $sig = [];
            foreach ($board['pieces'] as $p) {
                $sig[] = [$p['id'], round($p['x'], 1), round($p['y'], 1), (int) !empty($p['rotated'])];
            }
            sort($sig);
            $key = $board['board_id'] . '|' . md5(json_encode($sig));

            if (isset($index[$key])) {
                $layouts[$index[$key]]['occurrences']++;
                $totals['used'] += $layouts[$index[$key]]['used_area'];
                $totals['cut'] += $layouts[$index[$key]]['cut_length'];
                continue;
            }

            $sheets[$board['board_id']] ??= $this->sheetModel->find($board['board_id']) ?? [];
            $sheet = $sheets[$board['board_id']];
            $d = LayoutSheet::describe($board);

            $legend = [];
            foreach ($d['parts'] as $part) {
                if ($part['edges'] && !empty($part['edging_id'])) {
                    $legend[$part['edging_id']] = $edgingNames[$part['edging_id']] ?? 'Edging';
                }
            }

            $index[$key] = count($layouts);
            $layouts[] = $d + [
                'board_name'  => $name,
                'sheet_name'  => $sheet['name'] ?? $name,
                'board_id'    => $board['board_id'],
                'width'       => (float) $board['width'],
                'length'      => (float) $board['length'],
                'thickness'   => isset($sheet['height']) ? LayoutSheet::num($sheet['height']) : '',
                'grain'       => $sheet ? SheetsModel::grainDirection($sheet) : SheetsModel::GRAIN_NONE,
                'edging'      => array_values($legend),
                'occurrences' => 1,
            ];
            $totals['used'] += $d['used_area'];
            $totals['cut'] += $d['cut_length'];
        }
    }

    // Materials in name order (as MaxCut lists them), each board's layouts fullest first.
    $pos = array_flip(array_keys($layouts));
    uksort($layouts, fn ($a, $b) => [strcasecmp($layouts[$a]['sheet_name'], $layouts[$b]['sheet_name']), $pos[$a]]
        <=> [0, $pos[$b]]);
    $layouts = array_values($layouts);

    $count = count($layouts);
    foreach ($layouts as $i => &$layout) {
        $layout['number'] = $i + 1;
        $layout['of'] = $count;
    }
    unset($layout);

    $totals['waste_pct'] = $totals['area'] > 0 ? round((1 - $totals['used'] / $totals['area']) * 100, 2) : 0.0;

    return ['layouts' => $layouts, 'totals' => $totals];
}

/** SVG as a data URI, for <img> in mPDF (inline <svg> is not drawn by mPDF). */
private static function svgDataUri(string $svg): string
{
    return 'data:image/svg+xml;base64,' . base64_encode($svg);
}

private function layoutPdfCss(): string
{
    return <<<CSS
body { font-family: dejavusans; font-size: 8pt; color: #333333; }
table.page { width: 100%; border-collapse: collapse; border: 0.3mm solid #333333; }
table.page > tbody > tr > td, table.page td.col { vertical-align: top; }
td.left { width: 56mm; border-right: 0.3mm solid #333333; padding: 0; vertical-align: top; }
table.side { width: 100%; border-collapse: collapse; }
table.side td.sec { border-bottom: 0.3mm solid #333333; padding: 1.6mm 1.5mm 2mm 1.5mm; text-align: center; vertical-align: top; }
table.side td.last { border-bottom: none; }
td.right { padding: 0; vertical-align: top; }
.board { font-weight: bold; font-size: 9pt; }
.h { font-weight: bold; text-align: center; padding: 1.2mm 0 0.8mm 0; }
table.parts { width: 100%; border-collapse: collapse; }
table.parts th { font-weight: normal; border-bottom: 0.2mm solid #333333; padding: 0.6mm 1mm; font-size: 7.5pt; }
table.parts td { border-bottom: 0.15mm solid #cccccc; padding: 0.6mm 0.8mm; text-align: center; font-size: 7.5pt; white-space: nowrap; }
table.parts td.sym { font-weight: bold; color: #089DD5; }
.occ { font-size: 34pt; line-height: 1; padding: 1mm 0 2mm 0; text-align: center; }
table.info { width: 100%; border-collapse: collapse; }
table.info td { padding: 0.5mm 1.5mm; font-size: 7.8pt; white-space: nowrap; }
.title { font-size: 14pt; font-weight: bold; color: #089DD5; }
.legend { width: 100%; border-collapse: collapse; }
.legend td { font-size: 7.5pt; padding: 0.6mm 1mm; text-align: left; }
CSS;
}

/** One PDF page per layout, laid out like MaxCut's Job Layout report. */
private function layoutPageHtml(array $job, array $info, array $layout, array $totals): string
{
    $e = fn ($v) => esc((string) $v);
    $num = fn ($v) => number_format((float) $v, 0, '.', ',');
    $L = LayoutSheet::num($layout['length']);
    $W = LayoutSheet::num($layout['width']);

    $parts = '';
    foreach ($layout['parts'] as $p) {
        $parts .= "<tr><td class='sym'>{$e($p['symbol'])}</td><td>{$e($p['length'])} mm</td><td>{$e($p['width'])} mm</td><td>{$p['qty']}</td><td>{$e($p['label'])}</td></tr>";
    }

    $legend = '';
    foreach ($layout['edging'] as $name) {
        $legend .= "<tr><td><img src='" . self::svgDataUri(LayoutSheet::edgingSampleSvg()) . "' style='width:12mm; height:1.6mm;'></td><td>{$e($name)}</td></tr>";
    }
    // As on MaxCut: the edging box only when the layout has edging; the grain box is just
    // the arrow (along, across, or a cross for no grain).
    $legendRow = $legend !== ''
        ? "<tr><td class='sec last'><div class='h'>Edging Legend</div><table class='legend'>{$legend}</table></td></tr>"
        : '';

    // Drawing: fit 132 mm wide x 228 mm tall.
    $svg = LayoutSheet::svg($layout, $layout['width'], $layout['length']);
    preg_match('/viewBox="0 0 ([\d.]+) ([\d.]+)"/', $svg, $m);
    $ratio = (float) $m[1] / (float) $m[2];
    $h = min(228, 132 / $ratio);
    $w = $h * $ratio;
    $logo = company()->logoFile();

    return "
<table class='page'><tr>
  <td class='left' valign='top'>
    <table class='side'>
      <tr><td class='sec'><div class='board'>{$e($layout['sheet_name'])}</div>
        Sheet Size : {$L} mm x {$W} mm" . ($layout['thickness'] !== '' ? "<br>Thickness : {$e($layout['thickness'])} mm" : '') . "</td></tr>
      <tr><td class='sec'><div class='h'>Cutting List</div>
        <table class='parts'><tr><th>Symbol</th><th>Length</th><th>Width</th><th>Qty</th><th>Ref</th></tr>{$parts}</table></td></tr>
      <tr><td class='sec'><div class='h'>Occurrences</div><div class='occ'>x{$layout['occurrences']}</div></td></tr>
      <tr><td class='sec'><div class='h'>Grain Direction</div>
        <div style='text-align:center;'><img src='" . self::svgDataUri(LayoutSheet::grainSvg($layout['grain'])) . "' style='width:16mm; height:16mm;'></div></td></tr>
      {$legendRow}
    </table>
  </td>
  <td class='right' valign='top'>
    <table class='info' style='border-bottom:0.3mm solid #333333;'>
      <tr><td rowspan='2' style='width:22mm;'><img src='{$logo}' style='height:10mm;'></td><td colspan='3' class='title'>Job Layout</td></tr>
      <tr><td colspan='3'>Layout {$layout['number']} of {$layout['of']} (x{$layout['occurrences']}) - {$e($layout['sheet_name'])} ({$L} mm x {$W} mm)</td></tr>
      <tr><td>Job Reference : #{$e($info['ref'])}</td><td>Occurrences : {$layout['occurrences']}</td><td>Total Sheets : {$totals['sheets']}</td></tr>
      <tr><td>Client Name : {$e($info['client'])}</td><td>Sheet Panels : " . count($layout['pieces']) . "</td><td>Job Panels : {$totals['panels']}</td></tr>
      <tr><td>Phone Number : {$e($info['phone'])}</td><td>Layout Wastage : {$layout['waste_pct']}%</td><td>Job Wastage : {$totals['waste_pct']}%</td></tr>
      <tr><td>Date : {$e($info['date'])}</td><td>Sheet Cut Length : {$num($layout['cut_length'])} mm</td><td>Job Cut Length : {$num($totals['cut'])} mm</td></tr>
    </table>
    <div style='text-align:center; padding-top:2mm;'><img src='" . self::svgDataUri($svg) . "' style='width:{$w}mm; height:{$h}mm;'></div>
  </td>
</tr></table>";
}

public function calculateTotalWastage($jobId)
{
    // Get all the boards for the given job
    $boards = $this->optimizeModel
        ->where('job_id', $jobId)
        ->findAll();

   
    $totalWastage = 0;
    $totalBoardArea = 0;

    
    foreach ($boards as $board) {
        // Get the cutting pieces for this board (if needed)
        $optimizedBoards = optimizeBoardUsage($jobId, $board['board_name']);

        foreach ($optimizedBoards as $optimizedBoard) {
            // Add the wastage and board area for each board
            $totalWastage += $optimizedBoard['total_wastage'];
            $totalBoardArea += $optimizedBoard['board_area'];
        }
    }

    // Calculate the total wastage percentage for the job
    $percentageWastage = ($totalBoardArea > 0) ? round(($totalWastage / $totalBoardArea) * 100, 2) : 0;

    
    return $percentageWastage;
}


public function jobDetails($slug)
{
    $job = $this->jobModel->findAccessibleBySlug($slug);
    if (!$job) {
        return redirect()->back()->with('error', 'Job not found');
    }

    ['plan' => $plan, 'materials' => $materials, 'accessories' => $accessories, 'totals' => $totals, 'hasPieces' => $hasPieces] = $this->pricedOrder($job);
    if (!$materials && ($hasPieces || !$accessories)) {
        return redirect()->to('/jobs/manage-projects/' . $job['slug'])->with('error', 'This job has no cutting plan yet. Optimize it first.');
    }

    return view('project/cutting_list', [
        'accessories'  => $accessories,
        'title'        => 'Order: ' . $job['name'],
        'job'          => $job,
        'info'         => $this->reportInfo($job),
        'plan'         => $plan['totals'],
        'layoutsCount' => count($plan['layouts']),
        'materials'    => $materials,
        'totals'       => $totals,
        'invoice'      => (new \App\Models\InvoiceModel())->getInvoiceByJob((int) $job['id']),
        // Checkout needs these (they go on the invoice); only the owner's own are shown.
        'billing'      => authz()->actsFor((int) $job['created_by'])
            ? ($this->billingAddressModel->where('user_id', $job['created_by'])->first() ?: []) : [],
        'billingForm'  => authz()->actsFor((int) $job['created_by'])
            ? $this->billingPrefill((int) $job['created_by']) : [],
    ]);
}


/**
 * Order prices, worked out on the server from the job's cutting plan and the prices
 * recorded when it was optimized. Adds board/cutting/edging totals to each material
 * and returns the order totals. Discounts are percentages, as entered in admin.
 *
 *   boards  = sheets x price, less the board discount %
 *   cutting = sheets x cutting rate
 *   edging  = each row's edging (rate x metres), less that edging's discount %
 *   accessories = quantity x price, less the item's discount % (JobAccessories)
 */
private function orderPricing(array &$materials, array $accessories = []): array
{
    $totals = ['boards' => 0.0, 'cutting' => 0.0, 'edging' => 0.0, 'accessories' => array_sum(array_column($accessories, 'total'))];
    foreach ($materials as &$m) {
        $gross = $m['board_price'] * $m['sheets'];
        $m['board_discount_amount'] = round($gross * $m['board_discount'] / 100, 2);
        $m['board_total']   = round($gross - $m['board_discount_amount'], 2);
        $m['cutting_total'] = round($m['cutting_rate'] * $m['sheets'], 2);
        $edging = 0.0;
        foreach ($m['rows'] as $r) {
            $edging += $r['edging_cost'] * (1 - $r['edging_discount'] / 100);
        }
        $m['edging_total'] = round($edging, 2);
        $m['subtotal']     = $m['board_total'] + $m['cutting_total'] + $m['edging_total'];
        $m['waste_pct']    = $m['area'] > 0 ? round((1 - $m['used'] / $m['area']) * 100, 2) : 0;
        $totals['boards']  += $m['board_total'];
        $totals['cutting'] += $m['cutting_total'];
        $totals['edging']  += $m['edging_total'];
    }
    unset($m);
    $totals = array_map(fn ($v) => round($v, 2), $totals);
    $totals['grand'] = round($totals['boards'] + $totals['cutting'] + $totals['edging'] + $totals['accessories'], 2);

    return $totals;
}

/**
 * A job's cutting plan, materials and accessories with their prices, and why it can't be
 * quoted or checked out yet ('error', or null). A job may have accessories only: it then
 * needs no cutting plan.
 *
 * @return array{plan: array, materials: array, accessories: array, totals: array, hasPieces: bool, error: ?string}
 */
private function pricedOrder(array $job): array
{
    $accessories = (new \App\Libraries\JobAccessories())->lines((int) $job['id']);
    $plan        = $this->jobLayouts($job);
    $materials   = $plan['layouts'] ? $this->jobMaterials($job, $plan) : [];
    $totals      = $this->orderPricing($materials, $accessories);
    $hasPieces   = $this->projectModel->where('job_id', $job['id'])->countAllResults() > 0;

    $placed = 0;
    foreach ($materials as $m) {
        $placed += array_sum(array_column($m['rows'], 'qty'));
    }
    $unsold = array_column(array_filter($accessories, fn ($a) => !$a['sold']), 'name');

    $error = null;
    if ($hasPieces && $job['status'] === 'draft') {
        $error = 'The pieces changed after the last optimization. Optimize the job again first.';
    } elseif ($hasPieces && !$plan['layouts']) {
        $error = 'This job has no cutting plan yet. Optimize it first.';
    } elseif (!$hasPieces && !$accessories) {
        $error = 'This job has no pieces or accessories yet.';
    } elseif ($placed !== (int) $plan['totals']['panels']) {
        $error = 'Some pieces did not fit on a board. Check the sizes and optimize again.';
    } elseif ($unsold) {
        $error = 'No longer sold: ' . implode(', ', $unsold) . '. Change the accessories first.';
    }

    return compact('plan', 'materials', 'accessories', 'totals', 'hasPieces', 'error');
}

/**
 * Values for a customer's billing form: their saved billing details, or, before they
 * have any, what their account already holds (company or name, phone, email).
 */
private function billingPrefill(int $userId): array
{
    $saved = $this->billingAddressModel->where('user_id', $userId)->first();
    if ($saved) {
        return $saved;
    }
    $u = $this->userModel->find($userId) ?? [];

    return [
        'customer_name'    => trim((string) ($u['company'] ?? '')) ?: (string) ($u['username'] ?? ''),
        'phone'            => (string) ($u['phone'] ?? ''),
        'email'            => (string) ($u['email'] ?? ''),
        'postal_address'   => '',
        'physical_address' => '',
    ];
}

/** A billing address with everything update_address requires. */
public static function billingComplete(?array $b): bool
{
    foreach (['customer_name', 'phone', 'email', 'postal_address', 'physical_address'] as $f) {
        if (trim((string) ($b[$f] ?? '')) === '') {
            return false;
        }
    }

    return true;
}

/**
 * Checkout: the job's owner confirms and gets an invoice; the amounts are worked out here
 * (nothing priced by the browser is used). One invoice per job. The owner's billing details
 * are required and copied onto the invoice. From here the job is locked
 * (no edits, no re-optimizing) and waits for payment; the order is placed when payment is confirmed
 * (InvoiceModel::updateAmountPaid moves it to ordered; staff then confirm it, see OrderReview).
 */
public function placeOrder()
{
    $job = $this->jobModel->findAccessibleBySlug((string) $this->request->getPost('job_slug'));
    if (!$job || !authz()->actsFor((int) $job['created_by'])) {
        return redirect()->to('/jobs')->with('error', 'Only the customer or their salesperson can check this job out.');
    }
    $back = '/projects/cutting_list/' . $job['slug'];
    $invoiceUrl = '/invoices/job/' . $job['slug'];

    if ($this->request->getPost('confirm_order') !== '1') {
        return redirect()->to($back)->with('error', 'Please tick the box to confirm the details.');
    }

    $invoiceModel = new \App\Models\InvoiceModel();
    if ($invoiceModel->getInvoiceByJob((int) $job['id'])) {
        return redirect()->to($invoiceUrl)->with('success', 'This job already has an invoice.');
    }

    // The invoice is addressed to the customer's billing details, copied onto it now.
    $billing = $this->billingAddressModel->where('user_id', $job['created_by'])->first();
    if (!self::billingComplete($billing)) {
        return redirect()->to($back . '#billing')->with('error', 'Add your billing details before checking out: they go on your invoice.');
    }
    if (\App\Models\JobModel::isLocked($job)) {
        return redirect()->to($back)->with('error', \App\Models\JobModel::lockedMessage($job));
    }

    ['accessories' => $accessories, 'totals' => $totals, 'error' => $error] = $this->pricedOrder($job);
    if ($error !== null) {
        return redirect()->to($back)->with('error', $error);
    }
    if ($totals['grand'] <= 0) {
        return redirect()->to($back)->with('error', 'This order has no price. Please contact us.');
    }

    // Lock the job row so two clicks cannot create two invoices.
    $db = \Config\Database::connect();
    $db->transStart();
    $db->query('SELECT id FROM jobs WHERE id = ? FOR UPDATE', [$job['id']]);
    $already = $invoiceModel->getInvoiceByJob((int) $job['id']);
    if (!$already) {
        // Changed while the order was being priced (another tab, or a price edit): never invoice the old figures.
        $jobAccessories = new \App\Libraries\JobAccessories();
        if ($jobAccessories->lines((int) $job['id']) != $accessories) {
            $db->transRollback();

            return redirect()->to($back)->with('error', 'The accessories or their prices just changed. Check the order and try again.');
        }
        $jobAccessories->freeze((int) $job['id'], $accessories);
        $invoiceModel->insert([
            'job_id'       => $job['id'],
            'board_cost'   => $totals['boards'],
            'cutting_cost' => $totals['cutting'],
            'edging_cost'  => $totals['edging'],
            'accessory_cost' => $totals['accessories'],
            'total_amount' => $totals['grand'],
            'amount_paid'  => 0,
            'balance_due'  => $totals['grand'],
            'status'       => 'unpaid',
        ] + \App\Models\InvoiceModel::billingSnapshot($billing));
        $this->jobModel->updateJobStatus((int) $job['id'], 'awaiting_payment');
    }
    $db->transComplete();

    if (!$db->transStatus()) {
        return redirect()->to($back)->with('error', 'The invoice could not be created. Please try again.');
    }

    return redirect()->to($invoiceUrl . '#pay')->with('success', $already
        ? 'This job already has an invoice.'
        : 'Your invoice is ready. Pay it to place your order: the order is placed once payment is confirmed.');
}

/**
 * Quotation PDF. Priced on the server (orderPricing), recorded in `quotations` with a
 * number, validity date and a verify token; the QR code / link on the PDF opens
 * /quotations/verify/{token}, so staff can check a printed or forwarded quote.
 */
public function generateQuotation($jobSlug)
{
    $job = $this->jobModel->findAccessibleBySlug((string) $jobSlug);
    if (!$job) {
        return redirect()->to('/jobs')->with('error', 'Job not found');
    }
    $back = '/projects/cutting_list/' . $job['slug'];

    // PDFs are heavy to build: a few a minute per user is plenty.
    if (!service('throttler')->check('quote-' . md5((string) session()->get('user_id')), 20, MINUTE)) {
        return redirect()->to($back)->with('error', 'Too many quotation requests. Please wait a minute and try again.');
    }

    ['plan' => $plan, 'materials' => $materials, 'accessories' => $accessories, 'totals' => $totals, 'error' => $error] = $this->pricedOrder($job);
    if ($error !== null) {
        return redirect()->to($job['status'] === 'draft' ? '/jobs/manage-projects/' . $job['slug'] : $back)->with('error', $error);
    }

    // What was priced (pieces, sheets, prices): any change gives a new quote number.
    $priced = [];
    foreach ($materials as $m) {
        $pieces = array_map(fn ($r) => [$r['code'], $r['length'], $r['width'], $r['qty'], $r['edging']], $m['rows']);
        $priced[] = [$m['name'], $m['sheets'], $m['board_price'], $m['board_discount'], $m['cutting_rate'], $m['edging_total'], $pieces];
    }
    $basis = [(int) $job['id'], $priced, $accessories ? $totals : array_diff_key($totals, ['accessories' => 0])];
    foreach ($accessories as $a) {
        $basis[] = [$a['id'], $a['name'], $a['quantity'], $a['price'], $a['discount']];
    }
    $fingerprint = hash('sha256', json_encode($basis));

    $quote = (new \App\Models\QuotationModel())->issue((int) $job['id'], (int) session()->get('user_id') ?: null, $fingerprint, $totals, $plan['totals']);

    $billing = (new \App\Models\BillingAddressModel())->where('user_id', $job['created_by'])->first();
    $html = $this->quotationHtml($job, $quote, $this->reportInfo($job), $billing ?: [], $materials, $accessories, $totals, $plan, base_url('quotations/verify/' . $quote['verify_token']));

    $mpdf = $this->reportPdf('A4', 'Quotation ' . $quote['quote_number'] . ' - ' . $job['name']);
    $mpdf->SetWatermarkText('QUOTATION');
    $mpdf->showWatermarkText = true;
    $mpdf->watermarkTextAlpha = 0.04;
    $mpdf->WriteHTML($this->reportCss() . $this->quotationCss(), \Mpdf\HTMLParserMode::HEADER_CSS);
    $mpdf->WriteHTML($html, \Mpdf\HTMLParserMode::HTML_BODY);

    return $this->pdfResponse($mpdf, 'Quotation_' . $quote['quote_number'] . '.pdf');
}

/** PDF sent inline, never stored by browsers or proxies (it holds client details and prices). */
private function pdfResponse(\Mpdf\Mpdf $mpdf, string $filename)
{
    return $this->response
        ->setHeader('Content-Type', 'application/pdf')
        ->setHeader('Content-Disposition', 'inline; filename="' . preg_replace('/[^A-Za-z0-9_.-]/', '_', $filename) . '"')
        ->setHeader('Cache-Control', 'private, no-store, max-age=0')
        ->setHeader('Pragma', 'no-cache')
        ->setHeader('X-Content-Type-Options', 'nosniff')
        ->setBody($mpdf->Output('', 'S'));
}

/** QR code (PNG data URI) for a URL. */
private static function qrDataUri(string $url): string
{
    $qr = new \Endroid\QrCode\QrCode(data: $url, size: 240, margin: 4);

    return (new \Endroid\QrCode\Writer\PngWriter())->write($qr)->getDataUri();
}

private function quotationCss(): string
{
    return <<<CSS
table.q { width: 100%; border-collapse: collapse; border: 0.3mm solid #333333; margin-top: 2mm; }
table.q th { font-weight: bold; text-align: left; padding: 1mm 1.5mm; font-size: 8pt; border-bottom: 0.3mm solid #333333; background: #EAF6FB; }
table.q td { padding: 1mm 1.5mm; font-size: 8.5pt; border-bottom: 0.15mm solid #cccccc; vertical-align: top; }
table.q td.r, table.q th.r { text-align: right; white-space: nowrap; }
table.q td.sub { color: #646464; font-size: 7.5pt; }
table.tot { border-collapse: collapse; margin-top: 3mm; }
table.tot td { padding: 0.8mm 2mm; font-size: 9pt; }
table.tot td.r { text-align: right; white-space: nowrap; }
table.tot tr.grand td { font-weight: bold; font-size: 11pt; border-top: 0.4mm solid #333333; color: #089DD5; }
.basis { font-size: 8pt; color: #333333; margin-top: 2mm; }
table.verify { width: 100%; border-collapse: collapse; border: 0.3mm solid #333333; margin-top: 5mm; }
table.verify td { padding: 2mm; font-size: 8pt; vertical-align: middle; }
.terms { font-size: 7.5pt; color: #333333; margin-top: 4mm; }
.terms li { margin-bottom: 0.6mm; }
CSS;
}

private function quotationHtml(array $job, array $quote, array $info, array $billing, array $materials, array $accessories, array $totals, array $plan, string $verifyUrl): string
{
    $e = fn ($v) => esc((string) $v);
    $ksh = fn ($v) => number_format((float) $v, 2);
    $date = fn ($d) => date('j M Y', strtotime($d));
    $address = trim(implode(', ', array_filter([$billing['physical_address'] ?? '', $billing['postal_address'] ?? ''])));

    $html = $this->reportHeader('Quotation', [
        'Quote No'      => $quote['quote_number'],
        'Date'          => $date($quote['created_at']),
        'Valid Until'   => $date($quote['valid_until']),
        'Job Reference' => '#' . $info['ref'] . ' - ' . $job['name'],
    ], [
        'Client'  => $billing['customer_name'] ?? $info['client'],
        'Phone'   => $billing['phone'] ?? $info['phone'],
        'Email'   => $billing['email'] ?? $info['email'],
        'Address' => $address !== '' ? $address : '-',
    ], true);

    $t = $plan['totals'];
    if ($materials) {
        $html .= "<div class='basis'>Based on the cutting plan of {$e($date($quote['created_at']))}: <b>{$t['sheets']}</b> sheets, <b>{$t['panels']}</b> panels, "
            . count($plan['layouts']) . " layouts, {$t['waste_pct']}% wastage. Every sheet used is charged in full; offcuts belong to the customer.</div>";
        $html .= $this->pricedMaterialsTable($materials);
    }
    $html .= $this->pricedAccessoriesTable($accessories);

    $accessoryTotal = $totals['accessories'] > 0 ? "\n        <tr><td>Accessories</td><td class='r'>{$ksh($totals['accessories'])}</td></tr>" : '';
    $html .= "<table width='100%'><tr><td width='50%'></td><td width='50%'>
      <table class='tot' width='100%'>
        <tr><td>Boards</td><td class='r'>{$ksh($totals['boards'])}</td></tr>
        <tr><td>Cutting</td><td class='r'>{$ksh($totals['cutting'])}</td></tr>
        <tr><td>Edging</td><td class='r'>{$ksh($totals['edging'])}</td></tr>{$accessoryTotal}
        <tr class='grand'><td>Total (KSh)</td><td class='r'>{$ksh($totals['grand'])}</td></tr>
      </table></td></tr></table>";

    $sizeTerm = $materials ? "        <li>Sizes are finished sizes: the edging is included. Edging is charged per metre of edge.</li>\n" : '';
    $html .= "<div class='terms'><b>Terms</b><ul>
        <li>This quotation is valid for " . \App\Models\QuotationModel::VALID_DAYS . " days, until {$e($date($quote['valid_until']))}. If the pieces or accessories change, a new quotation is needed.</li>
{$sizeTerm}        <li>This is a quotation, not an invoice. An order is placed only when payment is confirmed.</li>
      </ul></div>";

    $html .= "<table class='verify'><tr>
        <td width='30mm'><img src='" . self::qrDataUri($verifyUrl) . "' style='width:26mm; height:26mm;'></td>
        <td><b>Check this quotation</b><br>Scan the code or open the link below to see the genuine amount and whether it is still valid. A changed copy will not match.<br>
            <span style='font-size:7.5pt; color:#089DD5;'>{$e($verifyUrl)}</span></td>
      </tr></table>";

    return $html;
}

/**
 * Everything the invoice page and PDF need, or a redirect. Access: the job's owner, or staff
 * with jobs.view_all (findAccessibleBySlug); anyone else gets "not found", with no hint
 * that the invoice exists. The amounts are the ones saved when the order was placed.
 */
private function invoiceContext(string $slug)
{
    $job = $this->jobModel->findAccessibleBySlug($slug);
    if (!$job) {
        return redirect()->to('/jobs')->with('error', 'Invoice not found');
    }
    $invoice = (new \App\Models\InvoiceModel())->getInvoiceByJob((int) $job['id']);
    if (!$invoice) {
        return redirect()->to('/projects/cutting_list/' . $job['slug'])->with('error', 'This job has no invoice yet. Complete the order first.');
    }

    $plan = $this->jobLayouts($job);
    $materials = $plan['layouts'] ? $this->jobMaterials($job, $plan) : [];
    $accessories = (new \App\Libraries\JobAccessories())->lines((int) $job['id']); // as frozen at checkout
    $live = $materials || $accessories ? $this->orderPricing($materials, $accessories) : null;

    $saved = [
        'boards'  => (float) $invoice['board_cost'],
        'cutting' => (float) $invoice['cutting_cost'],
        'edging'  => (float) $invoice['edging_cost'],
        'accessories' => (float) $invoice['accessory_cost'],
        'grand'   => (float) $invoice['total_amount'],
    ];
    $paid    = (float) $invoice['amount_paid'];
    $balance = max(0, round($saved['grand'] - $paid, 2));

    // The per-material breakdown is shown only if it still adds up to the saved invoice.
    $breakdown = $live !== null && abs($live['grand'] - $saved['grand']) < 0.01;
    if ($live !== null && !$breakdown) {
        log_message('warning', 'Invoice {inv}: plan now prices at {live}, invoice saved {saved}', ['inv' => $invoice['invoice_number'], 'live' => $live['grand'], 'saved' => $saved['grand']]);
    }

    $billing = (new \App\Models\BillingAddressModel())->where('user_id', $job['created_by'])->first() ?: [];
    $isOwner = authz()->actsFor((int) $job['created_by']); // the customer, or sales acting for them

    // Pay form: start from the number on the customer's profile (else the billing one), shown as 07XXXXXXXX.
    $payPhone = '';
    if ($isOwner) {
        $me = (new \App\Models\UserModel())->select('phone')->find((int) $job['created_by']);
        foreach ([$me['phone'] ?? '', $billing['phone'] ?? ''] as $p) {
            if (preg_match('/^(?:\+?254|0)?([17]\d{8})$/', preg_replace('/[\s-]+/', '', (string) $p), $m)) {
                $payPhone = '0' . $m[1];
                break;
            }
        }
    }

    // The latest M-Pesa request: still waiting (sent < 3 min ago) or just failed (< 10 min ago).
    $lastPay = $isOwner ? (new \App\Models\MpesaPaymentModel())
        ->where('invoice_id', $invoice['id'])->orderBy('id', 'DESC')->first() : null;
    $age     = $lastPay ? time() - strtotime((string) $lastPay['created_at']) : PHP_INT_MAX;
    $pending = $lastPay && $lastPay['status'] === 'pending' && $age <= 180;
    $failed  = $lastPay && $lastPay['status'] === 'failed' && $age <= 600 ? (string) ($lastPay['result_desc'] ?: 'The payment did not go through.') : null;

    return [
        'job'       => $job,
        'invoice'   => $invoice,
        'info'      => $this->reportInfo($job),
        'billing'   => $billing,
        'billTo'    => \App\Models\InvoiceModel::billTo($invoice, $this->reportInfo($job)),
        'billingForm'  => $isOwner ? $this->billingPrefill((int) $job['created_by']) : [],
        // Older invoices may have no billing copy: the owner adds it before paying.
        'needsBilling' => $isOwner && ! \App\Models\InvoiceModel::hasBilling($invoice),
        'plan'      => $plan,
        'materials' => $breakdown ? $materials : [],
        'accessories' => $accessories,
        'totals'    => $saved,
        'paid'      => $paid,
        'balance'   => $balance,
        'isOwner'   => $isOwner,
        'payPhone'  => $payPhone,
        'payPending' => $pending,
        'payFailed'  => $failed,
        'verifyUrl' => base_url('invoices/verify/' . $invoice['verify_token']),
        'payments'  => \App\Models\PaymentSettingsModel::current(),
    ];
}

/** Invoice page (/invoices/job/{slug}): the saved invoice, how to pay, billing address. */
public function invoicePage($slug)
{
    $ctx = $this->invoiceContext((string) $slug);
    if (!is_array($ctx)) {
        return $ctx;
    }
    // Finance staff looking at a customer's invoice stay on the staff side.
    if ((int) $ctx['job']['created_by'] !== (int) authz()->id() && can('finance.view')) {
        session()->keepFlashdata(['success', 'error']);

        return redirect()->to('/finance/invoice/' . $ctx['job']['slug']);
    }
    $this->response->setHeader('Cache-Control', 'private, no-store, max-age=0');

    return view('invoice/index', $ctx + ['title' => 'Invoice ' . $ctx['invoice']['invoice_number']]);
}

/** Finance > Invoices: one invoice on the staff side, where payments are recorded (GET finance/invoice/{slug}). */
public function financeInvoice($slug)
{
    $job = $this->jobModel->findAccessibleBySlug((string) $slug);
    if (! $job || ! (new \App\Models\InvoiceModel())->getInvoiceByJob((int) $job['id'])) {
        return redirect()->to('/finance')->with('error', 'Invoice not found.');
    }
    $this->response->setHeader('Cache-Control', 'private, no-store, max-age=0');
    $ctx = $this->invoiceContext($job['slug']);

    return view('admin/finance_invoice', $ctx + [
        'received' => (new \App\Models\InvoiceModel())->payments((int) $ctx['invoice']['id']),
        'title' => 'Invoice ' . $ctx['invoice']['invoice_number']]);
}

/** Invoice PDF, laid out like the quotation. */
public function generateInvoice($slug)
{
    $ctx = $this->invoiceContext((string) $slug);
    if (!is_array($ctx)) {
        return $ctx;
    }
    if (!service('throttler')->check('invoice-pdf-' . md5((string) session()->get('user_id')), 20, MINUTE)) {
        return redirect()->to('/invoices/job/' . $ctx['job']['slug'])->with('error', 'Too many downloads. Please wait a minute and try again.');
    }

    $inv = $ctx['invoice'];
    $mpdf = $this->reportPdf('A4', 'Invoice ' . $inv['invoice_number'] . ' - ' . $ctx['job']['name']);
    $mpdf->SetWatermarkText($inv['status'] === 'paid' ? 'PAID' : 'INVOICE');
    $mpdf->showWatermarkText = true;
    $mpdf->watermarkTextAlpha = $inv['status'] === 'paid' ? 0.08 : 0.04;
    $mpdf->WriteHTML($this->reportCss() . $this->quotationCss(), \Mpdf\HTMLParserMode::HEADER_CSS);
    $mpdf->WriteHTML($this->invoiceHtml($ctx), \Mpdf\HTMLParserMode::HTML_BODY);

    return $this->pdfResponse($mpdf, 'Invoice_' . $inv['invoice_number'] . '.pdf');
}

/** The materials table shared by the quotation and the invoice. */
private function pricedMaterialsTable(array $materials): string
{
    $e = fn ($v) => esc((string) $v);
    $ksh = fn ($v) => number_format((float) $v, 2);
    $rows = '';
    foreach ($materials as $m) {
        $disc = $m['board_discount'] > 0 ? LayoutSheet::num($m['board_discount']) . '% (' . $ksh($m['board_discount_amount']) . ')' : '-';
        $metres = array_sum(array_column($m['rows'], 'edging_m'));
        $rows .= "<tr>
            <td><b>{$e($m['name'])}</b>" . ($m['code'] !== '' ? " <span style='color:#646464;'>({$e($m['code'])})</span>" : '') . "<br>
                <span style='color:#646464; font-size:7.5pt;'>{$e(LayoutSheet::num($m['length']))} x {$e(LayoutSheet::num($m['width']))} mm" . ($m['thickness'] !== '' ? ", {$e($m['thickness'])} mm" : '') . "</span></td>
            <td class='r'>{$m['sheets']}</td>
            <td class='r'>{$ksh($m['board_price'])}</td>
            <td class='r'>{$disc}</td>
            <td class='r'>{$ksh($m['board_total'])}</td>
            <td class='r'>{$ksh($m['cutting_total'])}</td>
            <td class='r'>{$ksh($m['edging_total'])}" . ($metres > 0 ? "<br><span style='color:#646464; font-size:7.5pt;'>" . number_format($metres, 1) . " m</span>" : '') . "</td>
            <td class='r'><b>{$ksh($m['subtotal'])}</b></td>
        </tr>";
    }

    return "<table class='q'><thead><tr>
        <th>Material</th><th class='r'>Sheets</th><th class='r'>Price / Sheet</th><th class='r'>Discount</th>
        <th class='r'>Boards</th><th class='r'>Cutting</th><th class='r'>Edging</th><th class='r'>Amount (KSh)</th>
      </tr></thead><tbody>{$rows}</tbody></table>";
}

/** The accessories table shared by the quotation and the invoice ('' without accessories). */
private function pricedAccessoriesTable(array $accessories): string
{
    $e = fn ($v) => esc((string) $v);
    $ksh = fn ($v) => number_format((float) $v, 2);
    $rows = '';
    foreach ($accessories as $a) {
        $disc = $a['discount'] > 0 ? LayoutSheet::num($a['discount']) . '% (' . $ksh($a['discount_amount']) . ')' : '-';
        $rows .= "<tr><td><b>{$e($a['name'])}</b></td>
            <td class='r'>{$e(\App\Libraries\JobAccessories::quantity($a['quantity'], $a['unit']))}</td>
            <td class='r'>{$ksh($a['price'])}</td><td class='r'>{$disc}</td><td class='r'><b>{$ksh($a['total'])}</b></td></tr>";
    }

    return $rows === '' ? '' : "<table class='q'><thead><tr>
        <th>Accessory</th><th class='r'>Qty</th><th class='r'>Price</th><th class='r'>Discount</th><th class='r'>Amount (KSh)</th>
      </tr></thead><tbody>{$rows}</tbody></table>";
}

/** Accessories and quantities, without prices, for the workshop documents. */
private function accessoriesBlock(array $job): string
{
    $lines = [];
    foreach ((new \App\Libraries\JobAccessories())->lines((int) $job['id']) as $a) {
        $lines[$a['name']] = \App\Libraries\JobAccessories::quantity($a['quantity'], $a['unit']);
    }

    return $lines ? "<div class='bar'>Accessories</div>" . $this->summaryBlock('To hand over', $lines) : '';
}

private function invoiceHtml(array $ctx): string
{
    $e = fn ($v) => esc((string) $v);
    $ksh = fn ($v) => number_format((float) $v, 2);
    $date = fn ($d) => date('j M Y', strtotime((string) $d));
    ['job' => $job, 'invoice' => $inv, 'info' => $info, 'totals' => $totals] = $ctx;
    $to = $ctx['billTo'];
    $status = \App\Models\InvoiceModel::statusLabel($inv['status']);

    $html = $this->reportHeader('Invoice', [
        'Invoice No'    => $inv['invoice_number'],
        'Date'          => $date($inv['created_at']),
        'Status'        => $status,
        'Job Reference' => '#' . $info['ref'] . ' - ' . $job['name'],
    ], [
        'Bill To' => $to['name'],
        'Phone'   => $to['phone'],
        'Email'   => $to['email'],
        'Address' => $to['address'] !== '' ? $to['address'] : '-',
    ], true);

    if ($ctx['materials']) {
        $t = $ctx['plan']['totals'];
        $html .= "<div class='basis'>Cutting plan: <b>{$t['sheets']}</b> sheets, <b>{$t['panels']}</b> panels, "
            . count($ctx['plan']['layouts']) . " layouts, {$t['waste_pct']}% wastage. Every sheet used is charged in full; offcuts belong to the customer.</div>";
        $html .= $this->pricedMaterialsTable($ctx['materials']);
    }
    $html .= $this->pricedAccessoriesTable($ctx['accessories']);

    $balanceColour = $ctx['balance'] > 0 ? '#DF1C21' : '#333333';
    $accessoryTotal = $totals['accessories'] > 0 ? "\n        <tr><td>Accessories</td><td class='r'>{$ksh($totals['accessories'])}</td></tr>" : '';
    $html .= "<table width='100%'><tr><td width='50%'></td><td width='50%'>
      <table class='tot' width='100%'>
        <tr><td>Boards</td><td class='r'>{$ksh($totals['boards'])}</td></tr>
        <tr><td>Cutting</td><td class='r'>{$ksh($totals['cutting'])}</td></tr>
        <tr><td>Edging</td><td class='r'>{$ksh($totals['edging'])}</td></tr>{$accessoryTotal}
        <tr class='grand'><td>Total (KSh)</td><td class='r'>{$ksh($totals['grand'])}</td></tr>
        <tr><td>Paid</td><td class='r'>{$ksh($ctx['paid'])}</td></tr>
        <tr><td style='font-weight:bold; color:{$balanceColour};'>Balance due</td><td class='r' style='font-weight:bold; color:{$balanceColour};'>{$ksh($ctx['balance'])}</td></tr>
      </table></td></tr></table>";

    if ($ctx['balance'] > 0) {
        $paybill = trim((string) ($ctx['payments']['paybill'] ?? ''));
        $html .= "<div class='terms'><b>How to pay</b><ul>"
            . ($paybill !== ''
                ? "<li>M-Pesa Paybill <b>{$e($paybill)}</b>, account number <b>{$e($inv['invoice_number'])}</b>, amount <b>KSh {$ksh($ctx['balance'])}</b>.</li>"
                : '')
            . '<li>' . ($paybill !== '' ? 'Or pay' : 'Pay') . " with M-Pesa from the invoice page in your account.</li></ul></div>";
    } else {
        $html .= "<div class='terms'><b>Paid in full. Thank you.</b></div>";
    }

    $sizeTerm = (float) $ctx['totals']['boards'] > 0 ? "        <li>Sizes are finished sizes: the edging is included. Edging is charged per metre of edge.</li>\n" : '';
    $html .= "<div class='terms'><b>Terms</b><ul>
        <li>The order is placed when payment is received, and confirmed once we have checked it.</li>
{$sizeTerm}      </ul></div>";

    $html .= "<table class='verify'><tr>
        <td width='30mm'><img src='" . self::qrDataUri($ctx['verifyUrl']) . "' style='width:26mm; height:26mm;'></td>
        <td><b>Check this invoice</b><br>Scan the code or open the link below to see the genuine amount and whether it has been paid. A changed copy will not match.<br>
            <span style='font-size:7.5pt; color:#089DD5;'>{$e($ctx['verifyUrl'])}</span></td>
      </tr></table>";

    return $html;
}

public function generateJobSummary($jobSlug)
{
    $job = $this->reportJob($jobSlug);
    if (!is_array($job)) {
        return $job;
    }

    $plan = $this->jobLayouts($job);
    if (!$plan['layouts']) {
        return redirect()->back()->with('error', 'No cutting list data found');
    }
    @set_time_limit(180);

    $materials = $this->jobMaterials($job, $plan);
    $edgings = $this->reportEdgings;
    $info = $this->reportInfo($job);
    $t = $plan['totals'];
    $e = fn ($v) => esc((string) $v);
    $num = fn ($v) => number_format((float) $v, 0, '.', ',');

    $html = $this->reportHeader('Job Summary', [
        'Client Name'   => $info['client'],
        'Job Reference' => '#' . $info['ref'] . ' - ' . $job['name'],
        'Date'          => $info['date'],
        'Phone Number'  => $info['phone'],
        'Email'         => $info['email'],
    ], [
        'Optimized Sheets' => $t['sheets'],
        'Total Panels'     => $t['panels'],
        'Job Wastage'      => $t['waste_pct'] . ' %',
        'Job Cut Length'   => $num($t['cut']) . ' mm',
        'Unique Layouts'   => count($plan['layouts']),
        'Materials'        => count($materials) + count($edgings),
    ]);

    $html .= "<div class='bar'>Sheet Materials</div>";
    foreach ($materials as $m) {
        $grain = $m['grain'] === SheetsModel::GRAIN_NONE
            ? 'False'
            : 'True (' . strtolower(SheetsModel::GRAIN_LABELS[$m['grain']] ?? '') . ')';
        $waste = $m['area'] > 0 ? round((1 - $m['used'] / $m['area']) * 100, 2) : 0;
        $html .= $this->summaryBlock($m['name'], [
            'Has Grain'           => $grain,
            'Thickness'           => $m['thickness'] !== '' ? $m['thickness'] . ' mm' : '-',
            'Sheet Length'        => LayoutSheet::num($m['length']) . ' mm',
            'Sheet Width'         => LayoutSheet::num($m['width']) . ' mm',
            'Material Panels'     => $m['panels'],
            'Sheets'              => $m['sheets'],
            'Material Cut Length' => $num($m['cut']) . ' mm',
            'Material Wastage'    => number_format($waste, 2) . ' %',
            'Area'                => number_format($m['used'] / 1e6, 3) . ' m²',
        ]);
    }

    if ($edgings) {
        $html .= "<div class='bar'>Edging Materials</div>";
        foreach ($edgings as $edging) {
            $html .= $this->summaryBlock($edging['name'], [
                'Thickness' => LayoutSheet::num($edging['display_thickness']) . ' mm',
                'Length'    => $num($edging['used']) . ' mm (' . number_format($edging['used'] / 1000, 1) . ' m)',
            ]);
        }
    }

    $html .= $this->accessoriesBlock($job);

    $mpdf = $this->reportPdf('A4', 'Job Summary - ' . $job['name']);
    $mpdf->WriteHTML($this->reportCss(), \Mpdf\HTMLParserMode::HEADER_CSS);
    $mpdf->WriteHTML($html, \Mpdf\HTMLParserMode::HTML_BODY);

    return $mpdf->Output('Job_Summary_' . preg_replace('/[^A-Za-z0-9_-]/', '_', $job['name']) . '.pdf', 'D');
}

/** A material's name and its "Label : value" lines, kept together on one page. */
private function summaryBlock(string $name, array $lines): string
{
    $e = fn ($v) => esc((string) $v);
    $rows = '';
    foreach ($lines as $label => $value) {
        $rows .= "<tr><td style='padding-left:2mm;'>{$e($label)} :</td><td>{$e($value)}</td></tr>";
    }

    return "<table class='blk'><tr><td class='name' colspan='2'>{$e($name)}</td></tr>{$rows}</table>";
}

}
