<?php

namespace App\Models;

use CodeIgniter\Model;

class UserModel extends Model
{
    protected $table = 'users'; 
    protected $primaryKey = 'id'; 
    protected $useAutoIncrement = true; 
    protected $returnType = 'array'; 
    protected $useSoftDeletes = false; 

    protected $allowedFields = [
        'username', 'email', 'phone', 'password', 
        'company', 'location', 'access_lvl', 'role_id', 'active', 'sales_rep_id',
        // auth_version is changed only through Authorization::bumpAuthVersion()
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at'; 

    // Validation rules
    protected $validationRules = [
        'username' => 'required|min_length[3]|max_length[20]|is_unique[users.username]',
        'email' => 'required|valid_email|is_unique[users.email]',
        'phone' => 'permit_empty|numeric|min_length[10]|max_length[15]',
        'password' => 'required|min_length[8]',
        'company' => 'required|min_length[3]|max_length[100]',
    ];

    // Custom validation messages
    protected $validationMessages = [
        'username' => [
            'required'   => 'Please enter a username.',
            'min_length' => 'Username must be at least 3 characters long.',
            'max_length' => 'Username cannot exceed 20 characters.',
            'is_unique'  => 'This username is already taken. Please choose another.',
        ],
        'email' => [
            'required'    => 'Please enter your email address.',
            'valid_email' => 'Please enter a valid email address.',
            'is_unique'   => 'This email is already registered.',
        ],
        'phone' => [
            'numeric'    => 'Phone number must contain only digits.',
            'min_length' => 'Phone number must be at least 10 digits.',
            'max_length' => 'Phone number cannot exceed 15 digits.',
        ],
        'password' => [
            'required'   => 'Please enter a password.',
            'min_length' => 'Password must be at least 8 characters long.',
        ],
        'company' => [
            'required'   => 'Please enter your company name.',
            'min_length' => 'Company name must be at least 3 characters long.',
            'max_length' => 'Company name cannot exceed 100 characters.',
        ],
    ];
}