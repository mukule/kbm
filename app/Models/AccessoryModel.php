<?php

namespace App\Models;

use CodeIgniter\Model;

/** Accessories sold besides boards and edging: hinges, handles, runners, ... */
class AccessoryModel extends Model
{
    use \App\Models\Traits\TrimsDecimalZeros;

    /** How an accessory is sold; quantities are whole numbers of these. */
    public const UNITS = ['piece', 'pair', 'set', 'pack', 'metre'];

    /** Suggested in the form; any other category can be typed. */
    public const CATEGORIES = ['Hinges', 'Handles', 'Knobs', 'Drawer runners', 'Locks', 'Screws', 'Shelf supports', 'Legs'];

    protected array $trimDecimalFields = ['discount'];
    protected $afterFind = ['trimDecimalZeros'];

    protected $table = 'accessories';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = ['name', 'category', 'unit', 'selling_price', 'discount', 'stock', 'active'];
}
