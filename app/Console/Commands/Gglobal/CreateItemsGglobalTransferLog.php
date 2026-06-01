<?php

namespace App\Console\Commands\Gglobal;
use Carbon\Carbon;
use App\Models\GGItem;
use App\Models\Variant;
use Illuminate\Support\Str;
use App\Models\PurchaseOrder;
use App\Services\Gglobal\Api;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use App\Services\Logger\Gglobal as Logger;

class CreateItemsGglobalTransferLog extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'gglobal:create-items-transfer-log {--name=} {--chunk=250}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create items products to Gglobal';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }


    public function handle(Api $gglobal, Logger $log)
    {
        $poName = $this->option('name');
        $purchaseOrdersNames = PurchaseOrder::select('pallet_id')->get()->pluck('pallet_id');

        $purchaseOrdersNamesStr = '';
        foreach ($purchaseOrdersNames as $purchaseOrdersName) {
            $purchaseOrdersNamesStr .=  "'" . $purchaseOrdersName . "'" . ',';
        }
        $purchaseOrdersNamesStr = substr($purchaseOrdersNamesStr, 0, -1);

        $query = "select gtl.sku, gtl.upc as gtin, max(p.ip_description) as ip_description, max(p.clsvenstyclr) as clsvenstyclr, max(ph.code) as 'code', MIN(p.current_price) as 'current_price', MIN(p.last_valued_cost) as 'last_valued_cost', min(v.brand_name) as brand_name, min(gtl.coo) as coo
                    from gglobal_transfer_log gtl
                             inner join products p on p.sku = gtl.sku
                    left join gg_items gi on gi.gtin = gtl.upc and gi.sku = gtl.sku
                    left join htscodes ph on p.clsvenstyclr = ph.clsvenstyclr
                    left join `vendors` as `v`
                        on `v`.`company_id` = `p`.`company_id` and `v`.`vendor_id` = `p`.`vendor_id`
                    where gi.id is null";
        if($purchaseOrdersNamesStr){
            $query .= " and gtl.PALLET_ID not in({$purchaseOrdersNamesStr})";
        }
        if($poName){
            $query .= " and gtl.PALLET_ID = '{$poName}'";
        }
        $query .= " group by gtl.sku, gtl.upc;";
        echo $query.PHP_EOL;
        $items = DB::select($query);

        $chunkItems = array_chunk($items, $this->option('chunk'));
        $existingSkus = GGItem::select('sku')->get()->pluck('sku')->toArray();
        //echo json_encode($existingSkus).PHP_EOL;
        foreach ($chunkItems as $chunkItem) {
            $body = ["items" => []];
            $data = [];
            foreach ($chunkItem as $item) {
                switch ($item->coo){
                    case 'VN':
                    case 'VIETNAM' : $countryCode = 'VN'; break;
                    case 'MA' : $countryCode = 'MA'; break;
                    case 'USA' : $countryCode = 'US'; break;
                    case 'BD' : $countryCode = 'BD'; break;
                    case 'ID' : $countryCode = 'ID'; break;
                    default: $countryCode = 'CN'; break;

                }
                $gtin = Str::removeFirstSymbols($item->gtin, 0, 2);
                $number = in_array($item->sku,$existingSkus) ? $gtin : $item->sku;
                $existingSkus[] = $number;
                $data[] = [
                    "number" => $number,
                    "description" => $item->ip_description . '-' . $item->clsvenstyclr,
                    "upcCode" => $gtin,
                    "alternateBarCode" => $item->sku,
                    "countryOriginCode" => $countryCode,
                    "usHts" => $item->code ?? '123456.12.13',
                    "mxHts" => $item->code ?? '123456.12.13',
                    "weight" => 12,
                    "salesPrice" => (float) $item->current_price,
                    "costPrice" => (float) $item->last_valued_cost,
                    "brand" => $item->brand_name ?? '',
                ];
            }
            $body["items"] = $data;

            echo json_encode($data).PHP_EOL;

            try {
                $res = $gglobal->createProducts($body);
                echo json_encode($res).PHP_EOL;
                $ggIds = collect($res)->pluck('number')->toArray();

                foreach ($data as $item) {
                    if( in_array($item['number'], $ggIds)){
                        GGItem::updateOrCreate(
                            [
                                'gg_number' => $item['number'],
                            ]
                            ,[
                                'sku' => $item['alternateBarCode'],
                                'gtin' => $item['upcCode'],
                                'created_at' => Carbon::now(),
                                'updated_at' => Carbon::now(),
                        ]);
                    }else{
                        $this->error('Item '.$item['sku'].' - '.$item['gtin'].' was not created on Gglobal');
                    }
                }

            } catch (\Exception $exception) {
                $this->error($exception->getMessage());
                $log->error('Push group items failed', [
                    'error' => $exception->getMessage()
                ]);
            }
        }
    }
}
