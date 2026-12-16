<?php namespace App\Models;

use CodeIgniter\Model;

class PasswordResetModel extends Model
{
    protected $table = 'password_resets'; // Ensure this matches your table name
    protected $primaryKey = 'id'; // Primary key field

    protected $allowedFields = [
        'email',
        'token',
        'token_expiry',
        'created_at'
    ];

    protected $useTimestamps = false; // Set to true if you're using automatic timestamps

    // Other model configurations can go here
}
