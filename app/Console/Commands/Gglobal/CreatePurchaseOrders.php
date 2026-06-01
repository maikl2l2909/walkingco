<?php

namespace App\Console\Commands\Gglobal;
use App\Models\PurchaseOrder;
use App\Services\Gglobal\Api;
use Illuminate\Support\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use App\Services\Logger\Gglobal as Logger;

class CreatePurchaseOrders extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'gglobal:create-purchase-orders {--name=}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create purchase orders for G-Global Logistics';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    public function handle(Api $gGlobal, Logger $log)
    {
        $purchaseOrderName = $this->option('name');
        if($purchaseOrderName && PurchaseOrder::where('pallet_id',$purchaseOrderName)->exists()){
            $this->error('PO '.$purchaseOrderName.' already exists');
            return;
        }

        $existingPurchaseOrdersNames = PurchaseOrder::select('pallet_id')->get()->pluck('pallet_id');
        $existingPurchaseOrdersNamesStr = '';
        foreach ($existingPurchaseOrdersNames as $existingPurchaseOrdersName) {
            $existingPurchaseOrdersNamesStr .=  "'" . $existingPurchaseOrdersName . "'" . ',';
        }
        $existingPurchaseOrdersNamesStr = substr($existingPurchaseOrdersNamesStr, 0, -1);

//            $checkItemsQuery = "select truck_id from gglobal_transfer_log as t
//                  left join gg_items as gi
//                  on gi.sku = t.sku and gi.gtin = t.upc
//                  where gi.id is null
//                  ";
//            //todo add not po in
//            //todo add where palet id =
//            $missedGgItems = DB::select($checkItemsQuery);
//
//            if (count($missedGgItems) > 0) {
//                $this->error('There are some missed products on the G-Global Logistics service: '.json_encode($missedGgItems));
//                return;
//            }



        $poQuery = "
            select 
              right(TRUCK_ID,3) as 'poNumber'
              , PALLET_ID as 'pallet_id'
              , if(PALLET_ID like '%arca%',concat('100',right(PALLET_ID,4)),if(PALLET_ID like '%pinos%',concat('200',right(PALLET_ID,4)),if(PALLET_ID like '%goliath%',concat('300',right(PALLET_ID,4)),PALLET_ID))) as 'shipNoticeNumber'
              , MIN(SHIP_DATE) as 'shipDate'
              , MIN(DELIVERY_DATE) as 'deliveryDate'
              , MIN(ip_description) as 'description'
              , SUM(quantity) as 'quantity'
              , MIN(p.sku) as 'sku'
              , MIN(p.current_price) as 'price'
              , MIN(p.current_price) as 'salesPrice'
              , MIN(p.last_valued_cost) as last_valued_cost
              , MIN(t.VENDOR_ID) as 'brand'
              , MIN(p.clsvenstyclr) as 'model'
              , MIN(t.HTS) as 'HTS'
              , MIN(t.COO) as 'COO'
            from gglobal_transfer_log t
              inner join products p on p.sku = t.sku
            ";
        if($purchaseOrderName){
            $poQuery .= " where PALLET_ID = '{$purchaseOrderName}'";
        }elseif($existingPurchaseOrdersNamesStr){
            $poQuery .= " where PALLET_ID NOT IN ({$existingPurchaseOrdersNamesStr})";
        }
        $poQuery .= ' group by t.sku,t.upc,t.PALLET_ID,TRUCK_ID;';
        echo $poQuery.PHP_EOL;
        $purchaseOrders = collect(DB::select($poQuery))->groupBy('shipNoticeNumber');

        foreach ($purchaseOrders as $purchaseOrder => $values) {
            try {
                $firstItem = $values->first();
                $order = [
                    "shipNoticeNumber" => (string) $purchaseOrder,
                    "poNumber" => $firstItem->poNumber,
                    "vendorNumber" => "NCDC-00001", // ???
                    "shippingArrivalDate" => Carbon::parse($firstItem->shipDate)->format('Y-m-d\TH:i:s'),
                    "shipDate" => Carbon::parse($firstItem->shipDate)->format('Y-m-d\TH:i:s'),
                    "deliveryDate" => Carbon::parse($firstItem->deliveryDate)->format('Y-m-d\TH:i:s'),
                    "freightTerms" => "",
                    "carrier" => "NCDCFRIEGHT",
                    "trackingNumber" => "",
                    "container" => "",
                    "vendor" => "",
                    "supplier" => "",
                    "shipTo" => [
                        "name" => "David Cecena",
                        "companyName" => "G-Global",
                        "address1" => "123 Chula Vista",
                        "address2" => "Chula Vista",
                        "city" => "San Diego",
                        "state" => "CA",
                        "country" => "US",
                        "postalCode" => "22400",
                        "phone" => "52123456789",
                        "emailAddress" => "david.cecena@g-global.com"
                    ],
                    "shipFrom" => [
                        "name" => "WalkingCo",
                        "companyName" => "WalkingCo",
                        "address1" => "LincoInton",
                        "address2" => "LincoInton",
                        "city" => "LincoInton",
                        "state" => "NC",
                        "country" => "US",
                        "postalCode" => "22400",
                        "phone" => "52123456789",
                        "emailAddress" => "kevinfong@walkingco.com",
                    ],
                    "items" => $values->map(function ($item) {
                        return [
                            "number" => $item->sku,
                            "description" => $item->description,
                            "quantity" => (int) $item->quantity,
                            "price" => $item->price,
                            "salesPrice" => $item->price,
                            "costCurrency" => $item->last_valued_cost,
                            "brand" => $item->brand,
                            "model" => $item->model,
                            "make" => "",
                            "series" => "",
                            "buyerItemNumber" => "",
                            "vendorItemNumber" => ""
                        ];
                    }),
                ];
                echo json_encode($order);
                $res = $gGlobal->createPurchaseOrder($order);
                echo json_encode($res);
                if(!empty($res->webhook)){
                    PurchaseOrder::updateOrCreate(['name' => (string) $purchaseOrder],[
                        'file_name' => '',
                        'pallet_id' => $firstItem->pallet_id,
                        'status' => 'created',
                        'created_at' => Carbon::now(),
                        'updated_at' => Carbon::now(),
                    ]);
                }else{
                    throw new \Exception('PO '.$purchaseOrder. ' was not created');
                }

            } catch (\Exception $exception) {
                $this->error('Create Purchase Order failed: ' . $exception->getMessage());
                $log->error('Create Purchase Order failed', [
                    'po_id' => '',
                    'error' => $exception->getMessage(),
                ]);
            }
        }
    }
}
