<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Database\Eloquent\Model;

class CustomCollection extends Model
{
    protected static $unguarded = true;

    public static function deleteByCollectionId($collectionId)
    {
        return self::query()
            ->where('shopify_store_collection_id', $collectionId)
            ->delete();
    }

    public static function createCollection(Collection $data, $collectionId)
    {
        return self::query()
            ->insert(
                $data->map(function($item) use ($collectionId) {
                    return [
                        'shopify_store_collection_id' => $collectionId,
                        'clsvenstyclr' => $item['clsvenstyclr'],
                        'created_at' => Carbon::now()->toDateTimeString(),
                        'updated_at' => Carbon::now()->toDateTimeString(),
                    ];
                })->toArray()
            );
    }
}
