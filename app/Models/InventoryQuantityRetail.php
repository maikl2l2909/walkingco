<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class InventoryQuantityRetail extends Model
{
    protected $table = 'inventory_quantities_retail';
    protected static $unguarded = true;

    /**
     * @param $path
     */
    public static function refreshData($path)
    {
        $pdo = DB::connection()->getPdo();
        $pdo->exec("DROP TABLE IF EXISTS `inventory_quantities_retail_latest`");
        $pdo->exec("CREATE TABLE `inventory_quantities_retail_latest` LIKE `inventory_quantities_retail` ");
        $pdo->exec("LOAD DATA LOCAL INFILE '{$path}' INTO TABLE inventory_quantities_retail_latest  FIELDS TERMINATED BY ',' OPTIONALLY ENCLOSED BY '\"' LINES TERMINATED BY '\r\n' IGNORE 1 LINES (@col1,@col2) set sku = @col1, qty = @col2;");
        $pdo->exec("UPDATE `inventory_quantities_retail` iqr INNER JOIN `inventory_quantities_retail_latest` iqrl on iqr.sku = iqrl.sku SET iqr.qty = iqrl.qty, iqr.updated_at = NOW() WHERE iqr.qty != iqrl.qty");
        $pdo->exec("INSERT INTO inventory_quantities_retail (sku, qty) SELECT iqrl.sku, iqrl.qty FROM inventory_quantities_retail_latest iqrl LEFT JOIN inventory_quantities_retail iqr ON iqr.sku = iqrl.sku WHERE iqr.id IS NULL;");
        $pdo->exec("DELETE iqr FROM inventory_quantities_retail iqr LEFT JOIN inventory_quantities_retail_latest iqrl ON iqr.sku = iqrl.sku WHERE iqrl.id IS NULL");
        $pdo->exec("DROP TABLE IF EXISTS `inventory_quantities_retail_latest`");
    }
}
