<?php

namespace App\Console\Commands\Seeds;

use App\Models\Product;
use App\Services\Logger\Logger;
use Illuminate\Console\Command;

class MismatchedProductsDelete extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'products:delete-mismatched {--before=}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Remove products from database that mismatched with shopify Big Dogs store';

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
     * @param Logger $log
     */
    public function handle(Logger $log)
    {
        $this->info('Deleting products is started');

        $response = $this->askWithCompletion('Are you sure? (yes)', ['yes']);
        if (strtolower($response) !== 'yes') {
            $this->info('Command aborted');

            return;
        }

        try {
             Product::query()
                ->where('company_id', '02')
                ->where('updated_at', '<', $this->option('before'))
                ->delete();

//            $products = Product::query()
//                    ->select('mp.id', 'sp.id as sid')
//                    ->from('master_products as mp')
//                    ->leftJoin('store_products as sp', 'sp.product_id', '=', 'mp.id')
//                    ->whereNull('sp.id')
//                    ->where('mp.company_id', '02')
//                    ->get();
//
//            $idsToDelete = $products->pluck('id')->toArray();
//            Product::destroy($idsToDelete);
        } catch (\Exception $exception) {
        	$log->error($exception->getMessage());
        }

        $this->info('Deleting products is finished');
    }
}
