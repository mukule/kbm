<?php

namespace App\Controllers;

use App\Models\ProjectModel;
use App\Models\JobModel;
use App\Models\SheetsModel;
use App\Models\UserModel;
use App\Models\BillingAddressModel;
use App\Models\BladeSizeModel;
use Mpdf\Mpdf;
use CodeIgniter\Controller;

class ReportsController extends BaseController
{
    protected $projectModel;
    protected $jobModel;
    protected $sheetsModel;
    protected $bladeSizeModel;
    protected $userModel;
    protected $billingAddressModel;

    public function __construct()
    {
        $this->projectModel = new ProjectModel();
        $this->jobModel = new JobModel();
        $this->sheetsModel = new SheetsModel();
        $this->bladeSizeModel = new BladeSizeModel();
        $this->userModel = new UserModel();
        $this->billingAddressModel = new BillingAddressModel();
    }

   
    public function SheetsRequired($projectId)
{
    $project = $this->projectModel->find($projectId);
    if (!$project) {
        return ['error' => 'Project not found'];
    }

    $sheet = $this->sheetsModel->find($project['sheet_id']);
    if (!$sheet) {
        return ['error' => 'Board not found'];
    }

    $bladeSize = $this->bladeSizeModel->first();
    if (!$bladeSize) {
        return ['error' => 'Blade size not found'];
    }

    $bladeSizeValue = $bladeSize['size'];
    $projectLength = $project['sheet_length'];
    $projectWidth = $project['sheet_width'];
    $sheetLength = $sheet['length'];
    $sheetWidth = $sheet['width'];

    if ($projectLength <= 0 || $projectWidth <= 0 || $sheetLength <= 0 || $sheetWidth <= 0) {
        return ['error' => 'Invalid dimensions provided'];
    }

    // Adjust project dimensions with blade size
    $adjustedProjectLength = $projectLength + $bladeSizeValue;
    $adjustedProjectWidth = $projectWidth + $bladeSizeValue;

    // Calculate how many pieces fit per sheet
    $piecesAlongLength = floor($sheetLength / $adjustedProjectLength);
    $piecesAlongWidth = floor($sheetWidth / $adjustedProjectWidth);
    $piecesPerSheet = $piecesAlongLength * $piecesAlongWidth;

    if ($piecesPerSheet <= 0) {
        return ['error' => 'Error processing the Cutting List, please review your input'];
    }

    // Calculate total sheets required
    $sheetsRequired = ceil($project['quantity'] / $piecesPerSheet);

    // Track total remainder area across all sheets
    $totalRemainderArea = 0;

    // Process each sheet
    $remainingPieces = $project['quantity'];
    for ($i = 0; $i < $sheetsRequired; $i++) {
        if ($remainingPieces >= $piecesPerSheet) {
            // Full sheet is used
            $remainingPieces -= $piecesPerSheet;
        } else {
            // Partial sheet usage, calculate used area
            $usedArea = $remainingPieces * $adjustedProjectLength * $adjustedProjectWidth;
            $sheetArea = $sheetLength * $sheetWidth;
            $remainderArea = $sheetArea - $usedArea;
            $totalRemainderArea += $remainderArea;
            break; // Last sheet reached
        }
    }

    // Calculate remainder percentage
    $totalSheetAreaUsed = $sheetsRequired * ($sheetLength * $sheetWidth);
    $remainderPercentage = ($totalRemainderArea / $totalSheetAreaUsed) * 100;

    return [
        'sheetsRequired' => $sheetsRequired,
        'remainderArea' => $totalRemainderArea,
        'remainderPercentage' => round($remainderPercentage, 2)
    ];
}


    /**
     * Calculate Total Sheets Required for a Job
     */
    public function SheetsRequiredForJob($jobId)
    {
        $projects = $this->projectModel->where('job_id', $jobId)->findAll();
        if (empty($projects)) {
            return $this->response->setJSON(['error' => 'No projects found for this job']);
        }

        $totalSheetsRequired = 0;
        $totalRemainderArea = 0;
        $totalSheetArea = 0;

        foreach ($projects as $project) {
            $result = $this->SheetsRequired($project['id']);

            if (isset($result['sheetsRequired'])) {
                $totalSheetsRequired += $result['sheetsRequired'];
                $totalRemainderArea += $result['remainderArea'];
                $totalSheetArea += $result['sheetsRequired'] * $this->sheetsModel->find($project['sheet_id'])['length'] * $this->sheetsModel->find($project['sheet_id'])['width'];
            }
        }

        $remainderPercentage = ($totalRemainderArea / $totalSheetArea) * 100;

        return $this->response->setJSON([
            'totalSheetsRequired' => $totalSheetsRequired,
            'totalRemainderArea' => $totalRemainderArea,
            'remainderPercentage' => round($remainderPercentage, 2)
        ]);
    }

    /**
     * Generate Cutting List Report for a Job
     */
   public function cuttingList($jobId)
{
    $job = $this->jobModel->find($jobId);
    if (!$job) {
        return $this->failNotFound('Job not found');
    }

    // Fetch client details
    $user = $this->userModel->find($job['created_by']);
    $clientName = $user ? $user['username'] : 'Unknown Client';
    $clientPhone = $user ? $user['phone'] : 'N/A';
    $clientEmail = $user ? $user['email'] : 'N/A';
    $clientCompany = $user ? $user['company'] : 'N/A';

    // Fetch billing address
    $billingAddress = $this->billingAddressModel->where('user_id', $job['created_by'])->first();
    $deliveryAddress = trim(implode(', ', array_filter([
        $billingAddress['physical_address'] ?? '',
        $billingAddress['postal_address'] ?? '',
    ]))) ?: 'No Address Provided';

    // Fetch projects linked to the job
    $projects = $this->projectModel->where('job_id', $jobId)->findAll();
    if (empty($projects)) {
        return $this->respond(['message' => 'No projects found for this job'], 404);
    }

    // Initialize total values
    $totalBoards = 0;
    $totalPanels = 0;
    $totalWastage = 0;

    foreach ($projects as $project) {
        $sheetData = $this->SheetsRequired($project['id']);
        $totalBoards += $sheetData['sheetsRequired'];
        $totalPanels += $project['quantity'];
        $totalWastage += $sheetData['remainderArea'];
    }

    // Calculate wastage percentage
    $wastagePercentage = $totalWastage > 0 ? round(($totalWastage / ($totalBoards * 100)) * 100, 2) : 0;

    // Initialize PDF settings
    $mpdf = new Mpdf([
        'margin_left'   => 10,
        'margin_right'  => 10,
        'margin_top'    => 40,
        'margin_bottom' => 20,
        'margin_header' => 10,
        'margin_footer' => 10
    ]);

    $c = company();
    $e = static fn ($v) => esc((string) $v);
    $logo = $c->logoFile();

    // Header
    $mpdf->SetHTMLHeader(
        '<table width="100%">
            <tr>
                <td width="50%">' . (is_file($logo) ? '<img src="' . $e($logo) . '" style="height:20mm;" />' : '') . '</td>
                <td width="50%" align="right">
                    <strong>' . $e(mb_strtoupper($c->name)) . '</strong><br>'
                    . ($c->address !== '' ? $e($c->address) . '<br>' : '')
                    . ($c->phone !== '' ? 'Phone: ' . $e($c->phone) . '<br>' : '')
                    . ($c->email !== '' ? 'Email: ' . $e($c->email) : '') . '
                </td>
            </tr>
        </table>
        <hr>'
    );

    // Footer
    $mpdf->SetHTMLFooter($c->pdfFooter());

    // PDF Content
    $html = '<div style="text-align: center; margin-bottom: 20px;">
        <h1>CUTTING LIST</h1>
    </div>
    <table width="100%" cellspacing="0" cellpadding="6">
        <tr>
            <td width="50%" valign="top">
                <strong>Job Name:</strong> ' . esc($job['name']) . '<br>
                <strong>Client Name:</strong> ' . esc($clientName) . '<br>
                <strong>Phone:</strong> ' . esc($clientPhone) . '<br>
                <strong>Email:</strong> ' . esc($clientEmail) . '<br>
                <strong>Delivery Address:</strong> ' . esc($deliveryAddress) . '
            </td>
            <td width="50%" valign="top">
                <strong>Total Boards:</strong> ' . esc($totalBoards) . '<br>
                <strong>Job Panels:</strong> ' . esc($totalPanels) . '<br>
                <strong>Total Wastage:</strong> ' . esc($totalWastage) . ' mm²<br>
                <strong>Wastage Percentage:</strong> ' . esc($wastagePercentage) . '%<br>
                <strong>Job Date:</strong> ' . esc($job['created_at']) . '
            </td>
        </tr>
    </table>
    <br>';

    foreach ($projects as $project) {
        $sheetData = $this->SheetsRequired($project['id']);
        $remainderPercentage = $sheetData['remainderArea'] > 0
            ? round(($sheetData['remainderArea'] / ($sheetData['sheetsRequired'] * $project['sheet_length'] * $project['sheet_width'])) * 100, 2)
            : 0;

        $html .= '<h4>Project: ' . esc($project['name']) . '</h4>
        <table border="1" width="100%" cellspacing="0" cellpadding="6">
            <tr>
                <th>Board Length</th>
                <th>Board Width</th>
                <th>Quantity</th>
                <th>Sheets Required</th>
                <th>Remainder %</th>
            </tr>
            <tr>
                <td>' . esc($project['sheet_length']) . ' mm</td>
                <td>' . esc($project['sheet_width']) . ' mm</td>
                <td>' . esc($project['quantity']) . '</td>
                <td>' . esc($sheetData['sheetsRequired']) . '</td>
                <td>' . esc($remainderPercentage) . '%</td>
            </tr>
        </table><br>';
    }

    $mpdf->WriteHTML($html);
    $fileName = 'Cutting_List_Job_' . preg_replace('/[^A-Za-z0-9]/', '_', $job['name']) . '.pdf';
    $mpdf->Output($fileName, 'D');
}


}
