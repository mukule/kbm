<?php

namespace App\Models;

use CodeIgniter\Model;

class CommissionRatesModel extends Model
{
    protected $table = 'commission_rates';  
    protected $primaryKey = 'id';  
    protected $allowedFields = ['rate', 'created_at', 'updated_at'];  

    protected $useTimestamps = true; 
}
