<?php

namespace App\Controllers;

use App\Models\ColorsModel;
use App\Models\ColorTypeModel;  // Assuming a ColorTypesModel exists
use CodeIgniter\Controller;

class ColorsController extends BaseController
{
    protected $colorsModel;

    public function __construct()
    {
        $this->colorsModel = new ColorsModel();
        $this->colorTypeModel = new ColorTypeModel(); // If needed for the color types
    }

    

    public function index($slug)
{
    $colorTypeModel = new \App\Models\ColorTypeModel();
    $colorType = $colorTypeModel->where('slug', $slug)->first();

   
    if (!$colorType) {
        session()->setFlashdata('error', 'Invalid color type.');
        return redirect()->back();
    }

   
    $colors = $this->colorsModel->where('color_type_id', $colorType['id'])->findAll();

   
    $data = [
        'title'      => 'Colors - ' . esc($colorType['name']),
        'colors'     => $colors,
        'colorType'  => $colorType 
    ];

    return view('material/colors', $data);
}



    public function create($slug = null)
    {
        $colorTypeModel = new \App\Models\ColorTypeModel();

        if ($slug) {
           
            $colorType = $colorTypeModel->where('slug', $slug)->first();

            if (!$colorType) {
                session()->setFlashdata('error', 'Invalid color type.');
                return redirect()->to('/color-types');
            }

            $data['color_type_id'] = $colorType['id'];
            $data['slug'] = $slug;
            $data['color_type_name'] = $colorType['name'];
            $data['title'] = 'Add New Color - ' . esc($colorType['name']);
            $data['colorType'] = $colorType;
        } else {
            $data['title'] = 'Add New Color';
        }

        if ($this->request->getMethod() === 'POST') {
            $rules = [
                'name'       => 'required|min_length[3]|max_length[255]',
                'color_code' => 'required|min_length[3]|max_length[7]', 
            ];

            if (!$this->validate($rules)) {
                return redirect()->back()->withInput()->with('validation', $this->validator);
            }

            $colorData = [
                'name'         => $this->request->getPost('name'),
                'color_code'   => $this->request->getPost('color_code'),
                'color_type_id'=> $data['color_type_id'],
            ];

            // Insert the new color
            if (!$this->colorsModel->insert($colorData)) {
                session()->setFlashdata('error', 'Failed to create color.');
                return redirect()->back();
            }

            session()->setFlashdata('success', 'Color created successfully.');
            return redirect()->to('/colors/' . $slug);
        }

        return view('material/create_color', $data);
    }

    public function edit($slug)
    {
        $color = $this->colorsModel->where('slug', $slug)->first();

        if (!$color) {
            session()->setFlashdata('error', 'Color not found.');
            return redirect()->back();
        }

        $colorTypeModel = new \App\Models\ColorTypeModel();
        $colorType = $colorTypeModel->where('id', $color['color_type_id'])->first();

        if (!$colorType) {
            session()->setFlashdata('error', 'Color type not found.');
            return redirect()->back();
        }

        $data = [
            'title'           => 'Edit Color',
            'color'           => $color,
            'colorType' => $colorType,
        ];

        if ($this->request->getMethod() === 'POST') {
            $rules = [
                'name'       => 'required|min_length[3]|max_length[255]',
                'color_code' => 'required|min_length[3]|max_length[7]',
            ];

            if (!$this->validate($rules)) {
                $data['validation'] = $this->validator;
                return view('material/edit_color', $data);
            }

            $newName = $this->request->getPost('name');
            $newSlug = $this->colorsModel->generateUniqueSlug($newName, $color['id']);

            $this->colorsModel->update($color['id'], [
                'name'       => $newName,
                'slug'       => $newSlug,
                'color_code' => $this->request->getPost('color_code'),
            ]);

            session()->setFlashdata('success', 'Color updated successfully.');
            return redirect()->to('/colors/' . $colorType['slug']);
        }

        return view('material/edit_color', $data);
    }

    public function delete($id)
    {
        if (\Config\Database::connect()->table('sheets')->where('color_id', $id)->countAllResults() > 0) {
            session()->setFlashdata('error', 'This color is used by sheets and cannot be deleted.');
            return redirect()->back();
        }

        $this->colorsModel->delete($id);
        session()->setFlashdata('success', 'Color deleted successfully.');
        return redirect()->back();
    }
}
