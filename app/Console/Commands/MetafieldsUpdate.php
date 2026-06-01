<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Models\Variant;
use App\Services\Logger\Logger;
use Carbon\Carbon;
use Illuminate\Console\Command;

class MetafieldsUpdate extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'metafields:update';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Update ip metafield column in master_products table.';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @param Logger $log
     *
     * @return mixed
     * @throws \Exception
     */
    public function handle(Logger $log)
    {
        Product::getChunkedMetafields(function ($products) use ($log) {
            try {
                $clsvenstyclrList = $products->pluck('clsvenstyclr')->toArray();
                $dropshipSkus = Variant::getDropshipSkus($clsvenstyclrList);
                $upsells      = Variant::getUpsellsVariants($clsvenstyclrList);

                /** @var Product $product */
                foreach ($products as $product) {
                    try {
                        $metafield = $this->makeMetafield($product, $dropshipSkus, $upsells);
                        if ($product->ip_metafield !== json_encode($metafield)) {
                            $product->update([
                                'ip_metafield'         => json_encode($metafield),
                                'metafield_updated_at' => Carbon::now()->toDateTimeString(),
                            ]);
                        }
                    } catch (\Exception $exception) {
                        $log->error('Metafield filling was failed. ', [
                            'Clsvenstyclr'  => $product->clsvenstyclr,
                            'Error message' => $exception->getMessage(),
                        ]);
                    }
                }
            } catch (\Exception $exception) {
                $log->error('Metafield filling was failed. ', [
                    'Error message' => $exception->getMessage(),
                ]);
            }
        });
    }

    private function makeMetafield(Product $product, $dropshipSkus, $upsells)
    {
        $metafield = [
            'class_id'      => $product->class_id,
            'clsvensty'     => $product->clsvensty,
            'clsvenstyclr'  => $product->clsvenstyclr,
            'color'         => $product->color,
            'color_id'      => $product->color_id,
            'company_id'    => $product->company_id,
            'dropship_skus' => key_exists($product->clsvenstyclr,$dropshipSkus)
                ? $dropshipSkus[$product->clsvenstyclr] : '',
            'style_id'      => $product->style_id,
            'upsells'       => key_exists($product->clsvenstyclr, $upsells) ? $upsells[$product->clsvenstyclr] : [],
            'vendor_id'     => $product->vendor_id,
        ];

        if (!empty($product->getAddonsGroupId())) {
            $metafield['addons_group_id'] = $product->getAddonsGroupId();
            $metafield['addon_required'] = $product->isAddonRequired();
            $metafield['addon_discount'] = $product->getAddonDiscount();
            if(!empty($product->addon_title)){
                $metafield['addon_title'] = $product->addon_title;
            }
        }

        return $metafield;
    }
}
