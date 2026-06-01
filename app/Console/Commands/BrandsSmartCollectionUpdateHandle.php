<?php

namespace App\Console\Commands;

use App\Models\ResolvedRedirect;
use App\Models\ShopifyStore;
use App\Services\Logger\Logger;
use App\Services\Shopify\Api;
use Illuminate\Console\Command;

class BrandsSmartCollectionUpdateHandle extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'brands:update-handle {--domain=}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Update handles for smart collections';
    /**
     * @var Api
     */
    private $api;
    /**
     * @var Logger
     */
    private $log;

    /**
     * Create a new command instance.
     *
     * @param Api    $api
     * @param Logger $log
     */
    public function __construct(Api $api, Logger $log)
    {
        parent::__construct();
        $this->api = $api;
        $this->log = $log;
    }

    /**
     * Execute the console command.
     *
     */
    public function handle()
    {
        $this->info('Smart collection updated is started');

        /** @var ShopifyStore $shop */
        $shop = ShopifyStore::getByShopifyDomain($this->option('domain'));
        if (!$shop) {
            $this->log->error('Shop was not found');
            return;
        }

        try {
            $this->api->setCredentials($shop->myshopify_domain, $shop->getToken());
            $this->api->getClient()->eachPage('smart_collections', function ($collections) use ($shop) {
                foreach ($collections as $collection) {
                    try {
                        $newHandle = $this->updateCollectionHandle($collection);

                        if ($newHandle) {
                            ResolvedRedirect::create([
                                'store_id' => $shop->id,
                                'from' => '/collections/'.$collection->handle,
                                'to' => '/collections/'.$newHandle,
                            ]);
                        }
                    } catch (\Exception $exception) {
                        $this->log->error($exception->getMessage());
                    }
                }
            }, ['fields' => 'id,handle,title']);
        } catch (\Exception $exception) {
            $this->log->error($exception->getMessage());
        }

        $this->info('Smart collection updated is finished');
    }

    /**
     * @param $collection
     *
     * @return string|null
     * @throws \Exception
     */
    private function updateCollectionHandle($collection)
    {
        if (strpos($collection->title, ':: BRAND ::') === 0 &&
            strpos($collection->handle, 'brand-') !== 0) {
            $updatedCollection = $this->api->getClient()->put('smart_collections/'.$collection->id, [
                'smart_collection' => [
                    'id' => $collection->id,
                    'handle' => 'brand-'.$collection->handle
                ],
            ]);

            return $updatedCollection->handle;
        }

        return null;
    }
}
