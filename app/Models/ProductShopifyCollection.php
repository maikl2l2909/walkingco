<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductShopifyCollection extends Model
{
    /**
     * @var string
     */
    protected $table = 'product_shopify_collection';
    /**
     * @var bool
     */
    protected static $unguarded = true;

    public static function getByCollectionId($collectionId)
    {
        return self::where('shopify_store_collection_id',$collectionId)
            ->get();
    }
}
