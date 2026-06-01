<?php

namespace App\Console\Commands\Seeds;

use App\Models\Product;
use App\Models\Variant;
use App\Services\Logger\Products as Logger;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class ProductsCreateMissed extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'products:create-missed';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create missed products for company_id = 02, where class_id in (1101,4101,4102,1102,1106,4106)';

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
     */
    public function handle(Logger $log)
    {
        $this->info('Command is running...');

        $missedProducts = Variant::select('p.*')
            ->from('products as p')
            ->leftJoin('master_products as mp', function($join) {
                $join->on('mp.company_id', '=', 'p.company_id');
                $join->on('mp.clsvenstyclr', '=', 'p.clsvenstyclr');
            })
            ->whereNull('mp.id')
            ->where('p.company_id', '02')
            ->where('p.style_id', 6001)
            ->whereIn('p.class_id', [1221,4221])
            ->get()
            ->groupBy('clsvenstyclr');

        foreach ($missedProducts as $clsvenstyclr => $product) {
            try {
                /** @var Variant $variant */
                $variant = $product->first();
                Product::query()->create([
                    'product_description' => '',
                    'product_name' => '',
                    'company_id' => $variant->getCompanyId(),
                    'division_id' => $variant->getDivisionId(),
                    'department_id' => $variant->getDepartmentId(),
                    'class_id' => $variant->getClassId(),
                    'vendor_id' => $variant->getVendorId(),
                    'style_id' => $variant->getStyleId(),
                    'color_id' => $variant->getColorId(),
                    'clsvenstyclr' => $variant->getClsvenstyclr(),
                    'clsvensty' => $variant->getClsvensty(),
                    'ip_clsvenstyclr' => $variant->getIpClsvenstyclr(),
                    'ip_clsvensty' => $variant->getIpClsvensty(),
                    'updated_at' => Carbon::now(),
                    'ip_metafield' => null,
                    'images_updated_at' => null,
                    'publish_changes' => false,
                    'active' => true,
                    'availability' => $this->getAvailability($clsvenstyclr),
                    'gender' => null,
                    'product_gender_id' => 7, // id for NA gender
                ]);
            } catch (\Exception $exception) {
                $log->error('Product creation failed', [
                    'clsvenstyclr' => $clsvenstyclr,
                    'error' => $exception->getMessage(),
                ]);
            }
        }

        $this->info('Command is finished.');
    }

    private function getAvailability($clsvenstyclr)
    {
        $variant = Variant::query()
            ->selectRaw("IF(p.company_id=\"02\" AND p.export_flag=20 AND p.wac_code=\"06\",
                              true,
                              IF(SUM( IF(iq.qty IS NULL, 0, iq.qty) + IF(di.qty IS NULL, 0, di.qty) ) = 0, FALSE, TRUE)
                          ) AS availability,
                        p.clsvenstyclr,
                        p.company_id")
            ->from('products as p')
            ->leftJoin('inventory_quantities as iq', function ($join) {
                $join->on('iq.company_id', '=', 'p.company_id');
                $join->on('iq.sku', '=', 'p.sku');
            })
            ->leftJoin('dropship_inventory as di', 'di.gtin', '=', 'p.gtin')
            ->groupBy(['clsvenstyclr', 'company_id', 'p.export_flag', 'p.wac_code'])
            ->where('p.clsvenstyclr', $clsvenstyclr)
            ->first();

        return $variant->availability ?? false;
    }
}
