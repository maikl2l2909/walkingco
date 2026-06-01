<?php

namespace App\Console\Commands\Shiphero;

use App\Models\Shipheroitem;
use Illuminate\Console\Command;
use App\Services\Shiphero\RestApi;
use Illuminate\Support\Facades\Log;

class InventoryImport extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'shiphero:inventory-import {--period=}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Getting skus from ShipHero';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return mixed
     */
    public function handle(RestApi $shiphero)
    {
        try{
            $filter = ['page'=>1, 'count' => 200];
            if(!$this->option('period')){
                $latestSku = Shipheroitem::orderBy('created_at', 'DESC')->first();
                if($latestSku && !empty($latestSku->created_at)){
                    $filter['created_at_min'] = $latestSku->created_at->timezone('UTC')->subDays(1)->toDateTimeString();
                }
            }

            do{
                $products = $shiphero->getProducts($filter);
                if(empty($products))
                    break;
                $filter['page']++;
                foreach ($products as $product){
                    try{
                        Shipheroitem::firstOrCreate(['sku' => $product->sku]);
                    }catch (\Exception $e){
                        Log::error('Saving Shiphero SKUs error: '. $e->getMessage());
                    }
                }
            }while(true);
        }catch (\Exception $e){
            Log::error('Getting Shiphero SKUs error: '. $e->getMessage());
        }
    }
}
