<?php

namespace App\Http\Controllers\Api;

use App\Models\Image;
use Illuminate\Http\Request;
use Illuminate\Contracts\Filesystem\Factory;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Controller;

class SubscriptionImagesController extends Controller
{
    /**
     * @var Factory
     */
    private $storage;

    /**
     * SubscriptionImagesController constructor.
     *
     * @param Factory $storage
     */
    public function __construct(
        Factory $storage
    )
    {
        $this->storage = $storage->disk('s3');
    }

    public function saveImage(Request $request)
    {
        if (!$request->has('image')) {
            return response()->json([
                'error' => 'Image loading was failed.',
            ], 500);
        }

        try {
            $driver = $this->storage->getDriver();
            $imageFile = $request->file('image');
            $path = 'subscription-images/'.Carbon::now()->timestamp.'.'.$imageFile->getClientOriginalExtension();
            $response = $driver->put($path, file_get_contents($imageFile), ['visibility' => 'public']);
            if(!$response) {
                throw new \Exception('problem with uploading an image to s3');
            }
            $imgUrl = Image::getBaseUrlS3().$path;

            return response()->json([
                'message' => 'Image upload successfully!',
                'imgUrl'  => $imgUrl
            ]);
        } catch (\Exception $exception) {
            Log::error('Image storing to s3 was failed: '.$exception->getMessage());

            return response([
                'message' => $exception->getMessage(),
            ], 500);
        }
    }

    public function deleteImage(Request $request)
    {
        try {
            $urlParts = explode('subscription-images', $request->url);
            $this->storage->getDriver()->delete('subscription-images'.$urlParts[1]);
            return response()->json([
                'message' => 'Image deleted successfully!'
            ]);
        } catch (\Exception $e) {
            Log::error('Delete image from s3 was failed: '.$e->getMessage());
            return response([
                'message' => $e->getMessage(),
            ], 500);
        }
    }
}
