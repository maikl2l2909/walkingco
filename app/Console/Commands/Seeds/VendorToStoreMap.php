<?php

namespace App\Console\Commands\Seeds;

use App\Models\ShopifyStoreVendor;
use App\Models\Vendor;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class VendorToStoreMap extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'vendor-to-store:map {--walkingcoId=} {--footsmartId=}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Vendors to shopify stores mapping';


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
     */
    public function handle()
    {
        $vendorsMappedToStores = Vendor::getStoresMappedToVendors();
        foreach ($vendorsMappedToStores as $item) {
            try {
                $storeIds = explode(',', $item->site_map);
                foreach ($storeIds as $id) {
                    if ((int)$id !== 0) {
                        $storeIdForCurrentEnvironment = $this->mapStoreId((int)$id);
                        if ($storeIdForCurrentEnvironment) {
                            ShopifyStoreVendor::updateOrCreate([
                                'vendor_id' => $item->id,
                                'store_id'  => $storeIdForCurrentEnvironment,
                            ]);
                        }
                    }
                }
            } catch (\Exception $exception) {
                Log::error('Vendor to shopify stores mapping failed. Vendor_id: '
                    . $item->vendor_id . '; ' . $exception->getMessage());
            }
        }
    }

    private function mapStoreId($storeId)
    {
        $id = null;
        switch ($storeId) {
            case 1:
                $id = $this->option('walkingcoId'); // todo replace with option
                break;
            case 3:
                $id = $this->option('footsmartId');
                break;
        }

        return $id;
    }
}
