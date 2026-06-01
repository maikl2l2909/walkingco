<?php

namespace App\Console\Commands;

use App\Models\ResolvedRedirect;
use App\Models\ShopifyStore;
use App\Services\Logger\CollectionRedirect as Logger;
use App\Services\Shopify\Api;
use Illuminate\Console\Command;

class SmartCollectionsResolveRedirects extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sm-collection:resolve {--domain=} {--sync} {--delete_after=}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Fix issues with redirects for smart collections';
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
        $this->info('Smart collections resolve redirects is started');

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
                        if (strpos($collection->title, ':: BRAND ::') === false) {
                            $this->deleteRedirects($collection);
                            $this->updateRedirects($collection);
                            $this->updateRedirectsFromTo($collection);
                        } else {
                            $this->deleteBrandCollectionRedirects($collection);
                            $this->updateBrandCollectionRedirects($collection);
                        }
                    } catch (\Exception $exception) {
                        $this->log->error($exception->getMessage());
                    }
                }
            }, ['fields' => 'id,handle,title']);
        } catch (\Exception $exception) {
            $this->log->error($exception->getMessage());
        }

        $this->info('Smart collections resolve redirects is finished');
    }

    /**
     * @param $collection
     *
     * @throws \Exception
     */
    private function deleteRedirects($collection) : void
    {
        $redirects = ResolvedRedirect::where('created_at', '>', $this->option('delete_after'))
            ->where('from', 'like', '%/collections/'.$collection->handle.'%')
            ->get();

        foreach ($redirects as $redirect) {
            try {
                $this->deleteShopifyRedirect($redirect);
            } catch (\Exception $exception) {
                $this->log->error($exception->getMessage());
            }
        }
    }

    /**
     * @param $collection
     *
     * @throws \Exception
     */
    private function updateRedirects($collection) : void
    {
        $redirects = ResolvedRedirect::where('created_at', '>', $this->option('delete_after'))
            ->where('to', 'like', '%/collections/brand-'.$collection->handle.'%')
            ->get();

        foreach ($redirects as $redirect) {
            try {
                $redirect->to = str_replace('/collections/brand-'.$collection->handle, '/collections/'.$collection->handle,
                    $redirect->to);
                $this->updateShopifyRedirect($redirect);
                $redirect->save();
            } catch (\Exception $exception) {
                $this->log->error($exception->getMessage());
            }
        }
    }

    /**
     * @param $collection
     *
     * @throws \Exception
     */
    private function updateRedirectsFromTo($collection)
    {
        $redirects = ResolvedRedirect::where('created_at', '>', $this->option('delete_after'))
            ->where('from', 'like', '%/collections/brand-'.$collection->handle.'%')
            ->get();

        foreach ($redirects as $redirect) {
            try {
                $redirect->to = str_replace('/collections/brand-'.$collection->handle,
                    '/collections/'.$collection->handle, $redirect->from);
                $this->updateShopifyRedirect($redirect);
                $redirect->save();
            } catch (\Exception $exception) {
                $this->log->error($exception->getMessage());
            }
        }
    }

    /**
     * @param $collection
     *
     * @throws \Exception
     */
    private function updateBrandCollectionRedirects($collection)
    {
        if (strpos($collection->handle, 'brand-') === 0) {
            $handle = str_replace('brand-', '', $collection->handle);
        } else {
            return;
        }

        $redirects = ResolvedRedirect::where('created_at', '>', $this->option('delete_after'))
            ->where('to', 'like', '%/collections/'.$handle.'%')
            ->get();

        foreach ($redirects as $redirect) {
            try {
                $redirect->to = str_replace('/collections/'.$handle,
                    '/collections/brand-'.$handle, $redirect->to);
                $this->updateShopifyRedirect($redirect);
                $redirect->save();
            } catch (\Exception $exception) {
                $this->log->error($exception->getMessage());
            }
        }
    }

    private function deleteBrandCollectionRedirects($collection)
    {
        if (strpos($collection->handle, 'brand-') !== 0) {
            return;
        }

        $redirects = ResolvedRedirect::where('created_at', '>', $this->option('delete_after'))
            ->where('from', 'like', '%/collections/'.$collection->handle.'%')
            ->get();

        /** @var ResolvedRedirect $redirect */
        foreach ($redirects as $redirect) {
            try {
                $this->deleteShopifyRedirect($redirect);
            } catch (\Exception $exception) {
                $this->log->error($exception->getMessage());
            }
        }
    }

    /**
     * @param ResolvedRedirect $redirect
     *
     * @throws \Exception
     */
    private function deleteShopifyRedirect(ResolvedRedirect $redirect)
    {
        if ($this->option('sync')) {
            $this->api->getClient()->delete('redirects/'.$redirect->shopify_redirect_id);
        }

        $this->log->info('DELETE', [
            'shopify_redirect_id' => $redirect->shopify_redirect_id,
            'from' => $redirect->from,
            'to' => $redirect->to,
        ]);

        $redirect->delete();
    }

    /**
     * @param $redirect
     *
     * @throws \Exception
     */
    private function updateShopifyRedirect($redirect)
    {
        if ($this->option('sync')) {
            $this->api->getClient()->put('redirects/'.$redirect->shopify_redirect_id, [
                'redirect' => [
                    'id' => $redirect->shopify_redirect_id,
                    'target' => $redirect->to
                ]
            ]);
        }

        $this->log->info('UPDATE', [
            'shopify_redirect_id' => $redirect->shopify_redirect_id,
            'from' => $redirect->from,
            'to' => $redirect->to,
        ]);
    }
}
