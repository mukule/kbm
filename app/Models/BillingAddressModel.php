<?php

namespace App\Models;

use CodeIgniter\Model;

class BillingAddressModel extends Model
{
    protected $table = 'billing_addresses';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;

    protected $returnType = 'array';
    protected $useSoftDeletes = false;

    protected $allowedFields = [
        'user_id',
        'customer_name',
        'phone',
        'email',
        'postal_address',
        'physical_address',
    ];

    protected $useTimestamps = true;
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';
}
