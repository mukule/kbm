<?php

namespace App\Models;

use CodeIgniter\Model;

class OptimizeModel extends Model
{
    protected $table = 'optimizations';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;

    protected $returnType = 'array';
    protected $useSoftDeletes = false;

    protected $allowedFields = [
        'job_id',
        'created_by',
        'project_id',
        'project_name',
        'board_id',
        'board_name',
        'color_name',
        'actual_length',
        'actual_width',
        'length',
        'width',
        'product_length',
        'product_width',
        'quantity',
        'board_price',
        'board_discount',
        'edging_id',
        'edging_length1',
        'edging_length2',
        'edging_width1',
        'edging_width2',
        'edging_price',
        'total_edging_length',
        'edging_discount',
        'cutting_cost',
        'blade_size',
        'slug',
        
    ];

    protected $useTimestamps = true;
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';

    protected $beforeInsert = ['generateSlug'];
    protected $beforeUpdate = ['generateSlug'];

    protected function generateSlug(array $data)
    {
        if (!empty($data['data']['job_id']) && empty($data['data']['slug'])) {
            $slug = $this->createUniqueSlug($data['data']['job_id']);
            $data['data']['slug'] = $slug;
        }
        return $data;
    }

    private function createUniqueSlug($jobId)
    {
        $jobModel = new \App\Models\JobModel();
        $job = $jobModel->find($jobId);

        $baseSlug = strtolower(url_title($job['name'] ?? 'job', '-', true));

        $slug = $baseSlug;
        $i = 1;

        while ($this->where('slug', $slug)->first()) {
            $slug = $baseSlug . '-' . $i;
            $i++;
        }

        return $slug;
    }


    public function calculateTotalEdgingPrice($jobId)
{
   
    $result = $this->where('job_id', $jobId)
                   ->selectSum('edging_price') 
                   ->first(); 

    
    return $result['edging_price'] ?? 0;
}



}
