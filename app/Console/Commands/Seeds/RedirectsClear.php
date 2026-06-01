<?php

namespace App\Console\Commands\Seeds;

use App\Models\ResolvedRedirect;
use App\Models\ShopifyStore;
use App\Services\Logger\Redirects as Logger;
use Els\Shopify\Api;
use Illuminate\Console\Command;

class RedirectsClear extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'redirects:clear {--domain=}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Remove wrong redirects';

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
     * @param Api    $api
     * @param Logger $log
     *
     * @throws \Exception
     */
    public function handle(Api $api, Logger $log)
    {
        $this->info('Redirects clearing is started');

        /** @var ShopifyStore $store */
        $store = ShopifyStore::getByShopifyDomain($this->option('domain'));
        $api->setCredentials($store->getShopifyDomain(), $store->getToken());
        $wrongRedirects = ResolvedRedirect::query()
            ->where('store_id', $store->id)
            ->whereIn('from', ResolvedRedirect::query()
                ->select('to')
                ->where('store_id', $store->id)
                ->whereNull('shopify_redirect_id')
                ->get()
                ->pluck('to')
                ->toArray())
            ->get();

        /** @var ResolvedRedirect $redirect */
        foreach ($wrongRedirects as $redirect) {
            try {
                $redirectId = $redirect->getShopifyRedirectId();
                if (!empty($redirectId)) {
                    $api->delete('redirects/'.$redirectId);
                }
                $redirect->delete();
            } catch (\Exception $exception) {
                $log->error($exception->getMessage());
            }
        }

        $this->info('Redirects clearing is finished');
    }
}
