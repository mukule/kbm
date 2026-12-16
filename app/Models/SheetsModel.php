<?php

namespace App\Models;

use CodeIgniter\Model;

class SheetsModel extends Model
{
    /** Grain direction of a board's decor (sheets.grain_direction). */
    public const GRAIN_NONE   = 'none';   // plain decor: pieces may be rotated
    public const GRAIN_LENGTH = 'length'; // grain runs along the board's length
    public const GRAIN_WIDTH  = 'width';  // grain runs across the board

    public const GRAIN_LABELS = [
        self::GRAIN_NONE   => 'No grain',
        self::GRAIN_LENGTH => 'Along the length',
        self::GRAIN_WIDTH  => 'Along the width',
    ];

    use \App\Models\Traits\TrimsDecimalZeros;

    protected array $trimDecimalFields = ['width', 'length', 'discount'];
    protected $afterFind = ['trimDecimalZeros'];

    protected $table = 'sheets';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;

    protected $returnType = 'array';
    protected $useSoftDeletes = false;

    protected $allowedFields = [
        'name', 'code', 'board_type_id', 'slug', 'length', 'width', 'height', 'grain', 'grain_direction',
        'color_id', 'stock', 'cutting_cost', 'buying_price', 'selling_price', 'discount'
    ];

    protected $useTimestamps = true;
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';

    protected $beforeInsert = ['beforeInsert'];
    protected $beforeUpdate = ['beforeUpdate'];

    protected function beforeInsert(array $data)
    {
        return $this->setSlug($this->syncGrainFlag($this->setCode($data, true)));
    }

    protected function beforeUpdate(array $data)
    {
        if (!isset($data['id']) && isset($data['data']['id'])) {
            $data['id'] = $data['data']['id']; 
        }
        return $this->setSlug($this->syncGrainFlag($this->setCode($data, false)));
    }

    /**
     * Board code (shown on cutting lists as CODE-REF). Upper-cased; when left empty
     * (or on a new board without one) a free code is made from the board's name.
     */
    private function setCode(array $data, bool $insert): array
    {
        if (!$insert && !array_key_exists('code', $data['data'])) {
            return $data;
        }
        $code = strtoupper(trim((string) ($data['data']['code'] ?? '')));
        if ($code === '') {
            $id = $data['id'] ?? null;
            $id = is_array($id) ? ($id[0] ?? null) : $id;
            $name = $data['data']['name'] ?? ($id ? ($this->builder()->select('name')->where('id', $id)->get()->getRowArray()['name'] ?? '') : '');
            $taken = $this->builder()->select('code')->where('code IS NOT NULL');
            if ($id) {
                $taken->where('id !=', $id);
            }
            $code = self::freeCode(self::suggestCode((string) $name), array_column($taken->get()->getResultArray(), 'code'));
        }
        $data['data']['code'] = $code;

        return $data;
    }

    /**
     * A short code from a board name: initials of the words, completed with letters
     * of the last word to four characters. WHITE TIMSALES -> WTIM, DUNBLANE GREY -> DGRE,
     * WHITE PLY 3MM -> WP3M, Harvard Cherry particle boards -> HCPB, MDF -> MDF.
     */
    public static function suggestCode(string $name): string
    {
        $words = array_values(array_filter(preg_split('/[^A-Za-z0-9]+/', strtoupper($name))));
        if (!$words) {
            return 'BRD';
        }
        if (count($words) === 1) {
            return substr($words[0], 0, 4);
        }
        if (count($words) >= 4) {
            return implode('', array_map(fn ($w) => $w[0], array_slice($words, 0, 4)));
        }
        $last = array_pop($words);
        $prefix = implode('', array_map(fn ($w) => $w[0], $words));

        return $prefix . substr($last, 0, max(1, 4 - strlen($prefix)));
    }

    /** $base, or $base with a number (WTIM2, WTIM3...) when it is already taken. Max 10 characters. */
    public static function freeCode(string $base, array $taken): string
    {
        $taken = array_map('strtoupper', $taken);
        $base = substr(strtoupper($base), 0, 10);
        for ($code = $base, $n = 2; in_array($code, $taken, true); $n++) {
            $code = substr($base, 0, 10 - strlen((string) $n)) . $n;
        }

        return $code;
    }

    /** Keeps the legacy yes/no `grain` column in step with grain_direction. */
    private function syncGrainFlag(array $data): array
    {
        if (isset($data['data']['grain_direction'])) {
            $data['data']['grain'] = $data['data']['grain_direction'] === self::GRAIN_NONE ? 0 : 1;
        }
        return $data;
    }

    /** A sheet row's grain direction (falls back to the old flag for rows read without the column). */
    public static function grainDirection(array $sheet): string
    {
        $dir = $sheet['grain_direction'] ?? null;
        if (isset(self::GRAIN_LABELS[$dir])) {
            return $dir;
        }
        return !empty($sheet['grain']) ? self::GRAIN_LENGTH : self::GRAIN_NONE;
    }

    /**
     * How a piece may sit on a board. The piece's LENGTH is the side that runs
     * along the grain (industry convention), so:
     *   none   - either way round,
     *   length - piece length along the board length only ("normal"),
     *   width  - piece length across the board only ("turned").
     *
     * @return array{normal: bool, turned: bool}
     */
    public static function allowedOrientations(string $grainDirection): array
    {
        return [
            'normal' => $grainDirection !== self::GRAIN_WIDTH,
            'turned' => $grainDirection !== self::GRAIN_LENGTH,
        ];
    }

    private function setSlug(array $data)
    {
        if (!empty($data['data']['name'])) {
            // On update CI passes the row id(s) in $data['id']: exclude the row itself,
            // otherwise every save renamed the slug (name-1, ...).
            $id = $data['data']['id'] ?? (is_array($data['id'] ?? null) ? ($data['id'][0] ?? null) : ($data['id'] ?? null));
            $data['data']['slug'] = $this->generateUniqueSlug($data['data']['name'], $id);
        }
        return $data;
    }

    public function generateUniqueSlug($name, $id = null)
    {
        $slug = strtolower(url_title($name, '-', true));
        $originalSlug = $slug;
        $count = 1;

        while ($this->slugExists($slug, $id)) {
            $slug = $originalSlug . '-' . $count;
            $count++;
        }

        return $slug;
    }

    private function slugExists($slug, $id = null)
    {
        $query = $this->where('slug', $slug);

        if ($id !== null) {
            $query->where('id !=', $id);
        }

        return $query->countAllResults() > 0;
    }

    
    public function getDiscountedPrice($sheet)
    {
        if (!isset($sheet['selling_price']) || !isset($sheet['discount'])) {
            return null; 
        }

        $discount = (float) $sheet['discount']; 
        $sellingPrice = (float) $sheet['selling_price'];

        if ($discount > 0) {
            $discountAmount = ($sellingPrice * $discount) / 100;
            return $sellingPrice - $discountAmount;
        }

        return $sellingPrice; 
    }

    public function getSheetsByBoardType($boardTypeId)
{
    return $this->where('board_type_id', $boardTypeId)->findAll();
}

public function getBoardNameById($boardId)
{
    $sheet = $this->find($boardId); 
    return $sheet ? $sheet['name'] : null; 
}


public function getBoardLengthById($boardId)
{
    $sheet = $this->find($boardId); 
    return $sheet ? $sheet['length'] : null; 
}


public function getBoardWidthById($boardId)
{
    $sheet = $this->find($boardId); 
    return $sheet ? $sheet['width'] : null; 
}



public function getBoardName($sheetId)
{
    $result = $this->select('
            sheets.name AS sheet_name,
            sheets.length,
            sheets.width,
            sheets.height,
            board_types.name AS board_type_name,
            colors.name AS color_name,
            color_types.name AS color_type_name
        ')
        ->join('board_types', 'board_types.id = sheets.board_type_id', 'left')
        ->join('colors', 'colors.id = sheets.color_id', 'left')
        ->join('color_types', 'color_types.id = colors.color_type_id', 'left')
        ->where('sheets.id', $sheetId)
        ->first();

    if (!$result) {
        return null;
    }

    $height = (int) $result['height'];

    return "{$height} {$result['sheet_name']} - {$result['board_type_name']} - {$result['color_type_name']} {$result['color_name']}";
}



public function isInStock($sheetId)
{
    $sheet = $this->find($sheetId);
    return $sheet && $sheet['stock'] > 0;
}


public function getBoardType($sheetId)
{
    return $this->select('board_types.*')
        ->join('board_types', 'board_types.id = sheets.board_type_id')
        ->where('sheets.id', $sheetId)
        ->first();
}

public function getBoardTypes()
{
    return $this->db->table('board_types') 
        ->select('id, name')
        ->orderBy('name', 'ASC')
        ->get()
        ->getResultArray();
}


}
