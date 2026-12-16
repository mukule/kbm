<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\UserModel;
use App\Models\ProjectModel; 
use App\Models\UnitsModel;
use App\Models\EdgingModel;
use App\Models\JobModel;

class Home extends BaseController
{


    
    public function __construct()
    {
       
        $this->unitsModel = new UnitsModel();
        $this->edgingModel = new EdgingModel();
        $this->jobModel = new JobModel();

      
    }


/**
 * Landing page after login: send each user to the first area their role can open.
 * (Route is behind the 'auth' filter.) Flash messages are kept across the redirect.
 */
public function index()
{
    session()->keepFlashdata(['success', 'error']);

    $landing = [
        'dashboard.view'  => '/dashboard',
        'finance.view'    => '/finance',
        'orders.confirm'  => '/orders',
        'production.view' => '/production',
        'stock.view'      => '/stock',
        'clients.manage'  => '/sales',
    ];

    foreach ($landing as $permission => $url) {
        if (can($permission)) {
            return redirect()->to($url);
        }
    }

    return redirect()->to('/jobs');
}


/**
 * Placed orders: invoice part paid or paid, job ordered / confirmed.
 * Listed by the admin (Orders) and production dashboards; the rows come from ordersData().
 */
public function admin()
{
    return view('admin/index', ['title' => 'Orders']);
}

/**
 * Orders table data for DataTables in server-side mode (GET orders/data).
 * Paging, search, sorting and the status / payment / production filters all run in SQL.
 * Status is the staff review: Awaiting confirmation, On hold, Rejected or Confirmed.
 *
 * Production stage, as on the order page: Complete when every piece is done
 * (cut, and edged if it has edging); In production once anything is cut or edged;
 * otherwise Queued if the order is confirmed, or Not started while it waits for confirmation.
 */
public function ordersData()
{
    $db  = db_connect();
    $req = $this->request;

    $draw   = (int) $req->getGet('draw');
    $start  = max(0, (int) $req->getGet('start'));
    $length = (int) $req->getGet('length');
    $length = ($length >= 1 && $length <= 100) ? $length : 10;
    $search = trim((string) (((array) $req->getGet('search'))['value'] ?? ''));
    $search = mb_substr($search, 0, 100);
    $order  = ((array) $req->getGet('order'))[0] ?? [];

    $hasEdge = '(COALESCE(edging_length1,0) > 0 OR COALESCE(edging_length2,0) > 0 OR COALESCE(edging_width1,0) > 0 OR COALESCE(edging_width2,0) > 0)';
    $from = "FROM jobs j
        JOIN invoices i ON i.job_id = j.id
        LEFT JOIN users u ON u.id = j.created_by
        LEFT JOIN (
            SELECT job_id, COUNT(*) total, SUM(complete = 1) cut, SUM($hasEdge AND edged = 1) edged,
                   SUM(complete = 1 AND (NOT $hasEdge OR edged = 1)) done
            FROM projects GROUP BY job_id
        ) p ON p.job_id = j.id";
    $base = "i.status IN ('partially_paid', 'paid') AND j.status IN ('ordered', 'on_hold', 'rejected', 'confirmed')";
    // Production works only on confirmed orders: its page (and anyone without the dashboard, finance or order review) sees just those.
    if ($req->getGet('scope') === 'production' || ! can('dashboard.view', 'finance.view', 'orders.confirm')) {
        $base .= " AND j.status = 'confirmed' AND COALESCE(p.total, 0) > 0"; // accessories only: nothing to cut
    }

    $balance  = 'GREATEST(0, i.total_amount - i.amount_paid)';
    $complete = '(COALESCE(p.total, 0) > 0 AND p.done >= p.total)';
    $started  = '(COALESCE(p.cut, 0) > 0 OR COALESCE(p.edged, 0) > 0)';

    $where = [$base];
    $binds = [];

    if ($search !== '') {
        $like = '%' . $db->escapeLikeString($search) . '%';
        $cols = ['j.name', 'j.ref_number', 'i.bill_name', 'u.username', 'u.company'];
        $where[] = '(' . implode(' OR ', array_map(static fn ($c) => "$c LIKE ? ESCAPE '!'", $cols)) . ')';
        array_push($binds, ...array_fill(0, count($cols), $like));
    }

    $where[] = match ((string) $req->getGet('payment')) {
        'part'  => "$balance > 0.005",
        'paid'  => "$balance <= 0.005",
        default => '1 = 1',
    };
    $where[] = match ((string) $req->getGet('status')) {
        'review'    => "j.status = 'ordered'",
        'on_hold'   => "j.status = 'on_hold'",
        'rejected'  => "j.status = 'rejected'",
        'confirmed' => "j.status = 'confirmed'",
        default     => '1 = 1',
    };
    $where[] = match ((string) $req->getGet('stage')) {
        'waiting'    => "NOT $complete AND NOT $started AND COALESCE(p.total, 0) > 0",
        'production' => "NOT $complete AND $started",
        'complete'   => $complete,
        default      => '1 = 1',
    };

    $sortable = [
        0 => 'j.name',
        1 => 'j.ref_number',
        2 => "FIELD(j.status, 'ordered', 'on_hold', 'confirmed', 'rejected')",
        3 => $balance,
        4 => 'COALESCE(p.done / NULLIF(p.total, 0), 0)',
        5 => 'i.created_at',
    ];
    $sortBy  = $sortable[(int) ($order['column'] ?? 5)] ?? 'i.created_at';
    $sortDir = strtolower((string) ($order['dir'] ?? 'desc')) === 'asc' ? 'ASC' : 'DESC';

    $total    = (int) $db->query("SELECT COUNT(*) n $from WHERE $base")->getRow()->n;
    $filtered = (int) $db->query("SELECT COUNT(*) n $from WHERE " . implode(' AND ', $where), $binds)->getRow()->n;

    $rows = $db->query(
        "SELECT j.name, j.slug, j.ref_number, j.status, i.created_at AS ordered_at, $balance AS balance,
                COALESCE(p.total, 0) total, COALESCE(p.done, 0) done, $complete AS is_complete, $started AS is_started
         $from WHERE " . implode(' AND ', $where) . "
         ORDER BY $sortBy $sortDir, i.id DESC
         LIMIT $length OFFSET $start",
        $binds
    )->getResultArray();

    // Finance also sees what is still owed.
    $showBalance = $req->getGet('scope') === 'finance' && can('finance.view');

    $data = array_map(static function (array $r) use ($showBalance): array {
        $pct   = $r['total'] > 0 ? (int) floor($r['done'] / $r['total'] * 100) : 0;
        $stage = (int) $r['total'] === 0 ? 'Nothing to cut' : ($r['is_complete'] ? 'Complete' : ($r['is_started'] ? 'In production' : ($r['status'] === 'confirmed' ? 'Queued' : 'Not started')));
        $due   = (float) $r['balance'];

        return [
            '<a class="font-weight-bold" href="' . base_url('admin/job_details/' . rawurlencode($r['slug'])) . '">' . esc($r['name']) . '</a>',
            $r['ref_number'] !== null && $r['ref_number'] !== '' ? '#' . esc($r['ref_number']) : '-',
            '<span class="order-review is-' . esc($r['status']) . '">' . esc(\App\Libraries\OrderReview::label($r['status'])) . '</span>',
            $due > 0.005
                ? 'Part paid' . ($showBalance && $r['status'] !== 'rejected' ? '<br><small class="staff-owing text-nowrap">Owes KSh ' . number_format($due, 2) . '</small>' : '')
                : 'Paid',
            '<div class="d-flex justify-content-between small"><span>' . $stage . '</span><span>' . $pct . '%</span></div>'
                . '<div class="progress" style="height: 6px;"><div class="progress-bar" role="progressbar" style="width: ' . $pct . '%;"'
                . ' aria-valuenow="' . $pct . '" aria-valuemin="0" aria-valuemax="100"></div></div>',
            esc(date('j M Y', strtotime((string) $r['ordered_at']))),
        ];
    }, $rows);

    return $this->response->setJSON([
        'draw'            => $draw,
        'recordsTotal'    => $total,
        'recordsFiltered' => $filtered,
        'data'            => $data,
    ]);
}

/**
 * Finance > Invoices (GET finance): invoices with money on them (part paid or paid), newest first.
 * Unpaid ones are not listed; to record a first cash / bank payment, find one by its number.
 */
public function finance()
{
    $invoices = db_connect()->table('invoices i')
        ->select('i.id, i.invoice_number, i.total_amount, i.amount_paid, i.status, i.created_at,
                  j.name AS job_name, j.slug, j.ref_number, u.username, u.company, i.bill_name')
        ->join('jobs j', 'j.id = i.job_id')
        ->join('users u', 'u.id = j.created_by', 'left')
        ->whereIn('i.status', ['partially_paid', 'paid'])
        ->orderBy('i.created_at', 'DESC')
        ->get()->getResultArray();

    return view('admin/finance', [
        'title'    => 'Invoices',
        'invoices' => $invoices,
        'summary'  => [
            'count' => count($invoices),
            'paid'  => array_sum(array_column($invoices, 'amount_paid')),
            'owed'  => array_sum(array_map(static fn ($i) => max(0, (float) $i['total_amount'] - (float) $i['amount_paid']), $invoices)),
        ],
    ]);
}

/** Finance: open any live invoice by its number, paid or not (GET finance/find-invoice?number=). */
public function findInvoice()
{
    $number  = mb_substr(trim((string) $this->request->getGet('number')), 0, 50);
    $invoice = $number === '' ? null : db_connect()->table('invoices i')
        ->select('j.slug')
        ->join('jobs j', 'j.id = i.job_id')
        ->where('i.status !=', 'cancelled')
        ->whereIn('i.invoice_number', [$number, 'INV-' . $number])
        ->get()->getRowArray();

    return $invoice
        ? redirect()->to('/finance/invoice/' . $invoice['slug'])
        : redirect()->to('/finance')->with('error', $number === '' ? 'Enter an invoice number.' : 'No invoice with number ' . $number . '.');
}

/** Operations > Orders (GET orders): placed orders to confirm, hold or reject, those waiting first. */
public function reviewOrders()
{
    return view('admin/finance_orders', [
        'title'       => 'Orders',
        'ordersScope' => 'review',
        'intro'       => 'Orders with a payment, those awaiting confirmation first. Click an order to check it, then confirm it, put it on hold or reject it.',
    ]);
}

/** Finance > Orders (GET finance/orders): every placed order and what is owed on it. */
public function financeOrders()
{
    return view('admin/finance_orders', [
        'title'       => 'Orders',
        'ordersScope' => 'finance',
        'intro'       => 'Paid and part paid orders. Operations confirms or rejects them. Choose Rejected under Status to find orders to refund.',
    ]);
}

/** Finance: the latest M-Pesa requests (GET finance/mpesa). */
public function financeMpesa()
{
    $mpesa = db_connect()->table('mpesa_payments m')
        ->select('m.id, m.amount, m.status, m.transaction_type, m.transaction_id, m.phone_number, m.result_desc,
                  m.created_at, m.payment_time, i.invoice_number, j.slug, j.name AS job_name')
        ->join('invoices i', 'i.id = m.invoice_id', 'left')
        ->join('jobs j', 'j.id = i.job_id', 'left')
        ->orderBy('m.id', 'DESC')
        ->limit(100)
        ->get()->getResultArray();

    return view('admin/finance_mpesa', ['title' => 'M-Pesa requests', 'mpesa' => $mpesa]);
}

public function production()
{
    return view('admin/production', ['title' => 'Production', 'ordersScope' => 'production']);
}

/** One job's pieces for staff; production ticks them cut / edged once the order is placed. */
public function job_detail($jobSlug)
{
    $userModel    = new UserModel();

    $unit      = $this->unitsModel->first();
    $unit_name = $unit ? $unit['name'] : '';

    $job = $this->jobModel->where('slug', (string) $jobSlug)->first();
    if (!$job) {
        return redirect()->to('/home')->with('error', 'Job not found.');
    }

    $user    = $userModel->select('username, company, email, phone')->where('id', $job['created_by'])->first();
    $invoice = (new \App\Models\InvoiceModel())->getInvoiceByJob((int) $job['id']);

    // The pieces themselves load page by page from jobPiecesData().

    $data['title']     = 'Job: ' . $job['name'];
    $data['job']       = $job;
    $data['job_id']    = $job['id'];
    $data['job_name']  = $job['name'];
    $data['job_slug']  = $job['slug'];
    $data['unit_name'] = $unit_name;
    $data['username']  = $user['username'] ?? 'Unknown';
    $data['company']   = $user['company'] ?? '';
    $data['customer']  = $user ?? [];
    $data['invoice']   = $invoice;
    $data['progress']  = get_job_progress((int) $job['id']);
    // Pieces can be ticked only on a placed order (paid or part paid), by production staff.
    $data['isOrder']   = in_array($job['status'], \App\Controllers\AdminController::PRODUCTION_STATUSES, true);
    $data['canUpdate'] = $data['isOrder'] && can('production.update');

    // Order review: staff check a placed order, then confirm it (takes stock) or hold it.
    $review = new \App\Libraries\OrderReview();
    $data['reviewable'] = in_array($job['status'], \App\Libraries\OrderReview::REVIEWABLE, true);
    $data['canReview']  = $data['reviewable'] && can('orders.confirm');
    $data['needs']      = $data['reviewable'] ? $review->requirements((int) $job['id']) : null;
    $data['movements']  = $job['status'] === 'confirmed' ? $review->movements((int) $job['id']) : [];
    $names = static fn ($id) => $id ? ($userModel->select('username')->find((int) $id)['username'] ?? 'Unknown') : null;
    $data['confirmedBy'] = $names($job['confirmed_by'] ?? null);
    $data['heldBy']      = $names($job['held_by'] ?? null);
    $data['placedBy']    = $names($job['sales_id'] ?? null);

    return view('admin/job', $data);
}

/**
 * Pieces of one job for the staff order page, as DataTables server-side data
 * (GET admin/job_pieces/{slug}). Paging, search and sorting run in SQL.
 * Search: every word must match the piece number, name, notes, board, sizes or edging.
 */
public function jobPiecesData($jobSlug)
{
    $job = $this->jobModel->where('slug', (string) $jobSlug)->first();
    if (! $job) {
        return $this->response->setStatusCode(404)->setJSON(['error' => 'Job not found.']);
    }

    $db  = db_connect();
    $req = $this->request;

    $draw   = (int) $req->getGet('draw');
    $start  = max(0, (int) $req->getGet('start'));
    $length = (int) $req->getGet('length');
    $length = ($length >= 1 && $length <= 100) ? $length : 25;
    $search = mb_substr(trim((string) (((array) $req->getGet('search'))['value'] ?? '')), 0, 100);
    $order  = ((array) $req->getGet('order'))[0] ?? [];

    $canUpdate = in_array($job['status'], AdminController::PRODUCTION_STATUSES, true) && can('production.update');

    // Pieces numbered 1..n in the order they were entered.
    $from = "FROM (
            SELECT p.*, ROW_NUMBER() OVER (ORDER BY p.id) AS n,
                   bt.name AS board_type_name, s.name AS sheet_name,
                   s.length AS board_length, s.width AS board_width, s.grain, s.grain_direction,
                   e1.name AS e_l1, e2.name AS e_l2, e3.name AS e_w1, e4.name AS e_w2,
                   cu.username AS completed_by_name, eu.username AS edged_by_name
            FROM projects p
            LEFT JOIN board_types bt ON bt.id = p.board_type_id
            LEFT JOIN sheets s ON s.id = p.sheet_id
            LEFT JOIN edging e1 ON e1.id = p.edging_length1
            LEFT JOIN edging e2 ON e2.id = p.edging_length2
            LEFT JOIN edging e3 ON e3.id = p.edging_width1
            LEFT JOIN edging e4 ON e4.id = p.edging_width2
            LEFT JOIN users cu ON cu.id = p.completed_by
            LEFT JOIN users eu ON eu.id = p.edged_by
            WHERE p.job_id = ?
        ) x";

    $where = ['1 = 1'];
    $binds = [(int) $job['id']];
    $cols  = ['x.n', 'x.name', 'x.other_details', 'x.board_type_name', 'x.sheet_name', "CONCAT(x.sheet_length + 0, ' x ', x.sheet_width + 0)",
              'x.e_l1', 'x.e_l2', 'x.e_w1', 'x.e_w2'];
    foreach (array_slice(preg_split('/\s+/', $search, -1, PREG_SPLIT_NO_EMPTY), 0, 6) as $term) {
        $like    = '%' . $db->escapeLikeString($term) . '%';
        $where[] = '(' . implode(' OR ', array_map(static fn ($c) => "$c LIKE ? ESCAPE '!'", $cols)) . ')';
        array_push($binds, ...array_fill(0, count($cols), $like));
    }

    $sortable = [
        0 => 'x.n',
        1 => 'x.other_details',
        2 => 'x.board_type_name',
        3 => 'x.sheet_length',
        4 => 'x.quantity',
        5 => 'x.complete',
    ];
    $sortBy  = $sortable[(int) ($order['column'] ?? 0)] ?? 'x.n';
    $sortDir = strtolower((string) ($order['dir'] ?? 'asc')) === 'desc' ? 'DESC' : 'ASC';

    $total    = (int) $db->query('SELECT COUNT(*) n FROM projects WHERE job_id = ?', [(int) $job['id']])->getRow()->n;
    $filtered = (int) $db->query("SELECT COUNT(*) c $from WHERE " . implode(' AND ', $where), $binds)->getRow()->c;
    $rows     = $db->query("SELECT x.* $from WHERE " . implode(' AND ', $where) . " ORDER BY $sortBy $sortDir, x.n LIMIT $length OFFSET $start", $binds)->getResultArray();

    $unit  = $this->unitsModel->first()['name'] ?? 'mm';
    $num   = static fn ($v) => rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.');
    $stamp = static fn ($who, $at) => $at ? trim(($who ?? '') . ' · ' . date('j M, H:i', strtotime((string) $at)), ' ·') : '';
    $dis   = $canUpdate ? '' : ' disabled';

    $data = array_map(static function (array $r) use ($num, $stamp, $dis, $unit): array {
        $pid     = (int) $r['id'];
        $hasEdge = (int) $r['edging_length1'] > 0 || (int) $r['edging_length2'] > 0 || (int) $r['edging_width1'] > 0 || (int) $r['edging_width2'] > 0;
        $edges   = array_filter(['Top' => $r['e_l1'], 'Bottom' => $r['e_l2'], 'Left' => $r['e_w2'], 'Right' => $r['e_w1']]);

        $cut = '<label class="piece-tick mb-0" title="' . esc($stamp($r['completed_by_name'], $r['completed_at']), 'attr') . '">'
            . '<input type="checkbox" class="tick" data-id="' . $pid . '" data-field="cut"' . ($r['complete'] ? ' checked' : '') . $dis . '> Cut</label>';
        $edged = $hasEdge
            ? '<label class="piece-tick mb-0 ml-2" title="' . esc($stamp($r['edged_by_name'], $r['edged_at']), 'attr') . '">'
              . '<input type="checkbox" class="tick" data-id="' . $pid . '" data-field="edged"' . ($r['edged'] ? ' checked' : '') . $dis . '> Edged</label>'
            : '<span class="text-muted small ml-2">No edging</span>';
        $who = array_filter([
            $r['complete'] ? 'Cut: ' . $stamp($r['completed_by_name'], $r['completed_at']) : '',
            $hasEdge && $r['edged'] ? 'Edged: ' . $stamp($r['edged_by_name'], $r['edged_at']) : '',
        ]);

        return [
            'DT_RowClass' => 'piece-row',
            'DT_RowAttr'  => ['data-piece' => json_encode([
                'n'      => (int) $r['n'],
                'name'   => (string) $r['name'],
                'length' => (float) $r['sheet_length'],
                'width'  => (float) $r['sheet_width'],
                'sheet'  => $r['board_length'] ? [
                    'name'   => (string) $r['sheet_name'],
                    'length' => (float) $r['board_length'],
                    'width'  => (float) $r['board_width'],
                    'grain'  => \App\Models\SheetsModel::grainDirection($r),
                ] : null,
                // As entered: L1 top, L2 bottom, W2 left, W1 right.
                'edges'  => ['top' => (string) $r['e_l1'], 'bottom' => (string) $r['e_l2'], 'left' => (string) $r['e_w2'], 'right' => (string) $r['e_w1']],
            ])],
            (string) (int) $r['n'],
            trim((string) $r['other_details']) !== '' ? '<span class="piece-notes">' . esc(trim((string) $r['other_details'])) . '</span>' : '<span class="text-muted">-</span>',
            esc((string) $r['board_type_name']) . ' <span class="text-muted">· ' . esc((string) $r['sheet_name']) . '</span>',
            $num($r['sheet_length']) . ' × ' . $num($r['sheet_width']) . ' ' . esc($unit)
                . ($edges ? '<div class="small text-muted">Edging: ' . esc(implode(', ', array_keys($edges))) . '</div>' : ''),
            (string) (int) $r['quantity'],
            '<div class="text-nowrap">' . $cut . $edged . '</div>'
                . ($who ? '<div class="small text-muted piece-who">' . esc(implode(' · ', $who)) . '</div>' : ''),
        ];
    }, $rows);

    return $this->response->setJSON([
        'draw'            => $draw,
        'recordsTotal'    => $total,
        'recordsFiltered' => $filtered,
        'data'            => $data,
    ]);
}

}
