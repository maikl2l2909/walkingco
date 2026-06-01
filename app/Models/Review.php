<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class Review extends Model
{
    protected static $unguarded = true;

    public function product() : BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function productByClsvensty()
    {
        return $this->belongsTo(Product::class, 'clsvensty', 'clsvensty');
    }

    public static function getByParams(array $params)
    {
        $query = self::query()->select('r.*')
            ->from('reviews as r')
            ->with('product')
            ->join('master_products as mp', 'mp.clsvensty', '=','r.clsvensty');

        if (isset($params['status'])) {
            if ($params['status'] !== 'all' && $params['status'] !== 'flagged') {
                $query->where('status', $params['status']);
            }
            if ($params['status'] === 'flagged') {
                $query->where('flagged', true);
            }
        }

        if (isset($params['product_id'])) {
            $query->where('mp.id', $params['product_id']);
        }

        if (isset($params['query'])) {
            $query->where(function ($innerQuery) use ($params) {
                $innerQuery->where('title', 'like', '%'.$params['query'].'%')
                    ->orWhere('email', 'like', '%'.$params['query'].'%')
                    ->orWhere('mp.product_name', 'like', '%'.$params['query'].'%')
                    ->orWhere('mp.clsvenstyclr', 'like', '%'.$params['query'].'%');
            });
        }

        if (isset($params['page']) && isset($params['limit'])) {
            $query->offset($params['limit'] * ($params['page'] - 1))
                ->take($params['limit']);
        }
        $query->groupBy('r.id')->orderBy('r.posted_at', 'DESC');

        return $query->get();
    }

    public static function getReviewsForStoreFront($clsvensty, $page = 1, $limit = 5)
    {
        $query = self::query()->select('r.id', 'rating', 'title', 'body', 'reply', 'author', 'posted_at', 'replied_at')
            ->from('reviews as r')
            ->where('status', 'published')
            ->where('clsvensty', $clsvensty)
            ->orderBy('r.posted_at', 'DESC')
            ->offset($limit * ($page - 1))
            ->take($limit);

        return $query->get();
    }

    public static function unflag(array $ids)
    {
        return self::whereIn('id', $ids)
            ->update([
                'flagged' => false,
            ]);
    }

    public static function publish(array $ids)
    {
        return self::whereIn('id', $ids)
            ->update([
                'status' => 'published',
            ]);
    }

    public static function unpublish(array $ids)
    {
        return self::whereIn('id', $ids)
            ->update([
                'status' => 'unpublished',
            ]);
    }

    public static function getByIds(array $ids)
    {
        return self::whereIn('reviews.id', $ids)
            ->get();
    }

    public static function updateReview($id, array $review)
    {
        return self::where('id', $id)
            ->update($review);
    }

    public static function deleteByIds(array $ids)
    {
        return self::whereIn('id', $ids)
            ->delete();
    }

    public static function getReviewWithStoreProduct($id)
    {
        return self::select('r.*', 'ss.name as store_name', 'ss.myshopify_domain', 'sp.shopify_handle')
            ->from('reviews as r')
            ->join('store_products as sp', 'sp.id', '=', 'r.original_store_product_id')
            ->join('shopify_stores as ss', 'sp.store_id', '=', 'ss.id')
            ->where('r.id', $id)
            ->first();
    }

    public static function getReview($id)
    {
        $review = self::select('r.*', 'mp.product_name', 'i.image_1', 'rr.total', 'rr.avg_rating')
            ->from('reviews as r')
            ->with('product.storeProducts.store')
            ->join('master_products as mp', 'mp.id', '=', 'r.product_id')
            ->leftJoin('images as i', 'i.clsvenstyclr', '=', 'mp.ip_clsvenstyclr')
            ->join(DB::raw("(select count(id) as total, avg(rating) as avg_rating, product_id from reviews group by product_id) rr"),
                function ($join) {
                    $join->on('rr.product_id', '=', 'mp.id');
                })
            ->where('r.id', $id)
            ->first();

        $review->image_1 = Image::getLink($review->image_1);

        return $review;
    }

    public static function getProductReviewsStats($id)
    {
        $product = self::selectRaw("
            i.image_1
            , mp.product_name
            , ROUND(avg(r.rating), 2) as avg_rating
            , sum(IF(r.status = 'published',1,0)) as published
            , sum(IF(r.status = 'unpublished',1,0)) as unpublished
            , sum(IF(r.status = 'spam',1,0)) as spam
            , sum(IF(r.flagged,1,0))as flagged"
        )
            ->from('master_products as mp')
            ->join('reviews as r', 'r.clsvensty', '=', 'mp.clsvensty')
            ->join('images as i', 'i.clsvenstyclr', '=', 'mp.ip_clsvenstyclr')
            ->groupBy('mp.id', 'i.image_1')
            ->where('mp.id', $id)
            ->first();

        if ($product === null) {
            return null;
        }

        $product->image_1 = Image::getLink($product->image_1);

        return $product;
    }

    public static function createReview(array $review)
    {
        /** @var StoreProduct $storeProduct */
        $storeProduct = StoreProduct::getByShopifyId($review['product_id']);
        $masterProduct = Product::find($storeProduct->product_id);

        $review['product_id'] = $storeProduct->getProductId();
        $review['original_store_product_id'] = $storeProduct->getId();
        $review['status'] = config('app.product_reviews_published') ? 'published' : 'unpublished';
        $review['posted_at'] = Carbon::now();
        $review['title'] = htmlentities($review['title'], ENT_QUOTES);
        $review['body'] = htmlentities($review['body'], ENT_QUOTES);
        $review['author'] = htmlentities($review['author'], ENT_QUOTES);
        $review['clsvensty'] = $masterProduct->getClsvensty();

        return self::create($review);
    }

    public static function getByReview(array $review)
    {
        $review = self::where('title', $review['title'])
            ->where('email', $review['email'])
            ->where('clsvensty', $review['clsvensty'])
            ->first();

        return $review;
    }

    public static function getByClsvensty(string $clsvensty) : Collection
    {
       return self::query()->where('clsvensty', $clsvensty)->get();
    }
}
