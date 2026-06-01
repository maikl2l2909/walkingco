<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Backpack\CRUD\CrudTrait;

class ProductClass extends Model
{
    use CrudTrait, Importable;

    /*
    |--------------------------------------------------------------------------
    | GLOBAL VARIABLES
    |--------------------------------------------------------------------------
    */

    protected $table = 'classes';
    protected $primaryKey = 'id';
//    public $timestamps = false;
    // protected $guarded = ['id'];
    protected $fillable = [];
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
            'division_id'   => $item['division_id'],
            'department_id' => $item['department_id'],
            'class_id'      => $item['class_id'],
            'class_name'    => $item['class_name'],
            'company_id'    => $item['company_id'],
            'gender'        => $item['gender'],
            'category_name'    => $item['category_name'],
        ];
    }

    private static function getUniqueRowData($item)
    {
        return [
            'company_id' => $item['company_id'],
            'class_id'   => $item['class_id'],
        ];
    }

    public function getId()
    {
        return $this->class_id;
    }

    public function updateProductClass(int $id, array $prodClassData)
    {
        return $this->findOrFail($id)->update([
            'class_name' => $prodClassData['class_name'],
            'class_id' => $prodClassData['class_id'],
            'gender' => $prodClassData['gender'],
            'category_name' => $prodClassData['category_name'],
            'division_id' => $prodClassData['division_id'],
            'department_id' => $prodClassData['department_id'],
            'company_id' => $prodClassData['company_id'],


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
