<?php

namespace App\Models;

use Illuminate\Support\Facades\Log;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class VariantUpsells extends Model
{
    use Importable;

    protected $table = 'variant_upsells';
    protected $fillable = ['product_sku', 'addon_sku', 'price', 'created_at', 'updated_at'];

    private static function getRowData($item)
    {
        return [
            'product_sku'   => $item['product_sku'],
            'addon_sku'     => $item['addon_sku'],
            'price'         => $item['Price']
        ];
    }

    public static function import($rows) {
        $data = [];
        $ids  = [];
        $action = '';
        foreach ($rows->getRecords() as $item) {
            try{
                $row = self::getRowData($item);
                $action = $item['Action'];
                $decimalPrice = str_replace('$', '', $row['price']);
                $upsell =  self::getVariantUpsellBySkus($row['product_sku'], $row['addon_sku']);

                if($upsell) {
                    if($action == 'remove') {
                        $upsell->delete();
                        $ids[]  = $row['product_sku'];
                    } elseif($action == 'add') {
                        if($decimalPrice !== $upsell->price) {
                            $upsell->price = $decimalPrice;
                            $upsell->save();
                            $ids[]  = $row['product_sku'];
                        }
                    }
                } else {
                    if($action == 'add') {
                        $data[] = [
                            'product_sku' => $row['product_sku'],
                            'addon_sku' => $row['addon_sku'],
                            'price' => $decimalPrice,
                            'created_at' => Carbon::now(),
                            'updated_at' => Carbon::now()
                        ];
                        $ids[]  = $row['product_sku'];
                    }
                }

            }catch (\Exception $e){
                Log::error('Row '.$action.' '.$item.' failed: '. $e->getMessage());
            }
        }

        if($data){
            self::insert($data);
        }

        return $ids;
    }

    private static function getVariantUpsellBySkus($productSku, $addonSku)
    {
        return self::where('product_sku', '=', $productSku)
            ->where('addon_sku', '=', $addonSku)
            ->first();
    }

}
