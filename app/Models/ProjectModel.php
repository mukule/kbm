<?php

namespace App\Models;

use CodeIgniter\Model;

class ProjectModel extends Model
{
    protected $table = 'projects';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;

    protected $returnType = 'array';
    protected $useSoftDeletes = false;

    protected $allowedFields = [
        'uuid',
        'slug',
        'job_id',
        'board_type_id',
        'sheet_id',
        'sheet_length',
        'sheet_width',
        'quantity',
        'edging_length1',
        'edging_length2',
        'edging_width1',
        'edging_width2',
        'other_details',
        'label',
        'complete',
        'created_by',
        'edged'
    ];

    protected $useTimestamps = true;
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';

    protected $beforeInsert = ['setIdentifier', 'syncBoardType'];
    protected $beforeUpdate = ['checkIdentifier', 'syncBoardType'];

    /**
     * Simple custom UUID v4 generator (no external libs)
     */
    protected function generateUUID(): string
    {
        return sprintf(
            '%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
            mt_rand(0, 0xffff), mt_rand(0, 0xffff),
            mt_rand(0, 0xffff),
            mt_rand(0, 0x0fff) | 0x4000,             
            mt_rand(0, 0x3fff) | 0x8000,            
            mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
        );
    }

    protected function setIdentifier(array $data)
    {
        // Generate UUID only if missing
        if (empty($data['data']['uuid'])) {
            $uuid = $this->generateUUID();
            $data['data']['uuid'] = $uuid;
            $data['data']['slug'] = $uuid; // use uuid as slug
        }

        return $data;
    }

    protected function checkIdentifier(array $data)
    {
        // Prevent update from altering UUID / slug
        unset($data['data']['uuid'], $data['data']['slug']);
        return $data;
    }

    /**
     * board_type_id is derived from the chosen sheet, never trusted from input.
     * (It is FK-constrained to board_types, so a missing/0 value would fail.)
     */
    protected function syncBoardType(array $data)
    {
        if (! empty($data['data']['sheet_id'])) {
            $sheet = $this->db->table('sheets')
                ->select('board_type_id')
                ->where('id', (int) $data['data']['sheet_id'])
                ->get()->getRowArray();

            if ($sheet) {
                $data['data']['board_type_id'] = (int) $sheet['board_type_id'];
            }
        }

        return $data;
    }

    public function countProjectsByJob(int $jobId): int
    {
        return $this->where('job_id', $jobId)->countAllResults();
    }

    public function countEdgedProjectsByJob(int $jobId): int
    {
        return $this->where('job_id', $jobId)
                    ->where('edged', 1)
                    ->countAllResults();
    }



    public function reassignLabels(int $jobId): void
{
    $projects = $this->where('job_id', $jobId)
                     ->orderBy('id', 'ASC')
                     ->findAll();

    if (empty($projects)) {
        return;
    }

    $updateData = [];

    foreach ($projects as $index => $project) {

        $label = '';
        $num = $index;

        do {
            $label = chr(65 + ($num % 26)) . $label;
            $num = intdiv($num, 26) - 1;
        } while ($num >= 0);

        $updateData[] = [
            'id'    => $project['id'],
            'label' => $label
        ];
    }

    $this->updateBatch($updateData, 'id');
}

}
