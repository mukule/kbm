<?php namespace App\Controllers;

use App\Models\BladeSizeModel;
use App\Models\UnitsModel;

class BladeSize extends BaseController
{
    protected $bladeSizeModel;
    protected $unitsModel;

    public function __construct()
    {
        $this->bladeSizeModel = new BladeSizeModel();
        $this->unitsModel = new UnitsModel();
    }

    public function index()
    {
        $bladeSize = $this->bladeSizeModel->first(); 
        $unit = $this->unitsModel->first(); 

        if ($this->request->getMethod() === 'POST') {
            $rules = ['size' => 'required|min_length[1]|max_length[50]'];

            if (! $this->validate($rules)) {
                $data['validation'] = $this->validator;
                $data['bladeSize'] = $bladeSize;
                $data['unit'] = $unit; 
                $data['title'] = 'Manage Blade Size';
                return view('pages/blade_size', $data);
            }

            $data = ['size' => $this->request->getPost('size')];

            if ($bladeSize) {
                $this->bladeSizeModel->update($bladeSize['id'], $data); 
            } else {
                $this->bladeSizeModel->insert($data); 
            }

            session()->setFlashdata('success', 'Blade Size saved successfully.');
            return redirect()->to('/blade-size');
        }

        $data['bladeSize'] = $bladeSize;
        $data['unit'] = $unit; 
        $data['title'] = 'Manage Blade Size';
        return view('pages/blade_size', $data);
    }
}
