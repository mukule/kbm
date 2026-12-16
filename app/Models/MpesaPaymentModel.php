<?php

namespace App\Models;

use CodeIgniter\Model;

class MpesaPaymentModel extends Model
{
    protected $table = 'mpesa_payments';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;

    protected $returnType = 'array';
    protected $useSoftDeletes = false;

    protected $allowedFields = [
        'invoice_id',
        'transaction_id',
        'checkout_request_id',
        'merchant_request_id',
        'phone_number',
        'payer_name',
        'amount',
        'transaction_type',
        'payment_method',
        'result_code',
        'result_desc',
        'reference',
        'payment_time',
        'status',
        'raw_response',
    ];

    protected $useTimestamps = true;
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';

    /**
     * Save M-Pesa payment response
     */
    public function savePayment(array $mpesaData): bool
    {
        return $this->save($mpesaData);
    }

    /**
     * Check if transaction exists (useful to prevent duplicates)
     */
    public function transactionExists(string $transactionId): bool
    {
        return $this->where('transaction_id', $transactionId)->countAllResults() > 0;
    }

    /**
     * Get payment by transaction ID
     */
    public function getByTransactionId(string $transactionId): ?array
    {
        return $this->where('transaction_id', $transactionId)->first();
    }

    /**
     * Link payment to invoice manually (optional if done later)
     */
    public function linkToInvoice(string $transactionId, int $invoiceId): bool
    {
        return $this->where('transaction_id', $transactionId)
                    ->set('invoice_id', $invoiceId)
                    ->update();
    }
}
