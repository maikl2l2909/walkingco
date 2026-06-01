<?php

namespace App\Console\Commands;

use App\Models\Product;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ProductTagsFillIn extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'products:fill-in-tags';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Fill in product tags';

    private $Product;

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
        $this->Product->chunk(500, function ($products) {
            try {
                $clsvenstyclrList = $products->pluck('clsvenstyclr')->toArray();
                $tagsArr = $this->Product->getTagsByClsvenstyclr($clsvenstyclrList);

                foreach ($products as $product) {
                    try {
                        if ($product->tags !== $tagsArr[$product->clsvenstyclr]) {
                            $product->update([
                                'tags' => $tagsArr[$product->clsvenstyclr],
                            ]);
                        }
                    } catch (\Exception $e) {
                        Log::error('Tags filling was failed. Clsvenstyclr: '.$product->clsvenstyclr.' ;'.$e->getMessage());
                    }
                }
            } catch (\Exception $e) {
                Log::error('Tags filling was failed. '.$e->getMessage());
            }
        });
    }
}
