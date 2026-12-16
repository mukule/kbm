<?php

namespace App\Models;

use CodeIgniter\Model;

class JobModel extends Model
{
    protected $table = 'jobs';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;

    protected $returnType = 'array';
    protected $useSoftDeletes = false;

    protected $allowedFields = [
        'name',
        'status',           
        'slug',
        'amount',
        'commission_amount',
        'created_by', // the customer who owns the job
        'sales_id',   // the salesperson who created it for them
        'ref_number'
    ];

    protected $useTimestamps = true;
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';

    protected $beforeInsert = ['beforeInsert'];
    protected $beforeUpdate = ['beforeUpdate'];

    protected function beforeInsert(array $data)
    {
        $data = $this->setSlug($data);
        $data = $this->setRefNumber($data); 
        return $data;
    }

    protected function beforeUpdate(array $data)
    {
        return $this->setSlug($data);
    }

    private function setSlug(array $data)
    {
        if (!empty($data['data']['name'])) {
            $slug = strtolower(url_title($data['data']['name'], '-', true));
            // On update, exclude the job itself (otherwise every save renamed the slug to name-1).
            $id = is_array($data['id'] ?? null) ? ($data['id'][0] ?? null) : ($data['id'] ?? null);
            $data['data']['slug'] = $this->generateUniqueSlug($slug, $id);
        }
        return $data;
    }

    private function setRefNumber(array $data)
    {
        do {
            $ref = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        } while ($this->where('ref_number', $ref)->first());

        $data['data']['ref_number'] = $ref;
        return $data;
    }

    public function generateUniqueSlug($slug, $excludeId = null)
    {
        $query = $this->where('slug', $slug);
        
        if ($excludeId) {
            $query->where('id !=', $excludeId);
        }

        $existingJob = $query->first();

        if ($existingJob) {
            $i = 1;
            while ($this->where('slug', $slug . '-' . $i)->where('id !=', $excludeId ?? 0)->first()) {
                $i++;
            }
            $slug = $slug . '-' . $i;
        }

        return $slug;
    }

    public function createProjects(int $jobId, array $projects)
    {
        $projectModel = new \App\Models\ProjectModel();

        foreach ($projects as &$project) {
            $project['job_id'] = $jobId;
            $project['slug'] = $projectModel->makeSlugUnique(
                $projectModel->generateSlug($project['name'])
            );
        }

        return $projectModel->insertBatch($projects);
    }

    public function getProjectsForJob(int $jobId)
    {
        $projectModel = new \App\Models\ProjectModel();
        return $projectModel->where('job_id', $jobId)->findAll();
    }

    
    public function updateJobStatus(int $jobId, string $status)
    {
        $validStatuses = ['draft', 'optimized', 'awaiting_payment', 'ordered', 'on_hold', 'rejected', 'confirmed'];
        if (!in_array($status, $validStatuses)) {
            throw new \InvalidArgumentException("Invalid status provided.");
        }
        return $this->update($jobId, ['status' => $status]);
    }

    public function getJobsWithCompletedInvoices()
{
    return $this->select('jobs.*')
                ->join('invoices', 'invoices.job_id = jobs.id')
                ->where('invoices.status', 'paid')
                ->findAll();
}

    /**
     * A job the current user may access: their own, one of their clients' (sales), or any
     * job for staff with the jobs.view_all permission. Returns null otherwise, so callers
     * treat someone else's job exactly like a missing one.
     */
    public function findAccessibleBySlug(?string $slug): ?array
    {
        if ($slug === null || $slug === '') {
            return null;
        }

        $job = $this->where('slug', $slug)->first();

        if (! $job) {
            return null;
        }

        return (authz()->actsFor((int) $job['created_by']) || can('jobs.view_all')) ? $job : null;
    }

    /** Checked out (invoice issued) or paid: the pieces and the plan are fixed. */
    public const LOCKED_STATUSES = ['awaiting_payment', 'ordered', 'on_hold', 'rejected', 'confirmed'];

    /** Why a locked job can't be edited or optimized, for messages. */
    public static function lockedMessage(array $job): string
    {
        return $job['status'] === 'awaiting_payment'
            ? 'This job has been checked out and is waiting for payment, so its pieces can no longer be changed or optimized again.'
            : 'This order has been paid for, so its pieces can no longer be changed or optimized again.';
    }

    /**
     * The pieces of an optimized job changed: its cutting plan (and quote) no longer hold.
     * Clears the plan and puts the job back to draft. Returns true if anything was cleared.
     */
    public function piecesChanged(array $job): bool
    {
        if ($job['status'] !== 'optimized') {
            return false;
        }
        $this->db->table('optimizations')->where('job_id', $job['id'])->delete();
        $this->db->table('optimize_boards')->where('job_id', $job['id'])->delete();
        $this->db->table('jobs')->where('id', $job['id'])->update(['status' => 'draft', 'updated_at' => date('Y-m-d H:i:s')]);

        return true;
    }

    public static function isLocked(array $job): bool
    {
        return in_array($job['status'], self::LOCKED_STATUSES, true);
    }

}
