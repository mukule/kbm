<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Settings → Payments (one row). Use PaymentSettingsModel::current() to read it.
 */
class PaymentSettingsModel extends Model
{
    protected $table         = 'payment_settings';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['mode', 'test_amount', 'paybill', 'updated_by'];
    protected $useTimestamps = true;

    /** The settings row; if it can't be read, test mode (never charge real money by accident). */
    public static function current(): array
    {
        static $row = null;
        if ($row === null) {
            try {
                $row = (new self())->orderBy('id')->first() ?? [];
            } catch (\Throwable $e) {
                log_message('error', 'Payment settings not readable: ' . $e->getMessage());
                $row = [];
            }
            $row += ['id' => null, 'mode' => 'test', 'test_amount' => 1, 'paybill' => null];
        }

        return $row;
    }

    public static function isLive(): bool
    {
        return self::current()['mode'] === 'live';
    }

    /**
     * Whole shillings to request from M-Pesa for an invoice. Test mode: the test amount (KSh 1).
     * Live: what the customer asked for, at least 1 and at most the balance (rounded up).
     */
    public static function chargeAmount(float $balanceDue, float $requested): int
    {
        if (! self::isLive()) {
            return max(1, (int) self::current()['test_amount']);
        }
        $max = (int) ceil(round($balanceDue, 2));

        return (int) max(1, min($max, floor($requested)));
    }
}
