<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Backpack\CRUD\CrudTrait;
use Illuminate\Support\Facades\DB;
use PDO;

class DropshipInventory extends Model
{
    use CrudTrait, Importable, QuantityTrait;

    /*
    |--------------------------------------------------------------------------
    | GLOBAL VARIABLES
    |--------------------------------------------------------------------------
    */

    protected $table = 'dropship_inventory';
    protected $primaryKey = 'id';
    // public $timestamps = false;
    // protected $guarded = ['id'];
//    protected $fillable = [];
    // protected $hidden = [];
    // protected $dates = [];
    protected static $unguarded = true;
    const UPDATED_AT = null;

    /*
    |--------------------------------------------------------------------------
    | FUNCTIONS
    |--------------------------------------------------------------------------
    */

    private static function getRowData($item)
    {
        return [
            'gtin' => $item['gtin'],
            'qty'  => $item['qty'],
        ];
    }

    private static function getUniqueRowData($item)
    {
        return [
            'gtin' => $item['gtin'],
        ];
    }

    /**
     * @param $path
     */
    public static function refreshData($path)
    {
        $pdo = DB::connection()->getPdo();
        $pdo->exec("DROP TABLE IF EXISTS `dropship_inventory_latest`");
        $pdo->exec("CREATE TABLE `dropship_inventory_latest` LIKE `dropship_inventory` ");
        $pdo->exec("LOAD DATA LOCAL INFILE '{$path}' INTO TABLE dropship_inventory_latest  FIELDS TERMINATED BY ',' OPTIONALLY ENCLOSED BY '\"' LINES TERMINATED BY '\r\n' IGNORE 1 LINES (@col1,@col2) set gtin = @col1, qty = @col2;");
        $pdo->exec("UPDATE `dropship_inventory` di INNER JOIN `dropship_inventory_latest` dil on di.gtin = dil.gtin SET di.qty = dil.qty, di.updated_at = NOW() WHERE di.qty != dil.qty");
        $pdo->exec("INSERT INTO dropship_inventory (gtin, qty) SELECT dil.gtin, dil.qty FROM dropship_inventory_latest dil LEFT JOIN dropship_inventory di ON di.gtin = dil.gtin WHERE di.id IS NULL;");
        $pdo->exec("DELETE di FROM dropship_inventory di LEFT JOIN dropship_inventory_latest dil ON di.gtin = dil.gtin WHERE dil.id IS NULL");
        $pdo->exec("DROP TABLE IF EXISTS `dropship_inventory_latest`");
    }

    /**
     * @param $path
     */
    public static function refreshDataWithNewFile($path)
    {
        $pdo = DB::connection()->getPdo();
        $pdo->exec("DROP TABLE IF EXISTS `dropship_inventory_latest`");
        $pdo->exec("CREATE TABLE `dropship_inventory_latest` LIKE `dropship_inventory` ");
        $pdo->exec("LOAD DATA LOCAL INFILE '{$path}' INTO TABLE dropship_inventory_latest  FIELDS TERMINATED BY ',' OPTIONALLY ENCLOSED BY '\"' LINES TERMINATED BY '\r' IGNORE 1 LINES (@col1,@col2) set gtin = @col1, qty = TRIM(LEADING '0' from @col2);");

        $dropshipInventorySum = DB::table('dropship_inventory_latest')
            ->selectRaw("sum(qty) as sum")
            ->get()
            ->pluck('sum')
            ->toArray();
        if ((int)$dropshipInventorySum[0] === 0) {
            return;
        }

        $pdo->exec("UPDATE `dropship_inventory` di INNER JOIN `dropship_inventory_latest` dil ON di.gtin = dil.gtin INNER JOIN `products` p ON p.gtin=di.gtin SET di.qty = dil.qty, di.updated_at = NOW() WHERE di.qty != dil.qty;");
        $pdo->exec("INSERT INTO dropship_inventory (gtin, qty) SELECT dil.gtin, MAX(IF(p.vendor_id = 554, dil.qty, IF(MOD(p.current_price, 1) = 0.95, dil.qty, 0))) FROM dropship_inventory_latest dil LEFT JOIN dropship_inventory di ON di.gtin = dil.gtin INNER JOIN products p ON p.gtin=dil.gtin WHERE di.id IS NULL group by dil.gtin;");
        $pdo->exec("UPDATE dropship_inventory di INNER JOIN products p ON p.gtin=di.gtin set di.qty = 0 where di.qty > 0 AND p.vendor_id != 554 AND MOD(p.current_price, 1) != 0.95");
        $pdo->exec("UPDATE dropship_inventory di LEFT JOIN dropship_inventory_latest dil ON di.gtin = dil.gtin SET di.qty = 0 WHERE (dil.id IS NULL AND di.qty != 0) OR di.qty = 1;");
        $pdo->exec("DROP TABLE IF EXISTS `dropship_inventory_latest`");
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
