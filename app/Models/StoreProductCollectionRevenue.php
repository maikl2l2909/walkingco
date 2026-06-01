<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StoreProductCollectionRevenue extends Model
{
    protected $table = 'store_product_collection_revenue';
    protected static $unguarded = true;

    /**
     * @param array $collectionsIds
     *
     * @return mixed
     */
    public static function resetByCollectionsIds(array $collectionsIds)
    {
        return self::query()
            ->whereIn('store_collection_id', $collectionsIds)
            ->update([
                'revenue' => 0,
            ]);
    }
}
