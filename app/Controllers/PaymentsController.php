<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Libraries\MpesaLibrary;
use App\Models\InvoiceModel;
use App\Models\MpesaPaymentModel;
use App\Models\JobModel;

class PaymentsController extends BaseController
{
    protected $mpesa;
    protected $invoiceModel;
    protected $paymentModel;
    protected $jobModel;

    public function __construct()
    {
        $this->mpesa = new MpesaLibrary();
        $this->invoiceModel = new InvoiceModel();
        $this->paymentModel = new MpesaPaymentModel();
        $this->jobModel = new JobModel();
    }

    public function initiate()
{
    $request = service('request');
    $session = session();  // Access the session

    $input = $request->getPost();

     log_message('info', 'Payment form submitted: ' . json_encode($input));
     
    $required = ['invoice_id', 'phone'];
    
    // Validate required fields
    foreach ($required as $field) {
        if (empty($input[$field])) {
            return redirect()->back()->with('error', "Missing required parameter: $field");
        }
    }

    // Only the job's owner (or sales, for their client) pays its invoice; any other id looks the same as a missing one.
    $invoice = ctype_digit((string) $input['invoice_id']) ? $this->invoiceModel->find((int) $input['invoice_id']) : null;
    $owner   = $invoice ? $this->jobModel->find($invoice['job_id']) : null;
    if (!$invoice || !$owner || !authz()->actsFor((int) $owner['created_by'])) {
        return redirect()->to('/jobs')->with('error', 'Invoice not found');
    }

    if ($owner['status'] === 'rejected') {
        return redirect()->to('invoices/job/' . $owner['slug'])->with('error', 'This order was rejected, so it can no longer be paid.');
    }

    // No payment until the invoice says who it is for.
    if (! InvoiceModel::hasBilling($invoice)) {
        return redirect()->to('invoices/job/' . $owner['slug'] . '#billing')
            ->withInput()->with('billing_required', true);
    }

    // Safaricom number, sent as 2547XXXXXXXX / 2541XXXXXXXX.
    $phone = preg_replace('/[\s-]+/', '', (string) $input['phone']);
    if (!preg_match('/^(?:\+?254|0)?([71]\d{8})$/', $phone, $pm)) {
        return redirect()->back()->withInput()->with('error', 'Enter a valid Safaricom number, e.g. 0712 345 678.');
    }
    $phone = '254' . $pm[1];

    // The amount is decided here: test mode = KSh 1; live = what was asked, up to the balance.
    $balance = (float) ($invoice['balance_due'] ?? ($invoice['total_amount'] - $invoice['amount_paid']));
    if ($balance <= 0) {
        return redirect()->to('/job-tracker')->with('success', 'This invoice has already been paid.');
    }
    $input['amount'] = \App\Models\PaymentSettingsModel::chargeAmount($balance, (float) ($input['amount'] ?? $balance));
    $input['phone']  = $phone;
    $input['invoice_id'] = (int) $invoice['id'];

    if ($invoice['status'] === 'paid') {
        return redirect()->to('/job-tracker')
            ->with('success', 'This invoice has already been paid. You can track your order progress below.');
    }

    // Get job slug from invoice's job_id
    $job = $this->jobModel->find($invoice['job_id']);
    if (!$job) {
        return redirect()->back()->with('error', 'Job not found');
    }

    // Process payment
    try {
        $result = $this->mpesa->initiateStkPush(
            $input['amount'],
            $input['phone'],
            $invoice['invoice_number']
        );

        if (($result['error'] ?? null) === 'no_callback') {
            return redirect()->back()->with('error', 'M-Pesa payments are not available right now. Please try again later or pay with the paybill.');
        }
        if (isset($result['error'])) {
            throw new \Exception($result['error']);
        }

        // Record payment: the amount actually requested from the phone.
        $this->paymentModel->insert([
            'invoice_id'          => $input['invoice_id'],
            'amount'              => $result['AmountSent'] ?? $input['amount'],
            'phone_number'        => $input['phone'],
            // STK_PUSH_TEST: sent in test mode, so the callback settles the invoice in full.
            'transaction_type'    => \App\Models\PaymentSettingsModel::isLive() ? 'STK_PUSH' : 'STK_PUSH_TEST',
            'payment_method'      => 'mpesa',
            'reference'           => $invoice['invoice_number'],
            'checkout_request_id' => $result['CheckoutRequestID'] ?? null,
            'merchant_request_id' => $result['MerchantRequestID'] ?? null,
            'status'              => 'pending',
            'raw_response'        => json_encode($result),
        ]);

        log_message('info', 'Response: ' . $result['ResponseCode']);

        // Check if checkout_request_id already exists in the session
        $checkoutRequest = $session->get('checkout_request_id');
        
        if ($checkoutRequest) {
            // If CheckoutRequestID exists, update it with the new values
            $checkoutRequest['CheckoutRequestID'] = $result['CheckoutRequestID'];
            $checkoutRequest['timestamp'] = time();  // Update timestamp

            $session->set('checkout_request_id', $checkoutRequest);
        } else {
            // If it doesn't exist, create a new session entry
            $session->set('checkout_request_id', [
                'CheckoutRequestID' => $result['CheckoutRequestID'],
                'timestamp' => time() // Store the current timestamp
            ]);
        }

        // Success message
        $session->setFlashdata('success', 'Payment request of KSh ' . number_format($input['amount']) . ' sent to ' . $input['phone'] . '. Enter your M-Pesa PIN on your phone to complete it.');

        // Redirect to the invoice's job slug
        return redirect()->to("invoices/job/{$job['slug']}");

    } catch (\Exception $e) {
        // Error message
        return redirect()->back()->with('error', 'Something went wrong, please try again.');
    }
}



/**
 * Safaricom's STK result (POST payments/notify?t=<token>). Public: no login, no CSRF.
 *  - The token proves the call comes from the URL we gave Safaricom.
 *  - Each payment is settled once: retries and duplicates are acknowledged and ignored.
 *  - The invoice is credited with what was paid, never more than we asked for.
 */
public function callback()
{
    $ack = fn (int $code, string $desc) => $this->response->setJSON(['ResultCode' => $code, 'ResultDesc' => $desc]);

    if (! hash_equals(MpesaLibrary::callbackToken(), (string) $this->request->getGet('t'))) {
        log_message('warning', 'M-Pesa callback refused: bad or missing token (from {ip}).', ['ip' => $this->request->getIPAddress()]);
        return $ack(1, 'Rejected')->setStatusCode(403);
    }

    $mpesaResponse = (string) $this->request->getBody();
    log_message('info', 'M-Pesa Callback Data: ' . $mpesaResponse);

    $data     = json_decode($mpesaResponse, true);
    $callback = $data['Body']['stkCallback'] ?? null;
    if (! is_array($callback) || empty($callback['CheckoutRequestID'])) {
        log_message('error', 'Invalid M-Pesa callback structure.');
        return $ack(1, 'Invalid callback structure');
    }

    $checkoutRequestId = (string) $callback['CheckoutRequestID'];
    $resultCode        = (int) ($callback['ResultCode'] ?? -1);
    $resultDesc        = mb_substr((string) ($callback['ResultDesc'] ?? 'No description'), 0, 255);

    $details = [];
    foreach ($callback['CallbackMetadata']['Item'] ?? [] as $item) {
        if (isset($item['Name'], $item['Value'])) {
            $details[$item['Name']] = $item['Value'];
        }
    }

    $db = db_connect();
    $db->transStart();

    // Lock the row so a retry arriving at the same moment waits, then sees it settled.
    $payment = $db->query('SELECT * FROM mpesa_payments WHERE checkout_request_id = ? FOR UPDATE', [$checkoutRequestId])->getRowArray();
    if (! $payment) {
        $db->transComplete();
        log_message('error', 'Payment record not found for CheckoutRequestID: ' . $checkoutRequestId);
        return $ack(1, 'Payment record not found');
    }
    if (! in_array($payment['status'], ['pending', 'processing'], true)) {
        $db->transComplete();
        log_message('info', 'M-Pesa callback for {id} ignored: already {status}.', ['id' => $checkoutRequestId, 'status' => $payment['status']]);
        return $ack(0, 'Already processed');
    }

    $requested = (float) $payment['amount'];
    $paidNow   = (float) ($details['Amount'] ?? 0);
    $success   = $resultCode === 0 && $paidNow > 0;
    $credit    = $success ? min($paidNow, $requested) : 0.0;
    if ($success && $paidNow > $requested) {
        log_message('critical', 'M-Pesa paid {paid} on {id} but only {req} was requested; credited {req}.', ['paid' => $paidNow, 'req' => $requested, 'id' => $checkoutRequestId]);
    }

    $txDate = (string) ($details['TransactionDate'] ?? '');
    $db->table('mpesa_payments')->where('id', $payment['id'])->update([
        'transaction_id' => $success ? (mb_substr((string) ($details['MpesaReceiptNumber'] ?? ''), 0, 100) ?: null) : null,
        'amount'         => $success ? $credit : $requested,
        'phone_number'   => isset($details['PhoneNumber']) ? (string) $details['PhoneNumber'] : $payment['phone_number'],
        'payment_time'   => preg_match('/^\d{14}$/', $txDate) ? date('Y-m-d H:i:s', strtotime($txDate)) : date('Y-m-d H:i:s'),
        'status'         => $success ? 'completed' : 'failed',
        'result_code'    => $resultCode,
        'result_desc'    => $resultDesc,
        'raw_response'   => $mpesaResponse,
    ]);

    if ($success && ! empty($payment['invoice_id'])) {
        $invoices = new InvoiceModel();
        $invCredit = $credit;

        // Test mode (decided when the request was sent): the KSh 1 test payment counts as the
        // whole balance, so the order is placed as it would be for a real full payment.
        // mpesa_payments keeps the real KSh 1; only the invoice is settled.
        if ($payment['transaction_type'] === 'STK_PUSH_TEST') {
            $inv = $invoices->find((int) $payment['invoice_id']);
            if ($inv && $inv['status'] !== 'cancelled') {
                $invCredit = max($credit, (float) $inv['total_amount'] - (float) $inv['amount_paid']);
                log_message('notice', 'TEST payment {rcpt} of KSh {amt} settles invoice {inv} in full (KSh {full}).',
                    ['rcpt' => $details['MpesaReceiptNumber'] ?? '-', 'amt' => $credit, 'inv' => $inv['invoice_number'], 'full' => $invCredit]);
            }
        }

        $invoices->updateAmountPaid((int) $payment['invoice_id'], $invCredit);
        log_message('info', 'Invoice {inv} credited KSh {amt} from M-Pesa {rcpt}.', ['inv' => $payment['invoice_id'], 'amt' => $invCredit, 'rcpt' => $details['MpesaReceiptNumber'] ?? '-']);
    }

    $db->transComplete();
    if (! $db->transStatus()) {
        log_message('error', 'M-Pesa callback for {id} failed to save.', ['id' => $checkoutRequestId]);
        return $ack(1, 'Could not save')->setStatusCode(500);
    }

    return $ack(0, 'Callback processed successfully');
}

/**
 * Latest M-Pesa request on the owner's invoice (GET payments/status/{invoiceId}), polled by the
 * invoice page after "Pay now" so it refreshes when Safaricom confirms. Reads our database only.
 */
public function status($invoiceId)
{
    $invoice = ctype_digit((string) $invoiceId) ? $this->invoiceModel->find((int) $invoiceId) : null;
    $job     = $invoice ? $this->jobModel->find($invoice['job_id']) : null;
    if (! $job || ! authz()->actsFor((int) $job['created_by'])) {
        return $this->response->setStatusCode(404)->setJSON(['error' => 'Not found']);
    }

    $last = $this->paymentModel->where('invoice_id', $invoice['id'])->orderBy('id', 'DESC')->first();

    return $this->response->setHeader('Cache-Control', 'no-store')->setJSON([
        'status'  => $last['status'] ?? null,
        'message' => $last && $last['status'] === 'failed' ? (string) $last['result_desc'] : null,
        'balance' => (float) ($invoice['balance_due'] ?? ((float) $invoice['total_amount'] - (float) $invoice['amount_paid'])),
        'invoice' => $invoice['status'],
    ]);
}

public function getCheckoutID()
{
    $session = session();
    $checkoutData = $session->get('checkout_request_id');

    if ($checkoutData && isset($checkoutData['timestamp'], $checkoutData['CheckoutRequestID'])) {
        $elapsedTime = time() - $checkoutData['timestamp'];
        $status = $elapsedTime <= 60 ? 'success' : 'expired';

        log_message('info', "CheckoutRequestID {$checkoutData['CheckoutRequestID']} status: {$status}, elapsed: {$elapsedTime}s");

        if ($status === 'success') {
            $transactionStatus = $this->mpesa->queryStkPushStatus($checkoutData['CheckoutRequestID']);

            if (isset($transactionStatus['error'])) {
                log_message('error', 'STK Push Status Query Failed: ' . json_encode($transactionStatus));
                return $this->response->setJSON([
                    'status' => 'error',
                    'message' => $transactionStatus['error'],
                    'details' => $transactionStatus['details'] ?? null
                ]);
            }

            log_message('info', 'STK Push Transaction Status: ' . json_encode($transactionStatus));

            // Read-only: the payment is settled (and the invoice credited) only by Safaricom's callback.
            
            return $this->response->setJSON([
                'status'              => $status,
                'checkout_request_id' => $checkoutData['CheckoutRequestID'],
                'timestamp'           => $checkoutData['timestamp'],
                'current_time'        => time(),
                'elapsed_time'        => $elapsedTime,
                'transaction_status'  => $transactionStatus
            ]);
        }

        return $this->response->setJSON([
            'status'              => $status,
            'checkout_request_id' => $checkoutData['CheckoutRequestID'],
            'timestamp'           => $checkoutData['timestamp'],
            'current_time'        => time(),
            'elapsed_time'        => $elapsedTime
        ]);
    }

    log_message('warning', 'No valid CheckoutRequestID found in session');

    return $this->response->setJSON([
        'status'       => 'expired',
        'message'      => 'No valid CheckoutRequestID found',
        'current_time' => time()
    ]);
}



/**
 * My Orders (/job-tracker): the customer's placed orders, i.e. jobs whose invoice has at
 * least one payment (part paid or paid), newest first, with payment and production progress.
 */
public function jobTracker()
{
    // Staff who work for clients have their own list in the admin.
    if (can('clients.manage')) {
        session()->keepFlashdata(['success', 'error']);

        return redirect()->to('/sales/jobs');
    }

    $userId = (int) session()->get('user_id');

    $orders = $this->jobModel
        ->select('jobs.id, jobs.name, jobs.slug, jobs.ref_number, jobs.status, jobs.hold_reason,
                  invoices.id AS invoice_id, invoices.invoice_number, invoices.total_amount,
                  invoices.amount_paid, invoices.status AS invoice_status, invoices.created_at AS invoice_date')
        ->join('invoices', 'invoices.job_id = jobs.id')
        ->where('jobs.created_by', $userId)
        ->whereIn('invoices.status', ['partially_paid', 'paid'])
        ->orderBy('invoices.created_at', 'DESC')
        ->findAll();

    $progress = get_jobs_progress(array_column($orders, 'id'));
    foreach ($orders as &$o) {
        $o['progress'] = $progress[(int) $o['id']];
        $o['balance']  = max(0, round((float) $o['total_amount'] - (float) $o['amount_paid'], 2));
    }
    unset($o);

    return view('jobs/job_tracker', ['title' => 'My Orders', 'orders' => $orders]);
}

}
