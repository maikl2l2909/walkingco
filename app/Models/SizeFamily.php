<?php

namespace App\Models;

use App\Traits\ProductMethods;
use Illuminate\Database\Eloquent\Model;
use Backpack\CRUD\CrudTrait;

class SizeFamily extends Model
{
    use CrudTrait, Importable, ProductMethods;

    /*
    |--------------------------------------------------------------------------
    | GLOBAL VARIABLES
    |--------------------------------------------------------------------------
    */

    protected $table = 'size_families';
    protected $primaryKey = 'id';
    // public $timestamps = false;
    // protected $guarded = ['id'];
//    protected $fillable = [];
    // protected $hidden = [];
    // protected $dates = [];
    protected static $unguarded = true;

    /*
    |--------------------------------------------------------------------------
    | FUNCTIONS
    |--------------------------------------------------------------------------
    */

    private static function getRowData($item)
    {
        return [
            'id'         => $item['id'],
            'company_id' => $item['company_id'],
            'name'       => $item['size_family_name'],
        ];
    }

    private static function getUniqueRowData($item)
    {
        return [
            'id'         => $item['id'],
            'company_id' => $item['company_id'],
            'name'       => $item['size_family_name'],
        ];
    }

    private static function prepareQuery($itemId)
    {
        return self::select('p.clsvenstyclr')
            ->join('sizes as s', 's.size_family_id', '=', 'size_families.id')
            ->join('products as p', function ($join) {
                $join->on('s.company_id', '=', 'p.company_id');
                $join->on('s.div_id', '=', 'p.division_id');
                $join->on('s.vendor_id', '=', 'p.vendor_id');
                $join->on('s.size_id', '=', 'p.size_id');
            })
            ->where('size_families.id', $itemId);
    }

    public function getEditedProductsAmount($id, $companyId)
    {
        return $this->select('size_families.id')->join('sizes', function ($join) {
                $join->on('size_families.id', '=', 'sizes.size_family_id');
            })
                ->join('products as p', function ($join) {
                    $join->on('p.company_id', '=', 'sizes.company_id');
                    $join->on('p.division_id', '=', 'sizes.div_id');
                    $join->on('p.vendor_id', '=', 'sizes.vendor_id');
                    $join->on('p.size_id', '=', 'sizes.size_id');
                })
                ->join('master_products as mp', function ($join) {
                    $join->on('p.company_id', '=', 'mp.company_id');
                    $join->on('p.clsvenstyclr', '=', 'mp.clsvenstyclr');
                })
                ->where([
                    ['size_families.company_id', $companyId],
                    ['size_families.id', $id],
                ])
                ->groupBy('mp.clsvenstyclr', 'mp.company_id')
                ->count();
    }

    public function updateSizeFamily($id, $name, $companyId)
    {
        return $this->findOrFail($id)->update([
            'name'       => $name,
            'company_id' => $companyId,
        ]);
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
