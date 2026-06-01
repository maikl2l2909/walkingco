<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Backpack\CRUD\CrudTrait;
use Illuminate\Support\Facades\DB;

class InventoryLocation extends Model
{
    use CrudTrait;

    /*
    |--------------------------------------------------------------------------
    | GLOBAL VARIABLES
    |--------------------------------------------------------------------------
    */

    protected $table = 'inventory_locations';
    // protected $primaryKey = 'id';
    // public $timestamps = false;
    // protected $guarded = ['id'];
    protected $fillable = [];
    // protected $hidden = [];
    // protected $dates = [];

    /**
     * @param $path
     */
    public static function refreshData($path)
    {
        $eol = PHP_EOL;
        $pdo = DB::connection()->getPdo();
        $pdo->exec("DROP TABLE IF EXISTS `inventory_locations_latest`");
        $pdo->exec("CREATE TABLE `inventory_locations_latest` LIKE `inventory_locations` ");
        $pdo->exec("LOAD DATA LOCAL INFILE '{$path}' INTO TABLE inventory_locations_latest  FIELDS TERMINATED BY ',' OPTIONALLY ENCLOSED BY '\"' LINES TERMINATED BY '{$eol}' IGNORE 1 LINES (@col1,@col2,@col3,@col4,@col5,@col6) set company_id = '01', sku = @col2, location = @col4, qty = @col5;");
        $pdo->exec("UPDATE `inventory_locations` iq INNER JOIN `inventory_locations_latest` iql on iq.sku = iql.sku and iq.location = iql.location and iq.company_id = iql.company_id SET iq.qty = iql.qty, iq.updated_at = NOW() WHERE iq.qty != iql.qty");
        $pdo->exec("INSERT INTO inventory_locations (company_id, sku, location, qty) SELECT iql.company_id, iql.sku, iql.location, iql.qty FROM inventory_locations_latest iql LEFT JOIN inventory_locations iq ON iq.sku = iql.sku and iq.location = iql.location and iq.company_id = iql.company_id WHERE iq.id IS NULL;");
        $pdo->exec("DELETE iq FROM inventory_locations iq LEFT JOIN inventory_locations_latest iql ON iq.sku = iql.sku and iq.location = iql.location and iq.company_id = iql.company_id WHERE iql.id IS NULL");
        $pdo->exec("DELETE iq FROM inventory_locations iq WHERE iq.location = 'Unassigned'");
        $pdo->exec("DROP TABLE IF EXISTS `inventory_locations_latest`");

    }

    /*
    |--------------------------------------------------------------------------
    | FUNCTIONS
    |--------------------------------------------------------------------------
    */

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
