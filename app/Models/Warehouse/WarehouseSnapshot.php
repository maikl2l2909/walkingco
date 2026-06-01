<?php

namespace App\Models\Warehouse;

use Illuminate\Database\Eloquent\Model;

/**
 * @property $id
 * @property $status
 * @property $file
 */
class WarehouseSnapshot extends Model
{
    protected $table = 'warehouse_snapshots';
    protected static $unguarded = true;

    public const PENDING_STATUS = 'pending';
    public const PROCESSING_STATUS = 'processing';
    public const FINISHED_STATUS = 'finished';
    public const FAILED_STATUS = 'failed';

    public function getId()
    {
        return $this->id;
    }

    public function getFile()
    {
        return $this->file;
    }

    public function getStatus()
    {
        return $this->status;
    }

    public function setStatus(string $status) : WarehouseSnapshot
    {
        $this->status = $status;

        return $this;
    }

    public static function getByWarehouseIdAndFile(int $warehouseId, string $file)
    {
        return self::query()
            ->where('warehouse_id', $warehouseId)
            ->where('file', $file)
            ->first();
    }
}
