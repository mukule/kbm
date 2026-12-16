<?php

namespace App\Models;

use CodeIgniter\Model;

class CuttingRatesModel extends Model
{
    protected $table = 'cutting_rates';  
    protected $primaryKey = 'id';  
    protected $allowedFields = ['rate', 'created_at', 'updated_at'];  

    protected $useTimestamps = true; 
}
