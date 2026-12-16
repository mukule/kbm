<?php namespace App\Controllers;

use App\Models\UnitsModel;

class Units extends BaseController
{
    protected $unitsModel;

    public function __construct()
    {
        $this->unitsModel = new UnitsModel();
    }

    public function index()
    {
        $unit = $this->unitsModel->first(); 

        if ($this->request->getMethod() === 'POST') {
            $rules = ['name' => 'required|min_length[2]|max_length[255]'];

            if (! $this->validate($rules)) {
                $data['validation'] = $this->validator;
                $data['unit'] = $unit;
                $data['title'] = 'Manage Unit';
                return view('units/index', $data);
            }

            $data = ['name' => $this->request->getPost('name')];

            if ($unit) {
                $this->unitsModel->update($unit['id'], $data); 
            } else {
                $this->unitsModel->insert($data); 
            }

            session()->setFlashdata('success', 'Unit saved successfully.');
            return redirect()->to('/units');
        }

        $data['unit'] = $unit;
        $data['title'] = 'Manage Unit';
        return view('pages/units', $data);
    }
}
