<?php

namespace App\Controllers;

use App\Models\EdgingModel;
use App\Models\UnitsModel;
use CodeIgniter\Controller;

class EdgingController extends BaseController
{
    protected $edgingModel;

    public function __construct()
    {
        $this->edgingModel = new EdgingModel();
        $this->unitsModel = new UnitsModel();
    }

    public function index()
    {
        $data = [
            'title'   => 'Edging Materials',
            'edgings' => $this->edgingModel->findAll()
        ];

        $unitsModel = new \App\Models\UnitsModel();
        $unit = $unitsModel->first();
        $data['unit_name'] = $unit ? $unit['name'] : '';

        return view('material/edging', $data);
    }

   
    public function create()
{
    $data['title'] = 'Create Edging';

    
    $unit = $this->unitsModel->first();
    $data['unit_name'] = $unit ? $unit['name'] : '';

    if ($this->request->getMethod() === 'POST') {
        // Add rate to validation rules
        $rules = [
            'name'                => 'required|min_length[3]|max_length[255]',
            'optimize_thickness'  => 'required|decimal',
            'display_thickness'   => 'required|decimal',
            'rate'                => 'required|decimal', // Add rate validation
            'stock'               => 'permit_empty|decimal|greater_than_equal_to[0]', // metres in stock
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('validation', $this->validator);
        }

        // Insert new edging record with rate
        $saved = (new \App\Libraries\PriceHistory())->track('edging', null, (int) session()->get('user_id'), fn () => $this->edgingModel->insert([
            'name'               => $this->request->getPost('name'),
            'optimize_thickness' => $this->request->getPost('optimize_thickness'),
            'display_thickness'  => $this->request->getPost('display_thickness'),
            'rate'               => $this->request->getPost('rate'), // Insert rate
            'stock'              => (float) $this->request->getPost('stock'),
        ]));
        if (!$saved) {
            return redirect()->back()->withInput()->with('error', 'Could not save the edging. Please try again.');
        }

        (new \App\Libraries\StockRoom())->logOpening('edging', (int) $this->edgingModel->getInsertID(), round((float) $this->request->getPost('stock'), 2), (int) session()->get('user_id'));

        session()->setFlashdata('success', 'Edging created successfully.');
        return redirect()->to('/edging');
    }

    return view('material/create_edging', $data);
}


public function edit($slug)
{
    $edging = $this->edgingModel->where('slug', $slug)->first();

    if (!$edging) {
        session()->setFlashdata('error', 'Edging not found.');
        return redirect()->back();
    }

    // Fetch unit name (no change needed here)
    $unit = $this->unitsModel->first();
    $unit_name = $unit ? $unit['name'] : '';

    $data = [
        'title'     => 'Edit Edging',
        'edging'    => $edging,
        'unit_name' => $unit_name,
    ];

    if ($this->request->getMethod() === 'POST') {
        // Add rate to validation rules
        $rules = [
            'name'                => 'required|min_length[3]|max_length[255]',
            'optimize_thickness'  => 'required|decimal',
            'display_thickness'   => 'required|decimal',
            'rate'                => 'required|decimal', // Add rate validation
        ];

        if (!$this->validate($rules)) {
            $data['validation'] = $this->validator;
            return view('material/edit_edging', $data);
        }

        // Update edging record with rate
        $saved = (new \App\Libraries\PriceHistory())->track('edging', (int) $edging['id'], (int) session()->get('user_id'), fn () => $this->edgingModel->update($edging['id'], [
            'name'               => $this->request->getPost('name'),
            'optimize_thickness' => $this->request->getPost('optimize_thickness'),
            'display_thickness'  => $this->request->getPost('display_thickness'),
            'rate'               => $this->request->getPost('rate'), // Update rate
        ]));
        if (!$saved) {
            return redirect()->to('/edging/edit/' . $edging['slug'])->with('error', 'Could not save the edging. Nothing was changed; please try again.');
        }

        session()->setFlashdata('success', 'Edging updated successfully.');
        return redirect()->to('/edging');
    }

    return view('material/edit_edging', $data);
}


    public function delete($id)
    {
        $db   = \Config\Database::connect();
        $id   = (int) $id;
        $used = $db->table('optimizations')->where('edging_id', $id)->countAllResults() > 0
            || $db->table('projects')->where('edging_length1', $id)->orWhere('edging_length2', $id)
                ->orWhere('edging_width1', $id)->orWhere('edging_width2', $id)->countAllResults() > 0;
        if ($used) {
            session()->setFlashdata('error', 'This edging is used by customer projects and cannot be deleted.');
            return redirect()->to('/edging');
        }

        $this->edgingModel->delete($id);
        session()->setFlashdata('success', 'Edging deleted successfully.');
        return redirect()->to('/edging');
    }
}
