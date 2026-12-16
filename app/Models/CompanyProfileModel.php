<?php

namespace App\Models;

use CodeIgniter\Model;

class CompanyProfileModel extends Model
{
    protected $table          = 'company_profile';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $allowedFields  = ['name', 'short_name', 'address', 'phone', 'email', 'website', 'logo', 'updated_by'];
    protected $useTimestamps  = true;
}
