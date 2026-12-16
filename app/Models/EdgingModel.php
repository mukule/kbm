<?php

namespace App\Models;

use CodeIgniter\Model;

class EdgingModel extends Model
{
    use \App\Models\Traits\TrimsDecimalZeros;

    protected array $trimDecimalFields = ['discount'];
    protected $afterFind = ['trimDecimalZeros'];

    protected $table = 'edging';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;

    protected $returnType = 'array';
    protected $useSoftDeletes = false;

    protected $allowedFields = ['name', 'slug', 'optimize_thickness', 'display_thickness', 'rate', 'discount', 'stock'];

    protected $useTimestamps = true;
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';

    protected $beforeInsert = ['beforeInsert'];
    protected $beforeUpdate = ['beforeUpdate'];

    protected function beforeInsert(array $data)
    {
        return $this->setSlug($data);
    }

    protected function beforeUpdate(array $data)
    {
        return $this->setSlug($data);
    }

    private function setSlug(array $data)
    {
        if (!empty($data['data']['name'])) {
            
            $slug = $this->generateSlug($data['data']['name']);
           
            $id = $data['data']['id'] ?? (is_array($data['id'] ?? null) ? ($data['id'][0] ?? null) : ($data['id'] ?? null)); // exclude the row being updated
            $data['data']['slug'] = $this->makeUniqueSlug($slug, $id);
        }
        return $data;
    }

    private function generateSlug($name)
    {
        return strtolower(url_title($name, '-', true));
    }

    private function makeUniqueSlug($slug, $id = null)
    {
       
        $originalSlug = $slug;
        $i = 1;
        while ($this->where('slug', $slug)->where('id !=', $id ?? 0)->countAllResults() > 0) {
            
            $slug = $originalSlug . '-' . $i;
            $i++;
        }
        return $slug;
    }


    public function getDiscountedRate($id)
{
    $edging = $this->find($id);
    
    if (!$edging) {
        return null; 
    }

    $rate = $edging['rate'];
    $discount = $edging['discount'];

   
    $discountedRate = $rate - ($rate * ($discount / 100));

    return round($discountedRate, 2); 
}

public function getEdgingNameById($id)
{
    $edging = $this->select('name')->find($id);
    
    return $edging ? $edging['name'] : null;
}


}
