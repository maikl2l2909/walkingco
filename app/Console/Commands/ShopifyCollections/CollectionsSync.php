<?php

namespace App\Console\Commands\ShopifyCollections;

use App\Helpers\OS;
use App\Models\ShopifyStore;
use App\Models\ShopifyStoreCollection;
use App\Services\Logger\Collection;
use Illuminate\Config\Repository;
use Illuminate\Console\Command;

class CollectionsSync extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'collections:sync {--domain=} {--period=daily}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sync shopify collections with a given period';


    public function handle(Repository $config, Collection $logger)
    {
        $stores = ShopifyStore::getByDomainOrAllEnabled($this->option('domain'));
        $threadsMax = $config->get('app.collection_sync_threads_max');
        if(count($stores)){
            foreach ($stores as $store){
                try{
                    $collections = ShopifyStoreCollection::getNotSyncedForPeriod($store->id, $threadsMax, $this->option('period'));
                    if(count($collections)){
                        foreach ($collections as $collection){
                            $command = 'collection:sync --id='.$collection->id.' --push';
                            if(!OS::isCommandRunning($command)){
                                \App\Helpers\Command::factory($command)->runInBackground();
                            }
                        }
                    }
                }catch (\Exception $exception){
                    $logger->error('Store sync failed: ', [
                        'store' => $store->myshopify_domain,
                        'error' => $exception->getMessage()
                    ]);
                }
            }
        }else{
            $this->error('No stores found');
        }
    }
}
