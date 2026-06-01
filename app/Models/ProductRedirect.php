<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class ProductRedirect extends Model
{
    protected static $unguarded = true;
    protected $table = 'product_redirects';

    public static function getProductRedirect($url, $storeId)
    {
        $storeProduct = self::join('master_products as mp', function ($join) {
                $join->on('mp.clsvenstyclr', '=', 'product_redirects.clsvenstyclr');
                $join->on('mp.company_id', '=', DB::raw('01'));
            })
            ->join('store_products as sp', function ($join) use ($storeId){
                $join->on('sp.product_id', '=', 'mp.id');
                $join->on('sp.store_id', '=', DB::raw($storeId));
            })
            ->where('twc_old_url',$url)
            ->first();
        if(!empty($storeProduct->shopify_handle)){
            return '/products/'.$storeProduct->shopify_handle;
        }
        return null;
    }
}
