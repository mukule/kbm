<?php

namespace App\Controllers;

use App\Models\PaymentSettingsModel;

/**
 * Settings → Payments: test mode (every M-Pesa request is KSh 1) or live (real amounts),
 * and the paybill printed on invoices. Needs settings.manage (see Routes).
 */
class PaymentSettingsController extends BaseController
{
    public function index()
    {
        $model = new PaymentSettingsModel();
        $row   = $model->orderBy('id')->first() ?? [];

        if ($this->request->getMethod() === 'POST') {
            $rules = [
                'mode'    => ['label' => 'Payment mode', 'rules' => 'required|in_list[test,live]'],
                'paybill' => ['label' => 'Paybill', 'rules' => 'permit_empty|numeric|min_length[5]|max_length[10]'],
            ];
            if (! $this->validate($rules)) {
                return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
            }

            $mode = $this->request->getPost('mode');
            // Going live charges customers real money: ask for a deliberate tick.
            if ($mode === 'live' && ($row['mode'] ?? 'test') !== 'live' && $this->request->getPost('confirm_live') !== '1') {
                return redirect()->back()->withInput()->with('errors', ['confirm_live' => 'Tick the box to confirm that customers will be charged the real amount.']);
            }

            $data = [
                'mode'       => $mode,
                'paybill'    => trim((string) $this->request->getPost('paybill')) ?: null,
                'updated_by' => (int) session()->get('user_id') ?: null,
            ];
            $row ? $model->update($row['id'], $data) : $model->insert($data + ['test_amount' => 1]);

            if (($row['mode'] ?? 'test') !== $mode) {
                log_message('notice', 'Payment mode changed to {mode} by user {user}', ['mode' => $mode, 'user' => session()->get('user_id')]);
            }

            return redirect()->to('/payment-settings')->with('success', $mode === 'live'
                ? 'Saved. Payments are LIVE: customers are charged the real amount.'
                : 'Saved. Payments are in TEST mode: every M-Pesa request is KSh ' . (int) ($row['test_amount'] ?? 1) . ' and settles the invoice in full.');
        }

        return view('pages/payment_settings', ['title' => 'Payments', 'row' => $row + ['mode' => 'test', 'test_amount' => 1, 'paybill' => ''],
            'callback' => \App\Libraries\MpesaLibrary::callbackEndpoint(),
        ]);
    }
}
