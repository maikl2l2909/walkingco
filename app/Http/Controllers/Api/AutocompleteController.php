<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\AutocompleteRequest;
use App\Models\StoreProduct;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Exception;

/**
 * Class AutocompleteController
 * @package App\Http\Controllers\Api
 */
class AutocompleteController extends Controller
{
    /**
     * @var StoreProduct
     */
    private $storeProduct;

    /**
     * @var AutocompleteRequest
     */
    private $request;

    /**
     * AutocompleteController constructor.
     * @param AutocompleteRequest $request
     * @param StoreProduct $storeProduct
     */
    public function __construct(AutocompleteRequest $request, StoreProduct $storeProduct)
    {
        $this->request = $request;
        $this->storeProduct = $storeProduct;
    }

    /**
     * @return JsonResponse
     */
    public function index(): JsonResponse
    {
        try {
            $message = $this->storeProduct->getAutocompleteOptions($this->request->field, $this->request->store_id);
            $code = 200;
        } catch (Exception $e) {
            $message = $e->getMessage();
            $code = $e->getCode();
        }
        return response()->json($message, $code);
    }
}
