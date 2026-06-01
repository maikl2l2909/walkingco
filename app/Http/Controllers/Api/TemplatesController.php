<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Services\Customers\CustomersInterface;
use Illuminate\Http\JsonResponse;

/**
 * Class TemplatesController
 * @package App\Http\Controllers\Api
 */
class TemplatesController extends Controller
{
    /**
     * @var CustomersInterface
     */
    private $customers;

    /**
     * CustomersController constructor.
     * @param CustomersInterface $customers
     */
    public function __construct(CustomersInterface $customers)
    {
        $this->customers = $customers;
    }

    /**
     * @param $data
     * @param int $code
     * @return JsonResponse
     */
    private function json($data, $code = 200): JsonResponse
    {
        return response()->json($data, $code);
    }

    /**
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $templates = $this->customers->getTemplates($request->all());
            return $this->json($templates);
        } catch (\Exception $e) {
            return $this->json([
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * @param $id
     * @return JsonResponse
     */
    public function show($id)
    {
        try {
            $template = $this->customers->getTemplate($id);
            return $this->json($template);
        } catch (\Exception $e) {
            return $this->json([
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * @param Request $request
     * @param $id
     * @return JsonResponse
     */
    public function update(Request $request, $id): JsonResponse
    {
        try {
            $template = $this->customers->updateTemplate($id, $request->all());
            return $this->json($template);
        } catch (\Exception $e) {
            return $this->json([
                'error' => $e->getMessage()
            ], 500);
        }
    }
}