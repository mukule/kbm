<?php

namespace App\Controllers;

use App\Models\JobModel;
use App\Models\RoleModel;
use App\Models\UserModel;

/**
 * Sales: clients and their jobs (clients.manage). A client is an ordinary customer account
 * looked after by a salesperson (users.sales_rep_id). Jobs made here belong to the client, so
 * quotes, invoices and payments are the client's; the pieces, checkout and invoice pages are
 * the same ones customers use (Authorization::actsFor decides who may open them).
 * With clients.view_all (Super Admin) every client is listed and can be given to a salesperson.
 */
class SalesController extends BaseController
{
    private UserModel $users;

    public function __construct()
    {
        $this->users = model(UserModel::class);
    }

    public function clients()
    {
        $query = $this->clientQuery()
            ->select("(SELECT COUNT(*) FROM jobs j WHERE j.created_by = users.id) AS job_count,
                      (SELECT COALESCE(SUM(GREATEST(i.total_amount - i.amount_paid, 0)), 0) FROM invoices i
                       JOIN jobs j ON j.id = i.job_id WHERE j.created_by = users.id AND i.status <> 'cancelled' AND j.status <> 'rejected') AS owed", false);

        return view('sales/clients', [
            'title'   => 'Clients',
            'clients' => $query->orderBy('users.company')->findAll(),
            'reps'    => can('clients.view_all') ? $this->salespeople() : [],
        ]);
    }

    /** GET form / POST save a new client, looked after by the current user. */
    public function addClient()
    {
        if ($this->request->getMethod() !== 'POST') {
            return view('sales/client_form', ['title' => 'Add client', 'client' => null]);
        }

        $rules = $this->contactRules() + ['email' => [
            'label'  => 'Email',
            'rules'  => 'required|valid_email|max_length[100]|is_unique[users.email]',
            'errors' => ['is_unique' => 'This email already has an account. Ask an admin to assign that client to you.'],
        ]];
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('validation', $this->validator);
        }

        $role = model(RoleModel::class)->findByName('customer');
        $data = $this->contact() + [
            'username'     => $this->freeUsername((string) $this->request->getPost('company')),
            'email'        => trim((string) $this->request->getPost('email')),
            // Nobody knows this password: the client sets their own with "Forgot password".
            'password'     => password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT),
            'role_id'      => (int) $role['id'],
            'active'       => 1,
            'sales_rep_id' => authz()->id(),
        ];
        $id = $this->users->skipValidation(true)->insert($data);
        if (! $id) {
            return redirect()->back()->withInput()->with('error', 'Could not add the client. Please try again.');
        }

        return redirect()->to('/sales/clients/' . $id)->with('success', $data['company'] . ' added. You can now create a job for them.');
    }

    public function client(int $id)
    {
        $client = $this->findClient($id);
        if (! $client) {
            return redirect()->to('/sales')->with('error', 'Client not found.');
        }

        return view('sales/client', [
            'title'  => $client['company'] ?: $client['username'],
            'client' => $client,
            'jobs'   => $this->jobList((int) $client['id']),
        ]);
    }

    /** Contact details only: the email is the client's login, so staff cannot change it here. */
    public function editClient(int $id)
    {
        $client = $this->findClient($id);
        if (! $client) {
            return redirect()->to('/sales')->with('error', 'Client not found.');
        }
        if ($this->request->getMethod() !== 'POST') {
            return view('sales/client_form', ['title' => 'Edit client', 'client' => $client]);
        }
        if (! $this->validate($this->contactRules())) {
            return redirect()->back()->withInput()->with('validation', $this->validator);
        }
        $this->users->skipValidation(true)->update($client['id'], $this->contact());

        return redirect()->to('/sales/clients/' . $client['id'])->with('success', 'Client details saved.');
    }

    /** Give a client to a salesperson, or to nobody (clients.view_all). */
    public function assign(int $id)
    {
        $client = $this->findClient($id);
        $rep    = (int) $this->request->getPost('sales_rep_id');
        $reps   = array_column($this->salespeople(), 'username', 'id');
        if (! $client || ($rep !== 0 && ! isset($reps[$rep]))) {
            return redirect()->to('/sales')->with('error', 'Choose a client and a salesperson.');
        }
        $this->users->skipValidation(true)->update($client['id'], ['sales_rep_id' => $rep ?: null]);

        return redirect()->to('/sales')->with('success', ($client['company'] ?: $client['username'])
            . ($rep ? ' is now looked after by ' . $reps[$rep] . '.' : ' no longer has a salesperson.'));
    }

    public function jobs()
    {
        return view('sales/jobs', [
            'title'   => 'Client jobs',
            'jobs'    => $this->jobList(),
            'clients' => $this->clientQuery()->orderBy('users.company')->findAll(),
        ]);
    }

    /** New job owned by the client, then straight to its pieces. */
    public function createJob()
    {
        $client = $this->findClient((int) $this->request->getPost('client_id'));
        if (! $client) {
            return redirect()->back()->withInput()->with('error', 'Choose a client.');
        }
        if (! $this->validate(['name' => ['label' => 'Job name', 'rules' => 'required|min_length[3]|max_length[255]']])) {
            return redirect()->back()->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }

        $jobs = model(JobModel::class);
        $id   = $jobs->insert([
            'name'       => trim((string) $this->request->getPost('name')),
            'created_by' => (int) $client['id'],
            'sales_id'   => authz()->id(),
        ]);
        if (! $id) {
            return redirect()->back()->withInput()->with('error', 'Could not create the job. Please try again.');
        }

        return redirect()->to('/jobs/manage-projects/' . $jobs->find($id)['slug']);
    }

    /** Customer accounts the current user may work for. */
    private function clientQuery(): UserModel
    {
        $this->users->select('users.id, users.username, users.company, users.email, users.phone, users.location, users.sales_rep_id, rep.username AS rep_name')
            ->join('roles', 'roles.id = users.role_id', 'left')
            ->join('users rep', 'rep.id = users.sales_rep_id', 'left')
            ->groupStart()->where('roles.is_staff', 0)->orWhere('users.role_id', null)->groupEnd();
        if (! can('clients.view_all')) {
            $this->users->where('users.sales_rep_id', authz()->id());
        }

        return $this->users;
    }

    private function findClient(int $id): ?array
    {
        return $id > 0 ? $this->clientQuery()->where('users.id', $id)->first() : null;
    }

    /** Jobs of the current user's clients (or one client), newest first, with invoice and progress. */
    private function jobList(?int $clientId = null): array
    {
        $query = db_connect()->table('jobs')
            ->select("jobs.id, jobs.name, jobs.slug, jobs.ref_number, jobs.status, jobs.hold_reason, jobs.created_at,
                      COALESCE(NULLIF(c.company, ''), c.username) AS client_name, c.id AS client_id, s.username AS sales_name,
                      i.invoice_number, i.total_amount, i.amount_paid", false)
            ->join('users c', 'c.id = jobs.created_by')
            ->join('users s', 's.id = jobs.sales_id', 'left')
            ->join('invoices i', "i.job_id = jobs.id AND i.status <> 'cancelled'", 'left');
        if ($clientId !== null) {
            $query->where('jobs.created_by', $clientId);
        } elseif (! can('clients.view_all')) {
            $query->where('c.sales_rep_id', authz()->id());
        }
        $jobs = $query->orderBy('jobs.id', 'DESC')->get()->getResultArray();

        helper('my_jobs');
        $progress = get_jobs_progress(array_column($jobs, 'id'));
        foreach ($jobs as &$job) {
            $job['progress'] = $progress[(int) $job['id']];
            $job['balance']  = $job['invoice_number'] === null || $job['status'] === 'rejected' ? null : max(0, round((float) $job['total_amount'] - (float) $job['amount_paid'], 2));
        }

        return $jobs;
    }

    /** Active staff whose role lets them look after clients. */
    private function salespeople(): array
    {
        return db_connect()->query(
            "SELECT DISTINCT u.id, u.username FROM users u
             JOIN roles r ON r.id = u.role_id AND r.is_staff = 1
             JOIN role_permissions rp ON rp.role_id = r.id
             JOIN permissions p ON p.id = rp.permission_id AND p.name = 'clients.manage'
             WHERE u.active = 1 ORDER BY u.username"
        )->getResultArray();
    }

    private function contactRules(): array
    {
        return [
            'company'  => ['label' => 'Name or company', 'rules' => 'required|min_length[3]|max_length[100]'],
            'phone'    => ['label' => 'Phone', 'rules' => 'required|numeric|min_length[10]|max_length[15]'],
            'location' => ['label' => 'Location', 'rules' => 'permit_empty|max_length[100]'],
        ];
    }

    private function contact(): array
    {
        return [
            'company'  => trim((string) $this->request->getPost('company')),
            'phone'    => trim((string) $this->request->getPost('phone')),
            'location' => trim((string) $this->request->getPost('location')),
        ];
    }

    /** A free username made from the client's name (they can also log in with their email). */
    private function freeUsername(string $name): string
    {
        $base = substr(preg_replace('/[^a-z0-9]/', '', strtolower($name)) ?: 'client', 0, 15);
        $base = strlen($base) < 3 ? 'client' . $base : $base;
        for ($try = $base, $n = 2; $this->users->where('username', $try)->countAllResults() > 0; $n++) {
            $try = $base . $n;
        }

        return $try;
    }
}
