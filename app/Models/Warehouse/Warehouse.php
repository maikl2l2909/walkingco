<?php

namespace App\Models\Warehouse;

use App\Models\ShopifyStore;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * @property $id
 * @property $shiphero_id
 * @property $name
 * @property $snapshot_file
 * @property $platform
 * @property $inventory_pushable
 * @property $orders_fillable
 */
class Warehouse extends Model
{
    protected $table = 'warehouses';
    protected static $unguarded = true;

    public function stores(): BelongsToMany
    {
        return $this->belongsToMany(ShopifyStore::class, 'shopify_store_warehouses', 'warehouse_id', 'shopify_store_id')->withPivot('shopify_location_id');
    }

    public function getId()
    {
        return $this->id;
    }

    public function getShipheroId()
    {
        return $this->shiphero_id;
    }

    public function getName()
    {
        return $this->name;
    }

    public function getSnapshotFile()
    {
        return $this->snapshot_file;
    }

    public function getPlatform()
    {
        return $this->platform;
    }

    public function isInventoryPushable()
    {
        return $this->inventory_pushable;
    }

    public function isOrderFillable()
    {
        return $this->orders_fillable;
    }

    public function isDropship(): bool
    {
        return $this->platform === 'dropship';
    }

    public function isGglobalPlatform(): bool
    {
        return $this->platform === 'gglobal';
    }
}
