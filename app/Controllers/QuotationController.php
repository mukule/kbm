<?php

namespace App\Controllers;

use App\Models\InvoiceModel;
use App\Models\JobModel;
use App\Models\QuotationModel;

/**
 * Public check of a quotation, opened from the QR code / link on the PDF.
 * The token is random (128 bits); the page shows only what is needed to compare
 * with the paper: number, dates, totals and whether the quote still stands.
 * No client name, phone or address.
 */
class QuotationController extends BaseController
{
    public function verify($token = '')
    {
        if (!service('throttler')->check('quote-verify-' . md5((string) $this->request->getIPAddress()), 30, MINUTE)) {
            return $this->response->setStatusCode(429)->setBody('Too many requests. Please wait a minute.');
        }

        $quotes = new QuotationModel();
        $quote = $quotes->findByToken((string) $token);
        $job = $quote ? (new JobModel())->find($quote['job_id']) : null;

        $this->response->setHeader('Cache-Control', 'private, no-store, max-age=0')
            ->setHeader('X-Robots-Tag', 'noindex, nofollow')
            ->setHeader('Referrer-Policy', 'no-referrer');

        if (!$quote || !$job) {
            return $this->response->setStatusCode(404)
                ->setBody(view('quotations/verify', ['quote' => null, 'job' => null, 'status' => 'unknown']));
        }

        return view('quotations/verify', [
            'quote'  => $quote,
            'job'    => $job,
            'status' => $quotes->status($quote),
        ]);
    }

    /** Public check of an invoice (QR code on the invoice PDF): amount and payment status only. */
    public function verifyInvoice($token = '')
    {
        if (!service('throttler')->check('invoice-verify-' . md5((string) $this->request->getIPAddress()), 30, MINUTE)) {
            return $this->response->setStatusCode(429)->setBody('Too many requests. Please wait a minute.');
        }

        $invoice = (new InvoiceModel())->findByToken((string) $token);
        $job = $invoice ? (new JobModel())->find($invoice['job_id']) : null;

        $this->response->setHeader('Cache-Control', 'private, no-store, max-age=0')
            ->setHeader('X-Robots-Tag', 'noindex, nofollow')
            ->setHeader('Referrer-Policy', 'no-referrer');

        if (!$invoice || !$job) {
            return $this->response->setStatusCode(404)->setBody(view('invoice/verify', ['invoice' => null, 'job' => null]));
        }

        return view('invoice/verify', ['invoice' => $invoice, 'job' => $job]);
    }
}
