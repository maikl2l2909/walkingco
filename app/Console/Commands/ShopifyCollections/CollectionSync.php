<?php

namespace App\Console\Commands\ShopifyCollections;

use App\Models\ShopifyStoreCollection;
use App\Services\StoreCollections\Products;
use App\Services\StoreCollections\ShopifyCollection;
use Illuminate\Console\Command;
use App\Services\Logger\Collection as Logger;

class CollectionSync extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'collection:sync {--id=} {--push}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Update store collection & sync on shopify collection';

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
     * @param ShopifyCollection $shopifyCollectionService
     * @param Products $productsService
     * @param Logger $logger
     */
    public function handle(ShopifyCollection $shopifyCollectionService, Logger $logger)
    {
        if ( ! $this->hasOption('id')) {
            $this->error('Id is mandatory');
            return;
        }

        try{
            $collection = ShopifyStoreCollection::findOrFail($this->option('id'));
            if($this->option('push')){
                echo 'test';
                $shopifyCollectionService->sync($collection);
            }
            $collection->setLastSyncedAt(now());
            $collection->save();

        } catch (\Exception $exception) {
            $collection->setLastFailedAt(now());
            $collection->save();
            $logger->error('Collection '.$this->option('id').' sync was failed', [
                'Error message' => $exception->getMessage()
            ]);
        }
    }
}
