<?php

namespace App\Http\Controllers\Admin;

use App\Models\ShopifyStore;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Services\Subscriptions\SubscriptionsInterface;

class ShopifyStoresController extends Controller
{
    public function getWithPublicTokens(SubscriptionsInterface $subscriptions)
    {
        $stores = collect($subscriptions->getStoresWithPublicToken())->pluck('store_name')->toArray();

        return response()->json(ShopifyStore::whereIn('myshopify_domain', $stores)->get());
    }
}
