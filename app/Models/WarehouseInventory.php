<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class WarehouseInventory extends Model
{
    protected $table = 'warehouse_inventory';
    protected static $unguarded = true;

    public static function syncWithGgWarehouseInventory($warehouseId)
    {
        $pdo = DB::connection()->getPdo();

        $pdo->exec("
            UPDATE `warehouse_inventory` AS wi
                INNER JOIN
            `gg_warehouse_inventory` AS gwi ON wi.sku = gwi.gg_number
                AND gwi.warehouse_id = wi.warehouse_id
            SET
                wi.sku = gwi.gg_number,
                wi.total_qty = gwi.total_qty,
                wi.available_qty = gwi.available_qty,
                wi.unreachable_qty = gwi.unreachable_qty,
                wi.updated_at = NOW()
            WHERE
                (wi.total_qty != gwi.total_qty
                    OR wi.available_qty != gwi.available_qty
                    OR wi.unreachable_qty != gwi.unreachable_qty) AND LENGTH(gwi.gg_number) = 20 AND gwi.warehouse_id = $warehouseId;
        ");

        $pdo->exec("
            INSERT INTO warehouse_inventory (warehouse_id, sku, total_qty, available_qty, unreachable_qty, created_at)
                SELECT gwi.warehouse_id, gwi.gg_number, gwi.total_qty, gwi.available_qty, gwi.unreachable_qty, NOW()
                    FROM gg_warehouse_inventory as gwi
                LEFT JOIN
                    warehouse_inventory as wi ON wi.sku = gwi.gg_number
                    AND gwi.warehouse_id = wi.warehouse_id
            WHERE
                  wi.id IS NULL and length(gwi.gg_number) = 20 AND gwi.warehouse_id = $warehouseId;
        ");

        $pdo->exec("
            UPDATE warehouse_inventory as wi
                LEFT JOIN
                gg_warehouse_inventory as gwi ON wi.sku = gwi.gg_number and wi.warehouse_id = gwi.warehouse_id
            SET
                wi.total_qty = 0,
                wi.available_qty = 0,
                wi.unreachable_qty = 0
            WHERE
                gwi.id IS NULL AND wi.warehouse_id = $warehouseId;
        ");
    }

    public static function syncQuantityWithShiphero(string $warehouseId)
    {
        $pdo = DB::connection()->getPdo();

        $pdo->exec("
            UPDATE `warehouse_inventory` AS wi
                INNER JOIN
            `shiphero_inventory` AS si ON si.sku = wi.sku
                AND wi.warehouse_id = si.warehouse_id
            SET
                wi.total_qty = si.qty,
                wi.available_qty = si.qty,
                wi.unreachable_qty = 0,
                wi.updated_at = NOW()
            WHERE
                wi.available_qty != si.qty and wi.warehouse_id = $warehouseId;
        ");

        $pdo->exec("
            INSERT INTO warehouse_inventory (warehouse_id, sku, total_qty, available_qty, unreachable_qty, created_at)
                SELECT si.warehouse_id, si.sku, si.qty as total_qty, si.qty as available_qty, 0, NOW()
                    FROM shiphero_inventory as si
                LEFT JOIN
                    warehouse_inventory as wi ON si.sku = wi.sku
                    AND si.warehouse_id = wi.warehouse_id
            WHERE
                  wi.id IS NULL AND si.warehouse_id = '$warehouseId';
        ");

        $pdo->exec("
            UPDATE warehouse_inventory as wi
                LEFT JOIN
                shiphero_inventory as si ON wi.sku = si.sku and wi.warehouse_id = si.warehouse_id
            SET
                wi.total_qty = 0,
                wi.available_qty = 0,
                wi.unreachable_qty = 0,
                wi.updated_at = NOW()
            WHERE
                si.id IS NULL AND wi.warehouse_id = $warehouseId;
        ");
    }

    public static function getLastUpdatedByWarehouse(int $warehouseId){
        return self::query()->select(DB::raw('MAX(updated_at) as updated_at'))->where('warehouse_id', $warehouseId)->first();
    }
}
