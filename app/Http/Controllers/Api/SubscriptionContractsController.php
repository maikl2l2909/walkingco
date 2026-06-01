<?php

namespace App\Http\Controllers\Api;

use App\Models\Variant;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Services\Subscriptions\SubscriptionsInterface;

class SubscriptionContractsController extends Controller
{
    /**
     * @var SubscriptionsInterface
     */
    private $subscriptions;

    /**
     * SubscriptionImagesController constructor.
     * @param SubscriptionsInterface $subscriptions
     */
    public function __construct(
        SubscriptionsInterface $subscriptions
    )
    {
        $this->subscriptions = $subscriptions;
    }

    public function getContracts(Request $request)
    {
        try {
            $contracts = $this->subscriptions->getContracts($request->all());
            foreach ($contracts as $contract) {
                for($i = 0; $i < count($contract->billing_attempts); $i++) {
                    $contract->billing_attempts[$i]->item = Variant::getBillingItemBySku($contract->billing_attempts[$i]->sku);
                }
            }

            return response()->json($contracts, 200);
        } catch (\Exception $e) {
            return response()->json([
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function getContractCustomers(Request $request)
    {
        try {
            $customers = $this->subscriptions->getContractCustomers($request->all());
            return response()->json($customers, 200);
        } catch (\Exception $e) {
            return response()->json([
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function onCancelContract(Request $request)
    {
        $contract = $this->subscriptions->onCancelContract($request->id);
        if($contract->id) {
            return response()->json($contract, 200);
        }

        return response()->json([
            'error' => 'Orders API error.'
        ], 500);
    }

    public function onPauseContract(Request $request)
    {
        $contract = $this->subscriptions->onPauseContract($request->id);
        if($contract->id) {
            return response()->json($contract, 200);
        }

        return response()->json([
            'error' => 'Orders API error.'
        ], 500);
    }

    public function onChargeContract(Request $request)
    {
        $this->subscriptions->onChargeContract($request->id);

        return response()->json([], 200);
    }

    public function onUpdateContract(Request $request)
    {
        $contract = $this->subscriptions->onUpdateContract($request->id, (array)$request->data);
        if($contract->id) {
            return response()->json($contract);
        }

        return response()->json([
            'error' => 'Orders API error.'
        ], 500);
    }
}
