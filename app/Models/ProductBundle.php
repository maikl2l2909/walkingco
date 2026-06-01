<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductBundle extends Model
{
    protected $table = 'product_bundles';

    public static function getBundles()
    {
        return self::query()
            ->from('product_bundles as pb')
            ->join('products as p', 'p.sku', '=', 'pb.product_sku')
            ->get(['pb.id', 'bundle_sku', 'product_sku', 'ratio', 'current_price'])
            ->groupBy('bundle_sku')
            ->toArray();
    }
}
