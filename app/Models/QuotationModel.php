<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Issued quotations (see the CreateQuotationsTable migration).
 * Numbers (QT-123456) and verify tokens are random and unique.
 */
class QuotationModel extends Model
{
    /** How long a quotation's prices hold. */
    public const VALID_DAYS = 14;

    protected $table = 'quotations';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = true;

    protected $allowedFields = [
        'quote_number', 'job_id', 'requested_by', 'board_cost', 'cutting_cost', 'edging_cost', 'accessory_cost',
        'total_amount', 'sheets', 'panels', 'fingerprint', 'verify_token', 'valid_until',
    ];

    /** The job's current quote for this fingerprint, or a new one. */
    public function issue(int $jobId, ?int $userId, string $fingerprint, array $totals, array $plan): array
    {
        // Reuse only the job's latest quote, when nothing priced has changed and it is still valid.
        $latest = $this->where('job_id', $jobId)->orderBy('id', 'DESC')->first();
        if ($latest && hash_equals($latest['fingerprint'], $fingerprint) && $latest['valid_until'] >= date('Y-m-d')) {
            return $latest;
        }

        $row = [
            'quote_number' => $this->newNumber(),
            'job_id'       => $jobId,
            'requested_by' => $userId,
            'board_cost'   => $totals['boards'],
            'cutting_cost' => $totals['cutting'],
            'edging_cost'  => $totals['edging'],
            'accessory_cost' => $totals['accessories'],
            'total_amount' => $totals['grand'],
            'sheets'       => (int) $plan['sheets'],
            'panels'       => (int) $plan['panels'],
            'fingerprint'  => $fingerprint,
            'verify_token' => bin2hex(random_bytes(16)),
            'valid_until'  => date('Y-m-d', strtotime('+' . self::VALID_DAYS . ' days')),
        ];
        $row['id'] = $this->insert($row, true);

        return $this->find($row['id']);
    }

    public function findByToken(string $token): ?array
    {
        return preg_match('/^[a-f0-9]{32}$/', $token) ? $this->where('verify_token', $token)->first() : null;
    }

    /** Valid, expired, or replaced by a newer quote for the same job. */
    public function status(array $quote): string
    {
        $newer = $this->where('job_id', $quote['job_id'])->where('id >', $quote['id'])->countAllResults() > 0;
        if ($newer) {
            return 'superseded';
        }

        return $quote['valid_until'] < date('Y-m-d') ? 'expired' : 'valid';
    }

    private function newNumber(): string
    {
        do {
            $number = 'QT-' . str_pad((string) random_int(1, 999999), 6, '0', STR_PAD_LEFT);
        } while ($this->where('quote_number', $number)->countAllResults() > 0);

        return $number;
    }
}
