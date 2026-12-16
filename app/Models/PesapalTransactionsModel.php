<?php
namespace App\Models;

use CodeIgniter\Model;

class PesapalTransactionsModel extends Model
{
    protected $table = 'pesapal_transactions';
    protected $primaryKey = 'id';
    
    protected $allowedFields = [
        'job_id',
        'order_id', 
        'reference',
        'amount',
        'status',
        'pesapal_response',
        'payment_account', 
        'payment_method',
        'message',
        'created_at',
        'updated_at'
    ];

    protected $useTimestamps = true; 
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';

    public function getTransactionByReference($merchantReference)
    {
        return $this->where('order_id', $merchantReference)->first();
    }

  
    public function updateTransactionStatus($merchantReference, $status, $response = null)
    {
        $updateData = [
            'status' => $status,
            'pesapal_response' => json_encode($response),
            'updated_at' => date('Y-m-d H:i:s')
        ];

       
        if (isset($response['payment_account'])) {
            $updateData['payment_account'] = $response['payment_account'];
        }

        if (isset($response['payment_method'])) {
            $updateData['payment_method'] = $response['payment_method'];
        }

        if (isset($response['message'])) {
            $updateData['message'] = $response['message'];
        }

        return $this->where('order_id', $merchantReference)->set($updateData)->update();
    }

    public function getOrderIdByJobId($jobId)
{
    return $this->where('job_id', $jobId)->first(); // Returns the first matching transaction
}

}
