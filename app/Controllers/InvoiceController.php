<?php

namespace App\Controllers;

use App\Models\InvoiceModel;
use App\Models\JobModel;

/**
 * Invoice odds and ends. The invoice page and PDF are OptimizeController::invoicePage and
 * ::generateInvoice (same server-side prices as the order); placing an order is ::placeOrder.
 * Every invoice is reached through its job, so the job's access rules apply: the owner,
 * or staff with jobs.view_all.
 */
class InvoiceController extends BaseController
{
    protected InvoiceModel $invoiceModel;
    protected JobModel $jobModel;

    public function __construct()
    {
        $this->invoiceModel = new InvoiceModel();
        $this->jobModel     = new JobModel();
    }

    /** Invoice and its job, if the signed-in user may see them; otherwise null (no hint it exists). */
    private function accessible($id): ?array
    {
        if (! ctype_digit((string) $id)) {
            return null;
        }
        $invoice = $this->invoiceModel->find((int) $id);
        $job     = $invoice ? $this->jobModel->find($invoice['job_id']) : null;
        if (! $job || ! $this->jobModel->findAccessibleBySlug($job['slug'])) {
            return null;
        }

        return [$invoice, $job];
    }

    /** /invoices/{id}: goes to the job's invoice page. */
    public function show($id)
    {
        $found = $this->accessible($id);
        if (! $found) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        return redirect()->to('/invoices/job/' . $found[1]['slug']);
    }

    /** Manual payment recorded by finance (route needs invoices.record_payment); returns to the staff invoice page. */
    public function recordPayment($id)
    {
        $found = $this->accessible($id);
        if (! $found) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        [$invoice, $job] = $found;
        $back = '/finance/invoice/' . $job['slug'];

        if ($job['status'] === 'rejected') {
            return redirect()->to($back)->with('error', 'This order was rejected, so no more payments can be recorded.');
        }
        if (! $this->validate([
            'amount'    => ['label' => 'Amount', 'rules' => 'required|decimal|greater_than_equal_to[0.01]'],
            'method'    => ['label' => 'Paid by', 'rules' => 'required|in_list[' . implode(',', InvoiceModel::MANUAL_METHODS) . ']'],
            'reference' => ['label' => 'Reference', 'rules' => 'permit_empty|max_length[100]'],
        ])) {
            return redirect()->to($back)->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }
        $amount = round((float) $this->request->getPost('amount'), 2);
        $error  = $this->invoiceModel->recordManualPayment(
            (int) $invoice['id'],
            $amount,
            (string) $this->request->getPost('seen_paid'),
            (string) $this->request->getPost('method'),
            trim((string) $this->request->getPost('reference')),
            (int) session()->get('user_id')
        );
        if ($error !== null) {
            return redirect()->to($back)->withInput()->with('error', $error);
        }
        log_message('notice', 'Manual payment of {amount} on invoice {inv} by user {user}', ['amount' => $amount, 'inv' => $invoice['invoice_number'], 'user' => session()->get('user_id')]);

        $placed = $job['status'] === 'awaiting_payment'
            && ($this->jobModel->find((int) $job['id'])['status'] ?? '') === 'ordered';

        return redirect()->to($back)->with('success', 'Payment recorded.' . ($placed ? ' The order is now placed and waiting to be confirmed.' : ''));
    }
}
