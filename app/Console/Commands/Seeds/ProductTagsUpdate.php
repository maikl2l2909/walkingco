<?php

namespace App\Console\Commands\Seeds;

use App\Models\Product;
use App\Services\Logger\Logger;
use Illuminate\Console\Command;

class ProductTagsUpdate extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'product-tags:update {clsvenstyclrList}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Update tags';

    /**
     * Create a new command instance.
     *
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @param Logger $log
     *
     * @return mixed
     */
    public function handle(Logger $log)
    {
        $clsvenstyclrList = explode(',', $this->argument('clsvenstyclrList'));
        $products = Product::select('id', 'clsvenstyclr', 'tags')->whereIn('clsvenstyclr', $clsvenstyclrList)->get();
        $tagsArr = Product::getTagsByClsvenstyclr($clsvenstyclrList);

        foreach ($products as $product) {
            try {
                if ($product->tags !== $tagsArr[$product->clsvenstyclr]) {
                    $product->update([
                        'tags' => $tagsArr[$product->clsvenstyclr],
                    ]);
                }
            } catch (\Exception $e) {
                $log->error('Tags filling was failed.', [
                    'Clsvenstyclr' => $product->clsvenstyclr,
                    'Error message' => $e->getMessage()
                ]);
            }
        }
    }
}
