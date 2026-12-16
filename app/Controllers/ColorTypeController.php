<?php

namespace App\Controllers;

use App\Models\ColorTypeModel;
use App\Models\SheetsModel;
use App\Models\UnitsModel;
use CodeIgniter\Controller;

class ColorTypeController extends BaseController
{
    protected $colorTypeModel;
    protected $sheetsModel;
    protected $unitsModel;

    public function __construct()
    {
        $this->colorTypeModel = new ColorTypeModel();
        $this->sheetsModel = new SheetsModel();
        $this->unitsModel = new UnitsModel();
    }

    public function index()
    {
        $unitsModel = new UnitsModel();
        $unit = $unitsModel->first();
        $data['unit_name'] = $unit ? $unit['name'] : '';

        $data = [
            'title'      => 'Color Types',
            'colorTypes' => $this->colorTypeModel->findAll(),
        ];

        return view('material/color_types', $data);
    }

    public function create()
    {
        $data['title'] = 'Create Color Type';

        if ($this->request->getMethod() === 'POST') {
            $rules = [
                'name'        => 'required|min_length[3]|max_length[255]',
                'description' => 'permit_empty|max_length[500]',
            ];

            if (!$this->validate($rules)) {
                return redirect()->back()->withInput()->with('validation', $this->validator);
            }

            $this->colorTypeModel->insert([
                'name'        => $this->request->getPost('name'),
                'slug'        => strtolower(url_title($this->request->getPost('name'), '-', true)),
                'description' => $this->request->getPost('description'),
            ]);

            session()->setFlashdata('success', 'Color Type created successfully.');
            return redirect()->to('/color-types');
        }

        return view('material/create_color_type', $data);
    }

    public function edit($slug)
    {
        $colorType = $this->colorTypeModel->where('slug', $slug)->first();

        if (!$colorType) {
            session()->setFlashdata('error', 'Color Type not found.');
            return redirect()->back();
        }

        $data = [
            'title' => 'Edit Color Type',
            'colorType' => $colorType,
        ];

        if ($this->request->getMethod() === 'POST') {
            $rules = [
                'name'        => 'required|min_length[3]|max_length[255]',
                'description' => 'permit_empty|max_length[500]',
            ];

            if (!$this->validate($rules)) {
                $data['validation'] = $this->validator;
                return view('material/edit_color_type', $data);
            }

            $this->colorTypeModel->update($colorType['id'], [
                'name'        => $this->request->getPost('name'),
                'slug'        => strtolower(url_title($this->request->getPost('name'), '-', true)),
                'description' => $this->request->getPost('description'),
            ]);

            session()->setFlashdata('success', 'Color Type updated successfully.');
            return redirect()->to('/color-types');
        }

        return view('material/edit_color_type', $data);
    }

    public function delete($id)
    {
        if (\Config\Database::connect()->table('colors')->where('color_type_id', $id)->countAllResults() > 0) {
            session()->setFlashdata('error', 'This color type still has colors and cannot be deleted.');
            return redirect()->to('/color-types');
        }

        $this->colorTypeModel->delete($id);
        session()->setFlashdata('success', 'Color Type deleted successfully.');
        return redirect()->to('/color-types');
    }

    public function colors($slug)
    {
        $colorType = $this->colorTypeModel->where('slug', $slug)->first();

        if (!$colorType) {
            session()->setFlashdata('error', 'Color Type not found.');
            return redirect()->to('/color-types');
        }

        $unitsModel = new UnitsModel();
        $unit = $unitsModel->first();
        $data['unit_name'] = $unit ? $unit['name'] : '';

        $sheets = $this->sheetsModel->where('board_type_id', $colorType['id'])->findAll();

        $data = [
            'title'      => esc($colorType['name']),
            'color'      => $colorType,
            'sheets'     => $sheets,
            'unit_name'  => $unit ? $unit['name'] : '',
        ];

        return view('material/colors', $data);
    }
}
