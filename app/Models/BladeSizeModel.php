<?php

namespace App\Models;

use CodeIgniter\Model;

class BladeSizeModel extends Model
{
    protected $table = 'blade_size';
    protected $primaryKey = 'id';
    protected $allowedFields = ['size', 'created_at', 'updated_at'];

    protected $useTimestamps = true;
}
