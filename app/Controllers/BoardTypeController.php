<?php

namespace App\Controllers;

use App\Models\BoardTypeModel;
use App\Models\SheetsModel;
use App\Models\UnitsModel;
use App\Models\ColorTypeModel;
use App\Models\ColorsModel;
use CodeIgniter\Controller;

class BoardTypeController extends BaseController
{
    protected $boardTypeModel;
    protected $sheetsModel;
    protected $unitsModel;
    protected $colorTypeModel;
    protected $colorsModel;

    public function __construct()
    {
        $this->boardTypeModel = new BoardTypeModel();
        $this->sheetsModel = new SheetsModel();
        $this->unitsModel = new UnitsModel();
        $this->colorTypeModel = new ColorTypeModel();
        $this->colorsModel = new ColorsModel();
    }

    public function index()
{
    
    $unitsModel = new \App\Models\UnitsModel();
    $unit = $unitsModel->first();
    $data['unit_name'] = $unit ? $unit['name'] : '';

    
    $boardTypes = $this->boardTypeModel->findAll();

   
    $sheets = $this->sheetsModel
                    ->select('sheets.*, colors.name as color_name, color_types.name as color_type_name, board_types.name as board_type_name')
                    ->join('colors', 'colors.id = sheets.color_id', 'left')
                    ->join('color_types', 'color_types.id = colors.color_type_id', 'left')
                    ->join('board_types', 'board_types.id = sheets.board_type_id', 'left')
                    ->findAll();

  
    $data = [
        'title' => 'Board Types',
        'boardTypes' => $boardTypes,
        'sheets' => $sheets,  
        'unit_name' => $data['unit_name']  
    ];

    return view('material/board_types', $data);
}


    public function create()
    {
        $data['title'] = 'Create Board Type';

        if ($this->request->getMethod() === 'POST') {
            $rules = [
                'name'        => 'required|min_length[3]|max_length[255]',
                'description' => 'permit_empty|max_length[500]',
            ];

            if (!$this->validate($rules)) {
                return redirect()->back()->withInput()->with('validation', $this->validator);
            }

            $this->boardTypeModel->insert([
                'name'        => $this->request->getPost('name'),
                'slug'        => strtolower(url_title($this->request->getPost('name'), '-', true)),
                'description' => $this->request->getPost('description'),
            ]);

            session()->setFlashdata('success', 'Board Type created successfully.');
            return redirect()->to('/board-types');
        }

        return view('material/create_board_type', $data);
    }

    public function edit($slug)
    {
        $boardType = $this->boardTypeModel->where('slug', $slug)->first();

        if (!$boardType) {
            session()->setFlashdata('error', 'Board Type not found.');
            return redirect()->back();
        }

        $data = [
            'title' => 'Edit Board Type',
            'board' => $boardType,
        ];

        if ($this->request->getMethod() === 'POST') {
            $rules = [
                'name'        => 'required|min_length[3]|max_length[255]',
                'description' => 'permit_empty|max_length[500]',
            ];

            if (!$this->validate($rules)) {
                $data['validation'] = $this->validator;
                return view('material/edit_board_type', $data);
            }

            $this->boardTypeModel->update($boardType['id'], [
                'name'        => $this->request->getPost('name'),
                'slug'        => strtolower(url_title($this->request->getPost('name'), '-', true)),
                'description' => $this->request->getPost('description'),
            ]);

            session()->setFlashdata('success', 'Board Type updated successfully.');
            return redirect()->to('/board-types');
        }

        return view('material/edit_board_type', $data);
    }

    public function delete($id)
    {
        $db = \Config\Database::connect();
        if ($db->table('sheets')->where('board_type_id', $id)->countAllResults() > 0
            || $db->table('projects')->where('board_type_id', $id)->countAllResults() > 0) {
            session()->setFlashdata('error', 'This board type still has sheets or projects and cannot be deleted.');
            return redirect()->to('/board-types');
        }

        $this->boardTypeModel->delete($id);
        session()->setFlashdata('success', 'Board Type deleted successfully.');
        return redirect()->to('/board-types');
    }



    public function boards($slug)
{
    $boardType = $this->boardTypeModel->where('slug', $slug)->first();

    if (!$boardType) {
        session()->setFlashdata('error', 'Board Type not found.');
        return redirect()->to('/board-types');
    }

    $unitsModel = new \App\Models\UnitsModel();
    $unit = $unitsModel->first();
    $data['unit_name'] = $unit ? $unit['name'] : '';

    $sheets = $this->sheetsModel->where('board_type_id', $boardType['id'])->findAll();

    
    $colors = [];
    $colorTypes = [];
    $colorRecords = $this->colorsModel->findAll();
    foreach ($colorRecords as $color) {
        $colors[$color['id']] = $color['name'];
        
      
        $colorType = $this->colorTypeModel->find($color['color_type_id']);
        $colorTypes[$color['id']] = $colorType ? $colorType['name'] : 'N/A'; 
    }

    
    foreach ($sheets as &$sheet) {
        $colorName = isset($colors[$sheet['color_id']]) ? $colors[$sheet['color_id']] : 'N/A';
        $colorTypeName = isset($colorTypes[$sheet['color_id']]) ? $colorTypes[$sheet['color_id']] : 'N/A';
        $sheet['color_name'] = $colorName . ' (' . $colorTypeName . ')';
    }

    $data = [
        'title'      => esc($boardType['name']),
        'board'      => $boardType,
        'sheets'     => $sheets,
        'unit_name'  => $unit ? $unit['name'] : '',
    ];

    return view('material/sheets', $data);
}


}
