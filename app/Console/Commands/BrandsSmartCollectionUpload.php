<?php

namespace App\Console\Commands;

use App\Models\ShopifyStore;
use App\Models\ShopifyStoreCollection;
use App\Services\Logger\CollectionUpload as Logger;
use App\Services\StoreCollections\ShopifyCollection;
use Els\Shopify\Api;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class BrandsSmartCollectionUpload extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'brand-collections:upload {--domain=} {--limit=}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Upload custom collection for each brand';

    /** @var Api */
    private $api;
    /**
     * @var Logger
     */
    private $log;
    /**
     * @var ShopifyCollection
     */
    private $shopifyCollectionService;

    public function __construct()
    {
        parent::__construct();

    }

    /**
     * Execute the console command.
     *
     * @param Api               $api
     * @param ShopifyCollection $shopifyCollectionService
     * @param Logger            $log
     */
    public function handle(Api $api, ShopifyCollection $shopifyCollectionService, Logger $log)
    {
        $this->info('Command is running...');

        $this->api = $api;
        $this->shopifyCollectionService = $shopifyCollectionService;
        $this->log = $log;

        $shops = $this->option('domain') ? [ShopifyStore::getByShopifyDomain($this->option('domain'))]
            : ShopifyStore::getAllEnabled();
        foreach ($shops as $shop) {
           $this->handleShopCollections($shop);
        }

        $this->info('Command is finished.');
    }

    private function handleShopCollections(ShopifyStore $shop)
    {
        try {
            $vendors = $this->getStoreVendors($shop);
            $smartCollections = $this->getAllSmartCollections();
            $customCollections = $this->getAllCustomCollections();

            foreach ($vendors as $index => $vendor) {
                try {
                    if ($this->option('limit') && $this->option('limit') - 1 < $index) {
                        return;
                    }

                    $smCollection = $this->searchSmartCollection($smartCollections, $vendor);

                    /** @var ShopifyStoreCollection $customCollection */
                    $customCollection = $this->getLocalCustomCollection($shop->getId(), $vendor);

                    $storeCustomCollection = collect($customCollections)->filter(function($collection) use ($vendor) {
                        return $collection->title === ':: BRAND :: ' . strtoupper($vendor);
                    })->first();

                    if (!$smCollection) {
                        if (!$storeCustomCollection) {
                            $this->shopifyCollectionService->sync($customCollection);
                        }

                        continue;
                    }

                    // log collections with strange handle
                    if ($smCollection->handle !== 'brand-' . Str::slugShopifyHandle($vendor)) {
                        $this->log->info('Wrong handle', [
                            'title' => $smCollection->title,
                            'collection id' => $smCollection->id,
                            'domain' => $shop->getShopifyDomain(),
                        ]);
                        continue;
                    }

                    $this->api->delete("smart_collections/{$smCollection->id}");
                    $this->log->info('Smart collection deleted', [
                        'handle' => $smCollection->handle,
                        'title' => $smCollection->title,
                        'domain' => $shop->getShopifyDomain(),
                    ]);

                    if (!$storeCustomCollection) {
                        $this->shopifyCollectionService->sync($customCollection);
                    } else {
                        $this->log->info('Old handle for custom collection', [
                            'handle' => $storeCustomCollection->handle,
                            'domain' => $shop->getShopifyDomain(),
                        ]);
                        $this->shopifyCollectionService->updateCustomCollection($storeCustomCollection->id, [
                            'handle' => $smCollection->handle,
                            'body_html' => $smCollection->description,
                        ]);

                        $customCollection->setHandle($smCollection->handle)
                            ->setDescription($smCollection->body_html)->save();
                    }
                } catch (\Exception $exception) {
                	$this->log->error('Creating a new collection failed', [
                	    'error' => $exception->getMessage(),
                        'vendor' => $vendor,
                        'domain' => $shop->getShopifyDomain(),
                    ]);
                }
            }
        } catch (\Exception $exception) {
            $this->log->error('Getting collections failed: '.$exception->getMessage());
        }
    }

    /**
     * @param $smartCollections
     * @param $vendor
     *
     * @return |null
     */
    private function searchSmartCollection($smartCollections, $vendor)
    {
        foreach ($smartCollections as $collection) {
            if (strpos($collection->title, 'BRAND') !== false) {
                $title = substr($collection->title, 12);
                if (strtoupper($vendor) === $title) {
                    return $collection;
                }
            }
        }

        return null;
    }

    /**
     * @param ShopifyStore $shop
     *
     * @return array
     * @throws \Exception
     */
    private function getStoreVendors(ShopifyStore $shop) : array
    {
        $vendors = [];
        $this->api->setCredentials($shop->myshopify_domain, $shop->getToken());
        $queryParams = ['fields' => 'id,vendor'];

        $this->api->eachPage('products', function ($products) use (&$vendors) {
            foreach ($products as $product) {
                if ( ! in_array($product->vendor, $vendors)) {
                    $vendors[] = $product->vendor;
                }
            }
        }, $queryParams);

        return $vendors;
    }

    /**
     * @return array
     */
    private function getAllCustomCollections() : array
    {
        $collections = [];
        $this->api->eachPage('custom_collections', function($customCollections) use (&$collections) {
            $collections = array_merge($collections, $customCollections);
        });

        return $collections;
    }

    /**
     * @return array
     */
    private function getAllSmartCollections() : array
    {
        $collections = [];
        $this->api->eachPage('smart_collections', function($smartCollections) use (&$collections) {
            $collections = array_merge($collections, $smartCollections);
        });

        return $collections;
    }

    private function getLocalCustomCollection($shopId, $vendor)
    {
        $customCollection = ShopifyStoreCollection::getCollectionByShopIdAndTitle($shopId, ':: BRAND :: ' . strtoupper($vendor));
        if (!$customCollection) {
            $customCollection = ShopifyStoreCollection::createCopyOfSmartCollection($shopId, $vendor);
        }

        return $customCollection;
    }
}
