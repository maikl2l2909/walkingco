<?php

namespace App\Console\Commands\Reviews;

use App\Models\Review;
use App\Models\ShopifyStore;
use App\Models\StoreProduct;
use App\Services\Logger\ReviewsSync as Logger;
use Carbon\Carbon;
use Els\Shopify\Api;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class ReviewsSync extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'reviews:sync {--domain=} {--master_product_id=} {--is_delete=false}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Reviews sync';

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
     */
    public function handle(Api $api, Logger $log)
    {
        $shops = $this->option('domain') ? [ShopifyStore::getByShopifyDomain($this->option('domain'))]
            : ShopifyStore::getAllEnabled();

        foreach ($shops as $shop) {
            try{
                $api->setCredentials($shop->myshopify_domain, $shop->getToken());

                $query = StoreProduct::select(['store_products.product_id', 'store_products.id', 'store_products.reviews_synced_at'])
                    ->join('master_products as mp', 'mp.id', '=', 'store_products.product_id')
                    ->join('reviews as r', 'r.clsvensty', '=', 'mp.clsvensty')
                    ->where('store_products.store_id', $shop->id)
                    ->groupBy('store_products.id')
                ;

                if ($this->option('master_product_id')) {
                    $query->where('mp.id', $this->option('master_product_id'));
                }

                if (!filter_var($this->option('is_delete'), FILTER_VALIDATE_BOOLEAN)) {
                    $query->havingRaw('MAX(r.updated_at) > COALESCE(store_products.reviews_synced_at, 0)');
                }

                $storeProductIds = $query
                    ->pluck('store_products.id')
                    ->toArray();

                $chunkedStoreProductIds = array_chunk($storeProductIds, 250);

                foreach ($chunkedStoreProductIds as $groupStoreProductIds) {
                    $storeProducts = StoreProduct::getByIdsWithProducts($groupStoreProductIds);
                    foreach ($storeProducts as $storeProduct) {
                        try{
                            $this->updateReviewsInShopify($api, $storeProduct, $log);
                        }catch (\Exception $e){
                            $log->error('Store product '.$storeProduct->id.' reviews sync failed: '. $e->getMessage());
                        }
                    }
                }
            }catch (\Exception $e){
                $log->error('Reviews sync '.$shop->myshopify_domain.' failed: '. $e->getMessage());
            }
        }
    }

    private function updateReviewsInShopify(Api $api, $storeProduct, Logger $log)
    {
        $reviewsData = [];
        $ratingCount = $storeProduct->product->reviews->count();
        $ratingSum = $storeProduct->product->reviews->sum('rating');
        $i = 0;
        foreach ($storeProduct->product->reviews as $review) {
            $reviewsData[] = [
                "id" => $review->id,
                "author" => $review->author,
                "rating" => $review->rating,
                "title" => $review->title,
                "body" => $review->body,
                "reply" => $review->reply,
                "posted_at" => $review->posted_at,
                "replied_at" => $review->replied_a,
            ];
            if (++$i == 5) break;
        }

        try {
            if (!empty($storeProduct->shopify_product_id)) {
                $api->post('products/' . $storeProduct->shopify_product_id. '/metafields', [
                    'metafield' => [
                        'key' => 'reviews',
                        'namespace' => 'twc',
                        'value_type' => 'json_string',
                        'value' => json_encode([
                            'product_id' => $storeProduct->shopify_product_id,
                            'reviews' => $reviewsData,
                            'count' => $ratingCount,
                            'rating' => $ratingCount > 0 ? round($ratingSum / $ratingCount, 1) : 0,
                        ])
                    ],
                ]);

                StoreProduct::where('id', '=', $storeProduct->id)
                    ->update(['reviews_synced_at' => Carbon::now()]);
            }
        } catch (\Exception $exception) {
            $log->error('Reviews sync failed.', [
                'Shopify product ID' => $storeProduct->shopify_product_id,
                'Error message' => $exception->getMessage()
            ]);
        }
    }
}
