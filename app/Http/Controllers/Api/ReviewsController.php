<?php

namespace App\Http\Controllers\Api;

use App\Helpers\Command;
use App\Mail\ReviewCreatedNotification;
use App\Models\Review;
use App\Models\StoreProduct;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Mail\Mailer;
use Illuminate\Support\Facades\Mail;
use App\Services\Logger\Reviews as Logger;

class ReviewsController extends Controller
{
    /**
     * @var Request
     */
    private $request;
    private $config;

    public function __construct(Request $request, Repository $config)
    {
        $this->request = $request;
        $this->config = $config;
    }

    public function index() : JsonResponse
    {
        $reviews = Review::getByParams($this->request->all());

        return response()->json($reviews);
    }

    public function getReviewsForStorefront(Request $request)
    {
        $storeProduct = StoreProduct::getByShopifyId($request->get('product_id'));
        if(!$storeProduct || empty($storeProduct->product->clsvensty))
            throw new \Exception('Product not found');
        $reviews = Review::getReviewsForStoreFront(
            $storeProduct->product->clsvensty,
            $request->get('page'),
            $request->get('limit')
        );
        return response()->json($reviews);
    }

    public function show($id) : JsonResponse
    {
        $review = Review::getReview($id);
        $reviewWithStoreProduct = Review::getReviewWithStoreProduct($id);

        return response()->json(['review' => $review, 'reviewWithStoreProduct' => $reviewWithStoreProduct]);
    }

    private function createReview($mail, $log)
    {
        try {
            $review = $this->validate($this->request, [
                'product_id' => 'required|string',
                'author' => 'required|string',
                'email' => 'required|email',
                'rating' => 'required|numeric',
                'title' => 'required|string',
                'body' => 'required|string',
            ]);

            $newReview = Review::createReview($review);

//            if ($newReview) {
//                $mail->send(new ReviewCreatedNotification('A new review has been posted in the store:', $newReview));
//            }

            Command::factory("reviews:sync --master_product_id={$newReview->product_id}")
                ->runInBackground();

            return response()->json([
                'success' => 'Review created successfully',
            ]);
        } catch (\Exception $e) {
            $log->error('Review creation failed: '.$e->getMessage());
            return response()->json([
                'success' => 'Something went wrong',
            ], 500);
        }

    }

    /**
     * @param Mailer $mail
     *
     * @return JsonResponse
     */
    public function create(Mailer $mail, Logger $log) : JsonResponse
    {
        if ($this->config->get('app.recaptcha_secret') && !is_null($this->request->get('recaptcha_response'))) {
            $recaptcha = $this->getReCaptcha();
            if ($recaptcha->success == true && $recaptcha->score >= 0.5 && $recaptcha->action == 'reviews') {
                return $this->createReview($mail, $log);
            } else {
                $error_output = "Something went wrong. Please try again later";
                return response()->json([
                    'error' => $error_output,
                ]);
            }
        } else {
            return $this->createReview($mail, $log);
        }
    }

    public function reportAsInappropriate($id)
    {
        try {
            /** @var Review $review */
            $review = Review::findOrFail($id);
            $review->update([
                'flagged' => true
            ]);

            return response()->json([
                'message' => 'Thank you for your feedback'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Something went wrong'
            ], 500);
        }
    }

    public function unflag() : JsonResponse
    {
        Review::unflag(
            $this->request->get('ids')
        );

        $reviews = Review::getByIds($this->request->get('ids'));
        foreach ($reviews as $review) {
            $masterProductId = $review->product->id;
            Command::factory("reviews:sync --master_product_id=$masterProductId")
                ->runInBackground();
        }


        return response()->json([
            'message' => 'Selected reviews unflagged',
        ]);
    }

    public function publish() : JsonResponse
    {
        Review::publish(
            $this->request->get('ids')
        );

        $reviews = Review::getByIds($this->request->get('ids'));
        foreach ($reviews as $review) {
            $masterProductId = $review->product->id;
            Command::factory("reviews:sync --master_product_id=$masterProductId")
                ->runInBackground();
        }

        return response()->json([
            'message' => 'Selected reviews published',
        ]);
    }

    public function unpublish() : JsonResponse
    {
        Review::unpublish(
            $this->request->get('ids')
        );

        $reviews = Review::getByIds($this->request->get('ids'));
        foreach ($reviews as $review) {
            $masterProductId = $review->product->id;
            Command::factory("reviews:sync --master_product_id=$masterProductId")
                ->runInBackground();
        }

        return response()->json([
            'message' => 'Selected reviews unpublished',
        ]);
    }

    public function update($id) : JsonResponse
    {
        Review::updateReview($id, $this->request->all());

        $review = Review::find($id);
        $reviewWithStoreProduct = Review::getReviewWithStoreProduct($id);
        Command::factory("reviews:sync --master_product_id={$review->product_id}")
            ->runInBackground();

        Mail::send('emails.reviews.reply',
            [
                'review' => $review,
                'product' => $review->product,
                'reviewWithStoreProduct' => $reviewWithStoreProduct
            ],
            function($message) use ($review) {
                $message->to($review->email)->subject('A new reply for your review');
        });


        return response()->json([
            'message' => 'Reply added to the review'
        ]);
    }

    public function destroy() : JsonResponse
    {
        $reviews = Review::getByIds($this->request->get('ids'));
        Review::deleteByIds($this->request->get('ids'));

        foreach ($reviews as $review) {
            $masterProductId = $review->product->id;
            Command::factory("reviews:sync --master_product_id=$masterProductId --is_delete=true")
                ->runInBackground();
        }

        return response()->json([
            'message' => 'Reviews deleted successfully',
        ]);
    }

    public function getProductReviewsStats($productId)
    {
        $stats = Review::getProductReviewsStats($productId);

        return response()->json($stats);
    }

    public function getReCaptcha()
    {
        $recaptcha_url = $this->config->get('app.recaptcha_url');
        $recaptcha_secret = $this->config->get('app.recaptcha_secret');
        $recaptcha_response = $this->request->get('recaptcha_response');
        $recaptcha = file_get_contents($recaptcha_url . '?secret=' . $recaptcha_secret . '&response=' . $recaptcha_response);
        return json_decode($recaptcha);
    }
}
