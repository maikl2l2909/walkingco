<?php

namespace App\Models\Gglobal;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class GgWarehouseInventory extends Model
{
    protected $table = 'gg_warehouse_inventory';
    protected static $unguarded = true;

    public static function refreshInventoriesByWarehouse(string $warehouseId, $filePath)
    {
        self::query()->where('warehouse_id', $warehouseId)->delete();

        $eol = PHP_EOL;
        $pdo = DB::connection()->getPdo();
        $pdo->exec("
            LOAD DATA LOCAL INFILE '{$filePath}'
            INTO TABLE gg_warehouse_inventory
            FIELDS TERMINATED BY ',' OPTIONALLY ENCLOSED BY '\"'
            LINES TERMINATED BY '{$eol}'
            IGNORE 1
            LINES (@col1,@col2,@col3,@col4)
                set warehouse_id = '$warehouseId',
                    gg_number = @col1,
                    total_qty = @col2,
                    available_qty = @col3,
                    unreachable_qty = @col4,
                    created_at = now(),
                    updated_at = now();
        ");
    }
}
