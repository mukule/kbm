<?php

namespace App\Models;

use CodeIgniter\Model;

class OptimizeBoardModel extends Model
{
    protected $table = 'optimize_boards';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;

    protected $returnType = 'array';
    protected $useSoftDeletes = false;

    protected $allowedFields = [
        'job_id',
        'board_id',
        'board_url',
        'image_id',
        'wastage',
        'pieces',
    ];

    protected $useTimestamps = true;
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';
}
