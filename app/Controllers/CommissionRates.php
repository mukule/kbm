<?php namespace App\Controllers;

use App\Models\CommissionRatesModel;

class CommissionRates extends BaseController
{
    protected $commissionRatesModel;

    public function __construct()
    {
        $this->commissionRatesModel = new CommissionRatesModel();
    }

    public function index()
    {
        $commissionRate = $this->commissionRatesModel->first();  

        if ($this->request->getMethod() === 'POST') {
            $rules = ['rate' => 'required|numeric|min_length[1]|max_length[10]'];

            if (! $this->validate($rules)) {
                $data['validation'] = $this->validator;
                $data['commissionRate'] = $commissionRate;
                $data['title'] = 'Manage Commission Rate';
                return view('pages/commission_rate', $data);
            }

            $data = ['rate' => $this->request->getPost('rate')];  

            if ($commissionRate) {
                $this->commissionRatesModel->update($commissionRate['id'], $data);
            } else {
                $this->commissionRatesModel->insert($data);
            }

            session()->setFlashdata('success', 'Commission rate saved successfully.');
            return redirect()->to('/commission-rate');
        }

        $data['commissionRate'] = $commissionRate;
        $data['title'] = 'Manage Commission Rate';
        return view('pages/commission_rate', $data);
    }
}
