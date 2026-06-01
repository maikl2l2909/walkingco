<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Backpack\CRUD\CrudTrait;
use Illuminate\Support\Facades\DB;

class InventoryQuantity extends Model
{
    use CrudTrait, Importable, QuantityTrait;

    /*
    |--------------------------------------------------------------------------
    | GLOBAL VARIABLES
    |--------------------------------------------------------------------------
    */

    protected $table = 'inventory_quantities';
    // protected $primaryKey = 'id';
    // public $timestamps = false;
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
            'company_id' => $item['company_id'],
            'sku'        => $item['sku'],
            'qty'        => $item['qty'],
        ];
    }

    private static function getUniqueRowData($item)
    {
        return [
            'sku' => $item['sku'],
            'company_id' => $item['company_id'],
        ];
    }

    /**
     * @param $path
     */
    public static function refreshData($path)
    {
        $pdo = DB::connection()->getPdo();
        $pdo->exec("DROP TABLE IF EXISTS `inventory_quantities_latest`");
        $pdo->exec("CREATE TABLE `inventory_quantities_latest` LIKE `inventory_quantities` ");
        $pdo->exec("LOAD DATA LOCAL INFILE '{$path}' INTO TABLE inventory_quantities_latest  FIELDS TERMINATED BY ',' OPTIONALLY ENCLOSED BY '\"' LINES TERMINATED BY '\r\n' IGNORE 1 LINES (@col1,@col2,@col3,@col4,@col5,@col6) set company_id = @col1, sku = @col2, qty = @col3;");
        $pdo->exec("UPDATE `inventory_quantities` iq INNER JOIN `inventory_quantities_latest` iql on iq.sku = iql.sku and iq.company_id = iql.company_id SET iq.qty = iql.qty, iq.updated_at = NOW() WHERE iq.qty != iql.qty");
        $pdo->exec("INSERT INTO inventory_quantities (company_id, sku, qty) SELECT iql.company_id, iql.sku, iql.qty FROM inventory_quantities_latest iql LEFT JOIN inventory_quantities iq ON iq.sku = iql.sku and iq.company_id = iql.company_id WHERE iq.id IS NULL;");
        $pdo->exec("DELETE iq FROM inventory_quantities iq LEFT JOIN inventory_quantities_latest iql ON iq.sku = iql.sku and iq.company_id = iql.company_id WHERE iql.id IS NULL");
        $pdo->exec("DROP TABLE IF EXISTS `inventory_quantities_latest`");
    }

    public static function getChunkedInventoryQuantitiesForChannelAdvisor(Callable $callback)
    {
        return self::select('inventory_quantities.sku', DB::raw('0')/* 'inventory_quantities.qty'*/)
            ->from('inventory_quantities')
            ->join('products as p', function($join) {
                $join->on('p.company_id', '=', 'inventory_quantities.company_id');
                $join->on('p.sku', '=', 'inventory_quantities.sku');
            })
            ->join('master_products as mp', function ($join) {
                $join->on('mp.company_id', '=', 'p.company_id');
                $join->on('mp.clsvenstyclr', '=', 'p.clsvenstyclr');
            })
            ->join('vendors as v', 'v.vendor_id', '=', 'p.vendor_id')
            ->where(function ($query) {
                $query->where('v.brand_name', 'like', '%abeo%')
                    ->orWhere('v.feed_channel_advisor', 1);
            })
            ->where('p.wac_code', '<', 9)
            ->where('p.export_flag', '!=', 9)
            ->where('mp.product_name', '!=', '')
            ->whereNotNull('mp.product_description')
            ->chunk(30000, $callback);
    }

    public static function importDataFromSnapshot($path)
    {
        $pdo = DB::connection()->getPdo();
        $eol = PHP_EOL;
        $pdo->exec("DROP TABLE IF EXISTS `inventory_quantities_latest`");
        $pdo->exec("CREATE TABLE `inventory_quantities_latest` LIKE `inventory_quantities`");
        $pdo->exec("LOAD DATA LOCAL INFILE '{$path}' INTO TABLE inventory_quantities_latest  FIELDS TERMINATED BY ',' OPTIONALLY ENCLOSED BY '\"' LINES TERMINATED BY '{$eol}' IGNORE 1 LINES (@col1,@col2,@col3) set company_id = @col3, sku = @col1, qty = @col2, updated_at=now();");
        $pdo->exec("UPDATE `inventory_quantities` iq INNER JOIN `inventory_quantities_latest` iql on iq.sku = iql.sku and iq.company_id = iql.company_id SET iq.qty = iql.qty WHERE iq.qty != iql.qty");
        $pdo->exec("INSERT INTO inventory_quantities (company_id, sku, qty) SELECT iql.company_id, iql.sku, iql.qty FROM inventory_quantities_latest iql LEFT JOIN inventory_quantities iq ON iq.sku = iql.sku and iq.company_id = iql.company_id WHERE iq.id IS NULL;");
        $pdo->exec("DROP TABLE IF EXISTS `inventory_quantities_latest`");
    }

    public static function syncQuantityWithGglobal()
    {
        $pdo = DB::connection()->getPdo();
        $query = <<<SQL
            UPDATE `inventory_quantities` AS iq
            INNER JOIN
                (SELECT
                    sku, SUM(available_qty) AS qty
                FROM
                    `warehouse_inventory` AS wi
                INNER JOIN `warehouses` AS w ON wi.warehouse_id = w.id and w.platform != 'dropship'
                GROUP BY wi.sku) AS wi ON wi.sku = iq.sku
            SET
                iq.qty = wi.qty,
                iq.updated_at = now()
            WHERE
                iq.qty != wi.qty;
SQL;

        $pdo->exec($query);
    }

    public static function syncQuantityWithShiphero(string $warehouseId)
    {
        $pdo = DB::connection()->getPdo();

        $pdo->exec("
            UPDATE `inventory_quantities` AS iq
                INNER JOIN
            `shiphero_inventory` AS si ON si.sku = iq.sku
                AND si.warehouse_id = $warehouseId
            SET
                iq.qty = si.qty,
                iq.updated_at = NOW()
            WHERE
                iq.qty != si.qty;
        ");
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
