<?php

namespace App\Controllers;

use App\Models\JobModel;
use App\Models\PesapalTransactionsModel;
use App\Models\ProjectModel;
use App\Models\SheetsModel;
use App\Models\EdgingModel;
use App\Models\OptimizeModel;
use App\Models\BillingAddressModel;
use App\Models\UserModel;
use CodeIgniter\Controller;
use App\Controllers\OptimizeController;

class JobController extends BaseController
{
    protected $jobModel;
    protected $pesapalTransactionsModel;
    protected $projectModel;
    protected $edgingModel;
    protected $optimizeModel;
    protected $sheetsModel;
    protected $billingAddressModel;
    protected $userModel;

    public function __construct()
    {
        $this->jobModel = new JobModel();
        $this->projectModel = new ProjectModel();
        $this->edgingModel = new EdgingModel(); 
        $this->sheetsModel = new SheetsModel();
        $this->optimizeModel = new OptimizeModel();
        $this->pesapalTransactionsModel = new PesapalTransactionsModel();
        $this->billingAddressModel = new BillingAddressModel();
        $this->userModel = new UserModel();
    }

  
    public function index()
{
    $session = session();
    $userId = $session->get('user_id'); 

    if (!$userId) {
        $session->destroy();
        return redirect()->to('/login')->with('error', 'Please log in to continue.');
    }

    // Staff who work for clients have their own list in the admin.
    if (can('clients.manage')) {
        session()->keepFlashdata(['success', 'error']);

        return redirect()->to('/sales/jobs');
    }

    $jobs = $this->jobModel->where('created_by', $userId)->orderBy('created_at', 'DESC')->findAll();

    foreach ($jobs as &$job) {
        $job['project_count'] = $this->projectModel->countProjectsByJob($job['id']);
    }

     $billingAddress = $this->billingAddressModel
    ->where('user_id', $userId)
    ->first();

    if (!$billingAddress) {
        $user = $this->userModel->find($userId);
        $billingAddress = [
            'customer_name' => $user['username'] ?? '',
            'phone' => $user['phone'] ?? '',
            'email' => $user['email'] ?? '',
            'postal_address' => '',
            'physical_address' => ''
        ];
    }

    $data = [
        'title' => 'Projects',
         'billing' => $billingAddress,
        'jobs'  => $jobs, 
    ];

    return view('jobs/index', $data);
}



public function create()
{
    // Staff who work for clients have their own list in the admin.
    if (can('clients.manage')) {
        session()->keepFlashdata(['success', 'error']);

        return redirect()->to('/sales/jobs');
    }

    $data = [
        'title' => 'Create New Job'
    ];

    if ($this->request->getMethod() === 'POST') {
        $rules = [
            'name' => 'required|min_length[3]|max_length[255]',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('validation', $this->validator);
        }

        $jobName = $this->request->getPost('name');
        $slug = $this->jobModel->generateUniqueSlug($jobName);

        $jobData = [
            'name'       => $jobName,
            'slug'       => $slug,
            'created_by' => session()->get('user_id'), 
        ];

        if (!$this->jobModel->insert($jobData)) {
            session()->setFlashdata('error', 'Failed to create job.');
            return redirect()->back()->withInput();
        }

       
        $jobId = $this->jobModel->insertID();
        $job = $this->jobModel->find($jobId);
        return redirect()->to('/jobs/manage-projects/' . $job['slug']);
    }

    // Projects are created from the modal on the jobs page; there is no separate form page.
    return redirect()->to('/jobs');
}


/**
 * Save every piece (row) of a job in one go.
 *
 * - Only the owner (or staff with jobs.view_all) may save, and never once the
 *   job is ordered/confirmed.
 * - Every row is validated on the server. If any row is invalid nothing is
 *   saved and the form comes back with the user's input and per-row errors.
 * - If the pieces changed after the job was optimized, the old cutting plan is
 *   cleared and the job goes back to draft, so a stale quote can't be used.
 * - action=optimize saves first and then runs the optimizer.
 */
public function saveProjectsToJob()
{
    $slug = (string) $this->request->getPost('job_slug');
    $job  = $this->jobModel->findAccessibleBySlug($slug);

    if (!$job) {
        return redirect()->to('/jobs')->with('error', 'Project not found.');
    }

    $manageUrl = '/jobs/manage-projects/' . $job['slug'];

    if (JobModel::isLocked($job)) {
        return redirect()->to($manageUrl)->with('error', JobModel::lockedMessage($job));
    }

    $raw = (array) ($this->request->getPost() ?? []);

    // PHP drops every field past max_input_vars (1000 by default). The rows the save
    // did not receive would then be deleted, so never save a cut-off request.
    $limit = (int) ini_get('max_input_vars');
    if ($limit > 0 && self::countInputVars($raw) >= $limit) {
        log_message('error', 'saveProjectsToJob: job {id} hit max_input_vars ({limit}); nothing saved.', ['id' => $job['id'], 'limit' => $limit]);
        return redirect()->to($manageUrl)->with('error', 'This project has too many rows to save in one go from this page, so nothing was saved. Reload the page and try again.');
    }

    $all = self::expandRowsJson($raw);
    if ($all === null) {
        return redirect()->to($manageUrl)->with('error', 'The rows could not be read, so nothing was saved. Reload the page and try again.');
    }

    $post = fn (string $key): array => array_values((array) ($all[$key] ?? []));

    $ids        = $post('project_id');
    $sheetIds   = $post('sheet_id');
    $lengths    = $post('sheet_length');
    $widths     = $post('sheet_width');
    $quantities = $post('quantity');
    $notes      = $post('other_details');
    $edgeFields = ['edging_length1', 'edging_length2', 'edging_width1', 'edging_width2'];
    $edgePosts  = [];
    foreach ($edgeFields as $field) {
        $edgePosts[$field] = $post($field);
    }

    // Every row sends every field: if the lists differ in length, the request is incomplete.
    $rowCount = count($sheetIds);
    foreach ([$ids, $lengths, $widths, $quantities, $notes, ...array_values($edgePosts)] as $list) {
        if (count($list) !== $rowCount) {
            return redirect()->to($manageUrl)->with('error', 'Some row details were missing, so nothing was saved. Reload the page and try again.');
        }
    }

    $sheets   = array_column($this->sheetsModel->findAll(), null, 'id');
    $edgings  = array_map('intval', array_column($this->edgingModel->findAll(), 'id'));
    $existing = array_column($this->projectModel->where('job_id', $job['id'])->findAll(), null, 'id');

    $rows   = [];
    $errors = [];

    foreach (array_keys($sheetIds) as $i) {
        $rowNo   = count($rows) + count($errors) + 1;
        $id      = (int) ($ids[$i] ?? 0);
        $sheetId = (int) ($sheetIds[$i] ?? 0);
        $length  = trim((string) ($lengths[$i] ?? ''));
        $width   = trim((string) ($widths[$i] ?? ''));
        $qty     = trim((string) ($quantities[$i] ?? ''));
        $note    = trim((string) ($notes[$i] ?? ''));

        $edges = [];
        foreach ($edgeFields as $field) {
            $edges[$field] = (int) ($edgePosts[$field][$i] ?? 0) ?: null;
        }

        // A brand-new row the user never filled in: ignore it.
        if (!$id && !$sheetId && $length === '' && $width === '' && $note === '') {
            continue;
        }

        $rowErrors = [];

        if ($id && !isset($existing[$id])) {
            $errors[$rowNo] = ['This row does not belong to this project. Reload the page and try again.'];
            continue;
        }

        $sheet = $sheets[$sheetId] ?? null;
        if (!$sheet) {
            $rowErrors[] = 'Choose a board.';
        }

        $lengthOk = is_numeric($length) && (float) $length > 0;
        $widthOk  = is_numeric($width) && (float) $width > 0;
        if (!$lengthOk) {
            $rowErrors[] = 'Enter a length greater than 0.';
        }
        if (!$widthOk) {
            $rowErrors[] = 'Enter a width greater than 0.';
        }
        if (!ctype_digit($qty) || (int) $qty < 1 || (int) $qty > 1000) {
            $rowErrors[] = 'Quantity must be a whole number from 1 to 1000.';
        }
        foreach ($edges as $edgeId) {
            if ($edgeId !== null && !in_array($edgeId, $edgings, true)) {
                $rowErrors[] = 'Choose a valid edging.';
                break;
            }
        }
        if (mb_strlen($note) > 500) {
            $rowErrors[] = 'Notes can be at most 500 characters.';
        }

        if ($sheet && $lengthOk && $widthOk && !self::pieceFits((float) $length, (float) $width, $sheet)) {
            $grainNote = [
                SheetsModel::GRAIN_LENGTH => ' This board has grain along its length: the piece length runs along the grain and it can\'t be rotated.',
                SheetsModel::GRAIN_WIDTH  => ' This board has grain across its width: the piece length runs along the grain and it can\'t be rotated.',
            ][SheetsModel::grainDirection($sheet)] ?? '';
            $rowErrors[] = sprintf(
                "A %s × %s mm piece doesn't fit on this board (%s × %s mm).%s",
                $length, $width, $sheet['length'], $sheet['width'], $grainNote
            );
        }

        // Out of stock only blocks new rows or rows switched to that board.
        $boardChanged = !$id || (int) $existing[$id]['sheet_id'] !== $sheetId;
        if ($sheet && (int) $sheet['stock'] <= 0 && $boardChanged) {
            $rowErrors[] = 'This board is out of stock.';
        }

        if ($rowErrors) {
            $errors[$rowNo] = $rowErrors;
            continue;
        }

        $rows[] = [
            'id'   => $id ?: null,
            'data' => [
                'job_id'        => $job['id'],
                'sheet_id'      => $sheetId,
                'sheet_length'  => (float) $length,
                'sheet_width'   => (float) $width,
                'quantity'      => (int) $qty,
                'other_details' => $note !== '' ? $note : null,
            ] + $edges,
        ];
    }

    if ($errors) {
        return redirect()->to($manageUrl)->withInput()
            ->with('row_errors', $errors)
            ->with('error', 'Nothing was saved. Fix the highlighted rows and try again.');
    }

    if (!$rows) {
        return redirect()->to($manageUrl)->withInput()->with('error', 'Add at least one piece before saving.');
    }

    $db = \Config\Database::connect();
    $planCleared = false;

    try {
        $db->transException(true)->transStart();

        $before  = self::cuttingSnapshot($existing);
        $keepIds = array_values(array_filter(array_column($rows, 'id')));

        $deleteQuery = $this->projectModel->where('job_id', $job['id']);
        if ($keepIds) {
            $deleteQuery->whereNotIn('id', $keepIds);
        }
        $deleteQuery->delete();

        foreach ($rows as $row) {
            if ($row['id']) {
                $this->projectModel->update($row['id'], $row['data']);
            } else {
                $this->projectModel->insert($row['data'] + ['created_by' => authz()->id()]);
            }
        }

        $this->projectModel->reassignLabels($job['id']);

        $after   = self::cuttingSnapshot($this->projectModel->where('job_id', $job['id'])->findAll());
        $jobData = ['updated_at' => date('Y-m-d H:i:s')];

        // The pieces changed after optimizing: the old plan and quote no longer hold.
        if ($before !== $after) {
            $planCleared = $this->jobModel->piecesChanged($job);
        }

        $db->table('jobs')->where('id', $job['id'])->update($jobData);

        $db->transComplete();
    } catch (\Throwable $e) {
        $db->transRollback();
        log_message('error', 'saveProjectsToJob failed for job {id}: {msg}', ['id' => $job['id'], 'msg' => $e->getMessage()]);

        return redirect()->to($manageUrl)->withInput()->with('error', 'Something went wrong while saving. Nothing was changed - please try again.');
    }

    if ($this->request->getPost('action') === 'optimize') {
        return redirect()->to('/projects/optimize/' . $job['slug']);
    }

    $message = 'Pieces saved.';
    if ($planCleared) {
        $message .= ' The pieces changed, so the previous cutting plan was cleared. Click "Save & Optimize" to get an updated plan and quote.';
    }

    return redirect()->to($manageUrl)->with('success', $message);
}

/** Most rows one save accepts. */
private const MAX_ROWS = 2000;

/** Fields each cutting-list row sends. */
private const ROW_FIELDS = [
    'project_id', 'sheet_id', 'sheet_length', 'sheet_width', 'quantity',
    'edging_length1', 'edging_length2', 'edging_width1', 'edging_width2', 'other_details',
];

/**
 * The manage-projects page sends all rows as one JSON field (rows_json), so a big
 * cutting list stays far below PHP's max_input_vars limit. Turn it back into the
 * per-field lists (project_id[], sheet_id[], ...) the save works with. A post
 * without rows_json (no JavaScript) is returned unchanged; null = unreadable.
 */
private static function expandRowsJson(array $post): ?array
{
    $json = $post['rows_json'] ?? '';
    unset($post['rows_json']);
    if (!is_string($json) || $json === '') {
        return $post;
    }

    $rows = json_decode($json, true);
    if (!is_array($rows) || !array_is_list($rows) || count($rows) > self::MAX_ROWS) {
        return null;
    }

    foreach (self::ROW_FIELDS as $field) {
        $post[$field] = [];
    }
    foreach ($rows as $row) {
        if (!is_array($row)) {
            return null;
        }
        foreach (self::ROW_FIELDS as $field) {
            $value = $row[$field] ?? '';
            $post[$field][] = is_scalar($value) ? (string) $value : '';
        }
    }

    return $post;
}

/** How many input variables PHP counted for this post (array items included). */
private static function countInputVars(array $post): int
{
    $n = 0;
    foreach ($post as $value) {
        $n += is_array($value) ? max(1, self::countInputVars($value)) : 1;
    }
    return $n;
}

/**
 * Can a length × width piece be cut from this sheet? The piece's length runs
 * along the grain, so grained boards allow only one way round.
 */
private static function pieceFits(float $length, float $width, array $sheet): bool
{
    $sheetLength = (float) $sheet['length'];
    $sheetWidth  = (float) $sheet['width'];
    $allowed     = SheetsModel::allowedOrientations(SheetsModel::grainDirection($sheet));

    return ($allowed['normal'] && $length <= $sheetLength && $width <= $sheetWidth)
        || ($allowed['turned'] && $length <= $sheetWidth && $width <= $sheetLength);
}

/** The fields that affect the cutting plan, in a comparable form (notes excluded). */
private static function cuttingSnapshot(array $projects): array
{
    $snapshot = array_map(static fn ($p) => implode('|', [
        (int) $p['sheet_id'],
        (float) $p['sheet_length'],
        (float) $p['sheet_width'],
        (int) $p['quantity'],
        (int) ($p['edging_length1'] ?? 0),
        (int) ($p['edging_length2'] ?? 0),
        (int) ($p['edging_width1'] ?? 0),
        (int) ($p['edging_width2'] ?? 0),
    ]), $projects);

    sort($snapshot);

    return $snapshot;
}


public function manageProjects($slug)
{
    $job = $this->jobModel->findAccessibleBySlug($slug);

    if (!$job) {
        return redirect()->to('/jobs')->with('error', 'Project not found.');
    }

    // One query for all boards (was one query per board).
    $sheets = $this->sheetsModel
        ->select('sheets.*, board_types.name AS board_type_name, colors.name AS color_name, color_types.name AS color_type_name')
        ->join('board_types', 'board_types.id = sheets.board_type_id', 'left')
        ->join('colors', 'colors.id = sheets.color_id', 'left')
        ->join('color_types', 'color_types.id = colors.color_type_id', 'left')
        ->orderBy('board_types.name')->orderBy('sheets.height')->orderBy('sheets.name')
        ->findAll();

    $sheetMap = [];
    foreach ($sheets as &$sheet) {
        $colour = trim(($sheet['color_type_name'] ?? '') . ' ' . ($sheet['color_name'] ?? ''));
        // Short name for the dropdown (board type is already chosen in its own column).
        $sheet['short_name']   = (int) $sheet['height'] . 'mm ' . $sheet['name'] . ($colour !== '' ? ' · ' . $colour : '');
        $sheet['display_name'] = (int) $sheet['height'] . ' ' . $sheet['name'] . ' - ' . ($sheet['board_type_name'] ?? '') . ($colour !== '' ? ' - ' . $colour : '');
        $sheet['in_stock']     = (int) $sheet['stock'] > 0;
        $sheetMap[$sheet['id']] = $sheet;
    }
    unset($sheet);

    $saved = array_column($this->projectModel->where('job_id', $job['id'])->orderBy('id', 'ASC')->findAll(), null, 'id');

    // After a rejected save, show exactly what the user submitted.
    $old  = session('_ci_old_input')['post'] ?? null;
    $old  = is_array($old) ? self::expandRowsJson($old) : null;
    $rows = [];
    if (is_array($old) && ($old['job_slug'] ?? null) === $job['slug'] && isset($old['sheet_id'])) {
        foreach (array_keys((array) $old['sheet_id']) as $i) {
            $id = (int) ($old['project_id'][$i] ?? 0);
            $rows[] = [
                'id'             => $id ?: '',
                'sheet_id'       => $old['sheet_id'][$i] ?? '',
                'sheet_length'   => $old['sheet_length'][$i] ?? '',
                'sheet_width'    => $old['sheet_width'][$i] ?? '',
                'quantity'       => $old['quantity'][$i] ?? 1,
                'edging_length1' => $old['edging_length1'][$i] ?? '',
                'edging_length2' => $old['edging_length2'][$i] ?? '',
                'edging_width1'  => $old['edging_width1'][$i] ?? '',
                'edging_width2'  => $old['edging_width2'][$i] ?? '',
                'other_details'  => $old['other_details'][$i] ?? '',
                'original_sheet' => $saved[$id]['sheet_id'] ?? '',
            ];
        }
    } else {
        foreach ($saved as $project) {
            $rows[] = [
                'id'             => $project['id'],
                'sheet_id'       => $project['sheet_id'],
                'sheet_length'   => $project['sheet_length'] + 0,
                'sheet_width'    => $project['sheet_width'] + 0,
                'quantity'       => $project['quantity'],
                'edging_length1' => $project['edging_length1'],
                'edging_length2' => $project['edging_length2'],
                'edging_width1'  => $project['edging_width1'],
                'edging_width2'  => $project['edging_width2'],
                'other_details'  => $project['other_details'],
                'original_sheet' => $project['sheet_id'],
            ];
        }
    }

    if (!$rows) {
        $rows[] = ['id' => '', 'sheet_id' => '', 'sheet_length' => '', 'sheet_width' => '', 'quantity' => 1,
                   'edging_length1' => '', 'edging_length2' => '', 'edging_width1' => '', 'edging_width2' => '',
                   'other_details' => '', 'original_sheet' => ''];
    }

    foreach ($rows as &$row) {
        $row['board_type_id'] = $sheetMap[$row['sheet_id']]['board_type_id'] ?? '';
    }
    unset($row);

    return view('jobs/manage_projects', [
        'title'       => $job['name'],
        'job'         => $job,
        'locked'      => JobModel::isLocked($job),
        'sheets'      => $sheets,
        'edgings'     => $this->edgingModel->orderBy('name')->findAll(),
        'rows'        => $rows,
        'rowErrors'   => session()->getFlashdata('row_errors') ?? [],
        'board_types' => $this->sheetsModel->getBoardTypes(),
    ]);
}


public function sheetsByBoardType($boardTypeId)
{
    $sheets = $this->sheetsModel->getSheetsByBoardType($boardTypeId);

    foreach ($sheets as &$sheet) {
        $sheet['display_name'] = $this->sheetsModel->getSheetFullName($sheet['id']);
        $sheet['in_stock'] = $sheet['stock'] > 0;
    }

    return $this->response->setJSON($sheets);
}





public function details($slug)
{
    $job = $this->jobModel->findAccessibleBySlug($slug);

    if (!$job) {
        return $this->response->setJSON(['success' => false, 'message' => 'Job not found']);
    }

    $projects = $this->projectModel->where('job_id', $job['id'])->findAll();

    return $this->response->setJSON([
        'success' => true,
        'job' => $job,
        'projects' => $projects
    ]);
}



    public function edit($slug)
    {
        $job = $this->jobModel->findAccessibleBySlug($slug);

        // Staff who may only view jobs can't rename them.
        if (!$job || !authz()->actsFor((int) $job['created_by'])) {
            session()->setFlashdata('error', 'Job not found.');
            return redirect()->to('/jobs');
        }

        $data = [
            'title' => 'Edit Job',
            'job'   => $job,
        ];

        if ($this->request->getMethod() === 'POST') {
            $rules = [
                'name' => 'required|min_length[3]|max_length[255]',
            ];

            if (!$this->validate($rules)) {
                return redirect()->back()->withInput()->with('validation', $this->validator);
            }

            $newName = $this->request->getPost('name');
            $newSlug = $this->jobModel->generateUniqueSlug(strtolower(url_title($newName, '-', true)), $job['id']);

            $this->jobModel->update($job['id'], [
                'name' => $newName,
                'slug' => $newSlug,
            ]);

            session()->setFlashdata('success', 'Job updated successfully.');
            return redirect()->to('/jobs');
        }

        return view('jobs/edit', $data);
    }

    public function delete($id)
    {
        $job = $this->jobModel->find($id);

        // Customers may only delete their own jobs; sales, their clients' jobs; the admin, any job.
        if (!$job || !authz()->actsFor((int) $job['created_by'])) {
            session()->setFlashdata('error', 'Job not found.');
            return redirect()->to('/jobs');
        }

        // Invoices/commissions are financial records: the FK is RESTRICT, so
        // explain instead of failing with a database error.
        $db = \Config\Database::connect();
        if ($db->table('invoices')->where('job_id', $job['id'])->countAllResults() > 0
            || $db->table('commissions')->where('job_id', $job['id'])->countAllResults() > 0) {
            session()->setFlashdata('error', 'This job has invoices and cannot be deleted.');
            return redirect()->back();
        }

        $this->jobModel->delete($id);
        session()->setFlashdata('success', 'Job deleted successfully.');
        return redirect()->back();
    }

    public function orderSuccess($slug)
{
    $job = $this->jobModel->findAccessibleBySlug($slug);

    if (!$job) {
        session()->setFlashdata('error', 'Job not found.');
        return redirect()->to('/jobs');
    }

    // Get the transaction details based on the job ID
    $transaction = $this->pesapalTransactionsModel->getOrderIdByJobId($job['id']);
    $orderId = $transaction ? $transaction['order_id'] : 'N/A'; // Use 'N/A' if no transaction is found

    $projects = $this->projectModel->where('job_id', $job['id'])->findAll();

    $boards = $this->optimizeModel
        ->select('board_name')
        ->where('job_id', $job['id'])
        ->groupBy('board_name')
        ->findAll();

    $boardSummary = [];
    $totalBoardsUsed = 0;

    foreach ($boards as $board) {
        $boardName = $board['board_name'];
        helper('board_usage');
        $optimizedBoards = optimizeBoardUsage($job['id'], $boardName);
        $count = count($optimizedBoards);
        $boardSummary[] = [
            'name'  => $boardName,
            'count' => $count
        ];
        $totalBoardsUsed += $count;
    }

    return view('jobs/order_success', [
        'title'         => 'Order Success',
        'job'           => $job,
        'projects'      => $projects,
        'board_summary' => $boardSummary,
        'total_boards'  => $totalBoardsUsed,
        'order_id'      => $orderId,  // Pass the order ID to the view
    ]);
}


}

