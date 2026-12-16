<?php

use App\Models\JobModel;
use App\Models\ProjectModel;
use App\Models\InvoiceModel;

if (!function_exists('my_jobs')) {
    function my_jobs(
        ?int $status = null,
        string $orderBy = 'created_at',
        string $orderDirection = 'DESC',
        bool $withUserData = false,
        bool $withProgress = true
    ): array {
        $userId = session()->get('user_id');
        if (!$userId) {
            return [];
        }

        $jobModel = new JobModel();

        $builder = $jobModel
            ->select('jobs.*, invoices.invoice_number')
            ->join('invoices', 'invoices.job_id = jobs.id')
            ->where('jobs.created_by', $userId)
            ->where('invoices.status', 'paid');

        if (!is_null($status)) {
            $builder->where('jobs.status', $status);
        }

        if ($withUserData) {
            $builder->select('jobs.*, users.username, users.company, users.email, users.phone')
                    ->join('users', 'users.id = jobs.created_by', 'left');
        }

        $jobs = $builder
            ->groupBy('jobs.id')
            ->orderBy("jobs.$orderBy", $orderDirection)
            ->findAll();

        if ($withProgress && !empty($jobs)) {
            foreach ($jobs as &$job) {
                $job['progress'] = get_job_progress($job['id']);
            }
        }

        return $jobs;
    }
}

if (!function_exists('get_job_progress')) {
    /**
     * Production progress of a job, per piece row: a piece is done once it is cut and,
     * if it has any edging, edged. (Pieces without edging used to count as never done,
     * so a job could not reach 100%.)
     */
    function get_job_progress(int $jobId): array
    {
        return get_jobs_progress([$jobId])[$jobId];
    }
}

if (!function_exists('get_jobs_progress')) {
    /** get_job_progress for many jobs in one query, keyed by job id. */
    function get_jobs_progress(array $jobIds): array
    {
        $empty = static fn (int $id) => [
            'job_id' => $id, 'total_projects' => 0, 'completed_projects' => 0, 'edged_projects' => 0,
            'needs_edging' => 0, 'fully_complete_projects' => 0, 'progress_percentage' => 0.00,
        ];
        $out = [];
        foreach ($jobIds as $id) {
            $out[(int) $id] = $empty((int) $id);
        }
        if (!$out) {
            return [];
        }

        $hasEdge = '(COALESCE(edging_length1,0) > 0 OR COALESCE(edging_length2,0) > 0 OR COALESCE(edging_width1,0) > 0 OR COALESCE(edging_width2,0) > 0)';
        $rows = db_connect()->table('projects')
            ->select("job_id, COUNT(*) total, SUM(complete = 1) cut, SUM($hasEdge) needs_edge,
                      SUM($hasEdge AND edged = 1) edged, SUM(complete = 1 AND (NOT $hasEdge OR edged = 1)) done", false)
            ->whereIn('job_id', array_keys($out))
            ->groupBy('job_id')->get()->getResultArray();

        foreach ($rows as $r) {
            $total = (int) $r['total'];
            $out[(int) $r['job_id']] = [
                'job_id'                  => (int) $r['job_id'],
                'total_projects'          => $total,
                'completed_projects'      => (int) $r['cut'],
                'edged_projects'          => (int) $r['edged'],
                'needs_edging'            => (int) $r['needs_edge'],
                'fully_complete_projects' => (int) $r['done'],
                'progress_percentage'     => $total ? round((int) $r['done'] / $total * 100, 2) : 0.00,
            ];
        }

        return $out;
    }
}


if (!function_exists('has_paid_jobs')) {
   
    function has_paid_jobs(): bool
    {
        $userId = session()->get('user_id');
        if (!$userId) {
            return false;
        }

        $invoiceModel = new InvoiceModel();

        return $invoiceModel
            ->join('jobs', 'jobs.id = invoices.job_id')
            ->whereIn('invoices.status', ['partially_paid', 'paid']) // an order is placed at the first payment
            ->where('jobs.created_by', $userId)
            ->countAllResults() > 0;
    }
}

if (!function_exists('job_status_badge')) {
    /** Plain-text label for a job status (no badge). */
    function job_status_badge(?string $status): string
    {
        // Customer wording; staff pages use OrderReview::label().
        $labels = ['awaiting_payment' => 'Awaiting payment', 'ordered' => 'Order placed', 'on_hold' => 'On hold', 'rejected' => 'Rejected', 'confirmed' => 'Confirmed'];
        $status = (string) $status;

        return esc($labels[$status] ?? ucfirst($status));
    }
}
