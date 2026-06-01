<?php

namespace App\Models\Shiphero;

use Illuminate\Database\Eloquent\Model;

class InventorySnapshot extends Model
{
    protected static $unguarded = true;
    protected $table = 'shiphero_inventory_snapshots';

    public function getWarehouseId()
    {
        return $this->warehouse_id;
    }

    public function getSnapshotId()
    {
        return $this->snapshot_id;
    }

    public function getSnapshotUrl()
    {
        return $this->snapshot_url;
    }

    public function getCreatedAt()
    {
        return $this->created_at;
    }

    public function setStatus(string $status)
    {
        $this->status = $status;

        return $this;
    }

    public function setMessage(string $mesage)
    {
        $this->message = $mesage;

        return $this;
    }

    public function setSnapshotUrl($url)
    {
        $this->snapshot_url = $url;

        return $this;
    }

    public function setImported($imported)
    {
        $this->imported = $imported;

        return $this;
    }

    public static function createSnapshot(array $snapshot)
    {
        return self::create([
            'warehouse_id' => $snapshot['warehouse_id'],
            'snapshot_id' => $snapshot['snapshot_id'],
        ]);
    }

    public static function getBySnapshotId($id)
    {
        return self::where('snapshot_id', $id)->firstOrFail();
    }

    public static function getProcessing()
    {
        return self::where('status', 'processing')
            ->get();
    }

    public static function getSnapshotsForImport(string $warehouseId)
    {
        return self::whereNotNull('snapshot_url')
            ->where('status', 'completed')
            ->where('imported', false)
            ->where('warehouse_id', $warehouseId)
            ->get();
    }
}
