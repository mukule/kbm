<?php

namespace App\Models;

use CodeIgniter\Model;

class ColorsModel extends Model
{
    protected $table = 'colors';  // Table name
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;

    protected $returnType = 'array';
    protected $useSoftDeletes = false;

    protected $allowedFields = ['name', 'color_code', 'slug', 'color_type_id'];  // Added color_type_id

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
        if (!isset($data['id']) && isset($data['data']['id'])) {
            $data['id'] = $data['data']['id']; // Ensure ID exists for update
        }
        return $this->setSlug($data);
    }

    private function setSlug(array $data)
    {
        if (!empty($data['data']['name'])) {
            $id = $data['data']['id'] ?? (is_array($data['id'] ?? null) ? ($data['id'][0] ?? null) : ($data['id'] ?? null)); // exclude the row being updated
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
}
