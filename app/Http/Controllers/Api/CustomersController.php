<?php

namespace App\Http\Controllers\Api;

use App\Models\ChangesLog;
use App\Models\Image;
use App\Models\Review;
use App\Models\Variant;
use App\Services\Csv;
use Carbon\Carbon;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Services\Customers\CustomersInterface;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class CustomersController extends Controller
{
    /**
     * @var CustomersInterface
     */
    private $customers;

    /**
     * @var array
     */
    private const CUSTOMER_LEVELS = [
        'ELIT' =>  'Elite (ELIT)',
        'RWDP' => 'Plus (RWDP)',
        'TWCR' => 'Rewards (TWCR)'
    ];

    /**
     * CustomersController constructor.
     * @param CustomersInterface $customers
     */
    public function __construct(CustomersInterface $customers)
    {
        $this->customers = $customers;
    }

    private function json($data, $code = 200)
    {
        return response()->json( $data, $code);
    }


    public function index(Request $request)
    {
        try {
            $customers = $this->customers->getCustomers($request->all());
            return $this->json($customers, 200);
        } catch (\Exception $e) {
            return $this->json([
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function show($id)
    {
        try {
            $customer = $this->customers->getCustomer($id);
            $reviews = Review::where(['email' => $customer->email])->with('product')->get();
            $skus = [];
            if (!property_exists($customer, 'orders')) {
                $customer->orders = [];
            }
            $customer->orders = $this->prepareCustomerOrders($customer->orders);
            foreach ($customer->orders as $order) {
                foreach ($order->line_items as $item) {
                    $skus[] = $item->sku;
                }
            }

            $lineItemsInfo = Variant::getLineItemInfoBySkus($skus);
            foreach ($customer->orders as &$order) {
                foreach ($lineItemsInfo as $lineItemInfo) {
                    foreach ($order->line_items as $item) {
                        if ($item->sku === $lineItemInfo->sku) {
                            $item->image_src = Image::getLink($lineItemInfo->image_1);
                            $item->brand_name = $lineItemInfo->brand_name ?? '';
                            $item->gtin = $lineItemInfo->gtin ?? '';
                        }
                    }
                }
            }
            $customer->human_time_diff = $customer->created_at ? Carbon::createFromTimeString($customer->created_at)
                ->longAbsoluteDiffForHumans(Carbon::now()) : null;

            $customer->level = self::CUSTOMER_LEVELS[$customer->level] ?? $customer->level;

            return $this->json([
                'customer'  => $customer,
                'reviews'   => $reviews
            ]);
        } catch (\Exception $e) {
            return $this->json([
                'error' => $e->getMessage()
            ], 500);
        }
    }

    private function prepareCustomerOrders($orders)
    {
        $gtins = [];
        foreach ($orders as $order) {
            foreach ($order->line_items as $item) {
                if ((empty($item->sku) || empty($item->product_title)) && !empty($item->gtin)) {
                    $gtins[] = $item->gtin;
                }
            }
        }

        if (!empty($gtins)) {
            $variants = Variant::getSkuAndProductName($gtins);
            foreach ($orders as &$order) {
                foreach ($order->line_items as &$item) {
                    if ((empty($item->sku) || empty($item->product_title)) && !empty($item->gtin)) {
                        if (! Str::startsWith($item->gtin, '00')) {
                            $item->gtin = '00'.$item->gtin;
                        }
                        $item->sku = $variants[$item->gtin]['sku'] ?? '';
                        $item->product_title = $variants[$item->gtin]['product_name'] ?? '';
                    }
                }
            }
        }

        return $orders;
    }

    public function adjustRewardPoints($id, Request $request)
    {
        try {
            $response = $this->customers->adjustRewardPoints($id, $request->all());

            ChangesLog::query()->insert([
                'ids' => $response->id,
                'user_id' => backpack_user()->id,
                'table_name' => 'customer_entity',
            ]);

            return $this->json($response);
        } catch (\Exception $e) {
            return $this->json([
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function store(Request $request)
    {
        try {
            $customer = $this->customers->createCustomer($request->all());

            ChangesLog::query()->insert([
                'ids' => $customer->id,
                'user_id' => backpack_user()->id,
                'table_name' => 'customer_entity',
            ]);

            return $this->json($customer, 201);
        } catch (\Exception $e) {
            return $this->json([
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function update(Request $request, $id)
    {
        try {
            $customer = $this->customers->updateCustomer($id, $request->all());

            ChangesLog::query()->insert([
                'ids' => $customer->id,
                'user_id' => backpack_user()->id,
                'table_name' => 'customer_entity',
            ]);

            return $this->json($customer);
        } catch (\Exception $e) {
            return $this->json([
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function offlineStores()
    {
        try {
            $stores = $this->customers->getOfflineStores();
            return $this->json($stores);
        } catch (\Exception $e) {
            return $this->json([
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function updateRewardCertificateStatus($id, Request $request)
    {
        try {
            $response = $this->customers->updateRewardCertificateStatus($id, $request->all());

            ChangesLog::query()->insert([
                'ids' => $response->certificate->id,
                'user_id' => backpack_user()->id,
                'table_name' => 'rewards_certificates',
            ]);

            return $this->json($response);
        } catch (\Exception $e) {
            return $this->json([
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function cancelRewardCertificates($id, Request $request){
        try {
            $this->customers->cancelRewardCertificates($id, $request->all());
            return $this->json([]);
        } catch (\Exception $e) {
            return $this->json([
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function createRewardCertificate(Request $request)
    {
        try {
            $certificate = $this->customers->createRewardCertificate($request->all());

            ChangesLog::query()->insert([
                'ids' => $certificate->id,
                'user_id' => backpack_user()->id,
                'table_name' => 'rewards_certificates',
            ]);

            return $this->json($certificate);
        } catch (\Exception $e) {
            return $this->json([
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function handleSubscribers(Request $request, Csv $csv)
    {
        try {
            $emails = [];
            $file = $request->file('subscribers');
            $csv->initReader($file->path());
            $csv->read(function ($rows) use (&$emails) {
                foreach ($rows->getRecords() as $item) {
                    $emails[] = key_exists('Email', $item) ? $item['Email'] : $item['email'];
                }
            });

            if (empty($emails)) {
                return response()->json('Empty file uploaded');
            }

            $response = $this->customers->subscribers([
                'storeId' => $request->get('storeId'),
                'action' => $request->get('action'),
                'emails' => $emails,
            ]);

            return response()->json([
                'message' => $response
            ]);
        } catch (\Exception $exception) {
            Log::error($exception->getMessage());
            return response()->json([
                'message' => 'Handling of subscribers failed'
            ], 500);
        }
    }

    public function searchCustomersForMerging(Request $request) : \Illuminate\Http\JsonResponse
    {
        $emails = $request->validate([
            'old' => 'required|email',
            'new' => 'required|email'
        ]);

        $customers = $this->customers->getCustomersForMerging($emails);

        return response()->json($customers);
    }

    public function mergeCustomers(Request $request) : \Illuminate\Http\JsonResponse
    {
        try {
            $customers = $this->customers->mergeCustomers($request->all());

            return response()->json($customers);
        } catch (\Exception $exception) {
            throw new \Exception($exception->getMessage());
        }

    }
}
