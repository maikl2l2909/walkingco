<?php

namespace App\Models;

use App\Traits\ProductMethods;
use Illuminate\Database\Eloquent\Model;
use Backpack\CRUD\CrudTrait;

class Size extends Model
{
    use CrudTrait, Importable, ProductMethods;

    /*
    |--------------------------------------------------------------------------
    | GLOBAL VARIABLES
    |--------------------------------------------------------------------------
    */

    protected $table = 'sizes';
    protected $primaryKey = 'id';
//    public $timestamps = false;
    // protected $guarded = ['id'];
//    protected $fillable = [];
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
            'company_id'         => $item['company_id'],
            'div_id'             => $item['div_id'],
            'vendor_id'          => $item['vendor_id'],
            'size_id'            => $item['size_id'],
            'size_friendly_name' => utf8_encode($item['size_friendly_name']),
            'size_width'         => $item['size_width'],
        ];
    }

    private static function getUniqueRowData($item)
    {
        return [
            'company_id' => $item['company_id'],
            'div_id'     => $item['div_id'],
            'vendor_id'  => $item['vendor_id'],
            'size_id'    => $item['size_id'],
        ];
    }

    public function getId()
    {
        return $this->size_id;
    }

    private static function getSizeByProductId($productId)
    {
        return self::from('sizes as s')
            ->select('s.*')
            ->join('products as p', function ($join) {
                $join->on('s.size_id', '=', 'p.size_id');
                $join->on('s.vendor_id', '=', 'p.vendor_id');
                $join->on('s.company_id', '=', 'p.company_id');
                $join->on('s.div_id', '=', 'p.division_id');
            })
            ->where('p.company_id', '01')// todo delete hardcode company_id
            ->where('p.id', $productId)
            ->first();
    }

    public static function updateSize($data)
    {
        $size = self::getSizeByProductId($data['variantId']);
        $size->size_friendly_name = $data['size'];
        $size->size_width = $data['width'];
        $size->save();
    }

    public function updateSizeProperty(int $id, array $sizeData)
    {
        return $this->findOrFail($id)->update([
            'size_friendly_name' => $sizeData['size_friendly_name'],
            'size_width' => $sizeData['size_width'],
            'company_id' => $sizeData[ 'company_id'],
            'div_id' => $sizeData[ 'div_id'],
            'vendor_id' => $sizeData[ 'vendor_id'],
            'size_id' => $sizeData[ 'size_id'],
            'size_family_id' => $sizeData[ 'size_family_id'],
        ]);
    }

    public static function deleteByVariantId($variantId)
    {
        return self::getSizeByProductId($variantId)->delete();
    }

    public static function prepareQuery($itemId)
    {
        return self::select('p.clsvenstyclr')
            ->join('products as p', function ($join) {
                $join->on('p.company_id', '=', 'sizes.company_id');
                $join->on('p.division_id', '=', 'sizes.div_id');
                $join->on('p.vendor_id', '=', 'sizes.vendor_id');
                $join->on('p.size_id', '=', 'sizes.size_id');
            })
            ->where('sizes.id', $itemId);
    }

    public function getEditedProductsAmount(array $sizeData)
    {
        return $this->join('products as p', function ($join) {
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
                ['sizes.company_id', $sizeData['company_id']],
                ['sizes.div_id', $sizeData['div_id']],
                ['sizes.vendor_id', $sizeData['vendor_id']],
                ['sizes.size_id', $sizeData['size_id']]
            ])
            ->get()
            ->groupBy('clsvenstyclr', 'company_id')
            ->count();
    }

    /**
     * @param string $size
     * @param string $gender
     * @return string
     */
    public static function getSizeTypeByGender(string $size, string $gender): string
    {
        $sizeNumber = floatval($size);
        $condition = $sizeNumber <= 20 && !(strlen($size) < 5 && $sizeNumber >= 16 && $sizeNumber <= 20 && $gender === 'kids');
        return $condition ? 'US' : 'EU';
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
