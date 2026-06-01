<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Backpack\CRUD\CrudTrait;

class Color extends Model
{
    use CrudTrait, Importable;

    /*
    |--------------------------------------------------------------------------
    | GLOBAL VARIABLES
    |--------------------------------------------------------------------------
    */

    protected $table = 'colors';
    // protected $primaryKey = 'id';
//    public $timestamps = false;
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
            'company_id'   => $item['company_id'],
            'clsvenstyclr' => $item['clsvenstyclr'],
            'color_name'   => utf8_encode($item['color_name']),
        ];
    }

    private static function getUniqueRowData($item)
    {
        return [
            'company_id'   => $item['company_id'],
            'clsvenstyclr' => $item['clsvenstyclr'],
        ];
    }

    public function updateColor(int $id, array $colorData)
    {
        return $this->findOrFail($id)->update([
            'clsvenstyclr' => $colorData['clsvenstyclr'],
            'color_name' => $colorData['color_name'],
            'company_id' => $colorData['company_id']
        ]);
    }

    public function getId()
    {
        return $this->clsvenstyclr;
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
