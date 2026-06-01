<?php

namespace App\Models;

use Backpack\CRUD\CrudTrait;
use Illuminate\Database\Eloquent\Model;

class ShipheroSyncBatch extends Model
{
    use CrudTrait;

    protected $table = 'shiphero_sync_batches';
    protected static $unguarded = true;

    /**
     * @param string $dropshipWhId
     *
     * @return mixed
     */
    public static function getStuckBatchIdsForDropship(string $dropshipWhId)
    {
        return self::select('sync_id')
            ->where('warehouse_id', '=', $dropshipWhId)
            ->where('status', '=', 'pending')
            ->get();
    }

    public static function getLastDropshipProcess($warehouseId)
    {
        return self::where('warehouse_id', $warehouseId)
            ->where('status', '=', 'completed')
            ->latest()
            ->first();
    }

    /**
     * @param string $dropshipWhId
     *
     * @return mixed
     */
    public static function getStuckBatchIds(string $whId)
    {
        return self::select('sync_id')
            ->where('warehouse_id', '=', $whId)
            ->where('status', '=', 'pending')
            ->get();
    }
}
