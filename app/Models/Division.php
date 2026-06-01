<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Backpack\CRUD\CrudTrait;

class Division extends Model
{
    use CrudTrait, Importable;

    /*
    |--------------------------------------------------------------------------
    | GLOBAL VARIABLES
    |--------------------------------------------------------------------------
    */

    protected $table = 'divisions';
    protected $primaryKey = 'id';
//    public $timestamps = false;
//    protected $guarded = [];
    //protected $fillable = [];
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
            'company_id'    => $item['company_id'],
            'division_id'   => $item['division_id'],
            'division_name' => $item['division_name'],
        ];
    }

    private static function getUniqueRowData($item)
    {
        return [
            'company_id'  => $item['company_id'],
            'division_id' => $item['division_id'],
        ];
    }

    public function getId()
    {
        return $this->division_id;
    }

    public function updateDivision(int $id, array $divisionData)
    {
        return $this->findOrFail($id)->update([
            'division_name' => $divisionData['division_name'],
            'division_id' => $divisionData['division_id'],
            'company_name' => $divisionData['company_name']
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
