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

class PullInventoryItems extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'gglobal:pull-inventory-items {--chunk=250}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Pull items from Gglobal';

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
        try {
            $ggItems = $gglobal->getProducts(['page'=>1, 'pageSize'=>500]);
            $existingNumbers = GGItem::select('gg_number')->get()->pluck('gg_number')->toArray();
            if(!empty($ggItems)){
                foreach ($ggItems as $item) {
                    if( !in_array($item->number, $existingNumbers)){
                        echo json_encode($item).PHP_EOL;
                        GGItem::updateOrCreate(
                            [
                                'gg_number' => $item->number,
                            ]
                            ,[
                            'sku' => $item->alternateBarCode,
                            'gtin' => $item->upcCode,
                            'created_at' => Carbon::now(),
                            'updated_at' => Carbon::now(),
                        ]);
                    }
                }
            }
        }catch (\Exception $e){
            $this->error('GG items pull failed: '.$e->getMessage());
            $log->error('GG items pull failed: '.$e->getMessage());
        }
    }
}
