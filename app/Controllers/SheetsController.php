<?php

namespace App\Controllers;

use App\Models\SheetsModel;
use App\Models\UnitsModel;
use App\Models\ColorTypeModel;
use App\Models\ColorsModel;
use CodeIgniter\Controller;

class SheetsController extends BaseController
{
    protected $sheetsModel;
    protected $unitsModel;
    protected $colorTypeModel;
    protected $colorsModel;

    public function __construct()
    {
        $this->sheetsModel = new SheetsModel();
        $this->unitsModel = new UnitsModel();
        $this->colorTypeModel = new ColorTypeModel();
        $this->colorsModel = new ColorsModel();
    }

    public function index()
    {
        $data = [
            'title'  => 'Sheets Material',
            'sheets' => $this->sheetsModel
                ->select('sheets.*, colors.name as color_name')
                ->join('colors', 'colors.id = sheets.color_id', 'left')
                ->findAll(),
        ];

        $unit = $this->unitsModel->first();
        $data['unit_name'] = $unit ? $unit['name'] : '';

        return view('material/sheets', $data);
    }

    public function create($slug = null)
    {
        $unit = $this->unitsModel->first();
        $data['unit_name'] = $unit ? $unit['name'] : '';

        $boardTypeModel = new \App\Models\BoardTypeModel();

        if ($slug) {
            $boardType = $boardTypeModel->where('slug', $slug)->first();

            if (!$boardType) {
                session()->setFlashdata('error', 'Invalid board type.');
                return redirect()->to('/board-types');
            }

            $data['board_type_id'] = $boardType['id'];
            $data['slug'] = $slug;
            $data['board_type_name'] = $boardType['name'];
            $data['title'] = 'Add New Sheet - ' . esc($boardType['name']);
        } else {
            $data['title'] = 'Add New Sheet';
        }

        $colorTypes = $this->colorTypeModel->findAll();

        $colors = [];
        foreach ($colorTypes as $colorType) {
            $colors[$colorType['id']] = $this->colorsModel->where('color_type_id', $colorType['id'])->findAll();
        }

        $data['colorTypes'] = $colorTypes;
        $data['colors'] = $colors;

        if ($this->request->getMethod() === 'POST') {
            $rules = [
                'name'          => 'required|min_length[3]|max_length[255]',
                'code'          => self::codeRule(),
                'length'        => 'required|decimal',
                'width'         => 'required|decimal',
                'height'        => ['label' => 'Thickness', 'rules' => 'required|decimal'],
                'has_grain'       => ['label' => 'Has grain', 'rules' => 'permit_empty|in_list[0,1]'],
            'grain_direction' => ['label' => 'Grain direction', 'rules' => 'permit_empty|in_list[length,width]'],
                'color_id'      => 'required|is_natural_no_zero',
                'selling_price' => 'required|decimal|greater_than[0]',
                'stock'         => 'required|is_natural',
                'discount'         => 'integer',
            ];

            if (!$this->validate($rules)) {
                return redirect()->back()->withInput()->with('validation', $this->validator);
            }

            $sheetData = [
                'name'          => $this->request->getPost('name'),
                'code'          => $this->postedCode(),
                'length'        => $this->request->getPost('length'),
                'width'         => $this->request->getPost('width'),
                'height'        => $this->request->getPost('height'),
                'grain_direction' => $this->postedGrainDirection(),
                'board_type_id' => $data['board_type_id'],
                'color_id'      => $this->request->getPost('color_id'),
                'selling_price' => $this->request->getPost('selling_price'),
                'stock'         => $this->request->getPost('stock'),
                'discount'         => $this->request->getPost('discount'),
            ];

            $saved = (new \App\Libraries\PriceHistory())->track('sheet', null, (int) session()->get('user_id'), fn () => $this->sheetsModel->insert($sheetData));
            if (!$saved) {
                session()->setFlashdata('error', 'Failed to create sheet.');
                return redirect()->back();
            }
            (new \App\Libraries\StockRoom())->logOpening('sheet', (int) $this->sheetsModel->getInsertID(), (float) $sheetData['stock'], (int) session()->get('user_id'));

            session()->setFlashdata('success', 'Sheet created successfully.');
            return redirect()->to('/board-types/' . $slug . '/boards');
        }

        return view('material/create_sheet', $data);
    }

   
    public function edit($slug)
{
    $sheet = $this->sheetsModel->where('slug', $slug)->first();

    if (!$sheet) {
        session()->setFlashdata('error', 'Sheet not found.');
        return redirect()->back();
    }

    $boardTypeModel = new \App\Models\BoardTypeModel();
    $boardType = $boardTypeModel->where('id', $sheet['board_type_id'])->first();

    if (!$boardType) {
        session()->setFlashdata('error', 'Board type not found.');
        return redirect()->to('/board-types');
    }

    $unit = $this->unitsModel->first();
    $unit_name = $unit ? $unit['name'] : '';

  
    $colorTypes = $this->colorTypeModel->findAll();
    $colors = [];
    foreach ($colorTypes as $colorType) {
        $colors[$colorType['id']] = $this->colorsModel->where('color_type_id', $colorType['id'])->findAll();
    }

    
    $selectedColor = null;
    $colorTypeId = null;
    foreach ($colors as $colorGroup) {
        foreach ($colorGroup as $color) {
            if ($color['id'] == $sheet['color_id']) {
                $selectedColor = $color;
                $colorTypeId = $selectedColor['color_type_id'];
                break 2; 
            }
        }
    }

    $data = [
        'title'           => 'Edit Sheet',
        'sheet'           => $sheet,
        'unit_name'       => $unit_name,
        'board_type_slug' => $boardType['slug'],
        'colorTypes'      => $colorTypes,
        'colors'          => $colors,
        'colorTypeId'     => $colorTypeId, 
    ];

    if ($this->request->getMethod() === 'POST') {
        $rules = [
            'name'          => 'required|min_length[3]|max_length[255]',
            'code'          => self::codeRule((int) $sheet['id']),
            'length'        => 'required|decimal',
            'width'         => 'required|decimal',
            'height'        => ['label' => 'Thickness', 'rules' => 'required|decimal'],
            'has_grain'       => ['label' => 'Has grain', 'rules' => 'permit_empty|in_list[0,1]'],
            'grain_direction' => ['label' => 'Grain direction', 'rules' => 'permit_empty|in_list[length,width]'],
            'color_id'      => 'required|is_natural_no_zero',
            'selling_price' => 'required|decimal|greater_than[0]',
            'discount'         => 'integer',
        ];

        if (!$this->validate($rules)) {
            $data['validation'] = $this->validator;
            return view('material/edit_sheet', $data);
        }

        $newName = $this->request->getPost('name');
        $newSlug = $this->sheetsModel->generateUniqueSlug($newName, $sheet['id']);

        
        $saved = (new \App\Libraries\PriceHistory())->track('sheet', (int) $sheet['id'], (int) session()->get('user_id'), fn () => $this->sheetsModel->update($sheet['id'], [
            'name'          => $newName,
            'slug'          => $newSlug,
            'code'          => $this->postedCode(),
            'length'        => $this->request->getPost('length'),
            'width'         => $this->request->getPost('width'),
            'height'        => $this->request->getPost('height'),
            'grain_direction' => $this->postedGrainDirection(),
            'color_id'      => $this->request->getPost('color_id'),
            'selling_price' => $this->request->getPost('selling_price'),
            'discount'         => $this->request->getPost('discount'),
        ]));
        if (!$saved) {
            return redirect()->to('/sheets/edit/' . $sheet['slug'])->with('error', 'Could not save the board. Nothing was changed; please try again.');
        }

        session()->setFlashdata('success', 'Sheet updated successfully.');
        return redirect()->to('/board-types/' . $boardType['slug'] . '/boards');
    }

    return view('material/edit_sheet', $data);
}


    public function delete($id)
    {
        $db = \Config\Database::connect();
        if ($db->table('projects')->where('sheet_id', $id)->countAllResults() > 0
            || $db->table('optimize_boards')->where('board_id', $id)->countAllResults() > 0) {
            session()->setFlashdata('error', 'This sheet is used by customer projects and cannot be deleted.');
            return redirect()->back();
        }

        $this->sheetsModel->delete($id);
        session()->setFlashdata('success', 'Sheet deleted successfully.');
        return redirect()->back();
    }

    /** Board code: optional (made from the name when empty), letters/digits, unique. */
    private static function codeRule(?int $id = null): array
    {
        return [
            'label'  => 'Code',
            'rules'  => 'permit_empty|alpha_numeric|max_length[10]|is_unique[sheets.code,id,' . ($id ?? 0) . ']',
            'errors' => ['is_unique' => 'Another board already uses this code.'],
        ];
    }

    private function postedCode(): string
    {
        return strtoupper(trim((string) $this->request->getPost('code')));
    }

    /** "Has grain" unticked = no grain; ticked = the chosen direction (along the length by default). */
    private function postedGrainDirection(): string
    {
        if ($this->request->getPost('has_grain') !== '1') {
            return \App\Models\SheetsModel::GRAIN_NONE;
        }

        return $this->request->getPost('grain_direction') === \App\Models\SheetsModel::GRAIN_WIDTH
            ? \App\Models\SheetsModel::GRAIN_WIDTH
            : \App\Models\SheetsModel::GRAIN_LENGTH;
    }
}
