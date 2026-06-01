<?php

namespace App\Console\Commands\Seeds;

use App\Models\ShopifyStore;
use App\Models\ShopifyStoreVendor;
use App\Models\Vendor;
use Illuminate\Console\Command;

class MapVendorToStore extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'store-vendors:map {--domain=} {--brand_name=}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Map vendors to shopify store';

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
     */
    public function handle()
    {
        $this->info('Vendor mapping to store is started');

        /** @var ShopifyStore $store */
        $store = ShopifyStore::query()->where('myshopify_domain', $this->option('domain'))->first();
        $brands = Vendor::getBrands($this->option('brand_name'), $store->getCompanyId());

        foreach ($brands as $brand) {
            ShopifyStoreVendor::query()->updateOrCreate([
                'vendor_id' => $brand->id,
                'store_id'  => $store->id]);
        }

        $this->info('Vendor mapping to store is finished');
    }
}
