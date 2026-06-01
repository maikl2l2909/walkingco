<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class StoreVariant extends Model
{
    protected static $unguarded = true;
    protected $table = 'store_variants';
    public const UPDATED_AT = null;

    public function storeProduct()
    {
        return $this->belongsTo(StoreProduct::class);
    }

    public function variant()
    {
        return $this->belongsTo(Variant::class, 'variant_id');
    }

    public static function createVariant($storeProductId, $variantId, $newVariant)
    {
        return self::create([
            'store_product_id'   => $storeProductId,
            'shopify_variant_id' => $newVariant->id,
            'inventory_item_id'  => $newVariant->inventory_item_id,
            'variant_id'         => $variantId,
            'deleted'            => false,
        ]);
    }

    /**
     * @param int $id
     *
     * @return mixed
     */
    public static function getByVariantId(int $id)
    {
        return self::where('variant_id', $id)
            ->first();
    }

    public static function getAllInStockByStoreId($storeId)
    {
        return self::query()
            ->selectRaw("
                sv.id
                , sv.store_product_id
                , sp.product_id
                , p.sku
                , IF(p.original_price > p.current_price, true, false) discounted
                , IF(p.wac_code=6 AND p.company_id='02', 1000, (IF(iq.qty IS NULL, 0, iq.qty) + IF(di.qty IS NULL, 0, di.qty))) as quantity
            ")
            ->from('store_variants as sv')
            ->join('store_products as sp', 'sv.store_product_id', '=', 'sp.id')
            ->join('products as p', 'sv.variant_id', '=', 'p.id')
            ->leftJoin('inventory_quantities as iq', function ($join) {
                $join->on('iq.sku', '=', 'p.sku');
                $join->on('iq.company_id', '=', 'p.company_id');
            })
            ->leftJoin('dropship_inventory as di', 'di.gtin', '=', 'p.gtin')
            ->where('sp.store_id', $storeId)
            ->having('quantity', '>', 0)
            ->get();
    }

    public static function getNextVariantForSubscription($params)
    {
        $query = self::select(
            'sv.id',
            'sv.shopify_variant_id',
            'p.sku'
        )->from('store_variants as sv')
            ->join('store_products as sp', function($join) use ($params) {
                $join->on('sv.store_product_id', '=', 'sp.id')
                    ->on('sp.store_id', '=', DB::raw($params['store_id']));
            })
            ->join('products as p', 'sv.variant_id', '=', 'p.id')
            ->join('master_products as mp', function ($join) {
                $join->on('mp.clsvenstyclr', '=', 'p.clsvenstyclr');
                $join->on('mp.company_id', '=', 'p.company_id');
            })
            ->leftJoin('inventory_quantities as iq', function ($join) {
                $join->on('iq.sku', '=', 'p.sku');
                $join->on('iq.company_id', '=', 'p.company_id');
            })
            ->leftJoin('dropship_inventory as di', 'di.gtin', '=', 'p.gtin')
            ->where(function ($query) {
                $query->where('iq.qty','>', 0);
                $query->orWhere('di.qty','>', 0);
            })
            ->whereNotIn('p.sku', $params['sent_skus'])
            ->where('mp.active', 1);

        if(!empty($params['gender'])) {
            $query->where('mp.gender', $params['gender']);
        }

        if(!empty($params['footbed'])) {
            $query->whereIn('p.footbed_id', $params['footbed']);
        }

        if(isset($params['all_clsvenstyclrs'])) {
            $query->whereIn('mp.clsvenstyclr', $params['all_clsvenstyclrs']);
        }

        if(isset($params['store_products_ids'])) {
            $query->whereIn('sp.id', $params['store_products_ids']);
        }

        if(!empty($params['size']) || !empty($params['width'])) {
            $query->leftJoin('sizes as s', function ($join) {
                $join->on('p.company_id', '=', 's.company_id');
                $join->on('p.division_id', '=', 's.div_id');
                $join->on('p.vendor_id', '=', 's.vendor_id');
                $join->on('p.size_id', '=', 's.size_id');
            });
            if(!empty($params['size'])) {
                $query->where('s.size_friendly_name', $params['size']);
            }
            if(!empty($params['width'])) {
                $query->where('s.size_width', $params['size']);
            }
        }

        return $query->first();
    }
}
