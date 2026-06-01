<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ShopifyStoreVendor extends Model
{
    protected $table = 'shopify_store_vendor';
    public $timestamps = false;
    protected $fillable = [
        'vendor_id',
        'store_id'
    ];
}
