<?php

namespace App\Models;

use App\Services\Logger\Redirects;
use App\Services\RedirectSearch;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;

/**
 * Class ResolvedRedirect
 *
 * @package App\Models
 * @property $id
 * @property $store_id
 * @property $from
 * @property $to
 * @property $shopify_redirect_id
 * @property $created_at
 * @property $updated_at
 *
 * @mixin Builder
 */
class ResolvedRedirect extends Model
{
    protected static $unguarded = true;

    public static function resolveRedirect(string $oldUrl, RedirectSearch $search, $store)
    {
        if ($oldUrl === '/' || $oldUrl === '/cart') {
            return null;
        }

        if ($oldUrl === '(other)' || $oldUrl === '/cart/checkout' || strpos($oldUrl, '.htm') !== false) {
            $newUrl = '/';
        } else if (strpos($oldUrl, '/shoe_store/') !== false) {
            $newUrl = '/apps/store-locator';
        } else if ($oldUrl === '/brands') {
            $newUrl = '/pages/brands';
        } else if (strpos($oldUrl, '/account/') !== false) {
            $newUrl = '/account';
        } else if ($oldUrl === '/info/rewards') {
            $newUrl = '/pages/rewards-program';
        } else if ($oldUrl === '/info/faq') {
            $newUrl = '/pages/faq';
        } else if ($oldUrl === '/info/contact') {
            $newUrl = '/pages/contact-us';
        } else if ($oldUrl === '/info/careers') {
            $newUrl = '/pages/careers';
        } else if ($oldUrl === '/info/aboutus') {
            $newUrl = '/pages/about-us';
        } else if ($oldUrl === '/info/guarantee') {
            $newUrl = '/pages/our-guarantee';
        } else if ($oldUrl === '/info/privacypolicy') {
            $newUrl = '/pages/privacy-policy';
        } else if (strpos($oldUrl, '/info/') !== false) {
            $newUrl = '/';
        } else if (strpos($oldUrl, '/pages/unsubscribecm') !== false) {
            $newUrl = '/pages/unsubscribe';
        } else if ($oldUrl === '/deals-coupons') {
            $newUrl = '/pages/deals-and-coupons';
        } else if (strpos($oldUrl, '/c/') !== false) {
            $newUrl = $search->resolveCollectionUrl($store->id, $oldUrl);
        } else if (strpos($oldUrl, '/collections/') !== false) {
            $newUrl = $search->resolveNewCollectionUrl($store->id, $oldUrl);
        } else if (strpos($oldUrl, '/p/') !== false) {
            $productRedirect = ProductRedirect::getProductRedirect($oldUrl, $store->id);
            if (!$productRedirect) {
                [, , $url] = explode('/', $oldUrl);
                if (!empty($url)) {
                    $newUrl = $search->resolveCollectionUrl($store->id, '/c/' . $url);
                } else {
                    $newUrl = '/collections/all';
                }
            } else {
                $newUrl = $productRedirect;
            }
        } elseif (strpos($oldUrl, '/shop_by_brand/') !== false) {
            $newUrl = $search->resolveCollectionUrl($store->id, str_replace('shop_by_brand', 'c', $oldUrl));
        } else {
            [, $url] = explode('/', $oldUrl);
            if (!empty($url)) {
                $newUrl = $search->resolveCollectionUrl($store->id, '/c/' . $url);
            } else {
                $newUrl = '/';
            }
        }

        $newUrlWithoutPlus = str_replace('+', '%20', $newUrl);
        return self::whereNull('shopify_redirect_id')
            ->updateOrCreate(['from' => $oldUrl, 'store_id' => $store->id], ['to' => $newUrlWithoutPlus]);
    }

    public static function getChunkedRedirects(Callable $callback, $storeId, $limit)
    {
        $query = self::whereNull('shopify_redirect_id')
            ->where('store_id', $storeId);

        if (!empty($limit)) {
            $result = $query->take($limit)->get();
            return $callback($result);
        }

        return $query->chunk(500, $callback);
    }

    public static function getShopifyRedirectsByIds($storeId, $shopifyRedirects)
    {
        return self::select('shopify_redirect_id', 'to')
            ->where('store_id', $storeId)
            ->whereIn('shopify_redirect_id', $shopifyRedirects)
            ->get();
    }


    public static function normalizeUrl(string $url): string
    {
        if (strpos($url, '/p/') === false) {
            [$url] = explode('?', $url);
        }

        $parts = parse_url($url);
        $url = $parts['path']. (!empty($parts['query']) ? '?'.$parts['query'] : '');

        return $url;
    }

    /**
     * @param array $row
     * @param $storeId
     * @return ResolvedRedirect|Model
     */
    public static function addUnresolved(array $row, $storeId)
    {
        $fromUrl = reset($row);
        $fromUrl = self::normalizeUrl($fromUrl);
        $redirect = self::firstOrNew([
            'store_id' => $storeId,
            'from' => $fromUrl
        ]);
        if($redirect && !empty($redirect->shopify_redirect_id))
            return $redirect;

        $redirect->save();
        return $redirect;
    }

    public function getShopifyRedirectId()
    {
        return $this->shopify_redirect_id;
    }
}
