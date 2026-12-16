<?php namespace App\Controllers;

use App\Models\CuttingRatesModel;

class CuttingRates extends BaseController
{
    protected $cuttingRatesModel;

    public function __construct()
    {
        $this->cuttingRatesModel = new CuttingRatesModel();
    }

    public function index()
    {
        $cuttingRate = $this->cuttingRatesModel->first();  

        if ($this->request->getMethod() === 'POST') {
            $rules = ['rate' => 'required|numeric|min_length[1]|max_length[10]'];

           
            if (! $this->validate($rules)) {
                $data['validation'] = $this->validator;
                $data['cuttingRate'] = $cuttingRate;
                $data['title'] = 'Manage Cutting Rates';
                return view('pages/cutting_rate', $data);
            }

            $data = ['rate' => $this->request->getPost('rate')];  

            if ($cuttingRate) {
               
                $this->cuttingRatesModel->update($cuttingRate['id'], $data);
            } else {
                
                $this->cuttingRatesModel->insert($data);
            }

            session()->setFlashdata('success', 'Cutting rate saved successfully.');
            return redirect()->to('/cutting-rate');
        }

        $data['cuttingRate'] = $cuttingRate;
        $data['title'] = 'Manage Cutting Rates';
        return view('pages/cutting_rate', $data);
    }
}
