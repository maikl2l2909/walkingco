<?php

namespace App\Console\Commands\Reviews;

use App\Models\Product;
use App\Models\Review;
use App\Models\StoreProduct;
use App\Services\Csv;
use App\Services\Logger\Reviews as Logger;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Contracts\Config\Repository;

class ReviewsImport extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'reviews:import {--file=} {--store_id=} {--state=}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Import reviews from a file';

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
     * @param Csv        $csv
     * @param Repository $config
     * @param Logger     $log
     */
    public function handle(Csv $csv, Repository $config, Logger $log)
    {
        try {
            $fileName = $this->option('file');
            $uploadPath = $config->get('app.inventory_upload_path');
            $path = $uploadPath.DIRECTORY_SEPARATOR.$fileName;

            if ( ! is_file($path)) {
                return;
            }
            $count = 0;
            $all = 0;
            $storeId = $this->option('store_id');
            $state = $this->option('state');
            $csv->initReader($path);
            $csv->read(static function ($rows) use ($storeId, $log, $state, &$count, &$all) {
                foreach ($rows as $index => $row) {
                    try {
                        $all++;
                        if ($state && $row['state'] !== $state) {
                            continue;
                        }

                        /** @var StoreProduct $storeProduct */
                        $storeProduct = StoreProduct::getByHandleAndStoreId($row['product_handle'], $storeId);
                        if ( ! $storeProduct) {
                            $log->error('Import review failed', [
                                'error' => 'store product '.$row['product_handle'].' was not found',
                            ]);
                            continue;
                        }
                        /** @var Product $product */
                        $product = Product::find($storeProduct->getProductId());
                        if ( ! $product) {
                            $log->error('Import review failed', [
                                'error' => 'product '.$row['product_handle'].' was not found',
                            ]);
                            continue;
                        }
                        $status = $row['state'] === 'approved' ? 'unpublished' : $row['state'];
                        $review = [
                            'product_id' => $storeProduct->getProductId(),
                            'original_store_product_id' => $storeProduct->getId(),
                            'author' => $row['author'],
                            'email' => $row['email'],
                            'title' => $row['title'], // todo prevent sql injection
                            'body' => $row['body'], // todo prevent sql injection
                            'rating' => $row['rating'],
                            'reply' => $row['reply'],
                            'status' => $status,
                            'clsvensty' => $product->getClsvensty(),
                            'posted_at' => Carbon::parse($row['created_at']),
                            'replied_at' => Carbon::parse($row['replied_at']),
                            'created_at' => Carbon::now(),
                            'updated_at' => Carbon::now(),
                        ];

                        /** @var Review $dbReview */
                        $dbReview = Review::getByReview($review);
                        if (empty($dbReview)) {
                            Review::insert($review);
                            $count++;
                        } elseif ($state && $dbReview->status !== $status) {
                            $dbReview->update([
                                'status' => $status,
                            ]);
                        }
                    } catch (\Exception $e) {
                        $log->error('Import review failed', [
                            'error' => $e->getMessage(),
                        ]);
                    }
                }
            }, 3000);
            $log->info('Reviews imported: '.$count.' ALL reviews: '.$all);
        } catch (\Exception $exception) {
            $log->error('Reviews import command failed. '.$exception->getMessage());
        }
    }
}
