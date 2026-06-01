<?php

namespace App\Models;

use App\Traits\ProductMethods;
use Illuminate\Database\Eloquent\Model;
use Backpack\CRUD\CrudTrait;

class ColorFamily extends Model
{
    use CrudTrait, Importable, ProductMethods;

    /*
    |--------------------------------------------------------------------------
    | GLOBAL VARIABLES
    |--------------------------------------------------------------------------
    */

    protected $table = 'color_families';
    protected $primaryKey = 'id';
    // public $timestamps = false;
    // protected $guarded = ['id'];
    // protected $fillable = [];
    // protected $hidden = [];
    // protected $dates = [];
    protected static $unguarded = true;
    const CREATED_AT = null;

    /*
    |--------------------------------------------------------------------------
    | FUNCTIONS
    |--------------------------------------------------------------------------
    */

    private static function getRowData($item)
    {
        return [
            'color_name'        => utf8_encode($item['color_name']),
            'color_family_name' => $item['color_family_name'],
            'company_id'        => $item['company_id'],
        ];
    }

    private static function getUniqueRowData($item)
    {
        return [
            'company_id' => $item['company_id'],
            'color_name' => $item['color_name'],
        ];
    }

    public function getId()
    {
        return $this->id;
    }

    private static function prepareQuery($itemId)
    {
        return self::select('c.clsvenstyclr')
            ->join('colors as c', function ($join) {
                $join->on('c.company_id', '=', 'color_families.company_id');
                $join->on('c.color_name', '=', 'color_families.color_name');
            })
            ->where('color_families.id', $itemId);
    }

    public function updateColorFamily(array $cfData) {
        return $this->findOrFail($cfData['id'])->update([
            'color_name'       => $cfData['color_name'],
            'company_id' => $cfData['company_id'],
            'color_family_name' => $cfData['color_family_name']
        ]);
    }

    public function getEditedProductsAmount($itemId, $companyId, $colorName) {
        return
            $this->select('color_families.id')->join('colors as c', function ($join) {
            $join->on('c.company_id', '=', 'color_families.company_id');
            $join->on('c.color_name', '=', 'color_families.color_name');
        })->join('master_products as mp', function ($join) {
            $join->on('mp.company_id', '=', 'c.company_id');
            $join->on('mp.ip_clsvenstyclr', '=', 'c.clsvenstyclr');
        })->where([
            ['color_families.company_id', $companyId],
            ['color_families.id', $itemId],
            ['color_families.color_name', $colorName]
        ])
            ->groupBy('mp.clsvenstyclr', 'mp.company_id')
            ->count();
    }

    /*
    |--------------------------------------------------------------------------
    | RELATIONS
    |--------------------------------------------------------------------------
    */

    /*
    |--------------------------------------------------------------------------
    | SCOPES
    |--------------------------------------------------------------------------
    */

    /*
    |--------------------------------------------------------------------------
    | ACCESORS
    |--------------------------------------------------------------------------
    */

    /*
    |--------------------------------------------------------------------------
    | MUTATORS
    |--------------------------------------------------------------------------
    */
}
