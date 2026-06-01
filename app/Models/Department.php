<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Backpack\CRUD\CrudTrait;

class Department extends Model
{
    use CrudTrait, Importable;

    /*
    |--------------------------------------------------------------------------
    | GLOBAL VARIABLES
    |--------------------------------------------------------------------------
    */

    protected $table = 'departments';
    protected $primaryKey = 'id';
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
            'company_id'      => $item['company_id'],
            'department_id'   => $item['department_id'],
            'division_id'     => $item['division_id'],
            'department_name' => $item['department_name'],
        ];
    }

    private static function getUniqueRowData($item)
    {
        return [
            'company_id'    => $item['company_id'],
            'department_id' => $item['department_id'],
        ];
    }

    public function getId()
    {
        return $this->department_id;
    }

    public function updateDepartment(int $id, array $departmentData)
    {
        return $this->findOrFail($id)->update([
            'department_name' => $departmentData['department_name'],
            'department_id' => $departmentData['department_id'],
            'ava_tax_code' => $departmentData['ava_tax_code'],
            'company_id' => $departmentData['company_id'],
            'division_id' => $departmentData['division_id'],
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
