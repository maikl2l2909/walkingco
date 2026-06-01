<?php

namespace App\Console\Commands\Seeds;

use App\Models\ShopifyStore;
use App\Models\ShopifyStoreVendor;
use App\Models\Vendor;
use Illuminate\Console\Command;

class AbeoToStoreMap extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'abeo-to-store:map {--domain=}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Map ABEO vendor to Abeofootwear store';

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
        $this->info('Map ABEO vendor to store is started');

        $store = ShopifyStore::where('myshopify_domain', $this->option('domain'))->first();
        $abeoBrands = Vendor::getAbeoBrand();

        if ( ! $store) {
            $this->error('Store is not found');
        }

        foreach ($abeoBrands as $abeo) {
            ShopifyStoreVendor::updateOrCreate([
                'vendor_id' => $abeo->id,
                'store_id'  => $store->id]);
        }

        $this->info('Map ABEO vendor to store is finished');
    }
}
