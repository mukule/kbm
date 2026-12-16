<?php

namespace App\Models;

use CodeIgniter\Model;

class UnitsModel extends Model
{
    protected $table = 'units'; 
    protected $primaryKey = 'id'; 

    protected $useAutoIncrement = true; 

    protected $returnType = 'array'; 

    protected $useSoftDeletes = false; 

    protected $allowedFields = ['name']; 

   
    protected $useTimestamps = false; 
}
