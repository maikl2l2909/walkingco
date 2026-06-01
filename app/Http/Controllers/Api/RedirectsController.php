<?php

namespace App\Http\Controllers\Api;

use App\Models\ResolvedRedirect;
use App\Models\ShopifyStore;
use App\Services\Logger\Redirects as Logger;
use App\Services\Shopify;
use App\Services\RedirectSearch;
use App\Http\Controllers\Controller;

class RedirectsController extends Controller
{
    private $logger;
    private $shopify;

    /**
     * RedirectsController constructor.
     *
     * @param Shopify $shopify
     * @param Logger  $logger
     */
    public function __construct(Shopify $shopify, Logger $logger)
    {
        $this->shopify = $shopify;
        $this->logger  = $logger;
    }

    /**
     * @param RedirectSearch $search
     */
    public function handleRedirect(RedirectSearch $search)
    {
        $path = request('url');
        try {

            if (strpos($path, '/p/') === false) {
                [$path] = explode('?', $path);
            }

            /** @var ShopifyStore $store */
            $store = ShopifyStore::getByShopifyDomain(request('domain'));
            /** @var ResolvedRedirect $redirect */
            $redirect = ResolvedRedirect::resolveRedirect($path, $search, $store);

            if ($redirect) {
                    $this->shopify->setStore($store);
                    $shopifyRedirect = $this->shopify->createRedirect($redirect);

                    $redirect->shopify_redirect_id = $shopifyRedirect->id;
                    $redirect->save();

            }
        } catch (\Exception $exception) {
            $this->logger->error('Creation of redirect failed. '.$path, [
                'Error message' => $exception->getMessage()
            ]);
        }
    }
}
