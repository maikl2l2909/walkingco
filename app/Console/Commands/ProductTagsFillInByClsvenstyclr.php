<?php

namespace App\Console\Commands;

use App\Models\Product;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ProductTagsFillInByClsvenstyclr extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'products:fill-in-tags-by-clsvenstyclr {productIds}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Fill in product tags by clsvenstyclr';

    private $Product;
    private $productIds;

    /**
     * Create a new command instance.
     *
     * @param Product $product
     */
    public function __construct(Product $product)
    {
        parent::__construct();
        $this->Product = $product;
    }

    /**
     * Execute the console command.
     *
     * @return mixed
     */
    public function handle()
    {
        try {
            $this->productIds = explode(',', $this->argument('productIds'));
            $products = Product::whereIn('id', $this->productIds)->get();
            $clsvenstyclrList = $products->pluck('clsvenstyclr')->toArray();
            $tagsData = $this->Product->getTagsByClsvenstyclr($clsvenstyclrList);

            foreach ($products as $product) {
                try {
                    if ($product->tags !== $tagsData[$product->clsvenstyclr]) {
                        $product->update([
                            'tags' => $tagsData[$product->clsvenstyclr],
                        ]);
                    }
                } catch (\Exception $e) {
                    Log::error('Tags filling was failed. Clsvenstyclr: '.$product->clsvenstyclr.' ;' . $e->getMessage());
                }
            }
        } catch (\Exception $e) {
            Log::error('Tags filling was failed. ' . $e->getMessage());
        }
    }
}
