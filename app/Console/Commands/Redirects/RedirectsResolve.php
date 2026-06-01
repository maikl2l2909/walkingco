<?php

namespace App\Console\Commands\Redirects;

use App\Models\ResolvedRedirect;
use App\Models\ShopifyStore;
use App\Services\Logger\Redirects as Logger;
use App\Services\RedirectSearch;
use App\Services\Shopify;
use Illuminate\Console\Command;

/**
 * Class RedirectImports
 * @package App\Console\Commands
 */
class RedirectsResolve extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'redirects:resolve {--domain=} {--isResolved}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Resolve redirects';

    /**
     * @param RedirectSearch $search
     * @param Shopify $shopify
     * @param Logger $logger
     */
    public function handle(RedirectSearch $search, Shopify $shopify, Logger $logger)
    {
        $domain = $this->option('domain');
        if ($domain) {
            $stores = [ShopifyStore::getByShopifyDomain( $domain)];
        } else {
            $stores = ShopifyStore::all();
        }

        foreach ($stores as $store) {
            try{
                $shopify->setStore($store);
                $oldUrls = ResolvedRedirect::select('from', 'id')
                    ->whereNull(['shopify_redirect_id'])
                    ->pluck('from', 'id')
                    ->toArray();

                foreach ($oldUrls as $id => $oldUrl) {
                    try {
                        if ($this->option('isResolved')) {
                            $redirect = ResolvedRedirect::find($id);
                            if (empty($redirect->to)) {
                                $redirect = ResolvedRedirect::resolveRedirect($oldUrl, $search, $store);
                            }
                        } else {
                            $redirect = ResolvedRedirect::resolveRedirect($oldUrl, $search, $store);
                        }

                        if ($redirect) {
                            $shopifyRedirect = $shopify->createRedirect($redirect);
                            $redirect->shopify_redirect_id = $shopifyRedirect->id;
                            $redirect->save();
                        }

                    } catch (\Exception $exception) {
                        $logger->error('Redirect for '.$oldUrl.' was not resolved. ', [
                            'Error message' => $exception->getMessage()
                        ]);
                    }
                }
            }catch (\Exception $exception){
                $logger->error('Getting redirects for resolution was failed for '.$store->myshopify_domain.'.', [
                    'Error message' => $exception->getMessage()
                ]);
            }
        }
    }
}